import { t } from './i18n';

export function initImageCropper() {
    const modalElement = document.getElementById('imageCropperModal');

    if (! modalElement) {
        return;
    }

    const canvas = modalElement.querySelector('[data-cropper-canvas]');
    const zoomInput = modalElement.querySelector('[data-cropper-zoom]');
    const applyButton = modalElement.querySelector('[data-cropper-apply]');
    const titleElement = modalElement.querySelector('[data-cropper-title]');

    if (! canvas || ! zoomInput || ! applyButton) {
        return;
    }

    const context = canvas.getContext('2d');
    const state = {
        image: null,
        shape: 'circle',
        zoom: 1,
        offsetX: 0,
        offsetY: 0,
        isDragging: false,
        dragStartX: 0,
        dragStartY: 0,
        onComplete: null
    };

    const drawCanvas = () => {
        if (! context) {
            return;
        }

        const width = canvas.width;
        const height = canvas.height;
        context.clearRect(0, 0, width, height);
        context.fillStyle = '#1e1f22';
        context.fillRect(0, 0, width, height);

        if (state.image) {
            const baseScale = Math.max(width / state.image.width, height / state.image.height);
            const scaledWidth = state.image.width * baseScale * state.zoom;
            const scaledHeight = state.image.height * baseScale * state.zoom;
            const drawX = (width - scaledWidth) / 2 + state.offsetX;
            const drawY = (height - scaledHeight) / 2 + state.offsetY;
            context.drawImage(state.image, drawX, drawY, scaledWidth, scaledHeight);
        }

        context.save();
        context.fillStyle = 'rgba(0, 0, 0, 0.58)';
        context.beginPath();
        context.rect(0, 0, width, height);

        if (state.shape === 'circle') {
            const radius = Math.min(width, height) * 0.4;
            context.arc(width / 2, height / 2, radius, 0, Math.PI * 2, true);
        } else {
            const rectWidth = width * 0.86;
            const rectHeight = rectWidth / 2;
            const rectX = (width - rectWidth) / 2;
            const rectY = (height - rectHeight) / 2;
            context.rect(rectX + rectWidth, rectY, -rectWidth, rectHeight);
        }

        context.fill('evenodd');
        context.strokeStyle = '#5865f2';
        context.lineWidth = 2;
        context.beginPath();

        if (state.shape === 'circle') {
            const radius = Math.min(width, height) * 0.4;
            context.arc(width / 2, height / 2, radius, 0, Math.PI * 2);
        } else {
            const rectWidth = width * 0.86;
            const rectHeight = rectWidth / 2;
            const rectX = (width - rectWidth) / 2;
            const rectY = (height - rectHeight) / 2;
            context.rect(rectX, rectY, rectWidth, rectHeight);
        }

        context.stroke();
        context.restore();
    };

    canvas.addEventListener('pointerdown', (downEvent) => {
        state.isDragging = true;
        state.dragStartX = downEvent.clientX - state.offsetX;
        state.dragStartY = downEvent.clientY - state.offsetY;
        canvas.setPointerCapture(downEvent.pointerId);
    });

    canvas.addEventListener('pointermove', (moveEvent) => {
        if (! state.isDragging) {
            return;
        }

        state.offsetX = moveEvent.clientX - state.dragStartX;
        state.offsetY = moveEvent.clientY - state.dragStartY;
        drawCanvas();
    });

    canvas.addEventListener('pointerup', (upEvent) => {
        state.isDragging = false;
        canvas.releasePointerCapture(upEvent.pointerId);
    });

    zoomInput.addEventListener('input', () => {
        state.zoom = Number(zoomInput.value);
        drawCanvas();
    });

    applyButton.addEventListener('click', () => {
        if (! state.image) {
            return;
        }

        const exportCanvas = document.createElement('canvas');
        let outputWidth = 640;
        let outputHeight = 320;

        if (state.shape === 'circle') {
            outputWidth = 256;
            outputHeight = 256;
        }

        exportCanvas.width = outputWidth;
        exportCanvas.height = outputHeight;
        const exportContext = exportCanvas.getContext('2d');

        if (! exportContext) {
            return;
        }

        const width = canvas.width;
        const height = canvas.height;
        const baseScale = Math.max(width / state.image.width, height / state.image.height);
        const scaledWidth = state.image.width * baseScale * state.zoom;
        const scaledHeight = state.image.height * baseScale * state.zoom;
        const drawX = (width - scaledWidth) / 2 + state.offsetX;
        const drawY = (height - scaledHeight) / 2 + state.offsetY;

        let cropX = 0;
        let cropY = 0;
        let cropWidth = width;
        let cropHeight = height;

        if (state.shape === 'circle') {
            const radius = Math.min(width, height) * 0.4;
            cropX = width / 2 - radius;
            cropY = height / 2 - radius;
            cropWidth = radius * 2;
            cropHeight = radius * 2;
        } else {
            cropWidth = width * 0.86;
            cropHeight = cropWidth / 2;
            cropX = (width - cropWidth) / 2;
            cropY = (height - cropHeight) / 2;
        }

        const ratioX = outputWidth / cropWidth;
        const ratioY = outputHeight / cropHeight;

        exportContext.drawImage(
            state.image,
            (drawX - cropX) * ratioX,
            (drawY - cropY) * ratioY,
            scaledWidth * ratioX,
            scaledHeight * ratioY
        );

        const dataUrl = exportCanvas.toDataURL('image/png');
        const modalInstance = window.BootstrapUI.Modal.getOrCreateInstance(modalElement);
        modalInstance.hide();

        if (typeof state.onComplete === 'function') {
            state.onComplete(dataUrl);
        }
    });

    window.DiscordCropper = {
        open(file, shape, onComplete) {
            const reader = new FileReader();

            reader.onload = () => {
                const loadedImage = new Image();

                loadedImage.onload = () => {
                    state.image = loadedImage;

                    if (shape === 'rect') {
                        state.shape = 'rect';
                    } else {
                        state.shape = 'circle';
                    }

                    state.zoom = 1;
                    state.offsetX = 0;
                    state.offsetY = 0;
                    state.onComplete = onComplete;
                    zoomInput.value = '1';

                    if (titleElement) {
                        titleElement.textContent = state.shape === 'circle'
                            ? t('cropper.profile_title')
                            : t('cropper.banner_title');
                    }

                    const { Modal } = window.BootstrapUI;
                    const modalInstance = Modal.getOrCreateInstance(modalElement);
                    modalInstance.show();
                    drawCanvas();
                };

                loadedImage.src = String(reader.result);
            };

            reader.readAsDataURL(file);
        }
    };

    document.addEventListener('change', (changeEvent) => {
        const inputElement = changeEvent.target;

        if (! (inputElement instanceof HTMLInputElement)) {
            return;
        }

        const shape = inputElement.getAttribute('data-crop-shape');

        if (! shape || ! inputElement.files || inputElement.files.length === 0) {
            return;
        }

        const targetHiddenSelector = inputElement.getAttribute('data-crop-target');
        const previewSelector = inputElement.getAttribute('data-crop-preview');

        window.DiscordCropper.open(inputElement.files[0], shape, (croppedDataUrl) => {
            if (targetHiddenSelector) {
                const hiddenInput = document.querySelector(targetHiddenSelector);

                if (hiddenInput) {
                    hiddenInput.value = croppedDataUrl;
                    hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }

            if (previewSelector) {
                const previewElement = document.querySelector(previewSelector);

                if (previewElement instanceof HTMLImageElement) {
                    previewElement.src = croppedDataUrl;
                } else if (previewElement) {
                    previewElement.style.backgroundImage = `url(${croppedDataUrl})`;
                }
            }
        });
    });
}
