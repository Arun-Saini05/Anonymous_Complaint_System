<?php
/**
 * Admin Dashboard
 * Anonymous Complaint & Feedback System
 */

require_once '../config/db.php';
require_once '../config/functions.php';

require_admin_auth();

$admin = get_current_admin();

try {
    $pdo = getDBConnection();
    
    // Get complaint statistics
    $stats = [];
    
    // Total complaints
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM complaints");
    $stats['total'] = $stmt->fetch()['count'];
    
    // By status
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM complaints GROUP BY status");
    $status_counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $stats['submitted'] = $status_counts['Submitted'] ?? 0;
    $stats['in_review'] = $status_counts['In Review'] ?? 0;
    $stats['resolved'] = $status_counts['Resolved'] ?? 0;
    $stats['closed'] = $status_counts['Closed'] ?? 0;
    
    // Recent complaints
    $stmt = $pdo->query("
        SELECT id, reference_id, category, description, status, created_at 
        FROM complaints 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $recent_complaints = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $stats = ['total' => 0, 'submitted' => 0, 'in_review' => 0, 'resolved' => 0, 'closed' => 0];
    $recent_complaints = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Dashboard - Admin Panel</title>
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
                
                <a href="dashboard.php" class="nav-item active">
                    <span class="nav-item-icon">📊</span>
                    Dashboard
                </a>
                
                <a href="complaints.php" class="nav-item">
                    <span class="nav-item-icon">📋</span>
                    Complaints
                    <?php if ($stats['submitted'] > 0): ?>
                        <span class="nav-item-badge"><?php echo $stats['submitted']; ?></span>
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
                <h1>Dashboard</h1>
                <div class="admin-header-actions">
                    <div class="admin-user">
                        <span style="color: var(--gray-600);">Welcome, <?php echo htmlspecialchars($admin['full_name']); ?></span>
                        <div class="admin-avatar"><?php echo strtoupper(substr($admin['full_name'], 0, 1)); ?></div>
                    </div>
                </div>
            </header>
            
            <!-- Content -->
            <div class="admin-content">
                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon primary">📋</div>
                        <div class="stat-content">
                            <h3><?php echo $stats['total']; ?></h3>
                            <p>Total Complaints</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon warning">⏳</div>
                        <div class="stat-content">
                            <h3><?php echo $stats['submitted']; ?></h3>
                            <p>New / Pending</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon info">🔍</div>
                        <div class="stat-content">
                            <h3><?php echo $stats['in_review']; ?></h3>
                            <p>In Review</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon success">✓</div>
                        <div class="stat-content">
                            <h3><?php echo $stats['resolved'] + $stats['closed']; ?></h3>
                            <p>Resolved / Closed</p>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Complaints -->
                <div class="data-table-wrapper">
                    <div class="table-header">
                        <h3 class="table-title">Recent Complaints</h3>
                        <a href="complaints.php" class="btn btn-secondary">View All →</a>
                    </div>
                    
                    <?php if (empty($recent_complaints)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📭</div>
                            <h3>No complaints yet</h3>
                            <p>New complaints will appear here</p>
                        </div>
                    <?php else: ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Reference ID</th>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_complaints as $complaint): ?>
                                <tr>
                                    <td class="ref-id"><?php echo htmlspecialchars($complaint['reference_id']); ?></td>
                                    <td><?php echo htmlspecialchars($complaint['category']); ?></td>
                                    <td class="description" title="<?php echo htmlspecialchars($complaint['description']); ?>">
                                        <?php echo htmlspecialchars(substr($complaint['description'], 0, 50)) . (strlen($complaint['description']) > 50 ? '...' : ''); ?>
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
