<?php
// Include database and models
include_once __DIR__ . '/config/database.php';
include_once __DIR__ . '/models/Medicine.php';

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Initialize medicine object
$medicine = new Medicine($db);

// Initialize variables
$success_message = '';
$error_message = '';

// Get all medicine names for dropdown FROM THE medicine TABLE
try {
    $medicine_query = "SELECT id, name, created_at FROM medicine ORDER BY name ASC";
    $medicine_stmt = $db->prepare($medicine_query);
    $medicine_stmt->execute();
    $medicine_names = $medicine_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error fetching medicine names: " . $e->getMessage();
    $medicine_names = [];
}

// Handle form submission
if ($_POST) {
    // Handle adding new medicine name - INSERT INTO medicine TABLE
    if (isset($_POST['add_medicine_name'])) {
        $new_medicine_name = trim($_POST['new_medicine_name']);

        if (!empty($new_medicine_name)) {
            // Check if medicine name already exists in medicine table
            $check_query = "SELECT id FROM medicine WHERE name = :name";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->bindParam(':name', $new_medicine_name);
            $check_stmt->execute();

            if ($check_stmt->rowCount() == 0) {
                // Insert into medicine table
                $insert_query = "INSERT INTO medicine (name, created_at) VALUES (:name, NOW())";
                $insert_stmt = $db->prepare($insert_query);
                $insert_stmt->bindParam(':name', $new_medicine_name);

                if ($insert_stmt->execute()) {
                    $success_message = "Medicine name '$new_medicine_name' added successfully to medicine table!";
                    // Refresh medicine names list
                    $medicine_stmt = $db->prepare($medicine_query);
                    $medicine_stmt->execute();
                    $medicine_names = $medicine_stmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $error_message = "Unable to add medicine name. Please try again.";
                }
            } else {
                $error_message = "Medicine name '$new_medicine_name' already exists in medicine table!";
            }
        } else {
            $error_message = "Please enter a medicine name!";
        }
    }

    // Handle adding medicine with details - THIS GOES TO medicines TABLE AS BEFORE
    if (isset($_POST['add_medicine'])) {
        // Set medicine properties from form data
        $medicine->name = $_POST['medicineName'];
        $medicine->capital = $_POST['capitalPrice'];
        $medicine->price = $_POST['sellingPrice'];
        $medicine->quantity = $_POST['quantity'];
        $medicine->expiry_date = !empty($_POST['expiryDate']) ? $_POST['expiryDate'] : null;

        // Validate that quantity is greater than zero
        if ($medicine->quantity <= 0) {
            $error_message = "Quantity must be greater than zero!";
        } else {
            // Calculate total revenue for validation
            $total_revenue = $medicine->price * $medicine->quantity;

            // Validate that total revenue is higher than capital cost
            if ($total_revenue <= $medicine->capital) {
                $error_message = "Total revenue must be higher than capital cost to make a profit!<br>Total revenue: $" . number_format($total_revenue, 2);
            } else if ($medicine->price <= 0) {
                $error_message = "Selling price must be greater than zero!";
            } else if ($medicine->capital <= 0) {
                $error_message = "Capital cost must be greater than zero!";
            } else {
                // Create the medicine in medicines table
                if ($medicine->create()) {
                    $success_message = "Medicine added successfully to inventory!";

                    // Reset form
                    $_POST = array();
                } else {
                    $error_message = "Unable to add medicine. Please try again.";
                }
            }
        }
    }
}

// Get recently added medicines with stock information
$recent_query = "SELECT m.*, m.stock_quantity as initial_quantity 
                 FROM medicines m 
                 ORDER BY m.created_at DESC 
                 LIMIT 5";
$recent_stmt = $db->prepare($recent_query);
$recent_stmt->execute();
$recent_medicines = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chemistry Medicine Management - Add Medicine</title>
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
                    <a href="#" class="inline-flex items-center px-1 pt-1 border-b-2 border-primary text-sm font-medium text-gray-900">
                        <i class="fas fa-plus-circle mr-2"></i> ADD MEDICINE
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <div class="md:flex md:items-center md:justify-between mb-6">
            <div class="flex-1 min-w-0">
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                    Add New Medicine
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Add new medicines to your inventory with all necessary details.
                </p>
            </div>
        </div>

        <?php if ($success_message): ?>
            <div id="successMessage" class="rounded-md bg-green-50 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check-circle h-5 w-5 text-green-400"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-green-800"><?php echo $success_message; ?></h3>
                        <div class="mt-2 text-sm text-green-700">
                            <p>The medicine has been added successfully.</p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="rounded-md bg-red-50 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-circle h-5 w-5 text-red-400"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-red-800">Error</h3>
                        <div class="mt-2 text-sm text-red-700">
                            <p><?php echo $error_message; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="bg-white shadow overflow-hidden sm:rounded-lg mb-6">
            <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    Add Medicine Name to Medicine Table
                </h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">
                    Add a new medicine name to the medicine table (used for dropdown selection).
                </p>
            </div>
            <div class="px-4 py-5 sm:p-6">
                <form method="POST" action="" class="flex gap-4">
                    <div class="flex-grow">
                        <input type="text" name="new_medicine_name" id="new_medicine_name"
                            class="focus:ring-primary focus:border-primary  py-2 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md"
                            placeholder="Enter new medicine name">
                    </div>
                    <button type="submit" name="add_medicine_name"
                        class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-accent hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent">
                        <i class="fas fa-plus mr-2"></i> Add Name to Medicine Table
                    </button>
                </form>
                <p class="mt-2 text-xs text-gray-500">
                    This will add the medicine name to the <code>medicine</code> table with just ID, name, and creation date.
                </p>
            </div>
        </div>

        <div class="bg-white shadow overflow-hidden sm:rounded-lg">
            <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    Medicine Information
                </h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">
                    Enter the details of the medicine you want to add to your inventory (goes to medicines table).
                </p>
            </div>
            <div class="px-4 py-5 sm:p-6">
                <form id="addMedicineForm" method="POST" action="">
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <label for="medicineName" class="block text-sm font-medium text-gray-700">Medicine Name *</label>
                            <select name="medicineName" id="medicineName" required
                                class="mt-1 py-2 focus:ring-primary focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                                <option value="">Select a medicine</option>
                                <?php if (count($medicine_names) > 0): ?>
                                    <?php foreach ($medicine_names as $med): ?>
                                        <option value="<?php echo htmlspecialchars($med['name']); ?>"
                                            <?php echo (isset($_POST['medicineName']) && $_POST['medicineName'] == $med['name']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($med['name']); ?> (ID: <?php echo $med['id']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="" disabled>No medicines found in database</option>
                                <?php endif; ?>
                            </select>
                            <p class="mt-1 text-xs text-gray-500">
                                Select from <?php echo count($medicine_names); ?> medicines in the medicine table
                                <?php if (count($medicine_names) > 0): ?>
                                    - Showing: <?php echo implode(', ', array_slice(array_column($medicine_names, 'name'), 0, 3)); ?><?php echo count($medicine_names) > 3 ? '...' : ''; ?>
                                <?php endif; ?>
                            </p>
                        </div>

                        <div>
                            <label for="capitalPrice" class="block text-sm font-medium text-gray-700">Total Capital Cost *</label>
                            <div class="mt-1 relative rounded-md shadow-sm">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <span class="text-gray-500 sm:text-sm">Ksh:</span>
                                </div>
                                <input type="number" name="capitalPrice" id="capitalPrice" step="0.01" min="0.01" required
                                    value="<?php echo isset($_POST['capitalPrice']) ? htmlspecialchars($_POST['capitalPrice']) : ''; ?>"
                                    class="focus:ring-primary py-2 focus:border-primary block w-full pl-14 pr-12 sm:text-sm border-gray-300 rounded-md"
                                    placeholder="0.00">
                            </div>
                            <p class="mt-1 text-xs text-gray-500">Total fixed cost of purchasing the entire batch/package</p>
                        </div>

                        <div>
                            <label for="sellingPrice" class="block text-sm font-medium text-gray-700">Selling Price (per unit) *</label>
                            <div class="mt-1 relative rounded-md shadow-sm">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <span class="text-gray-500 sm:text-sm">Ksh:</span>
                                </div>
                                <input type="number" name="sellingPrice" id="sellingPrice" step="0.01" min="0.01" required
                                    value="<?php echo isset($_POST['sellingPrice']) ? htmlspecialchars($_POST['sellingPrice']) : ''; ?>"
                                    class="focus:ring-primary py-2 focus:border-primary block w-full pl-14 pr-12 sm:text-sm border-gray-300 rounded-md"
                                    placeholder="0.00">
                            </div>

                            <p class="mt-1 text-xs text-gray-500">Price for selling one unit (tablet, capsule, etc.)</p>
                            <p class="mt-1 text-xs text-green-600" id="profitPerUnitDisplay">
                                Selling price per unit: Ksh0.00
                            </p>
                        </div>

                        <div>
                            <label for="quantity" class="block text-sm font-medium text-gray-700">Quantity (Units) *</label>
                            <input type="number" name="quantity" id="quantity" min="1" required
                                value="<?php echo isset($_POST['quantity']) ? htmlspecialchars($_POST['quantity']) : ''; ?>"
                                class="mt-1 focus:ring-primary py-2 focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                            <p class="mt-1 text-xs text-gray-500">Total number of units in the batch/package</p>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="expiryDate" class="block text-sm font-medium text-gray-700">Expiry Date</label>
                            <input type="date" name="expiryDate" id="expiryDate" required
                                value="<?php echo isset($_POST['expiryDate']) ? htmlspecialchars($_POST['expiryDate']) : ''; ?>"
                                class="mt-1 focus:ring-primary py-2 focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                        </div>

                        <div class="sm:col-span-2 bg-blue-50 p-4 rounded-lg">
                            <h4 class="text-sm font-medium text-blue-900 mb-2">Financial Summary</h4>
                            <div class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <span class="text-blue-700">Total Investment:</span>
                                    <span id="totalInvestment" class="font-medium">Ksh0.00</span>
                                </div>
                                <div>
                                    <span class="text-blue-700">Potential Revenue:</span>
                                    <span id="potentialRevenue" class="font-medium">Ksh0.00</span>
                                </div>
                                <div>
                                    <span class="text-blue-700">Total Profit Potential:</span>
                                    <span id="totalProfit" class="font-medium text-green-600">Ksh0.00</span>
                                </div>
                                <div>
                                    <span class="text-blue-700">Profit Margin:</span>
                                    <span id="profitMargin" class="font-medium">0%</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 flex justify-end">
                        <button type="button" id="resetFormBtn" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                            Reset Form
                        </button>
                        <button type="submit" name="add_medicine" id="submitBtn" class="ml-3 inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-primary hover:bg-secondary focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                            <i class="fas fa-plus-circle mr-2"></i> Add Medicine to Inventory
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Display current medicine table contents for debugging -->
        <div class="mt-8 bg-white shadow overflow-hidden sm:rounded-lg">
            <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    Current Medicine Table Contents
                </h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">
                    Showing all medicines from the medicine table (for verification)
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Medicine Name</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created At</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (count($medicine_names) > 0): ?>
                            <?php foreach ($medicine_names as $med): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $med['id']; ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($med['name']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo $med['created_at']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">No medicines found in medicine table</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-8 bg-white shadow overflow-hidden sm:rounded-lg">
            <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    Recently Added Medicines (Inventory)
                </h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">
                    List of medicines recently added to the inventory (medicines table).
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
                                Capital
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Sell Price
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Current Stock
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Initial Quantity
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Expiry Date
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Sold
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200" id="recentlyAddedTable">
                        <?php if (count($recent_medicines) > 0): ?>
                            <?php foreach ($recent_medicines as $medicine_item): ?>
                                <?php
                                // Format expiry date if available
                                $expiryDisplay = 'N/A';
                                $rowClass = '';
                                if ($medicine_item['expiry_date']) {
                                    $expiryDate = new DateTime($medicine_item['expiry_date']);
                                    $expiryDisplay = $expiryDate->format('M d, Y');

                                    // Check if medicine is expired or nearing expiry
                                    $today = new DateTime();
                                    $interval = $today->diff($expiryDate);
                                    $daysDiff = $interval->format('%r%a');

                                    if ($daysDiff < 0) {
                                        $rowClass = 'bg-red-50';
                                    } else if ($daysDiff < 30) {
                                        $rowClass = 'bg-yellow-50';
                                    }
                                }

                                // In the 'medicines' table, 'quantity' is the current stock.
                                // We are using 'stock_quantity' for the initial quantity.
                                $current_stock = $medicine_item['quantity'];
                                $initial_quantity = $medicine_item['initial_quantity'];
                                ?>
                                <tr class="<?php echo $rowClass; ?>">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10 bg-blue-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-pills text-blue-600"></i>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($medicine_item['name']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">Ksh: <?php echo number_format($medicine_item['capital'], 2); ?></div>
                                        <div class="text-xs text-gray-500">Fixed capital</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-green-600 font-medium">Ksh: <?php echo number_format($medicine_item['price'], 2); ?></div>
                                        <div class="text-xs text-green-500">Per unit</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium <?php echo $current_stock <= 10 ? 'text-red-600' : 'text-gray-900'; ?>">
                                            <?php echo $current_stock; ?>
                                        </div>
                                        <div class="text-xs text-gray-500">Current stock</div>
                                        <?php if ($current_stock <= 10): ?>
                                            <div class="text-xs text-red-500">Low stock!</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900"><?php echo $initial_quantity; ?></div>
                                        <div class="text-xs text-gray-500">Initial quantity</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900"><?php echo $expiryDisplay; ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900"><?php echo $medicine_item['sold']; ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr id="noRecentMedicines">
                                <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No medicines added yet to inventory
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        // DOM elements
        const addMedicineForm = document.getElementById('addMedicineForm');
        const resetFormBtn = document.getElementById('resetFormBtn');
        const successMessage = document.getElementById('successMessage');
        const capitalPriceInput = document.getElementById('capitalPrice');
        const sellingPriceInput = document.getElementById('sellingPrice');
        const quantityInput = document.getElementById('quantity');

        // Initialize the page
        document.addEventListener('DOMContentLoaded', function() {
            // Event listeners
            resetFormBtn.addEventListener('click', resetForm);

            // Add real-time validation and calculations
            capitalPriceInput.addEventListener('input', calculateFinancials);
            sellingPriceInput.addEventListener('input', calculateFinancials);
            quantityInput.addEventListener('input', calculateFinancials);

            // Initial calculation
            calculateFinancials();

            // Hide success message after 5 seconds
            if (successMessage) {
                setTimeout(() => {
                    successMessage.style.display = 'none';
                }, 5000);
            }
        });

        // Calculate financial metrics
        function calculateFinancials() {
            const capitalPrice = parseFloat(capitalPriceInput.value) || 0;
            const sellingPrice = parseFloat(sellingPriceInput.value) || 0;
            const quantity = parseInt(quantityInput.value) || 0;
            const submitBtn = document.getElementById('submitBtn');

            // Calculate profit per unit (selling price remains the same)
            const profitPerUnit = sellingPrice;
            document.getElementById('profitPerUnitDisplay').textContent = `Selling price per unit: $${profitPerUnit.toFixed(2)}`;

            // Calculate total financials
            const totalInvestment = capitalPrice;
            const potentialRevenue = sellingPrice * quantity;
            const totalProfit = potentialRevenue - totalInvestment;
            // Ensure totalInvestment > 0 before calculating margin
            const profitMargin = totalInvestment > 0 ? (totalProfit / totalInvestment) * 100 : 0;

            document.getElementById('totalInvestment').textContent = `$${totalInvestment.toFixed(2)}`;
            document.getElementById('potentialRevenue').textContent = `$${potentialRevenue.toFixed(2)}`;

            // Set profit display color
            const profitDisplay = document.getElementById('totalProfit');
            profitDisplay.textContent = `$${totalProfit.toFixed(2)}`;
            if (totalProfit <= 0) {
                profitDisplay.classList.remove('text-green-600');
                profitDisplay.classList.add('text-red-600');
            } else {
                profitDisplay.classList.remove('text-red-600');
                profitDisplay.classList.add('text-green-600');
            }

            document.getElementById('profitMargin').textContent = `${profitMargin.toFixed(1)}%`;

            // Client-side validation for submission button
            let canSubmit = true;

            // 1. Check for valid positive prices
            if (sellingPrice <= 0 || capitalPrice <= 0) {
                canSubmit = false;
            }

            // 2. Check for profit validation (Revenue must be higher than Capital Cost)
            if (potentialRevenue <= totalInvestment && sellingPrice > 0 && quantity > 0) {
                canSubmit = false; // Cannot submit if no profit is made
                sellingPriceInput.classList.add('border-red-500');
                document.getElementById('profitPerUnitDisplay').classList.remove('text-green-600');
                document.getElementById('profitPerUnitDisplay').classList.add('text-red-600');
            } else {
                sellingPriceInput.classList.remove('border-red-500');
                document.getElementById('profitPerUnitDisplay').classList.remove('text-red-600');
                document.getElementById('profitPerUnitDisplay').classList.add('text-green-600');
            }

            // 3. Validate quantity
            if (quantity <= 0) {
                canSubmit = false;
                quantityInput.classList.add('border-red-500');
            } else {
                quantityInput.classList.remove('border-red-500');
            }

            // Update submit button state
            if (canSubmit) {
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            } else {
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
            }
        }

        // Reset the form
        function resetForm() {
            addMedicineForm.reset();
            calculateFinancials();
        }
    </script>
</body>

</html>