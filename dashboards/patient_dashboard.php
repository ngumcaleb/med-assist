<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'patient') {
    header('Location: ../auth/login.php');
    exit();
}

// Get patient data and stats
try {
    $pdo = getDBConnection();
    
    // Get patient ID
    $stmt = $pdo->prepare("SELECT p.*, u.* FROM patients p JOIN users u ON p.user_id = u.id WHERE u.id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $patient_data = $stmt->fetch();
    
    if ($patient_data) {
        $patient_id = $patient_data['id'];
        
        // Get appointment count
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM appointments WHERE patient_id = ?");
        $stmt->execute([$patient_id]);
        $appointment_count = $stmt->fetch()['count'];
        
        // Get prescription count
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM prescriptions WHERE patient_id = ?");
        $stmt->execute([$patient_id]);
        $prescription_count = $stmt->fetch()['count'];
        
        // Get medical record count
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM medical_records WHERE patient_id = ?");
        $stmt->execute([$patient_id]);
        $medical_record_count = $stmt->fetch()['count'];
        
        // Get recent appointments
        $stmt = $pdo->prepare("
            SELECT a.*, d.specialty, u.full_name as doctor_name, h.hospital_name
            FROM appointments a
            LEFT JOIN doctors d ON a.doctor_id = d.id
            LEFT JOIN users u ON d.user_id = u.id
            LEFT JOIN hospitals h ON a.hospital_id = h.id
            WHERE a.patient_id = ?
            ORDER BY a.appointment_date DESC
            LIMIT 3
        ");
        $stmt->execute([$patient_id]);
        $recent_appointments = $stmt->fetchAll();
        
        // Get unread notifications
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$_SESSION['user_id']]);
        $notification_count = $stmt->fetch()['count'];
        
    } else {
        // Create patient record if doesn't exist
        $stmt = $pdo->prepare("INSERT INTO patients (user_id) VALUES (?)");
        $stmt->execute([$_SESSION['user_id']]);
        $patient_id = $pdo->lastInsertId();
        
        $appointment_count = 0;
        $prescription_count = 0;
        $medical_record_count = 0;
        $recent_appointments = [];
        $notification_count = 0;
    }
    
} catch (PDOException $e) {
    $appointment_count = 0;
    $prescription_count = 0;
    $medical_record_count = 0;
    $recent_appointments = [];
    $notification_count = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        /* Enhanced Search Bar Styling */
        .search-container {
            max-width: 400px;
            position: relative;
        }
        
        .search-input {
            border-radius: 25px !important;
            border: 2px solid rgba(255, 255, 255, 0.3) !important;
            background: rgba(255, 255, 255, 0.15) !important;
            backdrop-filter: blur(10px);
            color: white !important;
            padding: 12px 20px !important;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .search-input::placeholder {
            color: rgba(255, 255, 255, 0.8) !important;
        }
        
        .search-input:focus {
            border-color: rgba(255, 255, 255, 0.6) !important;
            background: rgba(255, 255, 255, 0.25) !important;
            box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.15) !important;
            transform: translateY(-1px);
        }
        
        .search-btn {
            border-radius: 20px !important;
            border: 2px solid rgba(255, 255, 255, 0.4) !important;
            background: rgba(255, 255, 255, 0.2) !important;
            color: white !important;
            padding: 10px 16px !important;
            transition: all 0.3s ease;
            margin-left: -1px;
        }
        
        .search-btn:hover {
            background: rgba(255, 255, 255, 0.3) !important;
            border-color: rgba(255, 255, 255, 0.6) !important;
            color: white !important;
            transform: translateY(-1px);
        }
        
        .search-dropdown {
            position: absolute;
            top: calc(100% + 5px);
            left: 0;
            right: 0;
            background: white;
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            max-height: 400px;
            overflow-y: auto;
            z-index: 1050;
            opacity: 0;
            transform: translateY(-10px);
            transition: all 0.3s ease;
        }
        
        .search-dropdown.show {
            opacity: 1;
            transform: translateY(0);
        }
        .search-result-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            border-radius: 10px;
            margin: 5px 10px;
        }
        
        .search-result-item:hover {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            transform: translateX(5px);
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .search-result-item:last-child {
            border-bottom: none;
        }
        
        .search-result-item:first-child {
            margin-top: 10px;
        }
        
        .search-result-item:last-child {
            margin-bottom: 10px;
        }
        .search-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            margin-right: 12px;
            font-size: 16px;
        }
        .search-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }
        .search-result-info {
            flex: 1;
        }
        .search-result-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 2px;
        }
        .search-result-type {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
        }
        .search-result-email {
            font-size: 11px;
            color: #888;
        }
        .user-type-doctor { background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); }
        .user-type-hospital { background: linear-gradient(135deg, #17a2b8 0%, #117a8b 100%); }
        .user-type-pharmacy { background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); }
        .user-type-patient { background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%); }
        .search-loading {
            text-align: center;
            padding: 20px;
            color: #666;
        }
        .search-no-results {
            text-align: center;
            padding: 20px;
            color: #999;
        }
    </style>
</head>
<body class="patient-dashboard">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="fas fa-heartbeat"></i> MedsAssist
        </a>
        <div class="navbar-nav mx-auto">
            <form class="d-flex" role="search" id="searchForm">
                <div class="search-container">
                    <div class="input-group position-relative">
                        <input class="form-control search-input" type="search" id="globalSearchInput" 
                               placeholder="🔍 Search doctors, hospitals..." aria-label="Search">
                        <button class="btn search-btn" type="button" id="searchButton">
                            <i class="fas fa-search"></i>
                        </button>
                        <div id="searchResults" class="search-dropdown"></div>
                    </div>
                </div>
            </form>
        </div>
        <div class="navbar-nav ms-auto">
            <span class="nav-link">Welcome, <?php echo $_SESSION['user_name']; ?></span>
            <a class="nav-link" href="../user/profile.php" title="Profile">
                <i class="fas fa-user-circle fa-lg"></i>
            </a>
            <a class="nav-link" href="../auth/logout.php">Logout</a>
        </div>
    </div>
</nav>
<div class="patient-content">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2 class="dashboard-title mb-0">Patient Dashboard</h2>
                <?php if ($notification_count > 0): ?>
                <div class="notification-alert">
                    <a href="../features/patient/notifications.php" class="btn btn-outline-warning btn-sm">
                        <i class="fas fa-bell"></i> <?php echo $notification_count; ?> New Notifications
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Health Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card text-center">
                <div class="card-body">
                    <i class="fas fa-calendar-alt fa-2x text-info mb-2"></i>
                    <h3 class="text-info"><?php echo $appointment_count; ?></h3>
                    <p class="card-text">Total Appointments</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card text-center">
                <div class="card-body">
                    <i class="fas fa-prescription-bottle fa-2x text-primary mb-2"></i>
                    <h3 class="text-primary"><?php echo $prescription_count; ?></h3>
                    <p class="card-text">Prescriptions</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card text-center">
                <div class="card-body">
                    <i class="fas fa-file-medical-alt fa-2x text-success mb-2"></i>
                    <h3 class="text-success"><?php echo $medical_record_count; ?></h3>
                    <p class="card-text">Medical Records</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card text-center">
                <div class="card-body">
                    <i class="fas fa-heart fa-2x text-danger mb-2"></i>
                    <h3 class="text-danger">Good</h3>
                    <p class="card-text">Health Status</p>
                </div>
            </div>
        </div>
    </div>
    <div class="row g-4">
        <div class="col-lg-4 col-md-6">
            <div class="card h-100 dashboard-card floating">
                <div class="card-body d-flex flex-column text-center">
                    <i class="fas fa-prescription-bottle-alt fa-3x text-primary mb-3"></i>
                    <h5 class="card-title">View Prescriptions</h5>
                    <p class="card-text flex-grow-1">Check your active and past prescriptions.</p>
                    <a href="../features/patient/view_prescriptions.php" class="btn btn-primary"><i class="fas fa-eye me-2"></i>View</a>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="card h-100 dashboard-card floating">
                <div class="card-body d-flex flex-column text-center">
                    <i class="fas fa-file-medical fa-3x text-success mb-3"></i>
                    <h5 class="card-title">Medical History</h5>
                    <p class="card-text flex-grow-1">Access your medical records and history.</p>
                    <a href="../features/patient/medical_history.php" class="btn btn-success"><i class="fas fa-history me-2"></i>View</a>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="card h-100 dashboard-card floating">
                <div class="card-body d-flex flex-column text-center">
                    <i class="fas fa-calendar-plus fa-3x text-info mb-3"></i>
                    <h5 class="card-title">Book Appointments</h5>
                    <p class="card-text flex-grow-1">Schedule and manage your appointments.</p>
                    <a href="../features/patient/book_appointments.php" class="btn btn-info"><i class="fas fa-plus me-2"></i>Book</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row g-4 mt-4">
        <div class="col-lg-4 col-md-6">
            <div class="card h-100 dashboard-card floating">
                <div class="card-body d-flex flex-column text-center">
                    <i class="fas fa-thermometer-half fa-3x text-warning mb-3"></i>
                    <h5 class="card-title">Symptoms Checker</h5>
                    <p class="card-text flex-grow-1">Check symptoms and get first aid advice.</p>
                    <a href="../features/patient/symptoms_checker.php" class="btn btn-warning"><i class="fas fa-search me-2"></i>Check</a>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="card h-100 dashboard-card floating">
                <div class="card-body d-flex flex-column text-center">
                    <i class="fas fa-user-md fa-3x text-purple mb-3" style="color: #6f42c1;"></i>
                    <h5 class="card-title">Find Doctors</h5>
                    <p class="card-text flex-grow-1">Search and find doctors by specialty.</p>
                    <a href="#" class="btn btn-outline-primary"><i class="fas fa-search me-2"></i>Search</a>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="card h-100 dashboard-card floating">
                <div class="card-body d-flex flex-column text-center">
                    <i class="fas fa-comments fa-3x text-primary mb-3"></i>
                    <h5 class="card-title">Chat with Healthcare</h5>
                    <p class="card-text flex-grow-1">Communicate with doctors and hospitals.</p>
                    <a href="../features/patient/chat.php" class="btn btn-primary"><i class="fas fa-comment-dots me-2"></i>Chat</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Activity Section -->
    <div class="row mt-5">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Recent Appointments</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_appointments)): ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-calendar-times fa-3x mb-3"></i>
                            <p>No recent appointments found.</p>
                            <a href="../features/patient/book_appointments.php" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus me-1"></i>Book Your First Appointment
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_appointments as $appointment): ?>
                            <div class="d-flex justify-content-between align-items-center border-bottom py-3">
                                <div>
                                    <h6 class="mb-1">
                                        <?php echo $appointment['doctor_name'] ? htmlspecialchars($appointment['doctor_name']) : 'TBD'; ?>
                                        <?php if ($appointment['specialty']): ?>
                                            <small class="text-muted">(<?php echo htmlspecialchars($appointment['specialty']); ?>)</small>
                                        <?php endif; ?>
                                    </h6>
                                    <p class="mb-1 text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('M d, Y g:i A', strtotime($appointment['appointment_date'])); ?>
                                    </p>
                                    <small class="text-muted">
                                        Type: <?php echo ucfirst($appointment['appointment_type']); ?>
                                        <?php if ($appointment['hospital_name']): ?>
                                            | <?php echo htmlspecialchars($appointment['hospital_name']); ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <div>
                                    <span class="badge bg-<?php 
                                        echo $appointment['status'] === 'confirmed' ? 'success' : 
                                            ($appointment['status'] === 'pending' ? 'warning' : 
                                            ($appointment['status'] === 'cancelled' ? 'danger' : 'info')); 
                                    ?>">
                                        <?php echo ucfirst($appointment['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="text-center mt-3">
                            <a href="../features/patient/my_appointments.php" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-list me-1"></i>View All Appointments
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions Sidebar -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="../features/patient/emergency.php" class="btn btn-danger btn-sm">
                            <i class="fas fa-ambulance me-2"></i>Emergency Services
                        </a>
                        <a href="../features/patient/find_doctors.php" class="btn btn-info btn-sm">
                            <i class="fas fa-user-md me-2"></i>Find Nearby Doctors
                        </a>
                        <a href="../features/patient/medication_reminders.php" class="btn btn-warning btn-sm">
                            <i class="fas fa-bell me-2"></i>Medication Reminders
                        </a>
                        <a href="../features/patient/health_tracking.php" class="btn btn-success btn-sm">
                            <i class="fas fa-chart-line me-2"></i>Health Tracking
                        </a>
                        <a href="../features/patient/insurance.php" class="btn btn-secondary btn-sm">
                            <i class="fas fa-shield-alt me-2"></i>Insurance Info
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Health Tips Card -->
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-lightbulb me-2"></i>Health Tip of the Day</h5>
                </div>
                <div class="card-body">
                    <div class="text-center">
                        <i class="fas fa-heart fa-2x text-danger mb-2"></i>
                        <p class="small mb-2">"Drink at least 8 glasses of water daily to maintain proper hydration and support your body's vital functions."</p>
                        <small class="text-muted">- MedsAssist Health Team</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.stats-card {
    border: none;
    border-radius: 15px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
}

.stats-card:hover {
    transform: translateY(-5px);
}

.notification-alert .btn {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

.dashboard-card {
    transition: all 0.3s ease;
    border-radius: 15px;
    border: none;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.dashboard-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.patient-content {
    padding: 2rem;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: calc(100vh - 76px);
}

.patient-content .card {
    backdrop-filter: blur(10px);
    background: rgba(255, 255, 255, 0.95);
}

.dashboard-title {
    color: white;
    font-weight: 300;
    margin-bottom: 2rem;
}

.search-dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #ddd;
    border-radius: 0 0 8px 8px;
    max-height: 400px;
    overflow-y: auto;
    z-index: 1000;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.search-result-item {
    display: flex;
    align-items: center;
    padding: 12px 15px;
    border-bottom: 1px solid #eee;
    cursor: pointer;
    transition: background-color 0.2s;
}

.search-result-item:hover {
    background-color: #f8f9fa;
}

.search-result-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    margin-right: 12px;
    flex-shrink: 0;
}

.search-result-avatar img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
}

.search-result-placeholder {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    margin-right: 12px;
}

.search-result-info {
    flex: 1;
}

.search-result-name {
    font-weight: 600;
    margin-bottom: 4px;
}

.search-result-type {
    color: #6c757d;
    font-size: 14px;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const searchInput = document.getElementById('globalSearchInput');
    const searchResults = document.getElementById('searchResults');
    let searchTimeout;

    searchInput.addEventListener('input', function() {
        const query = this.value.trim();
        
        clearTimeout(searchTimeout);
        
        if (query.length < 2) {
            hideDropdown();
            return;
        }
        
        searchTimeout = setTimeout(() => {
            fetch(`../api/search_users.php?query=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    displaySearchResults(data);
                })
                .catch(error => {
                    console.error('Search error:', error);
                });
        }, 300);
    });

    function displaySearchResults(users) {
        if (users.length === 0) {
            searchResults.innerHTML = '<div class="search-no-results"><i class="fas fa-search"></i><br>No results found</div>';
            showDropdown();
            return;
        }
        
        let html = '';
        users.forEach(user => {
            let avatarHtml = '';
            if (user.profile_picture) {
                avatarHtml = `<img src="../uploads/profile_pictures/${user.profile_picture}" alt="Profile">`;
            } else {
                avatarHtml = `<div class="search-avatar user-type-${user.user_type}">${user.full_name.charAt(0).toUpperCase()}</div>`;
            }
            
            html += `
                <div class="search-result-item" onclick="viewUserProfile(${user.id})">
                    ${avatarHtml}
                    <div class="search-result-info">
                        <div class="search-result-name">${user.full_name}</div>
                        <div class="search-result-type">${user.user_type.charAt(0).toUpperCase() + user.user_type.slice(1)}</div>
                    </div>
                </div>
            `;
        });
        
        searchResults.innerHTML = html;
        showDropdown();
    }
    
    function showDropdown() {
        searchResults.style.display = 'block';
        setTimeout(() => {
            searchResults.classList.add('show');
        }, 10);
    }
    
    function hideDropdown() {
        searchResults.classList.remove('show');
        setTimeout(() => {
            searchResults.style.display = 'none';
        }, 300);
    }

    function viewUserProfile(userId) {
        window.open(`../features/patient/user_details.php?id=${userId}`, '_blank');
        hideDropdown();
        searchInput.value = '';
    }

    // Hide search results when clicking outside
    document.addEventListener('click', function(event) {
        if (!event.target.closest('#searchForm')) {
            hideDropdown();
        }
    });
    
    // Show loading state
    function showLoadingState() {
        searchResults.innerHTML = '<div class="search-loading"><i class="fas fa-spinner fa-spin"></i><br>Searching...</div>';
        showDropdown();
    }
</script>
</body>
</html>
