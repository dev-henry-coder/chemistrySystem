<?php
// Enable session for medicine hiding functionality
session_start();

// Include database and models
include_once 'config/database.php';
include_once 'models/Medicine.php';
include_once 'models/Sale.php';

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Initialize objects
$medicine = new Medicine($db);
$sale = new Sale($db);

// Get stock information
$stockStmt = $db->prepare("
    SELECT 
        m.id, 
        m.name, 
        m.stock_quantity, 
        MAX(s.stock_number) AS stock_number
    FROM medicines m 
    LEFT JOIN stock_items si ON m.id = si.medicine_id 
    LEFT JOIN stocks s ON si.stock_id = s.id 
    GROUP BY m.id, m.name, m.stock_quantity
");
$stockStmt->execute();
$stockInfo = $stockStmt->fetchAll(PDO::FETCH_ASSOC);

// Create a mapping of medicine ID to stock information
$medicineStocks = [];
foreach ($stockInfo as $stock) {
    $medicineStocks[$stock['id']] = [
        'stock_number' => $stock['stock_number'],
        'stock_quantity' => $stock['stock_quantity']
    ];
}

// Handle form submissions
if ($_POST) {
    if (isset($_POST['sell_medicine'])) {
        $medicine_id = $_POST['medicine_id'];
        $quantity = $_POST['quantity'];
        $discount_amount = isset($_POST['discount_amount']) ? floatval($_POST['discount_amount']) : 0;
        $apply_discount = isset($_POST['apply_discount']) ? true : false;

        // Get medicine details
        $medicine->id = $medicine_id;
        if ($medicine->readOne()) {
            // Check if enough stock
            if ($quantity <= $medicine->quantity) {
                $total_price = $quantity * $medicine->price; // Original price without discount
                $final_amount = $total_price; // Amount actually received from customer

                // Apply discount if enabled: FINAL AMOUNT = TOTAL PRICE - DISCOUNT AMOUNT
                if ($apply_discount && $discount_amount > 0) {
                    $final_amount = max(0, $total_price - $discount_amount);
                }

                // Calculate profit - FIXED: Use safe division
                $initial_stock = $medicine->quantity + $medicine->sold; // Calculate initial stock
                $cost_per_unit = $initial_stock > 0 ? $medicine->capital / $initial_stock : 0;

                // Profit is calculated based on actual received amount (after discount)
                $profit = $final_amount - ($quantity * $cost_per_unit);

                // Update medicine stock
                if ($medicine->updateAfterSale($quantity)) {
                    // Record sale - IMPORTANT: total_price stores the ACTUAL received amount ($final_amount)
                    $sale->medicine_id = $medicine_id;
                    $sale->quantity_sold = $quantity;
                    $sale->total_price = $final_amount; // Store discounted price in total sales
                    $sale->original_price = $total_price; // Store original price for reference
                    $sale->profit = $profit;
                    $sale->discount_amount = $discount_amount;
                    $sale->apply_discount = $apply_discount;

                    if ($sale->create()) {
                        // Use a session variable to store the successful sale message
                        // and prevent re-submission on refresh (Post/Redirect/Get pattern)
                        $discount_text = $apply_discount && $discount_amount > 0 ? " with discount of Ksh" . number_format($discount_amount, 2) : "";
                        $_SESSION['sale_success_message'] = "Successfully sold $quantity units of {$medicine->name}{$discount_text}. Amount added to sales: Ksh" . number_format($final_amount, 2);
                        header("Location: " . $_SERVER['PHP_SELF']);
                        exit;
                    } else {
                        $error_message = "Failed to record sale in database";
                    }
                } else {
                    $error_message = "Failed to update medicine stock";
                }
            } else {
                $error_message = "Not enough stock available. Available: {$medicine->quantity}, Requested: $quantity";
            }
        } else {
            $error_message = "Medicine not found";
        }
    }

    // Handle selling from search shortcut
    if (isset($_POST['sell_from_search'])) {
        $medicine_id = $_POST['medicine_id'];
        $quantity = $_POST['quantity'];
        $discount_amount = isset($_POST['discount_amount']) ? floatval($_POST['discount_amount']) : 0;
        $apply_discount = isset($_POST['apply_discount']) ? true : false;

        // Get medicine details
        $medicine->id = $medicine_id;
        if ($medicine->readOne()) {
            // Check if enough stock
            if ($quantity <= $medicine->quantity) {
                $total_price = $quantity * $medicine->price; // Original price without discount
                $final_amount = $total_price; // Amount actually received from customer

                // Apply discount if enabled: FINAL AMOUNT = TOTAL PRICE - DISCOUNT AMOUNT
                if ($apply_discount && $discount_amount > 0) {
                    $final_amount = max(0, $total_price - $discount_amount);
                }

                // Calculate profit - FIXED: Use safe division
                $initial_stock = $medicine->quantity + $medicine->sold; // Calculate initial stock
                $cost_per_unit = $initial_stock > 0 ? $medicine->capital / $initial_stock : 0;

                // Profit is calculated based on actual received amount (after discount)
                $profit = $final_amount - ($quantity * $cost_per_unit);

                // Update medicine stock
                if ($medicine->updateAfterSale($quantity)) {
                    // Record sale - IMPORTANT: total_price stores the ACTUAL received amount ($final_amount)
                    $sale->medicine_id = $medicine_id;
                    $sale->quantity_sold = $quantity;
                    $sale->total_price = $final_amount; // Store discounted price in total sales
                    $sale->original_price = $total_price; // Store original price for reference
                    $sale->profit = $profit;
                    $sale->discount_amount = $discount_amount;
                    $sale->apply_discount = $apply_discount;

                    if ($sale->create()) {
                        $discount_text = $apply_discount && $discount_amount > 0 ? " with discount of Ksh" . number_format($discount_amount, 2) : "";
                        $_SESSION['sale_success_message'] = "Successfully sold $quantity units of {$medicine->name}{$discount_text}. Amount added to sales: Ksh" . number_format($final_amount, 2);
                        header("Location: " . $_SERVER['PHP_SELF']);
                        exit;
                    } else {
                        $error_message = "Failed to record sale in database";
                    }
                } else {
                    $error_message = "Failed to update medicine stock";
                }
            } else {
                $error_message = "Not enough stock available. Available: {$medicine->quantity}, Requested: $quantity";
            }
        } else {
            $error_message = "Medicine not found";
        }
    }
}

// Handle medicine hiding (soft delete from view)
if (isset($_POST['hide_medicine'])) {
    $medicine_id = $_POST['medicine_id'];
    if (!isset($_SESSION['hidden_medicines'])) {
        $_SESSION['hidden_medicines'] = [];
    }
    $_SESSION['hidden_medicines'][$medicine_id] = true;
    $_SESSION['sale_success_message'] = "Medicine hidden from view successfully";
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Check for and consume the session success message
if (isset($_SESSION['sale_success_message'])) {
    $success_message = $_SESSION['sale_success_message'];
    unset($_SESSION['sale_success_message']);
}


// Get all medicines
$stmt = $medicine->read();
$medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Filter out hidden medicines
$hidden_medicines = $_SESSION['hidden_medicines'] ?? [];
$medicines = array_filter($medicines, function ($med) use ($hidden_medicines) {
    return !isset($hidden_medicines[$med['id']]);
});

// Fetch Total Sales (Received Amount) AND Total Discount Given for Dashboard
$statsStmt = $db->prepare("SELECT SUM(total_price) as total_sales, SUM(discount_amount) as total_discount FROM sales");
$statsStmt->execute();
$salesStats = $statsStmt->fetch(PDO::FETCH_ASSOC);

$stats = [
    'total_sales' => $salesStats['total_sales'] ?? 0,
    'total_discount' => $salesStats['total_discount'] ?? 0,
    'total_medicines' => count($medicines)
];

// **********************************************
// FIX: Fetch Actual Received Sales per Medicine for the Inventory Table
// This ensures the table reflects sales *after* any discounts.
// **********************************************
$receivedSalesStmt = $db->prepare("
    SELECT 
        medicine_id, 
        SUM(total_price) as actual_total_sales 
    FROM sales 
    GROUP BY medicine_id
");
$receivedSalesStmt->execute();
$receivedSalesData = $receivedSalesStmt->fetchAll(PDO::FETCH_ASSOC);

$actualSalesPerMedicine = [];
foreach ($receivedSalesData as $data) {
    $actualSalesPerMedicine[$data['medicine_id']] = $data['actual_total_sales'];
}
// **********************************************


// Get low stock medicines (quantity < 10 and quantity > 0)
$lowStockMedicines = array_filter($medicines, function ($med) {
    return $med['quantity'] < 10 && $med['quantity'] > 0;
});
$lowStockCount = count($lowStockMedicines);

// Get out of stock medicines (quantity = 0)
$outOfStockMedicines = array_filter($medicines, function ($med) {
    return $med['quantity'] == 0;
});
$outOfStockCount = count($outOfStockMedicines);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chemistry Medicine Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

<body class="bg-gray-50 min-h-screen">

    <div id="toast-container" class="fixed top-5 right-5 z-50 space-y-4">
    </div>

    <nav class="bg-white shadow-md">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <i class="fas fa-pills text-primary text-2xl mr-2"></i>
                    <span class="font-bold text-xl text-gray-800">Chemistry Medicine Management</span>
                </div>
                <div class="flex space-x-8">
                    <a href="#" class="inline-flex items-center px-1 pt-1 border-b-2 border-primary text-sm font-medium text-gray-900">
                        <i class="fas fa-cash-register mr-2"></i> SELLING
                    </a>
                    <a href="./addMedicine.php" class="inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        <i class="fas fa-plus-circle mr-2"></i> ADD MEDICINE
                    </a>
                    <a href="./searchMedicine.php" class="inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        <i class="fas fa-search mr-2"></i> SEARCH MEDICINE
                    </a>
                    <a href="./recods.php" class="inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        <i class="fas fa-chart-bar mr-2"></i> RECORDS
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <?php if (isset($success_message)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4 hidden" id="php-success-alert">
                <?php echo $success_message; ?>
            </div>
            <script>
                // Show a toast when a PHP success message is present after redirect
                document.addEventListener('DOMContentLoaded', function() {
                    const successMessage = document.getElementById('php-success-alert').textContent.trim();
                    if (successMessage) {
                        showToast(successMessage, 'success');
                    }
                });
            </script>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="md:flex md:items-center md:justify-between mb-6">
            <div class="flex-1 min-w-0">
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                    Selling Dashboard
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Manage medicine sales, track inventory, and monitor profits.
                </p>
            </div>
            <div class="mt-4 flex md:mt-0 md:ml-4 space-x-3">
                <button id="sellingShortcutBtn" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-accent hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent">
                    <i class="fas fa-bolt mr-2"></i> Selling
                </button>
                <a href="export_db.php"
                    title="Export Database Now"
                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                    <i class="fas fa-download mr-2"></i> Export Day's Data
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-8">
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-green-100 rounded-md p-3">
                            <i class="fas fa-dollar-sign text-green-600 text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Sales (Received)</dt>
                                <dd class="text-lg font-medium text-gray-900">Ksh: <?php echo number_format($stats['total_sales'] ?? 0, 2); ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-red-100 rounded-md p-3">
                            <i class="fas fa-tag text-red-600 text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Discount Given</dt>
                                <dd class="text-lg font-medium text-red-600">Ksh: <?php echo number_format($stats['total_discount'] ?? 0, 2); ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 <?php echo $lowStockCount > 0 ? 'bg-yellow-100' : 'bg-green-100'; ?> rounded-md p-3">
                            <i class="fas fa-exclamation-triangle <?php echo $lowStockCount > 0 ? 'text-yellow-600' : 'text-green-600'; ?> text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Low Stock Alert</dt>
                                <dd class="text-lg font-medium <?php echo $lowStockCount > 0 ? 'text-yellow-600' : 'text-green-600'; ?>">
                                    <?php echo $lowStockCount; ?> medicine<?php echo $lowStockCount != 1 ? 's' : ''; ?>
                                </dd>
                            </dl>
                            <?php if ($lowStockCount > 0): ?>
                                <p class="text-xs text-gray-500 mt-1">Quantity below 10 units</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 <?php echo $outOfStockCount > 0 ? 'bg-red-100' : 'bg-gray-100'; ?> rounded-md p-3">
                            <i class="fas fa-times-circle <?php echo $outOfStockCount > 0 ? 'text-red-600' : 'text-gray-600'; ?> text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Out of Stock</dt>
                                <dd class="text-lg font-medium <?php echo $outOfStockCount > 0 ? 'text-red-600' : 'text-gray-600'; ?>">
                                    <?php echo $outOfStockCount; ?> medicine<?php echo $outOfStockCount != 1 ? 's' : ''; ?>
                                </dd>
                            </dl>
                            <?php if ($outOfStockCount > 0): ?>
                                <p class="text-xs text-gray-500 mt-1">Quantity is 0 units</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($lowStockCount > 0): ?>
            <div class="mb-8 bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle text-yellow-500 text-xl mr-3"></i>
                    <h3 class="text-lg font-medium text-yellow-800">Low Stock Warning</h3>
                </div>
                <p class="text-yellow-700 mt-2">The following medicines are running low (quantity below 10 units):</p>
                <div class="mt-3 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php foreach ($lowStockMedicines as $lowStockMed): ?>
                        <div class="bg-white border border-yellow-300 rounded p-3 flex justify-between items-center">
                            <div>
                                <span class="font-medium text-yellow-700"><?php echo $lowStockMed['name']; ?></span>
                                <span class="text-yellow-600 ml-2">(<?php echo $lowStockMed['quantity']; ?> left)</span>
                            </div>
                            <button class="text-primary hover:text-secondary sell-btn text-sm"
                                data-id="<?php echo $lowStockMed['id']; ?>"
                                data-name="<?php echo $lowStockMed['name']; ?>"
                                data-price="<?php echo $lowStockMed['price']; ?>"
                                data-quantity="<?php echo $lowStockMed['quantity']; ?>"
                                data-capital="<?php echo $lowStockMed['capital']; ?>"
                                data-sold="<?php echo $lowStockMed['sold']; ?>">
                                <i class="fas fa-cash-register mr-1"></i> Sell
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($outOfStockCount > 0): ?>
            <div class="mb-8 bg-red-50 border border-red-200 rounded-lg p-4">
                <div class="flex items-center">
                    <i class="fas fa-times-circle text-red-500 text-xl mr-3"></i>
                    <h3 class="text-lg font-medium text-red-800">Out of Stock</h3>
                </div>
                <p class="text-red-700 mt-2">The following medicines are completely out of stock (quantity is 0):</p>
                <div class="mt-3 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php foreach ($outOfStockMedicines as $outOfStockMed): ?>
                        <div class="bg-white border border-red-300 rounded p-3 flex justify-between items-center">
                            <div>
                                <span class="font-medium text-red-700"><?php echo $outOfStockMed['name']; ?></span>
                                <span class="text-red-600 ml-2">(Out of stock)</span>
                            </div>
                            <form method="POST" action="" class="inline">
                                <input type="hidden" name="medicine_id" value="<?php echo $outOfStockMed['id']; ?>">
                                <button type="submit" name="hide_medicine" class="text-red-600 hover:text-red-800 delete-btn"
                                    onclick="return confirm('Are you sure you want to hide this medicine from view?')">
                                    <i class="fas fa-trash-alt mr-1"></i> Hide
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="bg-white shadow overflow-hidden sm:rounded-lg">
            <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    Medicine Inventory
                </h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">
                    Current stock and sales information for all medicines.
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Medicine Name
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Capital (Fixed)
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Price Sold
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Quantity Remaining
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Stock
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Total Sales
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Profit
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200" id="medicineTableBody">
                        <?php foreach ($medicines as $medicine): ?>
                            <?php
                            // **********************************************
                            // FIX: Get the actual total sales received for this medicine (after discounts)
                            $actualTotalSales = $actualSalesPerMedicine[$medicine['id']] ?? 0;
                            // **********************************************

                            $totalCapital = $medicine['capital']; // This is the fixed capital amount

                            // Calculate initial stock safely
                            $initialStock = $medicine['quantity'] + $medicine['sold'];

                            // Profit calculation must use the actual received sales
                            $profit = $actualTotalSales - $totalCapital;

                            // Get stock information for this medicine
                            $stockInfo = $medicineStocks[$medicine['id']] ?? null;
                            $stockNumber = $stockInfo['stock_number'] ?? null;

                            // Determine color based on whether capital is recovered
                            $profitColor = $profit < 0 ? 'text-red-600' : 'text-green-600';
                            $totalColor = $actualTotalSales < $totalCapital ? 'text-red-600' : 'text-green-600';
                            $profitBg = $profit < 0 ? 'bg-red-50' : 'bg-green-50';
                            $totalBg = $actualTotalSales < $totalCapital ? 'bg-red-50' : 'bg-green-50';

                            // Format display values
                            $profitDisplay = $profit;
                            $totalDisplay = $actualTotalSales; // Use the actual received sales
                            ?>
                            <tr class="<?php echo $medicine['quantity'] < 10 && $medicine['quantity'] > 0 ? 'bg-yellow-50' : ''; ?><?php echo $medicine['quantity'] == 0 ? 'bg-red-50' : ''; ?>">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10 bg-blue-100 rounded-full flex items-center justify-center">
                                            <i class="fas fa-pills text-blue-600"></i>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900"><?php echo $medicine['name']; ?></div>
                                            <div class="text-sm text-gray-500">Fixed Capital: Ksh<?php echo number_format($medicine['capital'], 2); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">Ksh:<?php echo number_format($totalCapital, 2); ?></div>
                                    <div class="text-xs text-gray-500">Fixed Amount</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">Ksh:<?php echo number_format($medicine['price'], 2); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm <?php echo $medicine['quantity'] == 0 ? 'text-red-600 font-bold' : ($medicine['quantity'] < 10 ? 'text-yellow-600 font-bold' : 'text-gray-900'); ?>">
                                        <?php echo $medicine['quantity']; ?>
                                        <?php if ($medicine['quantity'] == 0): ?>
                                            <i class="fas fa-times-circle ml-1"></i>
                                        <?php elseif ($medicine['quantity'] < 10): ?>
                                            <i class="fas fa-exclamation-circle ml-1"></i>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">
                                        <?php if (!empty($stockNumber)): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                <?php echo $stockNumber; ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-gray-400">Pending</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        <?php if (!empty($stockNumber)): ?>
                                            Initial: <?php echo $initialStock; ?> units
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap <?php echo $totalBg; ?>">
                                    <div class="text-sm font-medium <?php echo $totalColor; ?>">
                                        Ksh<?php echo number_format($totalDisplay, 2); ?>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        From <?php echo $medicine['sold']; ?> sold |
                                        <?php echo $actualTotalSales < $totalCapital ? 'Capital not recovered' : 'Capital recovered'; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap <?php echo $profitBg; ?>">
                                    <div class="text-sm font-medium <?php echo $profitColor; ?>">
                                        Ksh<?php echo number_format($profitDisplay, 2); ?>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        <?php echo $profit < 0 ? 'Loss' : 'Profit'; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <?php if ($medicine['quantity'] > 0): ?>
                                        <button class="text-primary hover:text-secondary mr-3 sell-btn"
                                            data-id="<?php echo $medicine['id']; ?>"
                                            data-name="<?php echo $medicine['name']; ?>"
                                            data-price="<?php echo $medicine['price']; ?>"
                                            data-quantity="<?php echo $medicine['quantity']; ?>"
                                            data-capital="<?php echo $medicine['capital']; ?>"
                                            data-sold="<?php echo $medicine['sold']; ?>">
                                            <i class="fas fa-cash-register mr-1"></i> Sell
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($medicine['quantity'] == 0): ?>
                                        <form method="POST" action="" class="inline">
                                            <input type="hidden" name="medicine_id" value="<?php echo $medicine['id']; ?>">
                                            <button type="submit" name="hide_medicine" class="text-red-600 hover:text-red-800 delete-btn"
                                                onclick="return confirm('Are you sure you want to hide this medicine from view?')">
                                                <i class="fas fa-trash-alt mr-1"></i> Hide
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Main Sell Modal -->
    <div id="sellModal" class="fixed z-10 inset-0 overflow-y-auto hidden">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <form method="POST" action="">
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-green-100 sm:mx-0 sm:h-10 sm:w-10">
                                <i class="fas fa-cash-register text-green-600"></i>
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                <h3 class="text-lg leading-6 font-medium text-gray-900" id="modalTitle">
                                    Sell Medicine
                                </h3>
                                <div class="mt-4">
                                    <div class="mb-4">
                                        <label for="medicineSelect" class="block text-sm font-medium text-gray-700">Select Medicine</label>
                                        <select id="medicineSelect" name="medicine_id" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary">
                                            <?php foreach ($medicines as $med): ?>
                                                <?php if ($med['quantity'] > 0): ?>
                                                    <option value="<?php echo $med['id']; ?>"
                                                        data-price="<?php echo $med['price']; ?>"
                                                        data-quantity="<?php echo $med['quantity']; ?>"
                                                        data-capital="<?php echo $med['capital']; ?>"
                                                        data-sold="<?php echo $med['sold']; ?>">
                                                        <?php echo $med['name']; ?> (Available: <?php echo $med['quantity']; ?>)
                                                    </option>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-4">
                                        <label for="quantity" class="block text-sm font-medium text-gray-700">Quantity to Sell</label>
                                        <input type="number" id="quantity" name="quantity" min="1" value="1" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary">
                                    </div>

                                    <div class="mb-4 border border-gray-200 rounded-lg p-4 bg-gray-50">
                                        <div class="flex items-center mb-3">
                                            <input type="checkbox" id="applyDiscount" name="apply_discount" class="h-4 w-4 text-primary focus:ring-primary border-gray-300 rounded">
                                            <label for="applyDiscount" class="ml-2 block text-sm font-medium text-gray-700">Apply Discount</label>
                                        </div>
                                        <div id="discountFields" class="hidden">
                                            <label for="discountAmount" class="block text-sm font-medium text-gray-700">Discount Amount (Ksh)</label>
                                            <input type="number" id="discountAmount" name="discount_amount" min="0" step="0.01" value="0" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary">
                                            <p class="text-xs text-gray-500 mt-1">Enter the total discount amount to subtract from total price</p>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <p class="text-sm text-gray-500">Available: <span id="availableQuantity" class="font-medium">0</span></p>
                                        <p class="text-sm text-gray-500">Price per unit: Ksh<span id="pricePerUnit" class="font-medium">0.00</span></p>
                                        <p class="text-sm text-gray-500">Fixed Capital (Initial Lot): Ksh<span id="capitalTotal" class="font-medium">0.00</span></p>
                                        <p class="text-sm text-gray-500 mt-2">Original Total: Ksh<span id="totalPrice" class="font-medium">0.00</span></p>
                                        <p class="text-sm text-gray-500">Discounted Price Per Unit: Ksh<span id="discountedPricePerUnit" class="font-medium text-blue-600">0.00</span></p>
                                        <p class="text-sm text-gray-500" id="discountDisplay">Discount: Ksh<span id="discountValue" class="font-medium text-red-600">0.00</span></p>
                                        <p class="text-sm text-gray-500 font-bold">Amount to Add to Sales: Ksh<span id="finalAmount" class="font-medium text-green-600">0.00</span></p>
                                        <div id="capitalInfo"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="submit" name="sell_medicine" id="confirmSellBtn" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-primary text-base font-medium text-white hover:bg-secondary focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary sm:ml-3 sm:w-auto sm:text-sm">
                            Confirm Sale
                        </button>
                        <button type="button" id="cancelSellBtn" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Selling Shortcut Modal -->
    <div id="sellingShortcutModal" class="fixed z-20 inset-0 overflow-y-auto hidden">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <form method="POST" action="" id="sellingShortcutForm">
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-accent sm:mx-0 sm:h-10 sm:w-10">
                                <i class="fas fa-bolt text-white"></i>
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                <h3 class="text-lg leading-6 font-medium text-gray-900">
                                    Quick Selling
                                </h3>
                                <div class="mt-4">
                                    <div class="mb-4">
                                        <label for="searchMedicine" class="block text-sm font-medium text-gray-700">Search Medicine</label>
                                        <input type="text" id="searchMedicine" placeholder="Type medicine name..." class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary">
                                        <div id="searchResults" class="mt-2 max-h-40 overflow-y-auto border border-gray-200 rounded-md hidden"></div>
                                    </div>

                                    <div id="medicineDetails" class="hidden">
                                        <div class="mb-4 p-4 bg-blue-50 rounded-lg">
                                            <h4 class="font-medium text-gray-900" id="selectedMedicineName"></h4>
                                            <div class="grid grid-cols-2 gap-2 mt-2 text-sm">
                                                <div>Price: <span id="selectedMedicinePrice" class="font-medium"></span></div>
                                                <div>Available: <span id="selectedMedicineQuantity" class="font-medium"></span></div>
                                                <div>Capital: <span id="selectedMedicineCapital" class="font-medium"></span></div>
                                                <div>Sold: <span id="selectedMedicineSold" class="font-medium"></span></div>
                                            </div>
                                        </div>

                                        <div class="mb-4">
                                            <label for="shortcutQuantity" class="block text-sm font-medium text-gray-700">Quantity to Sell</label>
                                            <input type="number" id="shortcutQuantity" name="quantity" min="1" value="1" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary">
                                        </div>

                                        <div class="mb-4 border border-gray-200 rounded-lg p-4 bg-gray-50">
                                            <div class="flex items-center mb-3">
                                                <input type="checkbox" id="shortcutApplyDiscount" name="apply_discount" class="h-4 w-4 text-primary focus:ring-primary border-gray-300 rounded">
                                                <label for="shortcutApplyDiscount" class="ml-2 block text-sm font-medium text-gray-700">Apply Discount</label>
                                            </div>
                                            <div id="shortcutDiscountFields" class="hidden">
                                                <label for="shortcutDiscountAmount" class="block text-sm font-medium text-gray-700">Discount Amount (Ksh)</label>
                                                <input type="number" id="shortcutDiscountAmount" name="discount_amount" min="0" step="0.01" value="0" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary">
                                                <p class="text-xs text-gray-500 mt-1">Enter the total discount amount to subtract from total price</p>
                                            </div>
                                        </div>

                                        <div class="mb-4">
                                            <p class="text-sm text-gray-500">Original Total: Ksh<span id="shortcutTotalPrice" class="font-medium">0.00</span></p>
                                            <p class="text-sm text-gray-500" id="shortcutDiscountDisplay">Discount: Ksh<span id="shortcutDiscountValue" class="font-medium text-red-600">0.00</span></p>
                                            <p class="text-sm text-gray-500 font-bold">Amount to Add to Sales: Ksh<span id="shortcutFinalAmount" class="font-medium text-green-600">0.00</span></p>
                                            <div id="shortcutCapitalInfo"></div>
                                        </div>

                                        <input type="hidden" id="selectedMedicineId" name="medicine_id" value="">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="submit" name="sell_from_search" id="confirmShortcutSellBtn" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-accent text-base font-medium text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                            Confirm Sale
                        </button>
                        <button type="button" id="cancelShortcutSellBtn" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // DOM elements
        const medicineTableBody = document.getElementById('medicineTableBody');
        const sellModal = document.getElementById('sellModal');
        const medicineSelect = document.getElementById('medicineSelect');
        const quantityInput = document.getElementById('quantity');
        const availableQuantitySpan = document.getElementById('availableQuantity');
        const pricePerUnitSpan = document.getElementById('pricePerUnit');
        const capitalTotalSpan = document.getElementById('capitalTotal');
        const totalPriceSpan = document.getElementById('totalPrice');
        const discountedPricePerUnitSpan = document.getElementById('discountedPricePerUnit');
        const discountValueSpan = document.getElementById('discountValue');
        const finalAmountSpan = document.getElementById('finalAmount');
        const discountDisplay = document.getElementById('discountDisplay');
        const capitalInfoDiv = document.getElementById('capitalInfo');
        const sellMedicineBtn = document.getElementById('sellMedicineBtn');
        const confirmSellBtn = document.getElementById('confirmSellBtn');
        const cancelSellBtn = document.getElementById('cancelSellBtn');
        const toastContainer = document.getElementById('toast-container');

        // Discount elements
        const applyDiscountCheckbox = document.getElementById('applyDiscount');
        const discountFields = document.getElementById('discountFields');
        const discountAmountInput = document.getElementById('discountAmount');

        // Selling Shortcut Modal elements
        const sellingShortcutBtn = document.getElementById('sellingShortcutBtn');
        const sellingShortcutModal = document.getElementById('sellingShortcutModal');
        const searchMedicineInput = document.getElementById('searchMedicine');
        const searchResultsDiv = document.getElementById('searchResults');
        const medicineDetailsDiv = document.getElementById('medicineDetails');
        const selectedMedicineName = document.getElementById('selectedMedicineName');
        const selectedMedicinePrice = document.getElementById('selectedMedicinePrice');
        const selectedMedicineQuantity = document.getElementById('selectedMedicineQuantity');
        const selectedMedicineCapital = document.getElementById('selectedMedicineCapital');
        const selectedMedicineSold = document.getElementById('selectedMedicineSold');
        const selectedMedicineId = document.getElementById('selectedMedicineId');
        const shortcutQuantity = document.getElementById('shortcutQuantity');
        const shortcutTotalPrice = document.getElementById('shortcutTotalPrice');
        const shortcutDiscountValue = document.getElementById('shortcutDiscountValue');
        const shortcutFinalAmount = document.getElementById('shortcutFinalAmount');
        const shortcutDiscountDisplay = document.getElementById('shortcutDiscountDisplay');
        const shortcutCapitalInfo = document.getElementById('shortcutCapitalInfo');
        const shortcutApplyDiscount = document.getElementById('shortcutApplyDiscount');
        const shortcutDiscountFields = document.getElementById('shortcutDiscountFields');
        const shortcutDiscountAmount = document.getElementById('shortcutDiscountAmount');
        const confirmShortcutSellBtn = document.getElementById('confirmShortcutSellBtn');
        const cancelShortcutSellBtn = document.getElementById('cancelShortcutSellBtn');

        // Medicine data for search
        const medicinesData = <?php echo json_encode($medicines); ?>;

        /**
         * Function to create and show a toast notification.
         * @param {string} message The message to display.
         * @param {string} type 'success' or 'error'.
         */
        function showToast(message, type = 'success') {
            // Determine styles
            const isSuccess = type === 'success';
            const bgColor = isSuccess ? 'bg-green-500' : 'bg-red-500';
            const icon = isSuccess ? '<i class="fas fa-check-circle text-white mr-2"></i>' : '<i class="fas fa-times-circle text-white mr-2"></i>';

            // Create toast element
            const toast = document.createElement('div');
            toast.className = `max-w-xs ${bgColor} text-white text-sm font-medium rounded-lg shadow-lg pointer-events-auto ring-1 ring-black ring-opacity-5 overflow-hidden transform translate-x-0 transition-all duration-300 ease-in-out opacity-0`;
            toast.role = 'alert';
            toast.innerHTML = `
                <div class="p-4 flex items-center">
                    ${icon}
                    <span>${message}</span>
                    <button type="button" class="ml-auto flex-shrink-0 text-white opacity-75 hover:opacity-100 focus:outline-none" onclick="this.closest('.max-w-xs').remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;

            // Append to container and trigger show animation
            toastContainer.appendChild(toast);
            setTimeout(() => {
                toast.classList.remove('opacity-0');
            }, 10); // Small delay to allow reflow for transition

            // Auto-hide after 5 seconds
            setTimeout(() => {
                toast.classList.add('opacity-0');
                // Remove element after transition completes (0.3s)
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, 5000);
        }

        // Initialize the page
        document.addEventListener('DOMContentLoaded', function() {
            // Check if there are medicines in the select and update initial details
            if (medicineSelect.options.length > 0) {
                updateSaleDetails();
            } else {
                // Clear all display spans if no medicines are available for sale
                availableQuantitySpan.textContent = '0';
                pricePerUnitSpan.textContent = '0.00';
                capitalTotalSpan.textContent = '0.00';
                totalPriceSpan.textContent = '0.00';
                finalAmountSpan.textContent = '0.00';
                discountValueSpan.textContent = '0.00';
                discountedPricePerUnitSpan.textContent = '0.00';
                capitalInfoDiv.innerHTML = '<p class="text-sm text-red-500">No stock available for sale.</p>';
                confirmSellBtn.disabled = true;
                confirmSellBtn.classList.add('opacity-50', 'cursor-not-allowed');
            }

            // Event listeners
            if (sellMedicineBtn) {
                sellMedicineBtn.addEventListener('click', () => openSellModal());
            }

            cancelSellBtn.addEventListener('click', closeSellModal);
            medicineSelect.addEventListener('change', updateSaleDetails);
            quantityInput.addEventListener('input', updateSaleDetails);

            // Discount event listeners
            applyDiscountCheckbox.addEventListener('change', toggleDiscountFields);
            discountAmountInput.addEventListener('input', updateSaleDetails);

            // Add event listeners to sell buttons in the table and low stock section
            document.querySelectorAll('.sell-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const medicineId = this.getAttribute('data-id');
                    openSellModal(medicineId);
                });
            });

            // Selling Shortcut event listeners
            sellingShortcutBtn.addEventListener('click', openSellingShortcutModal);
            cancelShortcutSellBtn.addEventListener('click', closeSellingShortcutModal);
            searchMedicineInput.addEventListener('input', handleMedicineSearch);
            shortcutQuantity.addEventListener('input', updateShortcutSaleDetails);
            shortcutApplyDiscount.addEventListener('change', toggleShortcutDiscountFields);
            shortcutDiscountAmount.addEventListener('input', updateShortcutSaleDetails);
        });

        // Toggle discount fields visibility
        function toggleDiscountFields() {
            if (applyDiscountCheckbox.checked) {
                discountFields.classList.remove('hidden');
                discountDisplay.classList.remove('hidden');
            } else {
                discountFields.classList.add('hidden');
                discountDisplay.classList.add('hidden');
                discountAmountInput.value = 0;
            }
            updateSaleDetails();
        }

        // Toggle shortcut discount fields visibility
        function toggleShortcutDiscountFields() {
            if (shortcutApplyDiscount.checked) {
                shortcutDiscountFields.classList.remove('hidden');
                shortcutDiscountDisplay.classList.remove('hidden');
            } else {
                shortcutDiscountFields.classList.add('hidden');
                shortcutDiscountDisplay.classList.add('hidden');
                shortcutDiscountAmount.value = 0;
            }
            updateShortcutSaleDetails();
        }

        // Open the sell modal
        function openSellModal(medicineId = null) {
            if (medicineId) {
                // Select the correct medicine in the dropdown
                medicineSelect.value = medicineId;
                // Set quantity to 1 by default when opening from a specific row
                quantityInput.value = 1;
            }

            // Reset discount fields
            applyDiscountCheckbox.checked = false;
            discountAmountInput.value = 0;
            toggleDiscountFields();

            updateSaleDetails();
            sellModal.classList.remove('hidden');
        }

        // Close the sell modal
        function closeSellModal() {
            sellModal.classList.add('hidden');
        }

        // Open the selling shortcut modal
        function openSellingShortcutModal() {
            sellingShortcutModal.classList.remove('hidden');
            searchMedicineInput.focus();
            // Clear previous selections
            clearShortcutSelection();
        }

        // Close the selling shortcut modal
        function closeSellingShortcutModal() {
            sellingShortcutModal.classList.add('hidden');
            clearShortcutSelection();
        }

        // Clear shortcut selection
        function clearShortcutSelection() {
            searchMedicineInput.value = '';
            searchResultsDiv.classList.add('hidden');
            medicineDetailsDiv.classList.add('hidden');
            selectedMedicineId.value = '';
            confirmShortcutSellBtn.disabled = true;
            shortcutQuantity.value = 1;
            shortcutApplyDiscount.checked = false;
            shortcutDiscountAmount.value = 0;
            toggleShortcutDiscountFields();
        }

        // Handle medicine search
        function handleMedicineSearch() {
            const searchTerm = searchMedicineInput.value.toLowerCase().trim();

            if (searchTerm.length < 2) {
                searchResultsDiv.classList.add('hidden');
                return;
            }

            const filteredMedicines = medicinesData.filter(medicine =>
                medicine.name.toLowerCase().includes(searchTerm) && medicine.quantity > 0
            );

            if (filteredMedicines.length === 0) {
                searchResultsDiv.innerHTML = '<div class="p-2 text-gray-500">No medicines found</div>';
                searchResultsDiv.classList.remove('hidden');
                return;
            }

            searchResultsDiv.innerHTML = filteredMedicines.map(medicine => `
                <div class="p-2 border-b border-gray-100 hover:bg-gray-50 cursor-pointer" 
                     data-id="${medicine.id}"
                     data-name="${medicine.name}"
                     data-price="${medicine.price}"
                     data-quantity="${medicine.quantity}"
                     data-capital="${medicine.capital}"
                     data-sold="${medicine.sold}">
                    <div class="font-medium">${medicine.name}</div>
                    <div class="text-sm text-gray-500">Price: Ksh${parseFloat(medicine.price).toFixed(2)} | Available: ${medicine.quantity}</div>
                </div>
            `).join('');

            searchResultsDiv.classList.remove('hidden');

            // Add click event to search results
            searchResultsDiv.querySelectorAll('div[data-id]').forEach(item => {
                item.addEventListener('click', function() {
                    selectMedicineFromSearch(
                        this.getAttribute('data-id'),
                        this.getAttribute('data-name'),
                        this.getAttribute('data-price'),
                        this.getAttribute('data-quantity'),
                        this.getAttribute('data-capital'),
                        this.getAttribute('data-sold')
                    );
                });
            });
        }

        // Select medicine from search results
        function selectMedicineFromSearch(id, name, price, quantity, capital, sold) {
            selectedMedicineId.value = id;
            selectedMedicineName.textContent = name;
            selectedMedicinePrice.textContent = parseFloat(price).toFixed(2);
            selectedMedicineQuantity.textContent = quantity;
            selectedMedicineCapital.textContent = parseFloat(capital).toFixed(2);
            selectedMedicineSold.textContent = sold;

            searchResultsDiv.classList.add('hidden');
            medicineDetailsDiv.classList.remove('hidden');
            confirmShortcutSellBtn.disabled = false;

            updateShortcutSaleDetails();
        }

        // Update shortcut sale details
        function updateShortcutSaleDetails() {
            if (!selectedMedicineId.value) return;

            const price = parseFloat(selectedMedicinePrice.textContent);
            const capitalTotal = parseFloat(selectedMedicineCapital.textContent);
            const availableQuantity = parseInt(selectedMedicineQuantity.textContent);
            const soldQuantity = parseInt(selectedMedicineSold.textContent) || 0;

            // Calculate initial stock safely
            const initialStockQuantity = availableQuantity + soldQuantity;

            let quantity = parseInt(shortcutQuantity.value) || 0;
            if (quantity < 0) quantity = 0; // Prevent negative input
            shortcutQuantity.value = quantity; // Update input to a non-negative value

            const totalPrice = quantity * price;

            // Calculate discount and final amount (amount to add to sales)
            const discountAmount = shortcutApplyDiscount.checked ? parseFloat(shortcutDiscountAmount.value) || 0 : 0;
            const finalAmount = Math.max(0, totalPrice - discountAmount); // This is what gets added to total sales

            shortcutTotalPrice.textContent = totalPrice.toFixed(2);
            shortcutDiscountValue.textContent = discountAmount.toFixed(2);
            shortcutFinalAmount.textContent = finalAmount.toFixed(2);

            // Calculate profit with safe division
            const costPerUnit = initialStockQuantity > 0 ? capitalTotal / initialStockQuantity : 0;

            // Profit is calculated based on actual amount added to sales (after discount)
            const profit = finalAmount - (quantity * costPerUnit);

            // Update capital and profit information
            const profitTextColor = profit < 0 ? 'text-red-600' : 'text-green-600';
            const profitBgColor = profit < 0 ? 'bg-red-50 border border-red-200' : 'bg-green-50 border border-green-200';

            shortcutCapitalInfo.innerHTML = `
                <div class="mt-2 p-2 ${profitBgColor} rounded">
                    <p class="text-sm text-gray-700">Cost per unit: Ksh<span class="font-medium">${costPerUnit.toFixed(2)}</span></p>
                    <p class="text-sm ${profitTextColor} font-medium mt-1">
                        Total ${profit < 0 ? 'Loss' : 'Profit'}: Ksh${Math.abs(profit).toFixed(2)}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        This profit calculation uses the fixed capital divided by the initial stock quantity (${initialStockQuantity}).
                    </p>
                </div>
            `;

            // Validate quantity
            if (quantity > availableQuantity || quantity <= 0) {
                shortcutQuantity.classList.add('border-red-500');
                confirmShortcutSellBtn.disabled = true;
                confirmShortcutSellBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                shortcutQuantity.classList.remove('border-red-500');
                confirmShortcutSellBtn.disabled = false;
                confirmShortcutSellBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }

            // Validate discount amount
            if (shortcutApplyDiscount.checked && discountAmount > totalPrice) {
                shortcutDiscountAmount.classList.add('border-red-500');
                confirmShortcutSellBtn.disabled = true;
                confirmShortcutSellBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                shortcutDiscountAmount.classList.remove('border-red-500');
            }
        }

        // Update sale details based on selected medicine and quantity
        function updateSaleDetails() {
            const selectedOption = medicineSelect.options[medicineSelect.selectedIndex];

            if (!selectedOption) {
                availableQuantitySpan.textContent = '0';
                pricePerUnitSpan.textContent = '0.00';
                capitalTotalSpan.textContent = '0.00';
                totalPriceSpan.textContent = '0.00';
                finalAmountSpan.textContent = '0.00';
                discountValueSpan.textContent = '0.00';
                discountedPricePerUnitSpan.textContent = '0.00';
                confirmSellBtn.disabled = true;
                confirmSellBtn.classList.add('opacity-50', 'cursor-not-allowed');
                return;
            }

            const price = parseFloat(selectedOption.getAttribute('data-price'));
            const capitalTotal = parseFloat(selectedOption.getAttribute('data-capital'));
            const availableQuantity = parseInt(selectedOption.getAttribute('data-quantity'));
            const soldQuantity = parseInt(selectedOption.getAttribute('data-sold')) || 0;

            // Calculate initial stock safely
            const initialStockQuantity = availableQuantity + soldQuantity;

            availableQuantitySpan.textContent = availableQuantity;
            pricePerUnitSpan.textContent = price.toFixed(2);
            capitalTotalSpan.textContent = capitalTotal.toFixed(2);

            let quantity = parseInt(quantityInput.value) || 0;
            if (quantity < 0) quantity = 0; // Prevent negative input
            quantityInput.value = quantity; // Update input to a non-negative value

            const totalPrice = quantity * price;

            // Calculate discount and final amount (amount to add to sales)
            const discountAmount = applyDiscountCheckbox.checked ? parseFloat(discountAmountInput.value) || 0 : 0;
            const finalAmount = Math.max(0, totalPrice - discountAmount); // This is what gets added to total sales

            // Calculate the final discounted price per unit for display
            const discountedPricePerUnit = quantity > 0 ? (finalAmount / quantity) : price;

            totalPriceSpan.textContent = totalPrice.toFixed(2);
            discountValueSpan.textContent = discountAmount.toFixed(2);
            finalAmountSpan.textContent = finalAmount.toFixed(2);
            discountedPricePerUnitSpan.textContent = discountedPricePerUnit.toFixed(2);

            // Calculate profit with safe division
            const costPerUnit = initialStockQuantity > 0 ? capitalTotal / initialStockQuantity : 0;

            // Profit is calculated based on actual amount added to sales (after discount)
            const profit = finalAmount - (quantity * costPerUnit);

            // Update capital and profit information
            const profitTextColor = profit < 0 ? 'text-red-600' : 'text-green-600';
            const profitBgColor = profit < 0 ? 'bg-red-50 border border-red-200' : 'bg-green-50 border border-green-200';

            capitalInfoDiv.innerHTML = `
                <div class="mt-2 p-2 ${profitBgColor} rounded">
                    <p class="text-sm text-gray-700">Cost per unit: Ksh<span class="font-medium">${costPerUnit.toFixed(2)}</span></p>
                    <p class="text-sm ${profitTextColor} font-medium mt-1">
                        Total ${profit < 0 ? 'Loss' : 'Profit'}: Ksh${Math.abs(profit).toFixed(2)}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        This profit calculation uses the fixed capital divided by the initial stock quantity (${initialStockQuantity}).
                    </p>
                </div>
            `;

            // Validate quantity
            if (quantity > availableQuantity || quantity <= 0) {
                quantityInput.classList.add('border-red-500');
                confirmSellBtn.disabled = true;
                confirmSellBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                quantityInput.classList.remove('border-red-500');
                confirmSellBtn.disabled = false;
                confirmSellBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }

            // Validate discount amount
            if (applyDiscountCheckbox.checked && discountAmount > totalPrice) {
                discountAmountInput.classList.add('border-red-500');
                confirmSellBtn.disabled = true;
                confirmSellBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                discountAmountInput.classList.remove('border-red-500');
            }
        }
    </script>
</body>

</html>