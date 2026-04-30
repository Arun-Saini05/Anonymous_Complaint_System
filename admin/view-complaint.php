<?php
/**
 * Admin View/Manage Single Complaint
 * Anonymous Complaint & Feedback System
 */

require_once '../config/db.php';
require_once '../config/functions.php';

require_admin_auth();

$admin = get_current_admin();
$complaint = null;
$responses = [];
$error = '';
$success = '';

$complaint_id = (int)($_GET['id'] ?? 0);

if (!$complaint_id) {
    header('Location: complaints.php');
    exit;
}

try {
    $pdo = getDBConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
            $error = 'Invalid request. Please try again.';
        } else {
            // Update status
            if (isset($_POST['update_status'])) {
                $new_status = $_POST['new_status'] ?? '';
                $valid_statuses = ['Submitted', 'In Review', 'Resolved', 'Closed'];
                
                if (in_array($new_status, $valid_statuses)) {
                    // Get old status
                    $stmt = $pdo->prepare("SELECT status FROM complaints WHERE id = ?");
                    $stmt->execute([$complaint_id]);
                    $old_status = $stmt->fetchColumn();
                    
                    // Update
                    $stmt = $pdo->prepare("UPDATE complaints SET status = ? WHERE id = ?");
                    $stmt->execute([$new_status, $complaint_id]);
                    
                    // Log status change
                    $stmt = $pdo->prepare("
                        INSERT INTO status_history (complaint_id, admin_id, old_status, new_status)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([$complaint_id, $admin['id'], $old_status, $new_status]);
                    
                    $success = 'Status updated successfully.';
                }
            }
            
            // Add response
            if (isset($_POST['add_response'])) {
                $response_text = trim($_POST['response_text'] ?? '');
                $is_internal = isset($_POST['is_internal']) ? 1 : 0;
                
                if (strlen($response_text) >= 5) {
                    $stmt = $pdo->prepare("
                        INSERT INTO complaint_responses (complaint_id, admin_id, response_text, is_internal_note)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([$complaint_id, $admin['id'], $response_text, $is_internal]);
                    
                    $success = 'Response added successfully.';
                } else {
                    $error = 'Response must be at least 5 characters.';
                }
            }
        }
    }
    
    // Fetch complaint
    $stmt = $pdo->prepare("
        SELECT * FROM complaints WHERE id = ?
    ");
    $stmt->execute([$complaint_id]);
    $complaint = $stmt->fetch();
    
    if (!$complaint) {
        header('Location: complaints.php');
        exit;
    }
    
    // Fetch responses
    $stmt = $pdo->prepare("
        SELECT cr.*, a.full_name as admin_name
        FROM complaint_responses cr
        JOIN admins a ON cr.admin_id = a.id
        WHERE cr.complaint_id = ?
        ORDER BY cr.created_at DESC
    ");
    $stmt->execute([$complaint_id]);
    $responses = $stmt->fetchAll();
    
    // Get pending count for sidebar
    $stmt = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Submitted'");
    $pending_count = $stmt->fetchColumn();
    
} catch (PDOException $e) {
    error_log("View complaint error: " . $e->getMessage());
    $error = 'An error occurred. Please try again.';
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>View Complaint - Admin Panel</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar Overlay (Mobile) -->
        <div class="sidebar-overlay" onclick="toggleSidebar()"></div>
        
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="dashboard.php" class="sidebar-logo">
                    <div class="logo-icon">🔐</div>
                    <span class="logo-text">Admin Panel</span>
                </a>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Menu</div>
                </div>
                
                <a href="dashboard.php" class="nav-item">
                    <span class="nav-item-icon">📊</span>
                    Dashboard
                </a>
                
                <a href="complaints.php" class="nav-item active">
                    <span class="nav-item-icon">📋</span>
                    Complaints
                    <?php if ($pending_count > 0): ?>
                        <span class="nav-item-badge"><?php echo $pending_count; ?></span>
                    <?php endif; ?>
                </a>
                
                <div class="nav-section" style="margin-top: auto;">
                    <div class="nav-section-title">Account</div>
                </div>
                
                <a href="logout.php" class="nav-item">
                    <span class="nav-item-icon">🚪</span>
                    Logout
                </a>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="admin-main">
            <!-- Header -->
            <header class="admin-header">
                <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
                <h1>
                    <a href="complaints.php" style="color: var(--gray-500); text-decoration: none;">← </a>
                    <?php echo htmlspecialchars($complaint['reference_id']); ?>
                </h1>
                <div class="admin-header-actions">
                    <div class="admin-user">
                        <div class="admin-avatar"><?php echo strtoupper(substr($admin['full_name'], 0, 1)); ?></div>
                    </div>
                </div>
            </header>
            
            <!-- Content -->
            <div class="admin-content">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <span class="alert-icon">✕</span>
                        <div class="alert-content"><?php echo htmlspecialchars($error); ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <span class="alert-icon">✓</span>
                        <div class="alert-content"><?php echo htmlspecialchars($success); ?></div>
                    </div>
                <?php endif; ?>
                
                <!-- Complaint Details -->
                <div class="complaint-detail-card">
                    <div class="complaint-detail-header">
                        <div>
                            <h2 style="margin-bottom: var(--spacing-sm);"><?php echo htmlspecialchars($complaint['reference_id']); ?></h2>
                            <div style="display: flex; gap: var(--spacing-md); flex-wrap: wrap; color: var(--gray-500);">
                                <span>📁 <?php echo htmlspecialchars($complaint['category']); ?></span>
                                <span>📅 <?php echo format_date($complaint['created_at']); ?></span>
                            </div>
                        </div>
                        
                        <!-- Status Update Form -->
                        <form method="POST" style="display: flex; gap: var(--spacing-sm); align-items: center;">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            <input type="hidden" name="update_status" value="1">
                            <select name="new_status" class="filter-select">
                                <option value="Submitted" <?php echo $complaint['status'] === 'Submitted' ? 'selected' : ''; ?>>Submitted</option>
                                <option value="In Review" <?php echo $complaint['status'] === 'In Review' ? 'selected' : ''; ?>>In Review</option>
                                <option value="Resolved" <?php echo $complaint['status'] === 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                                <option value="Closed" <?php echo $complaint['status'] === 'Closed' ? 'selected' : ''; ?>>Closed</option>
                            </select>
                            <button type="submit" class="btn btn-primary">Update Status</button>
                        </form>
                    </div>
                    
                    <div class="complaint-detail-body">
                        <!-- Contact Info (if provided) -->
                        <?php if ($complaint['contact_email'] || $complaint['contact_phone']): ?>
                        <div class="complaint-detail-section">
                            <h4>Contact Information</h4>
                            <div class="alert alert-info" style="margin: 0;">
                                <span class="alert-icon">📧</span>
                                <div class="alert-content">
                                    <?php if ($complaint['contact_email']): ?>
                                        <div>Email: <strong><?php echo htmlspecialchars($complaint['contact_email']); ?></strong></div>
                                    <?php endif; ?>
                                    <?php if ($complaint['contact_phone']): ?>
                                        <div>Phone: <strong><?php echo htmlspecialchars($complaint['contact_phone']); ?></strong></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Description -->
                        <div class="complaint-detail-section">
                            <h4>Complaint Description</h4>
                            <div class="complaint-description">
                                <?php echo nl2br(htmlspecialchars($complaint['description'])); ?>
                            </div>
                        </div>
                        
                        <!-- Attachment -->
                        <?php if ($complaint['attachment_path']): ?>
                        <div class="complaint-detail-section">
                            <h4>Attachment</h4>
                            <a href="../<?php echo htmlspecialchars($complaint['attachment_path']); ?>" target="_blank" class="btn btn-secondary">
                                📎 <?php echo htmlspecialchars($complaint['attachment_name']); ?>
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Add Response -->
                        <div class="response-form">
                            <h4>Add Response</h4>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <input type="hidden" name="add_response" value="1">
                                
                                <div class="form-group">
                                    <textarea 
                                        name="response_text" 
                                        class="form-textarea" 
                                        placeholder="Write your response here..."
                                        rows="4"
                                        required
                                    ></textarea>
                                </div>
                                
                                <div style="display: flex; gap: var(--spacing-md); align-items: center; flex-wrap: wrap;">
                                    <label style="display: flex; align-items: center; gap: var(--spacing-xs); cursor: pointer;">
                                        <input type="checkbox" name="is_internal" value="1">
                                        <span>Internal note (not visible to complainant)</span>
                                    </label>
                                    <button type="submit" class="btn btn-primary">Send Response</button>
                                </div>
                            </form>
                        </div>
                        
                        <!-- Previous Responses -->
                        <?php if (!empty($responses)): ?>
                        <div class="complaint-detail-section mt-xl">
                            <h4>Response History</h4>
                            <div class="response-timeline">
                                <?php foreach ($responses as $response): ?>
                                <div class="timeline-item">
                                    <div class="timeline-dot" style="<?php echo $response['is_internal_note'] ? 'background: var(--gray-400);' : ''; ?>"></div>
                                    <div class="timeline-date">
                                        <?php echo format_date($response['created_at']); ?>
                                        <strong style="margin-left: var(--spacing-sm);"><?php echo htmlspecialchars($response['admin_name']); ?></strong>
                                        <?php if ($response['is_internal_note']): ?>
                                            <span class="status-badge status-closed" style="margin-left: var(--spacing-sm);">Internal</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="timeline-content">
                                        <?php echo nl2br(htmlspecialchars($response['response_text'])); ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/admin.js"></script>
</body>
</html>
