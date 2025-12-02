<?php
/**
 * API: Sincronizar alumnos EN PARALELO (uno o todos)
 * Archivo: api/sincronizar_alumnos_paralelo.php
 * 
 * Uso flexible:
 * - Sincronizar UN alumno: alumno_id = ID específico
 * - Sincronizar TODOS: alumno_id = 0 o no incluir
 */

// Aumentar límite de ejecución para procesamiento paralelo
set_time_limit(600);  // 10 minutos máximo

// Suprimir warnings para no contaminar el JSON
ini_set('display_errors', 0);
error_reporting(E_ERROR | E_PARSE);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/moodle_config.php';
require_once __DIR__ . '/../controllers/MoodleController.php';
require_once __DIR__ . '/../helpers/ProgramaHelper.php';

header('Content-Type: application/json; charset=utf-8');

error_log("=== SINCRONIZAR ALUMNOS PARALELO ===");
error_log("METHOD: " . $_SERVER['REQUEST_METHOD']);
error_log("DATA: " . json_encode($_POST));

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }
    
    $course_id = isset($_POST['course_id']) ? (int)$_POST['course_id'] : null;
    $grupo_id = isset($_POST['grupo_id']) ? (int)$_POST['grupo_id'] : null;
    $alumno_id = isset($_POST['alumno_id']) ? (int)$_POST['alumno_id'] : 0;
    
    error_log("course_id: $course_id, grupo_id: $grupo_id, alumno_id: $alumno_id");
    
    if (!$course_id || $course_id <= 0) {
        throw new Exception('course_id inválido');
    }
    
    if (!$grupo_id || $grupo_id <= 0) {
        throw new Exception('grupo_id inválido');
    }
    
    $database = new Database();
    $db = $database->getConnection();
    $moodleController = new MoodleController();
    
    $inicio = microtime(true);
    
    // Determinar si sincronizar UN alumno o TODOS
    if ($alumno_id > 0) {
        // MODO: Sincronizar UN ALUMNO
        error_log("📌 MODO: Sincronizar UN alumno (ID: $alumno_id)");
        $resultado = sincronizarAlumnoUnico($db, $moodleController, $course_id, $alumno_id);
    } else {
        // MODO: Sincronizar TODOS los alumnos del grupo
        error_log("📌 MODO: Sincronizar TODOS los alumnos del grupo $grupo_id");
        $resultado = sincronizarAlumnosTodosConcurrente($db, $moodleController, $course_id, $grupo_id);
    }
    
    $tiempo = round(microtime(true) - $inicio, 2);
    $resultado['tiempo_ejecucion'] = $tiempo;
    
    echo json_encode($resultado);
    
} catch (Exception $e) {
    http_response_code(400);
    error_log("❌ Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

/**
 * Sincronizar UN alumno específico
 */
function sincronizarAlumnoUnico($db, $moodleController, $course_id, $alumno_id) {
    error_log("👤 Sincronizando alumno único ID: $alumno_id en curso $course_id");
    
    // Obtener datos del alumno
    $query = "SELECT id, nombre, email FROM alumno WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$alumno_id]);
    $alumno = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$alumno) {
        throw new Exception("Alumno no encontrado: $alumno_id");
    }
    
    error_log("✅ Alumno encontrado: {$alumno['nombre']}");
    
    $resultados = [
        'success' => true,
        'modo' => 'individual',
        'alumno' => $alumno,
        'procesados' => 0,
        'exitosos' => [],
        'errores' => []
    ];
    
    try {
        // Generar username
        $nombre_completo = $alumno['nombre'];
        $username = ProgramaHelper::generarUsernameMoodle($nombre_completo);
        
        error_log("🔍 Verificando usuario en Moodle: $username");
        
        // Verificar o crear usuario en Moodle
        $verificacion = $moodleController->verificarUsuarioExiste($username, $alumno['email']);
        
        $user_id = null;
        
        if ($verificacion['existe']) {
            error_log("✅ Usuario ya existe en Moodle: {$verificacion['usuario']['id']}");
            $user_id = $verificacion['usuario']['id'];
        } else {
            error_log("🆕 Creando usuario en Moodle...");
            
            // Generar firstname y lastname de forma robusta
            $nombres = array_filter(explode(' ', trim($alumno['nombre'])));
            $nombres = array_values($nombres); // Re-indexar array
            
            // Asegurar que firstname tenga al menos 2 caracteres
            $firstname = (isset($nombres[0]) && strlen(trim($nombres[0])) >= 2) 
                ? trim($nombres[0]) 
                : 'Alumno';
            
            // Asegurar que lastname tenga al menos 2 caracteres
            if (isset($nombres[1]) && strlen(trim($nombres[1])) >= 2) {
                $lastname = trim($nombres[1]);
            } else if (isset($nombres[2]) && strlen(trim($nombres[2])) >= 2) {
                $lastname = trim($nombres[2]);
            } else {
                $lastname = 'Estudiante';
            }
            
            error_log("  Firstname: '$firstname', Lastname: '$lastname'");
            
            $crear_resultado = $moodleController->crearUsuario([
                'username' => $username,
                'firstname' => $firstname,
                'lastname' => $lastname,
                'email' => $alumno['email'] ?? $username . '@ejemplo.edu',
                'password' => 'Alumno2024!'
            ]);
            
            if (!$crear_resultado['success']) {
                if (!isset($crear_resultado['usuario_ya_existe'])) {
                    throw new Exception("Error creando usuario: " . $crear_resultado['message']);
                }
                $user_id = $crear_resultado['usuario_id'] ?? null;
            } else {
                $user_id = $crear_resultado['usuario_id'];
            }
        }
        
        if (!$user_id) {
            throw new Exception('No se pudo obtener ID del usuario en Moodle');
        }
        
        // Matricular en el curso
        error_log("📝 Matriculando usuario $user_id en curso $course_id...");
        
        $matriculacion = $moodleController->matricularUsuario($user_id, $course_id, 5);
        
        if (!$matriculacion['success']) {
            // Si es error de "Message was not sent", ignorar (no es matriculación, es notificación)
            if (strpos($matriculacion['message'], 'Message was not sent') !== false) {
                error_log("ℹ️ Error de notificación ignorado, pero alumno SÍ fue matriculado");
                $resultados['exitosos'][] = [
                    'alumno' => $alumno['nombre'],
                    'user_id' => $user_id,
                    'username' => $username,
                    'estado' => 'matriculado'
                ];
                $resultados['procesados'] = 1;
            } 
            // Si es error de "ya matriculado", no es un error
            elseif (strpos($matriculacion['message'], 'already enrolled') !== false || 
                strpos($matriculacion['message'], 'ya inscrito') !== false) {
                error_log("ℹ️ Ya estaba matriculado");
                $resultados['exitosos'][] = [
                    'alumno' => $alumno['nombre'],
                    'user_id' => $user_id,
                    'username' => $username,
                    'estado' => 'ya_matriculado'
                ];
                $resultados['procesados'] = 1;
            } else {
                throw new Exception($matriculacion['message']);
            }
        } else {
            error_log("✅ Matriculado exitosamente");
            $resultados['exitosos'][] = [
                'alumno' => $alumno['nombre'],
                'user_id' => $user_id,
                'username' => $username,
                'estado' => 'matriculado'
            ];
            $resultados['procesados'] = 1;
        }
        
        // Actualizar BD
        $updateQuery = "UPDATE alumno SET moodle_user_id = ? WHERE id = ?";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->execute([$user_id, $alumno_id]);
        
    } catch (Exception $e) {
        error_log("❌ Error: " . $e->getMessage());
        $resultados['errores'][] = [
            'alumno' => $alumno['nombre'],
            'error' => $e->getMessage()
        ];
    }
    
    return $resultados;
}

/**
 * Sincronizar TODOS los alumnos del grupo en PARALELO
 */
function sincronizarAlumnosTodosConcurrente($db, $moodleController, $course_id, $grupo_id) {
    error_log("👥 Sincronizando TODOS los alumnos del grupo $grupo_id en paralelo");
    
    // Obtener todos los alumnos del grupo
    $query = "SELECT DISTINCT a.id, a.nombre, a.email 
              FROM alumno a
              JOIN grupo_alumnos ga ON a.id = ga.alumno_id
              WHERE ga.grupo_id = ?
              ORDER BY a.nombre ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$grupo_id]);
    $alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    error_log("📊 Total alumnos encontrados: " . count($alumnos));
    
    if (empty($alumnos)) {
        throw new Exception('No hay alumnos en este grupo');
    }
    
    $resultados = [
        'success' => true,
        'modo' => 'paralelo',
        'total_alumnos' => count($alumnos),
        'procesados' => 0,
        'exitosos' => [],
        'ya_matriculados' => [],
        'errores' => [],
        'detalle' => [
            'exitosos' => [],
            'ya_matriculados' => [],
            'errores' => []
        ]
    ];
    
    // Preparar solicitudes cURL para procesamiento paralelo
    $mh = curl_multi_init();
    $handles = [];
    $alumnosPorHandle = [];
    
    foreach ($alumnos as $alumno) {
        try {
            $username = ProgramaHelper::generarUsernameMoodle($alumno['nombre']);
            $verificacion = $moodleController->verificarUsuarioExiste($username, $alumno['email']);
            
            $user_id = null;
            
            if ($verificacion['existe']) {
                $user_id = $verificacion['usuario']['id'];
                error_log("  ✅ Usuario existe: $username (ID: $user_id)");
            } else {
                // Generar firstname y lastname de forma robusta
                $nombres = array_filter(explode(' ', trim($alumno['nombre'])));
                $nombres = array_values($nombres); // Re-indexar array
                
                // Asegurar que firstname tenga al menos 2 caracteres
                $firstname = (isset($nombres[0]) && strlen(trim($nombres[0])) >= 2) 
                    ? trim($nombres[0]) 
                    : 'Alumno';
                
                // Asegurar que lastname tenga al menos 2 caracteres
                if (isset($nombres[1]) && strlen(trim($nombres[1])) >= 2) {
                    $lastname = trim($nombres[1]);
                } else if (isset($nombres[2]) && strlen(trim($nombres[2])) >= 2) {
                    $lastname = trim($nombres[2]);
                } else {
                    $lastname = 'Estudiante';
                }
                
                $crear_resultado = $moodleController->crearUsuario([
                    'username' => $username,
                    'firstname' => $firstname,
                    'lastname' => $lastname,
                    'email' => $alumno['email'],
                    'password' => 'Alumno2024!'
                ]);
                
                if ($crear_resultado['success']) {
                    $user_id = $crear_resultado['usuario_id'];
                    error_log("  🆕 Usuario creado: $username (ID: $user_id)");
                } elseif (isset($crear_resultado['usuario_id'])) {
                    $user_id = $crear_resultado['usuario_id'];
                    error_log("  ⚠️ Usuario ya existía: $username (ID: $user_id)");
                }
            }
            
            if ($user_id) {
                // Crear solicitud cURL para matriculación
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, MoodleConfig::getApiUrl());
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                    'wstoken' => MoodleConfig::getToken(),
                    'wsfunction' => 'enrol_manual_enrol_users',
                    'moodlewsrestformat' => 'json',
                    'enrolments[0][roleid]' => 5,
                    'enrolments[0][userid]' => $user_id,
                    'enrolments[0][courseid]' => $course_id
                ]));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 15);
                
                curl_multi_add_handle($mh, $ch);
                $handles[(int)$ch] = $ch;
                $alumnosPorHandle[(int)$ch] = [
                    'alumno' => $alumno,
                    'user_id' => $user_id,
                    'username' => $username
                ];
            }
            
        } catch (Exception $e) {
            error_log("❌ Error preparando alumno: " . $e->getMessage());
            $resultados['errores'][] = $e->getMessage();
            $resultados['detalle']['errores'][] = [
                'alumno' => $alumno['nombre'],
                'error' => $e->getMessage()
            ];
        }
    }
    
    // Ejecutar todas las solicitudes en paralelo
    error_log("🚀 Iniciando procesamiento paralelo de " . count($handles) . " solicitudes...");
    
    $running = null;
    do {
        curl_multi_exec($mh, $running);
        if ($running > 0) {
            curl_multi_select($mh, 0.5);  // 500ms timeout para select
        }
    } while ($running > 0);
    
    // Procesar resultados
    foreach ($handles as $ch) {
        $response = curl_multi_getcontent($ch);
        $info = curl_getinfo($ch);
        $alumnoInfo = $alumnosPorHandle[(int)$ch];
        
        $result = json_decode($response, true);
        
        if ($info['http_code'] === 200 && !isset($result['error'])) {
            $resultados['exitosos'][] = $alumnoInfo;
            $resultados['detalle']['exitosos'][] = $alumnoInfo;
            $resultados['procesados']++;
            
            error_log("  ✅ {$alumnoInfo['alumno']['nombre']} - Matriculado");
            
            // Actualizar BD
            $updateQuery = "UPDATE alumno SET moodle_user_id = ? WHERE id = ?";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->execute([$alumnoInfo['user_id'], $alumnoInfo['alumno']['id']]);
            
        } else if (isset($result['error']) && strpos($result['error'], 'Message was not sent') !== false) {
            // Ignorar error de notificación - el alumno SÍ fue matriculado
            error_log("  ℹ️ {$alumnoInfo['alumno']['nombre']} - Matriculado (error de notificación ignorado)");
            $resultados['exitosos'][] = $alumnoInfo;
            $resultados['detalle']['exitosos'][] = $alumnoInfo;
            $resultados['procesados']++;
            
            // Actualizar BD
            $updateQuery = "UPDATE alumno SET moodle_user_id = ? WHERE id = ?";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->execute([$alumnoInfo['user_id'], $alumnoInfo['alumno']['id']]);
            
        } else if (isset($result['error']) && strpos($result['error'], 'already enrolled') !== false) {
            $resultados['ya_matriculados'][] = $alumnoInfo;
            $resultados['detalle']['ya_matriculados'][] = $alumnoInfo;
            $resultados['procesados']++;
            
            error_log("  ℹ️ {$alumnoInfo['alumno']['nombre']} - Ya matriculado");
            
        } else {
            $errorMsg = $result['message'] ?? $result['error'] ?? 'Error desconocido';
            $resultados['errores'][] = "{$alumnoInfo['alumno']['nombre']}: $errorMsg";
            $resultados['detalle']['errores'][] = [
                'alumno' => $alumnoInfo['alumno']['nombre'],
                'error' => $errorMsg
            ];
            
            error_log("  ❌ {$alumnoInfo['alumno']['nombre']} - Error: $errorMsg");
        }
        
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    
    curl_multi_close($mh);
    
    error_log("✅ Procesamiento paralelo completado");
    error_log("   Procesados: {$resultados['procesados']}, Exitosos: " . count($resultados['exitosos']) . 
              ", Ya matriculados: " . count($resultados['ya_matriculados']) . 
              ", Errores: " . count($resultados['errores']));
    
    return $resultados;
}

?>
