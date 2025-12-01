<?php
/**
 * Módulo de Alta - Grupos
 * public/alta_grupos.php
 */
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$mensaje = '';
$tipo_mensaje = '';

// Obtener programas
$query = "SELECT * FROM programa_estudio ORDER BY nombre";
$stmt = $db->prepare($query);
$stmt->execute();
$programas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
    $asignatura_id = isset($_POST['asignatura_id']) ? intval($_POST['asignatura_id']) : 0;
    $docente_id = isset($_POST['docente_id']) ? intval($_POST['docente_id']) : 0;
    
    if ($nombre && $asignatura_id && $docente_id) {
        try {
            // Obtener cuatrimestre de la asignatura
            $q = "SELECT cuatrimestre FROM asignaturas WHERE id = :id";
            $s = $db->prepare($q);
            $s->bindParam(':id', $asignatura_id);
            $s->execute();
            $asig = $s->fetch();
            
            $query = "INSERT INTO grupos (nombre, asignatura_id, docente_id, cuatrimestre) 
                      VALUES (:nombre, :asignatura_id, :docente_id, :cuatrimestre)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':asignatura_id', $asignatura_id);
            $stmt->bindParam(':docente_id', $docente_id);
            $stmt->bindParam(':cuatrimestre', $asig['cuatrimestre']);
            
            if ($stmt->execute()) {
                $mensaje = "✅ Grupo '$nombre' creado exitosamente";
                $tipo_mensaje = 'success';
            } else {
                $mensaje = "❌ Error al crear el grupo";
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

// Obtener docentes
$query = "SELECT * FROM docente ORDER BY nombre";
$stmt = $db->prepare($query);
$stmt->execute();
$docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener grupos con información
$query = "SELECT g.*, a.nombre as asignatura_nombre, a.codigo, d.nombre as docente_nombre,
          COUNT(ga.alumno_id) as total_alumnos
          FROM grupos g
          INNER JOIN asignaturas a ON a.id = g.asignatura_id
          INNER JOIN docente d ON d.id = g.docente_id
          LEFT JOIN grupo_alumnos ga ON ga.grupo_id = g.id
          GROUP BY g.id
          ORDER BY g.cuatrimestre, a.nombre
          LIMIT 100";
$stmt = $db->prepare($query);
$stmt->execute();
$grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alta de Grupos - Gestión Académica</title>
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
                <h1><i class="fas fa-users"></i> Gestión de Grupos</h1>
                <p class="mb-0">Crear y registrar grupos de clases</p>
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
                        <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Crear Nuevo Grupo</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-4">
                                <label for="nombre" class="form-label">Nombre del Grupo *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       placeholder="Ej: A, B, C, 1-A" required>
                            </div>
                            <div class="col-md-4">
                                <label for="programa_id" class="form-label">Programa *</label>
                                <select class="form-select" id="programa_id" required>
                                    <option value="">Seleccione...</option>
                                    <?php foreach ($programas as $prog): ?>
                                        <option value="<?= $prog['id'] ?>"><?= htmlspecialchars($prog['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="asignatura_id" class="form-label">Asignatura *</label>
                                <select class="form-select" id="asignatura_id" name="asignatura_id" required>
                                    <option value="">Seleccione programa primero...</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="docente_id" class="form-label">Docente *</label>
                                <select class="form-select" id="docente_id" name="docente_id" required>
                                    <option value="">Seleccione...</option>
                                    <?php foreach ($docentes as $doc): ?>
                                        <option value="<?= $doc['id'] ?>"><?= htmlspecialchars($doc['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-custom">
                                    <i class="fas fa-save"></i> Crear Grupo
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-list"></i> Grupos Registrados</h5>
                    </div>
                    <div class="card-body">
                        <div style="overflow-x: auto;">
                            <table class="table table-striped table-hover table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Grupo</th>
                                        <th>Asignatura</th>
                                        <th>Docente</th>
                                        <th>Cuatrimestre</th>
                                        <th>Alumnos</th>
                                        <th>Sincronizado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($grupos as $g): ?>
                                        <tr>
                                            <td><?= $g['id'] ?></td>
                                            <td><strong><?= htmlspecialchars($g['nombre']) ?></strong></td>
                                            <td><?= htmlspecialchars($g['asignatura_nombre']) ?><br><small class="text-muted"><?= $g['codigo'] ?></small></td>
                                            <td><?= htmlspecialchars($g['docente_nombre']) ?></td>
                                            <td><?= $g['cuatrimestre'] ?></td>
                                            <td><span class="badge bg-info"><?= $g['total_alumnos'] ?></span></td>
                                            <td><?= $g['moodle_course_id'] ? '✅' : '❌' ?></td>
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#programa_id').change(function() {
                const programa_id = $(this).val();
                console.log('Programa seleccionado:', programa_id);
                
                if (!programa_id) {
                    $('#asignatura_id').html('<option value="">Seleccione programa primero...</option>');
                    return;
                }
                
                // Mostrar loading
                $('#asignatura_id').html('<option value="">Cargando asignaturas...</option>');
                
                // Obtener las asignaturas de TODOS los cuatrimestres del programa seleccionado
                $.ajax({
                    url: '../api/get_asignaturas_por_programa.php',
                    type: 'POST',
                    data: { programa_id: programa_id },
                    dataType: 'json',
                    success: function(data) {
                        console.log('Respuesta API:', data);
                        
                        if (data.success && data.asignaturas && data.asignaturas.length > 0) {
                            let options = '<option value="">Seleccione...</option>';
                            data.asignaturas.forEach(function(a) {
                                options += `<option value="${a.id}">${a.nombre} (${a.codigo}) - Cuatrimestre ${a.cuatrimestre}</option>`;
                            });
                            $('#asignatura_id').html(options);
                            console.log('✅ Asignaturas cargadas:', data.asignaturas.length);
                        } else {
                            console.log('❌ Sin asignaturas en respuesta:', data);
                            $('#asignatura_id').html('<option value="">No hay asignaturas para este programa</option>');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Error en AJAX:', status, error);
                        console.error('Respuesta:', xhr.responseText);
                        $('#asignatura_id').html('<option value="">Error al cargar asignaturas</option>');
                    }
                });
            });
        });
    </script>
</body>
</html>
