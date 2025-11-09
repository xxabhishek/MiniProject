<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

// Get filter parameters
$category_filter = $_GET['category'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

// Build query with filters
$query = "SELECT * FROM transactions WHERE user_id = ?";
$params = [$user_id];
$types = "i";

// Add category filter
if (!empty($category_filter)) {
    $query .= " AND category = ?";
    $params[] = $category_filter;
    $types .= "s";
}

// Add date range filter
if (!empty($date_from)) {
    $query .= " AND date >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if (!empty($date_to)) {
    $query .= " AND date <= ?";
    $params[] = $date_to;
    $types .= "s";
}

// Add search filter
if (!empty($search)) {
    $query .= " AND (description LIKE ? OR category LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

$query .= " ORDER BY date DESC, created_at DESC";

// Get filtered transactions
$stmt = $conn->prepare($query);
if ($types !== "i") {
    $stmt->bind_param($types, ...$params);
} else {
    $stmt->bind_param($types, $user_id);
}
$stmt->execute();
$result = $stmt->get_result();
$transactions = $result->fetch_all(MYSQLI_ASSOC);

// Get total for filtered transactions
$total_query = "SELECT COALESCE(SUM(amount), 0) as filtered_total FROM transactions WHERE user_id = ?";
$total_params = [$user_id];
$total_types = "i";

if (!empty($category_filter)) {
    $total_query .= " AND category = ?";
    $total_params[] = $category_filter;
    $total_types .= "s";
}

if (!empty($date_from)) {
    $total_query .= " AND date >= ?";
    $total_params[] = $date_from;
    $total_types .= "s";
}

if (!empty($date_to)) {
    $total_query .= " AND date <= ?";
    $total_params[] = $date_to;
    $total_types .= "s";
}

if (!empty($search)) {
    $total_query .= " AND (description LIKE ? OR category LIKE ?)";
    $search_term = "%$search%";
    $total_params[] = $search_term;
    $total_params[] = $search_term;
    $total_types .= "ss";
}

$stmt_total = $conn->prepare($total_query);
if ($total_types !== "i") {
    $stmt_total->bind_param($total_types, ...$total_params);
} else {
    $stmt_total->bind_param($total_types, $user_id);
}
$stmt_total->execute();
$result_total = $stmt_total->get_result();
$filtered_total = $result_total->fetch_assoc()['filtered_total'];

// Get unique categories for filter dropdown
$category_stmt = $conn->prepare("SELECT DISTINCT category FROM transactions WHERE user_id = ? ORDER BY category");
$category_stmt->bind_param("i", $user_id);
$category_stmt->execute();
$categories_result = $category_stmt->get_result();
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);
?>

<?php include 'includes/header.php'; ?>

<div class="dashboard-header">
    <h2 class="welcome-message">Transaction History 📋</h2>
    <div class="header-actions">
        <a href="add_transaction.php" class="btn">
            <span>+ Add Transaction</span>
        </a>
    </div>
</div>

<!-- Filters Card -->
<div class="card">
    <h3>Filter Transactions</h3>
    <form method="GET" action="" class="filter-form">
        <div class="filter-grid">
            <div class="form-group">
                <label for="search">Search:</label>
                <input type="text" id="search" name="search" class="form-control"
                    placeholder="Search description or category..." value="<?php echo htmlspecialchars($search); ?>">
            </div>

            <div class="form-group">
                <label for="category">Category:</label>
                <select id="category" name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat['category']); ?>"
                        <?php echo $category_filter === $cat['category'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['category']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="date_from">From Date:</label>
                <input type="date" id="date_from" name="date_from" class="form-control"
                    value="<?php echo htmlspecialchars($date_from); ?>">
            </div>

            <div class="form-group">
                <label for="date_to">To Date:</label>
                <input type="date" id="date_to" name="date_to" class="form-control"
                    value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn">Apply Filters</button>
            <a href="transactions.php" class="btn btn-secondary">Clear Filters</a>
        </div>
    </form>
</div>

<!-- Summary Card -->
<div class="card">
    <div class="summary-grid">
        <div class="summary-item">
            <div class="summary-label">Total Transactions</div>
            <div class="summary-value"><?php echo count($transactions); ?></div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Filtered Total</div>
            <div class="summary-value" style="color: #dc3545;">$<?php echo number_format($filtered_total, 2); ?></div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Active Filters</div>
            <div class="summary-value">
                <?php
                $active_filters = [];
                if (!empty($category_filter))
                    $active_filters[] = "Category: $category_filter";
                if (!empty($date_from))
                    $active_filters[] = "From: $date_from";
                if (!empty($date_to))
                    $active_filters[] = "To: $date_to";
                if (!empty($search))
                    $active_filters[] = "Search: '$search'";
                echo $active_filters ? implode(', ', $active_filters) : 'None';
                ?>
            </div>
        </div>
    </div>
</div>

<!-- Transactions List -->
<div class="card">
    <div class="card-header">
        <h3>All Transactions</h3>
        <div class="export-actions">
            <button onclick="printTransactions()" class="btn btn-secondary">
                🖨️ Print
            </button>
        </div>
    </div>

    <?php if (empty($transactions)): ?>
    <div class="empty-state">
        <div class="empty-icon">💸</div>
        <h4>No transactions found</h4>
        <p>
            <?php
                    if ($category_filter || $date_from || $date_to || $search) {
                        echo "Try adjusting your filters or ";
                    }
                    ?>
            <a href="add_transaction.php">add your first transaction</a>
        </p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="transactions-table" id="transactionsTable">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Category</th>
                    <th>Amount</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $transaction):
                            $category_class = 'category-' . strtolower(str_replace(' ', '-', explode(' & ', $transaction['category'])[0]));
                            ?>
                <tr class="transaction-row">
                    <td class="transaction-date">
                        <?php echo date('M j, Y', strtotime($transaction['date'])); ?>
                    </td>
                    <td class="transaction-description">
                        <div class="description-text">
                            <?php echo htmlspecialchars($transaction['description']); ?>
                        </div>
                    </td>
                    <td>
                        <span class="category-badge <?php echo $category_class; ?>">
                            <?php echo htmlspecialchars($transaction['category']); ?>
                        </span>
                    </td>
                    <td class="transaction-amount">
                        -$<?php echo number_format($transaction['amount'], 2); ?>
                    </td>
                    <td class="transaction-actions">
                        <button class="action-btn view-btn"
                            onclick="viewTransaction(<?php echo $transaction['id']; ?>)">
                            👁️
                        </button>
                        <button class="action-btn delete-btn"
                            onclick="confirmDelete(<?php echo $transaction['id']; ?>)">
                            🗑️
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="table-total">
                    <td colspan="3"><strong>Total:</strong></td>
                    <td colspan="2"><strong>-$<?php echo number_format($filtered_total, 2); ?></strong></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Pagination (if needed in future) -->
    <div class="pagination">
        <div class="pagination-info">
            Showing <?php echo count($transactions); ?> transaction(s)
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Transaction Modal -->
<div id="transactionModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Transaction Details</h3>
            <span class="close-modal">&times;</span>
        </div>
        <div class="modal-body" id="modalBody">
            <!-- Transaction details will be loaded here -->
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- Add these styles to your CSS -->
<style>
.filter-form {
    margin-top: 1rem;
}

.filter-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.filter-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.summary-item {
    text-align: center;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.summary-label {
    font-size: 0.9rem;
    color: #6c757d;
    margin-bottom: 0.5rem;
}

.summary-value {
    font-size: 1.5rem;
    font-weight: bold;
    color: #333;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.export-actions {
    display: flex;
    gap: 0.5rem;
}

.table-responsive {
    overflow-x: auto;
}

.transactions-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}

.transactions-table th {
    background: #f8f9fa;
    padding: 1rem;
    text-align: left;
    font-weight: bold;
    color: #333;
    border-bottom: 2px solid #dee2e6;
}

.transactions-table td {
    padding: 1rem;
    border-bottom: 1px solid #dee2e6;
    vertical-align: middle;
}

.transaction-row:hover {
    background-color: #f8f9fa;
}

.transaction-date {
    white-space: nowrap;
    color: #6c757d;
}

.transaction-description {
    max-width: 200px;
}

.description-text {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.transaction-amount {
    font-weight: bold;
    color: #dc3545;
    white-space: nowrap;
}

.transaction-actions {
    white-space: nowrap;
}

.action-btn {
    background: none;
    border: none;
    padding: 0.5rem;
    cursor: pointer;
    border-radius: 4px;
    transition: background-color 0.3s;
    font-size: 1rem;
}

.action-btn:hover {
    background-color: #e9ecef;
}

.view-btn:hover {
    background-color: #d1ecf1;
}

.delete-btn:hover {
    background-color: #f8d7da;
}

.table-total {
    background: #f8f9fa;
    font-weight: bold;
}

.table-total td {
    padding: 1rem;
    border-top: 2px solid #dee2e6;
}

.empty-state {
    text-align: center;
    padding: 3rem;
    color: #6c757d;
}

.empty-icon {
    font-size: 4rem;
    margin-bottom: 1rem;
}

.empty-state h4 {
    color: #333;
    margin-bottom: 0.5rem;
}

.pagination {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid #dee2e6;
}

.pagination-info {
    color: #6c757d;
    font-size: 0.9rem;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
}

.modal-content {
    background-color: white;
    margin: 5% auto;
    padding: 0;
    border-radius: 10px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 1px solid #dee2e6;
    background: #f8f9fa;
    border-radius: 10px 10px 0 0;
}

.modal-header h3 {
    margin: 0;
    color: #333;
}

.close-modal {
    font-size: 1.5rem;
    cursor: pointer;
    color: #6c757d;
}

.close-modal:hover {
    color: #333;
}

.modal-body {
    padding: 1.5rem;
}

@media (max-width: 768px) {
    .filter-grid {
        grid-template-columns: 1fr;
    }

    .filter-actions {
        justify-content: stretch;
    }

    .filter-actions .btn {
        flex: 1;
    }

    .card-header {
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }

    .export-actions {
        justify-content: center;
    }

    .transactions-table {
        font-size: 0.9rem;
    }

    .transactions-table th,
    .transactions-table td {
        padding: 0.5rem;
    }
}
</style>

<script>
// View transaction details
function viewTransaction(transactionId) {
    // In a real application, you'd fetch this from the server
    // For now, we'll show a simple message
    const modalBody = document.getElementById('modalBody');
    modalBody.innerHTML = `
        <div style="text-align: center; padding: 2rem;">
            <div style="font-size: 3rem; margin-bottom: 1rem;">💳</div>
            <h4>Transaction Details</h4>
            <p>Transaction ID: ${transactionId}</p>
            <p>Full transaction details would be loaded here.</p>
            <p><em>This feature can be extended to show complete transaction information.</em></p>
        </div>
    `;

    document.getElementById('transactionModal').style.display = 'block';
}

// Confirm delete transaction
function confirmDelete(transactionId) {
    if (confirm('Are you sure you want to delete this transaction? This action cannot be undone.')) {
        // In a real application, you'd submit a form or make an AJAX request
        alert(`Transaction ${transactionId} would be deleted here.`);
        // Example: window.location.href = `delete_transaction.php?id=${transactionId}`;
    }
}

// Print transactions
function printTransactions() {
    const printContent = document.getElementById('transactionsTable').outerHTML;
    const originalContent = document.body.innerHTML;

    document.body.innerHTML = `
        <html>
            <head>
                <title>Transaction Report</title>
                <style>
                    body { font-family: Arial, sans-serif; }
                    table { width: 100%; border-collapse: collapse; }
                    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                    th { background-color: #f2f2f2; }
                </style>
            </head>
            <body>
                <h1>Transaction Report</h1>
                <p>Generated on: ${new Date().toLocaleDateString()}</p>
                ${printContent}
            </body>
        </html>
    `;

    window.print();
    document.body.innerHTML = originalContent;
    window.location.reload();
}

// Close modal
document.querySelector('.close-modal').addEventListener('click', function() {
    document.getElementById('transactionModal').style.display = 'none';
});

// Close modal when clicking outside
window.addEventListener('click', function(event) {
    const modal = document.getElementById('transactionModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
});

// Add some interactivity
document.addEventListener('DOMContentLoaded', function() {
    // Add row hover effects
    const rows = document.querySelectorAll('.transaction-row');
    rows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.transform = 'translateX(5px)';
            this.style.transition = 'transform 0.2s ease';
        });

        row.addEventListener('mouseleave', function() {
            this.style.transform = 'translateX(0)';
        });
    });
});
</script>