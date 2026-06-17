{{--
  Status badge using the Enum's badgeClass() method.
  Props: status (a backed Enum instance with badgeClass() and label() methods)
--}}
@props(['status'])

<span class="{{ $status->badgeClass() }}">{{ $status->label() }}</span>
