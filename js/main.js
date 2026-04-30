/**
 * Anonymous Complaint System - Main JavaScript
 * Client-side validation and interactions
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initMobileMenu();
    initFormValidation();
    initCharacterCounter();
    initFileUpload();
    initCopyToClipboard();
});

/**
 * Mobile Menu Toggle
 */
function initMobileMenu() {
    const menuToggle = document.querySelector('.menu-toggle');
    const navLinks = document.querySelector('.nav-links');
    
    if (menuToggle && navLinks) {
        menuToggle.addEventListener('click', function() {
            navLinks.classList.toggle('active');
            this.setAttribute('aria-expanded', navLinks.classList.contains('active'));
        });
        
        // Close menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!menuToggle.contains(e.target) && !navLinks.contains(e.target)) {
                navLinks.classList.remove('active');
                menuToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }
}

/**
 * Form Validation
 */
function initFormValidation() {
    const complaintForm = document.getElementById('complaint-form');
    const trackForm = document.getElementById('track-form');
    
    if (complaintForm) {
        complaintForm.addEventListener('submit', function(e) {
            if (!validateComplaintForm()) {
                e.preventDefault();
            }
        });
    }
    
    if (trackForm) {
        trackForm.addEventListener('submit', function(e) {
            if (!validateTrackForm()) {
                e.preventDefault();
            }
        });
    }
}

/**
 * Validate Complaint Submission Form
 */
function validateComplaintForm() {
    let isValid = true;
    
    // Clear previous errors
    clearErrors();
    
    // Validate Category
    const category = document.getElementById('category');
    if (category && !category.value) {
        showError('category', 'Please select a category');
        isValid = false;
    }
    
    // Validate Description
    const description = document.getElementById('description');
    if (description) {
        const descLength = description.value.trim().length;
        if (descLength < 20) {
            showError('description', 'Description must be at least 20 characters');
            isValid = false;
        } else if (descLength > 5000) {
            showError('description', 'Description must not exceed 5000 characters');
            isValid = false;
        }
    }
    
    // Validate Email (optional but must be valid if provided)
    const email = document.getElementById('contact_email');
    if (email && email.value.trim()) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email.value.trim())) {
            showError('contact_email', 'Please enter a valid email address');
            isValid = false;
        }
    }
    
    // Validate Phone (optional but must be valid if provided)
    const phone = document.getElementById('contact_phone');
    if (phone && phone.value.trim()) {
        const phoneRegex = /^[0-9+\-\s()]{7,20}$/;
        if (!phoneRegex.test(phone.value.trim())) {
            showError('contact_phone', 'Please enter a valid phone number');
            isValid = false;
        }
    }
    
    // Validate File (if provided)
    const fileInput = document.getElementById('attachment');
    if (fileInput && fileInput.files.length > 0) {
        const file = fileInput.files[0];
        const maxSize = 5 * 1024 * 1024; // 5MB
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 
                              'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        
        if (file.size > maxSize) {
            showError('attachment', 'File size must be less than 5MB');
            isValid = false;
        } else if (!allowedTypes.includes(file.type)) {
            showError('attachment', 'Invalid file type. Allowed: JPG, PNG, GIF, PDF, DOC, DOCX');
            isValid = false;
        }
    }
    
    return isValid;
}

/**
 * Validate Tracking Form
 */
function validateTrackForm() {
    let isValid = true;
    clearErrors();
    
    const refNumber = document.getElementById('reference_number');
    if (refNumber) {
        const value = refNumber.value.trim().toUpperCase();
        const refRegex = /^COMP-\d{4}-[A-Z0-9]{6}$/;
        
        if (!value) {
            showError('reference_number', 'Please enter your reference number');
            isValid = false;
        } else if (!refRegex.test(value)) {
            showError('reference_number', 'Invalid reference number format (e.g., COMP-2026-ABC123)');
            isValid = false;
        }
    }
    
    return isValid;
}

/**
 * Show Error Message
 */
function showError(fieldId, message) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    
    const formGroup = field.closest('.form-group');
    if (formGroup) {
        formGroup.classList.add('error');
        
        let errorEl = formGroup.querySelector('.form-error');
        if (!errorEl) {
            errorEl = document.createElement('span');
            errorEl.className = 'form-error';
            formGroup.appendChild(errorEl);
        }
        errorEl.textContent = message;
        errorEl.style.display = 'block';
    }
    
    // Focus on first error field
    field.focus();
}

/**
 * Clear All Errors
 */
function clearErrors() {
    document.querySelectorAll('.form-group.error').forEach(function(group) {
        group.classList.remove('error');
    });
    document.querySelectorAll('.form-error').forEach(function(error) {
        error.style.display = 'none';
    });
}

/**
 * Character Counter for Textarea
 */
function initCharacterCounter() {
    const textareas = document.querySelectorAll('textarea[data-max-length]');
    
    textareas.forEach(function(textarea) {
        const maxLength = parseInt(textarea.dataset.maxLength) || 5000;
        const counter = document.createElement('div');
        counter.className = 'char-counter';
        textarea.parentNode.appendChild(counter);
        
        function updateCounter() {
            const remaining = maxLength - textarea.value.length;
            counter.textContent = `${textarea.value.length} / ${maxLength} characters`;
            
            counter.classList.remove('warning', 'danger');
            if (remaining < 100) {
                counter.classList.add('danger');
            } else if (remaining < 500) {
                counter.classList.add('warning');
            }
        }
        
        textarea.addEventListener('input', updateCounter);
        updateCounter();
    });
}

/**
 * File Upload Handler
 */
function initFileUpload() {
    const fileInput = document.getElementById('attachment');
    const fileUpload = document.querySelector('.file-upload');
    const filePreview = document.querySelector('.file-preview');
    const fileName = document.querySelector('.file-name');
    const fileRemove = document.querySelector('.file-remove');
    
    if (!fileInput || !fileUpload) return;
    
    fileInput.addEventListener('change', function() {
        if (this.files.length > 0) {
            const file = this.files[0];
            
            // Show preview
            if (filePreview && fileName) {
                fileName.textContent = file.name + ' (' + formatFileSize(file.size) + ')';
                filePreview.classList.add('active');
            }
            
            // Update upload area text
            const uploadText = fileUpload.querySelector('.file-upload-text');
            if (uploadText) {
                uploadText.textContent = 'File selected! Click to change';
            }
        }
    });
    
    // Remove file
    if (fileRemove) {
        fileRemove.addEventListener('click', function(e) {
            e.stopPropagation();
            fileInput.value = '';
            if (filePreview) {
                filePreview.classList.remove('active');
            }
            const uploadText = fileUpload.querySelector('.file-upload-text');
            if (uploadText) {
                uploadText.textContent = 'Click to upload or drag and drop';
            }
        });
    }
    
    // Drag and drop
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        fileUpload.addEventListener(eventName, preventDefaults, false);
    });
    
    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    ['dragenter', 'dragover'].forEach(eventName => {
        fileUpload.addEventListener(eventName, function() {
            this.classList.add('dragover');
        });
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
        fileUpload.addEventListener(eventName, function() {
            this.classList.remove('dragover');
        });
    });
    
    fileUpload.addEventListener('drop', function(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        fileInput.files = files;
        fileInput.dispatchEvent(new Event('change'));
    });
}

/**
 * Copy to Clipboard
 */
function initCopyToClipboard() {
    document.querySelectorAll('[data-copy]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const textToCopy = this.dataset.copy;
            copyToClipboard(textToCopy, this);
        });
    });
}

function copyToClipboard(text, btn) {
    navigator.clipboard.writeText(text).then(function() {
        // Show success feedback
        const originalText = btn.innerHTML;
        btn.innerHTML = '✓ Copied!';
        btn.classList.add('btn-success');
        
        setTimeout(function() {
            btn.innerHTML = originalText;
            btn.classList.remove('btn-success');
        }, 2000);
    }).catch(function(err) {
        console.error('Failed to copy: ', err);
        alert('Failed to copy. Please copy manually.');
    });
}

/**
 * Format File Size
 */
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

/**
 * Show Alert Message
 */
function showAlert(type, message, container) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} animate-fade-in`;
    alertDiv.innerHTML = `
        <span class="alert-icon">${type === 'success' ? '✓' : type === 'error' ? '✕' : 'ℹ'}</span>
        <div class="alert-content">${message}</div>
    `;
    
    if (container) {
        container.insertBefore(alertDiv, container.firstChild);
    } else {
        document.querySelector('.container').insertBefore(alertDiv, document.querySelector('.container').firstChild);
    }
    
    // Auto-dismiss after 5 seconds
    setTimeout(function() {
        alertDiv.remove();
    }, 5000);
}
