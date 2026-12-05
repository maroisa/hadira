{{-- Hanya tampil bila datanya lebih dari satu halaman; satu halaman tidak perlu keterangan "Menampilkan 1–3 dari 3" --}}
@if ($paginator->hasPages())
    <div class="table-foot">
        <span>Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data</span>

        @if ($paginator->hasPages())
            <nav class="pagination" aria-label="Navigasi halaman">
                @if ($paginator->onFirstPage())
                    <span class="arrow" aria-disabled="true" style="opacity:.4"><x-icon name="chevron-left" :size="16" /></span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" class="arrow" aria-label="Sebelumnya"><x-icon name="chevron-left" :size="16" /></a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span>{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="current" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" class="arrow" aria-label="Berikutnya"><x-icon name="chevron-right" :size="16" /></a>
                @else
                    <span class="arrow" aria-disabled="true" style="opacity:.4"><x-icon name="chevron-right" :size="16" /></span>
                @endif
            </nav>
        @endif
    </div>
@endif
