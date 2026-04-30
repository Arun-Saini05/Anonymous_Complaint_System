<?php
/**
 * Anonymous Complaint & Feedback System
 * Home Page - Complaint Submission Form
 */

require_once 'config/db.php';
require_once 'config/functions.php';

$success = false;
$reference_id = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        // Get and sanitize inputs
        $category = $_POST['category'] ?? '';
        $description = trim($_POST['description'] ?? '');
        $contact_email = trim($_POST['contact_email'] ?? '');
        $contact_phone = trim($_POST['contact_phone'] ?? '');
        
        // Validate inputs
        $errors = [];
        
        if (!validate_category($category)) {
            $errors[] = 'Please select a valid category.';
        }
        
        if (strlen($description) < 20) {
            $errors[] = 'Description must be at least 20 characters.';
        }
        
        if (strlen($description) > 5000) {
            $errors[] = 'Description must not exceed 5000 characters.';
        }
        
        if (!validate_email($contact_email)) {
            $errors[] = 'Please enter a valid email address or leave it empty.';
        }
        
        if (!validate_phone($contact_phone)) {
            $errors[] = 'Please enter a valid phone number or leave it empty.';
        }
        
        if (empty($errors)) {
            try {
                $pdo = getDBConnection();
                
                // Generate unique reference ID
                $reference_id = generate_complaint_id();
                
                // Handle file upload
                $attachment_path = null;
                $attachment_name = null;
                
                if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $upload_result = handle_file_upload($_FILES['attachment'], $reference_id);
                    if (!$upload_result['success']) {
                        $errors[] = $upload_result['error'];
                    } else {
                        $attachment_path = $upload_result['path'];
                        $attachment_name = $upload_result['name'];
                    }
                }
                
                if (empty($errors)) {
                    // Insert complaint into database
                    $stmt = $pdo->prepare("
                        INSERT INTO complaints (reference_id, category, description, contact_email, contact_phone, attachment_path, attachment_name)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    $stmt->execute([
                        $reference_id,
                        $category,
                        $description,
                        $contact_email ?: null,
                        $contact_phone ?: null,
                        $attachment_path,
                        $attachment_name
                    ]);
                    
                    $success = true;
                }
            } catch (PDOException $e) {
                error_log("Complaint submission error: " . $e->getMessage());
                $error = 'An error occurred. Please try again later.';
            }
        } else {
            $error = implode('<br>', $errors);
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
    <meta name="description" content="Submit anonymous complaints and feedback securely. Your identity remains protected.">
    <title>Anonymous Complaint & Feedback System</title>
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
                            <li><a href="index.php" class="active">Submit Complaint</a></li>
                            <li><a href="track.php">Track Status</a></li>
                        </ul>
                    </nav>
                </div>
            </div>
        </header>
        
        <!-- Hero Section -->
        <section class="hero">
            <div class="container">
                <div class="hero-content">
                    <h1>Speak Up, Stay Safe</h1>
                    <p>Submit your complaints and feedback anonymously. Your identity is completely protected – we don't store any personal information.</p>
                </div>
            </div>
        </section>
        
        <!-- Main Content -->
        <main class="py-xl">
            <div class="container">
                <?php if ($success): ?>
                    <!-- Success Message -->
                    <div class="card animate-fade-in" style="max-width: 700px; margin: 0 auto;">
                        <div class="alert alert-success">
                            <span class="alert-icon">✓</span>
                            <div class="alert-content">
                                <h4>Complaint Submitted Successfully!</h4>
                                <p>Your complaint has been received. Please save your reference number to track the status.</p>
                            </div>
                        </div>
                        
                        <div class="reference-box">
                            <div class="reference-label">Your Reference Number</div>
                            <div class="reference-number" id="ref-number"><?php echo htmlspecialchars($reference_id); ?></div>
                            <div class="reference-actions">
                                <button type="button" class="btn btn-outline" data-copy="<?php echo htmlspecialchars($reference_id); ?>">
                                    📋 Copy Number
                                </button>
                                <a href="track.php?ref=<?php echo urlencode($reference_id); ?>" class="btn btn-primary">
                                    Track Status →
                                </a>
                            </div>
                        </div>
                        
                        <div class="alert alert-warning mt-lg">
                            <span class="alert-icon">⚠</span>
                            <div class="alert-content">
                                <strong>Important:</strong> This is your only way to track your complaint. Please save this reference number – it cannot be recovered!
                            </div>
                        </div>
                        
                        <div class="text-center mt-lg">
                            <a href="index.php" class="btn btn-secondary">Submit Another Complaint</a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Complaint Form -->
                    <div class="card animate-fade-in" style="max-width: 700px; margin: 0 auto;">
                        <div class="card-header">
                            <h2 class="card-title">Submit Your Complaint</h2>
                            <p class="card-subtitle">All fields marked with <span style="color: var(--error);">*</span> are required</p>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-error">
                                <span class="alert-icon">✕</span>
                                <div class="alert-content"><?php echo $error; ?></div>
                            </div>
                        <?php endif; ?>
                        
                        <form id="complaint-form" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <!-- Category -->
                            <div class="form-group">
                                <label class="form-label" for="category">
                                    Category <span class="required">*</span>
                                </label>
                                <select id="category" name="category" class="form-select" required>
                                    <option value="">Select a category</option>
                                    <option value="Academic" <?php echo ($_POST['category'] ?? '') === 'Academic' ? 'selected' : ''; ?>>Academic</option>
                                    <option value="Infrastructure" <?php echo ($_POST['category'] ?? '') === 'Infrastructure' ? 'selected' : ''; ?>>Infrastructure</option>
                                    <option value="Harassment" <?php echo ($_POST['category'] ?? '') === 'Harassment' ? 'selected' : ''; ?>>Harassment</option>
                                    <option value="General Feedback" <?php echo ($_POST['category'] ?? '') === 'General Feedback' ? 'selected' : ''; ?>>General Feedback</option>
                                    <option value="Other" <?php echo ($_POST['category'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                                <span class="form-error"></span>
                            </div>
                            
                            <!-- Description -->
                            <div class="form-group">
                                <label class="form-label" for="description">
                                    Description <span class="required">*</span>
                                </label>
                                <textarea 
                                    id="description" 
                                    name="description" 
                                    class="form-textarea" 
                                    placeholder="Please describe your complaint or feedback in detail..."
                                    data-max-length="5000"
                                    required
                                ><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                                <p class="form-hint">Minimum 20 characters. Be as specific as possible.</p>
                                <span class="form-error"></span>
                            </div>
                            
                            <!-- File Upload -->
                            <div class="form-group">
                                <label class="form-label" for="attachment">
                                    Attachment <span class="optional">(optional)</span>
                                </label>
                                <div class="file-upload">
                                    <input type="file" id="attachment" name="attachment" accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx">
                                    <div class="file-upload-icon">📎</div>
                                    <div class="file-upload-text">Click to upload or drag and drop</div>
                                    <div class="file-upload-hint">JPG, PNG, GIF, PDF, DOC, DOCX (max 5MB)</div>
                                </div>
                                <div class="file-preview">
                                    <span class="file-name"></span>
                                    <span class="file-remove" title="Remove file">✕</span>
                                </div>
                                <span class="form-error"></span>
                            </div>
                            
                            <!-- Optional Contact Info -->
                            <div class="card-glass" style="padding: var(--spacing-lg); border-radius: var(--radius-lg); margin-bottom: var(--spacing-lg);">
                                <h4 style="margin-bottom: var(--spacing-sm);">📬 Optional Contact Information</h4>
                                <p style="font-size: 0.9rem; color: var(--gray-600); margin-bottom: var(--spacing-md);">
                                    Leave these empty to remain completely anonymous. Provide if you'd like us to follow up directly.
                                </p>
                                
                                <div class="form-group" style="margin-bottom: var(--spacing-md);">
                                    <label class="form-label" for="contact_email">
                                        Email <span class="optional">(optional)</span>
                                    </label>
                                    <input 
                                        type="email" 
                                        id="contact_email" 
                                        name="contact_email" 
                                        class="form-input" 
                                        placeholder="your.email@example.com"
                                        value="<?php echo htmlspecialchars($_POST['contact_email'] ?? ''); ?>"
                                    >
                                    <span class="form-error"></span>
                                </div>
                                
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="form-label" for="contact_phone">
                                        Phone <span class="optional">(optional)</span>
                                    </label>
                                    <input 
                                        type="tel" 
                                        id="contact_phone" 
                                        name="contact_phone" 
                                        class="form-input" 
                                        placeholder="+91 9876543210"
                                        value="<?php echo htmlspecialchars($_POST['contact_phone'] ?? ''); ?>"
                                    >
                                    <span class="form-error"></span>
                                </div>
                            </div>
                            
                            <!-- Submit Button -->
                            <button type="submit" class="btn btn-primary btn-lg btn-block">
                                Submit Complaint →
                            </button>
                        </form>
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
