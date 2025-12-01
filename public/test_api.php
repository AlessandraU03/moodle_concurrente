<?php
/**
 * Test exhaustivo de campos para crear usuarios
 * public/test_campos.php
 */

require_once '../config/moodle_config.php';

header('Content-Type: text/html; charset=UTF-8');

function testMoodleRequest($params) {
    $ch = curl_init(MOODLE_API_ENDPOINT);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($response, true);
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Campos Obligatorios Moodle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; }
        .test-case { margin: 20px 0; padding: 20px; border: 2px solid #ddd; border-radius: 10px; }
        .test-case.success { border-color: #28a745; background: #d4edda; }
        .test-case.error { border-color: #dc3545; background: #f8d7da; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; font-size: 12px; max-height: 200px; overflow-y: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧪 Test Exhaustivo de Campos Obligatorios</h1>
        <p>Probando diferentes combinaciones de campos para encontrar qué requiere Moodle</p>
        <hr>

        <?php
        $baseUsername = 'testuser' . time();
        $testCases = [];

        // TEST 1: Solo campos mínimos
        $testCases[] = [
            'name' => 'Test 1: Campos mínimos básicos',
            'params' => [
                'wstoken' => MOODLE_TOKEN,
                'wsfunction' => 'core_user_create_users',
                'moodlewsrestformat' => 'json',
                'users[0][username]' => $baseUsername . '_1',
                'users[0][password]' => 'Test123!',
                'users[0][firstname]' => 'Test',
                'users[0][lastname]' => 'User',
                'users[0][email]' => $baseUsername . '_1@test.com'
            ]
        ];

        // TEST 2: Agregar auth
        $testCases[] = [
            'name' => 'Test 2: Con auth=manual',
            'params' => [
                'wstoken' => MOODLE_TOKEN,
                'wsfunction' => 'core_user_create_users',
                'moodlewsrestformat' => 'json',
                'users[0][username]' => $baseUsername . '_2',
                'users[0][password]' => 'Test123!',
                'users[0][firstname]' => 'Test',
                'users[0][lastname]' => 'User',
                'users[0][email]' => $baseUsername . '_2@test.com',
                'users[0][auth]' => 'manual'
            ]
        ];

        // TEST 3: Agregar campos opcionales comunes
        $testCases[] = [
            'name' => 'Test 3: Con city y country',
            'params' => [
                'wstoken' => MOODLE_TOKEN,
                'wsfunction' => 'core_user_create_users',
                'moodlewsrestformat' => 'json',
                'users[0][username]' => $baseUsername . '_3',
                'users[0][password]' => 'Test123!',
                'users[0][firstname]' => 'Test',
                'users[0][lastname]' => 'User',
                'users[0][email]' => $baseUsername . '_3@test.com',
                'users[0][auth]' => 'manual',
                'users[0][city]' => 'Test City',
                'users[0][country]' => 'MX'
            ]
        ];

        // TEST 4: Agregar idioma
        $testCases[] = [
            'name' => 'Test 4: Con lang=es',
            'params' => [
                'wstoken' => MOODLE_TOKEN,
                'wsfunction' => 'core_user_create_users',
                'moodlewsrestformat' => 'json',
                'users[0][username]' => $baseUsername . '_4',
                'users[0][password]' => 'Test123!',
                'users[0][firstname]' => 'Test',
                'users[0][lastname]' => 'User',
                'users[0][email]' => $baseUsername . '_4@test.com',
                'users[0][auth]' => 'manual',
                'users[0][lang]' => 'es',
                'users[0][city]' => 'Test City',
                'users[0][country]' => 'MX'
            ]
        ];

        // TEST 5: Cambiar country a código de 2 letras
        $testCases[] = [
            'name' => 'Test 5: Todos los campos estándar',
            'params' => [
                'wstoken' => MOODLE_TOKEN,
                'wsfunction' => 'core_user_create_users',
                'moodlewsrestformat' => 'json',
                'users[0][username]' => $baseUsername . '_5',
                'users[0][password]' => 'Test123!',
                'users[0][firstname]' => 'Test',
                'users[0][lastname]' => 'User',
                'users[0][email]' => $baseUsername . '_5@test.com',
                'users[0][auth]' => 'manual',
                'users[0][lang]' => 'es',
                'users[0][city]' => 'Tuxtla',
                'users[0][country]' => 'MX',
                'users[0][timezone]' => 'America/Mexico_City'
            ]
        ];

        // TEST 6: Con createpassword=1 (Moodle genera la contraseña)
        $testCases[] = [
            'name' => 'Test 6: Dejar que Moodle genere la contraseña',
            'params' => [
                'wstoken' => MOODLE_TOKEN,
                'wsfunction' => 'core_user_create_users',
                'moodlewsrestformat' => 'json',
                'users[0][username]' => $baseUsername . '_6',
                'users[0][createpassword]' => 1,
                'users[0][firstname]' => 'Test',
                'users[0][lastname]' => 'User',
                'users[0][email]' => $baseUsername . '_6@test.com',
                'users[0][auth]' => 'manual'
            ]
        ];

        // Ejecutar todos los tests
        foreach ($testCases as $index => $test) {
            $testNum = $index + 1;
            echo "<div class='test-case' id='test-$testNum'>";
            echo "<h4>{$test['name']}</h4>";
            
            echo "<details>";
            echo "<summary><strong>📋 Parámetros enviados</strong> (clic para ver)</summary>";
            echo "<pre>" . print_r(array_filter($test['params'], function($key) {
                return $key !== 'wstoken';
            }, ARRAY_FILTER_USE_KEY), true) . "</pre>";
            echo "</details>";
            
            $response = testMoodleRequest($test['params']);
            
            if (isset($response[0]['id'])) {
                echo "<div class='alert alert-success mt-3'>";
                echo "<h5>✅ ¡ÉXITO! Usuario creado</h5>";
                echo "<p><strong>ID:</strong> {$response[0]['id']}<br>";
                echo "<strong>Username:</strong> {$response[0]['username']}</p>";
                echo "</div>";
                
                echo "<script>document.getElementById('test-$testNum').classList.add('success');</script>";
                
                // Si este test tuvo éxito, mostrar qué campos funcionaron
                echo "<div class='alert alert-info'>";
                echo "<strong>🎉 SOLUCIÓN ENCONTRADA:</strong> Esta combinación de campos funciona.<br>";
                echo "Campos necesarios: " . implode(', ', array_keys(array_filter($test['params'], function($key) {
                    return strpos($key, 'users[0]') !== false && $key !== 'users[0][password]';
                }, ARRAY_FILTER_USE_KEY)));
                echo "</div>";
                
                break; // Detener después del primer éxito
                
            } else {
                echo "<div class='alert alert-danger mt-3'>";
                echo "<h5>❌ Error</h5>";
                
                if (isset($response['exception'])) {
                    echo "<p><strong>Exception:</strong> {$response['exception']}</p>";
                }
                
                if (isset($response['message'])) {
                    echo "<p><strong>Mensaje:</strong> {$response['message']}</p>";
                }
                
                if (isset($response['debuginfo'])) {
                    echo "<p><strong>Debug info:</strong> {$response['debuginfo']}</p>";
                }
                
                echo "<details>";
                echo "<summary>Ver respuesta completa</summary>";
                echo "<pre>" . print_r($response, true) . "</pre>";
                echo "</details>";
                
                echo "</div>";
                
                echo "<script>document.getElementById('test-$testNum').classList.add('error');</script>";
            }
            
            echo "</div>";
        }
        ?>

        <hr>
        
        <div class="alert alert-warning">
            <h5>💡 Si todos los tests fallan:</h5>
            <p>El problema podría ser uno de estos:</p>
            <ol>
                <li><strong>Campo personalizado obligatorio:</strong> Tu Moodle puede tener campos personalizados de perfil obligatorios</li>
                <li><strong>Restricciones de email:</strong> El dominio @test.com podría estar bloqueado</li>
                <li><strong>Formato de país inválido:</strong> El código 'MX' podría no ser válido en tu instalación</li>
                <li><strong>Usuario con permisos insuficientes:</strong> Aunque el token tiene los permisos, el usuario asociado al token podría no tenerlos</li>
            </ol>
            
            <p><strong>Siguiente paso:</strong></p>
            <ul>
                <li>Ve a Moodle → Administración → Usuarios → Cuentas → Campos de perfil de usuario</li>
                <li>Verifica si hay campos marcados como "obligatorios"</li>
                <li>También verifica: Administración → Sitio → Usuarios → Políticas de usuario</li>
            </ul>
        </div>

        <hr>
        <a href="index.php" class="btn btn-secondary">← Volver</a>
    </div>
</body>
</html>