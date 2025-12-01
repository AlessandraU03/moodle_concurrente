<?php
// Script de diagnóstico para verificar la población de datos
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Intentar con mysqli en lugar de PDO
$mysqli = new mysqli("localhost", "root", "lagartija", "gestion_academica");

if ($mysqli->connect_error) {
    die("Error de conexión: " . $mysqli->connect_error);
}

// Establecer charset
$mysqli->set_charset("utf8mb4");

echo "=== DIAGNÓSTICO DE DATOS ===\n\n";

// 1. Verificar tabla programa_estudio
$result = $mysqli->query("SELECT COUNT(*) as total FROM programa_estudio");
$row = $result->fetch_assoc();
echo "📚 Programas de estudio: " . $row['total'] . "\n";

// 2. Verificar tabla asignaturas
$result = $mysqli->query("SELECT COUNT(*) as total FROM asignaturas");
$row = $result->fetch_assoc();
echo "📖 Asignaturas: " . $row['total'] . "\n";

// 3. Verificar tabla docente
$result = $mysqli->query("SELECT COUNT(*) as total FROM docente");
$row = $result->fetch_assoc();
echo "👨‍🏫 Docentes: " . $row['total'] . "\n";

// 4. Verificar tabla grupos
$result = $mysqli->query("SELECT COUNT(*) as total FROM grupos");
$row = $result->fetch_assoc();
echo "👥 Grupos: " . $row['total'] . "\n";

// 5. Verificar tabla alumno
$result = $mysqli->query("SELECT COUNT(*) as total FROM alumno");
$row = $result->fetch_assoc();
echo "🎓 Alumnos: " . $row['total'] . "\n";

// 6. Verificar tabla grupo_alumnos
$result = $mysqli->query("SELECT COUNT(*) as total FROM grupo_alumnos");
$row = $result->fetch_assoc();
echo "📝 Matriculaciones (grupo_alumnos): " . $row['total'] . "\n\n";

// 7. Detalles del grupo 100
echo "=== GRUPO 100 ===\n";
$result = $mysqli->query("SELECT * FROM grupos WHERE id = 100");
if ($row = $result->fetch_assoc()) {
    echo "ID: " . $row['id'] . "\n";
    echo "Nombre: " . $row['nombre'] . "\n";
    echo "Asignatura ID: " . $row['asignatura_id'] . "\n";
    echo "Docente ID: " . $row['docente_id'] . "\n";
    echo "Cuatrimestre: " . $row['cuatrimestre'] . "\n";
    
    // Verificar alumnos de este grupo
    $result2 = $mysqli->query("SELECT COUNT(*) as total FROM grupo_alumnos WHERE grupo_id = 100");
    $row2 = $result2->fetch_assoc();
    echo "\nAlumnos en grupo 100: " . $row2['total'] . "\n";
    
    // Mostrar primeros 5 alumnos
    $result3 = $mysqli->query("
        SELECT a.id, a.nombre, a.matricula 
        FROM alumno a
        INNER JOIN grupo_alumnos ga ON ga.alumno_id = a.id
        WHERE ga.grupo_id = 100
        LIMIT 5
    ");
    
    echo "\nPrimeros 5 alumnos del grupo 100:\n";
    while ($row3 = $result3->fetch_assoc()) {
        echo "  - " . $row3['nombre'] . " (" . $row3['matricula'] . ")\n";
    }
} else {
    echo "⚠️ Grupo 100 no encontrado\n";
}

echo "\n=== VERIFICACIÓN DE CONSISTENCIA ===\n";

// Verificar grupos sin alumnos
$result = $mysqli->query("
    SELECT g.id, g.nombre, COUNT(ga.alumno_id) as total_alumnos
    FROM grupos g
    LEFT JOIN grupo_alumnos ga ON ga.grupo_id = g.id
    GROUP BY g.id
    HAVING total_alumnos = 0
    LIMIT 10
");

echo "\nGrupos SIN alumnos: " . $result->num_rows . "\n";

// Grupos con alumnos
$result = $mysqli->query("
    SELECT COUNT(DISTINCT grupo_id) as grupos_con_alumnos
    FROM grupo_alumnos
");
$row = $result->fetch_assoc();
echo "Grupos CON alumnos: " . $row['grupos_con_alumnos'] . "\n";

$mysqli->close();
?>
