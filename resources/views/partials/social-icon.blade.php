<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
    @switch($network)
        @case('x')
            <path d="M4 4h4l12 16h-4ZM19.5 4 13 11.3M10.8 13.2 4.5 20" />
            @break
        @case('instagram')
            <rect x="4" y="4" width="16" height="16" rx="4.5" /><circle cx="12" cy="12" r="3.7" /><path d="M16.7 7.3h.01" />
            @break
        @case('facebook')
            <path d="M16.5 4H14.5A3.5 3.5 0 0 0 11 7.5V21M7.5 12H15.5" />
            @break
        @case('linkedin')
            <rect x="3.5" y="3.5" width="17" height="17" rx="3" /><path d="M8 11v5.5M8 7.8h.01M12 16.5V11M12 13.5a2.2 2.2 0 0 1 4.4 0v3" />
            @break
        @default
            <circle cx="12" cy="12" r="8.5" /><path d="M3.5 12h17M12 3.5c5 5 5 12 0 17M12 3.5c-5 5-5 12 0 17" />
    @endswitch
</svg>
