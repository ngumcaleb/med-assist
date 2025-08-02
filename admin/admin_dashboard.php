<?php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="admin-dashboard">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="fas fa-user-shield"></i> MedsAssist Admin
        </a>
        <div class="navbar-nav mx-auto">
            <form class="d-flex" role="search" onsubmit="return performUserSearch(event)">
                <div class="input-group">
                    <input id="search-query" class="form-control search-input" type="search" placeholder="Search users..." aria-label="Search">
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
<div class="admin-content">
    <h2 class="dashboard-title">Admin Dashboard</h2>
    <div class="row">
        <div class="col-md-4">
            <div class="card feature-card">
                <div class="card-body text-center">
                    <i class="fas fa-user-check fa-3x text-success mb-3"></i>
                    <h5 class="card-title">Verify Accounts</h5>
                    <p class="card-text">Approve and verify doctor and hospital registrations.</p>
                    <a href="verify_accounts.php" class="btn btn-success"><i class="fas fa-check-circle me-2"></i>Verify</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card feature-card">
                <div class="card-body text-center">
                    <i class="fas fa-users-cog fa-3x text-primary mb-3"></i>
                    <h5 class="card-title">Manage Users</h5>
                    <p class="card-text">View, ban, or activate user accounts.</p>
                    <a href="search_users.php" class="btn btn-primary"><i class="fas fa-cogs me-2"></i>Manage</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card feature-card">
                <div class="card-body text-center">
                    <i class="fas fa-chart-line fa-3x text-info mb-3"></i>
                    <h5 class="card-title">System Reports</h5>
                    <p class="card-text">Generate reports and view system analytics.</p>
                    <a href="#" class="btn btn-info"><i class="fas fa-chart-bar me-2"></i>Reports</a>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function performUserSearch(event) {
    event.preventDefault();
    const query = document.getElementById('search-query').value.trim();
    
    if (query.length > 0) {
        window.location.href = 'search_users.php?q=' + encodeURIComponent(query);
    } else {
        window.location.href = 'search_users.php';
    }
    
    return false;
}
</script>
</body>
</html>
