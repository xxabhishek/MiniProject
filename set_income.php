<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $income = floatval($_POST['income']);

    if ($income <= 0) {
        $error = "Income must be greater than 0!";
    } else {
        $stmt = $conn->prepare("UPDATE users SET total_income = ? WHERE id = ?");
        if ($stmt->execute([$income, $_SESSION['user_id']])) {
            displaySuccess("Income set successfully!");
            header("Refresh: 2; URL=dashboard.php");
            exit();
        } else {
            $error = "Failed to set income!";
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="login-container">
    <div class="card">
        <h2 class="text-center">Set Your Monthly Income</h2>

        <?php if (isset($error))
            displayError($error); ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="income">Monthly Income ($):</label>
                <input type="number" id="income" name="income" class="form-control" step="0.01" min="0.01" required>
            </div>

            <button type="submit" class="btn" style="width: 100%;">Set Income</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>