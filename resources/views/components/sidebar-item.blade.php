{{--
  Sidebar navigation item.
  Props: route (string), icon (Bootstrap Icons class), label (string)

  WHY a component instead of repeating <a href...> in the layout:
  The "active" detection logic (does the current URL match this route?)
  would be copy-pasted 15 times. A component keeps it DRY and testable.
--}}
@props(['route', 'icon', 'label'])

@php
    $isActive = request()->routeIs($route) || request()->routeIs($route . '.*');
@endphp

<a href="{{ route($route) }}"
   class="sidebar-nav-item {{ $isActive ? 'active' : '' }}">
    <i class="{{ $icon }} sidebar-nav-icon"></i>
    <span>{{ $label }}</span>
</a>
