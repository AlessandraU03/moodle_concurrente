<?php
/**
 * Ver Credenciales de Docentes para Login
 * Muestra el username REAL que generó Moodle
 */
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Obtener docentes con sus credenciales
$query = "SELECT id, nombre, email, moodle_user_id, 
          IFNULL(username_moodle, '(no sincronizado)') as username
          FROM docente 
          WHERE moodle_user_id IS NOT NULL
          ORDER BY nombre";
$stmt = $db->prepare($query);
$stmt->execute();
$docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Credenciales de Docentes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5 mb-5">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-key"></i> Credenciales de Docentes para Login en Moodle</h4>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    <strong>⚠️ Nota:</strong> El username mostrado aquí es el que Moodle generó automáticamente. 
                    Usa este username exacto para iniciar sesión en Moodle.
                </p>

                <?php if (empty($docentes)): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle"></i> No hay docentes registrados aún.
                    </div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th style="background-color: #28a745; color: white;">
                                        <i class="fas fa-login"></i> Username (para login)
                                    </th>
                                    <th>Password</th>
                                    <th>Email</th>
                                    <th>Moodle ID</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($docentes as $doc): ?>
                                    <tr>
                                        <td><?= $doc['id'] ?></td>
                                        <td><?= htmlspecialchars($doc['nombre']) ?></td>
                                        <td style="background-color: #e8f5e9; font-weight: bold;">
                                            <code><?= htmlspecialchars($doc['username']) ?></code>
                                            <button class="btn btn-sm btn-outline-secondary ms-2" 
                                                    onclick="copyToClipboard('<?= $doc['username'] ?>')">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </td>
                                        <td>
                                            <code>Docente2024!</code>
                                            <button class="btn btn-sm btn-outline-secondary ms-2" 
                                                    onclick="copyToClipboard('Docente2024!')">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </td>
                                        <td><?= htmlspecialchars($doc['email']) ?></td>
                                        <td><?= $doc['moodle_user_id'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="alert alert-success mt-4">
                        <h5><i class="fas fa-check-circle"></i> Instrucciones de Login</h5>
                        <ol>
                            <li>Ve a Moodle: <a href="http://localhost/moodle" target="_blank">http://localhost/moodle</a></li>
                            <li>Usa el <strong>Username</strong> de la tabla superior</li>
                            <li>Usa el <strong>Password: Docente2024!</strong></li>
                            <li>¡Listo! Deberías poder ingresar correctamente</li>
                        </ol>
                    </div>
                <?php endif; ?>

                <a href="alta_docentes.php" class="btn btn-secondary mt-3">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>
    </div>

    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('✅ Copiado al portapapeles: ' + text);
            });
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
