    const form = document.getElementById('addTeacherForm');
    const modal = document.getElementById('addTeacherModal');
    const submitBtn = document.getElementById('addTeacherBtn');

    if (!form || !modal || !submitBtn) return;

    // Get inputs from Add Teacher form only
    const fullnameInput = form.querySelector('#addFullname');
    const usernameInput = form.querySelector('#addUsername');
    const passwordInput = form.querySelector('#addPassword');
    const confirmInput = form.querySelector('#addConfirmPassword');

    const passwordToggle = form.querySelector('#passwordToggle');
    const toggleIcon = form.querySelector('#toggleIcon');
    const usernameStatus = form.querySelector('#usernameStatus');
    const usernameAvailability = form.querySelector('#usernameAvailability');
    const confirmStatus = form.querySelector('#confirmStatus');

    const originalBtnText =
        submitBtn.getAttribute('data-original-text') || submitBtn.innerHTML;

    // PASSWORD MATCH VALIDATION
    function validatePasswordMatch() {

        const password = passwordInput.value;
        const confirmPassword = confirmInput.value;

        const feedback =
            confirmInput.closest('.mb-3').querySelector('.invalid-feedback');

        const statusIcon = confirmStatus
            ? confirmStatus.querySelector('i')
            : null;

        const statusText = confirmStatus
            ? confirmStatus.querySelector('span')
            : null;

        // Empty confirmation
        if (confirmPassword === '') {

            confirmInput.classList.remove('is-valid', 'is-invalid');

            if (feedback) feedback.textContent = '';

            if (confirmStatus) {
                confirmStatus.style.display = 'none';
            }

            updateSubmitButtonState();
            return false;
        }

        // Passwords match
        if (password !== '' && password === confirmPassword) {

            confirmInput.classList.remove('is-invalid');
            confirmInput.classList.add('is-valid');

            passwordInput.classList.remove('is-invalid');

            if (feedback) {
                feedback.textContent = '';
            }

            if (confirmStatus) {

                confirmStatus.style.display = 'inline-flex';

                if (statusIcon) {
                    statusIcon.className =
                        'bi bi-check-lg text-success me-1';
                }

                if (statusText) {
                    statusText.textContent = 'Passwords match';
                    statusText.className = 'text-success';
                }
            }

            updateSubmitButtonState();
            return true;
        }

        // Passwords do not match
        confirmInput.classList.remove('is-valid');
        confirmInput.classList.add('is-invalid');

        if (feedback) {
            feedback.textContent = 'Passwords do not match';
        }

        if (confirmStatus) {

            confirmStatus.style.display = 'inline-flex';

            if (statusIcon) {
                statusIcon.className =
                    'bi bi-x-lg text-danger me-1';
            }

            if (statusText) {
                statusText.textContent = 'Passwords do not match';
                statusText.className = 'text-danger';
            }
        }

        updateSubmitButtonState();
        return false;
    }

    // UPDATE CREATE TEACHER BUTTON
    function updateSubmitButtonState() {

        const passwordsMatch =
            passwordInput.value.length > 0 &&
            confirmInput.value.length > 0 &&
            passwordInput.value === confirmInput.value;

        submitBtn.disabled = !(
            passwordsMatch &&
            form.checkValidity()
        );
    }

    // PASSWORD INPUT LISTENERS
    passwordInput.addEventListener('input', validatePasswordMatch);
    confirmInput.addEventListener('input', validatePasswordMatch);

    passwordInput.addEventListener('change', validatePasswordMatch);
    confirmInput.addEventListener('change', validatePasswordMatch);

    // OTHER REQUIRED FIELDS
    form.querySelectorAll('input, select').forEach(function (input) {

        if (
            input !== passwordInput &&
            input !== confirmInput
        ) {
            input.addEventListener('input', updateSubmitButtonState);
            input.addEventListener('change', updateSubmitButtonState);
        }
    });

    updateSubmitButtonState();

    // RESET FORM WHEN MODAL CLOSES
    modal.addEventListener('hidden.bs.modal', function () {

        form.reset();

        form.querySelectorAll('.is-invalid').forEach(function (el) {
            el.classList.remove('is-invalid');
        });

        form.querySelectorAll('.is-valid').forEach(function (el) {
            el.classList.remove('is-valid');
        });

        form.querySelectorAll('.invalid-feedback').forEach(function (el) {
            el.textContent = '';
        });

        if (usernameStatus) {
            usernameStatus.style.display = 'none';
        }

        if (usernameAvailability) {
            usernameAvailability.textContent = '';
        }

        if (confirmStatus) {
            confirmStatus.style.display = 'none';
        }

        passwordInput.type = 'password';

        if (toggleIcon) {
            toggleIcon.className = 'bi bi-eye';
        }

        if (passwordToggle) {
            passwordToggle.setAttribute('aria-pressed', 'false');
        }

        submitBtn.innerHTML = originalBtnText;

        updateSubmitButtonState();
    });

    // FOCUS FULL NAME WHEN MODAL OPENS
    modal.addEventListener('shown.bs.modal', function () {

        if (fullnameInput) {
            fullnameInput.focus();
        }

        updateSubmitButtonState();
    });

    // PASSWORD VISIBILITY TOGGLE
    if (passwordToggle && toggleIcon) {

        passwordToggle.addEventListener('click', function () {

            const showPassword = passwordInput.type === 'password';

            passwordInput.type = showPassword ? 'text' : 'password';

            toggleIcon.className = showPassword
                ? 'bi bi-eye-slash'
                : 'bi bi-eye';

            passwordToggle.setAttribute(
                'aria-label',
                showPassword ? 'Hide password' : 'Show password'
            );

            passwordToggle.setAttribute(
                'aria-pressed',
                showPassword ? 'true' : 'false'
            );
        });
    }

    // USERNAME PATTERN VALIDATION
    function validateUsernamePattern() {

        if (!usernameInput || !usernameStatus) return;

        const value = usernameInput.value;

        if (value.length === 0) {

            usernameStatus.style.display = 'none';

            usernameInput.classList.remove('is-invalid');

            const feedback =
                usernameInput.parentElement.querySelector('.invalid-feedback');

            if (feedback) feedback.textContent = '';

            updateSubmitButtonState();
            return;
        }

        const pattern = /^[A-Za-z0-9_]+$/;

        if (pattern.test(value) && value.length >= 3 && value.length <= 30) {

            usernameStatus.style.display = 'inline-flex';

            usernameStatus.querySelector('i').className =
                'bi bi-check-lg text-success';

            usernameInput.classList.remove('is-invalid');

            checkUsernameAvailability(value);

        } else {

            usernameStatus.style.display = 'none';

            usernameInput.classList.add('is-invalid');

            const feedback =
                usernameInput.parentElement.querySelector('.invalid-feedback');

            if (feedback) {
                feedback.textContent =
                    'Use only letters, numbers, and underscores (3-30 characters).';
            }

            if (usernameAvailability) {
                usernameAvailability.textContent = '';
            }
        }

        updateSubmitButtonState();
    }

    if (usernameInput) {

        usernameInput.addEventListener('input', function () {

            clearTimeout(usernameInput._availabilityTimer);

            validateUsernamePattern();
        });
    }

    // USERNAME AVAILABILITY CHECK
    function checkUsernameAvailability(username) {

        if (!usernameAvailability || !usernameInput) return;

        clearTimeout(usernameInput._availabilityTimer);

        usernameInput._availabilityTimer = setTimeout(function () {

            const checkUrl =
                usernameInput.getAttribute('data-check-url');

            if (!checkUrl) return;

            usernameAvailability.innerHTML =
                '<span class="spinner-border spinner-border-sm me-1"></span>Checking...';

            fetch(
                checkUrl + '?username=' + encodeURIComponent(username),
                {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }
            )
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {

                // Ignore an outdated response if username has changed
                if (usernameInput.value !== username) return;

                if (data.available) {

                    usernameAvailability.innerHTML =
                        '<i class="bi bi-check-lg text-success me-1"></i>Available';

                    usernameAvailability.className = 'text-success';

                } else {

                    usernameAvailability.innerHTML =
                        '<i class="bi bi-x-lg text-danger me-1"></i>Taken';

                    usernameAvailability.className = 'text-danger';
                }

                updateSubmitButtonState();
            })
            .catch(function () {
                usernameAvailability.textContent = '';
            });

        }, 500);
    }

    // ADD TEACHER FORM SUBMISSION
    form.addEventListener('submit', async function (e) {

        e.preventDefault();

        // Validate password confirmation first
        if (!validatePasswordMatch()) {

            e.stopPropagation();
            confirmInput.focus();

            return;
        }

        // Check all required fields
        if (!form.checkValidity()) {

            e.stopPropagation();

            form.querySelectorAll('[required], [pattern]').forEach(function (el) {

                if (!el.checkValidity()) {

                    el.classList.add('is-invalid');

                    const feedback =
                        el.closest('.mb-3').querySelector('.invalid-feedback');

                    if (feedback) {

                        if (el.validity.valueMissing) {
                            feedback.textContent =
                                'This field is required.';
                        } else if (el.validity.patternMismatch) {
                            feedback.textContent =
                                'Please enter valid characters only.';
                        } else if (el.validity.tooShort) {
                            feedback.textContent =
                                'Value is too short.';
                        } else if (el.validity.tooLong) {
                            feedback.textContent =
                                'Value is too long.';
                        }
                    }
                }
            });

            updateSubmitButtonState();
            return;
        }

        // Check username availability before submitting
        const availabilityText = usernameAvailability
            ? usernameAvailability.textContent.trim().toLowerCase()
            : '';

        if (availabilityText === 'taken') {
            usernameInput.focus();
            return;
        }

        // Disable button while processing
        submitBtn.disabled = true;

        submitBtn.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2"></span>Creating...';

        const formData = new FormData(form);

        try {

            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await response.json();

            if (response.ok && data.success) {

                const bsModal = bootstrap.Modal.getInstance(modal);

                if (bsModal) {
                    bsModal.hide();
                }

                showAlert(
                    'success',
                    data.message || 'Teacher account created successfully.'
                );

                setTimeout(function () {
                    window.location.reload();
                }, 1000);

            } else {

                if (data.errors) {

                    Object.keys(data.errors).forEach(function (field) {

                        const input =
                            form.querySelector('[name="' + field + '"]');

                        if (input) {

                            input.classList.add('is-invalid');

                            const feedback =
                                input.closest('.mb-3').querySelector('.invalid-feedback');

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

        } catch (error) {

            console.error('Add Teacher Error:', error);

            showAlert(
                'danger',
                'An error occurred. Please try again.',
                form
            );

        } finally {

            submitBtn.innerHTML = originalBtnText;

            updateSubmitButtonState();
        }
    });

    document.querySelectorAll('.edit-user-btn').forEach(function (button) {
        button.addEventListener('click', async function (event) {
            event.preventDefault();
            event.stopPropagation();

            const userId = this.getAttribute('data-user-id');
            const editUserId = document.getElementById('editUserId');
            const editUsername = document.getElementById('editUsername');
            const editFullname = document.getElementById('editFullname');
            const editEmail = document.getElementById('editEmail');
            const editUserRole = document.getElementById('editUserRole');
            const editTeacherModal = document.getElementById('editTeacherModal');

            if (!userId || !editUserId || !editUsername || !editUserRole || !editTeacherModal) {
                return;
            }

            editUserId.value = userId;
            editUsername.value = '';
            editFullname.value = '';
            editEmail.value = '';
            editUserRole.value = 'Loading...';

            const editUrl = new URL('./edit_user.php', window.location.href);
            editUrl.searchParams.set('id', userId);

            try {
                const response = await fetch(editUrl.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const data = await response.json();

                if (!response.ok || !data.success || !data.user) {
                    throw new Error(data.message || 'Unable to load teacher details.');
                }

                editUserId.value = String(data.user.id ?? userId);
                editUsername.value = data.user.username || '';
                editFullname.value = data.user.fullname || '';
                editEmail.value = data.user.email || '';
                editUserRole.value = data.user.role || 'Teacher';

                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    const modalInstance = bootstrap.Modal.getOrCreateInstance(editTeacherModal);
                    modalInstance.show();
                }
            } catch (error) {
                console.error('Edit Teacher Error:', error);
                showAlert('danger', error.message || 'Unable to load teacher details.');
            }
        });
    });

    const editTeacherForm = document.getElementById('editTeacherForm');
    const editTeacherBtn = document.getElementById('editTeacherBtn');
    const editTeacherModal = document.getElementById('editTeacherModal');

    if (editTeacherForm) {
        const editUsernameInput = editTeacherForm.querySelector('[name="username"]');
        const editFullnameInput = editTeacherForm.querySelector('[name="fullname"]');
        const editEmailInput = editTeacherForm.querySelector('[name="email"]');
        const editUsernameStatus = document.getElementById('editUsernameStatus');
        const editUsernameAvailability = document.getElementById('editUsernameAvailability');
        const originalEditBtnText = editTeacherBtn
            ? (editTeacherBtn.getAttribute('data-original-text') || editTeacherBtn.innerHTML)
            : '';

        function validateEditUsernamePattern() {
            if (!editUsernameInput || !editUsernameStatus) return;

            const value = editUsernameInput.value.trim();

            if (value.length === 0) {
                editUsernameStatus.style.display = 'none';
                editUsernameInput.classList.remove('is-invalid');

                const feedback = editUsernameInput.parentElement.querySelector('.invalid-feedback');
                if (feedback) feedback.textContent = '';

                if (editUsernameAvailability) {
                    editUsernameAvailability.textContent = '';
                }

                if (editTeacherBtn) {
                    updateEditSubmitButtonState();
                }
                return;
            }

            const pattern = /^[A-Za-z0-9_]+$/;

            if (pattern.test(value) && value.length >= 3 && value.length <= 30) {
                editUsernameStatus.style.display = 'inline-flex';
                editUsernameStatus.querySelector('i').className = 'bi bi-check-lg text-success';
                editUsernameInput.classList.remove('is-invalid');

                checkEditUsernameAvailability(value);
            } else {
                editUsernameStatus.style.display = 'none';
                editUsernameInput.classList.add('is-invalid');

                const feedback = editUsernameInput.parentElement.querySelector('.invalid-feedback');
                if (feedback) {
                    feedback.textContent = 'Use only letters, numbers, and underscores (3-30 characters).';
                }

                if (editUsernameAvailability) {
                    editUsernameAvailability.textContent = '';
                }
            }

            if (editTeacherBtn) {
                updateEditSubmitButtonState();
            }
        }

        function checkEditUsernameAvailability(username) {
            if (!editUsernameInput || !editUsernameAvailability || !editUsernameInput.dataset.checkUrl) return;

            clearTimeout(editUsernameInput._availabilityTimer);
            editUsernameInput._availabilityTimer = setTimeout(function () {
                const userId = document.getElementById('editUserId')?.value || '';
                const checkUrl = new URL(editUsernameInput.dataset.checkUrl, window.location.href);

                checkUrl.searchParams.set('username', username);
                if (userId) {
                    checkUrl.searchParams.set('exclude_id', userId);
                }

                editUsernameAvailability.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Checking...';

                fetch(checkUrl.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(function (response) {
                    return response.json();
                })
                .then(function (data) {
                    if (editUsernameInput.value.trim() !== username) return;

                    if (data.available) {
                        editUsernameAvailability.innerHTML = '<i class="bi bi-check-lg text-success me-1"></i>Available';
                        editUsernameAvailability.className = 'text-success';
                    } else {
                        editUsernameAvailability.innerHTML = '<i class="bi bi-x-lg text-danger me-1"></i>Taken';
                        editUsernameAvailability.className = 'text-danger';
                    }

                    updateEditSubmitButtonState();
                })
                .catch(function () {
                    editUsernameAvailability.textContent = '';
                });
            }, 500);
        }

        function updateEditSubmitButtonState() {
            if (!editTeacherBtn || !editTeacherForm) return;

            const availabilityText = editUsernameAvailability
                ? editUsernameAvailability.textContent.trim().toLowerCase()
                : '';

            const isUsernameTaken = availabilityText === 'taken';
            editTeacherBtn.disabled = !(editTeacherForm.checkValidity() && !isUsernameTaken);
        }

        editTeacherForm.querySelectorAll('input').forEach(function (input) {
            if (input !== editEmailInput) {
                input.addEventListener('input', function () {
                    if (input === editUsernameInput) {
                        clearTimeout(editUsernameInput._availabilityTimer);
                        validateEditUsernamePattern();
                    } else {
                        updateEditSubmitButtonState();
                    }
                });
                input.addEventListener('change', function () {
                    if (input === editUsernameInput) {
                        validateEditUsernamePattern();
                    } else {
                        updateEditSubmitButtonState();
                    }
                });
            }
        });

        if (editUsernameInput) {
            editUsernameInput.addEventListener('input', function () {
                clearTimeout(editUsernameInput._availabilityTimer);
                validateEditUsernamePattern();
            });
        }

        if (editTeacherForm) {
            editTeacherForm.addEventListener('submit', async function (event) {
                event.preventDefault();

                if (!editTeacherForm.checkValidity()) {
                    event.stopPropagation();

                    editTeacherForm.querySelectorAll('[required], [pattern]').forEach(function (el) {
                        if (!el.checkValidity()) {
                            el.classList.add('is-invalid');

                            const feedback = el.closest('.mb-3')?.querySelector('.invalid-feedback');
                            if (feedback) {
                                if (el.validity.valueMissing) {
                                    feedback.textContent = 'This field is required.';
                                } else if (el.validity.patternMismatch) {
                                    feedback.textContent = 'Please enter valid characters only.';
                                } else if (el.validity.tooShort) {
                                    feedback.textContent = 'Value is too short.';
                                } else if (el.validity.tooLong) {
                                    feedback.textContent = 'Value is too long.';
                                }
                            }
                        }
                    });

                    updateEditSubmitButtonState();
                    return;
                }

                const availabilityText = editUsernameAvailability
                    ? editUsernameAvailability.textContent.trim().toLowerCase()
                    : '';

                if (availabilityText === 'taken') {
                    editUsernameInput.focus();
                    return;
                }

                if (editTeacherBtn) {
                    editTeacherBtn.disabled = true;
                    editTeacherBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';
                }

                const formData = new FormData(editTeacherForm);

                try {
                    const response = await fetch(editTeacherForm.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        const modalInstance = bootstrap.Modal.getInstance(editTeacherModal);
                        if (modalInstance) {
                            modalInstance.hide();
                        }

                        showAlert('success', data.message || 'Teacher account updated successfully.');

                        setTimeout(function () {
                            window.location.reload();
                        }, 1000);
                    } else {
                        if (data.errors) {
                            Object.keys(data.errors).forEach(function (field) {
                                const input = editTeacherForm.querySelector('[name="' + field + '"]');
                                if (input) {
                                    input.classList.add('is-invalid');
                                    const feedback = input.closest('.mb-3')?.querySelector('.invalid-feedback');
                                    if (feedback) {
                                        feedback.textContent = data.errors[field];
                                    }
                                }
                            });
                        }

                        showAlert('danger', data.message || 'Unable to update teacher details.', editTeacherForm);
                    }
                } catch (error) {
                    console.error('Edit Teacher Error:', error);
                    showAlert('danger', 'An error occurred. Please try again.', editTeacherForm);
                } finally {
                    if (editTeacherBtn) {
                        editTeacherBtn.innerHTML = originalEditBtnText;
                        updateEditSubmitButtonState();
                    }
                }
            });
        }

        if (editTeacherModal) {
            editTeacherModal.addEventListener('hidden.bs.modal', function () {
                editTeacherForm.reset();
                editTeacherForm.querySelectorAll('.is-invalid').forEach(function (el) {
                    el.classList.remove('is-invalid');
                });
                editTeacherForm.querySelectorAll('.is-valid').forEach(function (el) {
                    el.classList.remove('is-valid');
                });
                editTeacherForm.querySelectorAll('.invalid-feedback').forEach(function (el) {
                    el.textContent = '';
                });

                if (editUsernameStatus) {
                    editUsernameStatus.style.display = 'none';
                }

                if (editUsernameAvailability) {
                    editUsernameAvailability.textContent = '';
                    editUsernameAvailability.className = '';
                }

                if (editTeacherBtn) {
                    editTeacherBtn.innerHTML = originalEditBtnText;
                }

                updateEditSubmitButtonState();
            });

            editTeacherModal.addEventListener('shown.bs.modal', function () {
                if (editFullnameInput) {
                    editFullnameInput.focus();
                }
                validateEditUsernamePattern();
                updateEditSubmitButtonState();
            });
        }
    }

    document.querySelectorAll('.reset-password-btn').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();

            const resetModal = document.getElementById('resetPasswordModal');
            const resetUserId = document.getElementById('resetUserId');
            const resetUserName = document.getElementById('resetUserName');
            const resetPasswordInput = document.getElementById('resetPassword');
            const resetPasswordToggle = document.getElementById('resetPasswordToggle');
            const resetToggleIcon = document.getElementById('resetToggleIcon');

            if (!resetModal || !resetUserId || !resetUserName || !resetPasswordInput) {
                return;
            }

            const userId = this.getAttribute('data-user-id');
            const username = this.getAttribute('data-username') || 'this user';

            resetUserId.value = userId || '';
            resetUserName.textContent = username;
            resetPasswordInput.value = '';
            resetPasswordInput.type = 'password';

            if (resetPasswordToggle) {
                resetPasswordToggle.setAttribute('aria-label', 'Show password');
                resetPasswordToggle.setAttribute('aria-pressed', 'false');
            }

            if (resetToggleIcon) {
                resetToggleIcon.className = 'bi bi-eye';
            }

            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const modalInstance = bootstrap.Modal.getOrCreateInstance(resetModal);
                modalInstance.show();
            }
        });
    });

    const resetPasswordToggle = document.getElementById('resetPasswordToggle');
    if (resetPasswordToggle) {
        const resetPasswordInput = document.getElementById('resetPassword');
        const resetToggleIcon = document.getElementById('resetToggleIcon');

        resetPasswordToggle.addEventListener('click', function () {
            if (!resetPasswordInput || !resetToggleIcon) {
                return;
            }

            const showPassword = resetPasswordInput.type === 'password';
            resetPasswordInput.type = showPassword ? 'text' : 'password';
            resetToggleIcon.className = showPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            resetPasswordToggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
            resetPasswordToggle.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
        });
    }
