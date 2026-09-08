<?php
/**
 * ============================================================================
 * PRODUCTO MODEL — acceso CRUD a la tabla `productos`
 * ============================================================================
 * Cada instancia representa un producto del catalogo. Los metodos se apoyan
 * en el PDO recibido por constructor (sentencias preparadas).
 *  - leerTodos() : lista todos los productos (usado por carta y modo caja).
 *  - leerUno()   : carga en la instancia los datos de un id.
 *  - crear/actualizar/eliminar : persisten los cambios, saneando la entrada
 *    con htmlspecialchars + strip_tags antes de bindear.
 * ============================================================================
 */
class Producto {
    private $conn;
    private $table_name = "productos";
    
    public $id;
    public $nombre;
    public $descripcion;
    public $precio;
    public $imagen;
    public $modelo_3d; // NUEVO
    public $categoria; 

    public function __construct($db) {
        $this->conn = $db;
    }

    // READ ALL
    public function leerTodos() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // ... leerUno() ...
    public function leerUno() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->nombre = $row['nombre'];
            $this->descripcion = $row['descripcion'];
            $this->precio = $row['precio'];
            $this->imagen = $row['imagen'];
            $this->modelo_3d = $row['modelo_3d']; // NUEVO
            $this->categoria = $row['categoria'];
            return true;
        }
        return false;
    }

    // CREATE
    public function crear() {
        $query = "INSERT INTO " . $this->table_name . " (nombre, descripcion, precio, imagen, modelo_3d, categoria) VALUES (:nombre, :descripcion, :precio, :imagen, :modelo_3d, :categoria)";
        $stmt = $this->conn->prepare($query);

        $this->nombre=htmlspecialchars(strip_tags($this->nombre));
        $this->descripcion=htmlspecialchars(strip_tags($this->descripcion));
        $this->precio=htmlspecialchars(strip_tags($this->precio));
        $this->imagen=htmlspecialchars(strip_tags($this->imagen));
        $this->modelo_3d=htmlspecialchars(strip_tags($this->modelo_3d)); // NUEVO
        $this->categoria=htmlspecialchars(strip_tags($this->categoria));

        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":descripcion", $this->descripcion);
        $stmt->bindParam(":precio", $this->precio);
        $stmt->bindParam(":imagen", $this->imagen);
        $stmt->bindParam(":modelo_3d", $this->modelo_3d); // NUEVO
        $stmt->bindParam(":categoria", $this->categoria);

        return $stmt->execute();
    }

    // UPDATE
    public function actualizar() {
        $query = "UPDATE " . $this->table_name . " SET nombre = :nombre, descripcion = :descripcion, precio = :precio, imagen = :imagen, modelo_3d = :modelo_3d, categoria = :categoria WHERE id = :id";
        $stmt = $this->conn->prepare($query);

        $this->nombre=htmlspecialchars(strip_tags($this->nombre));
        $this->descripcion=htmlspecialchars(strip_tags($this->descripcion));
        $this->precio=htmlspecialchars(strip_tags($this->precio));
        $this->imagen=htmlspecialchars(strip_tags($this->imagen));
        $this->modelo_3d=htmlspecialchars(strip_tags($this->modelo_3d)); // NUEVO
        $this->categoria=htmlspecialchars(strip_tags($this->categoria));
        $this->id=htmlspecialchars(strip_tags($this->id));

        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":descripcion", $this->descripcion);
        $stmt->bindParam(":precio", $this->precio);
        $stmt->bindParam(":imagen", $this->imagen);
        $stmt->bindParam(":modelo_3d", $this->modelo_3d); // NUEVO
        $stmt->bindParam(":categoria", $this->categoria);
        $stmt->bindParam(":id", $this->id);

        return $stmt->execute();
    }

    // DELETE
    public function eliminar() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $this->id=htmlspecialchars(strip_tags($this->id));
        $stmt->bindParam(":id", $this->id);
        return $stmt->execute();
    }
}
