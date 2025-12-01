<?php
/**
 * Verificar estructura exacta de la tabla asignaturas
 */
require_once '../config/database.php';

echo "<style>
body { font-family: Arial; margin: 20px; background: #f5f5f5; }
.container { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
h2 { color: #333; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
table { border-collapse: collapse; width: 100%; margin: 10px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background: #667eea; color: white; }
.info { background: #e7f3ff; border: 1px solid #b3d9ff; padding: 10px; margin: 10px 0; }
</style>";

echo "<div class='container'>";
echo "<h2>📋 Estructura de tabla 'asignaturas'</h2>";

$database = new Database();
$db = $database->getConnection();

try {
    $stmt = $db->query("DESCRIBE asignaturas");
    $columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($columnas) > 0) {
        echo "<table>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        foreach ($columnas as $col) {
            echo "<tr>";
            echo "<td><strong>" . $col['Field'] . "</strong></td>";
            echo "<td>" . $col['Type'] . "</td>";
            echo "<td>" . $col['Null'] . "</td>";
            echo "<td>" . ($col['Key'] ?? '') . "</td>";
            echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
            echo "<td>" . ($col['Extra'] ?? '') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<div class='info'>";
        echo "<strong>✅ Columnas encontradas:</strong> ";
        echo implode(', ', array_map(fn($c) => '<code>' . $c['Field'] . '</code>', $columnas));
        echo "</div>";
    } else {
        echo "<p style='color: red;'>❌ La tabla no existe</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "</div>";

echo "<div class='container'>";
echo "<h2>📊 Datos en tabla 'asignaturas'</h2>";

try {
    $stmt = $db->query("SELECT COUNT(*) as total FROM asignaturas");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total de registros: <strong>" . $result['total'] . "</strong></p>";
    
    // Mostrar primeros 5 registros
    $stmt = $db->query("SELECT * FROM asignaturas LIMIT 5");
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($registros) > 0) {
        echo "<table>";
        echo "<tr>";
        foreach (array_keys($registros[0]) as $col) {
            echo "<th>$col</th>";
        }
        echo "</tr>";
        
        foreach ($registros as $reg) {
            echo "<tr>";
            foreach ($reg as $val) {
                echo "<td>" . htmlspecialchars($val ?? 'NULL') . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "</div>";
?>
