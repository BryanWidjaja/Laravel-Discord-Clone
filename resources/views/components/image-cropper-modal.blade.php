<div class="modal fade" id="imageCropperModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" data-cropper-title>{{ __('workspace.modals.cropper.title') }}</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('workspace.modals.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="cropper-canvas-frame mb-3">
                    <canvas width="440" height="280" data-cropper-canvas></canvas>
                </div>
                <label for="cropperZoomRange" class="form-label small text-secondary mb-1">{{ __('workspace.modals.cropper.zoom') }}</label>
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
                <button type="button" class="btn btn-link" data-bs-dismiss="modal">{{ __('workspace.modals.cancel') }}</button>
                <button type="button" class="btn btn-discord" data-cropper-apply>{{ __('workspace.modals.cropper.apply') }}</button>
            </div>
        </div>
    </div>
</div>
