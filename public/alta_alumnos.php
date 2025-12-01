<?php
/**
 * Módulo de Alta - Alumnos (Generación Automática)
 * public/alta_alumnos.php
 */
require_once '../config/database.php';
require_once '../helpers/ProgramaHelper.php';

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
    $programa_id = isset($_POST['programa_id']) ? intval($_POST['programa_id']) : 0;
    $cuatrimestre = isset($_POST['cuatrimestre']) ? intval($_POST['cuatrimestre']) : 0;
    
    if ($nombre && $programa_id && $cuatrimestre) {
        try {
            // Obtener información del programa
            $query = "SELECT nombre FROM programa_estudio WHERE id = :programa_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':programa_id', $programa_id);
            $stmt->execute();
            $programa = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$programa) {
                throw new Exception("Programa no encontrado");
            }
            
            $nombre_programa = $programa['nombre'];
            
            // GENERAR MATRÍCULA AUTOMÁTICAMENTE
            // Formato: 6 dígitos numéricos consecutivos
            // Ejemplo: 233303, 233304, 233305...
            
            // Obtener la última matrícula registrada globalmente
            $query = "SELECT matricula FROM alumno 
                      ORDER BY CAST(matricula AS UNSIGNED) DESC LIMIT 1";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $ultimo_alumno = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $numero_matricula = 233303; // Número inicial
            if ($ultimo_alumno && !empty($ultimo_alumno['matricula'])) {
                // Incrementar la última matrícula en 1
                $numero_matricula = intval($ultimo_alumno['matricula']) + 1;
            }
            
            // Generar matrícula como string de 6 dígitos
            $matricula = str_pad($numero_matricula, 6, '0', STR_PAD_LEFT);
            
            // GENERAR EMAIL AUTOMÁTICAMENTE
            // Formato: nombre.matricula@alumnos.edu.mx
            $nombre_limpio = strtolower(trim($nombre));
            $nombre_limpio = str_replace([' ', 'á', 'é', 'í', 'ó', 'ú', 'ñ'], ['_', 'a', 'e', 'i', 'o', 'u', 'n'], $nombre_limpio);
            $nombre_limpio = preg_replace('/[^a-z0-9_]/', '', $nombre_limpio);
            $email = $nombre_limpio . '.' . $matricula . '@alumnos.edu.mx';
            
            // Insertar alumno con matrícula y email generados
            $query = "INSERT INTO alumno (nombre, matricula, email, programa_id, cuatrimestre) 
                      VALUES (:nombre, :matricula, :email, :programa_id, :cuatrimestre)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nombre', $nombre);
            $stmt->bindParam(':matricula', $matricula);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':programa_id', $programa_id);
            $stmt->bindParam(':cuatrimestre', $cuatrimestre);
            
            if ($stmt->execute()) {
                $alumno_id = $db->lastInsertId();
                
                // INSCRIPCIÓN AUTOMÁTICA A GRUPOS
                // Obtener todos los grupos (asignaturas) del programa y cuatrimestre del alumno
                $query_grupos = "SELECT g.id 
                                FROM grupos g
                                INNER JOIN asignaturas a ON a.id = g.asignatura_id
                                WHERE a.programa_id = :programa_id 
                                AND a.cuatrimestre = :cuatrimestre";
                $stmt_grupos = $db->prepare($query_grupos);
                $stmt_grupos->bindParam(':programa_id', $programa_id);
                $stmt_grupos->bindParam(':cuatrimestre', $cuatrimestre);
                $stmt_grupos->execute();
                $grupos = $stmt_grupos->fetchAll(PDO::FETCH_ASSOC);
                
                $grupos_inscritos = 0;
                // Inscribir al alumno en cada grupo automáticamente
                foreach ($grupos as $grupo) {
                    try {
                        $query_inscripcion = "INSERT INTO grupo_alumnos (grupo_id, alumno_id) 
                                            VALUES (:grupo_id, :alumno_id)";
                        $stmt_inscripcion = $db->prepare($query_inscripcion);
                        $stmt_inscripcion->bindParam(':grupo_id', $grupo['id']);
                        $stmt_inscripcion->bindParam(':alumno_id', $alumno_id);
                        $stmt_inscripcion->execute();
                        $grupos_inscritos++;
                    } catch (Exception $e) {
                        // Ignorar duplicados o errores individuales
                        continue;
                    }
                }
                
                $mensaje = "✅ Alumno '$nombre' creado exitosamente<br>
                            <strong>Matrícula:</strong> $matricula<br>
                            <strong>Email:</strong> $email<br>
                            <strong>Grupos inscritos:</strong> $grupos_inscritos";
                $tipo_mensaje = 'success';
            } else {
                $mensaje = "❌ Error al crear el alumno";
                $tipo_mensaje = 'danger';
            }
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                $mensaje = "❌ Error: Datos duplicados. Intente nuevamente.";
            } else {
                $mensaje = "❌ Error: " . $e->getMessage();
            }
            $tipo_mensaje = 'danger';
        }
    } else {
        $mensaje = "❌ Todos los campos son obligatorios";
        $tipo_mensaje = 'warning';
    }
}

// Obtener alumnos
$query = "SELECT a.*, p.nombre as programa_nombre 
          FROM alumno a
          LEFT JOIN programa_estudio p ON p.id = a.programa_id
          ORDER BY a.id DESC LIMIT 100";
$stmt = $db->prepare($query);
$stmt->execute();
$alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alta de Alumnos - Gestión Académica</title>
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
        .info-badge {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .info-badge i {
            color: #2196F3;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="container mt-5 mb-5">
        <div class="container-custom">
            <div class="header-custom">
                <h1><i class="fas fa-user-graduate"></i> Gestión de Alumnos</h1>
                <p class="mb-0">Registro con generación automática de matrícula y email</p>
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

                <div class="info-badge">
                    <i class="fas fa-info-circle"></i>
                    <strong>Inscripción Automática:</strong> Al registrar un alumno, se inscribirá automáticamente 
                    a todos los grupos/asignaturas de su programa y cuatrimestre.
                </div>

                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Registrar Nuevo Alumno</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-12">
                                <label for="nombre" class="form-label">Nombre Completo *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       placeholder="Ej: Juan Pérez García" required>
                                <small class="text-muted">
                                    <i class="fas fa-lightbulb"></i> El email se generará automáticamente desde este nombre
                                </small>
                            </div>
                            <div class="col-md-6">
                                <label for="programa_id" class="form-label">Programa de Estudio *</label>
                                <select class="form-select" id="programa_id" name="programa_id" required>
                                    <option value="">Seleccione un programa...</option>
                                    <?php foreach ($programas as $prog): ?>
                                        <option value="<?= $prog['id'] ?>"><?= htmlspecialchars($prog['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">
                                    <i class="fas fa-lightbulb"></i> La matrícula se generará desde el programa
                                </small>
                            </div>
                            <div class="col-md-6">
                                <label for="cuatrimestre" class="form-label">Cuatrimestre Actual *</label>
                                <select class="form-select" id="cuatrimestre" name="cuatrimestre" required>
                                    <option value="">Seleccione programa primero...</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-custom btn-lg">
                                    <i class="fas fa-magic"></i> Registrar Alumno (Generación Automática)
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-list"></i> Últimos Alumnos Registrados</h5>
                    </div>
                    <div class="card-body">
                        <div style="overflow-x: auto;">
                            <table class="table table-striped table-hover table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Matrícula</th>
                                        <th>Email</th>
                                        <th>Programa</th>
                                        <th>Cuatrimestre</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($alumnos)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                No hay alumnos registrados todavía
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($alumnos as $alum): ?>
                                            <tr>
                                                <td><?= $alum['id'] ?></td>
                                                <td><?= htmlspecialchars($alum['nombre']) ?></td>
                                                <td><code><?= $alum['matricula'] ?></code></td>
                                                <td><small><?= htmlspecialchars($alum['email']) ?></small></td>
                                                <td><?= htmlspecialchars($alum['programa_nombre'] ?? 'N/A') ?></td>
                                                <td><span class="badge bg-primary"><?= $alum['cuatrimestre'] ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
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
                if (!programa_id) {
                    $('#cuatrimestre').html('<option value="">Seleccione programa primero...</option>');
                    return;
                }
                
                $.ajax({
                    url: '../api/get_cuatrimestres.php',
                    type: 'POST',
                    data: { programa_id: programa_id },
                    dataType: 'json',
                    success: function(data) {
                        if (data.success) {
                            let options = '<option value="">Seleccione...</option>';
                            for (let i = 1; i <= data.cuatrimestres; i++) {
                                options += `<option value="${i}">Cuatrimestre ${i}</option>`;
                            }
                            $('#cuatrimestre').html(options);
                        } else {
                            $('#cuatrimestre').html('<option value="">Error al cargar</option>');
                        }
                    },
                    error: function() {
                        $('#cuatrimestre').html('<option value="">Error de conexión</option>');
                    }
                });
            });
        });
    </script>
</body>
</html>