<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
redirectIfNotLoggedIn();
$user_id = $_SESSION['user_id'];

// Get date filter from URL or use current month
$filter_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m');
$filter_month = date('m', strtotime($filter_date));
$filter_year = date('Y', strtotime($filter_date));

// Get income from users table
$income = getUserIncome($conn, $user_id);

if ($income <= 0) {
    header("Location: set_income.php");
    exit();
}

// Recent transactions with date filter
$stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? AND YEAR(date) = ? AND MONTH(date) = ? ORDER BY date DESC, created_at DESC LIMIT 5");
$stmt->bind_param("iii", $user_id, $filter_year, $filter_month);
$stmt->execute();
$result = $stmt->get_result();
$recent_transactions = $result->fetch_all(MYSQLI_ASSOC);

// Total expenses for filtered period
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total_expenses FROM transactions WHERE user_id = ? AND YEAR(date) = ? AND MONTH(date) = ?");
$stmt->bind_param("iii", $user_id, $filter_year, $filter_month);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$total_expenses = $row['total_expenses'];

$balance = $income - $total_expenses;
$usage_percentage = $income > 0 ? min(100, ($total_expenses / $income) * 100) : 0;

// Category totals for filtered period
$stmt = $conn->prepare("SELECT category, SUM(amount) as total FROM transactions WHERE user_id = ? AND YEAR(date) = ? AND MONTH(date) = ? GROUP BY category");
$stmt->bind_param("iii", $user_id, $filter_year, $filter_month);
$stmt->execute();
$result = $stmt->get_result();
$category_totals = $result->fetch_all(MYSQLI_ASSOC);

// Get all categories for dropdown
$categories = ['Food & Dining', 'Shopping', 'Transportation', 'Entertainment', 'Bills & Utilities', 'Healthcare', 'Other'];
?>
<?php include 'includes/header.php'; ?>

<style>
/* Floating Add Button */
.floating-add-container {
    position: fixed;
    bottom: 2rem;
    right: 2rem;
    z-index: 1000;
}

.floating-add-btn {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    border: none;
    border-radius: 50%;
    color: white;
    font-size: 1.5rem;
    cursor: pointer;
    box-shadow: 0 4px 20px rgba(102, 126, 234, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.floating-add-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 25px rgba(102, 126, 234, 0.6);
}

.add-options {
    position: absolute;
    bottom: 70px;
    right: 0;
    background: white;
    border-radius: 12px;
    padding: 0.5rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    display: none;
    min-width: 150px;
}

.add-options.show {
    display: block;
}

.add-option {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.8rem 1rem;
    text-decoration: none;
    color: #4a5568;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.add-option:hover {
    background: #f7fafc;
    color: #667eea;
}

/* Date Filter Section */
.date-filter-section {
    background: white;
    border-radius: 10px;
    padding: 1rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}

.date-filter-form {
    display: flex;
    gap: 1rem;
    align-items: center;
    flex-wrap: wrap;
}

.date-filter-form label {
    font-weight: 600;
    color: #555;
    font-size: 0.9rem;
}

.date-filter-form input {
    padding: 0.5rem;
    border: 2px solid #ddd;
    border-radius: 5px;
    font-size: 0.9rem;
}

.date-filter-form button {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 5px;
    cursor: pointer;
    font-size: 0.9rem;
    font-weight: 600;
}

/* Stats Overview */
.stats-overview {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.stat-overview-card {
    background: white;
    padding: 1.2rem;
    border-radius: 8px;
    text-align: center;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
}

.stat-overview-card h4 {
    font-size: 0.9rem;
    color: #666;
    margin-bottom: 0.5rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-overview-value {
    font-size: 1.5rem;
    font-weight: 700;
    margin: 0.5rem 0;
}

.stat-overview-card.expenses .stat-overview-value {
    color: #e53e3e;
}

.stat-overview-card.income .stat-overview-value {
    color: #38a169;
}

.stat-overview-card.balance .stat-overview-value {
    color: #d69e2e;
}

.stat-overview-card p {
    font-size: 0.8rem;
    color: #666;
    margin: 0;
}

/* Category Dropdown Section */
.category-dropdown-section {
    background: white;
    border-radius: 10px;
    padding: 1.2rem;
    margin: 1.5rem 0;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}

.category-dropdown {
    width: 100%;
    padding: 0.8rem;
    border: 2px solid #ddd;
    border-radius: 5px;
    font-size: 0.9rem;
    background: white;
    cursor: pointer;
}

.category-dropdown:focus {
    outline: none;
    border-color: #667eea;
}

/* Responsive Design */
@media (max-width: 768px) {
    .date-filter-form {
        flex-direction: column;
        align-items: stretch;
    }

    .stats-overview {
        grid-template-columns: 1fr;
    }

    .floating-add-container {
        bottom: 1rem;
        right: 1rem;
    }
}
</style>

<div class="container">
    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <h2 class="welcome-message">Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>! 👋</h2>
        <div class="current-date">
            <?php echo date('l, F j, Y'); ?>
        </div>
    </div>

    <!-- Date Filter Section -->
    <div class="date-filter-section">
        <form method="GET" class="date-filter-form">
            <label for="date">View Data for:</label>
            <input type="month" id="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>"
                max="<?php echo date('Y-m'); ?>">
            <button type="submit">Apply Filter</button>
        </form>
    </div>

    <!-- Stats Overview - Date -> Expenses -> Income -> Balance -->
    <div class="stats-overview">
        <div class="stat-overview-card">
            <h4>Period</h4>
            <div class="stat-overview-value"><?php echo date('F Y', strtotime($filter_date)); ?></div>
            <p>Selected Month</p>
        </div>
        <div class="stat-overview-card expenses">
            <h4>Total Expenses</h4>
            <div class="stat-overview-value">$<?php echo number_format($total_expenses, 2); ?></div>
            <p>This Month</p>
        </div>
        <div class="stat-overview-card income">
            <h4>Total Income</h4>
            <div class="stat-overview-value">$<?php echo number_format($income, 2); ?></div>
            <p>Monthly Budget</p>
        </div>
        <div class="stat-overview-card balance">
            <h4>Available Balance</h4>
            <div class="stat-overview-value">$<?php echo number_format($balance, 2); ?></div>
            <p>Remaining</p>
        </div>
    </div>

    <!-- Balance Card -->
    <div class="card balance-card">
        <h3>Budget Overview</h3>
        <div class="balance-amount">$<?php echo number_format($balance, 2); ?></div>
        <p>Total Income: $<?php echo number_format($income, 2); ?></p>
        <div class="budget-status">
            <span>Spent: $<?php echo number_format($total_expenses, 2); ?></span>
            <span>Remaining: $<?php echo number_format($balance, 2); ?></span>
        </div>
        <div class="progress-bar">
            <div class="progress-fill" style="width: <?php echo $usage_percentage; ?>%"></div>
        </div>
        <small><?php echo number_format($usage_percentage, 1); ?>% of budget used</small>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <a href="transactions.php?date=<?php echo $filter_date; ?>" class="quick-action-btn primary">
            <span class="action-icon">📊</span>
            <span>View Reports</span>
        </a>
        <a href="set_income.php" class="quick-action-btn secondary">
            <span class="action-icon">💰</span>
            <span>Update Income</span>
        </a>
        <a href="transactions.php?date=<?php echo $filter_date; ?>" class="quick-action-btn accent">
            <span class="action-icon">📅</span>
            <span>View History</span>
        </a>
    </div>

    <!-- Category Dropdown Section -->
    <div class="category-dropdown-section">
        <h3>View Expenses by Category</h3>
        <select class="category-dropdown" onchange="filterByCategory(this.value)">
            <option value="">All Categories</option>
            <?php foreach ($categories as $category): ?>
            <option value="<?php echo htmlspecialchars($category); ?>">
                <?php echo htmlspecialchars($category); ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Spending by Category -->
    <div class=" chart-container">
        <h3>Spending by Category</h3>
        <?php if (!empty($category_totals)): ?>
        <div class="category-chart">
            <?php foreach ($category_totals as $category):
                            $percentage = $total_expenses > 0 ? ($category['total'] / $total_expenses) * 100 : 0;
                            ?>
            <div class="category-item">
                <div class="category-label">
                    <span><?php echo htmlspecialchars($category['category']); ?></span>
                    <span class="amount">$<?php echo number_format($category['total'], 2); ?></span>
                </div>
                <div class="progress-bar thin">
                    <div class="progress-fill category-progress" style="width: <?php echo $percentage; ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="chart-placeholder">
            <h4>No spending data yet</h4>
            <p>Start adding transactions to see your spending patterns</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Recent Transactions -->
    <div class="card">
        <div class="section-header">
            <h3>Recent Transactions</h3>
            <a href="transactions.php?date=<?php echo $filter_date; ?>" class="btn-view-all">
                View All
            </a>
        </div>

        <?php if (empty($recent_transactions)): ?>
        <div class="empty-state">
            <div class="empty-icon">💸</div>
            <h4>No transactions yet</h4>
            <p>Start tracking your expenses to see them here</p>
        </div>
        <?php else: ?>
        <ul class="transaction-list">
            <?php foreach ($recent_transactions as $transaction):
                    $category_class = 'category-' . strtolower(str_replace(' ', '-', explode(' & ', $transaction['category'])[0]));
                    ?>
            <li class="transaction-item">
                <div class="transaction-info">
                    <div class="transaction-description">
                        <?php echo htmlspecialchars($transaction['description']); ?>
                    </div>
                    <div class="transaction-meta">
                        <span class="category-badge <?php echo $category_class; ?>">
                            <?php echo htmlspecialchars($transaction['category']); ?>
                        </span>
                        <span class="date"><?php echo date('M j, Y', strtotime($transaction['date'])); ?></span>
                    </div>
                </div>
                <div class="transaction-amount">
                    -$<?php echo number_format($transaction['amount'], 2); ?>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
</div>

<!-- Floating Add Button -->
<div class="floating-add-container">
    <button class="floating-add-btn" onclick="toggleAddOptions()">+</button>
    <div class="add-options" id="addOptions">
        <a href="add_transaction.php" class="add-option">
            <span>💰</span>
            <span>Add Expense</span>
        </a>
        <a href="set_income.php" class="add-option">
            <span>💵</span>
            <span>Add Income</span>
        </a>
    </div>
</div>

<script>
function toggleAddOptions() {
    const options = document.getElementById('addOptions');
    options.classList.toggle('show');
}

function filterByCategory(category) {
    if (category) {
        window.location.href =
            `transactions.php?category=${encodeURIComponent(category)}&date=<?php echo $filter_date; ?>`;
    }
}

// Close add options when clicking outside
document.addEventListener('click', function(event) {
    const addContainer = document.querySelector('.floating-add-container');
    const addBtn = document.querySelector('.floating-add-btn');
    const addOptions = document.getElementById('addOptions');

    if (!addContainer.contains(event.target)) {
        addOptions.classList.remove('show');
    }
});
</script>

<?php include 'includes/footer.php'; ?>