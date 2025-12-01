<?php
/**
 * Modelo: Grupo
 * models/Grupo.php
 */

class Grupo {
    private $conn;
    private $table = 'grupos';

    public $id;
    public $nombre;
    public $asignatura_id;
    public $docente_id;
    public $cuatrimestre;
    public $moodle_course_id;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Obtener información completa de un grupo
    public function getById($id) {
        $query = "
            SELECT 
                g.*,
                a.nombre as asignatura_nombre,
                a.codigo as asignatura_codigo,
                d.nombre as docente_nombre,
                d.email as docente_email,
                d.moodle_user_id as docente_moodle_id,
                COUNT(ga.alumno_id) as total_alumnos
            FROM " . $this->table . " g
            INNER JOIN asignaturas a ON a.id = g.asignatura_id
            INNER JOIN docente d ON d.id = g.docente_id
            LEFT JOIN grupo_alumnos ga ON ga.grupo_id = g.id
            WHERE g.id = :id
            GROUP BY g.id
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Obtener alumnos de un grupo
    public function getAlumnos($grupo_id) {
        $query = "
            SELECT a.*
            FROM alumno a
            INNER JOIN grupo_alumnos ga ON ga.alumno_id = a.id
            WHERE ga.grupo_id = :grupo_id
            ORDER BY a.nombre
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':grupo_id', $grupo_id);
        $stmt->execute();

        return $stmt;
    }

    // Actualizar moodle_course_id después de crear curso
    public function updateMoodleCourseId($grupo_id, $course_id) {
        $query = "UPDATE " . $this->table . " SET moodle_course_id = :course_id WHERE id = :grupo_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':course_id', $course_id);
        $stmt->bindParam(':grupo_id', $grupo_id);
        return $stmt->execute();
    }
}
?>