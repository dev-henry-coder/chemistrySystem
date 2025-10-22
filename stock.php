<?php
// Database connection
$host = '127.0.0.1';
$dbname = 'medicine_management';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Initialize variables
$selectedDate = '';
$medicines = [];
$message = '';
$stockExists = false;

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['view_stock'])) {
        // User clicks "View Stock"
        $selectedDate = $_POST['selected_date'];
        $formattedDate = date('Y-m-d', strtotime($selectedDate));

        // Check if stock already exists for this date
        $stmt = $pdo->prepare("SELECT * FROM stocks WHERE stock_date = ?");
        $stmt->execute([$formattedDate]);
        if ($stmt->fetch()) {
            $message = "A stock for this date already exists. Please view the 'Previously Added Stocks' section.";
            $stockExists = true;
        }

        // Get medicines for the selected date
        $stmt = $pdo->prepare("SELECT * FROM medicines WHERE DATE(created_at) = ?");
        $stmt->execute([$formattedDate]);
        $medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($medicines)) {
            $message = "No new medicines were added on " . htmlspecialchars($selectedDate) . ".";
        }
    } elseif (isset($_POST['submit_stock'])) {
        // User clicks "Submit Stock"
        $selectedDate = $_POST['selected_date'];
        $formattedDate = date('Y-m-d', strtotime($selectedDate));
        $note = trim($_POST['note']);

        // Check again to prevent double submission
        $stmt = $pdo->prepare("SELECT * FROM stocks WHERE stock_date = ?");
        $stmt->execute([$formattedDate]);
        if ($stmt->fetch()) {
            $message = "A stock for this date already exists. Submission aborted.";
        } else {
            // Get the latest stock number and increment it
            $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(stock_number, 5) AS UNSIGNED)) as max_stock FROM stocks");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $nextStockNumber = $result['max_stock'] ? $result['max_stock'] + 1 : 1;
            $stockNumber = 'STK-' . str_pad($nextStockNumber, 3, '0', STR_PAD_LEFT);

            // Get medicines for the selected date
            $stmt = $pdo->prepare("SELECT * FROM medicines WHERE DATE(created_at) = ?");
            $stmt->execute([$formattedDate]);
            $medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($medicines)) {
                $totalCapital = 0;
                foreach ($medicines as $medicine) {
                    $totalCapital += $medicine['capital']; // Just add the capital, don't multiply by quantity
                }

                try {
                    $pdo->beginTransaction();

                    // Insert into stocks table
                    $stmt = $pdo->prepare("INSERT INTO stocks (stock_number, stock_date, total_capital, total_medicines, note) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$stockNumber, $formattedDate, $totalCapital, count($medicines), $note]);
                    $stockId = $pdo->lastInsertId();

                    // Insert into stock_items table and update medicine quantities
                    $updateStmt = $pdo->prepare("UPDATE medicines SET stock_quantity = stock_quantity + ? WHERE id = ?");
                    $insertStmt = $pdo->prepare("INSERT INTO stock_items (stock_id, medicine_id, medicine_name, quantity, capital, total_capital) VALUES (?, ?, ?, ?, ?, ?)");

                    foreach ($medicines as $medicine) {
                        $medicineCapital = $medicine['capital']; // Just the capital, not multiplied by quantity
                        $insertStmt->execute([
                            $stockId,
                            $medicine['id'],
                            $medicine['name'],
                            $medicine['quantity'],
                            $medicine['capital'],
                            $medicineCapital
                        ]);
                        $updateStmt->execute([$medicine['quantity'], $medicine['id']]);
                    }

                    $pdo->commit();
                    $message = "Stock created successfully with stock number: " . $stockNumber;
                    $selectedDate = ''; // Clear the date input on success
                    $medicines = []; // Clear the list
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $message = "Failed to create stock: " . $e->getMessage();
                }
            } else {
                $message = "No medicines found for the selected date. Stock not created.";
            }
        }
    }
}

// Fetch all stocks for display
$stmt = $pdo->query("
    SELECT s.*, SUM(si.capital) as calculated_total_capital
    FROM stocks s
    LEFT JOIN stock_items si ON s.id = si.stock_id
    GROUP BY s.id
    ORDER BY s.stock_date DESC
");
$allStocks = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medicine Stock Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f5f5f5;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        h1,
        h2,
        h3 {
            color: #333;
        }

        .form-group {
            margin-bottom: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }

        label {
            font-weight: bold;
            margin-right: 10px;
        }

        input[type="date"],
        input[type="text"],
        textarea {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            width: 100%;
            box-sizing: border-box;
            margin-top: 5px;
        }

        button {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            margin: 5px;
        }

        button:hover {
            background-color: #0056b3;
        }

        .btn-success {
            background-color: #28a745;
        }

        .btn-success:hover {
            background-color: #1e7e34;
        }

        .btn-info {
            background-color: #17a2b8;
        }

        .btn-info:hover {
            background-color: #138496;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }

        th {
            background-color: #007bff;
            color: white;
            font-weight: bold;
        }

        tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        .total-row {
            background-color: #e9ecef !important;
            font-weight: bold;
        }

        .no-data {
            text-align: center;
            padding: 20px;
            color: #6c757d;
            font-style: italic;
        }

        .section {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3b82f6',
                        secondary: '#1e40af',
                        accent: '#10b981'
                    }
                }
            }
        }
    </script>
</head>

<body>
    <div class="container">
        <h1>Medicine Stock Management</h1>

        <nav class="bg-white shadow-md">
            <div class="max-w-7xl mx-auto px-4">
                <div class="flex justify-between h-16">
                    <div class="flex items-center">
                        <i class="fas fa-pills text-primary text-2xl mr-2"></i>
                        <span class="font-bold text-xl text-gray-800">Chemistry Medicine Management</span>
                    </div>
                    <div class="flex space-x-8">
                        <a href="./index.php" class="inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                            <i class="fas fa-cash-register mr-2"></i> SELLING
                        </a>
                        <a href="./stock.php" class="inline-flex items-center px-1 pt-1 border-b-2 border-primary text-sm font-medium text-gray-900">
                            <i class="fas fa-chart-bar mr-2"></i> STOCK
                        </a>
                    </div>
                </div>
            </div>
        </nav>


        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, 'successfully') !== false ? 'success' : 'error'; ?>">
                <p><?php echo htmlspecialchars($message); ?></p>
            </div>
        <?php endif; ?>

        <div class="section">
            <h2>Add New Stock</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="selected_date">Select Date:</label>
                    <input type="date" id="selected_date" name="selected_date" value="<?php echo htmlspecialchars($selectedDate); ?>" required>
                    <button type="submit" name="view_stock">View Medicines</button>
                </div>
            </form>

            <?php if (!empty($medicines) && !$stockExists): ?>
                <h3>Medicines added on <?php echo htmlspecialchars($selectedDate); ?>:</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Medicine Name</th>
                            <th>Quantity</th>
                            <th>Capital</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $grandTotalCapital = 0;
                        foreach ($medicines as $medicine):
                            $grandTotalCapital += $medicine['capital'];
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($medicine['name']); ?></td>
                                <td><?php echo htmlspecialchars($medicine['quantity']); ?></td>
                                <td>Ksh <?php echo number_format($medicine['capital'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td colspan="2" style="text-align: right;"><strong>Total Capital:</strong></td>
                            <td><strong>Ksh <?php echo number_format($grandTotalCapital, 2); ?></strong></td>
                        </tr>
                    </tbody>
                </table>

                <form method="POST" action="" style="margin-top: 20px;">
                    <input type="hidden" name="selected_date" value="<?php echo htmlspecialchars($selectedDate); ?>">
                    <div class="form-group">
                        <label for="note">Note:</label>
                        <textarea id="note" name="note" rows="3"></textarea>
                    </div>
                    <button type="submit" name="submit_stock" class="btn-success">Submit Stock</button>
                </form>
            <?php elseif (isset($_POST['view_stock']) && empty($medicines) && !$stockExists): ?>
                <div class="no-data">
                    <p>No new medicines were added on <?php echo htmlspecialchars($selectedDate); ?>. No stock to create.</p>
                </div>
            <?php endif; ?>
        </div>

        ---

        <div class="section">
            <h2>Previously Added Stocks</h2>
            <?php if (!empty($allStocks)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Stock Number</th>
                            <th>Date of the Stock</th>
                            <th>Medicine Name</th>
                            <th>Quantity</th>
                            <th>Capital</th>
                            <th>Total Capital</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allStocks as $stock): ?>
                            <?php
                            // Fetch all stock items for the current stock
                            $stmt = $pdo->prepare("SELECT medicine_name, quantity, capital FROM stock_items WHERE stock_id = ? ORDER BY medicine_name");
                            $stmt->execute([$stock['id']]);
                            $stockItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            $rowCount = count($stockItems);
                            $stockTotalCapital = 0;

                            // Calculate total capital for this stock
                            foreach ($stockItems as $item) {
                                $stockTotalCapital += $item['capital'];
                            }
                            ?>
                            <?php if ($rowCount > 0): ?>
                                <?php foreach ($stockItems as $index => $item): ?>
                                    <tr>
                                        <?php if ($index === 0): ?>
                                            <td rowspan="<?php echo $rowCount; ?>"><?php echo htmlspecialchars($stock['stock_number']); ?></td>
                                            <td rowspan="<?php echo $rowCount; ?>"><?php echo htmlspecialchars($stock['stock_date']); ?></td>
                                        <?php endif; ?>
                                        <td><?php echo htmlspecialchars($item['medicine_name']); ?></td>
                                        <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                                        <td>Ksh <?php echo number_format($item['capital'], 2); ?></td>
                                        <?php if ($index === 0): ?>
                                            <td rowspan="<?php echo $rowCount; ?>">Ksh <?php echo number_format($stockTotalCapital, 2); ?></td>
                                            <td rowspan="<?php echo $rowCount; ?>"><?php echo htmlspecialchars($stock['note'] ?? 'N/A'); ?></td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <p>No stocks have been created yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>