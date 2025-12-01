<?php
/**
 * Actualizar emails de docentes basándose en sus programas
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/ProgramaHelper.php';

$database = new Database();
$db = $database->getConnection();

echo "<style>
body { font-family: Arial; margin: 20px; background: #f5f5f5; }
.container { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
h2 { color: #333; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
.success { color: green; }
.warning { color: orange; }
.error { color: red; }
table { border-collapse: collapse; width: 100%; margin: 10px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background: #667eea; color: white; }
</style>";

echo "<div class='container'>";
echo "<h2>🔄 Actualizando emails de docentes según su programa</h2>";

try {
    // 1. Obtener docentes con sus programas
    $query = "
    SELECT DISTINCT 
        d.id,
        d.nombre,
        d.email as email_actual,
        p.nombre as programa
    FROM docente d
    LEFT JOIN grupos g ON g.docente_id = d.id
    LEFT JOIN asignaturas a ON a.id = g.asignatura_id
    LEFT JOIN programa_estudio p ON p.id = a.programa_id
    WHERE g.id IS NOT NULL
    ORDER BY d.id
    ";
    
    $stmt = $db->query($query);
    $docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Encontrados " . count($docentes) . " docentes con grupos asignados</p>";
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Nombre</th><th>Programa</th><th>Email Anterior</th><th>Email Nuevo</th><th>Estado</th></tr>";
    
    $actualizados = 0;
    
    foreach ($docentes as $doc) {
        // Generar email dinámico
        $email_nuevo = ProgramaHelper::generarEmailDocente($doc['nombre'], $doc['programa']);
        
        // Actualizar en BD
        $update_stmt = $db->prepare("UPDATE docente SET email = :email WHERE id = :id");
        $update_stmt->bindParam(':email', $email_nuevo);
        $update_stmt->bindParam(':id', $doc['id']);
        
        if ($update_stmt->execute()) {
            echo "<tr>";
            echo "<td>" . $doc['id'] . "</td>";
            echo "<td>" . $doc['nombre'] . "</td>";
            echo "<td>" . $doc['programa'] . "</td>";
            echo "<td>" . $doc['email_actual'] . "</td>";
            echo "<td><strong>" . $email_nuevo . "</strong></td>";
            echo "<td class='success'>✅ Actualizado</td>";
            echo "</tr>";
            $actualizados++;
        } else {
            echo "<tr>";
            echo "<td>" . $doc['id'] . "</td>";
            echo "<td>" . $doc['nombre'] . "</td>";
            echo "<td>" . $doc['programa'] . "</td>";
            echo "<td>" . $doc['email_actual'] . "</td>";
            echo "<td>" . $email_nuevo . "</td>";
            echo "<td class='error'>❌ Error</td>";
            echo "</tr>";
        }
    }
    
    echo "</table>";
    
    echo "<p class='success'><strong>✅ Se actualizaron " . $actualizados . " emails de docentes</strong></p>";
    
    // 2. Para docentes sin asignación, asignarles Software por defecto
    echo "<h3>Docentes sin asignación (asignando Software por defecto)</h3>";
    
    $query_sin = "
    SELECT d.id, d.nombre, d.email
    FROM docente d
    LEFT JOIN grupos g ON g.docente_id = d.id
    WHERE g.id IS NULL
    ";
    
    $stmt_sin = $db->query($query_sin);
    $sin_asignacion = $stmt_sin->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Nombre</th><th>Email Anterior</th><th>Email Nuevo</th><th>Estado</th></tr>";
    
    $actualizados_sin = 0;
    
    foreach ($sin_asignacion as $doc) {
        // Usar "Ingeniería en Software" por defecto
        $email_nuevo = ProgramaHelper::generarEmailDocente($doc['nombre'], 'Ingeniería en Software');
        
        // Actualizar en BD
        $update_stmt = $db->prepare("UPDATE docente SET email = :email WHERE id = :id");
        $update_stmt->bindParam(':email', $email_nuevo);
        $update_stmt->bindParam(':id', $doc['id']);
        
        if ($update_stmt->execute()) {
            echo "<tr>";
            echo "<td>" . $doc['id'] . "</td>";
            echo "<td>" . $doc['nombre'] . "</td>";
            echo "<td>" . $doc['email_anterior'] . "</td>";
            echo "<td><strong>" . $email_nuevo . "</strong></td>";
            echo "<td class='warning'>⚠️ Asignado a Software</td>";
            echo "</tr>";
            $actualizados_sin++;
        }
    }
    
    echo "</table>";
    
    echo "<p class='success'><strong>✅ Se actualizaron " . $actualizados_sin . " emails de docentes sin asignación</strong></p>";
    
    echo "<p class='success'><strong>✅ TOTAL ACTUALIZADO: " . ($actualizados + $actualizados_sin) . " docentes</strong></p>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "</div>";
?>
