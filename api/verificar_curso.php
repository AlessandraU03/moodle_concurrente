<?php
/**
 * API: Verificar si curso existe en Moodle
 * api/verificar_curso.php
 */

ob_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/moodle_config.php';
require_once __DIR__ . '/../controllers/MoodleController.php';

error_log("=== VERIFICAR CURSO API ===");
error_log("Request: " . json_encode($_REQUEST));

$shortname = $_POST['shortname'] ?? $_GET['shortname'] ?? null;

if (!$shortname) {
    error_log("❌ Error: shortname requerido");
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => 'Se requiere shortname del curso'
    ]);
    exit;
}

try {
    error_log("🔍 Verificando curso: $shortname");
    
    $controller = new MoodleController();
    $resultado = $controller->verificarCursoExiste($shortname);
    
    error_log("📥 Resultado: " . json_encode($resultado));
    
    // Obtener URL de Moodle
    $moodle_url = MoodleConfig::$moodle_url;
    $course_url = null;
    
    // Manejar error en API de Moodle
    if (isset($resultado['error'])) {
        error_log("❌ Error en API: " . $resultado['error']);
        ob_end_clean();
        echo json_encode([
            'success' => false,
            'existe' => false,
            'error' => $resultado['error'],
            'details' => $resultado['result'] ?? null
        ]);
    } else {
        // Si el curso existe, construir URL
        if ($resultado['existe'] && isset($resultado['course_id'])) {
            $course_url = $moodle_url . '/course/view.php?id=' . $resultado['course_id'];
        }
        
        // Respuesta exitosa
        ob_end_clean();
        echo json_encode([
            'success' => true,
            'existe' => $resultado['existe'],
            'course_id' => $resultado['course_id'] ?? null,
            'course_url' => $course_url,
            'curso' => $resultado['curso'] ?? null
        ]);
    }
    
} catch (Exception $e) {
    error_log("❌ Excepción: " . $e->getMessage());
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'existe' => false,
        'error' => 'Error al verificar curso: ' . $e->getMessage()
    ]);
}
?>