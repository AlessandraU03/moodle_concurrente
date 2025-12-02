<?php
/**
 * Módulo de Alta - Docentes
 * public/alta_docentes.php
 */
require_once '../config/database.php';
require_once '../helpers/ProgramaHelper.php';
require_once '../config/moodle_config.php';
require_once '../controllers/MoodleController.php';

$database = new Database();
$db = $database->getConnection();

$mensaje = '';
$tipo_mensaje = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
    
    if ($nombre) {
        try {
            // Generar email automáticamente basado en el nombre
            $email_generado = ProgramaHelper::generarEmailDocente($nombre, 'Ingeniería en Software');
            
            // Generar username para Moodle (nombre.apellido)
            $username_moodle = ProgramaHelper::generarUsernameMoodle($nombre);
            
            // Dividir nombre para Moodle
            $nombres = explode(' ', $nombre);
            $firstname = $nombres[0] ?? 'Docente';
            $lastname = implode(' ', array_slice($nombres, 1)) ?: 'Usuario';
            
            // CREAR EN MOODLE PRIMERO
            $controller = new MoodleController();
            $resultado_moodle = $controller->crearUsuario([
                'username' => $username_moodle,
                'password' => 'Docente2024!',
                'firstname' => $firstname,
                'lastname' => $lastname,
                'email' => $email_generado
            ]);
            
            $moodle_user_id = null;
            $username_real = $username_moodle; // Por defecto, el que enviamos
            $mensaje_moodle = '';
            
            if ($resultado_moodle['success']) {
                $moodle_user_id = $resultado_moodle['usuario_id'];
                // 🔥 CAPTURAR EL USERNAME REAL QUE MOODLE GENERÓ
                $username_real = $resultado_moodle['username_real'] ?? $username_moodle;
                $mensaje_moodle = "en Moodle con ID: " . $moodle_user_id;
            } else if ($resultado_moodle['usuario_ya_existe'] ?? false) {
                $moodle_user_id = $resultado_moodle['usuario_id'];
                $username_real = $resultado_moodle['usuario']['username'] ?? $username_moodle;
                $mensaje_moodle = "ya existe en Moodle con ID: " . $moodle_user_id;
            } else {
                $mensaje_moodle = "pero hubo un error en Moodle: " . ($resultado_moodle['message'] ?? 'Desconocido');
            }
            
            // INSERTAR EN BD CON EL USERNAME REAL
            $query = "INSERT INTO docente (nombre, email, moodle_user_id, username_moodle) 
                      VALUES (:nombre, :email, :moodle_id, :username_real)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':email', $email_generado);
            $stmt->bindParam(':moodle_id', $moodle_user_id);
            $stmt->bindParam(':username_real', $username_real);
            
            if ($stmt->execute()) {
                $docente_id = $db->lastInsertId();
                $mensaje = "✅ Docente '$nombre' creado exitosamente " . $mensaje_moodle . 
                           "<br><strong>Username para login:</strong> <code>$username_real</code>" .
                           "<br><strong>Password:</strong> <code>Docente2024!</code>" .
                           "<br><strong>Email:</strong> <code>$email_generado</code>";
                $tipo_mensaje = 'success';
            } else {
                $mensaje = "❌ Error al crear el docente en BD";
                $tipo_mensaje = 'danger';
            }
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                $mensaje = "❌ El docente ya está registrado";
            } else {
                $mensaje = "❌ Error: " . $e->getMessage();
            }
            $tipo_mensaje = 'danger';
        }
    } else {
        $mensaje = "❌ El nombre es obligatorio";
        $tipo_mensaje = 'warning';
    }
}

// Obtener docentes
$query = "SELECT * FROM docente ORDER BY nombre LIMIT 100";
$stmt = $db->prepare($query);
$stmt->execute();
$docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alta de Docentes - Gestión Académica</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/formularios.css">
</head>
<body>
    <div class="container mt-5 mb-5">
        <div class="container-custom">
            <div class="header-custom">
                <h1><i class="fas fa-chalkboard-teacher"></i> Gestión de Docentes</h1>
                <p class="mb-0">Crear y registrar docentes</p>
            </div>

            <div class="p-4">
                <a href="index.php" class="btn btn-secondary mb-3">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>

                <?php if ($mensaje): ?>
                    <div class="alert alert-<?= $tipo_mensaje ?> alert-dismissible fade show" role="alert">
                        <?= $mensaje ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Registrar Nuevo Docente</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-12">
                                <label for="nombre" class="form-label">Nombre Completo *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required 
                                       placeholder="El email se generará automáticamente">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-custom">
                                    <i class="fas fa-save"></i> Registrar Docente
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-list"></i> Docentes Registrados</h5>
                    </div>
                    <div class="card-body">
                        <div style="overflow-x: auto;">
                            <table class="table table-striped table-hover table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Email</th>
                                        <th>Moodle ID</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($docentes as $doc): ?>
                                        <tr>
                                            <td><?= $doc['id'] ?></td>
                                            <td><?= htmlspecialchars($doc['nombre']) ?></td>
                                            <td><?= htmlspecialchars($doc['email']) ?></td>
                                            <td><?= $doc['moodle_user_id'] ? '✅ ' . $doc['moodle_user_id'] : '❌' ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
