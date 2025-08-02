<?php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$user_type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Users - MedsAssist Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .search-filters {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .user-card {
            transition: transform 0.2s;
            border-left: 4px solid #007bff;
        }
        .user-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .user-type-badge {
            font-size: 0.8em;
            padding: 0.25rem 0.5rem;
        }
        .status-badge {
            font-size: 0.75em;
        }
        .loading {
            text-align: center;
            padding: 2rem;
        }
        .no-results {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }
        .pagination-container {
            margin-top: 2rem;
        }
        .user-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .user-actions .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
    </style>
</head>
<body class="admin-dashboard">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="admin_dashboard.php">
            <i class="fas fa-user-shield"></i> MedsAssist Admin
        </a>
        <div class="navbar-nav mx-auto">
            <form class="d-flex" role="search" onsubmit="return performUserSearch(event)">
                <div class="input-group">
                    <input id="search-query" class="form-control search-input" type="search" 
                           placeholder="Search users..." aria-label="Search" 
                           value="<?php echo htmlspecialchars($search_query); ?>">
                    <button class="btn btn-outline-light" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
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

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-search me-2"></i>User Search</h2>
        <a href="admin_dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
        </a>
    </div>

    <!-- Search Filters -->
    <div class="search-filters">
        <div class="row align-items-center">
            <div class="col-md-3">
                <label for="userTypeFilter" class="form-label mb-1">User Type:</label>
                <select class="form-select form-select-sm" id="userTypeFilter" onchange="applyFilters()">
                    <option value="">All Types</option>
                    <option value="patient" <?php echo $user_type_filter === 'patient' ? 'selected' : ''; ?>>Patients</option>
                    <option value="doctor" <?php echo $user_type_filter === 'doctor' ? 'selected' : ''; ?>>Doctors</option>
                    <option value="hospital" <?php echo $user_type_filter === 'hospital' ? 'selected' : ''; ?>>Hospitals</option>
                    <option value="pharmacy" <?php echo $user_type_filter === 'pharmacy' ? 'selected' : ''; ?>>Pharmacies</option>
                    <option value="admin" <?php echo $user_type_filter === 'admin' ? 'selected' : ''; ?>>Admins</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="statusFilter" class="form-label mb-1">Status:</label>
                <select class="form-select form-select-sm" id="statusFilter" onchange="applyFilters()">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    <option value="verified" <?php echo $status_filter === 'verified' ? 'selected' : ''; ?>>Verified</option>
                    <option value="unverified" <?php echo $status_filter === 'unverified' ? 'selected' : ''; ?>>Unverified</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Results per page:</label>
                <select class="form-select form-select-sm" id="limitFilter" onchange="applyFilters()">
                    <option value="20">20</option>
                    <option value="50">50</option>
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary btn-sm mt-3" onclick="clearFilters()">
                    <i class="fas fa-filter me-1"></i>Clear Filters
                </button>
            </div>
        </div>
    </div>

    <!-- Search Results -->
    <div id="search-results">
        <div class="loading">
            <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
            <p class="mt-2">Loading users...</p>
        </div>
    </div>

    <!-- Pagination -->
    <div id="pagination-container" class="pagination-container"></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
let currentPage = 1;
let isLoading = false;

function performUserSearch(event) {
    event.preventDefault();
    const query = document.getElementById('search-query').value.trim();
    
    // Update URL without reloading page
    const url = new URL(window.location);
    if (query) {
        url.searchParams.set('q', query);
    } else {
        url.searchParams.delete('q');
    }
    window.history.pushState({}, '', url);
    
    currentPage = 1;
    loadUsers();
    return false;
}

function applyFilters() {
    currentPage = 1;
    loadUsers();
}

function clearFilters() {
    document.getElementById('search-query').value = '';
    document.getElementById('userTypeFilter').value = '';
    document.getElementById('statusFilter').value = '';
    document.getElementById('limitFilter').value = '20';
    
    // Clear URL parameters
    const url = new URL(window.location);
    url.search = '';
    window.history.pushState({}, '', url);
    
    currentPage = 1;
    loadUsers();
}

function loadUsers(page = 1) {
    if (isLoading) return;
    isLoading = true;
    
    const query = document.getElementById('search-query').value.trim();
    const userType = document.getElementById('userTypeFilter').value;
    const status = document.getElementById('statusFilter').value;
    const limit = document.getElementById('limitFilter').value;
    
    const params = new URLSearchParams({
        page: page,
        limit: limit
    });
    
    if (query) params.append('q', query);
    if (userType) params.append('type', userType);
    if (status) params.append('status', status);
    
    fetch(`api/search_users.php?${params}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayUsers(data.data);
                displayPagination(data.pagination);
                currentPage = data.pagination.current_page;
            } else {
                displayError(data.error || 'Failed to load users');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            displayError('Failed to load users. Please try again.');
        })
        .finally(() => {
            isLoading = false;
        });
}

function displayUsers(users) {
    const container = document.getElementById('search-results');
    
    if (users.length === 0) {
        container.innerHTML = `
            <div class="no-results">
                <i class="fas fa-search fa-3x mb-3"></i>
                <h4>No users found</h4>
                <p>Try adjusting your search criteria or filters.</p>
            </div>
        `;
        return;
    }
    
    let html = '<div class="row">';
    
    users.forEach(user => {
        const userTypeColor = getUserTypeColor(user.user_type);
        const statusBadge = getStatusBadges(user);
        const additionalInfo = getAdditionalInfo(user);
        
        html += `
            <div class="col-md-6 col-lg-4 mb-3">
                <div class="card user-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge user-type-badge" style="background-color: ${userTypeColor};">
                                ${user.user_type.charAt(0).toUpperCase() + user.user_type.slice(1)}
                            </span>
                            <div class="text-end">
                                ${statusBadge}
                            </div>
                        </div>
                        
                        <h6 class="card-title mb-2">
                            <i class="fas fa-user me-1"></i>
                            ${user.full_name}
                        </h6>
                        
                        <div class="mb-2">
                            <small class="text-muted d-block">
                                <i class="fas fa-envelope me-1"></i>
                                ${user.email}
                            </small>
                            ${user.phone ? `
                                <small class="text-muted d-block">
                                    <i class="fas fa-phone me-1"></i>
                                    ${user.phone}
                                </small>
                            ` : ''}
                            ${user.unique_id ? `
                                <small class="text-muted d-block">
                                    <i class="fas fa-id-card me-1"></i>
                                    ID: ${user.unique_id}
                                </small>
                            ` : ''}
                        </div>
                        
                        ${additionalInfo}
                        
                        <div class="user-actions mt-3">
                            <button class="btn btn-outline-primary btn-sm" onclick="viewUser(${user.id})">
                                <i class="fas fa-eye"></i> View
                            </button>
                            <button class="btn btn-outline-warning btn-sm" onclick="editUser(${user.id})">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            ${user.is_active ? 
                                `<button class="btn btn-outline-danger btn-sm" onclick="toggleUserStatus(${user.id}, 'deactivate')">
                                    <i class="fas fa-ban"></i> Deactivate
                                </button>` :
                                `<button class="btn btn-outline-success btn-sm" onclick="toggleUserStatus(${user.id}, 'activate')">
                                    <i class="fas fa-check"></i> Activate
                                </button>`
                            }
                        </div>
                    </div>
                    <div class="card-footer">
                        <small class="text-muted">
                            <i class="fas fa-calendar me-1"></i>
                            Joined: ${formatDate(user.created_at)}
                        </small>
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    container.innerHTML = html;
}

function getUserTypeColor(userType) {
    const colors = {
        'patient': '#28a745',
        'doctor': '#007bff',
        'hospital': '#17a2b8',
        'pharmacy': '#ffc107',
        'admin': '#dc3545'
    };
    return colors[userType] || '#6c757d';
}

function getStatusBadges(user) {
    let badges = '';
    
    if (user.is_active) {
        badges += '<span class="badge bg-success status-badge me-1">Active</span>';
    } else {
        badges += '<span class="badge bg-secondary status-badge me-1">Inactive</span>';
    }
    
    if (user.is_verified) {
        badges += '<span class="badge bg-primary status-badge">Verified</span>';
    } else {
        badges += '<span class="badge bg-warning status-badge">Unverified</span>';
    }
    
    return badges;
}

function getAdditionalInfo(user) {
    if (!user.additional_info && !user.extra_info) {
        return '';
    }
    
    let info = '<div class="additional-info mb-2">';
    
    if (user.additional_info) {
        let label = '';
        switch (user.user_type) {
            case 'doctor':
                label = 'License:';
                break;
            case 'hospital':
                label = 'Hospital:';
                break;
            case 'pharmacy':
                label = 'Pharmacy:';
                break;
        }
        info += `<small class="text-muted d-block"><strong>${label}</strong> ${user.additional_info}</small>`;
    }
    
    if (user.extra_info) {
        let label = '';
        switch (user.user_type) {
            case 'doctor':
                label = 'Specialty:';
                break;
            case 'hospital':
                label = 'Specializations:';
                break;
            case 'pharmacy':
                label = 'License:';
                break;
        }
        info += `<small class="text-muted d-block"><strong>${label}</strong> ${user.extra_info}</small>`;
    }
    
    info += '</div>';
    return info;
}

function displayPagination(pagination) {
    const container = document.getElementById('pagination-container');
    
    if (pagination.total_pages <= 1) {
        container.innerHTML = '';
        return;
    }
    
    let html = '<nav aria-label="Search results pagination"><ul class="pagination justify-content-center">';
    
    // Previous button
    if (pagination.has_prev) {
        html += `<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(${pagination.current_page - 1})">Previous</a></li>`;
    } else {
        html += '<li class="page-item disabled"><span class="page-link">Previous</span></li>';
    }
    
    // Page numbers
    const startPage = Math.max(1, pagination.current_page - 2);
    const endPage = Math.min(pagination.total_pages, pagination.current_page + 2);
    
    if (startPage > 1) {
        html += '<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(1)">1</a></li>';
        if (startPage > 2) {
            html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    for (let i = startPage; i <= endPage; i++) {
        if (i === pagination.current_page) {
            html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
        } else {
            html += `<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(${i})">${i}</a></li>`;
        }
    }
    
    if (endPage < pagination.total_pages) {
        if (endPage < pagination.total_pages - 1) {
            html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        html += `<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(${pagination.total_pages})">${pagination.total_pages}</a></li>`;
    }
    
    // Next button
    if (pagination.has_next) {
        html += `<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(${pagination.current_page + 1})">Next</a></li>`;
    } else {
        html += '<li class="page-item disabled"><span class="page-link">Next</span></li>';
    }
    
    html += '</ul></nav>';
    
    // Add results info
    html += `<div class="text-center mt-2">
        <small class="text-muted">
            Showing ${(pagination.current_page - 1) * pagination.per_page + 1} to 
            ${Math.min(pagination.current_page * pagination.per_page, pagination.total_records)} 
            of ${pagination.total_records} results
        </small>
    </div>`;
    
    container.innerHTML = html;
}

function displayError(message) {
    const container = document.getElementById('search-results');
    container.innerHTML = `
        <div class="alert alert-danger" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            ${message}
        </div>
    `;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric' 
    });
}

// User action functions (placeholder - implement as needed)
function viewUser(userId) {
    alert('View user functionality - User ID: ' + userId);
    // Implement user details modal or redirect to user details page
}

function editUser(userId) {
    alert('Edit user functionality - User ID: ' + userId);
    // Implement user edit modal or redirect to edit page
}

function toggleUserStatus(userId, action) {
    if (confirm(`Are you sure you want to ${action} this user?`)) {
        // Implement API call to toggle user status
        alert(`${action} user functionality - User ID: ` + userId);
        // After successful API call, reload users
        // loadUsers(currentPage);
    }
}

// Load users when page loads
document.addEventListener('DOMContentLoaded', function() {
    loadUsers();
});
</script>
</body>
</html>
