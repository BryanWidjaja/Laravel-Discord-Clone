<div class="modal fade" id="createServerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('servers.store') }}" data-create-server-form>
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title">Create a Server</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div data-create-server-step="1">
                        <p class="small text-secondary mb-3">Step 1 of 2: Tell us about your community.</p>

                        <div class="mb-3">
                            <label for="create_server_name" class="form-label auth-label">Server name <span class="text-danger">*</span></label>
                            <input type="text" id="create_server_name" name="name" class="form-control auth-input" required maxlength="100">
                        </div>

                        <div class="mb-3">
                            <label for="create_server_description" class="form-label auth-label">Description <span class="text-danger">*</span></label>
                            <textarea id="create_server_description" name="description" rows="3" class="form-control auth-input" required maxlength="1000"></textarea>
                        </div>

                        <div class="mb-2">
                            <label for="create_server_category" class="form-label auth-label">Category <span class="text-danger">*</span></label>
                            <select id="create_server_category" name="category" class="form-select auth-input" required>
                                @foreach (\App\Enums\ServerCategory::values() as $categoryOption)
                                    <option value="{{ $categoryOption }}">{{ $categoryOption }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="d-none" data-create-server-step="2">
                        <p class="small text-secondary mb-3">Step 2 of 2: Customize icon, banner, and visibility.</p>

                        <div class="mb-3">
                            <label for="create_server_icon_input" class="form-label auth-label">Server icon (1:1 circle)</label>
                            <input
                                type="file"
                                id="create_server_icon_input"
                                accept="image/*"
                                class="form-control auth-input"
                                data-crop-shape="circle"
                                data-crop-target="#create_server_cropped_icon"
                            >
                            <input type="hidden" id="create_server_cropped_icon" name="cropped_icon">
                        </div>

                        <div class="mb-3">
                            <label for="create_server_banner_input" class="form-label auth-label">Server banner (2:1 rectangle)</label>
                            <input
                                type="file"
                                id="create_server_banner_input"
                                accept="image/*"
                                class="form-control auth-input"
                                data-crop-shape="rect"
                                data-crop-target="#create_server_cropped_banner"
                            >
                            <input type="hidden" id="create_server_cropped_banner" name="cropped_banner">
                        </div>
                    </div>
                </div>

                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-link d-none" data-create-server-back>Back</button>
                    <div class="ms-auto d-flex gap-2">
                        <button type="button" class="btn btn-discord" data-create-server-next>Next Step</button>
                        <button type="submit" class="btn btn-discord d-none" data-create-server-submit>Create Server</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
