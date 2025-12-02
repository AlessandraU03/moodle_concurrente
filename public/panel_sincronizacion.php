<?php
/**
 * Panel de Control - Herramientas de Sincronización
 * Archivo: public/panel_sincronizacion.php
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Sincronización</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            color: white;
            text-align: center;
            margin-bottom: 40px;
            font-size: 32px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
        }
        .card-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        .card-title {
            font-size: 20px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        .card-description {
            color: #666;
            font-size: 14px;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        .card-link {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: background 0.3s;
        }
        .card-link:hover {
            background: #764ba2;
        }
        .info-box {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .info-box h2 {
            color: #333;
            margin-bottom: 15px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        .info-box ul {
            list-style: none;
            padding-left: 20px;
        }
        .info-box li {
            color: #555;
            margin: 8px 0;
            line-height: 1.6;
        }
        .info-box li:before {
            content: "✓ ";
            color: #28a745;
            font-weight: bold;
            margin-right: 8px;
        }
        .warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .warning strong {
            color: #856404;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>🔄 Panel de Control - Sincronización Moodle</h1>
    
    <div class="warning">
        <strong>⚠️ Nota Importante:</strong> Si algunos docentes o alumnos ya existen en Moodle pero el sistema dice que "No existen", 
        es probable que estén creados con email como username. Las herramientas abajo te ayudarán a detectar y sincronizar estos casos.
    </div>
    
    <div class="grid">
        <!-- Herramienta 1: Diagnóstico -->
        <div class="card">
            <div class="card-icon">🔍</div>
            <div class="card-title">Diagnóstico Completo</div>
            <div class="card-description">
                Ver el estado exacto de cada docente y alumno. Muestra qué está sincronizado y qué no.
            </div>
            <a href="diagnostico_sincronizacion.php" class="card-link">Abrir Diagnóstico</a>
        </div>
        
        <!-- Herramienta 2: Sincronización de Existentes -->
        <div class="card">
            <div class="card-icon">🔗</div>
            <div class="card-title">Sincronizar Existentes</div>
            <div class="card-description">
                Detecta usuarios que ya existen en Moodle pero no están vinculados localmente.
            </div>
            <a href="sincronizar_usuarios_existentes.php" class="card-link">Sincronizar Ahora</a>
        </div>
        
        <!-- Herramienta 3: Crear Docentes -->
        <div class="card">
            <div class="card-icon">👨‍🏫</div>
            <div class="card-title">Crear Docentes</div>
            <div class="card-description">
                Crea los docentes en Moodle que aún no existen. Vincula automáticamente los encontrados.
            </div>
            <a href="crear_docentes_moodle.php" class="card-link">Crear Docentes</a>
        </div>
        
        <!-- Herramienta 4: Gestión Principal -->
        <div class="card">
            <div class="card-icon">📋</div>
            <div class="card-title">Gestión Moodle</div>
            <div class="card-description">
                Volver a la página principal de gestión de cursos y sincronización.
            </div>
            <a href="index.php" class="card-link">Ir a Gestión</a>
        </div>
    </div>
    
    <div class="info-box">
        <h2>🎯 Pasos Recomendados</h2>
        <ul>
            <li><strong>Paso 1:</strong> Ejecuta el Diagnóstico para ver el estado actual</li>
            <li><strong>Paso 2:</strong> Si hay usuarios en Moodle sin vincular, usa "Sincronizar Existentes"</li>
            <li><strong>Paso 3:</strong> Crea los docentes nuevos con "Crear Docentes"</li>
            <li><strong>Paso 4:</strong> Desde Gestión Moodle, verifica cursos y matricula alumnos</li>
            <li><strong>Paso 5:</strong> Ejecuta Diagnóstico nuevamente para confirmar que todo está sincronizado</li>
        </ul>
    </div>
    
    <div class="info-box">
        <h2>💡 Qué Hace Cada Herramienta</h2>
        <ul>
            <li><strong>Diagnóstico Completo:</strong> Escanea todos los docentes y alumnos, verifica si existen en Moodle, muestra cómo fueron encontrados (por username o email)</li>
            <li><strong>Sincronizar Existentes:</strong> Busca usuarios que ya existen en Moodle pero NO están vinculados en la BD local. Ofrece un botón para vincularlos</li>
            <li><strong>Crear Docentes:</strong> Crea docentes nuevos en Moodle. Si ya existe, automáticamente vincula el registro</li>
            <li><strong>Gestión Moodle:</strong> La interfaz principal para crear cursos, verificar sincronización, matricular alumnos</li>
        </ul>
    </div>
    
    <div class="info-box">
        <h2>🔧 Mejoras Realizadas</h2>
        <ul>
            <li>El sistema ahora busca usuarios por múltiples métodos: username exacto, email real, y dominios posibles</li>
            <li>Cuando pasas email real, el sistema lo usa para encontrar usuarios que fueron creados con email como username</li>
            <li>Los errores "Bad Request" al matricular alumnos se resuelven correctamente</li>
            <li>Los docentes con email como username ahora se encuentran correctamente</li>
            <li>Herramientas de diagnóstico para ver exactamente qué está sincronizado</li>
        </ul>
    </div>

</div>

</body>
</html>
