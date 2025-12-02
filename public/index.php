<?php
/**
 * Página Principal - Sistema de Gestión Académica
 * Archivo: public/index.php
 */
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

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
    <title>Sistema de Gestión Académica - Moodle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/index.css">
</head>
<body>
    <div class="container">
        <div class="main-card">
            <div class="card-header-custom">
                <h1><i class="fas fa-graduation-cap"></i> Sistema de Gestión Académica</h1>
                <p class="mb-0">Integración con Plataforma Moodle - Programación Concurrente</p>
            </div>
            
            <div class="card-body">
                <!-- Pestañas de navegación -->
                <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="gestion-tab" data-bs-toggle="tab" data-bs-target="#gestion" type="button">
                            <i class="fas fa-sync"></i> Gestión Moodle
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="alta-tab" data-bs-toggle="tab" data-bs-target="#alta" type="button">
                            <i class="fas fa-plus-circle"></i> Módulo de Alta
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="myTabContent">
                    <!-- TAB 1: GESTIÓN MOODLE -->
                    <div class="tab-pane fade show active" id="gestion" role="tabpanel">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label"><i class="fas fa-book"></i> Programa de Estudio:</label>
                                <select id="programa" class="form-select">
                                    <option value="">Seleccione un programa...</option>
                                    <?php foreach($programas as $programa): ?>
                                        <option value="<?= $programa['id'] ?>">
                                            <?= htmlspecialchars($programa['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><i class="fas fa-calendar"></i> Cuatrimestre:</label>
                                <select id="cuatrimestre" class="form-select" disabled>
                                    <option value="">Seleccione programa primero...</option>
                                </select>
                            </div>
                        </div>

                        <div id="loading" class="loading">
                            <div class="spinner-border" role="status">
                                <span class="visually-hidden">Cargando...</span>
                            </div>
                            <p class="mt-2">Cargando materias...</p>
                        </div>

                        <div id="materias-container" style="display:none;">
                            <div class="alert alert-info alert-custom">
                                <i class="fas fa-info-circle"></i> 
                                <strong>Materias del Cuatrimestre:</strong> 
                                <span id="info-cuatrimestre"></span>
                            </div>
                            <div id="materias-list"></div>
                        </div>
                    </div>

                    <!-- TAB 2: MÓDULO DE ALTA -->
                    <div class="tab-pane fade" id="alta" role="tabpanel">
                        <div class="row">
                            <div class="col-md-12">
                                <h4><i class="fas fa-database"></i> Módulo de Alta de Datos</h4>
                                <p class="text-muted">Gestiona programas, materias, docentes, grupos y alumnos</p>
                                <hr>
                                
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <div class="card h-100">
                                            <div class="card-body text-center">
                                                <i class="fas fa-book fa-3x text-primary mb-3"></i>
                                                <h5>Programas</h5>
                                                <a href="alta_programa.php" class="btn btn-custom btn-sm">Gestionar</a>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card h-100">
                                            <div class="card-body text-center">
                                                <i class="fas fa-clipboard-list fa-3x text-success mb-3"></i>
                                                <h5>Asignaturas</h5>
                                                <a href="alta_asignaturas.php" class="btn btn-custom btn-sm">Gestionar</a>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card h-100">
                                            <div class="card-body text-center">
                                                <i class="fas fa-chalkboard-teacher fa-3x text-warning mb-3"></i>
                                                <h5>Docentes</h5>
                                                <a href="alta_docentes.php" class="btn btn-custom btn-sm">Gestionar</a>
                                                <hr class="my-2">
                                                <small>
                                                    <a href="docentes_moodle.php" class="text-decoration-none">
                                                        <i class="fas fa-check"></i> Ver en Moodle
                                                    </a>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card h-100">
                                            <div class="card-body text-center">
                                                <i class="fas fa-users fa-3x text-info mb-3"></i>
                                                <h5>Grupos</h5>
                                                <a href="alta_grupos.php" class="btn btn-custom btn-sm">Gestionar</a>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card h-100">
                                            <div class="card-body text-center">
                                                <i class="fas fa-user-graduate fa-3x text-danger mb-3"></i>
                                                <h5>Alumnos</h5>
                                                <a href="alta_alumnos.php" class="btn btn-custom btn-sm">Gestionar</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4">

                                <h5 class="mt-4"><i class="fas fa-lock"></i> Herramientas de Login Moodle</h5>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="card border-success">
                                            <div class="card-body">
                                                <h6 class="card-title"><i class="fas fa-key"></i> Credenciales de Docentes</h6>
                                                <p class="card-text small">Ver los usernames correctos para que los docentes inicien sesión en Moodle.</p>
                                                <a href="ver_credenciales_docentes.php" class="btn btn-success btn-sm">
                                                    <i class="fas fa-arrow-right"></i> Ver Credenciales
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card border-info">
                                            <div class="card-body">
                                                <h6 class="card-title"><i class="fas fa-flask"></i> Probar Login</h6>
                                                <p class="card-text small">Verifica que las credenciales funcionen correctamente en Moodle.</p>
                                                <a href="test_login_moodle.php" class="btn btn-info btn-sm">
                                                    <i class="fas fa-arrow-right"></i> Probar Login
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="text-center mt-4 text-white">
            <p>Sistema de Gestión Académica - Programación Concurrente 2024</p>
            <a href="test_connection.php" class="text-white"><i class="fas fa-plug"></i> Probar Conexión</a>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/gestion.js?v=<?php echo time(); ?>"></script>
</body>
</html>