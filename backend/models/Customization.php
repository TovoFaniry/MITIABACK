<?php
class Customization {
    private $conn;
    private $table_name = "customizations";

    public $customization_id;
    public $customer_id;
    public $object_type;
    public $size;
    public $length;
    public $width;
    public $description;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Read all customizations
    function read() {
        $query = "SELECT c.*, cust.first_name, cust.last_name 
                FROM " . $this->table_name . " c
                LEFT JOIN customers cust ON c.customer_id = cust.customer_id 
                ORDER BY c.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Read customizations by customer
    function readByCustomer() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE customer_id = ? ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->customer_id);
        $stmt->execute();
        return $stmt;
    }

    // Read single customization
    function readOne() {
        $query = "SELECT c.*, cust.first_name, cust.last_name 
                FROM " . $this->table_name . " c
                LEFT JOIN customers cust ON c.customer_id = cust.customer_id 
                WHERE c.customization_id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->customization_id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($row) {
            $this->customer_id = $row['customer_id'];
            $this->object_type = $row['object_type'];
            $this->size = $row['size'];
            $this->length = $row['length'];
            $this->width = $row['width'];
            $this->description = $row['description'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }
        
        return false;
    }

    // Create customization
    function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                SET customer_id=:customer_id, object_type=:object_type, size=:size, 
                    length=:length, width=:width, description=:description";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->customer_id = htmlspecialchars(strip_tags($this->customer_id));
        $this->object_type = htmlspecialchars(strip_tags($this->object_type));
        $this->size = htmlspecialchars(strip_tags($this->size));
        $this->length = $this->length ? floatval($this->length) : null;
        $this->width = $this->width ? floatval($this->width) : null;
        $this->description = htmlspecialchars(strip_tags($this->description));

        // Set null values based on object type
        if($this->object_type === 'Clothing') {
            $this->length = null;
            $this->width = null;
        } else {
            $this->size = null;
        }

        // Bind values
        $stmt->bindParam(":customer_id", $this->customer_id);
        $stmt->bindParam(":object_type", $this->object_type);
        $stmt->bindParam(":size", $this->size);
        $stmt->bindParam(":length", $this->length);
        $stmt->bindParam(":width", $this->width);
        $stmt->bindParam(":description", $this->description);

        if($stmt->execute()) {
            $this->customization_id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Update customization
    function update() {
        $query = "UPDATE " . $this->table_name . " 
                SET customer_id = :customer_id, object_type = :object_type, size = :size,
                    length = :length, width = :width, description = :description
                WHERE customization_id = :customization_id";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->customer_id = htmlspecialchars(strip_tags($this->customer_id));
        $this->object_type = htmlspecialchars(strip_tags($this->object_type));
        $this->size = htmlspecialchars(strip_tags($this->size));
        $this->length = $this->length ? floatval($this->length) : null;
        $this->width = $this->width ? floatval($this->width) : null;
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->customization_id = htmlspecialchars(strip_tags($this->customization_id));

        // Set null values based on object type
        if($this->object_type === 'Clothing') {
            $this->length = null;
            $this->width = null;
        } else {
            $this->size = null;
        }

        // Bind values
        $stmt->bindParam(":customer_id", $this->customer_id);
        $stmt->bindParam(":object_type", $this->object_type);
        $stmt->bindParam(":size", $this->size);
        $stmt->bindParam(":length", $this->length);
        $stmt->bindParam(":width", $this->width);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":customization_id", $this->customization_id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    // Delete customization
    function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE customization_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->customization_id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    // Validate customization data
    function validate() {
        $errors = array();

        if(empty($this->customer_id)) {
            $errors[] = "Customer ID is required";
        }

        if(empty($this->object_type)) {
            $errors[] = "Object type is required";
        } elseif(!in_array($this->object_type, ['Clothing', 'Poster', 'Tail', 'Other'])) {
            $errors[] = "Invalid object type";
        }

        // Validate fields based on object type
        if($this->object_type === 'Clothing') {
            if(empty($this->size)) {
                $errors[] = "Size is required for clothing items";
            }
        } else {
            if(empty($this->length) || empty($this->width)) {
                $errors[] = "Length and width are required for " . strtolower($this->object_type) . " items";
            }
            if($this->length && $this->length <= 0) {
                $errors[] = "Length must be greater than 0";
            }
            if($this->width && $this->width <= 0) {
                $errors[] = "Width must be greater than 0";
            }
        }

        return $errors;
    }
}
?>

