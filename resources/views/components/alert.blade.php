{{--
  Alert / flash message component.
  Props: type (success|danger|warning|info), message (string), dismissible (bool)
--}}
@props(['type' => 'info', 'message', 'dismissible' => false])

@php
$icons = [
    'success' => 'bi-check-circle-fill',
    'danger'  => 'bi-exclamation-triangle-fill',
    'warning' => 'bi-exclamation-circle-fill',
    'info'    => 'bi-info-circle-fill',
];
$icon = $icons[$type] ?? 'bi-info-circle-fill';
@endphp

<div class="alert alert-{{ $type }} alert-dismissible d-flex align-items-center gap-2 shadow-sm"
     role="alert">
    <i class="bi {{ $icon }} flex-shrink-0"></i>
    <div>{{ $message }}</div>
    @if($dismissible)
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
    @endif
</div>
