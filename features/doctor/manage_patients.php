<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'doctor') {
    header('Location: ../../auth/login.php');
    exit();
}

try {
    $pdo = getDBConnection();
    
    // Get all patients with basic info
    $stmt = $pdo->query("
        SELECT p.id, u.full_name, u.email, u.phone, p.age, p.gender, p.blood_group 
        FROM patients p 
        JOIN users u ON p.user_id = u.id 
        ORDER BY u.full_name
    ");
    $patients = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Patients - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container">
        <a class="navbar-brand" href="../../dashboards/doctor_dashboard.php">
            <i class="fas fa-stethoscope"></i> MedsAssist
        </a>
        <div class="navbar-nav ms-auto">
            <span class="nav-link">Welcome, <?php echo $_SESSION['user_name']; ?></span>
            <a class="nav-link" href="../../auth/logout.php">Logout</a>
        </div>
    </div>
</nav>
<div class="container mt-5">
    <h2>Manage Patients</h2>
    
    <?php if (count($patients) == 0): ?>
        <div class="alert alert-info">No patients found.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Age</th>
                    <th>Gender</th>
                    <th>Blood Group</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($patients as $patient): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($patient['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($patient['email']); ?></td>
                        <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                        <td><?php echo htmlspecialchars($patient['age']); ?></td>
                        <td><?php echo htmlspecialchars($patient['gender']); ?></td>
                        <td><?php echo htmlspecialchars($patient['blood_group']); ?></td>
                        <td>
                            <a href="patient_details.php?id=<?php echo $patient['id']; ?>" class="btn btn-sm btn-primary">View Details</a>
                            <a href="add_medical_record.php?patient_id=<?php echo $patient['id']; ?>" class="btn btn-sm btn-success">Add Record</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    
    <a href="../../dashboards/doctor_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
