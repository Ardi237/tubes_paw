@props(['title', 'description' => null])

<div class="page-header list-header">
    <div>
        <h1>{{ $title }}</h1>
        @if($description)
            <p>{{ $description }}</p>
        @endif
    </div>
    <div class="list-header-actions">{{ $slot }}</div>
</div>
