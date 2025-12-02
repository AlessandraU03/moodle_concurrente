<?php
/**
 * Verificación de Docentes en Moodle
 * Muestra si el docente se creó correctamente y puede hacer login
 */
require_once '../config/database.php';
require_once '../config/moodle_config.php';

$database = new Database();
$db = $database->getConnection();

// Obtener docentes que tienen asignado un curso
$query = "SELECT DISTINCT 
    d.id, 
    d.nombre, 
    d.email, 
    d.moodle_user_id,
    d.username_moodle,
    COUNT(DISTINCT g.id) as total_grupos,
    GROUP_CONCAT(DISTINCT a.nombre) as asignaturas
FROM docente d
LEFT JOIN grupos g ON g.docente_id = d.id
LEFT JOIN asignaturas a ON a.id = g.asignatura_id
WHERE d.moodle_user_id IS NOT NULL
GROUP BY d.id
ORDER BY d.nombre";

$stmt = $db->prepare($query);
$stmt->execute();
$docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación de Docentes - Moodle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5 mb-5">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-chalkboard-teacher"></i> Docentes Registrados en Moodle</h4>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    <strong>✅ Estado:</strong> Docentes que se han sincronizado exitosamente con Moodle y pueden hacer login.
                </p>

                <?php if (empty($docentes)): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle"></i> No hay docentes sincronizados aún.
                    </div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre Docente</th>
                                    <th style="background-color: #28a745;">Username</th>
                                    <th>Email</th>
                                    <th>Moodle ID</th>
                                    <th>Grupos Asignados</th>
                                    <th>Asignaturas</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($docentes as $doc): ?>
                                    <tr>
                                        <td><?= $doc['id'] ?></td>
                                        <td><?= htmlspecialchars($doc['nombre']) ?></td>
                                        <td style="background-color: #e8f5e9; font-weight: bold;">
                                            <code><?= htmlspecialchars($doc['username_moodle'] ?? $doc['email']) ?></code>
                                            <button class="btn btn-sm btn-outline-secondary ms-2" 
                                                    onclick="copyToClipboard('<?= $doc['username_moodle'] ?? $doc['email'] ?>')">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </td>
                                        <td><?= htmlspecialchars($doc['email']) ?></td>
                                        <td>
                                            <?php if ($doc['moodle_user_id']): ?>
                                                ✅ <?= $doc['moodle_user_id'] ?>
                                            <?php else: ?>
                                                ❌
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?= $doc['total_grupos'] ?></span>
                                        </td>
                                        <td>
                                            <small><?= htmlspecialchars($doc['asignaturas'] ?? 'N/A') ?></small>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" 
                                                    onclick="verificarDocente('<?= htmlspecialchars($doc['username_moodle'] ?? $doc['email']) ?>')">
                                                <i class="fas fa-check"></i> Verificar
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="alert alert-success mt-4">
                        <h5><i class="fas fa-check-circle"></i> Instrucciones de Login para Docentes</h5>
                        <ol>
                            <li>Ve a Moodle: <a href="http://localhost/moodle" target="_blank">http://localhost/moodle</a></li>
                            <li>Username: <strong>[El de la columna "Username" arriba]</strong></li>
                            <li>Password: <strong>Docente2024!</strong></li>
                            <li>Después de entrar, podrá ver los cursos asignados</li>
                        </ol>
                    </div>
                <?php endif; ?>

                <a href="index.php" class="btn btn-secondary mt-3">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('✅ Copiado: ' + text);
            });
        }

        function verificarDocente(username) {
            fetch('../api/verificar_docente.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'username=' + encodeURIComponent(username)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.existe) {
                    alert('✅ Docente encontrado en Moodle\n\nID: ' + data.user_id + '\nNombre: ' + data.usuario.firstname + ' ' + data.usuario.lastname);
                } else {
                    alert('❌ Docente NO encontrado en Moodle');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al verificar');
            });
        }
    </script>
</body>
</html>
