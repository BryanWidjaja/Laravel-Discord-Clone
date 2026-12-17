<div class="d-flex flex-column gap-2">
    @foreach ($membersList as $memberRow)
        @php
            $rowUser = $memberRow->user;
            $rowRoles = $memberRow->roles->sortByDesc('position');
            $rowIsSelf = $memberRow->user_id === auth()->id();
            $rowIsOwner = (int) $activeServer->owner_id === (int) $memberRow->user_id;
            $isRankedBelowActor = $isOwner || $memberRow->highestRolePosition() < $actorPosition;
            $canKickRow = $can['KickMembers'] && ! $rowIsSelf && ! $rowIsOwner && $isRankedBelowActor;
            $canTransferRow = $isOwner && ! $rowIsSelf;
        @endphp
        <div class="p-2 rounded surface-tertiary" data-server-member="{{ $rowUser->effectiveDisplayName() }}">
            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                <div class="d-flex align-items-center gap-2">
                    <img src="{{ $rowUser->avatarUrl() }}" alt="" width="32" height="32" class="rounded-circle object-fit-cover">
                    <div>
                        <div class="small fw-semibold text-white">{{ $rowUser->effectiveDisplayName() }}</div>
                        <div class="d-flex align-items-center gap-2 flex-wrap text-secondary text-xs">
                            @forelse ($rowRoles as $role)
                                <span class="d-flex align-items-center gap-1">
                                    <span class="server-role-dot" style="background-color: {{ $role->color }}"></span>
                                    {{ $role->name }}
                                </span>
                            @empty
                                <span>{{ __('servers.members.no_roles') }}</span>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-1 flex-wrap">
                    @if ($canTransferRow)
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-secondary"
                            data-bs-toggle="modal"
                            data-bs-target="#transferOwnershipModal"
                            data-member-id="{{ $memberRow->user_id }}"
                            data-member-name="{{ $rowUser->effectiveDisplayName() }}"
                        >
                            {{ __('servers.members.transfer_ownership') }}
                        </button>
                    @endif

                    @if ($canKickRow)
                        <button
                            type="button"
                            class="btn btn-sm btn-danger"
                            data-bs-toggle="modal"
                            data-bs-target="#kickMemberModal"
                            data-member-action="{{ route('servers.members.destroy', [$activeServer, $memberRow]) }}"
                            data-member-name="{{ $rowUser->effectiveDisplayName() }}"
                        >
                            {{ __('servers.members.kick') }}
                        </button>
                    @endif
                </div>
            </div>

            @if ($can['ManageRoles'] && $serverRoles->isNotEmpty())
                <details class="mt-2">
                    <summary class="small text-secondary">{{ __('servers.members.edit_roles') }}</summary>

                    <form method="POST" action="{{ route('servers.members.roles', [$activeServer, $memberRow]) }}" class="mt-2">
                        @csrf
                        @method('PUT')
                        @foreach ($serverRoles as $role)
                            @php
                                $hasRole = $rowRoles->contains($role);
                                $isAssignable = $role->position < $actorPosition;
                            @endphp
                            <label class="form-check mb-1">
                                <input
                                    type="checkbox"
                                    class="form-check-input"
                                    name="role_ids[]"
                                    value="{{ $role->id }}"
                                    @checked($hasRole)
                                    @disabled(! $isAssignable)
                                >
                                <span class="form-check-label small">{{ $role->name }}</span>
                            </label>
                            @if ($hasRole && ! $isAssignable)
                                <input type="hidden" name="role_ids[]" value="{{ $role->id }}">
                            @endif
                        @endforeach

                        <button type="submit" class="btn btn-sm btn-success mt-2">{{ __('servers.members.save_roles') }}</button>
                    </form>
                </details>
            @endif
        </div>
    @endforeach
</div>
