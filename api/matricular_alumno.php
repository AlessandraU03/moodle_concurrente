<?php
/**
 * API: Matricular un alumno en un curso de Moodle
 * Archivo: api/matricular_alumno.php
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/moodle_config.php';
require_once __DIR__ . '/../controllers/MoodleController.php';
require_once __DIR__ . '/../helpers/ProgramaHelper.php';

header('Content-Type: application/json; charset=utf-8');

error_log("=== MATRICULAR ALUMNO API ===");
error_log("REQUEST METHOD: " . $_SERVER['REQUEST_METHOD']);
error_log("POST DATA: " . json_encode($_POST));
error_log("RAW INPUT: " . file_get_contents('php://input'));

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }
    
    $course_id = $_POST['course_id'] ?? null;
    $alumno_id_sistema = $_POST['alumno_id'] ?? null; // ID del alumno en nuestra BD
    
    error_log("course_id: " . var_export($course_id, true));
    error_log("alumno_id: " . var_export($alumno_id_sistema, true));
    
    // Validar que course_id sea un número válido
    if (!$course_id || !is_numeric($course_id)) {
        http_response_code(400);
        throw new Exception('course_id debe ser un número válido. Recibido: ' . var_export($course_id, true));
    }
    
    if (!$alumno_id_sistema) {
        http_response_code(400);
        throw new Exception('alumno_id es requerido');
    }
    
    $course_id = (int)$course_id;
    $alumno_id_sistema = (int)$alumno_id_sistema;
    
    // Obtener datos del alumno de nuestra BD
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT id, nombre, email FROM alumno WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$alumno_id_sistema]);
    $alumno = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$alumno) {
        throw new Exception('Alumno no encontrado en la base de datos');
    }
    
    $moodleController = new MoodleController();
    
    // Generar username para el alumno
    $nombre_completo = $alumno['nombre'];
    $username = ProgramaHelper::generarUsernameMoodle($nombre_completo);
    
    // Verificar si el alumno existe en Moodle (pasando también email real)
    $verificacion = $moodleController->verificarUsuarioExiste($username, $alumno['email']);
    
    $user_id = null;
    
    if ($verificacion['existe']) {
        // Alumno ya existe, obtener su ID
        $user_id = $verificacion['usuario']['id'];
    } else {
        // Crear alumno en Moodle
        $nombres = explode(' ', $alumno['nombre']);
        
        $firstname = $nombres[0] ?? 'Alumno';
        $lastname = (isset($nombres[1])) ? $nombres[1] : (isset($nombres[0]) ? $nombres[0] : 'Alumno');
        
        $crear_resultado = $moodleController->crearUsuario([
            'username' => $username,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => $alumno['email'] ?? $username . '@ejemplo.edu',
            'password' => 'Alumno2024!' // Contraseña por defecto
        ]);
        
        if (!$crear_resultado['success']) {
            // Si no es porque el usuario ya existe, lanzar error
            if (!isset($crear_resultado['usuario_ya_existe'])) {
                throw new Exception('Error creando usuario: ' . ($crear_resultado['message'] ?? 'Error desconocido'));
            }
            // Si existe, obtener su ID
            $user_id = $crear_resultado['usuario_id'] ?? null;
        } else {
            $user_id = $crear_resultado['usuario_id'];
        }
    }
    
    if (!$user_id) {
        throw new Exception('No se pudo obtener el ID del usuario en Moodle');
    }
    
    // Matricular al alumno en el curso (roleid = 5 es estudiante)
    $matriculacion = $moodleController->matricularUsuario($user_id, $course_id, 5);
    
    if (!$matriculacion['success']) {
        // Si el error es que ya está matriculado, no es un error real
        if (strpos($matriculacion['message'], 'already enrolled') !== false || 
            strpos($matriculacion['message'], 'ya inscrito') !== false) {
            echo json_encode([
                'success' => true,
                'mensaje' => 'El alumno ya estaba matriculado en este curso',
                'user_id' => $user_id,
                'ya_matriculado' => true
            ]);
            exit;
        }
        throw new Exception('Error matriculando alumno: ' . $matriculacion['message']);
    }
    
    echo json_encode([
        'success' => true,
        'user_id' => $user_id,
        'username' => $username,
        'alumno_nombre' => $alumno['nombre'],
        'mensaje' => 'Alumno matriculado exitosamente'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
