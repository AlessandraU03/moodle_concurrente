<?php
/**
 * Test del API get_asignaturas_por_programa.php
 */
require_once '../config/database.php';

echo "<style>
body { font-family: Arial; margin: 20px; background: #f5f5f5; }
.container { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
h2 { color: #333; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
table { border-collapse: collapse; width: 100%; margin: 10px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background: #667eea; color: white; }
pre { background: #f5f5f5; padding: 10px; overflow: auto; }
</style>";

echo "<div class='container'>";
echo "<h2>🧪 Test: API get_asignaturas_por_programa.php</h2>";

$database = new Database();
$db = $database->getConnection();

// Probar con Mecatrónica (programa_id=2)
$programa_id = 2;

echo "<p><strong>Probando con programa_id=$programa_id (Mecatrónica)</strong></p>";

$query = "SELECT id, nombre, codigo, cuatrimestre, programa_id
          FROM asignaturas 
          WHERE programa_id = :programa_id
          ORDER BY cuatrimestre, nombre";

$stmt = $db->prepare($query);
$stmt->bindParam(':programa_id', $programa_id, PDO::PARAM_INT);
$stmt->execute();

$asignaturas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<p>Total de asignaturas encontradas: <strong>" . count($asignaturas) . "</strong></p>";

if (count($asignaturas) > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>Nombre</th><th>Código</th><th>Cuatrimestre</th><th>Subfijo</th></tr>";
    foreach ($asignaturas as $a) {
        echo "<tr>";
        echo "<td>" . $a['id'] . "</td>";
        echo "<td>" . $a['nombre'] . "</td>";
        echo "<td>" . $a['codigo'] . "</td>";
        echo "<td>" . $a['cuatrimestre'] . "</td>";
        echo "<td>" . $a['subfijo'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>❌ No hay asignaturas</p>";
}

echo "</div>";

echo "<div class='container'>";
echo "<h2>📤 Respuesta JSON que enviaría el API</h2>";

$response = [
    'success' => true,
    'programa_id' => (int)$programa_id,
    'total' => count($asignaturas),
    'asignaturas' => $asignaturas
];

echo "<pre>" . json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";

echo "</div>";

?>
