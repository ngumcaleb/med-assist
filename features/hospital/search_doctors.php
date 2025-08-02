<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'hospital') {
    header('Location: ../../auth/login.php');
    exit();
}

$search_term = '';
$doctors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $search_term = $_POST['search_term'];

    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            SELECT d.id, u.full_name, u.email, u.phone, d.specialty, d.medical_license_number, d.years_experience, d.rating 
            FROM doctors d 
            JOIN users u ON d.user_id = u.id 
            WHERE u.full_name LIKE ? OR d.specialty LIKE ? 
            ORDER BY u.full_name
        ");
        $search = '%' . $search_term . '%';
        $stmt->execute([$search, $search]);
        $doctors = $stmt->fetchAll();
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
    <title>Search Doctors - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-info">
    <div class="container">
        <a class="navbar-brand" href="../../dashboards/hospital_dashboard.php">
            <i class="fas fa-hospital"></i> MedsAssist
        </a>
        <div class="navbar-nav ms-auto">
            <span class="nav-link">Welcome, <?php echo $_SESSION['user_name']; ?></span>
            <a class="nav-link" href="../../auth/logout.php">Logout</a>
        </div>
    </div>
</nav>
<div class="container mt-5">
    <h2>Search Doctors</h2>
    
    <form method="POST" class="mb-4">
        <div class="input-group">
            <input type="text" class="form-control" name="search_term" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Search by name or specialty">
            <button class="btn btn-info" type="submit">Search</button>
        </div>
    </form>

    <?php if ($_SERVER['REQUEST_METHOD'] == 'POST'): ?>
        <?php if (count($doctors) == 0): ?>
            <div class="alert alert-info">No doctors found matching your search.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Specialty</th>
                        <th>License</th>
                        <th>Experience</th>
                        <th>Rating</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($doctors as $doctor): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($doctor['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($doctor['email']); ?></td>
                            <td><?php echo htmlspecialchars($doctor['phone']); ?></td>
                            <td><?php echo htmlspecialchars($doctor['specialty']); ?></td>
                            <td><?php echo htmlspecialchars($doctor['medical_license_number']); ?></td>
                            <td><?php echo htmlspecialchars($doctor['years_experience']); ?> years</td>
                            <td><?php echo htmlspecialchars($doctor['rating']); ?>/5.0</td>
                            <td>
                                <button class="btn btn-sm btn-success">Add to Staff</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    
    <a href="../../dashboards/hospital_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
