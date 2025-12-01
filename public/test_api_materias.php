<?php
/**
 * Prueba de API: get_materias.php
 */
require_once '../config/database.php';
require_once '../models/Asignatura.php';

$database = new Database();
$db = $database->getConnection();

echo "<style>
body { font-family: Arial; margin: 20px; background: #f5f5f5; }
.container { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
h2 { color: #333; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
table { border-collapse: collapse; width: 100%; margin: 10px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background: #667eea; color: white; }
.success { background: #d4edda; padding: 10px; border-radius: 5px; }
pre { background: #f5f5f5; padding: 10px; overflow: auto; }
</style>";

echo "<div class='container'>";
echo "<h2>🧪 Test: API get_materias.php</h2>";

// Probar con Software programa_id=1, cuatrimestre=1
$programa_id = 1;
$cuatrimestre = 1;

echo "<p><strong>Probando:</strong> programa_id=$programa_id, cuatrimestre=$cuatrimestre</p>";

$asignatura = new Asignatura($db);
$stmt = $asignatura->getConGrupos($programa_id, $cuatrimestre);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<p>Total de filas retornadas: <strong>" . count($rows) . "</strong></p>";

if (count($rows) > 0) {
    echo "<div class='success'>✅ Asignaturas encontradas</div>";
    
    echo "<h3>Detalles:</h3>";
    echo "<table>";
    echo "<tr>";
    echo "<th>Asignatura ID</th>";
    echo "<th>Nombre</th>";
    echo "<th>Código</th>";
    echo "<th>Grupo ID</th>";
    echo "<th>Grupo Nombre</th>";
    echo "<th>Docente</th>";
    echo "<th>Alumnos</th>";
    echo "</tr>";
    
    foreach ($rows as $row) {
        echo "<tr>";
        echo "<td>" . $row['asignatura_id'] . "</td>";
        echo "<td>" . $row['asignatura_nombre'] . "</td>";
        echo "<td>" . $row['asignatura_codigo'] . "</td>";
        echo "<td>" . ($row['grupo_id'] ?? 'NULL') . "</td>";
        echo "<td>" . ($row['grupo_nombre'] ?? 'SIN GRUPO') . "</td>";
        echo "<td>" . ($row['docente_nombre'] ?? '-') . "</td>";
        echo "<td>" . ($row['total_alumnos'] ?? '0') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>❌ No hay asignaturas</p>";
}

echo "</div>";

?>
