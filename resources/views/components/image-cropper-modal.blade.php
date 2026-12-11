<div class="modal fade" id="imageCropperModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" data-cropper-title>Crop Image</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="cropper-canvas-frame mb-3">
                    <canvas width="440" height="280" data-cropper-canvas></canvas>
                </div>
                <label for="cropperZoomRange" class="form-label small text-secondary mb-1">Zoom</label>
                <input
                    type="range"
                    id="cropperZoomRange"
                    class="form-range"
                    min="1"
                    max="3"
                    step="0.05"
                    value="1"
                    data-cropper-zoom
                >
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-discord" data-cropper-apply>Apply Crop</button>
            </div>
        </div>
    </div>
</div>
