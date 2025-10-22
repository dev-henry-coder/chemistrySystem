<?php
// Database connection
$host = '127.0.0.1';
$dbname = 'medicine_management';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

if (isset($_GET['stock_id'])) {
    $stockId = $_GET['stock_id'];
    
    // Get stock header information
    $stmt = $pdo->prepare("SELECT * FROM stocks WHERE id = ?");
    $stmt->execute([$stockId]);
    $stock = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get stock items
    $stmt = $pdo->prepare("SELECT * FROM stock_items WHERE stock_id = ?");
    $stmt->execute([$stockId]);
    $stockItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($stock) {
        echo '<div class="stock-header">';
        echo '<h3>Stock Number: ' . htmlspecialchars($stock['stock_number']) . '</h3>';
        echo '<h3>Stock Date: ' . htmlspecialchars($stock['stock_date']) . '</h3>';
        echo '</div>';
        
        if (!empty($stockItems)) {
            echo '<table>';
            echo '<thead>';
            echo '<tr>';
            echo '<th>#</th>';
            echo '<th>Medicine Name</th>';
            echo '<th>Quantity</th>';
            echo '<th>Capital (per unit)</th>';
            echo '<th>Total Capital</th>';
            echo '</tr>';
            echo '</thead>';
            echo '<tbody>';
            
            $totalCapital = 0;
            foreach ($stockItems as $index => $item) {
                $totalCapital += $item['total_capital'];
                echo '<tr>';
                echo '<td>' . ($index + 1) . '</td>';
                echo '<td>' . htmlspecialchars($item['medicine_name']) . '</td>';
                echo '<td>' . htmlspecialchars($item['quantity']) . '</td>';
                echo '<td>Ksh ' . number_format($item['capital'], 2) . '</td>';
                echo '<td>Ksh ' . number_format($item['total_capital'], 2) . '</td>';
                echo '</tr>';
            }
            
            echo '<tr class="total-row">';
            echo '<td colspan="4" style="text-align: right;"><strong>Grand Total Capital:</strong></td>';
            echo '<td><strong>Ksh ' . number_format($totalCapital, 2) . '</strong></td>';
            echo '</tr>';
            echo '</tbody>';
            echo '</table>';
        } else {
            echo '<p>No items found in this stock.</p>';
        }
    } else {
        echo '<p>Stock not found.</p>';
    }
}
?>