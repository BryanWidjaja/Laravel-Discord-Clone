import { t } from './i18n';

const CANVAS_BACKGROUND = '#1e1f22';
const OVERLAY_COLOR = 'rgba(0, 0, 0, 0.58)';
const OUTLINE_COLOR = '#5865f2';
const OUTLINE_WIDTH = 2;
const CIRCLE_RADIUS_RATIO = 0.4;
const RECT_WIDTH_RATIO = 0.86;
const RECT_ASPECT_DIVISOR = 2;
const HALF_DIVISOR = 2;
const CIRCLE_OUTPUT_SIZE = 256;
const RECT_OUTPUT_WIDTH = 640;
const RECT_OUTPUT_HEIGHT = 320;

function circleRadius(width, height) {
    return Math.min(width, height) * CIRCLE_RADIUS_RATIO;
}

function rectBox(width, height) {
    const rectWidth = width * RECT_WIDTH_RATIO;
    const rectHeight = rectWidth / RECT_ASPECT_DIVISOR;

    return {
        x: (width - rectWidth) / HALF_DIVISOR,
        y: (height - rectHeight) / HALF_DIVISOR,
        width: rectWidth,
        height: rectHeight
    };
}

function cropBoxFor(shape, width, height) {
    if (shape === 'circle') {
        const radius = circleRadius(width, height);

        return {
            x: width / HALF_DIVISOR - radius,
            y: height / HALF_DIVISOR - radius,
            width: radius * HALF_DIVISOR,
            height: radius * HALF_DIVISOR
        };
    }

    return rectBox(width, height);
}

function imagePlacement(state, canvas) {
    const baseScale = Math.max(canvas.width / state.image.width, canvas.height / state.image.height);
    const scaledWidth = state.image.width * baseScale * state.zoom;
    const scaledHeight = state.image.height * baseScale * state.zoom;

    return {
        x: (canvas.width - scaledWidth) / HALF_DIVISOR + state.offsetX,
        y: (canvas.height - scaledHeight) / HALF_DIVISOR + state.offsetY,
        width: scaledWidth,
        height: scaledHeight
    };
}

function traceHole(context, shape, width, height) {
    if (shape === 'circle') {
        const radius = circleRadius(width, height);
        context.arc(width / HALF_DIVISOR, height / HALF_DIVISOR, radius, 0, Math.PI * 2, true);

        return;
    }

    const box = rectBox(width, height);
    context.rect(box.x + box.width, box.y, -box.width, box.height);
}

function traceOutline(context, shape, width, height) {
    if (shape === 'circle') {
        const radius = circleRadius(width, height);
        context.arc(width / HALF_DIVISOR, height / HALF_DIVISOR, radius, 0, Math.PI * 2);

        return;
    }

    const box = rectBox(width, height);
    context.rect(box.x, box.y, box.width, box.height);
}

function drawCanvas(context, canvas, state) {
    if (! context) {
        return;
    }

    const { width, height } = canvas;
    context.clearRect(0, 0, width, height);
    context.fillStyle = CANVAS_BACKGROUND;
    context.fillRect(0, 0, width, height);

    if (state.image) {
        const placement = imagePlacement(state, canvas);
        context.drawImage(state.image, placement.x, placement.y, placement.width, placement.height);
    }

    context.save();
    context.fillStyle = OVERLAY_COLOR;
    context.beginPath();
    context.rect(0, 0, width, height);
    traceHole(context, state.shape, width, height);
    context.fill('evenodd');
    context.strokeStyle = OUTLINE_COLOR;
    context.lineWidth = OUTLINE_WIDTH;
    context.beginPath();
    traceOutline(context, state.shape, width, height);
    context.stroke();
    context.restore();
}

function renderCroppedDataUrl(canvas, state) {
    const exportCanvas = document.createElement('canvas');
    const isCircle = state.shape === 'circle';
    const outputWidth = isCircle ? CIRCLE_OUTPUT_SIZE : RECT_OUTPUT_WIDTH;
    const outputHeight = isCircle ? CIRCLE_OUTPUT_SIZE : RECT_OUTPUT_HEIGHT;
    exportCanvas.width = outputWidth;
    exportCanvas.height = outputHeight;
    const exportContext = exportCanvas.getContext('2d');

    if (! exportContext) {
        return null;
    }

    const placement = imagePlacement(state, canvas);
    const cropBox = cropBoxFor(state.shape, canvas.width, canvas.height);
    const ratioX = outputWidth / cropBox.width;
    const ratioY = outputHeight / cropBox.height;

    exportContext.drawImage(
        state.image,
        (placement.x - cropBox.x) * ratioX,
        (placement.y - cropBox.y) * ratioY,
        placement.width * ratioX,
        placement.height * ratioY
    );

    return exportCanvas.toDataURL('image/png');
}

function bindDragEvents(canvas, context, state) {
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
        drawCanvas(context, canvas, state);
    });

    canvas.addEventListener('pointerup', (upEvent) => {
        state.isDragging = false;
        canvas.releasePointerCapture(upEvent.pointerId);
    });
}

function bindApplyButton(applyButton, modalElement, canvas, state) {
    applyButton.addEventListener('click', () => {
        if (! state.image) {
            return;
        }

        const dataUrl = renderCroppedDataUrl(canvas, state);

        if (dataUrl === null) {
            return;
        }

        const modalInstance = window.BootstrapUI.Modal.getOrCreateInstance(modalElement);
        modalInstance.hide();

        if (typeof state.onComplete === 'function') {
            state.onComplete(dataUrl);
        }
    });
}

function applyCroppedResult(inputElement, croppedDataUrl) {
    const targetHiddenSelector = inputElement.getAttribute('data-crop-target');
    const previewSelector = inputElement.getAttribute('data-crop-preview');

    if (targetHiddenSelector) {
        const hiddenInput = document.querySelector(targetHiddenSelector);

        if (hiddenInput) {
            hiddenInput.value = croppedDataUrl;
            hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }

    if (! previewSelector) {
        return;
    }

    const previewElement = document.querySelector(previewSelector);

    if (previewElement instanceof HTMLImageElement) {
        previewElement.src = croppedDataUrl;
    } else if (previewElement) {
        previewElement.style.backgroundImage = `url(${croppedDataUrl})`;
    }
}

function bindCropInputs() {
    document.addEventListener('change', (changeEvent) => {
        const inputElement = changeEvent.target;

        if (! (inputElement instanceof HTMLInputElement)) {
            return;
        }

        const shape = inputElement.getAttribute('data-crop-shape');

        if (! shape || ! inputElement.files || inputElement.files.length === 0) {
            return;
        }

        window.DiscordCropper.open(inputElement.files[0], shape, (croppedDataUrl) => {
            applyCroppedResult(inputElement, croppedDataUrl);
        });
    });
}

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

    const showLoadedImage = (loadedImage, shape, onComplete) => {
        state.image = loadedImage;
        state.shape = shape === 'rect' ? 'rect' : 'circle';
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

        window.BootstrapUI.Modal.getOrCreateInstance(modalElement).show();
        drawCanvas(context, canvas, state);
    };

    bindDragEvents(canvas, context, state);
    bindApplyButton(applyButton, modalElement, canvas, state);
    bindCropInputs();

    zoomInput.addEventListener('input', () => {
        state.zoom = Number(zoomInput.value);
        drawCanvas(context, canvas, state);
    });

    window.DiscordCropper = {
        open(file, shape, onComplete) {
            const reader = new FileReader();

            reader.onload = () => {
                const loadedImage = new Image();

                loadedImage.onload = () => {
                    showLoadedImage(loadedImage, shape, onComplete);
                };

                loadedImage.src = String(reader.result);
            };

            reader.readAsDataURL(file);
        }
    };
}
