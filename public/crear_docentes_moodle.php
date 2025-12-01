<?php
/**
 * Script para crear docentes en Moodle y asignarlos a asignaturas
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/moodle_config.php';
require_once __DIR__ . '/../controllers/MoodleController.php';

$database = new Database();
$db = $database->getConnection();

echo "<style>
body { font-family: Arial; margin: 20px; background: #f5f5f5; }
.container { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
h2 { color: #333; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
.success { color: green; }
.error { color: red; }
.warning { color: orange; }
table { border-collapse: collapse; width: 100%; margin: 10px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background: #667eea; color: white; }
</style>";

echo "<div class='container'>";
echo "<h2>🔄 Creando docentes en Moodle</h2>";

try {
    $controller = new MoodleController();
    
    // 1. Obtener docentes que no tienen moodle_user_id
    $query = "SELECT d.id, d.nombre, d.email 
              FROM docente d
              WHERE d.moodle_user_id IS NULL
              ORDER BY d.id";
    
    $stmt = $db->query($query);
    $docentes_sin_moodle = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Encontrados " . count($docentes_sin_moodle) . " docentes sin crear en Moodle</p>";
    
    echo "<table>";
    echo "<tr><th>ID BD</th><th>Nombre</th><th>Email</th><th>Usuario Moodle</th><th>Estado</th></tr>";
    
    $creados = 0;
    
    foreach ($docentes_sin_moodle as $doc) {
        // Generar username
        $username = str_replace([' ', '.', '@'], '', strtolower($doc['email']));
        $username = substr($username, 0, 30);
        
        // Dividir nombre en firstname y lastname
        $nombres = explode(' ', $doc['nombre']);
        $firstname = $nombres[0] ?? 'Docente';
        $lastname = implode(' ', array_slice($nombres, 1)) ?: 'Usuario';
        
        // Crear usuario en Moodle
        try {
            $resultado = $controller->crearUsuario([
                'username' => $username,
                'password' => 'Docente2024!',
                'firstname' => $firstname,
                'lastname' => $lastname,
                'email' => $doc['email']
            ]);
            
            if ($resultado['success'] || isset($resultado['usuario_id'])) {
                $moodle_user_id = $resultado['usuario_id'];
                
                // Actualizar BD con el ID de Moodle
                $update_stmt = $db->prepare("UPDATE docente SET moodle_user_id = :moodle_id WHERE id = :id");
                $update_stmt->bindParam(':moodle_id', $moodle_user_id);
                $update_stmt->bindParam(':id', $doc['id']);
                $update_stmt->execute();
                
                echo "<tr>";
                echo "<td>" . $doc['id'] . "</td>";
                echo "<td>" . $doc['nombre'] . "</td>";
                echo "<td>" . $doc['email'] . "</td>";
                echo "<td><strong>" . $username . "</strong></td>";
                echo "<td class='success'>✅ Creado - ID: " . $moodle_user_id . "</td>";
                echo "</tr>";
                $creados++;
            } else if ($resultado['usuario_ya_existe'] ?? false) {
                // Usuario ya existe
                $moodle_user_id = $resultado['usuario_id'];
                
                $update_stmt = $db->prepare("UPDATE docente SET moodle_user_id = :moodle_id WHERE id = :id");
                $update_stmt->bindParam(':moodle_id', $moodle_user_id);
                $update_stmt->bindParam(':id', $doc['id']);
                $update_stmt->execute();
                
                echo "<tr>";
                echo "<td>" . $doc['id'] . "</td>";
                echo "<td>" . $doc['nombre'] . "</td>";
                echo "<td>" . $doc['email'] . "</td>";
                echo "<td><strong>" . $username . "</strong></td>";
                echo "<td class='warning'>⚠️ Ya existe - ID: " . $moodle_user_id . "</td>";
                echo "</tr>";
                $creados++;
            } else {
                echo "<tr>";
                echo "<td>" . $doc['id'] . "</td>";
                echo "<td>" . $doc['nombre'] . "</td>";
                echo "<td>" . $doc['email'] . "</td>";
                echo "<td>" . $username . "</td>";
                echo "<td class='error'>❌ Error: " . ($resultado['message'] ?? 'Desconocido') . "</td>";
                echo "</tr>";
            }
        } catch (Exception $e) {
            echo "<tr>";
            echo "<td>" . $doc['id'] . "</td>";
            echo "<td>" . $doc['nombre'] . "</td>";
            echo "<td>" . $doc['email'] . "</td>";
            echo "<td>" . $username . "</td>";
            echo "<td class='error'>❌ Excepción: " . $e->getMessage() . "</td>";
            echo "</tr>";
        }
    }
    
    echo "</table>";
    
    echo "<p class='success'><strong>✅ Se crearon/vincularon " . $creados . " docentes en Moodle</strong></p>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "</div>";

echo "<div class='container'>";
echo "<h2>📋 Relación docente_asignaturas</h2>";

try {
    // Ver estructura de tabla docente_asignaturas
    $stmt = $db->query("DESCRIBE docente_asignaturas");
    $columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($columnas) > 0) {
        echo "<p>Estructura de la tabla:</p>";
        echo "<table>";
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
    }
} catch (Exception $e) {
    echo "<p class='warning'>⚠️ Tabla docente_asignaturas no existe o no es accesible</p>";
}

echo "</div>";
?>
