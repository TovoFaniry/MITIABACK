<?php
class Customer {
    private $conn;
    private $table_name = "customers";

    public $customer_id;
    public $first_name;
    public $last_name;
    public $phone_number;
    public $email;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Read all customers
    function read() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Read single customer
    function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE customer_id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->customer_id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($row) {
            $this->first_name = $row['first_name'];
            $this->last_name = $row['last_name'];
            $this->phone_number = $row['phone_number'];
            $this->email = $row['email'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }
        
        return false;
    }

    // Create customer
    function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                SET first_name=:first_name, last_name=:last_name, phone_number=:phone_number, email=:email";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->first_name = htmlspecialchars(strip_tags($this->first_name));
        $this->last_name = htmlspecialchars(strip_tags($this->last_name));
        $this->phone_number = htmlspecialchars(strip_tags($this->phone_number));
        $this->email = htmlspecialchars(strip_tags($this->email));

        // Bind values
        $stmt->bindParam(":first_name", $this->first_name);
        $stmt->bindParam(":last_name", $this->last_name);
        $stmt->bindParam(":phone_number", $this->phone_number);
        $stmt->bindParam(":email", $this->email);

        if($stmt->execute()) {
            $this->customer_id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Update customer
    function update() {
        $query = "UPDATE " . $this->table_name . " 
                SET first_name = :first_name, last_name = :last_name, phone_number = :phone_number, email = :email
                WHERE customer_id = :customer_id";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->first_name = htmlspecialchars(strip_tags($this->first_name));
        $this->last_name = htmlspecialchars(strip_tags($this->last_name));
        $this->phone_number = htmlspecialchars(strip_tags($this->phone_number));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->customer_id = htmlspecialchars(strip_tags($this->customer_id));

        // Bind values
        $stmt->bindParam(":first_name", $this->first_name);
        $stmt->bindParam(":last_name", $this->last_name);
        $stmt->bindParam(":phone_number", $this->phone_number);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":customer_id", $this->customer_id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    // Delete customer
    function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE customer_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->customer_id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    // Validate customer data
    function validate() {
        $errors = array();

        if(empty($this->first_name)) {
            $errors[] = "First name is required";
        }

        if(empty($this->last_name)) {
            $errors[] = "Last name is required";
        }

        if(empty($this->phone_number)) {
            $errors[] = "Phone number is required";
        }

        if(empty($this->email)) {
            $errors[] = "Email is required";
        } elseif(!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        }

        return $errors;
    }
}
?>

