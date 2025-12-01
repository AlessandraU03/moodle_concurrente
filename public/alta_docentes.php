<?php
/**
 * Módulo de Alta - Docentes
 * public/alta_docentes.php
 */
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$mensaje = '';
$tipo_mensaje = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $especialidad = isset($_POST['especialidad']) ? trim($_POST['especialidad']) : '';
    
    if ($nombre && $email) {
        try {
            $query = "INSERT INTO docente (nombre, email, especialidad) VALUES (:nombre, :email, :especialidad)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':especialidad', $especialidad);
            
            if ($stmt->execute()) {
                $mensaje = "✅ Docente '$nombre' creado exitosamente";
                $tipo_mensaje = 'success';
            } else {
                $mensaje = "❌ Error al crear el docente";
                $tipo_mensaje = 'danger';
            }
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                $mensaje = "❌ El email ya está registrado";
            } else {
                $mensaje = "❌ Error: " . $e->getMessage();
            }
            $tipo_mensaje = 'danger';
        }
    } else {
        $mensaje = "❌ Nombre y email son obligatorios";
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
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        .container-custom {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .header-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .btn-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
        }
        .btn-custom:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            color: white;
        }
    </style>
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
                            <div class="col-md-6">
                                <label for="nombre" class="form-label">Nombre Completo *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="col-12">
                                <label for="especialidad" class="form-label">Especialidad (opcional)</label>
                                <input type="text" class="form-control" id="especialidad" name="especialidad" 
                                       placeholder="Ej: Ingeniería de Software">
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
                                        <th>Especialidad</th>
                                        <th>Moodle ID</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($docentes as $doc): ?>
                                        <tr>
                                            <td><?= $doc['id'] ?></td>
                                            <td><?= htmlspecialchars($doc['nombre']) ?></td>
                                            <td><?= htmlspecialchars($doc['email']) ?></td>
                                            <td><?= htmlspecialchars($doc['asignatura_id'] ?? 'N/A') ?></td>
                                            <td><?= $doc['moodle_user_id'] ? '✅' : '❌' ?></td>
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
