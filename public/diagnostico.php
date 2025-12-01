<?php
/**
 * Script de Diagnóstico - Verificar Conexión a Moodle
 * public/diagnostico.php
 */

ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnóstico - Verificación de Moodle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
        .diagnostic-card { background: white; border-radius: 10px; padding: 20px; margin: 20px 0; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .test-item { margin: 15px 0; padding: 15px; border-left: 4px solid #667eea; background: #f8f9fa; }
        .test-pass { border-left-color: #28a745; background: #d4edda; }
        .test-fail { border-left-color: #dc3545; background: #f8d7da; }
        .test-warn { border-left-color: #ffc107; background: #fff3cd; }
        .mono { font-family: monospace; background: #f5f5f5; padding: 10px; border-radius: 5px; }
        h1 { color: white; margin-bottom: 30px; }
        .spinner { display: inline-block; margin-right: 10px; }
    </style>
</head>
<body>

<div class="container">
    <h1><i class="fas fa-stethoscope"></i> Diagnóstico de Moodle</h1>

    <div class="diagnostic-card">
        <h3><i class="fas fa-cogs"></i> Verificaciones del Sistema</h3>
        
        <div class="test-item test-pass">
            <i class="fas fa-check-circle"></i> 
            <strong>PHP versión:</strong> <?= phpversion() ?>
        </div>

        <div class="test-item <?= extension_loaded('curl') ? 'test-pass' : 'test-fail' ?>">
            <i class="fas <?= extension_loaded('curl') ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
            <strong>cURL Extension:</strong> 
            <?= extension_loaded('curl') ? '✅ Habilitada' : '❌ Deshabilitada' ?>
        </div>

        <div class="test-item <?= extension_loaded('json') ? 'test-pass' : 'test-fail' ?>">
            <i class="fas <?= extension_loaded('json') ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
            <strong>JSON Extension:</strong> 
            <?= extension_loaded('json') ? '✅ Habilitada' : '❌ Deshabilitada' ?>
        </div>
    </div>

    <div class="diagnostic-card">
        <h3><i class="fas fa-network-wired"></i> Verificación de Moodle</h3>
        
        <?php
            require_once __DIR__ . '/../config/moodle_config.php';
            require_once __DIR__ . '/../controllers/MoodleController.php';

            // Test 1: Configuración
            echo '<div class="test-item test-warn">';
            echo '<i class="fas fa-info-circle"></i> ';
            echo '<strong>URL Moodle:</strong> ' . htmlspecialchars(MoodleConfig::$moodle_url) . '<br>';
            echo '<strong>Token:</strong> ' . substr(MoodleConfig::$token, 0, 10) . '...(' . strlen(MoodleConfig::$token) . ' caracteres)<br>';
            echo '</div>';

            // Test 2: Conexión básica
            echo '<div class="test-item">';
            echo '<i class="fas fa-spinner fa-spin spinner"></i> ';
            echo '<strong>Probando conexión básica...</strong><br>';
            
            try {
                $result = MoodleConfig::callMoodleAPI('core_webservice_get_site_info');
                
                if (isset($result['error']) || isset($result['exception'])) {
                    echo '<div class="alert alert-danger mt-2">';
                    echo '<i class="fas fa-times-circle"></i> <strong>Error:</strong> ' . $result['message'] . '<br>';
                    if (isset($result['details'])) {
                        echo '<small class="mono">' . json_encode($result['details'], JSON_PRETTY_PRINT) . '</small>';
                    }
                    echo '</div>';
                    echo '</div>';
                } else {
                    echo '<div class="test-pass">';
                    echo '<i class="fas fa-check-circle"></i> ✅ <strong>Conexión exitosa!</strong><br>';
                    echo '<strong>Sitio:</strong> ' . $result['sitename'] . '<br>';
                    echo '<strong>Versión:</strong> ' . $result['version'] . '<br>';
                    echo '<strong>Usuario autenticado:</strong> ' . $result['username'] . '<br>';
                    echo '</div>';
                }
            } catch (Exception $e) {
                echo '<div class="alert alert-danger mt-2">';
                echo '<i class="fas fa-times-circle"></i> <strong>Excepción:</strong> ' . $e->getMessage();
                echo '</div>';
            }
            echo '</div>';

            // Test 3: Verificar un curso de ejemplo
            echo '<div class="test-item">';
            echo '<i class="fas fa-spinner fa-spin spinner"></i> ';
            echo '<strong>Probando búsqueda de cursos...</strong><br>';
            
            try {
                $controller = new MoodleController();
                $result = $controller->verificarCursoExiste('ART-1A');
                
                if (isset($result['error'])) {
                    echo '<div class="alert alert-warning mt-2">';
                    echo '<i class="fas fa-exclamation-triangle"></i> ';
                    echo '<strong>Búsqueda completada, pero con error:</strong> ' . $result['error'] . '<br>';
                    echo '</div>';
                } else {
                    echo '<div class="test-pass">';
                    echo '<i class="fas fa-check-circle"></i> ✅ <strong>Búsqueda exitosa!</strong><br>';
                    echo '<strong>Curso existe:</strong> ' . ($result['existe'] ? 'SÍ ✅' : 'NO ⚠️') . '<br>';
                    if ($result['existe']) {
                        echo '<strong>ID del curso:</strong> ' . $result['course_id'] . '<br>';
                    }
                    echo '</div>';
                }
            } catch (Exception $e) {
                echo '<div class="alert alert-danger mt-2">';
                echo '<i class="fas fa-times-circle"></i> <strong>Excepción:</strong> ' . $e->getMessage();
                echo '</div>';
            }
            echo '</div>';

            // Test 4: Verificar un usuario de ejemplo
            echo '<div class="test-item">';
            echo '<i class="fas fa-spinner fa-spin spinner"></i> ';
            echo '<strong>Probando búsqueda de usuarios...</strong><br>';
            
            try {
                $controller = new MoodleController();
                $result = $controller->verificarUsuarioExiste('admin');
                
                if (isset($result['error'])) {
                    echo '<div class="alert alert-warning mt-2">';
                    echo '<i class="fas fa-exclamation-triangle"></i> ';
                    echo '<strong>Búsqueda completada, pero con error:</strong> ' . $result['error'] . '<br>';
                    echo '</div>';
                } else {
                    echo '<div class="test-pass">';
                    echo '<i class="fas fa-check-circle"></i> ✅ <strong>Búsqueda exitosa!</strong><br>';
                    echo '<strong>Usuario existe:</strong> ' . ($result['existe'] ? 'SÍ ✅' : 'NO ⚠️') . '<br>';
                    if ($result['existe']) {
                        echo '<strong>ID del usuario:</strong> ' . $result['user_id'] . '<br>';
                    }
                    echo '</div>';
                }
            } catch (Exception $e) {
                echo '<div class="alert alert-danger mt-2">';
                echo '<i class="fas fa-times-circle"></i> <strong>Excepción:</strong> ' . $e->getMessage();
                echo '</div>';
            }
            echo '</div>';
        ?>
    </div>

    <div class="diagnostic-card">
        <h3><i class="fas fa-lightbulb"></i> Recomendaciones</h3>
        
        <div class="test-item">
            <strong>Si hay errores:</strong>
            <ul class="mt-2 mb-0">
                <li><strong>Error de conexión:</strong> Verifica que Moodle esté corriendo en <?= MoodleConfig::$moodle_url ?></li>
                <li><strong>Token inválido:</strong> Genera un nuevo token en Moodle → Admin → Web Services</li>
                <li><strong>Permisos insuficientes:</strong> Verifica que el token tenga permisos para acceder a cursos y usuarios</li>
                <li><strong>cURL deshabilitada:</strong> Contacta al administrador del servidor para habilitar cURL</li>
            </ul>
        </div>

        <div class="test-item test-pass">
            <strong>✅ Si todo es verde:</strong> La conexión a Moodle es correcta. Los errores en "Verificar Curso" y "Verificar Docente" pueden ser por otra razón.
        </div>
    </div>

    <div class="diagnostic-card">
        <h3><i class="fas fa-arrow-left"></i> Volver</h3>
        <a href="index.php" class="btn btn-primary">
            <i class="fas fa-home"></i> Volver a la aplicación
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
