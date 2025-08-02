<?php
session_start();
require_once '../../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

header('Content-Type: application/json');

try {
    $pdo = getDBConnection();
    
    $search_term = isset($_GET['q']) ? trim($_GET['q']) : '';
    $user_type = isset($_GET['type']) ? $_GET['type'] : '';
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? min(50, max(10, intval($_GET['limit']))) : 20;
    $offset = ($page - 1) * $limit;
    
    // Build the base query
    $query = "SELECT u.id, u.user_type, u.email, u.full_name, u.phone, u.address, 
                     u.is_verified, u.is_active, u.unique_id, u.created_at,
                     CASE 
                        WHEN u.user_type = 'doctor' THEN d.medical_license_number
                        WHEN u.user_type = 'hospital' THEN h.hospital_name
                        WHEN u.user_type = 'pharmacy' THEN p.pharmacy_name
                        ELSE NULL
                     END as additional_info,
                     CASE 
                        WHEN u.user_type = 'doctor' THEN d.specialty
                        WHEN u.user_type = 'hospital' THEN h.specializations
                        WHEN u.user_type = 'pharmacy' THEN p.license_number
                        ELSE NULL
                     END as extra_info
              FROM users u
              LEFT JOIN doctors d ON u.id = d.user_id AND u.user_type = 'doctor'
              LEFT JOIN hospitals h ON u.id = h.user_id AND u.user_type = 'hospital'
              LEFT JOIN pharmacies p ON u.id = p.user_id AND u.user_type = 'pharmacy'
              WHERE 1=1";
    
    $params = [];
    
    // Add search term filter
    if (!empty($search_term)) {
        $query .= " AND (u.full_name LIKE :search 
                        OR u.email LIKE :search 
                        OR u.phone LIKE :search 
                        OR u.unique_id LIKE :search
                        OR (u.user_type = 'doctor' AND d.medical_license_number LIKE :search)
                        OR (u.user_type = 'doctor' AND d.specialty LIKE :search)
                        OR (u.user_type = 'hospital' AND h.hospital_name LIKE :search)
                        OR (u.user_type = 'hospital' AND h.specializations LIKE :search)
                        OR (u.user_type = 'pharmacy' AND p.pharmacy_name LIKE :search))";
        $params['search'] = '%' . $search_term . '%';
    }
    
    // Add user type filter
    if (!empty($user_type) && in_array($user_type, ['patient', 'doctor', 'hospital', 'pharmacy', 'admin'])) {
        $query .= " AND u.user_type = :user_type";
        $params['user_type'] = $user_type;
    }
    
    // Add status filter
    if ($status === 'active') {
        $query .= " AND u.is_active = 1";
    } elseif ($status === 'inactive') {
        $query .= " AND u.is_active = 0";
    } elseif ($status === 'verified') {
        $query .= " AND u.is_verified = 1";
    } elseif ($status === 'unverified') {
        $query .= " AND u.is_verified = 0";
    }
    
    // Get total count for pagination
    $count_query = "SELECT COUNT(*) as total FROM (" . $query . ") as count_table";
    $count_stmt = $pdo->prepare($count_query);
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetch()['total'];
    
    // Add pagination to main query
    $query .= " ORDER BY u.created_at DESC LIMIT :limit OFFSET :offset";
    $params['limit'] = $limit;
    $params['offset'] = $offset;
    
    $stmt = $pdo->prepare($query);
    
    // Bind parameters with correct types
    foreach ($params as $key => $value) {
        if ($key === 'limit' || $key === 'offset') {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
    }
    
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    // Calculate pagination info
    $total_pages = ceil($total_records / $limit);
    
    echo json_encode([
        'success' => true,
        'data' => $users,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_records' => $total_records,
            'per_page' => $limit,
            'has_next' => $page < $total_pages,
            'has_prev' => $page > 1
        ],
        'filters' => [
            'search_term' => $search_term,
            'user_type' => $user_type,
            'status' => $status
        ]
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}
?>
