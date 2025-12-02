<?php
/**
 * API: Matricular todos los alumnos de un grupo en un curso de Moodle
 * Archivo: api/matricular_todos_alumnos.php
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/moodle_config.php';
require_once __DIR__ . '/../controllers/MoodleController.php';
require_once __DIR__ . '/../helpers/ProgramaHelper.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }
    
    $course_id = $_POST['course_id'] ?? null;
    $grupo_id = $_POST['grupo_id'] ?? null;
    
    if (!$course_id || !$grupo_id) {
        throw new Exception('course_id y grupo_id son requeridos');
    }
    
    // Obtener alumnos del grupo de nuestra BD
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT DISTINCT a.id, a.nombre, a.email 
              FROM alumno a
              JOIN grupo_alumnos ga ON a.id = ga.alumno_id
              WHERE ga.grupo_id = ?
              ORDER BY a.nombre ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$grupo_id]);
    $alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($alumnos)) {
        throw new Exception('No hay alumnos en este grupo');
    }
    
    $moodleController = new MoodleController();
    
    $resultados = [
        'exitosos' => [],
        'errores' => [],
        'ya_matriculados' => []
    ];
    
    foreach ($alumnos as $alumno) {
        try {
            // Generar username
            $nombre_completo = $alumno['nombre'];
            $username = ProgramaHelper::generarUsernameMoodle($nombre_completo);
            
            // Verificar si existe en Moodle
            $verificacion = $moodleController->verificarUsuarioExiste($username);
            
            $user_id = null;
            
            if ($verificacion['existe']) {
                $user_id = $verificacion['usuario']['id'];
            } else {
                // Crear alumno
                $nombres = explode(' ', $alumno['nombre']);
                $firstname = $nombres[0] ?? '';
                $lastname = (isset($nombres[1])) ? $nombres[1] : (isset($nombres[0]) ? $nombres[0] : '');
                
                $crear = $moodleController->crearUsuario([
                    'username' => $username,
                    'firstname' => $firstname,
                    'lastname' => $lastname,
                    'email' => $alumno['email'] ?? $username . '@ejemplo.edu',
                    'password' => 'Alumno2024!'
                ]);
                
                if (!$crear['success']) {
                    if (isset($crear['usuario_ya_existe'])) {
                        $user_id = $crear['usuario_id'];
                    } else {
                        throw new Exception($crear['message']);
                    }
                } else {
                    $user_id = $crear['usuario_id'];
                }
            }
            
            // Matricular
            $matricula = $moodleController->matricularUsuario($user_id, $course_id, 5);
            
            if ($matricula['success']) {
                $resultados['exitosos'][] = [
                    'nombre' => $alumno['nombre'],
                    'username' => $username,
                    'user_id' => $user_id
                ];
            } else {
                if (strpos($matricula['message'], 'already enrolled') !== false || 
                    strpos($matricula['message'], 'ya inscrito') !== false) {
                    $resultados['ya_matriculados'][] = [
                        'nombre' => $alumno['nombre'],
                        'username' => $username
                    ];
                } else {
                    throw new Exception($matricula['message']);
                }
            }
            
        } catch (Exception $e) {
            $resultados['errores'][] = [
                'nombre' => $alumno['nombre'],
                'error' => $e->getMessage()
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'total_alumnos' => count($alumnos),
        'matriculados' => count($resultados['exitosos']),
        'ya_matriculados' => count($resultados['ya_matriculados']),
        'errores_count' => count($resultados['errores']),
        'detalle' => $resultados
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
