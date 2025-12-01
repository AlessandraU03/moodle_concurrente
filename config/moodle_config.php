<?php
/**
 * Configuración de Moodle Web Services
 * Archivo: config/moodle_config.php
 */

class MoodleConfig {
    public static $moodle_url;
    public static $token;
    public static $endpoint;
    public  static $format;
    public static $initialized = false;

    /**
     * Inicializar configuración desde .env
     */
    private static function init() {
        if (self::$initialized) {
            return;
        }

        self::loadEnv();
        
        self::$moodle_url = $_ENV['MOODLE_URL'] ?? 'http://localhost/moodle';
        self::$token = $_ENV['MOODLE_TOKEN'] ?? '';
        self::$endpoint = $_ENV['MOODLE_ENDPOINT'] ?? '/webservice/rest/server.php';
        self::$format = $_ENV['MOODLE_FORMAT'] ?? 'json';
        
        self::$initialized = true;

        // Validar que el token exista
        if (empty(self::$token)) {
            error_log("ADVERTENCIA: MOODLE_TOKEN no está configurado en .env");
        }
    }

    /**
     * Cargar variables desde archivo .env
     */
    private static function loadEnv() {
        $envFile = __DIR__ . '/../.env';
        
        if (!file_exists($envFile)) {
            die("Error: Archivo .env no encontrado en la raíz del proyecto");
        }

        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            // Ignorar comentarios
            if (strpos(trim($line), '#') === 0) {
                continue;
            }

            // Parsear línea
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                
                // Remover comillas si existen
                $value = trim($value, '"\'');
                
                // Asignar a $_ENV
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
    }
    
    /**
     * Obtener URL completa de la API
     */
    public static function getApiUrl() {
        self::init();
        return self::$moodle_url . self::$endpoint;
    }
    
    /**
     * Obtener token
     */
    public static function getToken() {
        self::init();
        return self::$token;
    }
    
    /**
     * Llamar a una función de la API de Moodle
     * 
     * @param string $function Nombre de la función de Moodle
     * @param array $params Parámetros de la función
     * @return array Respuesta de Moodle
     */
    public static function callMoodleAPI($function, $params = []) {
        self::init();
        
        $url = self::getApiUrl();
        
        // Parámetros base requeridos
        $params['wstoken'] = self::$token;
        $params['wsfunction'] = $function;
        $params['moodlewsrestformat'] = self::$format;
        
        // Inicializar cURL
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        // Ejecutar petición
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // Manejar errores de cURL
        if ($error) {
            error_log("Error cURL en Moodle API: " . $error);
            return [
                'error' => true,
                'message' => 'Error de conexión: ' . $error
            ];
        }
        
        // Decodificar respuesta
        $result = json_decode($response, true);
        
        // Verificar si hubo error en Moodle
        if (isset($result['exception'])) {
            error_log("Error Moodle API: " . ($result['message'] ?? 'Desconocido'));
            return [
                'error' => true,
                'message' => $result['message'] ?? 'Error desconocido en Moodle',
                'details' => $result
            ];
        }
        
        return $result;
    }
    
    /**
     * Probar conexión con Moodle
     */
    public static function testConnection() {
        $result = self::callMoodleAPI('core_webservice_get_site_info');
        
        if (isset($result['error'])) {
            return [
                'success' => false,
                'message' => $result['message']
            ];
        }
        
        return [
            'success' => true,
            'sitename' => $result['sitename'] ?? 'Desconocido',
            'version' => $result['version'] ?? 'Desconocido',
            'username' => $result['username'] ?? 'Desconocido'
        ];
    }
}
?>