<form method="POST" action="{{ route('servers.roles.store', $activeServer) }}" class="d-flex gap-2 mb-3">
    @csrf
    <input
        type="text"
        name="name"
        class="form-control auth-input"
        placeholder="{{ __('servers.roles.new_name_placeholder') }}"
        aria-label="{{ __('servers.roles.new_name_placeholder') }}"
        maxlength="100"
        required
    >
    <button type="submit" class="btn btn-discord flex-shrink-0">{{ __('servers.roles.create') }}</button>
</form>

@if ($serverRoles->isEmpty())
    <p class="text-secondary mb-0">{{ __('servers.roles.empty') }}</p>
@endif

<div class="d-flex flex-column gap-2">
    @foreach ($serverRoles as $role)
        @php
            $isEditable = $role->position < $actorPosition;
            $canMoveUp = ! $loop->first && $role->position + 1 < $actorPosition;
        @endphp
        <div class="p-2 rounded surface-tertiary" data-server-role="{{ $role->name }}">
            <div class="d-flex align-items-center gap-2">
                <span class="server-role-dot" style="background-color: {{ $role->color }}"></span>
                <span class="small fw-semibold text-white text-truncate">{{ $role->name }}</span>
                <span class="text-xs text-secondary flex-shrink-0">
                    {{ trans_choice('servers.roles.member_count', $role->members_count, ['count' => $role->members_count]) }}
                </span>

                @if ($isEditable)
                    <div class="d-flex gap-1 ms-auto">
                        <form method="POST" action="{{ route('servers.roles.move', [$activeServer, $role]) }}">
                            @csrf
                            <input type="hidden" name="direction" value="up">
                            <button type="submit" class="btn btn-sm btn-outline-secondary" @disabled(! $canMoveUp)>{{ __('servers.roles.up') }}</button>
                        </form>
                        <form method="POST" action="{{ route('servers.roles.move', [$activeServer, $role]) }}">
                            @csrf
                            <input type="hidden" name="direction" value="down">
                            <button type="submit" class="btn btn-sm btn-outline-secondary" @disabled($loop->last)>{{ __('servers.roles.down') }}</button>
                        </form>
                    </div>
                @endif
            </div>

            @if ($isEditable)
                <details class="mt-2">
                    <summary class="small text-secondary">{{ __('servers.roles.edit') }}</summary>

                    <form method="POST" action="{{ route('servers.roles.update', [$activeServer, $role]) }}" class="mt-2">
                        @csrf
                        @method('PATCH')
                        <div class="d-flex gap-2 mb-2">
                            <input
                                type="text"
                                name="name"
                                value="{{ $role->name }}"
                                class="form-control auth-input"
                                aria-label="{{ __('servers.roles.role_name_aria') }}"
                                maxlength="100"
                                required
                            >
                            <input
                                type="color"
                                name="color"
                                value="{{ $role->color }}"
                                class="form-control form-control-color auth-input flex-shrink-0"
                                aria-label="{{ __('servers.roles.role_color_aria') }}"
                            >
                        </div>

                        <label class="form-check form-switch mb-2">
                            <input type="checkbox" class="form-check-input" name="is_hoisted" value="1" @checked($role->is_hoisted)>
                            <span class="form-check-label small">{{ __('servers.roles.hoist_label') }}</span>
                        </label>
                        <label class="form-check form-switch mb-3">
                            <input type="checkbox" class="form-check-input" name="is_mentionable" value="1" @checked($role->is_mentionable)>
                            <span class="form-check-label small">{{ __('servers.roles.mentionable_label') }}</span>
                        </label>

                        <div class="small fw-bold text-secondary mb-2">{{ __('servers.roles.permissions_heading') }}</div>
                        @foreach (\App\Enums\ServerPermission::cases() as $permission)
                            @php
                                $isChecked = ($role->permissions & $permission->value) !== 0;
                            @endphp
                            <label class="form-check form-switch mb-2">
                                <input
                                    type="checkbox"
                                    class="form-check-input"
                                    name="permissions[]"
                                    value="{{ $permission->value }}"
                                    @checked($isChecked)
                                    @disabled(! $isChecked && ! $can[$permission->name])
                                >
                                <span class="form-check-label small">
                                    <span class="d-block text-white">{{ $permission->label() }}</span>
                                    <span class="d-block text-secondary text-xs">{{ $permission->description() }}</span>
                                </span>
                            </label>
                        @endforeach

                        <button type="submit" class="btn btn-sm btn-success">{{ __('servers.roles.save') }}</button>
                    </form>

                    <form method="POST" action="{{ route('servers.roles.destroy', [$activeServer, $role]) }}" class="mt-2">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger">{{ __('servers.roles.delete') }}</button>
                    </form>
                </details>
            @endif
        </div>
    @endforeach
</div>
