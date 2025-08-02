<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'doctor') {
    header('Location: ../../auth/login.php');
    exit();
}

$search_term = '';
$patients = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $search_term = $_POST['search_term'];

    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            SELECT p.id, u.full_name, u.email, u.phone, u.profile_picture, p.age, p.gender, p.blood_group 
            FROM patients p 
            JOIN users u ON p.user_id = u.id 
            WHERE u.full_name LIKE ? OR u.email LIKE ? 
            ORDER BY u.full_name
        ");
        $search = '%' . $search_term . '%';
        $stmt->execute([$search, $search]);
        $patients = $stmt->fetchAll();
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
    <title>Search Patients - MedsAssist</title>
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
    <h2>Search Patients</h2>
    
    <form method="POST" class="mb-4">
        <div class="input-group">
            <input type="text" class="form-control" name="search_term" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Search by name or email">
            <button class="btn btn-success" type="submit">Search</button>
        </div>
    </form>

    <?php if ($_SERVER['REQUEST_METHOD'] == 'POST'): ?>
        <?php if (count($patients) == 0): ?>
            <div class="alert alert-info">No patients found matching your search.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                    <tr>
                        <th>Photo</th>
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
                            <td>
                                <?php if ($patient['profile_picture'] && file_exists('../../uploads/profile_pictures/' . $patient['profile_picture'])): ?>
                                    <img src="../../uploads/profile_pictures/<?php echo htmlspecialchars($patient['profile_picture']); ?>" 
                                         alt="Profile" class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center text-white" 
                                         style="width: 40px; height: 40px; font-size: 16px;">
                                        <?php echo strtoupper(substr($patient['full_name'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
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
    <?php endif; ?>
    
    <a href="../../dashboards/doctor_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
