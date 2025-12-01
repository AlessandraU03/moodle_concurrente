<?php
/**
 * Módulo de Alta - Asignaturas
 * public/alta_asignaturas.php
 */
require_once '../config/database.php';
require_once '../helpers/ProgramaHelper.php';

$database = new Database();
$db = $database->getConnection();

$programa_id = isset($_GET['programa_id']) ? intval($_GET['programa_id']) : 0;
$mensaje = '';
$tipo_mensaje = '';

// Obtener programa
if ($programa_id > 0) {
    $query = "SELECT * FROM programa_estudio WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $programa_id);
    $stmt->execute();
    $programa = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$programa) {
        header("Location: alta_programa.php");
        exit;
    }
} else {
    header("Location: alta_programa.php");
    exit;
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
    $cuatrimestre = isset($_POST['cuatrimestre']) ? intval($_POST['cuatrimestre']) : 0;
    $codigo = isset($_POST['codigo']) ? trim($_POST['codigo']) : '';
    
    if ($nombre && $cuatrimestre > 0) {
        try {
            // Generar código dinámico basado en el nombre del programa
            if (!$codigo) {
                $codigo = ProgramaHelper::generarCodigoAsignatura($programa['nombre'], $cuatrimestre);
            }
            
            // Insertar asignatura
            $query = "INSERT INTO asignaturas (nombre, cuatrimestre, programa_id, codigo) 
                      VALUES (:nombre, :cuatrimestre, :programa_id, :codigo)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':cuatrimestre', $cuatrimestre);
            $stmt->bindParam(':programa_id', $programa_id);
            $stmt->bindParam(':codigo', $codigo);
            
            if ($stmt->execute()) {
                $mensaje = "✅ Asignatura '$nombre' creada exitosamente (Código: $codigo)";
                $tipo_mensaje = 'success';
                // Re-obtener asignaturas después de insertar
                $query_refresh = "SELECT * FROM asignaturas WHERE programa_id = :programa_id ORDER BY cuatrimestre, nombre";
                $stmt_refresh = $db->prepare($query_refresh);
                $stmt_refresh->bindParam(':programa_id', $programa_id);
                $stmt_refresh->execute();
                $asignaturas = $stmt_refresh->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $error_info = $stmt->errorInfo();
                $mensaje = "❌ Error al crear la asignatura: " . $error_info[2];
                $tipo_mensaje = 'danger';
                // Obtener asignaturas existentes
                $query_err = "SELECT * FROM asignaturas WHERE programa_id = :programa_id ORDER BY cuatrimestre, nombre";
                $stmt_err = $db->prepare($query_err);
                $stmt_err->bindParam(':programa_id', $programa_id);
                $stmt_err->execute();
                $asignaturas = $stmt_err->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Exception $e) {
            $mensaje = "❌ Error: " . $e->getMessage();
            $tipo_mensaje = 'danger';
            // Obtener asignaturas existentes
            $query_ex = "SELECT * FROM asignaturas WHERE programa_id = :programa_id ORDER BY cuatrimestre, nombre";
            $stmt_ex = $db->prepare($query_ex);
            $stmt_ex->bindParam(':programa_id', $programa_id);
            $stmt_ex->execute();
            $asignaturas = $stmt_ex->fetchAll(PDO::FETCH_ASSOC);
        }
    } else {
        $mensaje = "❌ Todos los campos son obligatorios";
        $tipo_mensaje = 'warning';
        // Obtener asignaturas existentes
        $query_val = "SELECT * FROM asignaturas WHERE programa_id = :programa_id ORDER BY cuatrimestre, nombre";
        $stmt_val = $db->prepare($query_val);
        $stmt_val->bindParam(':programa_id', $programa_id);
        $stmt_val->execute();
        $asignaturas = $stmt_val->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    // Si no es POST, obtener asignaturas normalmente
    $query = "SELECT * FROM asignaturas WHERE programa_id = :programa_id ORDER BY cuatrimestre, nombre";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':programa_id', $programa_id);
    $stmt->execute();
    $asignaturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alta de Asignaturas - Gestión Académica</title>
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
                <h1><i class="fas fa-book"></i> Gestión de Asignaturas</h1>
                <p class="mb-0">Programa: <strong><?= htmlspecialchars($programa['nombre']) ?></strong></p>
            </div>

            <div class="p-4">
                <a href="alta_programa.php" class="btn btn-secondary mb-3">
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
                        <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Crear Nueva Asignatura</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-6">
                                <label for="nombre" class="form-label">Nombre de la Asignatura *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required>
                            </div>
                            <div class="col-md-3">
                                <label for="cuatrimestre" class="form-label">Cuatrimestre *</label>
                                <select class="form-select" id="cuatrimestre" name="cuatrimestre" required>
                                    <option value="">Seleccione...</option>
                                    <?php for ($i = 1; $i <= $programa['cuatrimestres']; $i++): ?>
                                        <option value="<?= $i ?>">Cuatrimestre <?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="codigo" class="form-label">Código (opcional)</label>
                                <input type="text" class="form-control" id="codigo" name="codigo" placeholder="Ej: ISW-01-001">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-custom">
                                    <i class="fas fa-save"></i> Crear Asignatura
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-list"></i> Asignaturas Registradas</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($asignaturas) > 0): ?>
                            <?php 
                            $cuatrimestre_actual = -1;
                            foreach ($asignaturas as $asig): 
                                if ($asig['cuatrimestre'] != $cuatrimestre_actual):
                                    if ($cuatrimestre_actual != -1) echo '</table></div>';
                                    $cuatrimestre_actual = $asig['cuatrimestre'];
                                    echo '<h6 class="mt-4">Cuatrimestre ' . $cuatrimestre_actual . '</h6>';
                                    echo '<div style="overflow-x: auto;">';
                                    echo '<table class="table table-sm table-striped">';
                                    echo '<thead><tr><th>ID</th><th>Nombre</th><th>Código</th></tr></thead><tbody>';
                                endif;
                            ?>
                                <tr>
                                    <td><?= $asig['id'] ?></td>
                                    <td><?= htmlspecialchars($asig['nombre']) ?></td>
                                    <td><code><?= $asig['codigo'] ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php echo '</tbody></table></div>'; ?>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> No hay asignaturas registradas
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
