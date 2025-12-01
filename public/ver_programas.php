<?php
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->getConnection();

$stmt = $db->query("SELECT id, nombre, cuatrimestres FROM programa_estudio");
$programas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Programas de Estudio</h2>";
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Nombre</th><th>Cuatrimestres</th><th>Prefijo (primeras 3 letras)</th></tr>";

foreach ($programas as $prog) {
    $prefijo = strtoupper(substr($prog['nombre'], 0, 3));
    echo "<tr>";
    echo "<td>" . $prog['id'] . "</td>";
    echo "<td>" . $prog['nombre'] . "</td>";
    echo "<td>" . $prog['cuatrimestres'] . "</td>";
    echo "<td><strong>$prefijo</strong></td>";
    echo "</tr>";
}

echo "</table>";

echo "<h3>Ejemplos de códigos que se generarían:</h3>";
foreach ($programas as $prog) {
    $prefijo = strtoupper(substr($prog['nombre'], 0, 3));
    echo "<p><strong>" . $prog['nombre'] . ":</strong><br>";
    echo "- Código asignatura: <code>" . $prefijo . "-01-001</code><br>";
    echo "- Email docente: <code>nombre@docentes." . strtolower($prefijo) . ".edu.mx</code><br>";
    echo "- Email alumno: <code>nombre.matricula@alumnos." . strtolower($prefijo) . ".edu.mx</code>";
    echo "</p>";
}
?>
