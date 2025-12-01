<?php
/**
 * API: Verificar si docente existe en Moodle
 * api/verificar_docente.php
 */

ob_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/moodle_config.php';
require_once __DIR__ . '/../controllers/MoodleController.php';

error_log("=== VERIFICAR DOCENTE API ===");
error_log("Request: " . json_encode($_REQUEST));

$username = $_POST['username'] ?? $_GET['username'] ?? null;

if (!$username) {
    error_log("❌ Error: username requerido");
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => 'Se requiere username'
    ]);
    exit;
}

try {
    error_log("🔍 Verificando docente/usuario: $username");
    
    $controller = new MoodleController();
    $resultado = $controller->verificarUsuarioExiste($username);
    
    error_log("📥 Resultado: " . json_encode($resultado));
    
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
        // Respuesta exitosa
        ob_end_clean();
        echo json_encode([
            'success' => true,
            'existe' => $resultado['existe'],
            'user_id' => $resultado['user_id'] ?? null,
            'usuario' => $resultado['usuario'] ?? null
        ]);
    }
    
} catch (Exception $e) {
    error_log("❌ Excepción: " . $e->getMessage());
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'existe' => false,
        'error' => 'Error al verificar usuario: ' . $e->getMessage()
    ]);
}
?>