<?php
/**
 * Módulo de Alta - Programas de Estudio
 * public/alta_programa.php
 */
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$mensaje = '';
$tipo_mensaje = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
    $cuatrimestres = isset($_POST['cuatrimestres']) ? intval($_POST['cuatrimestres']) : 0;
    
    if ($nombre && $cuatrimestres > 0) {
        try {
            $query = "INSERT INTO programa_estudio (nombre, cuatrimestres) VALUES (:nombre, :cuatrimestres)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':cuatrimestres', $cuatrimestres);
            
            if ($stmt->execute()) {
                $mensaje = "✅ Programa '$nombre' creado exitosamente";
                $tipo_mensaje = 'success';
            } else {
                $mensaje = "❌ Error al crear el programa";
                $tipo_mensaje = 'danger';
            }
        } catch (Exception $e) {
            $mensaje = "❌ Error: " . $e->getMessage();
            $tipo_mensaje = 'danger';
        }
    } else {
        $mensaje = "❌ Todos los campos son obligatorios";
        $tipo_mensaje = 'warning';
    }
}

// Obtener programas
$query = "SELECT * FROM programa_estudio ORDER BY nombre";
$stmt = $db->prepare($query);
$stmt->execute();
$programas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alta de Programas - Gestión Académica</title>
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
        .table-custom {
            margin-top: 20px;
        }
        .badge-custom {
            background: #667eea;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container mt-5 mb-5">
        <div class="container-custom">
            <div class="header-custom">
                <h1><i class="fas fa-book"></i> Gestión de Programas de Estudio</h1>
                <p class="mb-0">Crear y administrar programas académicos</p>
            </div>

            <div class="p-4">
                <!-- Botón volver -->
                <a href="index.php" class="btn btn-secondary mb-3">
                    <i class="fas fa-arrow-left"></i> Volver al inicio
                </a>

                <!-- Mensaje de feedback -->
                <?php if ($mensaje): ?>
                    <div class="alert alert-<?= $tipo_mensaje ?> alert-dismissible fade show" role="alert">
                        <?= $mensaje ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Formulario -->
                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Crear Nuevo Programa</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-6">
                                <label for="nombre" class="form-label">Nombre del Programa *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       placeholder="Ej: Ingeniería en Software" required>
                            </div>
                            <div class="col-md-6">
                                <label for="cuatrimestres" class="form-label">Número de Cuatrimestres *</label>
                                <input type="number" class="form-control" id="cuatrimestres" name="cuatrimestres" 
                                       min="1" max="20" placeholder="Ej: 10" required>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-custom">
                                    <i class="fas fa-save"></i> Crear Programa
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Tabla de programas -->
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-list"></i> Programas Registrados</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($programas) > 0): ?>
                            <table class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Cuatrimestres</th>
                                        <th>Fecha Creación</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($programas as $prog): ?>
                                        <tr>
                                            <td><span class="badge badge-custom"><?= $prog['id'] ?></span></td>
                                            <td><?= htmlspecialchars($prog['nombre']) ?></td>
                                            <td><strong><?= $prog['cuatrimestres'] ?></strong></td>
                                            <td><?= $prog['fecha_creacion'] ?? 'N/A' ?></td>
                                            <td>
                                                <a href="alta_asignaturas.php?programa_id=<?= $prog['id'] ?>" 
                                                   class="btn btn-sm btn-info">
                                                    <i class="fas fa-book"></i> Asignaturas
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> No hay programas registrados aún
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
