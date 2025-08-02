<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'patient') {
    header('Location: ../../auth/login.php');
    exit();
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM prescriptions WHERE patient_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $prescriptions = $stmt->fetchAll();
}catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Prescriptions - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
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
<div class="container mt-5">
    <h2>Your Prescriptions</h2>
    <?php if (count($prescriptions) == 0): ?>
        <p>No prescriptions found.</p>
    <?php else: ?>
        <table class="table">
            <thead>
            <tr>
                <th>Prescription Number</th>
                <th>Medications</th>
                <th>Instructions</th>
                <th>Issue Date</th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($prescriptions as $prescription): ?>
                <tr>
                    <td><?php echo htmlspecialchars($prescription['prescription_number']); ?></td>
                    <td><?php echo htmlspecialchars($prescription['medications']); ?></td>
                    <td><?php echo htmlspecialchars($prescription['instructions']); ?></td>
                    <td><?php echo htmlspecialchars($prescription['issue_date']); ?></td>
                    <td><?php echo htmlspecialchars($prescription['status']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

