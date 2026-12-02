<li class="pc-item">
    <a href="{{ $menu->href ?? '#' }}" class="pc-link" target="{{ $menu->target ?? '_self' }}">
        <span class="pc-micon">
            @if($menu->icon)
                <img src="{{ asset($menu->icon) }}" alt="{{ $menu->name }}" class="pc-micon-img">
            @else
                <iconify-icon icon="solar:link-linear"></iconify-icon>
            @endif
        </span>
        <span class="pc-mtext">{{ $menu->name }}</span>
    </a>
</li>
