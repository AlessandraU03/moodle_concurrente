<?php
/**
 * API: Verificar si docente existe en Moodle
 * api/verificar_docente.php
 */

ob_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/moodle_config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/MoodleController.php';
require_once __DIR__ . '/../helpers/ProgramaHelper.php';

error_log("=== VERIFICAR DOCENTE API ===");
error_log("Request: " . json_encode($_REQUEST));

$username = $_POST['username'] ?? $_GET['username'] ?? null;
$email = $_POST['email'] ?? $_GET['email'] ?? null;
$docente_id = $_POST['docente_id'] ?? $_GET['docente_id'] ?? null;

if (!$username && !$email) {
    error_log("❌ Error: username o email requerido");
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => 'Se requiere username o email'
    ]);
    exit;
}

try {
    error_log("🔍 Verificando docente/usuario: $username (email: $email)");
    
    $controller = new MoodleController();
    $resultado = $controller->verificarUsuarioExiste($username, $email);
    
    error_log("📥 Resultado: " . json_encode($resultado));
    
    // Obtener información del docente de la BD local si se proporciona docente_id
    $docente_info = null;
    if ($docente_id) {
        $db = (new Database())->getConnection();
        $query = "SELECT * FROM docente WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$docente_id]);
        $docente_info = $stmt->fetch(PDO::FETCH_ASSOC);
        error_log("📋 Docente info: " . json_encode($docente_info));
    }
    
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
        // Respuesta exitosa - incluir credenciales por defecto
        ob_end_clean();
        echo json_encode([
            'success' => true,
            'existe' => $resultado['existe'],
            'user_id' => $resultado['user_id'] ?? null,
            'usuario' => $resultado['usuario'] ?? null,
            'username' => $username,
            'password' => 'Docente2024!',  // Contraseña por defecto
            'docente_info' => $docente_info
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