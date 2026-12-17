<div class="modal fade" id="createServerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('servers.store') }}" data-create-server-form>
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title">{{ __('workspace.modals.create_server.title') }}</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('workspace.modals.close') }}"></button>
                </div>

                <div class="modal-body">
                    <div data-create-server-step="1">
                        <p class="small text-secondary mb-3">{{ __('workspace.modals.create_server.step1_description') }}</p>

                        <div class="mb-3">
                            <label for="create_server_name" class="form-label auth-label">{{ __('workspace.modals.create_server.server_name') }} <span class="text-danger">*</span></label>
                            <input type="text" id="create_server_name" name="name" class="form-control auth-input" required maxlength="100">
                        </div>

                        <div class="mb-3">
                            <label for="create_server_description" class="form-label auth-label">{{ __('workspace.modals.create_server.description') }} <span class="text-danger">*</span></label>
                            <textarea id="create_server_description" name="description" rows="3" class="form-control auth-input" required maxlength="1000"></textarea>
                        </div>

                        <div class="mb-2">
                            <label for="create_server_category" class="form-label auth-label">{{ __('workspace.modals.create_server.category') }} <span class="text-danger">*</span></label>
                            <select id="create_server_category" name="category" class="form-select auth-input" required>
                                @foreach (\App\Enums\ServerCategory::cases() as $categoryCase)
                                    <option value="{{ $categoryCase->value }}">{{ __('workspace.categories.' . match ($categoryCase) { \App\Enums\ServerCategory::Gaming => 'gaming', \App\Enums\ServerCategory::Music => 'music', \App\Enums\ServerCategory::Education => 'education', \App\Enums\ServerCategory::ScienceAndTech => 'science_and_tech', \App\Enums\ServerCategory::Entertainment => 'entertainment', \App\Enums\ServerCategory::Community => 'community' }) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="d-none" data-create-server-step="2">
                        <p class="small text-secondary mb-3">{{ __('workspace.modals.create_server.step2_description') }}</p>

                        <div class="mb-3">
                            <label for="create_server_icon_input" class="form-label auth-label">{{ __('workspace.modals.create_server.icon_label') }}</label>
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
                            <label for="create_server_banner_input" class="form-label auth-label">{{ __('workspace.modals.create_server.banner_label') }}</label>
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
                    <button type="button" class="btn btn-link d-none" data-create-server-back>{{ __('workspace.modals.back') }}</button>
                    <div class="ms-auto d-flex gap-2">
                        <button type="button" class="btn btn-discord" data-create-server-next>{{ __('workspace.modals.create_server.next_step') }}</button>
                        <button type="submit" class="btn btn-discord d-none" data-create-server-submit>{{ __('workspace.modals.create_server.submit') }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
