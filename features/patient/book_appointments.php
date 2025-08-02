<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'patient') {
    header('Location: ../../auth/login.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $appointment_date = $_POST['appointment_date'];
    $appointment_type = $_POST['appointment_type'];
    $reason = $_POST['reason'];

    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("INSERT INTO appointments (patient_id, appointment_date, appointment_type, status, reason) VALUES (?, ?, ?, 'pending', ?)");
        
        // Get patient ID
        $stmt_select = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
        $stmt_select->execute([$_SESSION['user_id']]);
        $patient = $stmt_select->fetch();

        if (!$patient) {
            $error = 'Patient record not found.';
        } else {
            $patient_id = $patient['id'];
            $stmt->execute([$patient_id, $appointment_date, $appointment_type, $reason]);
            $success = 'Appointment successfully booked!';
        }
    } catch (PDOException $e) {
        $error = 'Booking failed. ' . $e->getMessage();
    }
}

try {
    // Fetch available doctors for a dropdown
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT d.id, u.full_name FROM doctors d JOIN users u ON d.user_id = u.id");
    $doctors = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - MedsAssist</title>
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
    <h2>Book an Appointment</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"> <?php echo $error; ?> </div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"> <?php echo $success; ?> </div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label for="appointment_date" class="form-label">Appointment Date</label>
            <input type="date" class="form-control" name="appointment_date" required>
        </div>

        <div class="mb-3">
            <label for="appointment_type" class="form-label">Appointment Type</label>
            <select class="form-control" name="appointment_type" required>
                <option value="consultation">Consultation</option>
                <option value="checkup">Check-up</option>
                <option value="emergency">Emergency</option>
                <option value="follow-up">Follow-up</option>
            </select>
        </div>

        <div class="mb-3">
            <label for="reason" class="form-label">Reason</label>
            <textarea class="form-control" name="reason" required></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Book Appointment</button>
    </form>

    <a href="../../dashboards/patient_dashboard.php" class="btn btn-secondary mt-3">Back to Dashboard</a>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

