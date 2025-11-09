<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
redirectIfNotLoggedIn();
$user_id = $_SESSION['user_id'];
$income = getUserIncome($conn, $user_id);
$balance = getRemainingBalance($conn, $user_id);

if ($income <= 0) {
    header("Location: set_income.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY date DESC, created_at DESC LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$recent_transactions = $result->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total_expenses FROM transactions WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$total_expenses = $row['total_expenses'];

$usage_percentage = $income > 0 ? min(100, ($total_expenses / $income) * 100) : 0;

$stmt = $conn->prepare("SELECT category, SUM(amount) as total FROM transactions WHERE user_id = ? GROUP BY category");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$category_totals = $result->fetch_all(MYSQLI_ASSOC);
?>
<?php include 'includes/header.php'; ?>

<div class="dashboard-header">
    <h2 class="welcome-message">Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>! 👋</h2>
    <div class="current-date">
        <?php echo date('l, F j, Y'); ?>
    </div>
</div>

<!-- Balance Card -->
<div class="card balance-card">
    <h3>Available Balance</h3>
    <div class="balance-amount">$<?php echo number_format($balance, 2); ?></div>
    <p>Total Income: <?php echo number_format($income, 2); ?></p>
    <div class="budget-status">
        <span>Spent: $<?php echo number_format($total_expenses, 2); ?></span>
        <span>Remaining: $<?php echo number_format($balance, 2); ?></span>
    </div>
    <div class="progress-bar">
        <div class="progress-fill" style="width: <?php echo $usage_percentage; ?>%"></div>
    </div>
    <small><?php echo number_format($usage_percentage, 1); ?>% of budget used</small>
</div>

<!-- Quick Actions - Beautiful Buttons -->
<div class="quick-actions">
    <a href="add_transaction.php" class="quick-action-btn primary">
        <span class="action-icon">Add Transaction</span>
        <span>Add Transaction</span>
    </a>
    <a href="transactions.php" class="quick-action-btn secondary">
        <span class="action-icon">View Reports</span>
        <span>View Reports</span>
    </a>
    <a href="set_income.php" class="quick-action-btn accent">
        <span class="action-icon">Update Income</span>
        <span>Update Income</span>
    </a>
</div>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card income">
        <h4>Total Income</h4>
        <div class="stat-value">$<?php echo number_format($income, 2); ?></div>
        <p>Monthly Budget</p>
    </div>
    <div class="stat-card expenses">
        <h4>Total Expenses</h4>
        <div class="stat-value">$<?php echo number_format($total_expenses, 2); ?></div>
        <p>This Month</p>
    </div>
    <div class="stat-card balance">
        <h4>Remaining</h4>
        <div class="stat-value">$<?php echo number_format($balance, 2); ?></div>
        <p>Available to spend</p>
    </div>
</div>

<!-- Spending by Category -->
<div class="chart-container">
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

<!-- Recent Transactions - With Styled "View All" Button -->
<div class="card">
    <div class="section-header">
        <h3>Recent Transactions</h3>
        <a href="transactions.php" class="btn btn-view-all">
            View All
        </a>
    </div>

    <?php if (empty($recent_transactions)): ?>
    <div class="empty-state">
        <div class="empty-icon">No transactions</div>
        <h4>No transactions yet</h4>
        <p>Start tracking your expenses to see them here</p>
        <a href="add_transaction.php" class="btn btn-primary">Add Your First Transaction</a>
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
    <div class="text-center mt-4">
        <a href="add_transaction.php" class="btn btn-primary">Add New Transaction</a>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>