<?php
/**
 * API: Agregar alumnos a un grupo
 * Archivo: api/agregar_alumnos_grupo.php
 */

ini_set('display_errors', 0);
error_reporting(E_ERROR | E_PARSE);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        throw new Exception('Método no permitido. Use POST.');
    }
    
    // Obtener datos de POST o JSON
    $input = $_POST;
    if (empty($_POST) && $_SERVER['CONTENT_TYPE'] === 'application/json') {
        $json = file_get_contents('php://input');
        $input = json_decode($json, true) ?? [];
    }
    
    $grupo_id = isset($input['grupo_id']) ? (int)$input['grupo_id'] : null;
    $alumnos_ids = isset($input['alumnos_ids']) ? $input['alumnos_ids'] : null;
    
    error_log("=== AGREGAR ALUMNOS A GRUPO ===");
    error_log("METHOD: " . $_SERVER['REQUEST_METHOD']);
    error_log("CONTENT_TYPE: " . ($_SERVER['CONTENT_TYPE'] ?? 'none'));
    error_log("grupo_id: $grupo_id");
    error_log("alumnos_ids: $alumnos_ids");
    
    if (!$grupo_id || $grupo_id <= 0) {
        http_response_code(400);
        throw new Exception('grupo_id inválido o no proporcionado');
    }
    
    if (!$alumnos_ids) {
        http_response_code(400);
        throw new Exception('alumnos_ids requerido');
    }
    
    // Convertir string a array
    if (is_string($alumnos_ids)) {
        $ids = array_map('intval', explode(',', $alumnos_ids));
    } else {
        $ids = (array)$alumnos_ids;
        $ids = array_map('intval', $ids);
    }
    
    $ids = array_filter($ids);  // Eliminar valores 0
    
    if (empty($ids)) {
        throw new Exception('No hay IDs válidos');
    }
    
    $database = new Database();
    $db = $database->getConnection();
    
    // Verificar que el grupo existe
    $queryGrupo = "SELECT id FROM grupos WHERE id = ?";
    $stmtGrupo = $db->prepare($queryGrupo);
    $stmtGrupo->execute([$grupo_id]);
    
    if (!$stmtGrupo->fetch()) {
        throw new Exception('Grupo no encontrado');
    }
    
    // Agregar alumnos al grupo
    $agregados = 0;
    $saltados = 0;
    
    foreach ($ids as $alumno_id) {
        // Verificar que el alumno existe
        $queryAlumno = "SELECT id FROM alumno WHERE id = ?";
        $stmtAlumno = $db->prepare($queryAlumno);
        $stmtAlumno->execute([$alumno_id]);
        
        if (!$stmtAlumno->fetch()) {
            error_log("⚠️ Alumno no encontrado: $alumno_id");
            $saltados++;
            continue;
        }
        
        // Verificar si ya está en el grupo
        $queryExiste = "SELECT grupo_id FROM grupo_alumnos WHERE grupo_id = ? AND alumno_id = ?";
        $stmtExiste = $db->prepare($queryExiste);
        $stmtExiste->execute([$grupo_id, $alumno_id]);
        
        if ($stmtExiste->fetch()) {
            error_log("ℹ️ Alumno ya en grupo: $alumno_id");
            $saltados++;
            continue;
        }
        
        // Insertar en grupo_alumnos
        $queryInsert = "INSERT INTO grupo_alumnos (grupo_id, alumno_id) VALUES (?, ?)";
        $stmtInsert = $db->prepare($queryInsert);
        
        if ($stmtInsert->execute([$grupo_id, $alumno_id])) {
            $agregados++;
            error_log("✅ Alumno agregado: $alumno_id");
        } else {
            error_log("❌ Error insertando alumno: $alumno_id");
            $saltados++;
        }
    }
    
    error_log("📊 Resultado: $agregados agregados, $saltados saltados");
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'grupo_id' => $grupo_id,
        'procesados' => count($ids),
        'agregados' => $agregados,
        'saltados' => $saltados,
        'mensaje' => "$agregados alumno(s) agregado(s) al grupo"
    ]);
    exit();
    
} catch (Exception $e) {
    $code = http_response_code();
    if ($code === 200) {
        http_response_code(400);
    }
    error_log("❌ Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
