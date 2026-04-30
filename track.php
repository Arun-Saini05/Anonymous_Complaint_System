<?php
/**
 * Anonymous Complaint & Feedback System
 * Track Complaint Status
 */

require_once 'config/db.php';
require_once 'config/functions.php';

$complaint = null;
$responses = [];
$error = '';
$reference_id = '';

// Check if reference ID is provided
if (isset($_GET['ref'])) {
    $reference_id = strtoupper(trim($_GET['ref']));
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reference_id = strtoupper(trim($_POST['reference_number'] ?? ''));
}

// Fetch complaint if reference ID is provided
if ($reference_id) {
    // Validate reference ID format
    if (!preg_match('/^COMP-\d{4}-[A-Z0-9]{6}$/', $reference_id)) {
        $error = 'Invalid reference number format. Please check and try again.';
    } else {
        try {
            $pdo = getDBConnection();
            
            // Fetch complaint
            $stmt = $pdo->prepare("
                SELECT id, reference_id, category, description, status, attachment_name, created_at, updated_at
                FROM complaints 
                WHERE reference_id = ?
            ");
            $stmt->execute([$reference_id]);
            $complaint = $stmt->fetch();
            
            if (!$complaint) {
                $error = 'No complaint found with this reference number. Please check and try again.';
            } else {
                // Fetch responses (only non-internal notes)
                $stmt = $pdo->prepare("
                    SELECT response_text, created_at
                    FROM complaint_responses 
                    WHERE complaint_id = ? AND is_internal_note = 0
                    ORDER BY created_at DESC
                ");
                $stmt->execute([$complaint['id']]);
                $responses = $stmt->fetchAll();
            }
        } catch (PDOException $e) {
            error_log("Track complaint error: " . $e->getMessage());
            $error = 'An error occurred. Please try again later.';
        }
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Track the status of your anonymous complaint using your reference number.">
    <title>Track Complaint Status - Anonymous Feedback System</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <div class="page-wrapper">
        <!-- Header -->
        <header class="header">
            <div class="container">
                <div class="header-content">
                    <a href="index.php" class="logo">
                        <div class="logo-icon">🔒</div>
                        <span class="logo-text">Anonymous Feedback</span>
                    </a>
                    <button class="menu-toggle" aria-label="Toggle menu" aria-expanded="false">☰</button>
                    <nav>
                        <ul class="nav-links">
                            <li><a href="index.php">Submit Complaint</a></li>
                            <li><a href="track.php" class="active">Track Status</a></li>
                        </ul>
                    </nav>
                </div>
            </div>
        </header>
        
        <!-- Hero Section -->
        <section class="hero" style="padding: var(--spacing-xl) 0;">
            <div class="container">
                <div class="hero-content">
                    <h1>Track Your Complaint</h1>
                    <p>Enter your reference number to check the status and view responses.</p>
                </div>
            </div>
        </section>
        
        <!-- Main Content -->
        <main class="py-xl">
            <div class="container">
                <!-- Search Form -->
                <div class="card animate-fade-in" style="max-width: 600px; margin: 0 auto var(--spacing-xl);">
                    <form id="track-form" method="POST" action="track.php">
                        <div class="form-group" style="margin-bottom: var(--spacing-md);">
                            <label class="form-label" for="reference_number">Reference Number</label>
                            <input 
                                type="text" 
                                id="reference_number" 
                                name="reference_number" 
                                class="form-input" 
                                placeholder="COMP-2026-XXXXXX"
                                value="<?php echo htmlspecialchars($reference_id); ?>"
                                style="text-transform: uppercase; font-family: var(--font-mono);"
                                required
                            >
                            <p class="form-hint">Enter the reference number you received after submission.</p>
                            <span class="form-error"></span>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">
                            🔍 Track Complaint
                        </button>
                    </form>
                </div>
                
                <?php if ($error): ?>
                    <div class="card animate-fade-in" style="max-width: 600px; margin: 0 auto;">
                        <div class="alert alert-error">
                            <span class="alert-icon">✕</span>
                            <div class="alert-content"><?php echo htmlspecialchars($error); ?></div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($complaint): ?>
                    <!-- Complaint Details -->
                    <div class="complaint-details animate-fade-in" style="max-width: 800px; margin: 0 auto;">
                        <div class="complaint-header">
                            <h2><?php echo htmlspecialchars($complaint['reference_id']); ?></h2>
                            <div class="complaint-meta">
                                <span>📁 <?php echo htmlspecialchars($complaint['category']); ?></span>
                                <span>📅 <?php echo format_date($complaint['created_at']); ?></span>
                                <span class="status-badge <?php echo get_status_class($complaint['status']); ?>">
                                    <?php echo htmlspecialchars($complaint['status']); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="complaint-body">
                            <!-- Status Progress -->
                            <div style="margin-bottom: var(--spacing-xl);">
                                <h4 style="margin-bottom: var(--spacing-md);">Status Progress</h4>
                                <div style="display: flex; gap: var(--spacing-sm); flex-wrap: wrap;">
                                    <?php
                                    $statuses = ['Submitted', 'In Review', 'Resolved', 'Closed'];
                                    $current_index = array_search($complaint['status'], $statuses);
                                    foreach ($statuses as $i => $status):
                                        $is_active = $i <= $current_index;
                                        $is_current = $status === $complaint['status'];
                                    ?>
                                    <div style="flex: 1; min-width: 100px; text-align: center;">
                                        <div style="
                                            width: 32px; 
                                            height: 32px; 
                                            border-radius: 50%; 
                                            background: <?php echo $is_active ? 'var(--primary-600)' : 'var(--gray-200)'; ?>; 
                                            color: <?php echo $is_active ? 'white' : 'var(--gray-500)'; ?>; 
                                            display: flex; 
                                            align-items: center; 
                                            justify-content: center; 
                                            margin: 0 auto var(--spacing-xs);
                                            font-weight: 600;
                                            font-size: 0.875rem;
                                            <?php echo $is_current ? 'box-shadow: 0 0 0 4px rgba(124, 58, 237, 0.2);' : ''; ?>
                                        ">
                                            <?php echo $i + 1; ?>
                                        </div>
                                        <div style="font-size: 0.75rem; color: <?php echo $is_active ? 'var(--gray-800)' : 'var(--gray-400)'; ?>;">
                                            <?php echo $status; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <!-- Complaint Details -->
                            <div class="detail-row">
                                <span class="detail-label">Category</span>
                                <span class="detail-value"><?php echo htmlspecialchars($complaint['category']); ?></span>
                            </div>
                            
                            <div class="detail-row">
                                <span class="detail-label">Submitted On</span>
                                <span class="detail-value"><?php echo format_date($complaint['created_at']); ?></span>
                            </div>
                            
                            <div class="detail-row">
                                <span class="detail-label">Last Updated</span>
                                <span class="detail-value"><?php echo format_date($complaint['updated_at']); ?></span>
                            </div>
                            
                            <div class="detail-row">
                                <span class="detail-label">Description</span>
                                <span class="detail-value"><?php echo nl2br(htmlspecialchars($complaint['description'])); ?></span>
                            </div>
                            
                            <?php if ($complaint['attachment_name']): ?>
                            <div class="detail-row">
                                <span class="detail-label">Attachment</span>
                                <span class="detail-value">📎 <?php echo htmlspecialchars($complaint['attachment_name']); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Admin Responses -->
                            <?php if (!empty($responses)): ?>
                            <div class="response-timeline mt-xl">
                                <h4 style="margin-bottom: var(--spacing-lg);">📨 Responses</h4>
                                <?php foreach ($responses as $response): ?>
                                <div class="timeline-item">
                                    <div class="timeline-dot"></div>
                                    <div class="timeline-date"><?php echo format_date($response['created_at']); ?></div>
                                    <div class="timeline-content">
                                        <?php echo nl2br(htmlspecialchars($response['response_text'])); ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-info mt-xl">
                                <span class="alert-icon">ℹ</span>
                                <div class="alert-content">
                                    No responses yet. Please check back later for updates.
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
        
        <!-- Footer -->
        <footer class="footer">
            <div class="container">
                <p class="footer-text">
                    🔒 Your privacy is our priority. We do not track or store any personal information.
                </p>
            </div>
        </footer>
    </div>
    
    <script src="js/main.js"></script>
</body>
</html>
