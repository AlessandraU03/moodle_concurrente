<?php
/**
 * Modelo: Programa de Estudio
 * models/Programa.php
 */

class Programa {
    private $conn;
    private $table = 'programa_estudio';

    public $id;
    public $nombre;
    public $cuatrimestres;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Obtener todos los programas
    public function getAll() {
        $query = "SELECT * FROM " . $this->table . " ORDER BY nombre";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Obtener un programa por ID
    public function getById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Crear un programa
    public function create() {
        $query = "INSERT INTO " . $this->table . " (nombre, cuatrimestres) VALUES (:nombre, :cuatrimestres)";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':nombre', $this->nombre);
        $stmt->bindParam(':cuatrimestres', $this->cuatrimestres);
        
        if($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }
}
?>