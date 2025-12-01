<?php
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<style>
body { font-family: Arial; margin: 20px; background: #f5f5f5; }
.container { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
h2 { color: #333; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
table { border-collapse: collapse; width: 100%; margin: 10px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background: #667eea; color: white; }
</style>";

echo "<div class='container'>";
echo "<h2>📊 PROGRAMAS Y ASIGNATURAS</h2>";

// Ver todos los programas
$query_prog = "SELECT id, nombre, subfijo FROM programa_estudio";
$stmt_prog = $db->prepare($query_prog);
$stmt_prog->execute();
$programas = $stmt_prog->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Programas Disponibles</h3>";
echo "<table>";
echo "<tr><th>ID</th><th>Nombre</th><th>Subfijo</th><th>Total Asignaturas</th></tr>";

foreach ($programas as $prog) {
    $query_count = "SELECT COUNT(*) as total FROM asignaturas WHERE programa_id = ?";
    $stmt_count = $db->prepare($query_count);
    $stmt_count->execute([$prog['id']]);
    $count = $stmt_count->fetch(PDO::FETCH_ASSOC);
    
    echo "<tr>";
    echo "<td><strong>" . $prog['id'] . "</strong></td>";
    echo "<td>" . $prog['nombre'] . "</td>";
    echo "<td>" . $prog['subfijo'] . "</td>";
    echo "<td><strong>" . $count['total'] . " asignaturas</strong></td>";
    echo "</tr>";
}
echo "</table>";

echo "</div>";

// Ver asignaturas por programa
echo "<div class='container'>";
echo "<h3>Asignaturas por Programa</h3>";

foreach ($programas as $prog) {
    $query_asig = "SELECT id, nombre, codigo, cuatrimestre FROM asignaturas 
                   WHERE programa_id = ? 
                   ORDER BY cuatrimestre, nombre";
    $stmt_asig = $db->prepare($query_asig);
    $stmt_asig->execute([$prog['id']]);
    $asignaturas = $stmt_asig->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h4>📚 " . $prog['nombre'] . " (ID: " . $prog['id'] . ")</h4>";
    
    if (count($asignaturas) > 0) {
        echo "<table>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Código</th><th>Cuatrimestre</th></tr>";
        foreach ($asignaturas as $asig) {
            echo "<tr>";
            echo "<td>" . $asig['id'] . "</td>";
            echo "<td>" . $asig['nombre'] . "</td>";
            echo "<td>" . $asig['codigo'] . "</td>";
            echo "<td>" . $asig['cuatrimestre'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: #666; font-style: italic;'>Sin asignaturas registradas</p>";
    }
}

echo "</div>";

echo "<div class='container'>";
echo "<h2>🔗 Links Rápidos</h2>";
echo "<p>";
foreach ($programas as $prog) {
    echo "<a href='alta_asignaturas.php?programa_id=" . $prog['id'] . "' style='display:inline-block; margin:5px; padding:10px; background:#667eea; color:white; text-decoration:none; border-radius:5px;'>";
    echo "Ver " . $prog['nombre'];
    echo "</a><br>";
}
echo "</p>";
echo "</div>";

?>
