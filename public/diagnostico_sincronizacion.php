<?php
/**
 * HERRAMIENTA DE DIAGNÓSTICO - Estado Real de Sincronización
 * Muestra exactamente qué está pasando con docentes y alumnos
 */

require_once '../config/database.php';
require_once '../config/moodle_config.php';
require_once '../controllers/MoodleController.php';
require_once '../helpers/ProgramaHelper.php';

header('Content-Type: text/html; charset=utf-8');

$database = new Database();
$db = $database->getConnection();
$moodleController = new MoodleController();

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Diagnóstico de Sincronización</title>
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        .container { background: white; padding: 20px; border-radius: 10px; margin: 20px 0; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 4px solid #667eea; padding-bottom: 15px; }
        h2 { color: #555; margin-top: 30px; }
        .status-box { padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 5px solid; }
        .status-ok { background: #d4edda; border-left-color: #28a745; color: #155724; }
        .status-warning { background: #fff3cd; border-left-color: #ffc107; color: #856404; }
        .status-error { background: #f8d7da; border-left-color: #dc3545; color: #721c24; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; font-size: 13px; }
        th { background: #667eea; color: white; padding: 12px; text-align: left; font-weight: bold; }
        td { border-bottom: 1px solid #ddd; padding: 10px; }
        tr:hover { background: #f9f9f9; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: bold; }
        .badge-success { background: #28a745; color: white; }
        .badge-warning { background: #ffc107; color: black; }
        .badge-danger { background: #dc3545; color: white; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
        .stat-card { background: #f9f9f9; padding: 15px; border-radius: 5px; border: 1px solid #ddd; }
        .stat-number { font-size: 24px; font-weight: bold; color: #667eea; }
        .stat-label { color: #666; font-size: 12px; margin-top: 5px; }
    </style>
</head>
<body>

<div class="container">
    <h1>🔍 Diagnóstico Completo de Sincronización Moodle</h1>
    <p>Este reporte muestra exactamente el estado de sincronización de cada docente y alumno.</p>
</div>

<?php

// ============================================================
// DOCENTES
// ============================================================

$query = "SELECT id, nombre, apellidos, email, moodle_user_id FROM docente ORDER BY id";
$stmt = $db->prepare($query);
$stmt->execute();
$docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$docentes_vinculados = 0;
$docentes_en_moodle_no_vinculados = 0;
$docentes_sin_sincronizar = 0;

$detalles_docentes = [];

foreach ($docentes as $doc) {
    $nombre_completo = $doc['nombre'] . ' ' . $doc['apellidos'];
    $username = ProgramaHelper::generarUsernameMoodle($nombre_completo);
    
    $resultado = [
        'id' => $doc['id'],
        'nombre' => $nombre_completo,
        'email' => $doc['email'],
        'username' => $username,
        'moodle_user_id_local' => $doc['moodle_user_id'],
        'existe_en_moodle' => false,
        'id_moodle' => null,
        'metodo_encontrado' => null,
        'estado' => 'NO SINCRONIZADO'
    ];
    
    // Si ya está vinculado
    if ($doc['moodle_user_id']) {
        $resultado['estado'] = 'VINCULADO';
        $docentes_vinculados++;
    } else {
        // Intentar encontrar en Moodle
        $verificacion = $moodleController->verificarUsuarioExiste($username, $doc['email']);
        
        if ($verificacion['existe']) {
            $resultado['existe_en_moodle'] = true;
            $resultado['id_moodle'] = $verificacion['usuario']['id'];
            $resultado['metodo_encontrado'] = $verificacion['metodo'] ?? 'username';
            $resultado['estado'] = 'EN MOODLE (NO VINCULADO)';
            $docentes_en_moodle_no_vinculados++;
        } else {
            $resultado['estado'] = 'NO EXISTE EN MOODLE';
            $docentes_sin_sincronizar++;
        }
    }
    
    $detalles_docentes[] = $resultado;
}

// ============================================================
// ALUMNOS
// ============================================================

$query = "SELECT id, nombre, apellidos, email FROM alumno ORDER BY id LIMIT 200";
$stmt = $db->prepare($query);
$stmt->execute();
$alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$alumnos_encontrados = 0;
$alumnos_no_encontrados = 0;

$detalles_alumnos = [];

foreach ($alumnos as $alum) {
    $nombre_completo = $alum['nombre'] . ' ' . $alum['apellidos'];
    $username = ProgramaHelper::generarUsernameMoodle($nombre_completo);
    
    $resultado = [
        'id' => $alum['id'],
        'nombre' => $nombre_completo,
        'email' => $alum['email'],
        'username' => $username,
        'existe_en_moodle' => false,
        'id_moodle' => null,
        'metodo_encontrado' => null
    ];
    
    $verificacion = $moodleController->verificarUsuarioExiste($username, $alum['email']);
    
    if ($verificacion['existe']) {
        $resultado['existe_en_moodle'] = true;
        $resultado['id_moodle'] = $verificacion['usuario']['id'];
        $resultado['metodo_encontrado'] = $verificacion['metodo'] ?? 'username';
        $alumnos_encontrados++;
    } else {
        $alumnos_no_encontrados++;
    }
    
    $detalles_alumnos[] = $resultado;
}

// ============================================================
// RESUMEN ESTADÍSTICO
// ============================================================

echo "<div class='container'>";
echo "<h2>📊 Resumen Estadístico</h2>";

echo "<div class='stats'>";

echo "<div class='stat-card'>";
echo "<div class='stat-number'>" . count($docentes) . "</div>";
echo "<div class='stat-label'>Total Docentes</div>";
echo "</div>";

echo "<div class='stat-card'>";
echo "<div class='stat-number' style='color: green;'>" . $docentes_vinculados . "</div>";
echo "<div class='stat-label'>Docentes Vinculados ✅</div>";
echo "</div>";

echo "<div class='stat-card'>";
echo "<div class='stat-number' style='color: orange;'>" . $docentes_en_moodle_no_vinculados . "</div>";
echo "<div class='stat-label'>Docentes en Moodle (no vinculados)</div>";
echo "</div>";

echo "<div class='stat-card'>";
echo "<div class='stat-number' style='color: red;'>" . $docentes_sin_sincronizar . "</div>";
echo "<div class='stat-label'>Docentes sin Sincronizar</div>";
echo "</div>";

echo "</div>";

echo "</div>";

// ============================================================
// DETALLE DOCENTES
// ============================================================

echo "<div class='container'>";
echo "<h2>👨‍🏫 Detalle de Docentes</h2>";

echo "<table>";
echo "<tr>";
echo "<th>ID</th>";
echo "<th>Nombre</th>";
echo "<th>Email</th>";
echo "<th>Username</th>";
echo "<th>Estado</th>";
echo "<th>Moodle ID</th>";
echo "<th>Método</th>";
echo "</tr>";

foreach ($detalles_docentes as $doc) {
    $estado_badge = '';
    $color_fila = '';
    
    if ($doc['estado'] === 'VINCULADO') {
        $estado_badge = '<span class="badge badge-success">VINCULADO</span>';
        $color_fila = '';
    } else if ($doc['estado'] === 'EN MOODLE (NO VINCULADO)') {
        $estado_badge = '<span class="badge badge-warning">EN MOODLE</span>';
        $color_fila = 'background: #fff3cd;';
    } else {
        $estado_badge = '<span class="badge badge-danger">NO SYNC</span>';
        $color_fila = 'background: #f8d7da;';
    }
    
    echo "<tr style='$color_fila'>";
    echo "<td>" . $doc['id'] . "</td>";
    echo "<td>" . htmlspecialchars($doc['nombre']) . "</td>";
    echo "<td>" . htmlspecialchars($doc['email']) . "</td>";
    echo "<td><code>" . $doc['username'] . "</code></td>";
    echo "<td>" . $estado_badge . "</td>";
    echo "<td>" . ($doc['id_moodle'] ? $doc['id_moodle'] : '—') . "</td>";
    echo "<td>" . ($doc['metodo_encontrado'] ? $doc['metodo_encontrado'] : '—') . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "</div>";

// ============================================================
// DETALLE ALUMNOS
// ============================================================

echo "<div class='container'>";
echo "<h2>👨‍🎓 Detalle de Alumnos (primeros 200)</h2>";
echo "<p>Total encontrados en Moodle: <strong>$alumnos_encontrados</strong> / " . count($alumnos) . " | No encontrados: <strong>$alumnos_no_encontrados</strong></p>";

echo "<table>";
echo "<tr>";
echo "<th>ID</th>";
echo "<th>Nombre</th>";
echo "<th>Email</th>";
echo "<th>Username</th>";
echo "<th>¿En Moodle?</th>";
echo "<th>Moodle ID</th>";
echo "<th>Método</th>";
echo "</tr>";

foreach ($detalles_alumnos as $alum) {
    $estado_badge = '';
    $color_fila = '';
    
    if ($alum['existe_en_moodle']) {
        $estado_badge = '<span class="badge badge-success">SÍ</span>';
        $color_fila = '';
    } else {
        $estado_badge = '<span class="badge badge-danger">NO</span>';
        $color_fila = 'background: #f8d7da;';
    }
    
    echo "<tr style='$color_fila'>";
    echo "<td>" . $alum['id'] . "</td>";
    echo "<td>" . htmlspecialchars($alum['nombre']) . "</td>";
    echo "<td>" . htmlspecialchars($alum['email']) . "</td>";
    echo "<td><code>" . $alum['username'] . "</code></td>";
    echo "<td>" . $estado_badge . "</td>";
    echo "<td>" . ($alum['id_moodle'] ? $alum['id_moodle'] : '—') . "</td>";
    echo "<td>" . ($alum['metodo_encontrado'] ? $alum['metodo_encontrado'] : '—') . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "</div>";

?>

</body>
</html>
