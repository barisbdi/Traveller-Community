<span class="avatar avatar-sm" aria-hidden="true">
    @if ($member->photoUrl())
        <img src="{{ $member->photoUrl() }}" alt="">
    @else
        {{ Str::upper($member->username[0]) }}
    @endif
</span>
