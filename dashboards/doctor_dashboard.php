<?php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'doctor') {
    header('Location: ../auth/login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - MedsAssist</title>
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
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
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
        .user-type-doctor { background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); }
        .user-type-hospital { background: linear-gradient(135deg, #17a2b8 0%, #117a8b 100%); }
        .user-type-pharmacy { background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); }
        .user-type-patient { background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%); }
    </style>
</head>
<body class="doctor-dashboard">
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="fas fa-stethoscope"></i> MedsAssist
        </a>
        <div class="navbar-nav mx-auto">
            <form class="d-flex" role="search" id="searchForm">
                <div class="search-container">
                    <div class="input-group position-relative">
                        <input class="form-control search-input" type="search" id="globalSearchInput" 
                               placeholder="🔍 Search patients, hospitals..." aria-label="Search">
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
<div class="doctor-content">
    <h2 class="dashboard-title">Doctor Dashboard</h2>
    <div class="row g-4">
        <div class="col-lg-4 col-md-6">
            <div class="card h-100 dashboard-card floating">
                <div class="card-body d-flex flex-column text-center">
                    <i class="fas fa-users fa-3x text-success mb-3"></i>
                    <h5 class="card-title">Manage Patients</h5>
                    <p class="card-text flex-grow-1">Access and manage patient records.</p>
                    <a href="../features/doctor/manage_patients.php" class="btn btn-success">Manage</a>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="card h-100 dashboard-card floating">
                <div class="card-body d-flex flex-column text-center">
                    <i class="fas fa-prescription fa-3x text-success mb-3"></i>
                    <h5 class="card-title">Issue Prescriptions</h5>
                    <p class="card-text flex-grow-1">Create and manage prescriptions for patients.</p>
                    <a href="../features/doctor/issue_prescription.php" class="btn btn-success">Issue</a>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="card h-100 dashboard-card floating">
                <div class="card-body d-flex flex-column text-center">
                    <i class="fas fa-comments fa-3x text-success mb-3"></i>
                    <h5 class="card-title">Chat with Patients</h5>
                    <p class="card-text flex-grow-1">Communicate with your patients.</p>
                    <a href="../features/doctor/chat.php" class="btn btn-success">Chat</a>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const searchInput = document.getElementById('globalSearchInput');
    const searchResults = document.getElementById('searchResults');
    let searchTimeout;

    searchInput.addEventListener('input', function() {
        const query = this.value.trim();
        
        clearTimeout(searchTimeout);
        
        if (query.length < 2) {
            searchResults.style.display = 'none';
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
            searchResults.innerHTML = '<div class="p-3 text-center text-muted">No results found</div>';
            searchResults.style.display = 'block';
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
        searchResults.style.display = 'block';
    }

    function viewUserProfile(userId) {
        // For doctors, we might want to redirect to patient details or chat
        window.open(`../features/doctor/patient_details.php?id=${userId}`, '_blank');
        searchResults.style.display = 'none';
        searchInput.value = '';
    }

    // Hide search results when clicking outside
    document.addEventListener('click', function(event) {
        if (!event.target.closest('#searchForm')) {
            searchResults.style.display = 'none';
        }
    });
</script>
</body>
</html>

