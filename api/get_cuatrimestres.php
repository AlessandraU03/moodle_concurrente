<?php
/**
 * API: Obtener número de cuatrimestres de un programa
 * api/get_cuatrimestres.php
 */

ob_clean();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';

$programa_id = $_POST['programa_id'] ?? $_GET['programa_id'] ?? null;

if (!$programa_id) {
    echo json_encode([
        'success' => false,
        'error' => 'Se requiere programa_id'
    ]);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT cuatrimestres FROM programa_estudio WHERE id = :id LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $programa_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($row) {
        echo json_encode([
            'success' => true,
            'cuatrimestres' => (int)$row['cuatrimestres']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Programa no encontrado'
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Error en servidor: ' . $e->getMessage()
    ]);
}
?>