<?php
/**
 * Prueba de Conexión con Moodle y Base de Datos
 * Archivo: public/test_connection.php
 */

require_once '../config/database.php';
require_once '../config/moodle_config.php';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba de Conexión - Gestión Académica</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 50px 0;
        }
        .test-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            padding: 30px;
            margin-bottom: 20px;
        }
        .success {
            color: #28a745;
            font-weight: bold;
        }
        .error {
            color: #dc3545;
            font-weight: bold;
        }
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #007bff;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="text-white text-center mb-5">🔧 Prueba de Conexión - Sistema de Gestión Académica</h1>
        
        <!-- Prueba de Base de Datos -->
        <div class="test-card">
            <h3>1️⃣ Conexión a Base de Datos MySQL</h3>
            <hr>
            <?php
            try {
                $database = new Database();
                $conn = $database->getConnection();
                
                if ($conn) {
                    echo '<p class="success">✅ Conexión exitosa a la base de datos</p>';
                    
                    // Probar consulta
                    $query = "SELECT COUNT(*) as total FROM programa_estudio";
                    $stmt = $conn->prepare($query);
                    $stmt->execute();
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    echo '<div class="info-box">';
                    echo '<strong>Base de datos:</strong> gestion_academica<br>';
                    echo '<strong>Programas de estudio encontrados:</strong> ' . $result['total'];
                    echo '</div>';
                    
                    // Contar otras tablas
                    $tablas = ['asignaturas', 'docente', 'grupos', 'alumno'];
                    foreach ($tablas as $tabla) {
                        $query = "SELECT COUNT(*) as total FROM $tabla";
                        $stmt = $conn->prepare($query);
                        $stmt->execute();
                        $result = $stmt->fetch(PDO::FETCH_ASSOC);
                        echo "<p>📊 Registros en tabla <strong>$tabla</strong>: {$result['total']}</p>";
                    }
                }
            } catch (Exception $e) {
                echo '<p class="error">❌ Error de conexión: ' . $e->getMessage() . '</p>';
            }
            ?>
        </div>
        
        <!-- Prueba de Moodle API -->
        <div class="test-card">
            <h3>2️⃣ Conexión con API de Moodle</h3>
            <hr>
            <?php
            $testResult = MoodleConfig::testConnection();
            
            if ($testResult['success']) {
                echo '<p class="success">✅ Conexión exitosa con Moodle</p>';
                echo '<div class="info-box">';
                echo '<strong>Nombre del sitio:</strong> ' . htmlspecialchars($testResult['sitename']) . '<br>';
                echo '<strong>Versión de Moodle:</strong> ' . htmlspecialchars($testResult['version']) . '<br>';
                echo '<strong>Usuario API:</strong> ' . htmlspecialchars($testResult['username']);
                echo '</div>';
            } else {
                echo '<p class="error">❌ Error de conexión con Moodle</p>';
                echo '<div class="alert alert-danger">' . htmlspecialchars($testResult['message']) . '</div>';
            }
            ?>
        </div>
        
        <!-- Prueba de funciones de Moodle -->
        <div class="test-card">
            <h3>3️⃣ Prueba de Funciones de Moodle</h3>
            <hr>
            <?php
            require_once '../controllers/MoodleController.php';
            $moodleController = new MoodleController();
            
            // Probar verificación de curso
            echo '<h5>🔍 Verificar si existe un curso de prueba:</h5>';
            $cursoTest = $moodleController->verificarCursoExiste('CURSO_PRUEBA_123');
            if ($cursoTest['existe']) {
                echo '<p class="success">✅ El curso de prueba existe</p>';
            } else {
                echo '<p class="text-warning">⚠️ El curso de prueba no existe (esto es normal)</p>';
            }
            
            // Probar verificación de usuario
            echo '<h5 class="mt-3">👤 Verificar usuario API:</h5>';
            $usuarioTest = $moodleController->verificarUsuarioExiste('api_user');
            if ($usuarioTest['existe']) {
                echo '<p class="success">✅ Usuario API encontrado</p>';
                echo '<div class="info-box">';
                echo '<strong>ID:</strong> ' . $usuarioTest['usuario']['id'] . '<br>';
                echo '<strong>Nombre completo:</strong> ' . $usuarioTest['usuario']['fullname'] . '<br>';
                echo '<strong>Email:</strong> ' . $usuarioTest['usuario']['email'];
                echo '</div>';
            } else {
                echo '<p class="error">❌ Usuario API no encontrado</p>';
            }
            ?>
        </div>
        
        <!-- Resumen -->
        <div class="test-card">
            <h3>✅ Resumen de Configuración</h3>
            <hr>
            <div class="info-box">
                <p><strong>URL de Moodle:</strong> <?php echo MoodleConfig::$moodle_url; ?></p>
                <p><strong>Token configurado:</strong> <?php echo substr(MoodleConfig::$token, 0, 8) . '...'; ?></p>
                <p><strong>Base de datos:</strong> gestion_academica</p>
            </div>
            <div class="alert alert-success mt-3">
                <strong>🎉 Si todo está en verde, ¡tu configuración es correcta!</strong><br>
                Puedes continuar con el desarrollo de la aplicación principal.
            </div>
            <div class="text-center mt-3">
                <a href="index.php" class="btn btn-primary btn-lg">Ir a la Aplicación Principal</a>
            </div>
        </div>
    </div>
</body>
</html>