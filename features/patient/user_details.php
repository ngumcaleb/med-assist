<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../auth/login.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: ../../dashboards/patient_dashboard.php');
    exit();
}

$user_id = $_GET['id'];

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT full_name, email, user_type, phone, profile_picture FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        echo "User not found.";
        exit();
    }
} catch (PDOException $e) {
    die('Database error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Details - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #0d6efd;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            display: block;
            margin: 0 auto;
        }
        .profile-card {
            border-radius: 15px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            border: none;
            margin-top: 20px;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="../../dashboards/patient_dashboard.php">
            <i class="fas fa-heartbeat"></i> MedsAssist
        </a>
        <div class="navbar-nav ms-auto">
            <span class="nav-link">Welcome, <?php echo $_SESSION['user_name']; ?></span>
            <a class="nav-link" href="../../auth/logout.php">Logout</a>
        </div>
    </div>
</nav>
<div class="container">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card profile-card">
                <div class="card-body text-center">
                    <?php if ($user['profile_picture'] && file_exists('../../uploads/profile_pictures/' . $user['profile_picture'])): ?>
                        <img src="../../uploads/profile_pictures/<?php echo htmlspecialchars($user['profile_picture']); ?>" 
                             alt="Profile Picture" class="profile-picture">
                    <?php else: ?>
                        <div class="avatar-placeholder profile-picture">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php endif; ?>
                    <h3 class="mt-3">Name: <?php echo htmlspecialchars($user['full_name']); ?></h3>
                    <p>Email: <?php echo htmlspecialchars($user['email']); ?></p>
                    <p>Type: <?php echo htmlspecialchars(ucfirst($user['user_type'])); ?></p>
                    <p>Phone: <?php echo htmlspecialchars($user['phone']); ?></p>
                    <a href="javascript:history.back()" class="btn btn-outline-secondary mt-4">Back</a>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

