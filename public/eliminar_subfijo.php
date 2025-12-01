<?php
/**
 * Script para eliminar la columna subfijo de programa_estudio
 */
require_once __DIR__ . '/../config/database.php';

echo "<style>
body { font-family: Arial; margin: 20px; background: #f5f5f5; }
.container { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
h2 { color: #333; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
.success { color: green; font-weight: bold; }
.error { color: red; font-weight: bold; }
.warning { color: orange; font-weight: bold; }
table { border-collapse: collapse; width: 100%; margin: 10px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background: #667eea; color: white; }
</style>";

echo "<div class='container'>";
echo "<h2>🔨 Eliminando columna 'subfijo' de programa_estudio</h2>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // 1. Verificar si la columna existe
    echo "<p><strong>1. Verificando estructura actual...</strong></p>";
    $stmt = $db->query("DESCRIBE programa_estudio");
    $columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $tiene_subfijo = false;
    foreach ($columnas as $col) {
        if ($col['Field'] === 'subfijo') {
            $tiene_subfijo = true;
            break;
        }
    }
    
    if ($tiene_subfijo) {
        echo "<p class='warning'>⚠️ Encontrada columna 'subfijo', procediendo a eliminarla...</p>";
        
        // 2. Eliminar índice si existe
        try {
            $db->exec("DROP INDEX idx_programa_subfijo ON programa_estudio");
            echo "<p class='success'>✅ Índice eliminado</p>";
        } catch (Exception $e) {
            echo "<p class='warning'>⚠️ Índice no encontrado (no importa)</p>";
        }
        
        // 3. Eliminar columna
        $db->exec("ALTER TABLE programa_estudio DROP COLUMN subfijo");
        echo "<p class='success'>✅ Columna 'subfijo' eliminada correctamente</p>";
    } else {
        echo "<p class='warning'>⚠️ La columna 'subfijo' ya fue eliminada anteriormente</p>";
    }
    
    // 4. Mostrar estructura final
    echo "<p><strong>2. Estructura final de programa_estudio:</strong></p>";
    $stmt = $db->query("DESCRIBE programa_estudio");
    $columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columnas as $col) {
        echo "<tr>";
        echo "<td>" . $col['Field'] . "</td>";
        echo "<td>" . $col['Type'] . "</td>";
        echo "<td>" . $col['Null'] . "</td>";
        echo "<td>" . ($col['Key'] ?? '') . "</td>";
        echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 5. Mostrar datos
    echo "<p><strong>3. Programas de estudio actuales:</strong></p>";
    $stmt = $db->query("SELECT id, nombre, cuatrimestres FROM programa_estudio");
    $programas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Nombre</th><th>Cuatrimestres</th></tr>";
    foreach ($programas as $prog) {
        echo "<tr>";
        echo "<td>" . $prog['id'] . "</td>";
        echo "<td>" . $prog['nombre'] . "</td>";
        echo "<td>" . $prog['cuatrimestres'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p class='success'>✅ COMPLETADO: Ahora el sistema funcionará sin necesitar el atributo 'subfijo'</p>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "</div>";
?>
