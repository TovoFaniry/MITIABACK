<?php
class Order {
    private $conn;
    private $table_name = "orders";

    public $order_id;
    public $customization_id;
    public $order_date;
    public $collection_date;
    public $customization_status;
    public $is_completed;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Calculate status based on dates and completion
    private function calculateStatus($order_date, $collection_date, $is_completed) {
        $current_date = date('Y-m-d');
        
        if($is_completed) {
            return 'Completed';
        } elseif($current_date > $collection_date) {
            return 'Late';
        } else {
            return 'In Progress';
        }
    }

    // Read all orders with related data
    function read() {
        $query = "SELECT o.*, c.object_type, c.description as customization_description,
                         cust.first_name, cust.last_name
                FROM " . $this->table_name . " o
                LEFT JOIN customizations c ON o.customization_id = c.customization_id
                LEFT JOIN customers cust ON c.customer_id = cust.customer_id 
                ORDER BY o.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Read orders by customization
    function readByCustomization() {
        $query = "SELECT o.*, c.object_type, c.description as customization_description,
                         cust.first_name, cust.last_name
                FROM " . $this->table_name . " o
                LEFT JOIN customizations c ON o.customization_id = c.customization_id
                LEFT JOIN customers cust ON c.customer_id = cust.customer_id 
                WHERE o.customization_id = ? ORDER BY o.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->customization_id);
        $stmt->execute();
        return $stmt;
    }

    // Read single order
    function readOne() {
        $query = "SELECT o.*, c.object_type, c.description as customization_description,
                         cust.first_name, cust.last_name
                FROM " . $this->table_name . " o
                LEFT JOIN customizations c ON o.customization_id = c.customization_id
                LEFT JOIN customers cust ON c.customer_id = cust.customer_id 
                WHERE o.order_id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->order_id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($row) {
            $this->customization_id = $row['customization_id'];
            $this->order_date = $row['order_date'];
            $this->collection_date = $row['collection_date'];
            $this->is_completed = $row['is_completed'];
            $this->customization_status = $this->calculateStatus($row['order_date'], $row['collection_date'], $row['is_completed']);
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }
        
        return false;
    }

    // Create order
    function create() {
        // Calculate status
        $this->customization_status = $this->calculateStatus($this->order_date, $this->collection_date, $this->is_completed);
        
        $query = "INSERT INTO " . $this->table_name . " 
                SET customization_id=:customization_id, order_date=:order_date, 
                    collection_date=:collection_date, customization_status=:customization_status, 
                    is_completed=:is_completed";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->customization_id = htmlspecialchars(strip_tags($this->customization_id));
        $this->order_date = htmlspecialchars(strip_tags($this->order_date));
        $this->collection_date = htmlspecialchars(strip_tags($this->collection_date));
        $this->is_completed = $this->is_completed ? 1 : 0;

        // Bind values
        $stmt->bindParam(":customization_id", $this->customization_id);
        $stmt->bindParam(":order_date", $this->order_date);
        $stmt->bindParam(":collection_date", $this->collection_date);
        $stmt->bindParam(":customization_status", $this->customization_status);
        $stmt->bindParam(":is_completed", $this->is_completed);

        if($stmt->execute()) {
            $this->order_id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    // Update order
    function update() {
        // Calculate status
        $this->customization_status = $this->calculateStatus($this->order_date, $this->collection_date, $this->is_completed);
        
        $query = "UPDATE " . $this->table_name . " 
                SET customization_id = :customization_id, order_date = :order_date,
                    collection_date = :collection_date, customization_status = :customization_status,
                    is_completed = :is_completed
                WHERE order_id = :order_id";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->customization_id = htmlspecialchars(strip_tags($this->customization_id));
        $this->order_date = htmlspecialchars(strip_tags($this->order_date));
        $this->collection_date = htmlspecialchars(strip_tags($this->collection_date));
        $this->order_id = htmlspecialchars(strip_tags($this->order_id));
        $this->is_completed = $this->is_completed ? 1 : 0;

        // Bind values
        $stmt->bindParam(":customization_id", $this->customization_id);
        $stmt->bindParam(":order_date", $this->order_date);
        $stmt->bindParam(":collection_date", $this->collection_date);
        $stmt->bindParam(":customization_status", $this->customization_status);
        $stmt->bindParam(":is_completed", $this->is_completed);
        $stmt->bindParam(":order_id", $this->order_id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    // Delete order
    function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE order_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->order_id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    // Update all order statuses (for maintenance)
    function updateAllStatuses() {
        $query = "SELECT order_id, order_date, collection_date, is_completed FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        $update_query = "UPDATE " . $this->table_name . " SET customization_status = ? WHERE order_id = ?";
        $update_stmt = $this->conn->prepare($update_query);
        
        while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $status = $this->calculateStatus($row['order_date'], $row['collection_date'], $row['is_completed']);
            $update_stmt->bindParam(1, $status);
            $update_stmt->bindParam(2, $row['order_id']);
            $update_stmt->execute();
        }
        
        return true;
    }

    // Validate order data
    function validate() {
        $errors = array();

        if(empty($this->customization_id)) {
            $errors[] = "Customization ID is required";
        }

        if(empty($this->order_date)) {
            $errors[] = "Order date is required";
        } elseif(!$this->validateDate($this->order_date)) {
            $errors[] = "Invalid order date format";
        }

        if(empty($this->collection_date)) {
            $errors[] = "Collection date is required";
        } elseif(!$this->validateDate($this->collection_date)) {
            $errors[] = "Invalid collection date format";
        }

        if(!empty($this->order_date) && !empty($this->collection_date)) {
            if($this->collection_date < $this->order_date) {
                $errors[] = "Collection date cannot be before order date";
            }
        }

        return $errors;
    }

    // Validate date format
    private function validateDate($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
}
?>

