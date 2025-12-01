<?php
/**
 * API: Obtener asignaturas por programa
 * api/get_asignaturas_por_programa.php
 * 
 * Retorna TODAS las asignaturas de un programa sin necesidad de especificar cuatrimestre
 * Usado por el formulario de creación de grupos
 */

ob_clean();
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';

$programa_id = $_GET['programa_id'] ?? $_POST['programa_id'] ?? null;

if (!$programa_id) {
    echo json_encode([
        'success' => false,
        'error' => 'Parámetro requerido: programa_id'
    ]);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Obtener TODAS las asignaturas del programa
$query = "SELECT id, nombre, codigo, cuatrimestre, programa_id
          FROM asignaturas 
          WHERE programa_id = :programa_id
          ORDER BY cuatrimestre, nombre";    $stmt = $db->prepare($query);
    $stmt->bindParam(':programa_id', $programa_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $asignaturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'programa_id' => (int)$programa_id,
        'total' => count($asignaturas),
        'asignaturas' => $asignaturas
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
