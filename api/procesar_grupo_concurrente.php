<?php
/**
 * PROCESAMIENTO CONCURRENTE DE GRUPOS
 * Crea curso, docente y matricula alumnos EN PARALELO
 * api/procesar_grupo_concurrente.php
 */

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
    $docente_username = str_replace([' ', '.', '@'], '', strtolower($docente_email_dinamico));
    $docente_username = substr($docente_username, 0, 30);
    
    $docente_existe = $controller->verificarUsuarioExiste($docente_username);
    
    if ($docente_existe['existe']) {
        log_debug("  ✅ Docente ya existe: {$docente_existe['usuario']['id']}");
        $resultados['docente_id'] = $docente_existe['usuario']['id'];
        $resultados['docente_creado'] = false;
    } else {
        log_debug("  🔨 Creando nuevo docente: $docente_username");
        $nombres = explode(' ', $grupo['docente_nombre']);
        $crear_docente = $controller->crearUsuario([
            'username' => $docente_username,
            'password' => 'Docente2024!',
            'firstname' => $nombres[0] ?? 'Docente',
            'lastname' => $nombres[1] ?? 'Docente',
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
    
    // PASO 3: OBTENER ALUMNOS
    log_debug("📘 PASO 3: Obteniendo alumnos del grupo...");
    $stmt_alumnos = $grupoModel->getAlumnos($grupo_id);
    $alumnos = $stmt_alumnos->fetchAll(PDO::FETCH_ASSOC);
    
    log_debug("  ✅ Total alumnos: " . count($alumnos));
    
    // PASO 4: PROCESAR ALUMNOS EN PARALELO CON CURL MULTI
    log_debug("📘 PASO 4: Procesando alumnos EN PARALELO...");
    
    $tam_lote = 10;
    $lotes = array_chunk($alumnos, $tam_lote);
    
    $alumnos_procesados_total = 0;
    $alumnos_creados_total = 0;
    $alumnos_existian_total = 0;
    $alumnos_matriculados_total = 0;
    
    foreach ($lotes as $indice_lote => $lote) {
        log_debug("  ⚡ Lote " . ($indice_lote + 1) . "/" . count($lotes) . " (" . count($lote) . " alumnos)");
        
        // Crear manejador multi cURL
        $multi_handle = curl_multi_init();
        $handles = [];
        
        // VERIFICAR USUARIOS EN PARALELO
        foreach ($lote as $alumno) {
            $username = substr($alumno['matricula'], 0, 20);
            
            $verify_params = [
                'criteria[0][key]' => 'username',
                'criteria[0][value]' => $username,
                'wstoken' => MoodleConfig::$token,
                'wsfunction' => 'core_user_get_users',
                'moodlewsrestformat' => 'json'
            ];
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, MoodleConfig::getApiUrl());
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($verify_params));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            curl_multi_add_handle($multi_handle, $ch);
            $handles[$alumno['id']] = [
                'handle' => $ch,
                'alumno' => $alumno,
                'tipo' => 'verificar'
            ];
        }
        
        // Ejecutar verificaciones en paralelo
        $running = null;
        do {
            curl_multi_exec($multi_handle, $running);
            if ($running) {
                curl_multi_select($multi_handle, 0.1);
            }
        } while ($running > 0);
        
        // Procesar respuestas
        $alumnos_para_crear = [];
        $alumnos_existentes = [];
        
        foreach ($handles as $alumno_id => $handle_info) {
            $response = curl_multi_getcontent($handle_info['handle']);
            $result = json_decode($response, true);
            
            if (!empty($result['users'])) {
                $alumnos_existentes[] = [
                    'alumno' => $handle_info['alumno'],
                    'usuario_id' => $result['users'][0]['id']
                ];
                $alumnos_existian_total++;
            } else {
                $alumnos_para_crear[] = $handle_info['alumno'];
            }
            
            curl_multi_remove_handle($multi_handle, $handle_info['handle']);
            curl_close($handle_info['handle']);
        }
        
        // CREAR ALUMNOS NUEVOS EN PARALELO
        if (!empty($alumnos_para_crear)) {
            log_debug("    🔨 Creando " . count($alumnos_para_crear) . " alumnos nuevos...");
            
            curl_multi_close($multi_handle);
            $multi_handle = curl_multi_init();
            $crear_handles = [];
            
            foreach ($alumnos_para_crear as $alumno) {
                $username = substr($alumno['matricula'], 0, 20);
                $nombre_parts = explode(' ', $alumno['nombre']);
                $firstname = $nombre_parts[0];
                $lastname = implode(' ', array_slice($nombre_parts, 1)) ?: 'Alumno';
                
                // Generar email dinámico basado en el programa
                $email_dinamico = ProgramaHelper::generarEmailAlumno($alumno['nombre'], $alumno['matricula'], $nombre_programa);
                
                $crear_params = [
                    'users[0][username]' => $username,
                    'users[0][password]' => 'Alumno2024!',
                    'users[0][firstname]' => $firstname,
                    'users[0][lastname]' => $lastname,
                    'users[0][email]' => $email_dinamico,
                    'users[0][auth]' => 'manual',
                    'wstoken' => MoodleConfig::$token,
                    'wsfunction' => 'core_user_create_users',
                    'moodlewsrestformat' => 'json'
                ];
                
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, MoodleConfig::getApiUrl());
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($crear_params));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                
                curl_multi_add_handle($multi_handle, $ch);
                $crear_handles[$alumno['id']] = [
                    'handle' => $ch,
                    'alumno' => $alumno
                ];
            }
            
            // Ejecutar creaciones en paralelo
            $running = null;
            do {
                curl_multi_exec($multi_handle, $running);
                if ($running) {
                    curl_multi_select($multi_handle, 0.1);
                }
            } while ($running > 0);
            
            // Procesar respuestas
            foreach ($crear_handles as $alumno_id => $handle_info) {
                $response = curl_multi_getcontent($handle_info['handle']);
                $result = json_decode($response, true);
                
                if (isset($result[0]['id'])) {
                    $alumnos_existentes[] = [
                        'alumno' => $handle_info['alumno'],
                        'usuario_id' => $result[0]['id']
                    ];
                    $alumnos_creados_total++;
                } else {
                    $error_msg = $result['message'] ?? 'Error desconocido';
                    $resultados['errores'][] = "Error: " . $handle_info['alumno']['matricula'];
                }
                
                curl_multi_remove_handle($multi_handle, $handle_info['handle']);
                curl_close($handle_info['handle']);
            }
        }
        
        // MATRICULAR EN PARALELO
        log_debug("    📝 Matriculando " . count($alumnos_existentes) . " alumnos...");
        
        curl_multi_close($multi_handle);
        $multi_handle = curl_multi_init();
        $matricula_handles = [];
        
        foreach ($alumnos_existentes as $idx => $alumno_info) {
            $matricula_params = [
                'enrolments[0][roleid]' => 5,
                'enrolments[0][userid]' => $alumno_info['usuario_id'],
                'enrolments[0][courseid]' => $resultados['curso_id'],
                'wstoken' => MoodleConfig::$token,
                'wsfunction' => 'enrol_manual_enrol_users',
                'moodlewsrestformat' => 'json'
            ];
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, MoodleConfig::getApiUrl());
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($matricula_params));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            curl_multi_add_handle($multi_handle, $ch);
            $matricula_handles[$idx] = [
                'handle' => $ch,
                'alumno' => $alumno_info['alumno']
            ];
        }
        
        // Ejecutar matriculaciones en paralelo
        $running = null;
        do {
            curl_multi_exec($multi_handle, $running);
            if ($running) {
                curl_multi_select($multi_handle, 0.1);
            }
        } while ($running > 0);
        
        // Finalizar
        foreach ($matricula_handles as $idx => $handle_info) {
            curl_multi_remove_handle($multi_handle, $handle_info['handle']);
            curl_close($handle_info['handle']);
            $alumnos_matriculados_total++;
        }
        
        curl_multi_close($multi_handle);
        $alumnos_procesados_total += count($lote);
    }
    
    $resultados['alumnos_procesados'] = $alumnos_procesados_total;
    $resultados['alumnos_creados'] = $alumnos_creados_total;
    $resultados['alumnos_ya_existian'] = $alumnos_existian_total;
    $resultados['alumnos_matriculados'] = $alumnos_matriculados_total;
    
    log_debug("✅ PROCESO COMPLETADO");
    log_debug("  Procesados: $alumnos_procesados_total | Creados: $alumnos_creados_total | Existían: $alumnos_existian_total | Matriculados: $alumnos_matriculados_total");
    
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