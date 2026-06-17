{{--
  Page header with title, subtitle, and optional action button slot.
  Props: title (string), subtitle (string, optional)
  Slots: actions
--}}
@props(['title', 'subtitle' => null])

<div class="d-flex align-items-start justify-content-between mb-4 flex-wrap gap-3">
    <div>
        <h4 class="fw-bold mb-0">{{ $title }}</h4>
        @if($subtitle)
            <p class="text-muted mb-0 mt-1 small">{{ $subtitle }}</p>
        @endif
    </div>
    @if(isset($actions))
        <div class="d-flex gap-2 flex-wrap">
            {{ $actions }}
        </div>
    @endif
</div>
