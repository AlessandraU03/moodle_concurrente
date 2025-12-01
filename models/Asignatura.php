<?php
/**
 * Modelo: Asignatura
 * models/Asignatura.php
 */

class Asignatura {
    private $conn;
    private $table = 'asignaturas';

    public $id;
    public $nombre;
    public $cuatrimestre;
    public $programa_id;
    public $codigo;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Obtener asignaturas por programa y cuatrimestre
    public function getByProgramaCuatrimestre($programa_id, $cuatrimestre) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE programa_id = :programa_id AND cuatrimestre = :cuatrimestre 
                  ORDER BY nombre";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':programa_id', $programa_id);
        $stmt->bindParam(':cuatrimestre', $cuatrimestre);
        $stmt->execute();
        
        return $stmt;
    }

    // Obtener todas las asignaturas de un cuatrimestre con sus grupos
    public function getConGrupos($programa_id, $cuatrimestre) {
        $query = "
            SELECT 
                a.id as asignatura_id,
                a.nombre as asignatura_nombre,
                a.codigo as asignatura_codigo,
                a.cuatrimestre,
                g.id as grupo_id,
                g.nombre as grupo_nombre,
                g.moodle_course_id,
                d.id as docente_id,
                d.nombre as docente_nombre,
                d.email as docente_email,
                d.moodle_user_id as docente_moodle_id,
                COUNT(ga.alumno_id) as total_alumnos
            FROM asignaturas a
            LEFT JOIN grupos g ON g.asignatura_id = a.id
            LEFT JOIN docente d ON d.id = g.docente_id
            LEFT JOIN grupo_alumnos ga ON ga.grupo_id = g.id
            WHERE a.programa_id = :programa_id 
            AND a.cuatrimestre = :cuatrimestre
            GROUP BY a.id, g.id, d.id
            ORDER BY a.nombre, g.nombre
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':programa_id', $programa_id, PDO::PARAM_INT);
        $stmt->bindParam(':cuatrimestre', $cuatrimestre, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt;
    }
}
?>