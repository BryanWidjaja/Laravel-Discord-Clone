<div class="phone-only phone-details-header">
    @include('home.partials.phone-back')
    <span class="phone-details-title text-truncate">{{ $detailsTitle }}</span>
    <div class="phone-details-tabs" role="tablist">
        <button
            type="button"
            class="phone-details-tab"
            role="tab"
            aria-selected="true"
            data-phone-details-tab="members"
        >
            {{ __('workspace.phone.members') }}
        </button>
        <button
            type="button"
            class="phone-details-tab"
            role="tab"
            aria-selected="false"
            data-phone-details-tab="pins"
        >
            {{ __('workspace.phone.pins') }}
        </button>
    </div>
</div>
<div class="phone-only" data-phone-pins-slot></div>
