{{--
  Dashboard stat card.
  Props: title, value, icon, color (primary|success|warning|danger|info), subtitle
--}}
@props(['title', 'value', 'icon', 'color' => 'primary', 'subtitle' => null])

<div class="card stat-card border-0 shadow-sm h-100">
    <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <p class="stat-card-title text-muted mb-1">{{ $title }}</p>
                <h3 class="stat-card-value mb-0 fw-bold">{{ $value }}</h3>
                @if($subtitle)
                    <small class="text-muted">{{ $subtitle }}</small>
                @endif
            </div>
            <div class="stat-card-icon bg-{{ $color }}-subtle text-{{ $color }}">
                <i class="bi {{ $icon }}"></i>
            </div>
        </div>
    </div>
</div>
