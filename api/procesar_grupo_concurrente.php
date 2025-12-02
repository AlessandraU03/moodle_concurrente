<?php
/**
 * PROCESAMIENTO CONCURRENTE DE GRUPOS
 * Crea curso, docente y matricula alumnos EN PARALELO
 * api/procesar_grupo_concurrente.php
 */

// Suprimir warnings para no contaminar el JSON
ini_set('display_errors', 0);
error_reporting(E_ERROR | E_PARSE);

header('Content-Type: application/json; charset=utf-8');
set_time_limit(300);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/moodle_config.php';
require_once __DIR__ . '/../controllers/MoodleController.php';
require_once __DIR__ . '/../models/Grupo.php';
require_once __DIR__ . '/../helpers/ProgramaHelper.php';

$tiempo_inicio = microtime(true);
$debug_log = [];

function log_debug($mensaje) {
    global $debug_log;
    $timestamp = date('H:i:s');
    $debug_log[] = "[$timestamp] $mensaje";
    error_log($mensaje);
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }
    
    $grupo_id = isset($_POST['grupo_id']) ? intval($_POST['grupo_id']) : 0;
    
    if ($grupo_id <= 0) {
        throw new Exception('grupo_id inválido');
    }
    
    log_debug("🚀 INICIANDO PROCESAMIENTO CONCURRENTE - Grupo ID: $grupo_id");
    
    // Conectar a BD
    $database = new Database();
    $db = $database->getConnection();
    
    $grupoModel = new Grupo($db);
    $controller = new MoodleController();
    
    // Obtener información del grupo
    $grupo = $grupoModel->getById($grupo_id);
    
    if (!$grupo) {
        throw new Exception("Grupo no encontrado: $grupo_id");
    }
    
    // Obtener nombre del programa para generar emails dinámicamente
    $stmt_prog = $db->prepare("SELECT nombre FROM programa_estudio WHERE id = ?");
    $stmt_prog->execute([$grupo['asignatura_id']]);
    // Necesito obtener el programa_id de la asignatura
    $stmt_prog2 = $db->prepare("SELECT programa_id FROM asignaturas WHERE id = ?");
    $stmt_prog2->execute([$grupo['asignatura_id']]);
    $asig = $stmt_prog2->fetch(PDO::FETCH_ASSOC);
    
    $stmt_prog3 = $db->prepare("SELECT nombre FROM programa_estudio WHERE id = ?");
    $stmt_prog3->execute([$asig['programa_id']]);
    $prog = $stmt_prog3->fetch(PDO::FETCH_ASSOC);
    $nombre_programa = $prog['nombre'] ?? 'Software';
    
    // El programa se obtiene a través de la asignatura
    log_debug("✅ Grupo cargado: " . $grupo['asignatura_nombre'] . " - " . $grupo['nombre']);
    log_debug("📌 Programa: " . $nombre_programa);
    
    $resultados = [
        'success' => false,
        'grupo_id' => $grupo_id,
        'curso_id' => null,
        'docente_id' => null,
        'curso_creado' => false,
        'docente_creado' => false,
        'total_alumnos' => intval($grupo['total_alumnos']),
        'alumnos_procesados' => 0,
        'alumnos_creados' => 0,
        'alumnos_ya_existian' => 0,
        'alumnos_matriculados' => 0,
        'errores' => [],
        'debug' => [],
        'usando_admin' => false
    ];
    
    // PASO 1: CREAR O VERIFICAR CURSO
    log_debug("📘 PASO 1: Procesando curso...");
    $shortname = $grupo['asignatura_codigo'] . '-' . $grupo['nombre'];
    $fullname = $grupo['asignatura_nombre'] . ' - Grupo ' . $grupo['nombre'];
    
    $curso_existe = $controller->verificarCursoExiste($shortname);
    
    if ($curso_existe['existe']) {
        log_debug("  ✅ Curso ya existe en Moodle: {$curso_existe['curso']['id']}");
        $resultados['curso_id'] = $curso_existe['curso']['id'];
        $resultados['curso_creado'] = false;
    } else {
        log_debug("  🔨 Creando nuevo curso: $fullname");
        $crear_resultado = $controller->crearCurso([
            'fullname' => $fullname,
            'shortname' => $shortname,
            'categoryid' => 1,
            'summary' => 'Curso: ' . $grupo['asignatura_nombre'],
            'format' => 'topics'
        ]);
        
        // Manejar respuesta de creación
        if ($crear_resultado['success']) {
            log_debug("  ✅ Curso creado exitosamente: {$crear_resultado['curso_id']}");
            $resultados['curso_id'] = $crear_resultado['curso_id'];
            $resultados['curso_creado'] = true;
            $grupoModel->updateMoodleCourseId($grupo_id, $resultados['curso_id']);
        } else if ($crear_resultado['curso_ya_existe'] ?? false) {
            // El curso ya existe (detectado por verificación)
            log_debug("  ⚠️ Curso ya existe: {$crear_resultado['course_id']}");
            $resultados['curso_id'] = $crear_resultado['course_id'];
            $resultados['curso_creado'] = false;
            $grupoModel->updateMoodleCourseId($grupo_id, $resultados['curso_id']);
        } else {
            // Error real
            throw new Exception("Error creando curso: " . $crear_resultado['message']);
        }
    }
    
    // PASO 2: CREAR O VERIFICAR DOCENTE
    log_debug("📘 PASO 2: Procesando docente...");
    // Generar email dinámico basado en el programa
    $docente_email_dinamico = ProgramaHelper::generarEmailDocente($grupo['docente_nombre'], $nombre_programa);
    // Usar la función de helper para generar username válido
    $docente_username = ProgramaHelper::generarUsernameMoodle($grupo['docente_nombre']);
    
    $docente_existe = $controller->verificarUsuarioExiste($docente_username);
    
    if ($docente_existe['existe']) {
        log_debug("  ✅ Docente ya existe: {$docente_existe['usuario']['id']}");
        $resultados['docente_id'] = $docente_existe['usuario']['id'];
        $resultados['docente_creado'] = false;
    } else {
        log_debug("  🔨 Creando nuevo docente: $docente_username");
        $nombres = explode(' ', trim($grupo['docente_nombre']));
        $firstname = $nombres[0] ?? 'Docente';
        // Usar todos los nombres posteriores como lastname
        $lastname = count($nombres) > 1 ? implode(' ', array_slice($nombres, 1)) : $firstname;
        
        $crear_docente = $controller->crearUsuario([
            'username' => $docente_username,
            'password' => 'Docente2024!',
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => $docente_email_dinamico
        ]);
        
        // Manejar respuesta de creación de docente
        if ($crear_docente['success']) {
            log_debug("  ✅ Docente creado: {$crear_docente['usuario_id']}");
            $resultados['docente_id'] = $crear_docente['usuario_id'];
            $resultados['docente_creado'] = true;
        } else if ($crear_docente['usuario_ya_existe'] ?? false) {
            // El usuario ya existe (detectado por verificación)
            log_debug("  ⚠️ Docente ya existe: {$crear_docente['usuario_id']}");
            $resultados['docente_id'] = $crear_docente['usuario_id'];
            $resultados['docente_creado'] = false;
        } else {
            // Error real
            log_debug("  ⚠️ No se pudo crear docente, usaremos admin temporalmente");
            log_debug("     Error: " . $crear_docente['message']);
            $resultados['docente_id'] = 2; // ID de admin (fallback)
            $resultados['usando_admin'] = true;
            $resultados['errores'][] = "No se pudo crear docente, se usó admin: " . $crear_docente['message'];
        }
    }
    
    // Asignar docente como profesor del curso
    $asignar_docente = [
        'enrolments[0][roleid]' => 3, // ID de rol "profesor"
        'enrolments[0][userid]' => $resultados['docente_id'],
        'enrolments[0][courseid]' => $resultados['curso_id']
    ];
    MoodleConfig::callMoodleAPI('enrol_manual_enrol_users', $asignar_docente);
    log_debug("  ✅ Docente asignado como profesor del curso");
    
    
    // ========================================
    // NOTA: PASO 3 Y 4 ELIMINADOS
    // Los alumnos se matriculan DESPUÉS 
    // usando el botón "Matricular" y el API sincronizar_alumnos_paralelo.php
    // ========================================
    
    // Actualizar información del grupo en BD para marcar que el curso está sincronizado
    $update_query = "UPDATE grupos SET moodle_course_id = ? WHERE id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([$resultados['curso_id'], $grupo_id]);
    
    log_debug("✅ Curso creado y sincronizado - Sin matricular alumnos aún");
    
    // Los siguientes valores se quedan en 0 porque no matriculamos
    $resultados['alumnos_procesados'] = 0;
    $resultados['alumnos_creados'] = 0;
    $resultados['alumnos_ya_existian'] = 0;
    $resultados['alumnos_matriculados'] = 0;
    
    log_debug("✅ PROCESO COMPLETADO");
    log_debug("  ℹ️  Los alumnos se matricularán después usando el botón 'Sincronizar' o 'Sincronizar Todos'");
    
    // Generar URL del curso
    $resultados['curso_url'] = MoodleConfig::$moodle_url . "/course/view.php?id=" . $resultados['curso_id'];
    $resultados['success'] = true;
    $resultados['debug'] = $debug_log;
    
    // Calcular tiempo
    $tiempo_fin = microtime(true);
    $resultados['tiempo_ejecucion'] = round($tiempo_fin - $tiempo_inicio, 2);
    
} catch (Exception $e) {
    log_debug("❌ ERROR: " . $e->getMessage());
    $resultados['success'] = false;
    $resultados['error'] = $e->getMessage();
    $resultados['debug'] = $debug_log;
}

echo json_encode($resultados, JSON_UNESCAPED_UNICODE);
?>