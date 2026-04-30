<?php
/**
 * Utility Functions
 * Anonymous Complaint & Feedback System
 */

session_start();

/**
 * Sanitize input to prevent XSS attacks
 */
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Generate unique complaint reference ID
 * Format: COMP-YYYY-XXXXXX (random alphanumeric)
 */
function generate_complaint_id() {
    $year = date('Y');
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $random = '';
    for ($i = 0; $i < 6; $i++) {
        $random .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return "COMP-{$year}-{$random}";
}

/**
 * Validate complaint category
 */
function validate_category($category) {
    $valid_categories = ['Academic', 'Infrastructure', 'Harassment', 'General Feedback', 'Other'];
    return in_array($category, $valid_categories);
}

/**
 * Validate email format (optional field)
 */
function validate_email($email) {
    if (empty($email)) return true; // Optional field
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone format (optional field)
 */
function validate_phone($phone) {
    if (empty($phone)) return true; // Optional field
    return preg_match('/^[0-9+\-\s()]{7,20}$/', $phone);
}

/**
 * Check if admin is logged in
 */
function is_admin_logged_in() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Require admin authentication
 */
function require_admin_auth() {
    if (!is_admin_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Get current admin info
 */
function get_current_admin() {
    if (!is_admin_logged_in()) {
        return null;
    }
    return [
        'id' => $_SESSION['admin_id'],
        'username' => $_SESSION['admin_username'] ?? '',
        'full_name' => $_SESSION['admin_name'] ?? ''
    ];
}

/**
 * Format date for display
 */
function format_date($date, $format = 'M d, Y h:i A') {
    return date($format, strtotime($date));
}

/**
 * Get status badge class
 */
function get_status_class($status) {
    $classes = [
        'Submitted' => 'status-submitted',
        'In Review' => 'status-review',
        'Resolved' => 'status-resolved',
        'Closed' => 'status-closed'
    ];
    return $classes[$status] ?? 'status-default';
}

/**
 * Handle file upload with security checks
 */
function handle_file_upload($file, $complaint_id) {
    // Check if file was uploaded
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'path' => null, 'name' => null];
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'File upload failed'];
    }
    
    // Validate file size (max 5MB)
    $max_size = 5 * 1024 * 1024;
    if ($file['size'] > $max_size) {
        return ['success' => false, 'error' => 'File size must be less than 5MB'];
    }
    
    // Validate file type
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'application/msword', 
                      'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        return ['success' => false, 'error' => 'Invalid file type. Allowed: JPG, PNG, GIF, PDF, DOC, DOCX'];
    }
    
    // Create uploads directory if not exists
    $upload_dir = dirname(__DIR__) . '/uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate safe filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $safe_name = $complaint_id . '_' . time() . '.' . strtolower($extension);
    $upload_path = $upload_dir . $safe_name;
    
    // Move file
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        return [
            'success' => true,
            'path' => 'uploads/' . $safe_name,
            'name' => $file['name']
        ];
    }
    
    return ['success' => false, 'error' => 'Failed to save file'];
}

/**
 * Set flash message
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash message
 */
function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * CSRF token generation
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF token validation
 */
function validate_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>
