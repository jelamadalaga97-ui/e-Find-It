<?php
require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

$user = currentUser();
$csrfToken = generateCsrfToken();

$success = getFlash('success');
$error = getFlash('error');

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid session. Please try again.';
    } else {
        $emailInput = $_POST['email'] ?? '';
        $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';

        if ($email === '') {
            $error = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif ($userModel->emailExists($email, $user['id'])) {
            $error = 'This email address is already in use.';
        } else {
            if ($userModel->update($user['id'], ['email' => $email])) {
                $success = 'Email address updated successfully.';
                $user = currentUser();
            } else {
                $error = 'Failed to update email address.';
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid session. Please try again.';
    } else {
        $currentPw = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $newPw = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $confirmPw = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

        if (!password_verify($currentPw, $user['password_hash'])) {
            $error = 'Current password is incorrect.';
        } elseif ($newPw !== $confirmPw) {
            $error = 'New passwords do not match.';
        } elseif (strlen($newPw) < 8) {
            $error = 'Password must be at least 8 characters.';
        } else {
            if ($userModel->updatePassword($user['id'], $newPw)) {
                $success = 'Password changed successfully.';
            } else {
                $error = 'Failed to change password.';
            }
            $user = currentUser();
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile_pic'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        jsonResponse(['error' => 'Invalid session. Please try again.'], 403);
    }

    if (!isset($_FILES['profile_pic']) || $_FILES['profile_pic']['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['error' => 'No image selected.'], 400);
    }

    $file = $_FILES['profile_pic'];
    if (!is_uploaded_file($file['tmp_name'])) {
        jsonResponse(['error' => 'Invalid image upload.'], 400);
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        jsonResponse(['error' => 'Image must be no larger than 5MB.'], 400);
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensionsByMime = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ];
    if (!is_string($mime) || !isset($extensionsByMime[$mime]) || !getimagesize($file['tmp_name'])) {
        jsonResponse(['error' => 'Only PNG, JPG, JPEG, GIF, or WebP images are allowed.'], 400);
    }

    $uploadDir = UPLOAD_DIR . DIRECTORY_SEPARATOR . 'profile_pics' . DIRECTORY_SEPARATOR;
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0750, true) && !is_dir($uploadDir)) {
        jsonResponse(['error' => 'Profile image storage is unavailable.'], 500);
    }

    $filename = 'profile_' . (int)$user['id'] . '_' . bin2hex(random_bytes(8)) . '.' . $extensionsByMime[$mime];
    $filepath = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        jsonResponse(['error' => 'Failed to save profile picture.'], 500);
    }

    if ($userModel->update($user['id'], ['profile_pic' => $filename])) {
        $oldPic = basename((string)($user['profile_pic'] ?? ''));
        if ($oldPic !== '' && is_file($uploadDir . $oldPic)) {
            unlink($uploadDir . $oldPic);
        }
        $_SESSION['profile_pic'] = $filename;
        setFlash('success', 'Profile picture updated successfully.');
        jsonResponse(['success' => true, 'profile_pic' => $filename]);
    } else {
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        jsonResponse(['error' => 'Failed to update profile picture.'], 500);
    }
}

$profilePicUrl = !empty($user['profile_pic'])
    ? APP_URL . '/uploads/profile_pics/' . $user['profile_pic'] . '?v=' . time()
    : '';

$pageTitle = 'My Profile - ' . APP_NAME;
$extraCss = '<link href="' . e(APP_URL) . '/assets/css/my_profile.css?v=' . e(APP_VERSION) . '" rel="stylesheet">'
    . '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.css">';
include __DIR__ . '/includes/header.php';
?>

<div class="profile-container">
    <!-- Banner: Avatar + User Info -->
    <div class="banner">
        <div class="profile-avatar" id="avatarTrigger"
             onclick="openAvatarModal()">
            <?php if (!empty($user['profile_pic'])): ?>
                <img id="bannerProfileImage" src="<?= e($profilePicUrl) ?>" alt="Profile Picture">
            <?php else: ?>
                <span id="avatarInitial">
                    <?= e(strtoupper(substr($user['username'], 0, 2))) ?>
                </span>
            <?php endif; ?>
            <div class="avatar-overlay">
                <i class="bi bi-camera"></i>
            </div>
        </div>
        <div>
            <div class="banner-name"><?= e($user['username']) ?></div>
            <div class="banner-role"><?= e(ucfirst($user['role'])) ?></div>
            <span class="banner-status">
                <span class="status-dot"></span><?= e(ucfirst($user['status'])) ?>
            </span>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible">
            <i class="bi bi-check-circle me-2"></i><?= e($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error alert-dismissible">
            <i class="bi bi-exclamation-circle me-2"></i><?= e($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Account Information -->
    <div class="profile-card">
        <div class="section-header">
            <div class="section-icon">
                <i class="bi bi-info-circle"></i>
            </div>
            <div>
                <div class="section-title">Account Information</div>
                <div class="section-subtitle">View your account details</div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Username</label>
                <input type="text" value="<?= e($user['username']) ?>" disabled>
            </div>
            <div class="form-group">
                <label>Role</label>
                <input type="text" value="<?= e(ucfirst($user['role'])) ?>" disabled>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Status</label>
                <input type="text" value="<?= e(ucfirst($user['status'])) ?>" disabled>
            </div>
            <div class="form-group">
                <label>Member Since</label>
                <input type="text" value="<?= e(formatDateTime($user['created_at'] ?? '')) ?>" disabled>
            </div>
        </div>

        <form method="POST" id="profileForm" class="mt-4">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="form-row">
                <div class="form-group">
                    <label for="profile_email"><i class="bi bi-envelope"></i> Email Address</label>
                    <input type="email" id="profile_email" name="email"
                           value="<?= e($user['email'] ?? '') ?>"
                           placeholder="Enter email address" required>
                </div>
            </div>
            <button type="submit" name="update_profile" class="btn btn-primary">
                <i class="bi bi-save me-2"></i>Save Email
            </button>
        </form>
    </div>

    <!-- Change Password -->
    <div class="profile-card">
        <div class="section-header">
            <div class="section-icon">
                <i class="bi bi-lock"></i>
            </div>
            <div>
                <div class="section-title">Change Password</div>
                <div class="section-subtitle">Update your password regularly for security</div>
            </div>
        </div>

        <form method="POST" id="passwordForm" class="password-fields">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="form-group">
                <label for="current_password"><i class="bi bi-lock"></i> Current Password</label>
                <input type="password" id="current_password" name="current_password"
                       placeholder="Enter current password" required>
            </div>
            <div class="form-group">
                <label for="new_password"><i class="bi bi-lock"></i> New Password</label>
                <input type="password" id="new_password" name="new_password"
                       minlength="8" placeholder="Min 8 characters" required>
            </div>
            <div class="form-group">
                <label for="confirm_password"><i class="bi bi-lock"></i> Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password"
                       placeholder="Confirm new password" required>
            </div>
            <button type="submit" name="change_password" class="btn btn-primary">
                <i class="bi bi-save me-2"></i>Update Password
            </button>
        </form>
    </div>
</div>

<!-- Avatar Upload Modal -->
<div id="avatarModal">
    <div class="modal-content avatar-modal-content">
        <div class="d-flex justify-content-between align-items-center mb-4 avatar-modal-header">
            <h3 class="m-0">Update Profile Picture</h3>
            <button type="button" class="btn-close" aria-label="Close" onclick="closeAvatarModal()"></button>
        </div>

        <div id="uploadArea" class="avatar-upload-area" onclick="document.getElementById('fileInput').click()">
            <i class="bi bi-cloud-upload avatar-upload-icon"></i>
            <p class="avatar-upload-title">Click to upload image</p>
            <p class="avatar-upload-caption">PNG, JPG, JPEG, GIF, or WebP up to 5MB</p>
            <input type="file" id="fileInput" accept="image/png, image/jpeg, image/jpg, image/gif, image/webp"
                   style="display: none;" onchange="previewAvatar(event)">
        </div>

        <div id="cropperArea" class="avatar-cropper-area">
            <div class="avatar-cropper-stage">
                <img id="profileImagePreview" src="" alt="Profile preview">
            </div>

            <div class="avatar-cropper-toolbar">
                <button type="button" class="btn btn-outline-secondary avatar-toolbar-btn" id="zoomOutBtn">Zoom Out</button>
                <button type="button" class="btn btn-outline-secondary avatar-toolbar-btn" id="zoomInBtn">Zoom In</button>
                <button type="button" class="btn btn-outline-secondary avatar-toolbar-btn" id="resetCropBtn">Reset</button>
            </div>

            <div class="d-flex justify-content-end gap-2 avatar-actions">
                <button type="button" class="btn btn-secondary" onclick="closeAvatarModal()">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveAvatarBtn">
                    <i class="bi bi-check"></i> Save Photo
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.js"></script>
<script>
let cropper = null;
let currentCropImageSource = '';

const avatarModal = document.getElementById('avatarModal');
const uploadArea = document.getElementById('uploadArea');
const fileInput = document.getElementById('fileInput');
const cropperArea = document.getElementById('cropperArea');
const profileImagePreview = document.getElementById('profileImagePreview');
const saveAvatarBtn = document.getElementById('saveAvatarBtn');
const zoomInBtn = document.getElementById('zoomInBtn');
const zoomOutBtn = document.getElementById('zoomOutBtn');
const resetCropBtn = document.getElementById('resetCropBtn');

function resetAvatarModalState() {
    if (cropper) {
        cropper.destroy();
        cropper = null;
    }

    profileImagePreview.src = '';
    currentCropImageSource = '';

    if (fileInput) {
        fileInput.value = '';
    }

    if (uploadArea) {
        uploadArea.style.display = 'block';
    }

    if (cropperArea) {
        cropperArea.style.display = 'none';
    }
}

function closeAvatarModal() {
    if (avatarModal) {
        avatarModal.classList.remove('active');
    }
    resetAvatarModalState();
}

function previewAvatar(event) {
    const file = event.target.files && event.target.files[0];
    if (!file) {
        return;
    }

    if (!file.type || !file.type.startsWith('image/')) {
        alert('Please select a valid image file.');
        fileInput.value = '';
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        alert('Please choose an image smaller than 5MB.');
        fileInput.value = '';
        return;
    }

    if (typeof Cropper === 'undefined') {
        alert('Image cropper is not available. Please refresh the page and try again.');
        return;
    }

    const reader = new FileReader();
    reader.onload = function (e) {
        const source = e.target && e.target.result;
        if (!source) {
            return;
        }

        currentCropImageSource = source;

        if (cropper) {
            cropper.destroy();
            cropper = null;
        }

        profileImagePreview.src = source;

        if (uploadArea) {
            uploadArea.style.display = 'none';
        }

        if (cropperArea) {
            cropperArea.style.display = 'block';
        }

        cropper = new Cropper(profileImagePreview, {
            aspectRatio: 1,
            viewMode: 1,
            dragMode: 'move',
            autoCropArea: 0.85,
            responsive: true,
            restore: false,
            guides: true,
            center: true,
            highlight: true,
            background: false,
            movable: true,
            zoomable: true,
            scalable: false,
            rotatable: false,
            cropBoxMovable: true,
            cropBoxResizable: true,
            toggleDragModeOnDblclick: false,
            minCropBoxWidth: 120,
            minCropBoxHeight: 120,
            checkCrossOrigin: false
        });

    };

    reader.readAsDataURL(file);
}

zoomInBtn.addEventListener('click', function () {
    if (cropper) {
        cropper.zoom(0.1);
    }
});

zoomOutBtn.addEventListener('click', function () {
    if (cropper) {
        cropper.zoom(-0.1);
    }
});

resetCropBtn.addEventListener('click', function () {
    if (cropper) {
        cropper.reset();
    }
});

saveAvatarBtn.addEventListener('click', function () {
    if (!cropper) {
        alert('Please upload an image before saving.');
        return;
    }

    const canvas = cropper.getCroppedCanvas({
        width: 512,
        height: 512,
        imageSmoothingQuality: 'high'
    });

    if (!canvas) {
        alert('Unable to crop the image. Please try again.');
        return;
    }

    const btn = this;
    const originalHtml = btn.innerHTML;
    const formData = new FormData();

    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-spinner bi-spin me-2"></i>Saving...';

    canvas.toBlob(function (blob) {
        if (!blob) {
            alert('Unable to prepare the cropped image. Please try again.');
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            return;
        }

        formData.append('profile_pic', blob, 'profile_' + Date.now() + '.png');
        formData.append('csrf_token', '<?= e($csrfToken) ?>');
        formData.append('update_profile_pic', '1');

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            if (data.success) {
                window.location.reload();
            } else {
                alert(data.error || 'Failed to upload profile picture.');
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        })
        .catch(function () {
            alert('Failed to upload profile picture.');
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        });
    }, 'image/png');
});

window.openAvatarModal = function () {
    if (avatarModal) {
        avatarModal.classList.add('active');
    }
    resetAvatarModalState();
};
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
