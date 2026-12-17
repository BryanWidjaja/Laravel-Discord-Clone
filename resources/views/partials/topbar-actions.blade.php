<div class="position-relative">
    <button
        type="button"
        class="icon-btn"
        title="{{ __('chat.topbar.pinned_messages_tooltip') }}"
        aria-label="{{ __('chat.topbar.pinned_messages_tooltip') }}"
        aria-expanded="false"
        data-bs-toggle="tooltip"
        data-bs-placement="bottom"
        data-bs-trigger="hover"
        data-pins-toggle
        data-phone-details-open="pins"
    >
        <svg viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">
            <path d="M235.33,104l-53.47,53.65c4.56,12.67,6.45,33.89-13.19,60A15.93,15.93,0,0,1,157,224c-.38,0-.75,0-1.13,0a16,16,0,0,1-11.32-4.69L96.29,171,53.66,213.66a8,8,0,0,1-11.32-11.32L85,159.71l-48.3-48.3A16,16,0,0,1,38,87.63c25.42-20.51,49.75-16.48,60.4-13.14L152,20.7a16,16,0,0,1,22.63,0l60.69,60.68A16,16,0,0,1,235.33,104Z"/>
        </svg>
    </button>
    <div class="d-none pins-popout" data-pins-popout>
        <div class="pins-popout-header">{{ __('chat.topbar.pinned_messages_heading') }}</div>
        <div class="pins-popout-list" data-pins-list></div>
    </div>
</div>
<button
    type="button"
    class="icon-btn"
    title="{{ __('chat.topbar.member_list') }}"
    aria-label="{{ __('chat.topbar.member_list') }}"
    aria-pressed="true"
    data-bs-toggle="tooltip"
    data-bs-placement="bottom"
    data-bs-trigger="hover"
    data-member-toggle
    data-phone-details-open="members"
>
    <svg viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">
        <path d="M164.47,195.63a8,8,0,0,1-6.7,12.37H10.23a8,8,0,0,1-6.7-12.37,95.83,95.83,0,0,1,47.22-37.71,60,60,0,1,1,66.5,0A95.83,95.83,0,0,1,164.47,195.63Zm87.91-.15a95.87,95.87,0,0,0-47.13-37.56A60,60,0,0,0,144.7,54.59a4,4,0,0,0-1.33,6A75.83,75.83,0,0,1,147,150.53a4,4,0,0,0,1.07,5.53,112.32,112.32,0,0,1,29.85,30.83,23.92,23.92,0,0,1,3.65,16.47,4,4,0,0,0,3.95,4.64h60.3a8,8,0,0,0,7.73-5.93A8.22,8.22,0,0,0,252.38,195.48Z"/>
    </svg>
</button>
