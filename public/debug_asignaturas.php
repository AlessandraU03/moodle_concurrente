<?php
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<style>
body { font-family: Arial; margin: 20px; background: #f5f5f5; }
.container { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
h2 { color: #333; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
.success { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin: 10px 0; }
.error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin: 10px 0; }
.warning { background: #fff3cd; color: #856404; padding: 10px; border-radius: 5px; margin: 10px 0; }
table { border-collapse: collapse; width: 100%; margin: 10px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background: #667eea; color: white; }
pre { background: #f5f5f5; padding: 10px; overflow: auto; border-radius: 5px; }
</style>";

echo "<div class='container'>";
echo "<h2>🔍 DIAGNÓSTICO: Tabla ASIGNATURAS</h2>";

// Ver estructura de tabla asignaturas
$query = "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY, COLUMN_DEFAULT 
          FROM INFORMATION_SCHEMA.COLUMNS 
          WHERE TABLE_NAME = 'asignaturas' AND TABLE_SCHEMA = 'gestion_academica'
          ORDER BY ORDINAL_POSITION";
$stmt = $db->prepare($query);
$stmt->execute();
$columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Estructura de Tabla</h3>";
echo "<table>";
echo "<tr><th>Columna</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Default</th></tr>";
foreach ($columnas as $col) {
    echo "<tr>";
    echo "<td>" . $col['COLUMN_NAME'] . "</td>";
    echo "<td>" . $col['COLUMN_TYPE'] . "</td>";
    echo "<td>" . ($col['IS_NULLABLE'] == 'YES' ? '✅ SÍ' : '❌ NO') . "</td>";
    echo "<td>" . ($col['COLUMN_KEY'] ? '⭐ ' . $col['COLUMN_KEY'] : '-') . "</td>";
    echo "<td>" . ($col['COLUMN_DEFAULT'] ?? '-') . "</td>";
    echo "</tr>";
}
echo "</table>";

// Verificar si existe columna subfijo
$tiene_subfijo = in_array('subfijo', array_column($columnas, 'COLUMN_NAME'));
echo $tiene_subfijo ? 
    "<div class='success'>✅ Tabla tiene columna SUBFIJO</div>" :
    "<div class='error'>❌ Tabla NO tiene columna SUBFIJO - ESTE ES EL PROBLEMA</div>";

echo "</div>";

// Estadísticas de asignaturas
echo "<div class='container'>";
echo "<h2>📊 Estadísticas de ASIGNATURAS</h2>";

$query2 = "SELECT COUNT(*) as total FROM asignaturas";
$stmt2 = $db->prepare($query2);
$stmt2->execute();
$resultado = $stmt2->fetch(PDO::FETCH_ASSOC);

echo "<p><strong>Total de asignaturas en BD:</strong> " . $resultado['total'] . "</p>";

// Agrupar por programa
$query_por_prog = "SELECT p.nombre, COUNT(a.id) as total 
                   FROM asignaturas a 
                   JOIN programa_estudio p ON a.programa_id = p.id 
                   GROUP BY p.id";
$stmt_prog = $db->prepare($query_por_prog);
$stmt_prog->execute();
$por_prog = $stmt_prog->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Asignaturas por Programa</h3>";
echo "<table>";
echo "<tr><th>Programa</th><th>Total</th></tr>";
foreach ($por_prog as $p) {
    echo "<tr><td>" . $p['nombre'] . "</td><td>" . $p['total'] . "</td></tr>";
}
echo "</table>";

echo "</div>";

// Últimas asignaturas
echo "<div class='container'>";
echo "<h2>📋 Últimas 5 Asignaturas Creadas</h2>";

$query3 = "SELECT a.id, a.nombre, a.codigo, a.cuatrimestre, p.nombre as programa 
           FROM asignaturas a 
           JOIN programa_estudio p ON a.programa_id = p.id 
           ORDER BY a.id DESC LIMIT 5";
$stmt3 = $db->prepare($query3);
$stmt3->execute();
$asignaturas = $stmt3->fetchAll(PDO::FETCH_ASSOC);

if (count($asignaturas) > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>Nombre</th><th>Código</th><th>Cuatrimestre</th><th>Programa</th></tr>";
    foreach ($asignaturas as $asig) {
        echo "<tr>";
        echo "<td>" . $asig['id'] . "</td>";
        echo "<td>" . $asig['nombre'] . "</td>";
        echo "<td>" . $asig['codigo'] . "</td>";
        echo "<td>" . $asig['cuatrimestre'] . "</td>";
        echo "<td>" . $asig['programa'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<div class='warning'>⚠️ No hay asignaturas en la BD</div>";
}

echo "</div>";

// Test de inserción
echo "<div class='container'>";
echo "<h2>🧪 Test de Inserción</h2>";

try {
    $codigo = 'DIAG-' . date('YmdHis');
    $nombre = 'Asignatura de Diagnóstico';
    $cuatrimestre = 1;
    $programa_id = 1; // Software
    
    // Obtener subfijo
    $q = "SELECT subfijo FROM programa_estudio WHERE id = 1";
    $s = $db->prepare($q);
    $s->execute();
    $prog = $s->fetch(PDO::FETCH_ASSOC);
    $subfijo = $prog ? $prog['subfijo'] : 'software';
    
    echo "<p>Intentando insertar:</p>";
    echo "<ul>";
    echo "<li>Nombre: $nombre</li>";
    echo "<li>Código: $codigo</li>";
    echo "<li>Cuatrimestre: $cuatrimestre</li>";
    echo "<li>Programa ID: $programa_id</li>";
    echo "<li>Subfijo: $subfijo</li>";
    echo "</ul>";
    
    // Intentar con subfijo primero
    if ($tiene_subfijo) {
        $query_insert = "INSERT INTO asignaturas (nombre, cuatrimestre, programa_id, codigo, subfijo) 
                         VALUES (:nombre, :cuatrimestre, :programa_id, :codigo, :subfijo)";
        $stmt_insert = $db->prepare($query_insert);
        $stmt_insert->bindParam(':nombre', $nombre);
        $stmt_insert->bindParam(':cuatrimestre', $cuatrimestre);
        $stmt_insert->bindParam(':programa_id', $programa_id);
        $stmt_insert->bindParam(':codigo', $codigo);
        $stmt_insert->bindParam(':subfijo', $subfijo);
    } else {
        $query_insert = "INSERT INTO asignaturas (nombre, cuatrimestre, programa_id, codigo) 
                         VALUES (:nombre, :cuatrimestre, :programa_id, :codigo)";
        $stmt_insert = $db->prepare($query_insert);
        $stmt_insert->bindParam(':nombre', $nombre);
        $stmt_insert->bindParam(':cuatrimestre', $cuatrimestre);
        $stmt_insert->bindParam(':programa_id', $programa_id);
        $stmt_insert->bindParam(':codigo', $codigo);
    }
    
    if ($stmt_insert->execute()) {
        echo "<div class='success'>✅ INSERT EXITOSO - La BD funciona correctamente</div>";
        $insert_id = $db->lastInsertId();
        echo "<p>ID insertado: <strong>$insert_id</strong></p>";
    } else {
        $error_info = $stmt_insert->errorInfo();
        echo "<div class='error'>❌ INSERT FALLÓ</div>";
        echo "<p><strong>Error SQLState:</strong> " . $error_info[0] . "</p>";
        echo "<p><strong>Error Code:</strong> " . $error_info[1] . "</p>";
        echo "<p><strong>Error Message:</strong> " . $error_info[2] . "</p>";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Error de Excepción: " . $e->getMessage() . "</div>";
}

echo "</div>";

?>
