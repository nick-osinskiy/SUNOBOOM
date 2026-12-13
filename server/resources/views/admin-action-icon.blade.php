<button type="button" class="sb-request-icon sb-request-icon-{{ $icon }}" title="{{ $label }}" aria-label="{{ $label }}"
  @if (isset($target)) aria-controls="{{ $target }}" aria-expanded="{{ ($expanded ?? false) ? 'true' : 'false' }}" @endif
  @if (isset($decision)) data-decision="{{ $decision }}" @elseif (isset($target)) data-request-panel @endif>
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($icon)
      @case('approve') <path d="m5 12 4 4L19 6"/> @break
      @case('reject') <path d="m6 6 12 12M18 6 6 18"/> @break
      @case('edit') <path d="m13.5 6.5 4 4M4 20l1-5 11-11a2.8 2.8 0 0 1 4 4L9 19Z"/> @break
      @case('mail') <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/> @break
      @case('delete') <path d="M3 6h18M9 6V4h6v2m4 0-1 14H6L5 6m5 4v6m4-6v6"/> @break
      @case('shield') <path d="M12 22s7-3.5 7-10V5l-7-3-7 3v7c0 6.5 7 10 7 10Z"/><path d="M9 11h6m-3-3v6"/> @break
      @case('details') <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/> @break
    @endswitch
  </svg>
</button>
