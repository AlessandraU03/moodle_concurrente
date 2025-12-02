<?php
/**
 * Verificador de Configuración BD
 * Asegura que la BD está lista para el nuevo sistema de login
 */
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$mensaje = '';
$errores = [];
$advertencias = [];
$ok = [];

// 1. Verificar tabla docente
try {
    $query = "DESCRIBE docente";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $columnas = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (in_array('username_moodle', $columnas)) {
        $ok[] = "✅ Columna 'username_moodle' existe en tabla docente";
    } else {
        $advertencias[] = "⚠️ Columna 'username_moodle' NO existe. Se agregará automáticamente al crear el primer docente.";
    }
} catch (Exception $e) {
    $errores[] = "❌ Error verificando tabla docente: " . $e->getMessage();
}

// 2. Verificar tabla programa_estudio
try {
    $query = "SELECT COUNT(*) FROM programa_estudio";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    $ok[] = "✅ Tabla 'programa_estudio' existe con $count registros";
} catch (Exception $e) {
    $errores[] = "❌ Error en tabla programa_estudio: " . $e->getMessage();
}

// 3. Verificar si hay docentes sin username_moodle
try {
    $query = "SELECT COUNT(*) FROM docente WHERE username_moodle IS NULL";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    if ($count > 0) {
        $advertencias[] = "⚠️ Hay $count docentes sin username_moodle. Se sincronizarán al recrearlos.";
    } else {
        $ok[] = "✅ Todos los docentes tienen username_moodle";
    }
} catch (Exception $e) {
    // Tabla posiblemente vacía, no es error
}

// 4. Verificar conexión a Moodle
require_once '../config/moodle_config.php';
$test = MoodleConfig::testConnection();
if ($test['success']) {
    $ok[] = "✅ Conexión a Moodle OK (" . $test['sitename'] . ")";
} else {
    $errores[] = "❌ Error conectando a Moodle: " . $test['message'];
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificar Configuración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5 mb-5">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-cogs"></i> Verificación de Configuración</h4>
            </div>
            <div class="card-body">
                <h5 class="mt-3"><i class="fas fa-check-circle text-success"></i> Estado OK</h5>
                <ul class="list-group mb-3">
                    <?php foreach ($ok as $item): ?>
                        <li class="list-group-item" style="background-color: #d4edda; border-color: #c3e6cb;">
                            <?= $item ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if (!empty($advertencias)): ?>
                    <h5 class="mt-4"><i class="fas fa-exclamation-circle text-warning"></i> Advertencias</h5>
                    <ul class="list-group mb-3">
                        <?php foreach ($advertencias as $item): ?>
                            <li class="list-group-item" style="background-color: #fff3cd; border-color: #ffeaa7;">
                                <?= $item ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if (!empty($errores)): ?>
                    <h5 class="mt-4"><i class="fas fa-times-circle text-danger"></i> Errores</h5>
                    <ul class="list-group mb-3">
                        <?php foreach ($errores as $item): ?>
                            <li class="list-group-item" style="background-color: #f8d7da; border-color: #f5c6cb;">
                                <?= $item ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div class="alert alert-info mt-4">
                    <h5><i class="fas fa-info-circle"></i> Próximos Pasos</h5>
                    <ol>
                        <li><strong>Crear un docente:</strong> 
                            <a href="alta_docentes.php">Ir a Alta de Docentes</a>
                        </li>
                        <li><strong>Ver credenciales:</strong> 
                            <a href="ver_credenciales_docentes.php">Ver Credenciales</a>
                        </li>
                        <li><strong>Probar login:</strong> 
                            <a href="test_login_moodle.php">Probar Login</a>
                        </li>
                    </ol>
                </div>

                <a href="index.php" class="btn btn-secondary mt-3">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
