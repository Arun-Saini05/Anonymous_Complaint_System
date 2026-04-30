<?php
/**
 * Admin Complaints List
 * Anonymous Complaint & Feedback System
 */

require_once '../config/db.php';
require_once '../config/functions.php';

require_admin_auth();

$admin = get_current_admin();

// Filters
$status_filter = $_GET['status'] ?? '';
$category_filter = $_GET['category'] ?? '';
$sort_by = $_GET['sort'] ?? 'newest';

try {
    $pdo = getDBConnection();
    
    // Build query
    $where_clauses = [];
    $params = [];
    
    if ($status_filter) {
        $where_clauses[] = "status = ?";
        $params[] = $status_filter;
    }
    
    if ($category_filter) {
        $where_clauses[] = "category = ?";
        $params[] = $category_filter;
    }
    
    $where_sql = '';
    if (!empty($where_clauses)) {
        $where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
    }
    
    $order_sql = $sort_by === 'oldest' ? 'ORDER BY created_at ASC' : 'ORDER BY created_at DESC';
    
    $stmt = $pdo->prepare("
        SELECT id, reference_id, category, description, status, contact_email, created_at, updated_at
        FROM complaints 
        $where_sql 
        $order_sql
    ");
    $stmt->execute($params);
    $complaints = $stmt->fetchAll();
    
    // Get stats for sidebar badge
    $stmt = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Submitted'");
    $pending_count = $stmt->fetchColumn();
    
} catch (PDOException $e) {
    error_log("Complaints list error: " . $e->getMessage());
    $complaints = [];
    $pending_count = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Complaints - Admin Panel</title>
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
                <h1>All Complaints</h1>
                <div class="admin-header-actions">
                    <div class="admin-user">
                        <div class="admin-avatar"><?php echo strtoupper(substr($admin['full_name'], 0, 1)); ?></div>
                    </div>
                </div>
            </header>
            
            <!-- Content -->
            <div class="admin-content">
                <div class="data-table-wrapper">
                    <div class="table-header">
                        <h3 class="table-title">
                            <?php echo count($complaints); ?> Complaint<?php echo count($complaints) !== 1 ? 's' : ''; ?>
                        </h3>
                        
                        <form class="table-filters" method="GET">
                            <select name="status" class="filter-select" onchange="this.form.submit()">
                                <option value="">All Status</option>
                                <option value="Submitted" <?php echo $status_filter === 'Submitted' ? 'selected' : ''; ?>>Submitted</option>
                                <option value="In Review" <?php echo $status_filter === 'In Review' ? 'selected' : ''; ?>>In Review</option>
                                <option value="Resolved" <?php echo $status_filter === 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                                <option value="Closed" <?php echo $status_filter === 'Closed' ? 'selected' : ''; ?>>Closed</option>
                            </select>
                            
                            <select name="category" class="filter-select" onchange="this.form.submit()">
                                <option value="">All Categories</option>
                                <option value="Academic" <?php echo $category_filter === 'Academic' ? 'selected' : ''; ?>>Academic</option>
                                <option value="Infrastructure" <?php echo $category_filter === 'Infrastructure' ? 'selected' : ''; ?>>Infrastructure</option>
                                <option value="Harassment" <?php echo $category_filter === 'Harassment' ? 'selected' : ''; ?>>Harassment</option>
                                <option value="General Feedback" <?php echo $category_filter === 'General Feedback' ? 'selected' : ''; ?>>General Feedback</option>
                                <option value="Other" <?php echo $category_filter === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                            
                            <select name="sort" class="filter-select" onchange="this.form.submit()">
                                <option value="newest" <?php echo $sort_by === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                                <option value="oldest" <?php echo $sort_by === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                            </select>
                        </form>
                    </div>
                    
                    <?php if (empty($complaints)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📭</div>
                            <h3>No complaints found</h3>
                            <p>Try adjusting your filters or check back later</p>
                        </div>
                    <?php else: ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Reference ID</th>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th>Contact</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($complaints as $complaint): ?>
                                <tr>
                                    <td class="ref-id"><?php echo htmlspecialchars($complaint['reference_id']); ?></td>
                                    <td><?php echo htmlspecialchars($complaint['category']); ?></td>
                                    <td class="description" title="<?php echo htmlspecialchars($complaint['description']); ?>">
                                        <?php echo htmlspecialchars(substr($complaint['description'], 0, 50)) . (strlen($complaint['description']) > 50 ? '...' : ''); ?>
                                    </td>
                                    <td>
                                        <?php if ($complaint['contact_email']): ?>
                                            <span title="<?php echo htmlspecialchars($complaint['contact_email']); ?>">📧</span>
                                        <?php else: ?>
                                            <span style="color: var(--gray-400);">Anonymous</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo get_status_class($complaint['status']); ?>">
                                            <?php echo htmlspecialchars($complaint['status']); ?>
                                        </span>
                                    </td>
                                    <td class="date"><?php echo format_date($complaint['created_at'], 'M d, Y'); ?></td>
                                    <td class="table-actions">
                                        <a href="view-complaint.php?id=<?php echo $complaint['id']; ?>" class="btn btn-secondary">
                                            View
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/admin.js"></script>
</body>
</html>
