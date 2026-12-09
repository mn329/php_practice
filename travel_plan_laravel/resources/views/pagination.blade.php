{{-- ページ番号のリンク（AppServiceProvider で既定のページネーション表示に設定） --}}
@if ($paginator->hasPages())
    <nav class="pagination">
        @foreach (range(1, $paginator->lastPage()) as $page)
            <a href="{{ $paginator->url($page) }}" class="{{ $page === $paginator->currentPage() ? 'current' : '' }}">{{ $page }}</a>
        @endforeach
    </nav>
@endif
