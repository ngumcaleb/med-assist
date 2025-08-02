<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'pharmacy') {
    header('Location: ../../auth/login.php');
    exit();
}

try {
    $pdo = getDBConnection();
    
    // Get all active prescriptions
    $stmt = $pdo->query("
        SELECT p.*, pt.full_name as patient_name, d.full_name as doctor_name
        FROM prescriptions p
        LEFT JOIN patients pat ON p.patient_id = pat.id
        LEFT JOIN users pt ON pat.user_id = pt.id
        LEFT JOIN doctors doc ON p.doctor_id = doc.id
        LEFT JOIN users d ON doc.user_id = d.id
        WHERE p.status = 'active'
        ORDER BY p.issue_date DESC
    ");
    $prescriptions = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Prescriptions - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-warning">
    <div class="container">
        <a class="navbar-brand" href="../../dashboards/pharmacy_dashboard.php">
            <i class="fas fa-pills"></i> MedsAssist
        </a>
        <div class="navbar-nav ms-auto">
            <span class="nav-link">Welcome, <?php echo $_SESSION['user_name']; ?></span>
            <a class="nav-link" href="../../auth/logout.php">Logout</a>
        </div>
    </div>
</nav>
<div class="container mt-5">
    <h2>Active Prescriptions</h2>
    
    <?php if (count($prescriptions) == 0): ?>
        <div class="alert alert-info">No active prescriptions found.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                <tr>
                    <th>Prescription #</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Medications</th>
                    <th>Issue Date</th>
                    <th>Expiry Date</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($prescriptions as $prescription): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($prescription['prescription_number']); ?></td>
                        <td><?php echo htmlspecialchars($prescription['patient_name']); ?></td>
                        <td><?php echo htmlspecialchars($prescription['doctor_name']); ?></td>
                        <td><?php echo htmlspecialchars($prescription['medications']); ?></td>
                        <td><?php echo htmlspecialchars($prescription['issue_date']); ?></td>
                        <td><?php echo htmlspecialchars($prescription['expiry_date']); ?></td>
                        <td>
                            <button class="btn btn-sm btn-success">Fill</button>
                            <button class="btn btn-sm btn-info">Details</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    
    <a href="../../dashboards/pharmacy_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
