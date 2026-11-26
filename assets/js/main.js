/**
 * EFindIt - Main JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function(popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert-dismissible');
        alerts.forEach(function(alert) {
            var bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);

    // Confirm delete actions
    document.querySelectorAll('form[data-confirm]').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            var message = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // File input preview
    document.querySelectorAll('input[type="file"]').forEach(function(input) {
        input.addEventListener('change', function() {
            var label = this.nextElementSibling;
            if (label && label.classList.contains('form-text')) {
                if (this.files.length > 0) {
                    label.textContent = this.files[0].name + ' (' + formatFileSize(this.files[0].size) + ')';
                } else {
                    label.textContent = label.getAttribute('data-original') || 'Max file size: 25MB';
                }
            }
        });
    });

    // Store original form-text for file inputs
    document.querySelectorAll('input[type="file"] + .form-text').forEach(function(el) {
        el.setAttribute('data-original', el.textContent);
    });

    // Form validation feedback
    document.querySelectorAll('form.needs-validation').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // Sidebar drawer for tablet and mobile
    var sidebar = document.querySelector('.sidebar');
    var sidebarOverlay = document.querySelector('.sidebar-overlay');
    var menuToggle = document.getElementById('menuToggle');
    var sidebarQuery = window.matchMedia('(max-width: 1199px)');

    function setSidebarOpen(isOpen) {
        if (!sidebar || !sidebarQuery.matches) {
            return;
        }

        sidebar.classList.toggle('open', isOpen);
        sidebar.classList.toggle('show', isOpen);

        if (sidebarOverlay) {
            sidebarOverlay.classList.toggle('show', isOpen);
        }

        document.body.classList.toggle('sidebar-open', isOpen);

        if (menuToggle) {
            menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }
    }

    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            setSidebarOpen(!sidebar || !sidebar.classList.contains('open'));
        });
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function() {
            setSidebarOpen(false);
        });
    }

    var sidebarClose = document.getElementById('sidebarClose');
    if (sidebarClose) {
        sidebarClose.addEventListener('click', function() {
            setSidebarOpen(false);
        });
    }

    if (sidebar) {
        sidebar.addEventListener('click', function(e) {
            if (e.target.closest('a[href]')) {
                setSidebarOpen(false);
            }
        });
    }

    document.addEventListener('click', function(e) {
        if (
            sidebar &&
            sidebar.classList.contains('open') &&
            !sidebar.contains(e.target) &&
            !e.target.closest('#menuToggle') &&
            !e.target.closest('.sidebar-overlay')
        ) {
            setSidebarOpen(false);
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            setSidebarOpen(false);
        }
    });

    sidebarQuery.addEventListener('change', function(e) {
        if (!e.matches && sidebar) {
            sidebar.classList.remove('open', 'show');
            if (sidebarOverlay) {
                sidebarOverlay.classList.remove('show');
            }
            document.body.classList.remove('sidebar-open');
            if (menuToggle) {
                menuToggle.setAttribute('aria-expanded', 'false');
            }
        }
    });
});

// Utility functions
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    var k = 1024;
    var sizes = ['Bytes', 'KB', 'MB', 'GB'];
    var i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function showAlert(type, message, container) {
    var alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-' + type + ' alert-dismissible fade show';
    alertDiv.role = 'alert';
    alertDiv.innerHTML = message + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
    
    var target = container || document.querySelector('main .container') || document.querySelector('main');
    if (target) {
        target.insertBefore(alertDiv, target.firstChild);
        
        setTimeout(function() {
            if (alertDiv.parentNode) {
                var bsAlert = new bootstrap.Alert(alertDiv);
                bsAlert.close();
            }
        }, 5000);
    }
}

function ajaxRequest(url, options = {}) {
    var defaults = {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    };
    
    var config = Object.assign({}, defaults, options);
    
    return fetch(url, config)
        .then(function(response) {
            return response.json();
        })
        .catch(function(error) {
            console.error('AJAX Error:', error);
            throw error;
        });
}

// Form handling for modals
function setupModalForm(modalId, formId, successCallback) {
    var modal = document.getElementById(modalId);
    var form = document.getElementById(formId);
    
    if (!modal || !form) return;
    
    // Reset form when modal is hidden
    modal.addEventListener('hidden.bs.modal', function() {
        form.reset();
        form.querySelectorAll('.is-invalid').forEach(function(el) {
            el.classList.remove('is-invalid');
        });
        form.querySelectorAll('.invalid-feedback').forEach(function(el) {
            el.textContent = '';
        });
        var submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = submitBtn.getAttribute('data-original-text') || submitBtn.innerHTML;
        }
    });
    
    // Focus first input when modal shows
    modal.addEventListener('shown.bs.modal', function() {
        var firstInput = form.querySelector('input, select, textarea');
        if (firstInput) firstInput.focus();
    });
    
    // Handle form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Clear previous errors
        form.querySelectorAll('.is-invalid').forEach(function(el) {
            el.classList.remove('is-invalid');
        });
        form.querySelectorAll('.invalid-feedback').forEach(function(el) {
            el.textContent = '';
        });
        
        var submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.setAttribute('data-original-text', submitBtn.innerHTML);
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
        }
        
        var formData = new FormData(form);
        
        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function(response) {
            return response.json();
        })
        .then(function(data) {
            if (data.success) {
                var bsModal = bootstrap.Modal.getInstance(modal);
                bsModal.hide();
                showAlert('success', data.message || 'Operation completed successfully.');
                if (successCallback) successCallback(data);
            } else {
                if (data.errors) {
                    Object.keys(data.errors).forEach(function(field) {
                        var input = form.querySelector('[name="' + field + '"]');
                        if (input) {
                            input.classList.add('is-invalid');
                            var feedback = input.parentElement.querySelector('.invalid-feedback');
                            if (feedback) {
                                feedback.textContent = data.errors[field];
                            }
                        }
                    });
                }
                if (data.message) {
                    showAlert('danger', data.message, form);
                }
            }
        })
        .catch(function(error) {
            showAlert('danger', 'An error occurred. Please try again.', form);
        })
        .finally(function() {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = submitBtn.getAttribute('data-original-text') || submitBtn.innerHTML;
            }
        });
    });
}