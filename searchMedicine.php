<?php
// Include database and models
include_once 'config/database.php';
include_once 'models/Medicine.php';

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Initialize medicine object
$medicine = new Medicine($db);

// Initialize variables
$search_results = array();
$results_count = 0;
$search_performed = false;

// ======================================================================
// UPDATED PHP LOGIC: Fetch Stock Number and Initial Quantity
// The stock_id will be used as the stock number (e.g., STK-001)
// We use MAX(stock_id) to get the most relevant/recent stock entry.
// ======================================================================
try {
    $stock_stmt = $db->query("
        SELECT 
            medicine_id, 
            MAX(stock_id) AS stock_number
        FROM 
            stock_items
        GROUP BY 
            medicine_id
    ");
    $medicineStocks = [];
    while ($row = $stock_stmt->fetch(PDO::FETCH_ASSOC)) {
        // Store the stock_id (which we've aliased to stock_number)
        $medicineStocks[$row['medicine_id']] = ['stock_number' => $row['stock_number']];
    }
} catch (PDOException $e) {
    // Handle database error if necessary
    $medicineStocks = [];
    // echo "Error fetching stock: " . $e->getMessage();
}
// ======================================================================


// Handle search form submission
if ($_POST || isset($_GET['search'])) {
    $search_performed = true;

    // Get search parameters
    $searchName = $_POST['searchName'] ?? $_GET['searchName'] ?? '';
    $expiryFrom = $_POST['expiryFrom'] ?? $_GET['expiryFrom'] ?? '';
    $expiryTo = $_POST['expiryTo'] ?? $_GET['expiryTo'] ?? '';
    $stockStatus = $_POST['stockStatus'] ?? $_GET['stockStatus'] ?? '';

    // Perform search
    $stmt = $medicine->search($searchName, $expiryFrom, $expiryTo, $stockStatus);
    $search_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $results_count = count($search_results);
}

// Handle medicine details request
$medicine_details = null;
if (isset($_GET['medicine_id'])) {
    $medicine_details = $medicine->getById($_GET['medicine_id']);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chemistry Medicine Management - Search Medicine</title>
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
                    <a href="./searchMedicine.php" class="inline-flex items-center px-1 pt-1 border-b-2 border-primary text-sm font-medium text-gray-900">
                        <i class="fas fa-search mr-2"></i> SEARCH MEDICINE
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <div class="md:flex md:items-center md:justify-between mb-6">
            <div class="flex-1 min-w-0">
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                    Search Medicine
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Find medicines in your inventory by name, expiry date, or stock status.
                </p>
            </div>
            <div class="mt-4 flex md:mt-0 md:ml-4">
                <button type="button" id="advancedSearchToggle" class="ml-3 inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                    <i class="fas fa-sliders-h mr-2"></i> Advanced Search
                </button>
            </div>
        </div>

        <div class="bg-white shadow overflow-hidden sm:rounded-lg mb-6">
            <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    Search Criteria
                </h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">
                    Enter your search terms to find specific medicines.
                </p>
            </div>
            <div class="px-4 py-5 sm:p-6">
                <form id="searchForm" method="POST" action="">
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="searchName" class="block text-sm font-medium text-gray-700">Medicine Name</label>
                            <input type="text" name="searchName" id="searchName"
                                value="<?php echo htmlspecialchars($_POST['searchName'] ?? $_GET['searchName'] ?? ''); ?>"
                                class="mt-1 focus:ring-primary py-2 focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md"
                                placeholder="Enter medicine name">
                        </div>

                        <div id="advancedSearchOptions" class="hidden sm:col-span-2">
                            <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                                <div>
                                    <label for="expiryFrom" class="block text-sm font-medium text-gray-700">Expiry Date From</label>
                                    <input type="date" name="expiryFrom" id="expiryFrom"
                                        value="<?php echo htmlspecialchars($_POST['expiryFrom'] ?? $_GET['expiryFrom'] ?? ''); ?>"
                                        class="mt-1 focus:ring-primary focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                                </div>
                                <div>
                                    <label for="expiryTo" class="block text-sm font-medium text-gray-700">Expiry Date To</label>
                                    <input type="date" name="expiryTo" id="expiryTo"
                                        value="<?php echo htmlspecialchars($_POST['expiryTo'] ?? $_GET['expiryTo'] ?? ''); ?>"
                                        class="mt-1 focus:ring-primary focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                                </div>
                                <div>
                                    <label for="stockStatus" class="block text-sm font-medium text-gray-700">Stock Status</label>
                                    <select id="stockStatus" name="stockStatus" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-primary focus:border-primary sm:text-sm">
                                        <option value="">Any Status</option>
                                        <option value="in-stock" <?php echo (isset($_POST['stockStatus']) && $_POST['stockStatus'] == 'in-stock') ? 'selected' : ((isset($_GET['stockStatus']) && $_GET['stockStatus'] == 'in-stock') ? 'selected' : ''); ?>>In Stock</option>
                                        <option value="low-stock" <?php echo (isset($_POST['stockStatus']) && $_POST['stockStatus'] == 'low-stock') ? 'selected' : ((isset($_GET['stockStatus']) && $_GET['stockStatus'] == 'low-stock') ? 'selected' : ''); ?>>Low Stock (< 10)</option>
                                        <option value="out-of-stock" <?php echo (isset($_POST['stockStatus']) && $_POST['stockStatus'] == 'out-of-stock') ? 'selected' : ((isset($_GET['stockStatus']) && $_GET['stockStatus'] == 'out-of-stock') ? 'selected' : ''); ?>>Out of Stock</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 flex justify-end">
                        <button type="button" id="resetSearchBtn" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                            Reset
                        </button>
                        <button type="submit" name="search" id="searchBtn" class="ml-3 inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-primary hover:bg-secondary focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                            <i class="fas fa-search mr-2"></i> Search
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="bg-white shadow overflow-hidden sm:rounded-lg">
            <div class="px-4 py-5 border-b border-gray-200 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    Search Results
                </h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500" id="resultsCount">
                    <?php if ($search_performed): ?>
                        Found <?php echo $results_count; ?> medicine(s) matching your search criteria.
                    <?php else: ?>
                        Enter search criteria to find medicines.
                    <?php endif; ?>
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Medicine Details
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Date Added
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Expiry Date
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Capital
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Stock (Remaining)
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Selling Price
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Stock (Batch No.)
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Current Status
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200" id="searchResults">
                        <?php if ($results_count > 0): ?>
                            <?php foreach ($search_results as $medicine_item): ?>
                                <?php
                                // PHP Stock Logic: Get the stock number and calculate initial stock
                                $stockInfo = $medicineStocks[$medicine_item['id']] ?? null;
                                $rawStockNumber = $stockInfo['stock_number'] ?? null;
                                $initialStock = $medicine_item['quantity'] + $medicine_item['sold'];

                                // Determine display value for stock number
                                $displayStockNumber = null;
                                if (!empty($rawStockNumber)) {
                                    // Format the stock ID as STK-00X (e.g., STK-001)
                                    $displayStockNumber = 'STK-' . str_pad($rawStockNumber, 3, '0', STR_PAD_LEFT);
                                }

                                // Format dates
                                $dateAdded = new DateTime($medicine_item['created_at']);
                                $expiryDate = $medicine_item['expiry_date'] ? new DateTime($medicine_item['expiry_date']) : null;
                                $today = new DateTime();

                                // Check expiry status
                                $expiryStatus = 'text-green-600';
                                if ($expiryDate) {
                                    $interval = $today->diff($expiryDate);
                                    $daysDiff = $interval->format('%r%a');

                                    if ($daysDiff < 0) {
                                        $expiryStatus = 'text-red-600 font-bold';
                                    } else if ($daysDiff < 30) {
                                        $expiryStatus = 'text-yellow-600 font-medium';
                                    }
                                }

                                // Check stock status
                                $stockStatus = 'text-green-600';
                                $stockText = 'In Stock';

                                if ($medicine_item['quantity'] === 0) {
                                    $stockStatus = 'text-red-600 font-bold';
                                    $stockText = 'Out of Stock';
                                } else if ($medicine_item['quantity'] < 10) {
                                    $stockStatus = 'text-yellow-600 font-medium';
                                    $stockText = 'Low Stock';
                                }
                                ?>
                                <tr class="cursor-pointer hover:bg-gray-50" onclick="openMedicineModal(<?php echo $medicine_item['id']; ?>)">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10 bg-blue-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-pills text-blue-600"></i>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($medicine_item['name']); ?></div>
                                                <div class="text-sm text-gray-500">ID: <?php echo htmlspecialchars($medicine_item['id']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900"><?php echo $dateAdded->format('M d, Y'); ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm <?php echo $expiryStatus; ?>">
                                            <?php echo $expiryDate ? $expiryDate->format('M d, Y') : 'N/A'; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">Ksh:<?php echo number_format($medicine_item['capital'], 2); ?></div>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900 font-medium"><?php echo $medicine_item['quantity']; ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">Ksh:<?php echo number_format($medicine_item['price'], 2); ?></div>
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">
                                            <?php if (!empty($displayStockNumber)): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                    <?php echo $displayStockNumber; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-gray-400">Pending</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            <?php if (!empty($displayStockNumber)): ?>
                                                Initial: <?php echo $initialStock; ?> units
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm <?php echo $stockStatus; ?>"><?php echo $stockText; ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr id="noResults">
                                <td colspan="8" class="px-6 py-4 text-center text-sm text-gray-500">
                                    <?php echo $search_performed ? 'No medicines found matching your search criteria.' : 'No search results to display'; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="medicineModal" class="fixed z-10 inset-0 overflow-y-auto hidden">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                    <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
                </div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
                                <i class="fas fa-pills text-blue-600"></i>
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                <h3 class="text-lg leading-6 font-medium text-gray-900" id="modalMedicineName">
                                    Medicine Details
                                </h3>
                                <div class="mt-4">
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <p class="text-sm font-medium text-gray-500">Name:</p>
                                            <p class="text-sm text-gray-900" id="modalName"></p>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-500">ID:</p>
                                            <p class="text-sm text-gray-900" id="modalId"></p>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-500">Date Added:</p>
                                            <p class="text-sm text-gray-900" id="modalDateAdded"></p>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-500">Expiry Date:</p>
                                            <p class="text-sm text-gray-900" id="modalExpiry"></p>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-500">Capital:</p>
                                            <p class="text-sm text-gray-900" id="modalCapital"></p>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-500">Selling Price:</p>
                                            <p class="text-sm text-gray-900" id="modalPrice"></p>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-500">Quantity Remaining:</p>
                                            <p class="text-sm text-gray-900" id="modalQuantity"></p>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-500">Sold:</p>
                                            <p class="text-sm text-gray-900" id="modalSold"></p>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-500">Stock Quantity:</p>
                                            <p class="text-sm text-gray-900" id="modalStockQuantity"></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="button" id="closeModalBtn" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-primary text-base font-medium text-white hover:bg-secondary focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary sm:ml-3 sm:w-auto sm:text-sm">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // DOM elements
        const searchForm = document.getElementById('searchForm');
        const resetSearchBtn = document.getElementById('resetSearchBtn');
        const advancedSearchToggle = document.getElementById('advancedSearchToggle');
        const advancedSearchOptions = document.getElementById('advancedSearchOptions');
        const medicineModal = document.getElementById('medicineModal');
        const closeModalBtn = document.getElementById('closeModalBtn');

        // Initialize the page
        document.addEventListener('DOMContentLoaded', function() {
            // Event listeners
            resetSearchBtn.addEventListener('click', resetSearch);
            advancedSearchToggle.addEventListener('click', toggleAdvancedSearch);
            closeModalBtn.addEventListener('click', closeModal);

            // Show advanced search if parameters are set
            if (<?php echo (isset($_POST['expiryFrom']) || isset($_POST['expiryTo']) || isset($_POST['stockStatus']) || isset($_GET['expiryFrom']) || isset($_GET['expiryTo']) || isset($_GET['stockStatus'])) ? 'true' : 'false'; ?>) {
                advancedSearchOptions.classList.remove('hidden');
                advancedSearchToggle.innerHTML = '<i class="fas fa-times mr-2"></i> Close Advanced Search';
            }

            // Open modal if medicine_id is in URL
            <?php if (isset($_GET['medicine_id']) && $medicine_details): ?>
                openMedicineModal(<?php echo $_GET['medicine_id']; ?>);
            <?php endif; ?>
        });

        // Reset search form
        function resetSearch() {
            searchForm.reset();
            window.location.href = 'searchMedicine.php';
        }

        // Toggle advanced search options
        function toggleAdvancedSearch() {
            advancedSearchOptions.classList.toggle('hidden');

            if (advancedSearchOptions.classList.contains('hidden')) {
                advancedSearchToggle.innerHTML = '<i class="fas fa-sliders-h mr-2"></i> Advanced Search';
            } else {
                advancedSearchToggle.innerHTML = '<i class="fas fa-times mr-2"></i> Close Advanced Search';
            }
        }

        // Open medicine details modal
        function openMedicineModal(medicineId) {
            // Redirect to the same page with medicine_id parameter
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.set('medicine_id', medicineId);

            // Preserve search parameters
            const searchName = document.getElementById('searchName').value;
            const expiryFrom = document.getElementById('expiryFrom').value;
            const expiryTo = document.getElementById('expiryTo').value;
            const stockStatus = document.getElementById('stockStatus').value;

            if (searchName) urlParams.set('searchName', searchName);
            if (expiryFrom) urlParams.set('expiryFrom', expiryFrom);
            if (expiryTo) urlParams.set('expiryTo', expiryTo);
            if (stockStatus) urlParams.set('stockStatus', stockStatus);
            urlParams.set('search', '1');

            window.location.href = 'searchMedicine.php?' + urlParams.toString();
        }

        // Close medicine details modal
        function closeModal() {
            medicineModal.classList.add('hidden');
            // Remove medicine_id from URL
            const url = new URL(window.location.href);
            url.searchParams.delete('medicine_id');
            window.history.replaceState({}, '', url);
        }
    </script>

    <?php if (isset($_GET['medicine_id']) && $medicine_details): ?>
        <script>
            // Populate modal with medicine data
            document.addEventListener('DOMContentLoaded', function() {
                const medicineData = <?php echo json_encode($medicine_details); ?>;

                // Format dates
                const dateAdded = new Date(medicineData.created_at);
                const expiryDate = medicineData.expiry_date ? new Date(medicineData.expiry_date) : null;
                const today = new Date();

                let expiryText = medicineData.expiry_date ? expiryDate.toLocaleDateString() : 'N/A';
                if (expiryDate) {
                    const timeDiff = expiryDate.getTime() - today.getTime();
                    const daysDiff = Math.ceil(timeDiff / (1000 * 3600 * 24));

                    if (daysDiff < 0) {
                        expiryText += ' (Expired)';
                    } else if (daysDiff < 30) {
                        expiryText += ` (Expires in ${daysDiff} days)`;
                    }
                }

                document.getElementById('modalMedicineName').textContent = medicineData.name;
                document.getElementById('modalName').textContent = medicineData.name;
                document.getElementById('modalId').textContent = medicineData.id;
                document.getElementById('modalDateAdded').textContent = dateAdded.toLocaleDateString();
                document.getElementById('modalExpiry').textContent = expiryText;
                document.getElementById('modalCapital').textContent = '$' + parseFloat(medicineData.capital).toFixed(2);
                document.getElementById('modalPrice').textContent = '$' + parseFloat(medicineData.price).toFixed(2);
                document.getElementById('modalQuantity').textContent = medicineData.quantity;
                document.getElementById('modalSold').textContent = medicineData.sold;
                document.getElementById('modalStockQuantity').textContent = medicineData.stock_quantity || 'N/A';

                medicineModal.classList.remove('hidden');
            });
        </script>
    <?php endif; ?>
</body>

</html>