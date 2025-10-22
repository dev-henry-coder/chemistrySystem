<?php
class Medicine
{
    private $conn;
    private $table_name = "medicines";

    public $id;
    public $name;
    // public $type; // REMOVED - Column not found in table structure
    public $capital;
    public $price;
    public $quantity; // Current stock
    public $sold;
    public $expiry_date;
    // public $manufacturer; // REMOVED - Column not found in table structure
    // public $description; // REMOVED - Column not found in table structure
    public $created_at;
    public $updated_at;
    // Assuming 'stock_quantity' property is not strictly needed here since it's set from 'quantity' on create

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Search medicines with filters
    public function search($name = '', $expiryFrom = '', $expiryTo = '', $stockStatus = '')
    {
        $query = "SELECT * FROM " . $this->table_name . " WHERE 1=1";
        $params = array();

        // Filter by medicine name
        if (!empty($name)) {
            $query .= " AND name LIKE :name";
            $params[':name'] = '%' . $name . '%';
        }

        // Filter by expiry date range
        if (!empty($expiryFrom)) {
            $query .= " AND expiry_date >= :expiryFrom";
            $params[':expiryFrom'] = $expiryFrom;
        }

        if (!empty($expiryTo)) {
            $query .= " AND expiry_date <= :expiryTo";
            $params[':expiryTo'] = $expiryTo;
        }

        // Filter by stock status
        if (!empty($stockStatus)) {
            switch ($stockStatus) {
                case 'in-stock':
                    $query .= " AND quantity > 10";
                    break;
                case 'low-stock':
                    $query .= " AND quantity > 0 AND quantity <= 10";
                    break;
                case 'out-of-stock':
                    $query .= " AND quantity = 0";
                    break;
            }
        }

        $query .= " ORDER BY name ASC";

        $stmt = $this->conn->prepare($query);

        // Bind parameters
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        return $stmt;
    }

    // Get medicine by ID
    public function getById($id)
    {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return null;
    }

    // Get all medicines
    public function getAll()
    {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Read all medicines (alias for getAll for backward compatibility)
    public function read()
    {
        return $this->getAll();
    }

    // Read single medicine (UPDATED to match existing columns)
    public function readOne()
    {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->name = $row['name'];
            // $this->type = $row['type']; // REMOVED
            $this->capital = $row['capital'];
            $this->price = $row['price'];
            $this->quantity = $row['quantity'];
            $this->sold = $row['sold'];
            $this->expiry_date = $row['expiry_date'];
            // $this->manufacturer = $row['manufacturer']; // REMOVED
            // $this->description = $row['description']; // REMOVED
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }
        return false;
    }

    // Create new medicine (UPDATED to match existing columns)
    public function create()
    {
        // Added 'stock_quantity' and removed non-existent columns
        $query = "INSERT INTO " . $this->table_name . " 
                     SET name=:name, capital=:capital, price=:price, 
                         quantity=:quantity, expiry_date=:expiry_date, 
                         stock_quantity=:stock_quantity, created_at=NOW()"; // Removed updated_at=NOW() for now, as it's often handled by a trigger/default on creation

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->name = htmlspecialchars(strip_tags($this->name));
        // $this->type = htmlspecialchars(strip_tags($this->type)); // REMOVED
        $this->capital = htmlspecialchars(strip_tags($this->capital));
        $this->price = htmlspecialchars(strip_tags($this->price));
        $this->quantity = htmlspecialchars(strip_tags($this->quantity));
        $this->expiry_date = htmlspecialchars(strip_tags($this->expiry_date));
        // $this->manufacturer = htmlspecialchars(strip_tags($this->manufacturer)); // REMOVED
        // $this->description = htmlspecialchars(strip_tags($this->description)); // REMOVED

        // Bind values
        $stmt->bindParam(":name", $this->name);
        // $stmt->bindParam(":type", $this->type); // REMOVED
        $stmt->bindParam(":capital", $this->capital);
        $stmt->bindParam(":price", $this->price);
        $stmt->bindParam(":quantity", $this->quantity);
        $stmt->bindParam(":expiry_date", $this->expiry_date);

        // Set stock_quantity to initial quantity
        $stmt->bindParam(":stock_quantity", $this->quantity);

        // $stmt->bindParam(":manufacturer", $this->manufacturer); // REMOVED
        // $stmt->bindParam(":description", $this->description); // REMOVED

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Update medicine (UPDATED to match existing columns)
    public function update()
    {
        // Removed non-existent columns
        $query = "UPDATE " . $this->table_name . " 
                     SET name=:name, capital=:capital, price=:price, 
                         quantity=:quantity, expiry_date=:expiry_date, 
                         updated_at=NOW()
                     WHERE id = :id";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->name = htmlspecialchars(strip_tags($this->name));
        // $this->type = htmlspecialchars(strip_tags($this->type)); // REMOVED
        $this->capital = htmlspecialchars(strip_tags($this->capital));
        $this->price = htmlspecialchars(strip_tags($this->price));
        $this->quantity = htmlspecialchars(strip_tags($this->quantity));
        $this->expiry_date = htmlspecialchars(strip_tags($this->expiry_date));
        // $this->manufacturer = htmlspecialchars(strip_tags($this->manufacturer)); // REMOVED
        // $this->description = htmlspecialchars(strip_tags($this->description)); // REMOVED
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Bind values
        $stmt->bindParam(":name", $this->name);
        // $stmt->bindParam(":type", $this->type); // REMOVED
        $stmt->bindParam(":capital", $this->capital);
        $stmt->bindParam(":price", $this->price);
        $stmt->bindParam(":quantity", $this->quantity);
        $stmt->bindParam(":expiry_date", $this->expiry_date);
        // $stmt->bindParam(":manufacturer", $this->manufacturer); // REMOVED
        // $stmt->bindParam(":description", $this->description); // REMOVED
        $stmt->bindParam(":id", $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Delete medicine
    public function delete()
    {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $this->id = htmlspecialchars(strip_tags($this->id));
        $stmt->bindParam(1, $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Update medicine quantity after sale
    public function updateAfterSale($quantity_sold)
    {
        $query = "UPDATE " . $this->table_name . " 
                     SET quantity = quantity - :quantity_sold, 
                         sold = sold + :quantity_sold,
                         updated_at = NOW()
                     WHERE id = :id AND quantity >= :quantity_sold";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':quantity_sold', $quantity_sold);
        $stmt->bindParam(':id', $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Get recently added medicines
    public function getRecent($limit = 5)
    {
        $query = "SELECT * FROM " . $this->table_name . " 
                     ORDER BY created_at DESC 
                     LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }

    // Get statistics
    public function getStatistics()
    {
        $query = "SELECT 
                      COUNT(*) as total_medicines,
                      SUM(quantity) as total_quantity,
                      SUM(sold * price) as total_sales,
                      SUM(sold * (price - capital)) as total_profit,
                      SUM(CASE WHEN quantity < 10 THEN 1 ELSE 0 END) as low_stock_count
                  FROM " . $this->table_name;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Add these new methods for medicine name management
    public function getAllMedicineNames()
    {
        $query = "SELECT id, name FROM " . $this->table_name . " ORDER BY name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // NOTE: This method inserts a record with only 'name', which will set other fields to default/NULL.
    public function addMedicineName($name)
    {
        $query = "INSERT INTO " . $this->table_name . " SET name = :name, created_at = NOW(), updated_at = NOW()";
        $stmt = $this->conn->prepare($query);

        $name = htmlspecialchars(strip_tags($name));
        $stmt->bindParam(":name", $name);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function medicineNameExists($name)
    {
        $query = "SELECT id FROM " . $this->table_name . " WHERE name = :name";
        $stmt = $this->conn->prepare($query);

        $name = htmlspecialchars(strip_tags($name));
        $stmt->bindParam(":name", $name);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // Get low stock medicines
    public function getLowStock($threshold = 10)
    {
        $query = "SELECT * FROM " . $this->table_name . " 
                     WHERE quantity > 0 AND quantity <= :threshold 
                     ORDER BY quantity ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':threshold', $threshold, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }

    // Get expired or expiring soon medicines
    public function getExpiringMedicines($days = 30)
    {
        $query = "SELECT * FROM " . $this->table_name . " 
                     WHERE expiry_date IS NOT NULL 
                     AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
                     ORDER BY expiry_date ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }
}
