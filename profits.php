<?php
// Database connection
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "medicine_management";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch all stocks with their items and calculate totals
$stocks_sql = "
    SELECT 
        s.id,
        s.stock_number,
        s.stock_date,
        s.note,
        COUNT(si.id) as total_medicines,
        SUM(si.quantity) as total_quantity,
        SUM(si.capital) as capital_investment  -- Sum of capital from stock_items
    FROM stocks s
    LEFT JOIN stock_items si ON s.id = si.stock_id
    GROUP BY s.id
    ORDER BY s.stock_date DESC
";

$stocks_result = $conn->query($stocks_sql);
$stocks = [];

if ($stocks_result->num_rows > 0) {
    while ($stock = $stocks_result->fetch_assoc()) {
        // Get sales data for this stock's medicines
        $stock_id = $stock['id'];

        $sales_sql = "
            SELECT 
                SUM(s.quantity_sold) as total_sold,
                SUM(s.total_price) as total_sales
            FROM sales s
            JOIN stock_items si ON s.medicine_id = si.medicine_id
            WHERE si.stock_id = $stock_id
        ";

        $sales_result = $conn->query($sales_sql);
        $sales_data = $sales_result->fetch_assoc();

        $stock['total_sold'] = $sales_data['total_sold'] ?? 0;
        $stock['total_sales'] = $sales_data['total_sales'] ?? 0;

        // CORRECT PROFIT CALCULATION: Total Sales - Capital Investment
        $stock['total_profit'] = $stock['total_sales'] - $stock['capital_investment'];

        $stocks[] = $stock;
    }
}

// Calculate overall totals
$overall_totals = [
    'total_stocks' => count($stocks),
    'total_capital' => 0,
    'total_sales' => 0,
    'total_profit' => 0,
    'total_medicines' => 0,
    'total_quantity' => 0
];

foreach ($stocks as $stock) {
    $overall_totals['total_capital'] += $stock['capital_investment'];
    $overall_totals['total_sales'] += $stock['total_sales'];
    $overall_totals['total_profit'] += $stock['total_profit'];
    $overall_totals['total_medicines'] += $stock['total_medicines'];
    $overall_totals['total_quantity'] += $stock['total_quantity'];
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profits Analysis - Chemistry Medicine Management</title>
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
    <!-- Navigation -->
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
                    <a href="./stock.php" class="inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        <i class="fas fa-chart-bar mr-2"></i> STOCK
                    </a>
                    <a href="./profits.php" class="inline-flex items-center px-1 pt-1 border-b-2 border-primary text-sm font-medium text-gray-900">
                        <i class="fas fa-money-bill-wave mr-2"></i> PROFITS
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="md:flex md:items-center md:justify-between mb-6">
            <div class="flex-1 min-w-0">
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                    Profits Analysis
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Detailed analysis of stock performance, capital investment, sales, and profits.
                </p>
            </div>
        </div>

        <!-- Overall Statistics Cards -->
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-8">
            <!-- Total Stocks Card -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-blue-100 rounded-md p-3">
                            <i class="fas fa-boxes text-blue-600 text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Stocks</dt>
                                <dd class="text-lg font-medium text-gray-900"><?php echo $overall_totals['total_stocks']; ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Total Capital Card -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-purple-100 rounded-md p-3">
                            <i class="fas fa-money-bill-wave text-purple-600 text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Capital</dt>
                                <dd class="text-lg font-medium text-gray-900">Ksh: <?php echo number_format($overall_totals['total_capital'], 2); ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Total Sales Card -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-green-100 rounded-md p-3">
                            <i class="fas fa-dollar-sign text-green-600 text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Sales</dt>
                                <dd class="text-lg font-medium text-gray-900">Ksh: <?php echo number_format($overall_totals['total_sales'], 2); ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Total Profit Card -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 bg-indigo-100 rounded-md p-3">
                            <i class="fas fa-chart-line text-indigo-600 text-xl"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Profit</dt>
                                <dd class="text-lg font-medium <?php echo $overall_totals['total_profit'] >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                                    Ksh: <?php echo number_format($overall_totals['total_profit'], 2); ?>
                                </dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stocks Profit Table -->
        <div class="bg-white shadow overflow-hidden sm:rounded-lg">
            <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    Stock Performance Analysis
                </h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">
                    Detailed breakdown of each stock's capital investment, sales performance, and profitability.
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Stock Number
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Date
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Capital Investment
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Total Sales
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Profit
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Medicines
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Note
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($stocks)): ?>
                            <?php foreach ($stocks as $stock): ?>
                                <?php
                                $profit_color = $stock['total_profit'] >= 0 ? 'text-green-600' : 'text-red-600';
                                $profit_bg = $stock['total_profit'] >= 0 ? 'bg-green-50' : 'bg-red-50';
                                ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10 bg-blue-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-box text-blue-600"></i>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900"><?php echo $stock['stock_number']; ?></div>
                                                <div class="text-xs text-gray-500">ID: <?php echo $stock['id']; ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('M j, Y', strtotime($stock['stock_date'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            Ksh: <?php echo number_format($stock['capital_investment'], 2); ?>
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            <?php echo $stock['total_quantity']; ?> units
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            Ksh: <?php echo number_format($stock['total_sales'], 2); ?>
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            <?php echo $stock['total_sold']; ?> sold
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap <?php echo $profit_bg; ?>">
                                        <div class="text-sm font-medium <?php echo $profit_color; ?>">
                                            Ksh: <?php echo number_format($stock['total_profit'], 2); ?>
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            <?php
                                            if ($stock['total_profit'] > 0) {
                                                echo 'Profit: Ksh' . number_format($stock['total_profit'], 2);
                                            } elseif ($stock['total_profit'] < 0) {
                                                echo 'Loss: Ksh' . number_format(abs($stock['total_profit']), 2);
                                            } else {
                                                echo 'Break-even';
                                            }
                                            ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo $stock['total_medicines']; ?> items
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo !empty($stock['note']) ? $stock['note'] : 'No note'; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No stock records found. Create your first stock to see profit analysis.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Performance Summary -->
        <?php if (!empty($stocks)): ?>
            <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Best Performing Stock -->
                <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                    <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">
                            <i class="fas fa-trophy text-yellow-500 mr-2"></i>Best Performing Stock
                        </h3>
                    </div>
                    <div class="px-4 py-5 sm:p-6">
                        <?php
                        $best_stock = null;
                        foreach ($stocks as $stock) {
                            if ($best_stock === null || $stock['total_profit'] > $best_stock['total_profit']) {
                                $best_stock = $stock;
                            }
                        }
                        if ($best_stock && $best_stock['total_profit'] > 0):
                        ?>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-green-600"><?php echo $best_stock['stock_number']; ?></div>
                                <div class="text-lg text-gray-600 mt-2">Ksh<?php echo number_format($best_stock['total_profit'], 2); ?> Profit</div>
                                <div class="text-sm text-gray-500 mt-1">Capital: Ksh<?php echo number_format($best_stock['capital_investment'], 2); ?></div>
                                <div class="text-xs text-gray-400 mt-2">Created on <?php echo date('M j, Y', strtotime($best_stock['stock_date'])); ?></div>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-gray-500">
                                <i class="fas fa-chart-line text-3xl mb-2"></i>
                                <p>No profitable stocks yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Stock Activity -->
                <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                    <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">
                            <i class="fas fa-clock text-blue-500 mr-2"></i>Recent Stock Activity
                        </h3>
                    </div>
                    <div class="px-4 py-5 sm:p-6">
                        <?php
                        $recent_stocks = array_slice($stocks, 0, 3);
                        foreach ($recent_stocks as $recent_stock):
                        ?>
                            <div class="flex justify-between items-center py-2 border-b border-gray-100 last:border-b-0">
                                <div>
                                    <div class="text-sm font-medium text-gray-900"><?php echo $recent_stock['stock_number']; ?></div>
                                    <div class="text-xs text-gray-500"><?php echo date('M j', strtotime($recent_stock['stock_date'])); ?></div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-medium <?php echo $recent_stock['total_profit'] >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                                        Ksh: <?php echo number_format($recent_stock['total_profit'], 2); ?>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        Capital: Ksh<?php echo number_format($recent_stock['capital_investment'], 2); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script>
        // Export functionality
        document.getElementById('exportBtn').addEventListener('click', function() {
            alert('Export functionality would be implemented here. This would generate a PDF or Excel report of the profit analysis.');
        });
    </script>
</body>

</html>