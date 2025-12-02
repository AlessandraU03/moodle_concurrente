<?php
/**
 * Diagnóstico: Verificar qué usuarios existen en Moodle
 * Archivo: public/diagnostico_usuarios.php
 */

require_once '../config/database.php';
require_once '../config/moodle_config.php';
require_once '../controllers/MoodleController.php';
require_once '../helpers/ProgramaHelper.php';

// Conexión a BD local
$database = new Database();
$db = $database->getConnection();

// Obtener docentes
$query_docentes = "SELECT id, nombre, apellidos, email FROM docente LIMIT 10";
$stmt = $db->prepare($query_docentes);
$stmt->execute();
$docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener alumnos
$query_alumnos = "SELECT id, nombre, apellidos, email FROM alumno LIMIT 10";
$stmt = $db->prepare($query_alumnos);
$stmt->execute();
$alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$moodleController = new MoodleController();

echo "<h2>Diagnóstico de Usuarios en Moodle</h2>";
echo "<hr>";

echo "<h3>📚 DOCENTES (primeros 10)</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr>";
echo "<th>Nombre</th>";
echo "<th>Email BD</th>";
echo "<th>Username Generado</th>";
echo "<th>¿Existe en Moodle?</th>";
echo "<th>Email Real en Moodle</th>";
echo "</tr>";

foreach ($docentes as $docente) {
    $nombre_completo = $docente['nombre'] . ' ' . $docente['apellidos'];
    $username = ProgramaHelper::generarUsernameMoodle($nombre_completo);
    
    $verificacion = $moodleController->verificarUsuarioExiste($username);
    
    $existe = $verificacion['existe'] ? '✅ SÍ' : '❌ NO';
    $email_moodle = $verificacion['existe'] ? ($verificacion['usuario']['email'] ?? 'N/A') : 'N/A';
    
    echo "<tr>";
    echo "<td>$nombre_completo</td>";
    echo "<td>" . $docente['email'] . "</td>";
    echo "<td>$username</td>";
    echo "<td>$existe</td>";
    echo "<td>$email_moodle</td>";
    echo "</tr>";
}

echo "</table>";

echo "<h3>👨‍🎓 ALUMNOS (primeros 10)</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr>";
echo "<th>Nombre</th>";
echo "<th>Email BD</th>";
echo "<th>Username Generado</th>";
echo "<th>¿Existe en Moodle?</th>";
echo "<th>Email Real en Moodle</th>";
echo "</tr>";

foreach ($alumnos as $alumno) {
    $nombre_completo = $alumno['nombre'] . ' ' . $alumno['apellidos'];
    $username = ProgramaHelper::generarUsernameMoodle($nombre_completo);
    
    $verificacion = $moodleController->verificarUsuarioExiste($username);
    
    $existe = $verificacion['existe'] ? '✅ SÍ' : '❌ NO';
    $email_moodle = $verificacion['existe'] ? ($verificacion['usuario']['email'] ?? 'N/A') : 'N/A';
    
    echo "<tr>";
    echo "<td>$nombre_completo</td>";
    echo "<td>" . $alumno['email'] . "</td>";
    echo "<td>$username</td>";
    echo "<td>$existe</td>";
    echo "<td>$email_moodle</td>";
    echo "</tr>";
}

echo "</table>";

echo "<hr>";
echo "<p><strong>Nota:</strong> Este diagnóstico verifica si los usuarios existen en Moodle usando el username generado.</p>";
echo "<p><strong>Si muchos dicen NO pero deberían decir SÍ:</strong> Probablemente están creados con email como username en lugar de username.</p>";
?>
