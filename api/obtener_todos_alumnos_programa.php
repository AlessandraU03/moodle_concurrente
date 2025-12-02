<?php
/**
 * API: Obtener todos los alumnos del programa de estudio
 * Archivo: api/obtener_todos_alumnos_programa.php
 */

ini_set('display_errors', 0);
error_reporting(E_ERROR | E_PARSE);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }
    
    $grupo_id = isset($_POST['grupo_id']) ? (int)$_POST['grupo_id'] : null;
    
    error_log("=== OBTENER TODOS ALUMNOS PROGRAMA ===");
    error_log("METHOD: " . $_SERVER['REQUEST_METHOD']);
    error_log("grupo_id: $grupo_id");
    
    if (!$grupo_id || $grupo_id <= 0) {
        throw new Exception('grupo_id inválido');
    }
    
    $database = new Database();
    $db = $database->getConnection();
    
    // Obtener el grupo y la asignatura
    $queryGrupo = "SELECT asignatura_id FROM grupos WHERE id = ?";
    $stmtGrupo = $db->prepare($queryGrupo);
    $stmtGrupo->execute([$grupo_id]);
    $grupo = $stmtGrupo->fetch(PDO::FETCH_ASSOC);
    
    if (!$grupo) {
        throw new Exception('Grupo no encontrado');
    }
    
    $asignatura_id = $grupo['asignatura_id'];
    error_log("asignatura_id: $asignatura_id");
    
    // Obtener el programa_id de la asignatura
    $queryAsig = "SELECT programa_id FROM asignaturas WHERE id = ?";
    $stmtAsig = $db->prepare($queryAsig);
    $stmtAsig->execute([$asignatura_id]);
    $asignatura = $stmtAsig->fetch(PDO::FETCH_ASSOC);
    
    if (!$asignatura) {
        throw new Exception('Asignatura no encontrada');
    }
    
    $programa_id = $asignatura['programa_id'];
    error_log("programa_id: $programa_id");
    
    // Obtener TODOS los alumnos del programa (directamente de la tabla alumno)
    $queryAlumnos = "
        SELECT 
            a.id,
            a.nombre,
            a.matricula,
            a.email,
            a.moodle_user_id,
            p.nombre as programa_nombre,
            a.cuatrimestre
        FROM alumno a
        JOIN programa_estudio p ON a.programa_id = p.id
        WHERE a.programa_id = ?
        ORDER BY a.nombre ASC
    ";
    
    $stmtAlumnos = $db->prepare($queryAlumnos);
    $stmtAlumnos->execute([$programa_id]);
    $alumnos = $stmtAlumnos->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener alumnos ya en este grupo
    $queryEnGrupo = "
        SELECT DISTINCT alumno_id 
        FROM grupo_alumnos 
        WHERE grupo_id = ?
    ";
    $stmtEnGrupo = $db->prepare($queryEnGrupo);
    $stmtEnGrupo->execute([$grupo_id]);
    $alumnosEnGrupo = array_column($stmtEnGrupo->fetchAll(PDO::FETCH_ASSOC), 'alumno_id');
    
    // Marcar cuales están en el grupo
    foreach ($alumnos as &$alumno) {
        $alumno['en_grupo'] = in_array($alumno['id'], $alumnosEnGrupo);
    }
    
    error_log("Total alumnos en programa: " . count($alumnos));
    error_log("Total alumnos en grupo: " . count($alumnosEnGrupo));
    
    echo json_encode([
        'success' => true,
        'programa_id' => $programa_id,
        'grupo_id' => $grupo_id,
        'total_alumnos' => count($alumnos),
        'en_grupo_count' => count($alumnosEnGrupo),
        'alumnos' => $alumnos
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    error_log("❌ Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
