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
    <style>
        * {
            scroll-behavior: smooth;
        }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .main-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            animation: slideIn 0.5s ease-out;
        }
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .card-header-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .card-header-custom h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .nav-tabs {
            border-bottom: 2px solid #e9ecef;
            padding: 0 30px;
        }
        .nav-tabs .nav-link {
            color: #667eea;
            font-weight: 600;
            border: none;
            padding: 15px 30px;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }
        .nav-tabs .nav-link:hover {
            border-bottom-color: #667eea;
            color: #667eea;
        }
        .nav-tabs .nav-link.active {
            background: transparent;
            color: white;
            border-bottom: 3px solid #667eea;
            box-shadow: inset 0 -2px 0 #667eea;
            background: linear-gradient(to bottom, rgba(102,126,234,0.1), transparent);
        }
        .btn-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        .btn-custom:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
            color: white;
        }
        .btn-custom:active {
            transform: translateY(-1px);
        }
        .materia-card {
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 25px;
            margin: 15px 0;
            transition: all 0.3s ease;
            background: #f8f9ff;
        }
        .materia-card:hover {
            border-color: #667eea;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
            transform: translateY(-2px);
        }
        .materia-card h5 {
            color: #333;
            font-weight: 700;
            margin-bottom: 15px;
        }
        .loading {
            display: none;
            text-align: center;
            padding: 60px 20px;
        }
        .loading .spinner-border {
            width: 3rem;
            height: 3rem;
            color: #667eea;
        }
        .badge-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            margin-right: 8px;
            margin-bottom: 8px;
            display: inline-block;
        }
        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }
        .btn-action {
            font-size: 0.85em;
            padding: 10px 16px;
            border-radius: 8px;
            transition: all 0.2s ease;
            font-weight: 500;
        }
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .alert-custom {
            border-radius: 15px;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        .card-body {
            padding: 30px;
        }
        .info-badge {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            margin-left: 10px;
        }
        .select-group {
            margin-bottom: 25px;
        }
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
            font-size: 1.05em;
        }
        .form-select, .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 16px;
            font-size: 1em;
            transition: all 0.3s ease;
        }
        .form-select:focus, .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .materias-section {
            animation: fadeIn 0.4s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .footer-custom {
            text-align: center;
            color: white;
            margin-top: 30px;
            font-size: 0.95em;
        }
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-block;
            margin-top: 10px;
        }
        .status-badge.success {
            background: #d4edda;
            color: #155724;
        }
        .status-badge.error {
            background: #f8d7da;
            color: #721c24;
        }
        .status-badge.warning {
            background: #fff3cd;
            color: #856404;
        }
        .stat-box {
            background: linear-gradient(135deg, rgba(102,126,234,0.1), rgba(118,75,162,0.1));
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
            margin: 15px 0;
        }
        .stat-box strong {
            color: #667eea;
            font-size: 1.3em;
        }
    </style>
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
    <script src="js/gestion.js"></script>
</body>
</html>