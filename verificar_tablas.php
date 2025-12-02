<?php
require_once 'config/database.php';

$db = (new Database())->getConnection();
$result = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

echo "Tablas en la BD:\n";
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
echo "\n\n";

// Ver estructura de la tabla grupo_alumnos si existe
if (in_array('grupo_alumnos', $result)) {
    echo "Estructura de grupo_alumnos:\n";
    $cols = $db->query('DESCRIBE grupo_alumnos')->fetchAll();
    print_r($cols);
} else {
    echo "❌ Tabla grupo_alumnos NO existe\n";
}

echo "\nTablas de alumnos encontradas:\n";
foreach ($result as $tabla) {
    if (strpos(strtolower($tabla), 'alumno') !== false) {
        echo "  - $tabla\n";
    }
}
?>
