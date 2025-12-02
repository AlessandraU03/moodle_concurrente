<?php
/**
 * API: Vincular usuario de Moodle con registro local
 * Archivo: api/vincular_usuario_moodle.php
 */

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }
    
    $tipo_usuario = $_POST['tipo_usuario'] ?? null; // 'docente' o 'alumno'
    $id_local = $_POST['id_local'] ?? null;
    $id_moodle = $_POST['id_moodle'] ?? null;
    
    if (!$tipo_usuario || !$id_local || !$id_moodle) {
        throw new Exception('tipo_usuario, id_local e id_moodle son requeridos');
    }
    
    if (!in_array($tipo_usuario, ['docente', 'alumno'])) {
        throw new Exception('tipo_usuario debe ser docente o alumno');
    }
    
    $database = new Database();
    $db = $database->getConnection();
    
    // Determinar tabla y columna
    $tabla = ($tipo_usuario === 'docente') ? 'docente' : 'alumno';
    $columna = ($tipo_usuario === 'docente') ? 'moodle_user_id' : 'moodle_user_id';
    
    // Validar que el registro existe localmente
    $query = "SELECT id FROM $tabla WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$id_local]);
    $registro = $stmt->fetch();
    
    if (!$registro) {
        throw new Exception("$tipo_usuario con ID $id_local no encontrado");
    }
    
    // Actualizar
    $update_query = "UPDATE $tabla SET $columna = ? WHERE id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([$id_moodle, $id_local]);
    
    echo json_encode([
        'success' => true,
        'mensaje' => "$tipo_usuario vinculado exitosamente",
        'id_local' => $id_local,
        'id_moodle' => $id_moodle
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
