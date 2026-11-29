{{--
    Pagination bertema "Dapur Hangat".
    Pemakaian: {{ $recipes->links('partials.pagination') }}
    Kata benda opsional: {{ $reviews->links('partials.pagination', ['noun' => 'ulasan']) }}
    Variabel $paginator dan $elements dikirim otomatis oleh Laravel.
--}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col items-center gap-3">
        <p class="text-sm text-zinc-600 dark:text-zinc-400">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} {{ $noun ?? 'resep' }}
        </p>

        <ul class="flex flex-wrap items-center justify-center gap-1.5">
            {{-- Sebelumnya --}}
            <li>
                @if ($paginator->onFirstPage())
                    <span class="inline-flex h-10 items-center rounded-pill px-4 text-sm text-zinc-400 dark:text-zinc-600" aria-disabled="true">← Sebelumnya</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex h-10 items-center rounded-pill px-4 text-sm font-medium hover:bg-terakota-100 dark:hover:bg-zinc-800">← Sebelumnya</a>
                @endif
            </li>

            {{-- Nomor halaman --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="px-2 text-zinc-400">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li class="max-sm:hidden">
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex size-10 items-center justify-center rounded-full bg-terakota text-sm font-semibold text-white shadow-card">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="Halaman {{ $page }}" class="inline-flex size-10 items-center justify-center rounded-full text-sm font-medium hover:bg-terakota-100 dark:hover:bg-zinc-800">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            {{-- Berikutnya --}}
            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex h-10 items-center rounded-pill px-4 text-sm font-medium hover:bg-terakota-100 dark:hover:bg-zinc-800">Berikutnya →</a>
                @else
                    <span class="inline-flex h-10 items-center rounded-pill px-4 text-sm text-zinc-400 dark:text-zinc-600" aria-disabled="true">Berikutnya →</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
