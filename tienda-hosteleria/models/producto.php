<?php
class Producto {
    private $conn;
    private $table_name = "db_tienda.productos"; // Base de datos y tabla especificadas

    // Propiedades del objeto
    public $id;
    public $nombre;
    public $descripcion;
    public $precio;
    public $imagen;

    // Constructor: recibe la conexión PDO
    public function __construct($db) {
        $this->conn = $db;
    }

    // ==========================================
    // CRUD: READ (Leer todos los productos)
    // ==========================================
    public function leerTodos() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
    // ==========================================
    // READ (Leer un solo producto por su ID)
    // ==========================================

    public function leerUno() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->nombre = $row['nombre'];
            $this->precio = $row['precio'];
            $this->imagen = $row['imagen'];
            $this->descripcion = $row['descripcion'];
            return true;
        }
        return false;
    }


    // ==========================================
    // CRUD: CREATE (Crear un nuevo producto)
    // ==========================================
    public function crear() {
        $query = "INSERT INTO " . $this->table_name . " 
                  (nombre, descripcion, precio, imagen) 
                  VALUES 
                  (:nombre, :descripcion, :precio, :imagen)";
        
        $stmt = $this->conn->prepare($query);

        // Limpiar datos (Seguridad)
        $this->nombre = htmlspecialchars(strip_tags($this->nombre));
        $this->descripcion = htmlspecialchars(strip_tags($this->descripcion));
        $this->precio = htmlspecialchars(strip_tags($this->precio));
        $this->imagen = htmlspecialchars(strip_tags($this->imagen));

        // Bind (Vincular parámetros)
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":descripcion", $this->descripcion);
        $stmt->bindParam(":precio", $this->precio);
        $stmt->bindParam(":imagen", $this->imagen);

        // Ejecutar
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // ==========================================
    // CRUD: UPDATE (Actualizar un producto)
    // ==========================================
    public function actualizar() {
        $query = "UPDATE " . $this->table_name . " 
                  SET 
                    nombre = :nombre, 
                    descripcion = :descripcion, 
                    precio = :precio, 
                    imagen = :imagen 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);

        // Limpiar datos
        $this->nombre = htmlspecialchars(strip_tags($this->nombre));
        $this->descripcion = htmlspecialchars(strip_tags($this->descripcion));
        $this->precio = htmlspecialchars(strip_tags($this->precio));
        $this->imagen = htmlspecialchars(strip_tags($this->imagen));
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Bind
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":descripcion", $this->descripcion);
        $stmt->bindParam(":precio", $this->precio);
        $stmt->bindParam(":imagen", $this->imagen);
        $stmt->bindParam(":id", $this->id);

        // Ejecutar
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // ==========================================
    // CRUD: DELETE (Eliminar un producto)
    // ==========================================
    public function eliminar() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);

        // Limpiar dato
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Bind
        $stmt->bindParam(":id", $this->id);

        // Ejecutar
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>