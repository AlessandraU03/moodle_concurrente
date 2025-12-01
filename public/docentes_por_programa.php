<?php
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h2>Docentes y sus Programas (a través de grupos)</h2>";

$query = "
SELECT DISTINCT 
    d.id,
    d.nombre,
    d.email,
    p.nombre as programa,
    COUNT(g.id) as cantidad_grupos
FROM docente d
LEFT JOIN grupos g ON g.docente_id = d.id
LEFT JOIN asignaturas a ON a.id = g.asignatura_id
LEFT JOIN programa_estudio p ON p.id = a.programa_id
GROUP BY d.id, d.nombre, d.email, p.nombre
ORDER BY d.id, p.nombre
";

$stmt = $db->query($query);
$resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID Docente</th><th>Nombre</th><th>Email Actual</th><th>Programa</th><th>Grupos</th></tr>";

$docente_anterior = null;
foreach ($resultados as $row) {
    echo "<tr>";
    if ($row['id'] != $docente_anterior) {
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['nombre'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        $docente_anterior = $row['id'];
    } else {
        echo "<td></td><td></td><td></td>";
    }
    echo "<td>" . ($row['programa'] ?? 'Sin asignación') . "</td>";
    echo "<td>" . $row['cantidad_grupos'] . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<h2>Docentes sin grupos asignados</h2>";
$query2 = "
SELECT d.id, d.nombre, d.email
FROM docente d
LEFT JOIN grupos g ON g.docente_id = d.id
WHERE g.id IS NULL
ORDER BY d.id
";

$stmt2 = $db->query($query2);
$sin_grupos = $stmt2->fetchAll(PDO::FETCH_ASSOC);

if (count($sin_grupos) > 0) {
    echo "<p>Total: " . count($sin_grupos) . " docentes sin grupos</p>";
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>Nombre</th><th>Email</th></tr>";
    foreach ($sin_grupos as $doc) {
        echo "<tr>";
        echo "<td>" . $doc['id'] . "</td>";
        echo "<td>" . $doc['nombre'] . "</td>";
        echo "<td>" . $doc['email'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>Todos los docentes tienen al menos un grupo asignado.</p>";
}
?>
