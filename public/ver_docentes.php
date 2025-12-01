<?php
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h2>Estructura de tabla 'docente'</h2>";
$stmt = $db->query("DESCRIBE docente");
$columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
foreach ($columnas as $col) {
    echo "<tr>";
    echo "<td>" . $col['Field'] . "</td>";
    echo "<td>" . $col['Type'] . "</td>";
    echo "<td>" . $col['Null'] . "</td>";
    echo "<td>" . ($col['Key'] ?? '') . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>Docentes actuales con sus emails</h2>";
$stmt = $db->query("SELECT id, nombre, email FROM docente LIMIT 10");
$docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Nombre</th><th>Email Actual</th></tr>";
foreach ($docentes as $doc) {
    echo "<tr>";
    echo "<td>" . $doc['id'] . "</td>";
    echo "<td>" . $doc['nombre'] . "</td>";
    echo "<td>" . $doc['email'] . "</td>";
    echo "</tr>";
}
echo "</table>";
?>
