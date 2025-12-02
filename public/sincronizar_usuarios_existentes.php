<?php
/**
 * Herramienta de Sincronización de Usuarios Existentes
 * Si un usuario ya existe en Moodle, vincularlo con la BD local
 */

require_once '../config/database.php';
require_once '../config/moodle_config.php';
require_once '../controllers/MoodleController.php';
require_once '../helpers/ProgramaHelper.php';

header('Content-Type: text/html; charset=utf-8');

// Procesar vinculación si se envía POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = $_POST['tipo'] ?? null;
    $id_local = $_POST['id_local'] ?? null;
    $id_moodle = $_POST['id_moodle'] ?? null;
    
    if ($tipo && $id_local && $id_moodle) {
        $database = new Database();
        $db = $database->getConnection();
        
        $tabla = ($tipo === 'docente') ? 'docente' : 'alumno';
        $update_query = "UPDATE $tabla SET moodle_user_id = ? WHERE id = ?";
        $stmt = $db->prepare($update_query);
        
        if ($stmt->execute([$id_moodle, $id_local])) {
            echo "<div class='success'>✅ Usuario vinculado correctamente (ID: $id_local → Moodle: $id_moodle)</div>";
        } else {
            echo "<div class='error'>❌ Error al vincular usuario</div>";
        }
    }
}

echo "<style>
body { font-family: Arial; margin: 20px; background: #f5f5f5; }
.container { background: white; padding: 20px; border-radius: 10px; margin: 20px 0; }
h2 { color: #333; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
h3 { color: #555; margin-top: 20px; }
.success { color: green; background: #d4edda; padding: 10px; border-radius: 5px; margin: 5px 0; border-left: 4px solid green; }
.error { color: red; background: #f8d7da; padding: 10px; border-radius: 5px; margin: 5px 0; border-left: 4px solid red; }
.warning { color: #856404; background: #fff3cd; padding: 10px; border-radius: 5px; margin: 5px 0; border-left: 4px solid orange; }
table { border-collapse: collapse; width: 100%; margin: 10px 0; font-size: 13px; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background: #667eea; color: white; font-weight: bold; }
tr:nth-child(even) { background: #f9f9f9; }
button { padding: 6px 12px; margin: 2px; cursor: pointer; font-size: 12px; border: none; border-radius: 3px; }
.btn-success { background: #28a745; color: white; }
.btn-success:hover { background: #218838; }
.btn-warning { background: #ffc107; color: black; }
.btn-warning:hover { background: #e0a800; }
.form-inline { display: inline-block; }
input { padding: 5px; margin: 2px; }
</style>";

$database = new Database();
$db = $database->getConnection();
$moodleController = new MoodleController();

echo "<div class='container'>";
echo "<h2>🔗 Sincronización de Usuarios Existentes en Moodle</h2>";
echo "<p>Esta herramienta detecta usuarios que ya existen en Moodle pero NO están vinculados en la BD local, y permite vincularlos.</p>";

// ==================== DOCENTES ====================
echo "<h3>👨‍🏫 DOCENTES</h3>";

$query = "SELECT id, nombre, apellidos, email, moodle_user_id FROM docente ORDER BY id";
$stmt = $db->prepare($query);
$stmt->execute();
$docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table>";
echo "<tr><th>ID</th><th>Nombre</th><th>Email</th><th>Username</th><th>Estado</th><th>Acción</th></tr>";

$docentes_no_vinculados = 0;

foreach ($docentes as $docente) {
    $nombre_completo = $docente['nombre'] . ' ' . $docente['apellidos'];
    $username = ProgramaHelper::generarUsernameMoodle($nombre_completo);
    
    if ($docente['moodle_user_id']) {
        // Ya vinculado
        echo "<tr>";
        echo "<td>" . $docente['id'] . "</td>";
        echo "<td>" . htmlspecialchars($nombre_completo) . "</td>";
        echo "<td>" . htmlspecialchars($docente['email']) . "</td>";
        echo "<td><code>$username</code></td>";
        echo "<td><span style='color: green; font-weight: bold;'>✅ Vinculado</span></td>";
        echo "<td>—</td>";
        echo "</tr>";
    } else {
        // No vinculado - verificar si existe en Moodle
        $verificacion = $moodleController->verificarUsuarioExiste($username, $docente['email']);
        
        if ($verificacion['existe']) {
            $moodle_id = $verificacion['usuario']['id'];
            $metodo = $verificacion['metodo'] ?? 'username';
            $docentes_no_vinculados++;
            
            echo "<tr style='background: #fff3cd;'>";
            echo "<td>" . $docente['id'] . "</td>";
            echo "<td>" . htmlspecialchars($nombre_completo) . "</td>";
            echo "<td>" . htmlspecialchars($docente['email']) . "</td>";
            echo "<td><code>$username</code></td>";
            echo "<td><span style='color: orange; font-weight: bold;'>⚠️ En Moodle (ID: $moodle_id, por $metodo)</span></td>";
            echo "<td>";
            echo "<form class='form-inline' method='POST'>";
            echo "<input type='hidden' name='tipo' value='docente'>";
            echo "<input type='hidden' name='id_local' value='" . $docente['id'] . "'>";
            echo "<input type='hidden' name='id_moodle' value='$moodle_id'>";
            echo "<button type='submit' class='btn-success'>Vincular</button>";
            echo "</form>";
            echo "</td>";
            echo "</tr>";
        }
    }
}

echo "</table>";

if ($docentes_no_vinculados == 0) {
    echo "<p><span class='success'>✅ Todos los docentes están vinculados correctamente</span></p>";
} else {
    echo "<p><span class='warning'>⚠️ Hay $docentes_no_vinculados docente(s) sin vincular en Moodle</span></p>";
}

// ==================== ALUMNOS ====================
echo "<h3>👨‍🎓 ALUMNOS (mostrando primeros 100)</h3>";

$query = "SELECT id, nombre, apellidos, email FROM alumno ORDER BY id LIMIT 100";
$stmt = $db->prepare($query);
$stmt->execute();
$alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table>";
echo "<tr><th>ID</th><th>Nombre</th><th>Email</th><th>Username</th><th>¿Existe en Moodle?</th><th>Acción</th></tr>";

$alumnos_encontrados = 0;

foreach ($alumnos as $alumno) {
    $nombre_completo = $alumno['nombre'] . ' ' . $alumno['apellidos'];
    $username = ProgramaHelper::generarUsernameMoodle($nombre_completo);
    
    $verificacion = $moodleController->verificarUsuarioExiste($username, $alumno['email']);
    
    if ($verificacion['existe']) {
        $moodle_id = $verificacion['usuario']['id'];
        $metodo = $verificacion['metodo'] ?? 'username';
        $alumnos_encontrados++;
        
        echo "<tr style='background: #d4edda;'>";
        echo "<td>" . $alumno['id'] . "</td>";
        echo "<td>" . htmlspecialchars($nombre_completo) . "</td>";
        echo "<td>" . htmlspecialchars($alumno['email']) . "</td>";
        echo "<td><code>$username</code></td>";
        echo "<td><span style='color: green;'>✅ ID: $moodle_id (por $metodo)</span></td>";
        echo "<td>—</td>";
        echo "</tr>";
    }
}

echo "</table>";

echo "<p><strong>Total alumnos encontrados en Moodle:</strong> $alumnos_encontrados de " . count($alumnos) . "</p>";

echo "</div>";

?>

