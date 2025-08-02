<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'patient') {
    header('Location: ../../auth/login.php');
    exit();
}

$symptoms = '';
$results = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $symptoms = $_POST['symptoms'];

    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM symptoms_conditions WHERE symptom LIKE ?");
        $stmt->execute(['%' . $symptoms . '%']);
        $results = $stmt->fetchAll();
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Symptoms Checker - MedsAssist</title>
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
    <h2>Symptoms Checker</h2>
    <form method="POST">
        <div class="mb-3">
            <label for="symptoms" class="form-label">Enter Symptoms</label>
            <input type="text" class="form-control" name="symptoms" value="<?php echo htmlspecialchars($symptoms); ?>" required>
        </div>
        <button type="submit" class="btn btn-primary">Check Symptoms</button>
    </form>

    <?php if (!empty($results)): ?>
        <h3 class="mt-4">Possible Conditions</h3>
        <ul class="list-group">
            <?php foreach ($results as $result): ?>
                <li class="list-group-item">
                    <strong>Symptom:</strong> <?php echo htmlspecialchars($result['symptom']); ?>
                    <ul>
                    <?php
                    $conditions = json_decode($result['possible_conditions'], true);
                    foreach ($conditions as $condition): ?>
                        <li><strong>Condition:</strong> <?php echo htmlspecialchars($condition); ?></li>
                    <?php endforeach; ?>
                    </ul>
                    <strong>First Aid Advice:</strong> <?php echo htmlspecialchars($result['first_aid_advice']); ?><br>
                    <strong>Severity Level:</strong> <?php echo htmlspecialchars($result['severity_level']); ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php elseif ($_SERVER['REQUEST_METHOD'] == 'POST'): ?>
        <div class="alert alert-info mt-4">No matching symptoms found.</div>
    <?php endif; ?>

    <a href="../../dashboards/patient_dashboard.php" class="btn btn-secondary mt-3">Back to Dashboard</a>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

