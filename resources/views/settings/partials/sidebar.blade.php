@section('sidebar_header')
    <span class="settings-nav-heading p-0">{{ __('settings.nav.user_settings') }}</span>
@endsection

@section('sidebar_body')
    <nav class="settings-nav" aria-label="{{ __('settings.nav.user_settings') }}">
        <a
            href="{{ route('settings.index', ['section' => 'account']) }}"
            class="settings-nav-item {{ request()->routeIs('settings.index') ? 'is-active' : '' }}"
            @if (request()->routeIs('settings.index')) aria-current="page" @endif
        >
            {{ __('settings.nav.my_account') }}
        </a>
        <div class="settings-nav-divider"></div>
        <div class="settings-nav-heading">{{ __('settings.nav.app_settings') }}</div>
        <a
            href="{{ route('settings.language') }}"
            class="settings-nav-item {{ request()->routeIs('settings.language') ? 'is-active' : '' }}"
            @if (request()->routeIs('settings.language')) aria-current="page" @endif
        >
            {{ __('settings.nav.language') }}
        </a>
        <div class="settings-nav-divider"></div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="settings-nav-item is-danger">{{ __('settings.nav.log_out') }}</button>
        </form>
    </nav>
@endsection
