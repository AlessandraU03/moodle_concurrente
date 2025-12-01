<?php
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->getConnection();

$stmt = $db->query("SELECT id, nombre FROM programa_estudio");
$programas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Programas y sus prefijos sugeridos</h2>";
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Nombre Programa</th><th>Prefijo Actual (3 letras)</th><th>¿Prefieres otro?</th></tr>";

foreach ($programas as $prog) {
    $prefijo = strtoupper(substr($prog['nombre'], 0, 3));
    echo "<tr>";
    echo "<td>" . $prog['id'] . "</td>";
    echo "<td>" . $prog['nombre'] . "</td>";
    echo "<td><strong>$prefijo</strong></td>";
    echo "<td><input type='text' placeholder='Prefijo personalizado'></td>";
    echo "</tr>";
}

echo "</table>";

echo "<h3>Ejemplo: Si tu programa es 'Ingeniería Mecatrónica' y quieres que use 'MCS':</h3>";
echo "<p>Entonces cada asignatura tendrá código como: <strong>MCS-01-234</strong>, <strong>MCS-02-567</strong>, etc.</p>";
echo "<p>¿Cuál es el prefijo que quieres para cada programa?</p>";
?>
