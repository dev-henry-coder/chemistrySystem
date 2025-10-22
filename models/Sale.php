<?php
// models/Sale.php

class Sale
{
    private $conn;
    private $table_name = "sales";

    // object properties
    public $id;
    public $medicine_id;
    public $quantity_sold;
    public $total_price;
    public $profit;
    public $sale_date;

    // *** NEW PROPERTIES FOR DISCOUNT & REFERENCE ***
    public $discount_amount;
    public $original_price;
    public $apply_discount; // Stored as a boolean/int

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Create new sale
    public function create()
    {
        // Query includes all required columns
        $query = "INSERT INTO " . $this->table_name . " 
                  SET medicine_id=:medicine_id, 
                      quantity_sold=:quantity_sold, 
                      total_price=:total_price, 
                      profit=:profit,
                      discount_amount=:discount_amount,
                      original_price=:original_price,
                      apply_discount=:apply_discount,
                      sale_date=NOW()";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->medicine_id = htmlspecialchars(strip_tags($this->medicine_id));
        $this->quantity_sold = htmlspecialchars(strip_tags($this->quantity_sold));
        $this->total_price = htmlspecialchars(strip_tags($this->total_price));
        $this->profit = htmlspecialchars(strip_tags($this->profit));

        // Sanitize and prepare new discount properties
        $this->discount_amount = htmlspecialchars(strip_tags($this->discount_amount));
        $this->original_price = htmlspecialchars(strip_tags($this->original_price));
        // Convert boolean to integer (1 or 0) for database
        $apply_discount_db = $this->apply_discount ? 1 : 0;

        // Bind values
        $stmt->bindParam(":medicine_id", $this->medicine_id);
        $stmt->bindParam(":quantity_sold", $this->quantity_sold);
        $stmt->bindParam(":total_price", $this->total_price);
        $stmt->bindParam(":profit", $this->profit);

        // Bind new discount properties
        $stmt->bindParam(":discount_amount", $this->discount_amount);
        $stmt->bindParam(":original_price", $this->original_price);
        $stmt->bindParam(":apply_discount", $apply_discount_db);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Helper function to fetch the total discount for the dashboard
    public function readTotalDiscount()
    {
        $query = "SELECT SUM(discount_amount) as total_discount FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total_discount'] ?? 0;
    }
}
