<?php
/**
 * Controlador de Moodle - CON DEBUG DETALLADO
 * Archivo: controllers/MoodleController.php
 */

require_once __DIR__ . '/../config/moodle_config.php';

class MoodleController {
    
    private $debug_log = [];
    
    public function verificarCursoExiste($shortname) {
        error_log("🔍 VERIFICAR CURSO: Buscando shortname=$shortname");
        
        // Búsqueda 1: Por shortname exacto
        $result = MoodleConfig::callMoodleAPI('core_course_get_courses_by_field', [
            'field' => 'shortname',
            'value' => $shortname
        ]);
        
        error_log("📥 Respuesta API (búsqueda 1): " . json_encode($result));
        
        // Verificar si hay error en la respuesta
        if (isset($result['error']) || isset($result['exception'])) {
            error_log("❌ Error en API: " . ($result['message'] ?? 'Desconocido'));
            return [
                'existe' => false, 
                'error' => $result['message'] ?? 'Error en verificación',
                'success' => false,
                'result' => $result
            ];
        }
        
        // Verificar si hay cursos en la respuesta
        $existe = isset($result['courses']) && is_array($result['courses']) && count($result['courses']) > 0;
        
        if ($existe) {
            $curso = $result['courses'][0];
            error_log("✅ CURSO ENCONTRADO: ID={$curso['id']}, shortname={$curso['shortname']}");
            return [
                'existe' => true,
                'curso' => $curso,
                'course_id' => $curso['id'],
                'success' => true
            ];
        }
        
        // Búsqueda 2: Si no encontró, buscar por fullname
        error_log("🔄 Reintentando búsqueda por nombre: $shortname");
        
        $result2 = MoodleConfig::callMoodleAPI('core_course_get_courses_by_field', [
            'field' => 'fullname',
            'value' => $shortname
        ]);
        
        if (isset($result2['courses']) && is_array($result2['courses']) && count($result2['courses']) > 0) {
            $curso = $result2['courses'][0];
            error_log("✅ CURSO ENCONTRADO POR NOMBRE: ID={$curso['id']}, fullname={$curso['fullname']}");
            return [
                'existe' => true,
                'curso' => $curso,
                'course_id' => $curso['id'],
                'success' => true,
                'metodo' => 'fullname'
            ];
        }
        
        // Si llegó aquí, el curso no existe
        error_log("⚠️ CURSO NO ENCONTRADO: $shortname");
        return [
            'existe' => false,
            'curso' => null,
            'success' => true,
            'result' => $result
        ];
    }
    
    public function crearCurso($datos) {
        error_log("🔨 CREAR CURSO: " . $datos['shortname']);
        
        // VALIDACIÓN CRÍTICA: Verificar PRIMERO si el curso ya existe
        $verificacion = $this->verificarCursoExiste($datos['shortname']);
        
        if ($verificacion['existe']) {
            error_log("⚠️ CURSO YA EXISTE: {$datos['shortname']} (ID: {$verificacion['curso']['id']})");
            return [
                'success' => false,
                'message' => 'El curso ya existe en Moodle (shortname: ' . $datos['shortname'] . ')',
                'course_id' => $verificacion['curso']['id'],
                'curso_ya_existe' => true
            ];
        }
        
        // Solo crear si NO existe
        $params = [
            'courses[0][fullname]' => $datos['fullname'],
            'courses[0][shortname]' => $datos['shortname'],
            'courses[0][categoryid]' => $datos['categoryid'] ?? 1,
            'courses[0][summary]' => $datos['summary'] ?? '',
            'courses[0][format]' => $datos['format'] ?? 'topics'
        ];
        
        error_log("📤 Enviando parámetros: " . json_encode($params));
        
        $result = MoodleConfig::callMoodleAPI('core_course_create_courses', $params);
        
        error_log("📥 Respuesta creación: " . json_encode($result));
        
        // Verificar errores
        if (isset($result['error']) || isset($result['exception'])) {
            $message = $result['message'] ?? ($result['exception'] ?? 'Error desconocido');
            error_log("❌ Error creando curso: $message");
            return [
                'success' => false,
                'message' => 'Error creando curso: ' . $message,
                'details' => $result
            ];
        }
        
        // Verificar si se creó correctamente
        if (empty($result) || !isset($result[0]['id'])) {
            error_log("❌ No se obtuvo ID del curso creado");
            return [
                'success' => false,
                'message' => 'No se obtuvo respuesta válida al crear el curso',
                'result' => $result
            ];
        }
        
        $course_id = $result[0]['id'];
        error_log("✅ CURSO CREADO EXITOSAMENTE: ID=$course_id");
        
        return [
            'success' => true,
            'curso_id' => $course_id,
            'curso' => $result[0] ?? null
        ];
    }
    
    /**
     * Verificar si un usuario existe en Moodle
     * Intenta múltiples estrategias de búsqueda
     */
    public function verificarUsuarioExiste($username, $email_alternativo = null) {
        error_log("🔍 VERIFICAR USUARIO: $username (email_alternativo: $email_alternativo)");
        
        // Búsqueda 1: Por username exacto
        $result = MoodleConfig::callMoodleAPI('core_user_get_users', [
            'criteria[0][key]' => 'username',
            'criteria[0][value]' => $username
        ]);
        
        error_log("📥 Respuesta API (búsqueda 1): " . json_encode($result));
        
        // Verificar si hay error
        if (isset($result['error']) || isset($result['exception'])) {
            error_log("⚠️ Error en API: " . ($result['message'] ?? 'Desconocido'));
            return [
                'existe' => false, 
                'error' => $result['message'] ?? 'Error en verificación',
                'success' => false,
                'result' => $result
            ];
        }
        
        // Verificar si hay usuarios
        $existe = isset($result['users']) && is_array($result['users']) && count($result['users']) > 0;
        
        if ($existe) {
            $usuario = $result['users'][0];
            error_log("✅ USUARIO ENCONTRADO: ID={$usuario['id']}, username={$usuario['username']}");
            return [
                'existe' => true,
                'usuario' => $usuario,
                'user_id' => $usuario['id'],
                'success' => true
            ];
        }
        
        // Búsqueda 2: Si se proporciona email alternativo (email real de la BD), buscar por ese
        if (!empty($email_alternativo)) {
            error_log("🔄 Búsqueda 2: Por email alternativo: $email_alternativo");
            
            $result2 = MoodleConfig::callMoodleAPI('core_user_get_users', [
                'criteria[0][key]' => 'email',
                'criteria[0][value]' => $email_alternativo
            ]);
            
            if (isset($result2['users']) && is_array($result2['users']) && count($result2['users']) > 0) {
                $usuario = $result2['users'][0];
                error_log("✅ USUARIO ENCONTRADO POR EMAIL: ID={$usuario['id']}, email={$usuario['email']}");
                return [
                    'existe' => true,
                    'usuario' => $usuario,
                    'user_id' => $usuario['id'],
                    'success' => true,
                    'metodo' => 'email_alternativo'
                ];
            }
        }
        
        // Búsqueda 3: SIMPLIFICADA - Solo probar con dominio principal
        error_log("🔄 Búsqueda 3: Por email con dominio principal");
        
        $email_principal = strtolower($username) . '@alumnos.edu.mx';
        error_log("   → Intentando email: $email_principal");
        
        $result3 = MoodleConfig::callMoodleAPI('core_user_get_users', [
            'criteria[0][key]' => 'email',
            'criteria[0][value]' => $email_principal
        ]);
        
        if (isset($result3['users']) && is_array($result3['users']) && count($result3['users']) > 0) {
            $usuario = $result3['users'][0];
            error_log("✅ USUARIO ENCONTRADO POR EMAIL: ID={$usuario['id']}, email={$usuario['email']}");
            return [
                'existe' => true,
                'usuario' => $usuario,
                'user_id' => $usuario['id'],
                'success' => true,
                'metodo' => 'email_dominio'
            ];
        }
        
        // Si llegó aquí, el usuario no existe
        error_log("⚠️ USUARIO NO ENCONTRADO: $username");
        return [
            'existe' => false,
            'usuario' => null,
            'user_id' => null,
            'success' => true,
            'result' => $result
        ];
    }
    
    /**
     * 🔥 CREAR USUARIO CON VALIDACIÓN DE EXISTENCIA
     */
    public function crearUsuario($datos) {
        $this->debug_log = [];
        
        // Log inicial
        $this->debug_log[] = "=== INICIO crearUsuario ===";
        $this->debug_log[] = "Datos recibidos: " . json_encode($datos);
        
        // Validación básica
        if (empty($datos['username'])) {
            return [
                'success' => false,
                'message' => 'Username es obligatorio',
                'debug_log' => $this->debug_log
            ];
        }

        if (empty($datos['email'])) {
            return [
                'success' => false,
                'message' => 'Email es obligatorio',
                'debug_log' => $this->debug_log
            ];
        }

        // ⚠️ VALIDACIÓN CRÍTICA: VERIFICAR PRIMERO SI EL USUARIO YA EXISTE
        $username = $datos['username'];
        $this->debug_log[] = "🔍 Verificando si usuario ya existe: $username";
        
        $verificacion = $this->verificarUsuarioExiste($username);
        
        if ($verificacion['existe']) {
            $user_id = $verificacion['usuario']['id'];
            $this->debug_log[] = "⚠️ USUARIO YA EXISTE: $username (ID: $user_id)";
            error_log("⚠️ Usuario ya existe: $username (ID: $user_id)");
            
            return [
                'success' => false,
                'message' => "El usuario '$username' ya existe en Moodle (ID: $user_id)",
                'usuario_ya_existe' => true,
                'usuario_id' => $user_id,
                'usuario' => $verificacion['usuario'],
                'debug_log' => $this->debug_log
            ];
        }

        // Validar firstname
        $firstname = isset($datos['firstname']) ? trim($datos['firstname']) : '';
        if (empty($firstname) || strlen($firstname) < 2) {
            $firstname = 'Estudiante';
        }
        $this->debug_log[] = "Firstname procesado: '$firstname'";

        // Validar lastname
        $lastname = isset($datos['lastname']) ? trim($datos['lastname']) : '';
        if (empty($lastname) || strlen($lastname) < 2) {
            $lastname = $datos['username'];
        }
        $this->debug_log[] = "Lastname procesado: '$lastname'";

        // Validar email
        $email = trim($datos['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = strtolower($datos['username']) . '@ejemplo.edu';
        }
        $this->debug_log[] = "Email procesado: '$email'";

        // Validar password
        $password = isset($datos['password']) ? $datos['password'] : 'Alumno2024!';
        $this->debug_log[] = "Password configurado (longitud: " . strlen($password) . ")";

        // 🔥 CONSTRUIR PARÁMETROS EXACTAMENTE COMO EN EL TEST QUE FUNCIONÓ
        $params = [
            'users[0][username]' => $datos['username'],
            'users[0][password]' => $password,
            'users[0][firstname]' => $firstname,
            'users[0][lastname]' => $lastname,
            'users[0][email]' => $email,
            'users[0][auth]' => 'manual'
        ];
        
        $this->debug_log[] = "Parámetros a enviar: " . json_encode($params);
        error_log("📤 Creando usuario: " . json_encode($params));
        
        // Llamar a la API
        $result = MoodleConfig::callMoodleAPI('core_user_create_users', $params);
        
        $this->debug_log[] = "Respuesta de Moodle: " . json_encode($result);
        error_log("📥 Respuesta creación usuario: " . json_encode($result));
        
        // Analizar respuesta
        if (isset($result['error'])) {
            $this->debug_log[] = "❌ Error detectado: " . $result['message'];
            error_log("❌ Error creando usuario: " . $result['message']);
            return [
                'success' => false,
                'message' => $result['message'] ?? 'Error al crear usuario',
                'details' => $result,
                'debug_log' => $this->debug_log
            ];
        }
        
        if (isset($result['exception']) || isset($result['errorcode'])) {
            $this->debug_log[] = "❌ Excepción detectada: " . ($result['message'] ?? 'desconocida');
            error_log("❌ Excepción creando usuario: " . ($result['message'] ?? 'desconocida'));
            return [
                'success' => false,
                'message' => $result['message'] ?? 'Error de Moodle',
                'details' => $result,
                'debug_log' => $this->debug_log
            ];
        }
        
        if (isset($result[0]['id'])) {
            $this->debug_log[] = "✅ Usuario creado exitosamente con ID: " . $result[0]['id'];
            // 🔥 CAPTURAR EL USERNAME REAL QUE MOODLE DEVUELVE (puede ser diferente al enviado)
            $username_real = $result[0]['username'] ?? $datos['username'];
            $this->debug_log[] = "📝 Username generado por Moodle: $username_real";
            error_log("✅ Usuario creado: " . $result[0]['id'] . " | Username real: $username_real");
            return [
                'success' => true,
                'usuario_id' => $result[0]['id'],
                'username_real' => $username_real,  // ← NUEVO: Username real de Moodle
                'usuario' => $result[0],
                'debug_log' => $this->debug_log
            ];
        }
        
        $this->debug_log[] = "❌ Respuesta inesperada (sin error pero sin ID)";
        return [
            'success' => false,
            'message' => 'Respuesta inesperada de Moodle',
            'details' => $result,
            'debug_log' => $this->debug_log
        ];
    }
    
    public function matricularUsuario($userid, $courseid, $roleid = 5) {
        $params = [
            'enrolments[0][roleid]' => $roleid,
            'enrolments[0][userid]' => $userid,
            'enrolments[0][courseid]' => $courseid
        ];
        
        $result = MoodleConfig::callMoodleAPI('enrol_manual_enrol_users', $params);
        
        // Si el error es solo de mensajería ("Message was not sent"), ignorarlo
        // ya que el usuario sí fue matriculado
        if (isset($result['error']) && strpos($result['error'], 'Message was not sent') !== false) {
            error_log("⚠️ Advertencia de mensajería en Moodle (ignorada): " . $result['error']);
            return ['success' => true];
        }
        
        if (isset($result['error'])) {
            return [
                'success' => false, 
                'message' => $result['message'],
                'details' => $result
            ];
        }
        
        if (isset($result['exception'])) {
            return [
                'success' => false,
                'message' => $result['message'] ?? 'Error al matricular',
                'details' => $result
            ];
        }
        
        return ['success' => true];
    }
    
    public function obtenerCursosUsuario($userid) {
        $result = MoodleConfig::callMoodleAPI('core_enrol_get_users_courses', [
            'userid' => $userid
        ]);
        
        if (isset($result['error'])) {
            return ['success' => false, 'message' => $result['message']];
        }
        
        return [
            'success' => true,
            'cursos' => $result
        ];
    }
    
    public function procesarGrupoCompleto($grupo_id) {
        return ['message' => 'En desarrollo'];
    }
}
?>