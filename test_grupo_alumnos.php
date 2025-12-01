<?php
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

try {
    // Total de registros en grupo_alumnos
    $result = $conn->query('SELECT COUNT(*) as total FROM grupo_alumnos')->fetch(PDO::FETCH_ASSOC);
    echo "Total registros grupo_alumnos: " . $result['total'] . "\n";
    
    // Alumnos del grupo 100
    $result2 = $conn->query('SELECT COUNT(*) as total FROM grupo_alumnos WHERE grupo_id = 100')->fetch(PDO::FETCH_ASSOC);
    echo "Alumnos grupo 100: " . $result2['total'] . "\n";
    
    // Verificar si grupo 100 existe
    $result3 = $conn->query('SELECT * FROM grupos WHERE id = 100')->fetch(PDO::FETCH_ASSOC);
    if ($result3) {
        echo "Grupo 100: " . $result3['nombre'] . "\n";
    } else {
        echo "Grupo 100 NO existe\n";
    }
    
    // Total de grupos
    $result4 = $conn->query('SELECT COUNT(*) as total FROM grupos')->fetch(PDO::FETCH_ASSOC);
    echo "Total de grupos en BD: " . $result4['total'] . "\n";
    
    // Verificar estructura de grupo_alumnos
    echo "\n--- Primeros 5 registros grupo_alumnos ---\n";
    $result5 = $conn->query('SELECT * FROM grupo_alumnos LIMIT 5');
    while ($row = $result5->fetch(PDO::FETCH_ASSOC)) {
        echo "Grupo: " . $row['grupo_id'] . " | Alumno: " . $row['alumno_id'] . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
