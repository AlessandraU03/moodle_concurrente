<?php
/**
 * Test: Sincronizar un alumno específico
 * Para debugging de "Bad Request" 
 */

require_once '../config/database.php';
require_once '../config/moodle_config.php';
require_once '../controllers/MoodleController.php';
require_once '../helpers/ProgramaHelper.php';

error_log("=== TEST SINCRONIZAR ALUMNO ===");

// Obtener un alumno real de la BD
$database = new Database();
$db = $database->getConnection();

$query = "SELECT id, nombre, apellidos, email FROM alumno LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute();
$alumno = $stmt->fetch(PDO::FETCH_ASSOC);

error_log("Alumno seleccionado: " . json_encode($alumno));

if (!$alumno) {
    echo "❌ No hay alumnos en la base de datos";
    exit;
}

// Intentar sincronizarlo como lo haría matricular_alumno.php
$moodleController = new MoodleController();

// Generar username
$nombre_completo = $alumno['nombre'] . ' ' . $alumno['apellidos'];
$username = ProgramaHelper::generarUsernameMoodle($nombre_completo);

error_log("Username generado: " . $username);

// Verificar si existe
$verificacion = $moodleController->verificarUsuarioExiste($username);

error_log("Verificación: " . json_encode($verificacion));

if (!$verificacion['existe']) {
    // Intentar crear
    $nombres = explode(' ', $alumno['nombre']);
    $apellidos = explode(' ', $alumno['apellidos'] ?? '');
    
    $firstname = $nombres[0] ?? 'Alumno';
    $lastname = (isset($apellidos[0]) && !empty($apellidos[0])) ? $apellidos[0] : $nombres[0];
    $email = $alumno['email'] ?? $username . '@ejemplo.edu';
    
    error_log("Datos para crear:");
    error_log("  firstname: $firstname");
    error_log("  lastname: $lastname");
    error_log("  email: $email");
    
    $crear_resultado = $moodleController->crearUsuario([
        'username' => $username,
        'firstname' => $firstname,
        'lastname' => $lastname,
        'email' => $email,
        'password' => 'Alumno2024!'
    ]);
    
    error_log("Resultado creación: " . json_encode($crear_resultado));
    
    if (!$crear_resultado['success']) {
        echo "❌ Error creando usuario: " . ($crear_resultado['message'] ?? 'Desconocido');
        exit;
    }
    
    $user_id = $crear_resultado['usuario_id'];
    echo "✅ Usuario creado con ID: $user_id";
} else {
    $user_id = $verificacion['usuario']['id'];
    echo "✅ Usuario ya existe con ID: $user_id";
}

// Intentar matricular en curso 41
$matriculacion = $moodleController->matricularUsuario($user_id, 41, 5);
error_log("Matriculación: " . json_encode($matriculacion));

if ($matriculacion['success']) {
    echo "<br>✅ Usuario matriculado en curso 41";
} else {
    echo "<br>❌ Error matriculando: " . $matriculacion['message'];
}
?>
