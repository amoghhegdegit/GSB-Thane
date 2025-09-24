// GSB Community Portal JavaScript

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize dark mode
    initializeDarkMode();
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
        alerts.forEach(function(alert) {
            var bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);

    // Smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Form validation enhancement
    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    // Character counter for textareas
    document.querySelectorAll('textarea[data-max-length]').forEach(function(textarea) {
        var maxLength = parseInt(textarea.getAttribute('data-max-length'));
        var counter = document.createElement('div');
        counter.className = 'text-muted small mt-1';
        counter.innerHTML = '<span class="current">0</span>/' + maxLength + ' characters';
        textarea.parentNode.appendChild(counter);

        textarea.addEventListener('input', function() {
            var currentLength = this.value.length;
            counter.querySelector('.current').textContent = currentLength;
            
            if (currentLength > maxLength * 0.9) {
                counter.classList.add('text-warning');
            } else {
                counter.classList.remove('text-warning');
            }
            
            if (currentLength > maxLength) {
                counter.classList.add('text-danger');
                counter.classList.remove('text-warning');
            } else {
                counter.classList.remove('text-danger');
            }
        });
    });

    // Loading spinner for forms
    document.querySelectorAll('form').forEach(function(form) {
        form.addEventListener('submit', function() {
            var submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
                submitBtn.disabled = true;
            }
        });
    });

    // Back to top button
    var backToTopBtn = document.createElement('button');
    backToTopBtn.innerHTML = '<i class="fas fa-chevron-up"></i>';
    backToTopBtn.className = 'btn btn-primary btn-floating position-fixed';
    backToTopBtn.style.cssText = 'bottom: 20px; right: 20px; z-index: 1000; display: none; border-radius: 50%; width: 50px; height: 50px;';
    backToTopBtn.setAttribute('title', 'Back to top');
    document.body.appendChild(backToTopBtn);

    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 300) {
            backToTopBtn.style.display = 'block';
        } else {
            backToTopBtn.style.display = 'none';
        }
    });

    backToTopBtn.addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
});

// AJAX Vote function for forum posts
function votePost(postId, voteType) {
    fetch('/ajax/vote.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'post_id=' + postId + '&vote_type=' + voteType
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update vote counts
            document.getElementById('upvotes-' + postId).textContent = data.upvotes;
            document.getElementById('downvotes-' + postId).textContent = data.downvotes;
            
            // Update button states
            var upBtn = document.getElementById('upvote-btn-' + postId);
            var downBtn = document.getElementById('downvote-btn-' + postId);
            
            // Reset button states
            upBtn.classList.remove('btn-success');
            upBtn.classList.add('btn-outline-success');
            downBtn.classList.remove('btn-danger');
            downBtn.classList.add('btn-outline-danger');
            
            // Set active state based on user's vote
            if (data.user_vote === 'upvote') {
                upBtn.classList.remove('btn-outline-success');
                upBtn.classList.add('btn-success');
            } else if (data.user_vote === 'downvote') {
                downBtn.classList.remove('btn-outline-danger');
                downBtn.classList.add('btn-danger');
            }
        } else {
            alert(data.message || 'Error processing vote');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error processing vote');
    });
}

// Service selection for booking form
function selectService(serviceId, serviceName, servicePrice, serviceDuration) {
    document.getElementById('service_id').value = serviceId;
    document.getElementById('selected-service-name').textContent = serviceName;
    document.getElementById('selected-service-price').textContent = '₹' + servicePrice;
    document.getElementById('selected-service-duration').textContent = serviceDuration + ' minutes';
    document.getElementById('booking-form-section').style.display = 'block';
    
    // Scroll to booking form
    document.getElementById('booking-form-section').scrollIntoView({
        behavior: 'smooth'
    });
}

// Membership plan selection
function selectPlan(planId, planName, planPrice) {
    document.getElementById('plan_id').value = planId;
    document.getElementById('selected-plan-name').textContent = planName;
    document.getElementById('selected-plan-price').textContent = '₹' + planPrice;
    document.getElementById('membership-form-section').style.display = 'block';
    
    // Scroll to membership form
    document.getElementById('membership-form-section').scrollIntoView({
        behavior: 'smooth'
    });
}

// Booking cancellation
function cancelBooking(bookingId) {
    if (confirm('Are you sure you want to cancel this booking?')) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        var actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'cancel';
        
        var bookingInput = document.createElement('input');
        bookingInput.type = 'hidden';
        bookingInput.name = 'booking_id';
        bookingInput.value = bookingId;
        
        var csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = 'csrf_token';
        csrfInput.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
        form.appendChild(actionInput);
        form.appendChild(bookingInput);
        form.appendChild(csrfInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

// Search functionality
function performSearch(query, type) {
    if (query.length < 3) {
        return;
    }
    
    var searchUrl = '';
    switch(type) {
        case 'posts':
            searchUrl = '/forum.php?search=' + encodeURIComponent(query);
            break;
        case 'services':
            searchUrl = '/bookings.php?search=' + encodeURIComponent(query);
            break;
        default:
            searchUrl = '/index.php?search=' + encodeURIComponent(query);
    }
    
    window.location.href = searchUrl;
}

// Utility functions
function formatDate(dateString) {
    var date = new Date(dateString);
    return date.toLocaleDateString('en-IN', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

function formatTime(timeString) {
    var time = new Date('2000-01-01 ' + timeString);
    return time.toLocaleTimeString('en-IN', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: true
    });
}

// Copy to clipboard function
function copyToClipboard(text) {
    if (navigator.clipboard && window.isSecureContext) {
        // Use the Clipboard API when available and in secure context
        navigator.clipboard.writeText(text).then(function() {
            showAlert('Copied to clipboard!', 'success');
        }).catch(function(err) {
            console.error('Failed to copy: ', err);
            fallbackCopyTextToClipboard(text);
        });
    } else {
        // Fallback for older browsers or non-secure contexts
        fallbackCopyTextToClipboard(text);
    }
}

function fallbackCopyTextToClipboard(text) {
    var textArea = document.createElement("textarea");
    textArea.value = text;
    textArea.style.top = "0";
    textArea.style.left = "0";
    textArea.style.position = "fixed";
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    try {
        var successful = document.execCommand('copy');
        if (successful) {
            showAlert('Copied to clipboard!', 'success');
        } else {
            showAlert('Failed to copy to clipboard', 'error');
        }
    } catch (err) {
        console.error('Fallback: Oops, unable to copy', err);
        showAlert('Failed to copy to clipboard', 'error');
    }
    document.body.removeChild(textArea);
}

// Dark Mode Functionality
function initializeDarkMode() {
    // Check for saved theme preference or default to light mode
    const savedTheme = localStorage.getItem('theme') || 'light';
    const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    
    // Use saved theme or system preference
    const initialTheme = savedTheme !== 'light' ? savedTheme : (systemPrefersDark ? 'dark' : 'light');
    
    // Apply the theme
    setTheme(initialTheme);
    
    // Add event listener to the toggle button
    const darkModeToggle = document.getElementById('darkModeToggle');
    if (darkModeToggle) {
        darkModeToggle.addEventListener('click', toggleDarkMode);
    }
    
    // Listen for system theme changes
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function(e) {
        if (!localStorage.getItem('theme')) {
            setTheme(e.matches ? 'dark' : 'light');
        }
    });
}

function toggleDarkMode() {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    
    // Add transition class for smooth theme switching
    document.body.classList.add('theme-transition');
    
    setTheme(newTheme);
    
    // Remove transition class after animation completes
    setTimeout(() => {
        document.body.classList.remove('theme-transition');
    }, 300);
    
    // Save preference
    localStorage.setItem('theme', newTheme);
    
    // Show feedback
    showAlert(`Switched to ${newTheme} mode`, 'success');
}

function setTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    
    // Update toggle button icons
    const lightIcon = document.getElementById('lightIcon');
    const darkIcon = document.getElementById('darkIcon');
    
    if (lightIcon && darkIcon) {
        if (theme === 'dark') {
            lightIcon.style.display = 'none';
            darkIcon.style.display = 'inline-block';
        } else {
            lightIcon.style.display = 'inline-block';
            darkIcon.style.display = 'none';
        }
    }
    
    // Update toggle button title
    const toggleButton = document.getElementById('darkModeToggle');
    if (toggleButton) {
        toggleButton.title = theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode';
    }
}

// Add smooth transition class for theme switching
const style = document.createElement('style');
style.textContent = `
    .theme-transition * {
        transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease !important;
    }
`;
document.head.appendChild(style);