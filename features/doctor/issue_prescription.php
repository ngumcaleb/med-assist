<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'doctor') {
    header('Location: ../../auth/login.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = $_POST['patient_id'];
    $medications = $_POST['medications'];
    $instructions = $_POST['instructions'];
    $issue_date = $_POST['issue_date'];
    $expiry_date = $_POST['expiry_date'];

    try {
        $pdo = getDBConnection();
        
        // Get doctor ID
        $stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $doctor = $stmt->fetch();
        
        if (!$doctor) {
            $error = 'Doctor record not found.';
        } else {
            // Generate prescription number
            $prescription_number = 'RX' . date('Ymd') . rand(1000, 9999);
            
            $stmt = $pdo->prepare("INSERT INTO prescriptions (patient_id, doctor_id, prescription_number, medications, instructions, issue_date, expiry_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$patient_id, $doctor['id'], $prescription_number, $medications, $instructions, $issue_date, $expiry_date]);
            
            $success = 'Prescription issued successfully! Prescription Number: ' . $prescription_number;
        }
    } catch (PDOException $e) {
        $error = 'Failed to issue prescription: ' . $e->getMessage();
    }
}

try {
    // Fetch patients for dropdown
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT p.id, u.full_name FROM patients p JOIN users u ON p.user_id = u.id");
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
    <title>Issue Prescription - MedsAssist</title>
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
    <h2>Issue Prescription</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label for="patient_id" class="form-label">Patient</label>
            <select class="form-control" name="patient_id" required>
                <option value="">Select Patient</option>
                <?php foreach ($patients as $patient): ?>
                    <option value="<?php echo $patient['id']; ?>"><?php echo htmlspecialchars($patient['full_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="medications" class="form-label">Medications</label>
            <textarea class="form-control" name="medications" rows="4" required placeholder="List medications with dosages"></textarea>
        </div>

        <div class="mb-3">
            <label for="instructions" class="form-label">Instructions</label>
            <textarea class="form-control" name="instructions" rows="3" required placeholder="Instructions for taking the medication"></textarea>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="issue_date" class="form-label">Issue Date</label>
                    <input type="date" class="form-control" name="issue_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="expiry_date" class="form-label">Expiry Date</label>
                    <input type="date" class="form-control" name="expiry_date" required>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-success">Issue Prescription</button>
        <a href="../../dashboards/doctor_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
