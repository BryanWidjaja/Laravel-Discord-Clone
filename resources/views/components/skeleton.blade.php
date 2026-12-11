@props(['count' => 4])

<div class="d-flex flex-column gap-3" aria-hidden="true">
    @for ($itemIndex = 0; $itemIndex < $count; $itemIndex++)
        <div class="d-flex align-items-start gap-3">
            <div class="skeleton-circle"></div>
            <div class="flex-grow-1 d-flex flex-column gap-2">
                <div class="skeleton-line" style="width: 32%;"></div>
                <div class="skeleton-line" style="width: 78%;"></div>
            </div>
        </div>
    @endfor
</div>
