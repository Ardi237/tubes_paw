@props(['label', 'note' => null, 'tone' => null])

<div {{ $attributes->class(['metric-card']) }}>
    <span class="metric-label">{{ $label }}</span>
    <strong @class(['metric-value', 'text-danger' => $tone === 'danger', 'text-success' => $tone === 'success'])>{{ $slot }}</strong>
    @if($note)
        <small class="metric-note">{{ $note }}</small>
    @endif
</div>
