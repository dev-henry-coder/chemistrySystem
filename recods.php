<?php
// Database connection
$servername = "127.0.0.1";
$username = "root"; // Default XAMPP username
$password = ""; // Default XAMPP password (empty)
$dbname = "medicine_management";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch all medicines for records table with stock information
$records_sql = "SELECT m.*, s.stock_number 
                FROM medicines m 
                LEFT JOIN stock_items si ON m.id = si.medicine_id 
                LEFT JOIN stocks s ON si.stock_id = s.id 
                GROUP BY m.id 
                ORDER BY m.updated_at DESC";
$records_result = $conn->query($records_sql);
$records = [];
if ($records_result->num_rows > 0) {
    while ($row = $records_result->fetch_assoc()) {
        $records[] = $row;
    }
}

// Fetch sales history - NOW INCLUDES discount_amount and apply_discount
$sales_sql = "SELECT s.*, m.name as medicine_name, m.capital as medicine_capital, m.price as medicine_price
              FROM sales s 
              JOIN medicines m ON s.medicine_id = m.id 
              ORDER BY s.sale_date DESC";
$sales_result = $conn->query($sales_sql);
$salesHistory = [];
if ($sales_result->num_rows > 0) {
    while ($row = $sales_result->fetch_assoc()) {
        // Calculate profit: Total Sales - Capital (Fixed)
        // NOTE: $row['total_price'] is the final discounted price (Amount Added to Sales)
        $row['profit'] = $row['total_price'] - $row['medicine_capital'];
        $salesHistory[] = $row;
    }
}

// Fetch sales per day aggregation
$sales_per_day_sql = "SELECT DATE(sale_date) as sale_day, SUM(total_price) as daily_sales
                      FROM sales 
                      GROUP BY sale_day
                      ORDER BY sale_day DESC";
$sales_per_day_result = $conn->query($sales_per_day_sql);
$salesPerDay = [];
if ($sales_per_day_result->num_rows > 0) {
    while ($row = $sales_per_day_result->fetch_assoc()) {
        $salesPerDay[] = $row;
    }
}

// Fetch detailed sales data for day/week/month calculations
$detailed_sales_sql = "SELECT DATE(sale_date) as sale_day, total_price 
                      FROM sales 
                      ORDER BY sale_date DESC";
$detailed_sales_result = $conn->query($detailed_sales_sql);

$dailySales = [];
$weeklySales = [];
$monthlySales = [];

if ($detailed_sales_result->num_rows > 0) {
    while ($row = $detailed_sales_result->fetch_assoc()) {
        $date = $row['sale_day'];
        $sales = $row['total_price'];

        // Daily sales
        if (!isset($dailySales[$date])) {
            $dailySales[$date] = 0;
        }
        $dailySales[$date] += $sales;

        // Weekly sales (group by year and week number)
        $weekKey = date('Y-W', strtotime($date));
        if (!isset($weeklySales[$weekKey])) {
            $weeklySales[$weekKey] = 0;
        }
        $weeklySales[$weekKey] += $sales;

        // Monthly sales (group by year and month)
        $monthKey = date('Y-m', strtotime($date));
        if (!isset($monthlySales[$monthKey])) {
            $monthlySales[$monthKey] = 0;
        }
        $monthlySales[$monthKey] += $sales;
    }
}

// Calculate totals - FIXED: Simple Total Sales - Capital calculation
$totalCapital = 0;
$totalSalesValue = 0;
$totalProfitValue = 0;
$totalMedicines = count($records);

foreach ($records as $record) {
    // Capital: Fixed amount
    $totalCapital += $record['capital'];

    // Sales value: price per unit × quantity sold
    $totalSalesValue += ($record['sold'] * $record['price']);

    // Profit: Total Sales - Capital (Fixed)
    $totalProfitValue += ($record['sold'] * $record['price']) - $record['capital'];
}

// Close connection
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Records - Chemistry Medicine Management</title>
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
                    <a href="./recods.php" class="inline-flex items-center px-1 pt-1 border-b-2 border-primary text-sm font-medium text-gray-900">
                        <i class="fas fa-chart-bar mr-2"></i> RECORDS
                    </a>
                    <a href="./stock.php" class="inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        <i class="fas fa-chart-bar mr-2"></i> STOCK
                    </a>
                    <a href="./profits.php" class="inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        <i class="fas fa-money-bill-wave mr-2"></i> PROFITS
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <div class="md:flex md:items-center md:justify-between mb-6">
            <div class="flex-1 min-w-0">
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                    Records Dashboard
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    View detailed records of medicine sales, capital, and inventory.
                </p>
            </div>
            <div class="mt-4 flex md:mt-0 md:ml-4">
                <button type="button" id="filterBtn" class="ml-3 inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                    <i class="fas fa-filter mr-2"></i> Filter Records
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-8">
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-blue-100 rounded-md p-3">
                            <i class="fas fa-money-bill-wave text-blue-600 text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Capital</dt>
                                <dd class="text-lg font-medium text-gray-900">Ksh: <?php echo number_format($totalCapital, 2); ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-green-100 rounded-md p-3">
                            <i class="fas fa-dollar-sign text-green-600 text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Sales</dt>
                                <dd class="text-lg font-medium text-gray-900">Ksh: <?php echo number_format($totalSalesValue, 2); ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-purple-100 rounded-md p-3">
                            <i class="fas fa-chart-line text-purple-600 text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Profit</dt>
                                <dd class="text-lg font-medium text-gray-900">Ksh: <?php echo number_format($totalProfitValue, 2); ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-indigo-100 rounded-md p-3">
                            <i class="fas fa-pills text-indigo-600 text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Medicines</dt>
                                <dd class="text-lg font-medium text-gray-900"><?php echo $totalMedicines; ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white shadow overflow-hidden sm:rounded-lg">
            <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    Medicine Records
                </h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">
                    Detailed records of all medicines including capital, sales, and profit information.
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
                                Price Per Unit
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Quantity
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
                                Last Updated
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($records)): ?>
                            <?php foreach ($records as $record): ?>
                                <?php
                                // Calculate values - FIXED: Simple Total Sales - Capital calculation
                                $totalSales = $record['sold'] * $record['price'];
                                $totalCapitalValue = $record['capital']; // Fixed capital amount

                                // Calculate profit: Total Sales - Capital (Fixed)
                                $profit = $totalSales - $record['capital'];

                                // Determine color based on profit
                                $profitColor = $profit < 0 ? 'text-red-600' : 'text-green-600';
                                $profitBg = $profit < 0 ? 'bg-red-50' : 'bg-green-50';
                                ?>
                                <tr class="<?php echo $record['quantity'] < 10 ? 'bg-red-50' : ''; ?>">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10 bg-blue-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-pills text-blue-600"></i>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900"><?php echo $record['name']; ?></div>
                                                <div class="text-sm text-gray-500">ID: <?php echo $record['id']; ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">Ksh: <?php echo number_format($record['capital'], 2); ?></div>
                                        <div class="text-xs text-gray-500">Fixed Amount</div>
                                        <div class="text-xs text-gray-500 mt-1">
                                            Total: Ksh<?php echo number_format($totalCapitalValue, 2); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">Ksh:<?php echo number_format($record['price'], 2); ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm <?php echo $record['quantity'] < 10 ? 'text-red-600 font-bold' : 'text-gray-900'; ?>">
                                            <?php echo $record['quantity']; ?>
                                            <?php if ($record['quantity'] < 10): ?>
                                                <i class="fas fa-exclamation-circle ml-1"></i>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">
                                            <?php if (!empty($record['stock_number'])): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                    <?php echo $record['stock_number']; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-gray-400">Pending Stock</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            <?php if (!empty($record['stock_number'])): ?>
                                                Stock record
                                            <?php else: ?>
                                                Pending Stock information
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            Ksh: <?php echo number_format($totalSales, 2); ?>
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            From <?php echo $record['sold']; ?> sold
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap <?php echo $profitBg; ?>">
                                        <div class="text-sm font-medium <?php echo $profitColor; ?>">
                                            Ksh: <?php echo number_format($profit, 2); ?>
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            <?php echo $profit < 0 ? 'Loss' : 'Profit'; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('M j, Y', strtotime($record['updated_at'])); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No medicine records found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-8 bg-white shadow overflow-hidden sm:rounded-lg">
            <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    Sales History
                </h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">
                    Recent sales transactions with date and time information.
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Date & Time
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Medicine
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Quantity Sold
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Total Price
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Discount
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Profit
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($salesHistory)): ?>
                            <?php foreach ($salesHistory as $sale): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('M j, Y g:i A', strtotime($sale['sale_date'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900"><?php echo $sale['medicine_name']; ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $sale['quantity_sold']; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        Ksh: <?php echo number_format($sale['total_price'], 2); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php if ($sale['apply_discount'] && $sale['discount_amount'] > 0): ?>
                                            Ksh: <?php echo number_format($sale['discount_amount'], 2); ?>
                                        <?php else: ?>
                                            No Discount
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium <?php echo $sale['profit'] < 0 ? 'text-red-600' : 'text-green-600'; ?>">
                                            Ksh: <?php echo number_format($sale['profit'], 2); ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No sales history found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-8 bg-white shadow overflow-hidden sm:rounded-lg">
            <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    Total Sales Per Day, Week and Month
                </h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">
                    Aggregated total sales value recorded for each day, week and month.
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Day
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Total Sales for the Day
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Total Sales for the Week
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Total Sales for the Month
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($dailySales)):
                            $currentWeek = null;
                            $currentMonth = null;

                            foreach ($dailySales as $date => $dailyTotal):
                                $weekKey = date('Y-W', strtotime($date));
                                $monthKey = date('Y-m', strtotime($date));
                                $dayName = date('l', strtotime($date));

                                // Check if we need to display week header
                                if ($weekKey !== $currentWeek) {
                                    $currentWeek = $weekKey;
                                    $weekStart = date('M j, Y', strtotime($date . ' -' . (date('w', strtotime($date)) - 1) . ' days'));
                                    $weekEnd = date('M j, Y', strtotime($weekStart . ' +6 days'));
                        ?>
                                    <tr class="bg-blue-50">
                                        <td colspan="4" class="px-6 py-3 text-sm font-medium text-blue-800">
                                            <i class="fas fa-calendar-week mr-2"></i>
                                            Week <?php echo date('W', strtotime($date)); ?>: <?php echo $weekStart; ?> - <?php echo $weekEnd; ?>
                                        </td>
                                    </tr>
                                <?php
                                }

                                // Check if we need to display month header
                                if ($monthKey !== $currentMonth) {
                                    $currentMonth = $monthKey;
                                ?>
                                    <tr class="bg-green-50">
                                        <td colspan="4" class="px-6 py-3 text-sm font-medium text-green-800">
                                            <i class="fas fa-calendar-alt mr-2"></i>
                                            <?php echo date('F Y', strtotime($date)); ?>
                                        </td>
                                    </tr>
                                <?php
                                }
                                ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo $dayName; ?><br>
                                        <span class="text-xs text-gray-500"><?php echo date('M j, Y', strtotime($date)); ?></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        Ksh: <?php echo number_format($dailyTotal, 2); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php if ($dayName === 'Sunday'): ?>
                                            Ksh: <?php echo number_format($weeklySales[$weekKey], 2); ?>
                                        <?php else: ?>
                                            <span class="text-gray-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php
                                        // Check if this is the last day of the month
                                        $lastDayOfMonth = date('Y-m-t', strtotime($date));
                                        if ($date === $lastDayOfMonth):
                                        ?>
                                            Ksh: <?php echo number_format($monthlySales[$monthKey], 2); ?>
                                        <?php else: ?>
                                            <span class="text-gray-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php
                            endforeach;
                        else: ?>
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No sales records found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div id="filterModal" class="fixed z-10 inset-0 overflow-y-auto hidden">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fas fa-filter text-blue-600"></i>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modalTitle">
                                Filter Records
                            </h3>
                            <div class="mt-4">
                                <div class="mb-4">
                                    <label for="dateFrom" class="block text-sm font-medium text-gray-700">Date From</label>
                                    <input type="date" id="dateFrom" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary">
                                </div>
                                <div class="mb-4">
                                    <label for="dateTo" class="block text-sm font-medium text-gray-700">Date To</label>
                                    <input type="date" id="dateTo" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary">
                                </div>
                                <div class="mb-4">
                                    <label for="medicineFilter" class="block text-sm font-medium text-gray-700">Medicine</label>
                                    <select id="medicineFilter" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary">
                                        <option value="">All Medicines</option>
                                        <?php if (!empty($records)): ?>
                                            <?php foreach ($records as $record): ?>
                                                <option value="<?php echo $record['id']; ?>"><?php echo $record['name']; ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="button" id="applyFilterBtn" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-primary text-base font-medium text-white hover:bg-secondary focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary sm:ml-3 sm:w-auto sm:text-sm">
                        Apply Filter
                    </button>
                    <button type="button" id="cancelFilterBtn" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // DOM elements
        const filterBtn = document.getElementById('filterBtn');
        const filterModal = document.getElementById('filterModal');
        const applyFilterBtn = document.getElementById('applyFilterBtn');
        const cancelFilterBtn = document.getElementById('cancelFilterBtn');

        // Event listeners
        filterBtn.addEventListener('click', () => {
            filterModal.classList.remove('hidden');
        });

        cancelFilterBtn.addEventListener('click', () => {
            filterModal.classList.add('hidden');
        });

        applyFilterBtn.addEventListener('click', () => {
            // In a real application, you would submit the filter form here
            // For this example, we'll just close the modal
            filterModal.classList.add('hidden');
            alert('Filters applied! (This would refresh the page with filtered data in a real application)');
        });
    </script>
</body>

</html>