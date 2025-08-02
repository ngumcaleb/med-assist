<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'patient') {
    header('Location: ../../auth/login.php');
    exit();
}

try {
    $pdo = getDBConnection();
    
    // Get patient ID from users table
    $stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $patient = $stmt->fetch();
    
    if ($patient) {
        $patient_id = $patient['id'];
        
        // Get medical records
        $stmt = $pdo->prepare("
            SELECT mr.*, u.full_name as doctor_name, h.hospital_name 
            FROM medical_records mr 
            LEFT JOIN doctors d ON mr.doctor_id = d.id 
            LEFT JOIN users u ON d.user_id = u.id 
            LEFT JOIN hospitals h ON mr.hospital_id = h.id 
            WHERE mr.patient_id = ? 
            ORDER BY mr.record_date DESC
        ");
        $stmt->execute([$patient_id]);
        $records = $stmt->fetchAll();
    } else {
        $records = [];
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical History - MedsAssist</title>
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
    <h2>Your Medical History</h2>
    <?php if (count($records) == 0): ?>
        <div class="alert alert-info">No medical records found.</div>
    <?php else: ?>
        <?php foreach ($records as $record): ?>
            <div class="card mb-3">
                <div class="card-header">
                    <h5><?php echo htmlspecialchars($record['title']); ?></h5>
                    <small class="text-muted">
                        Date: <?php echo htmlspecialchars($record['record_date']); ?>
                        <?php if ($record['doctor_name']): ?>
                            | Doctor: <?php echo htmlspecialchars($record['doctor_name']); ?>
                        <?php endif; ?>
                        <?php if ($record['hospital_name']): ?>
                            | Hospital: <?php echo htmlspecialchars($record['hospital_name']); ?>
                        <?php endif; ?>
                    </small>
                </div>
                <div class="card-body">
                    <?php if ($record['symptoms']): ?>
                        <p><strong>Symptoms:</strong> <?php echo htmlspecialchars($record['symptoms']); ?></p>
                    <?php endif; ?>
                    <?php if ($record['diagnosis']): ?>
                        <p><strong>Diagnosis:</strong> <?php echo htmlspecialchars($record['diagnosis']); ?></p>
                    <?php endif; ?>
                    <?php if ($record['treatment_plan']): ?>
                        <p><strong>Treatment Plan:</strong> <?php echo htmlspecialchars($record['treatment_plan']); ?></p>
                    <?php endif; ?>
                    <?php if ($record['description']): ?>
                        <p><strong>Description:</strong> <?php echo htmlspecialchars($record['description']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    <a href="../../dashboards/patient_dashboard.php" class="btn btn-primary">Back to Dashboard</a>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
