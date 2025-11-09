<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$balance = getRemainingBalance($conn, $user_id);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $description = $_POST['description'];
    $amount = floatval($_POST['amount']);
    $category = $_POST['category'];
    $date = $_POST['date'];

    // Validate amount doesn't exceed balance
    if ($amount > $balance) {
        $error = "Transaction amount exceeds available balance! Available: $" . number_format($balance, 2);
    } elseif ($amount <= 0) {
        $error = "Amount must be greater than 0!";
    } else {
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, description, amount, category, date) VALUES (?, ?, ?, ?, ?)");

        if ($stmt->execute([$user_id, $description, $amount, $category, $date])) {
            displaySuccess("Transaction added successfully!");
            header("Refresh: 2; URL=dashboard.php");
            exit();
        } else {
            $error = "Failed to add transaction!";
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="login-container">
    <div class="card">
        <h2 class="text-center">Add New Transaction</h2>

        <?php if (isset($error))
            displayError($error); ?>

        <div class="balance-info">
            <p><strong>Available Balance:</strong> $<?php echo number_format($balance, 2); ?></p>
        </div>

        <form method="POST" action="">
            <div class="form-group">
                <label for="description">Description:</label>
                <input type="text" id="description" name="description" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="amount">Amount ($):</label>
                <input type="number" id="amount" name="amount" class="form-control" step="0.01" min="0.01"
                    max="<?php echo $balance; ?>" required>
            </div>

            <div class="form-group">
                <label for="category">Category:</label>
                <select id="category" name="category" class="form-control" required>
                    <option value="">Select Category</option>
                    <option value="Food & Dining">Food & Dining</option>
                    <option value="Shopping">Shopping</option>
                    <option value="Transportation">Transportation</option>
                    <option value="Entertainment">Entertainment</option>
                    <option value="Bills & Utilities">Bills & Utilities</option>
                    <option value="Healthcare">Healthcare</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="form-group">
                <label for="date">Date:</label>
                <input type="date" id="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>"
                    required>
            </div>

            <div class="form-group">
                <button type="submit" class="btn">Add Transaction</button>
                <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>