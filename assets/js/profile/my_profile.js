(function () {
    let cropper = null;

    const avatarModal = document.getElementById('avatarModal');
    const uploadArea = document.getElementById('uploadArea');
    const cropperArea = document.getElementById('cropperArea');
    const fileInput = document.getElementById('fileInput');
    const previewImage = document.getElementById('profileImagePreview');
    const zoomInBtn = document.getElementById('zoomInBtn');
    const zoomOutBtn = document.getElementById('zoomOutBtn');
    const resetCropBtn = document.getElementById('resetCropBtn');
    const saveAvatarBtn = document.getElementById('saveAvatarBtn');

    function resetUploadState() {
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }

        if (previewImage) {
            previewImage.src = '';
        }

        if (fileInput) {
            fileInput.value = '';
        }

        if (cropperArea) {
            cropperArea.style.display = 'none';
        }

        if (uploadArea) {
            uploadArea.style.display = 'block';
        }
    }

    window.openAvatarModal = function () {
        if (avatarModal) {
            avatarModal.classList.add('active');
            avatarModal.style.display = 'flex';
            document.body.classList.add('avatar-modal-open');
        }

        resetUploadState();
    };

    window.closeAvatarModal = function () {
        if (avatarModal) {
            avatarModal.classList.remove('active');
            avatarModal.style.display = 'none';
            document.body.classList.remove('avatar-modal-open');
        }

        resetUploadState();
    };

    window.loadImage = function (event) {
        const input = event.target;
        const file = input.files && input.files[0];

        if (!file) {
            return;
        }

        if (!file.type || !file.type.startsWith('image/')) {
            alert('Please select a valid image file.');
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            alert('Please choose an image smaller than 5MB.');
            input.value = '';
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

            if (cropper) {
                cropper.destroy();
                cropper = null;
            }

            previewImage.src = source;

            if (cropperArea) {
                cropperArea.style.display = 'block';
            }

            if (uploadArea) {
                uploadArea.style.display = 'none';
            }

            cropper = new Cropper(previewImage, {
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
                minCropBoxHeight: 120
            });

        };

        reader.readAsDataURL(file);
    };

    if (zoomInBtn) {
        zoomInBtn.addEventListener('click', function () {
            if (cropper) {
                cropper.zoom(0.1);
            }
        });
    }

    if (zoomOutBtn) {
        zoomOutBtn.addEventListener('click', function () {
            if (cropper) {
                cropper.zoom(-0.1);
            }
        });
    }

    if (resetCropBtn) {
        resetCropBtn.addEventListener('click', function () {
            if (cropper) {
                cropper.reset();
            }
        });
    }

    if (saveAvatarBtn) {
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
                formData.append('csrf_token', document.querySelector('input[name="csrf_token"]') ? document.querySelector('input[name="csrf_token"]').value : '');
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
                        return;
                    }

                    alert(data.error || 'Failed to upload profile picture.');
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                })
                .catch(function () {
                    alert('Failed to upload profile picture.');
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                });
            }, 'image/png');
        });
    }
})();
