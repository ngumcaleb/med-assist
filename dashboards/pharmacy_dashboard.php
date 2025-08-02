<?php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'pharmacy') {
    header('Location: ../auth/login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Dashboard - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="pharmacy-dashboard">
<nav class="navbar navbar-expand-lg navbar-dark bg-warning">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="fas fa-pills"></i> MedsAssist
        </a>
        <div class="navbar-nav mx-auto">
            <form class="d-flex" role="search">
                <div class="input-group">
                    <input class="form-control search-input" type="search" placeholder="Search medications, prescriptions, inventory..." aria-label="Search">
                    <button class="btn btn-outline-light" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
        </div>
        <div class="navbar-nav ms-auto">
            <span class="nav-link">Welcome, <?php echo $_SESSION['user_name']; ?></span>
            <a class="nav-link" href="../user/profile.php" title="Profile">
                <i class="fas fa-user-circle fa-lg"></i>
            </a>
            <a class="nav-link" href="../auth/logout.php">Logout</a>
        </div>
    </div>
</nav>
<div class="pharmacy-content">
    <h2 class="dashboard-title">Pharmacy Dashboard</h2>
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Manage Inventory</h5>
                    <p class="card-text">Track medication stock and inventory.</p>
                    <a href="#" class="btn btn-warning">Manage</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Process Prescriptions</h5>
                    <p class="card-text">View and process patient prescriptions.</p>
                    <a href="../features/pharmacy/view_prescriptions.php" class="btn btn-warning">Process</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Orders & Delivery</h5>
                    <p class="card-text">Manage orders and delivery schedules.</p>
                    <a href="#" class="btn btn-warning">View</a>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
