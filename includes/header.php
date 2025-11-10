<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budget Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <nav class="navbar">
        <div class="nav-container">
            <h1 class="nav-logo">Budget Tracker</h1>
            <?php if (isset($_SESSION['user_id'])): ?>
            <div class="nav-menu">
                <a href="dashboard.php">Dashboard</a>
                <a href="transactions.php">Transactions</a>
                <a href="add_transaction.php">Add Transaction</a>
                <a href="logout.php" onclick="alert('Are you sure you want to log out?')">Logout</a>
            </div>
            <?php endif; ?>
        </div>
    </nav>

    <div class=" container">
    </div>