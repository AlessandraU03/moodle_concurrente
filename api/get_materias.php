<?php
/**
 * API: Obtener materias con grupos - VERSIÓN CORREGIDA
 * api/get_materias.php
 */

ob_clean();
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Asignatura.php';

// Capturar parámetros
$programa_id = $_GET['programa_id'] ?? $_POST['programa_id'] ?? null;
$cuatrimestre = $_GET['cuatrimestre'] ?? $_POST['cuatrimestre'] ?? null;

// Log para debugging
error_log("📥 get_materias.php - Recibido: programa_id=$programa_id, cuatrimestre=$cuatrimestre");

if (!$programa_id || !$cuatrimestre) {
    echo json_encode([
        'success' => false,
        'error' => 'Parámetros requeridos: programa_id, cuatrimestre',
        'recibido' => [
            'programa_id' => $programa_id,
            'cuatrimestre' => $cuatrimestre
        ]
    ]);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $asignatura = new Asignatura($db);
    $stmt = $asignatura->getConGrupos($programa_id, $cuatrimestre);
    
    $materias_agrupadas = [];
    $row_count = 0;
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row_count++;
        $asignatura_id = $row['asignatura_id'];
        
        // Log de cada fila
        error_log("📘 Fila $row_count: asignatura_id={$asignatura_id}, nombre={$row['asignatura_nombre']}, grupo={$row['grupo_nombre']}");
        
        // Crear estructura de materia si no existe
        if (!isset($materias_agrupadas[$asignatura_id])) {
            $materias_agrupadas[$asignatura_id] = [
                'asignatura_id' => (int)$row['asignatura_id'],
                'asignatura_nombre' => $row['asignatura_nombre'] ?? 'Sin nombre',
                'asignatura_codigo' => $row['asignatura_codigo'] ?? 'SIN-CODIGO',
                'cuatrimestre' => (int)$row['cuatrimestre'],
                'grupos' => []
            ];
        }
        
        // Agregar grupo a la materia
        $materias_agrupadas[$asignatura_id]['grupos'][] = [
            'grupo_id' => (int)$row['grupo_id'],
            'grupo_nombre' => $row['grupo_nombre'] ?? 'Sin nombre',
            'docente_id' => (int)$row['docente_id'],
            'docente_nombre' => $row['docente_nombre'] ?? 'Sin docente',
            'docente_email' => $row['docente_email'] ?? 'sin@email.com',
            'docente_moodle_id' => $row['docente_moodle_id'],
            'total_alumnos' => (int)$row['total_alumnos'],
            'moodle_course_id' => $row['moodle_course_id'],
            'shortname' => ($row['asignatura_codigo'] ?? 'XXX') . '-' . ($row['grupo_nombre'] ?? 'X'),
            'fullname' => ($row['asignatura_codigo'] ?? 'XXX') . ' - ' . 
                         ($row['asignatura_nombre'] ?? 'Sin nombre') . ' - Grupo ' . 
                         ($row['grupo_nombre'] ?? 'X'),
            'sincronizado' => !is_null($row['moodle_course_id'])
        ];
    }
    
    error_log("✅ Total filas procesadas: $row_count");
    error_log("✅ Total materias agrupadas: " . count($materias_agrupadas));

    $response = [
        'success' => true,
        'programa_id' => (int)$programa_id,
        'cuatrimestre' => (int)$cuatrimestre,
        'total_materias' => count($materias_agrupadas),
        'materias' => array_values($materias_agrupadas),
        'debug_info' => [
            'rows_fetched' => $row_count,
            'materias_count' => count($materias_agrupadas)
        ]
    ];
    
    error_log("📤 Respuesta: " . json_encode($response));
    
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log("❌ ERROR en get_materias.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
?>