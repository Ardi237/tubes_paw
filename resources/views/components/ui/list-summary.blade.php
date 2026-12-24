@props(['paginator', 'name'])

<div class="list-summary">
    @if($paginator->total() === 0)
        0 {{ $name }}
    @elseif($paginator->isEmpty())
        Halaman ini kosong. Total {{ $paginator->total() }} {{ $name }}.
    @else
        Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} {{ $name }}
    @endif
</div>
