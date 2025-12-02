<?php
/**
 * TEST: Obtener alumnos matriculados
 * Archivo: test_obtener_alumnos.php
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/moodle_config.php';
require_once __DIR__ . '/../controllers/MoodleController.php';

echo "<h1>TEST: Obtener Alumnos Matriculados</h1>";

$course_id = 44; // Cambiar según sea necesario

echo "<p><strong>Test:</strong> Obteniendo alumnos del curso $course_id</p>";

$params = [
    'courseid' => (int)$course_id
];

echo "<p><strong>Parámetros:</strong> " . json_encode($params) . "</p>";

$result = MoodleConfig::callMoodleAPI('core_enrol_get_enrolled_users', $params);

echo "<h2>Respuesta API:</h2>";
echo "<pre>" . json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";

if (isset($result['error'])) {
    echo "<div style='color: red;'><strong>Error:</strong> " . $result['message'] . "</div>";
} else if (isset($result['exception'])) {
    echo "<div style='color: red;'><strong>Excepción:</strong> " . $result['message'] . "</div>";
} else if (is_array($result)) {
    echo "<h2>Alumnos encontrados: " . count($result) . "</h2>";
    echo "<table border='1' style='border-collapse: collapse; margin-top: 20px;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Nombre</th></tr>";
    foreach ($result as $usuario) {
        echo "<tr>";
        echo "<td>" . ($usuario['id'] ?? 'N/A') . "</td>";
        echo "<td>" . ($usuario['username'] ?? 'N/A') . "</td>";
        echo "<td>" . ($usuario['email'] ?? 'N/A') . "</td>";
        echo "<td>" . (($usuario['firstname'] ?? '') . ' ' . ($usuario['lastname'] ?? '')) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}
?>
