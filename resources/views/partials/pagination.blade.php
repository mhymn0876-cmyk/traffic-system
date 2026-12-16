{{-- ترقيم صفحات بسيط يناسب العربي. الاستخدام: {{ $users->links('partials.pagination') }} --}}
@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 text-sm" aria-label="الصفحات">
        @if ($paginator->onFirstPage())
            <span class="px-4 py-2 rounded-lg border border-slate-200 text-slate-300">السابق</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50">السابق</a>
        @endif

        <span class="text-slate-500">صفحة {{ $paginator->currentPage() }} من {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50">التالي</a>
        @else
            <span class="px-4 py-2 rounded-lg border border-slate-200 text-slate-300">التالي</span>
        @endif
    </nav>
@endif
