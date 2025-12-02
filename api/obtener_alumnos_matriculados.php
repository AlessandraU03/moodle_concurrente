<?php
/**
 * API: Obtener alumnos matriculados en un curso de Moodle
 * Archivo: api/obtener_alumnos_matriculados.php
 * 
 * NOTA: Obtiene alumnos de nuestra BD que están en el grupo sincronizado,
 * ya que la API de Moodle requiere permisos de admin.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/moodle_config.php';
require_once __DIR__ . '/../controllers/MoodleController.php';
require_once __DIR__ . '/../helpers/ProgramaHelper.php';

header('Content-Type: application/json; charset=utf-8');

error_log("=== OBTENER ALUMNOS MATRICULADOS ===");
error_log("METHOD: " . $_SERVER['REQUEST_METHOD']);
error_log("POST DATA: " . json_encode($_POST));

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido: ' . $_SERVER['REQUEST_METHOD']);
    }
    
    $course_id = $_POST['course_id'] ?? 0;
    $grupo_id = $_POST['grupo_id'] ?? null;
    
    error_log("course_id recibido: " . var_export($course_id, true));
    error_log("grupo_id recibido: " . var_export($grupo_id, true));
    
    // course_id puede ser 0 si el curso no está sincronizado - en ese caso usamos solo la BD
    $course_id = (int)$course_id;
    
    if (!$grupo_id) {
        throw new Exception('grupo_id es requerido para obtener alumnos');
    }
    
    $grupo_id = (int)$grupo_id;
    if ($grupo_id <= 0) {
        throw new Exception('grupo_id debe ser un número positivo');
    }
    
    // Obtener alumnos de nuestra BD
    // Si se proporcionó grupo_id, obtener solo alumnos de ese grupo
    $database = new Database();
    $db = $database->getConnection();
    
    $alumnos_data = [];
    
    if ($grupo_id) {
        // Obtener alumnos del grupo específico CON su moodle_user_id
        $query = "SELECT DISTINCT a.id, a.nombre, a.email, a.matricula, a.moodle_user_id
                  FROM alumno a
                  INNER JOIN grupo_alumnos ga ON a.id = ga.alumno_id
                  WHERE ga.grupo_id = ?
                  ORDER BY a.nombre ASC";
        
        $stmt = $db->prepare($query);
        $stmt->execute([$grupo_id]);
        $alumnos_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        error_log("Alumnos obtenidos del grupo $grupo_id: " . count($alumnos_data));
    } else {
        throw new Exception('grupo_id es requerido para obtener alumnos');
    }
    
    // Convertir a formato Moodle
    $moodleController = new MoodleController();
    $alumnos = [];
    
    foreach ($alumnos_data as $alumno) {
        // Generar username como se hace en matriculación
        $username = ProgramaHelper::generarUsernameMoodle($alumno['nombre']);
        
        // NO verificar en Moodle aquí (sería muy lento)
        // La verificación se hace solo cuando se intenta matricular
        
        // Separar nombre en firstname y lastname
        $nombres = explode(' ', trim($alumno['nombre']));
        $firstname = $nombres[0] ?? 'Alumno';
        $lastname = implode(' ', array_slice($nombres, 1)) ?: $nombres[0];
        
        $alumnos[] = [
            'id' => $alumno['id'],
            'username' => $username,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => $alumno['email'],
            'matricula' => $alumno['matricula'],
            'moodle_user_id' => $alumno['moodle_user_id'] ?? null
        ];
    }
    
    error_log("Total alumnos procesados: " . count($alumnos));
    
    echo json_encode([
        'success' => true,
        'curso_id' => $course_id,
        'grupo_id' => $grupo_id,
        'total_matriculados' => count($alumnos),
        'alumnos' => $alumnos,
        'fuente' => 'base_datos_local'
    ]);
    
} catch (Exception $e) {
    error_log("ERROR: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>


