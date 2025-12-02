<?php
/**
 * Test de Login en Moodle
 * Verifica que las credenciales funcionen correctamente
 */
require_once '../config/database.php';
require_once '../config/moodle_config.php';

$database = new Database();
$db = $database->getConnection();

$resultado_test = null;
$username_test = '';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_test = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password_test = isset($_POST['password']) ? $_POST['password'] : '';
    
    if ($username_test && $password_test) {
        // Intentar obtener el usuario de Moodle
        $resultado_test = MoodleConfig::callMoodleAPI('core_user_get_users', [
            'criteria[0][key]' => 'username',
            'criteria[0][value]' => $username_test
        ]);
        
        if (isset($resultado_test['users']) && !empty($resultado_test['users'])) {
            $usuario = $resultado_test['users'][0];
            $mensaje = "✅ Usuario encontrado en Moodle: " . $usuario['firstname'] . " " . $usuario['lastname'];
        } else {
            $mensaje = "❌ Usuario NO encontrado en Moodle";
        }
    }
}

// Obtener docentes para la lista desplegable
$query = "SELECT DISTINCT username_moodle FROM docente WHERE username_moodle IS NOT NULL ORDER BY username_moodle";
$stmt = $db->prepare($query);
$stmt->execute();
$usernames = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test de Login - Moodle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5 mb-5">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h4 class="mb-0"><i class="fas fa-flask"></i> Test de Login en Moodle</h4>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Usa este formulario para verificar que las credenciales funcionan en Moodle.
                </p>

                <?php if ($mensaje): ?>
                    <div class="alert alert-<?= strpos($mensaje, '✅') !== false ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
                        <?= $mensaje ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    
                    <?php if ($resultado_test && isset($resultado_test['users'])): ?>
                        <div class="card bg-light mt-3">
                            <div class="card-body">
                                <h5>Información del Usuario en Moodle:</h5>
                                <pre style="background-color: white; padding: 10px; border-radius: 5px;">
<?php
                                $usuario = $resultado_test['users'][0];
                                echo "Username: " . $usuario['username'] . "\n";
                                echo "Nombre: " . $usuario['firstname'] . " " . $usuario['lastname'] . "\n";
                                echo "Email: " . $usuario['email'] . "\n";
                                echo "ID Moodle: " . $usuario['id'] . "\n";
                                echo "Auth: " . ($usuario['auth'] ?? 'manual') . "\n";
?>
                                </pre>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <form method="POST" class="row g-3">
                    <div class="col-md-6">
                        <label for="username" class="form-label">Username (de la tabla anterior)</label>
                        <select class="form-select" id="username" name="username" required>
                            <option value="">-- Selecciona un usuario --</option>
                            <?php foreach ($usernames as $un): ?>
                                <option value="<?= htmlspecialchars($un) ?>" <?= $username_test === $un ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($un) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" 
                               value="Docente2024!" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-key"></i> Verificar Credenciales
                        </button>
                    </div>
                </form>

                <hr>

                <div class="alert alert-info mt-4">
                    <h5><i class="fas fa-lightbulb"></i> Instrucciones:</h5>
                    <ol>
                        <li>Selecciona un usuario de la lista</li>
                        <li>Usa password: <strong>Docente2024!</strong></li>
                        <li>Haz clic en "Verificar Credenciales"</li>
                        <li>Si ves ✅, significa que el usuario existe en Moodle y puedes intentar login</li>
                        <li>Para login real, ve a: <a href="http://localhost/moodle" target="_blank">http://localhost/moodle</a></li>
                    </ol>
                </div>

                <a href="ver_credenciales_docentes.php" class="btn btn-secondary mt-3">
                    <i class="fas fa-arrow-left"></i> Ver Credenciales
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
