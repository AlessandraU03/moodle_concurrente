<?php
/**
 * Funciones Helper para generar códigos y emails dinámicamente
 * basados en el nombre del programa de estudio
 */

class ProgramaHelper {
    
    /**
     * Obtener prefijo del programa (primera letra de cada palabra)
     * Ejemplo: "Ingeniería en Software" → "IES"
     * Ejemplo: "Ingeniería Mecatrónica" → "IM"
     */
    public static function getPrefijoDesdeProgramaNombre($nombre_programa) {
        // Dividir el nombre en palabras
        $palabras = explode(' ', trim($nombre_programa));
        // Tomar primera letra de cada palabra y convertir a mayúscula
        $prefijo = '';
        foreach ($palabras as $palabra) {
            if (!empty($palabra)) {
                $prefijo .= strtoupper(substr($palabra, 0, 1));
            }
        }
        // Si el prefijo está vacío, usar las primeras 3 letras como fallback
        if (empty($prefijo)) {
            $prefijo = strtoupper(substr($nombre_programa, 0, 3));
        }
        return $prefijo;
    }
    
    /**
     * Generar username para Moodle
     * Formato: {nombre}.{apellido}
     * Ejemplo: "Patricia Jiménez Ortiz" → "patricia.jimenez"
     */
    public static function generarUsernameMoodle($nombre_completo) {
        $partes = explode(' ', trim($nombre_completo));
        
        if (count($partes) >= 2) {
            // Usar primer nombre y primer apellido
            $nombre = strtolower($partes[0]);
            $apellido = strtolower($partes[1]);
        } else {
            // Si solo hay una palabra, usarla completa
            $nombre = strtolower($partes[0]);
            $apellido = '';
        }
        
        // Remover acentos
        $nombre = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $nombre);
        $apellido = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $apellido);
        
        // Remover caracteres especiales
        $nombre = preg_replace('/[^a-z0-9]/', '', $nombre);
        $apellido = preg_replace('/[^a-z0-9]/', '', $apellido);
        
        // Construir username
        if (!empty($apellido)) {
            $username = $nombre . '.' . $apellido;
        } else {
            $username = $nombre;
        }
        
        // Limitar a 30 caracteres
        return substr($username, 0, 30);
    }
    
    /**
     * Generar código de asignatura dinámicamente
     * Formato: {PREFIJO}-{CUATRIMESTRE}-{NÚMERO_ALEATORIO}
     * Ejemplo: "ING-01-234"
     */
    public static function generarCodigoAsignatura($nombre_programa, $cuatrimestre) {
        $prefijo = self::getPrefijoDesdeProgramaNombre($nombre_programa);
        $numero_random = str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
        $cuatrimestre_padded = str_pad($cuatrimestre, 2, '0', STR_PAD_LEFT);
        return $prefijo . '-' . $cuatrimestre_padded . '-' . $numero_random;
    }
    
    /**
     * Generar email de docente
     * Formato: {nombre}@docente.edu.mx
     */
    public static function generarEmailDocente($nombre_docente, $nombre_programa) {
        $nombre_limpio = strtolower(trim($nombre_docente));
        $nombre_limpio = str_replace([' ', 'á', 'é', 'í', 'ó', 'ú', 'ñ'], ['_', 'a', 'e', 'i', 'o', 'u', 'n'], $nombre_limpio);
        $nombre_limpio = preg_replace('/[^a-z0-9_]/', '', $nombre_limpio);
        return $nombre_limpio . '@docente.edu.mx';
    }
    
    /**
     * Generar email de alumno
     * Formato: {nombre}.{matricula}@alumno.edu.mx
     */
    public static function generarEmailAlumno($nombre_alumno, $matricula, $nombre_programa) {
        $nombre_limpio = strtolower(trim($nombre_alumno));
        $nombre_limpio = str_replace([' ', 'á', 'é', 'í', 'ó', 'ú', 'ñ'], ['_', 'a', 'e', 'i', 'o', 'u', 'n'], $nombre_limpio);
        $nombre_limpio = preg_replace('/[^a-z0-9_]/', '', $nombre_limpio);
        $matricula_limpia = strtolower(trim($matricula));
        return $nombre_limpio . '.' . $matricula_limpia . '@alumno.edu.mx';
    }
}
?>
