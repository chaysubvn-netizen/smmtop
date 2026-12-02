@extends('blog.layout')
@section('title', $pageTitle ?? 'Blog')
@section('description', $metaDescription ?? '')
@section('content')
<section class="blog-hero">
    <div class="blog-shell hero-content">
        <div class="sparkles"><i></i><i></i><i></i><i></i></div>
        <span class="eyebrow">Our Blogs</span>
        <h1>Recently Posted <em>Blog</em></h1>
        <p>Khám phá bài viết, hướng dẫn và kinh nghiệm mới nhất giúp bạn phát triển hiệu quả trên mạng xã hội.</p>
    </div>
</section>
<section class="blog-list-section">
    <div class="blog-shell">
        @if($posts->count())
            <div class="post-grid">
                @foreach($posts as $post)
                    <article class="post-card">
                        <a class="post-image" href="{{ route('blog.show', $post->slug) }}">
                            @if($post->thumbnail)<img src="{{ asset($post->thumbnail) }}" alt="{{ $post->display_title }}" loading="lazy">@else<div class="image-fallback">BLOG</div>@endif
                            @if($post->display_date)<time>{{ $post->display_date }}</time>@endif
                        </a>
                        <div class="post-meta"><span>{{ trim(explode(',', $post->tags ?: 'Blog')[0]) }}</span><b>BY {{ $siteName }}</b></div>
                        <h2><a href="{{ route('blog.show', $post->slug) }}">{{ $post->display_title }}</a></h2>
                        <p>{{ $post->display_excerpt }}</p>
                        <a class="read-more" href="{{ route('blog.show', $post->slug) }}">Đọc thêm <span>→</span></a>
                    </article>
                @endforeach
            </div>
            @if($posts->hasPages())
                <nav class="blog-pagination" aria-label="Phân trang">
                    @if($posts->onFirstPage())<span class="disabled">← Trang trước</span>@else<a href="{{ $posts->previousPageUrl() }}">← Trang trước</a>@endif
                    <b>Trang {{ $posts->currentPage() }} / {{ $posts->lastPage() }}</b>
                    @if($posts->hasMorePages())<a href="{{ $posts->nextPageUrl() }}">Trang sau →</a>@else<span class="disabled">Trang sau →</span>@endif
                </nav>
            @endif
        @else
            <div class="empty-posts"><b>Chưa có bài viết</b><p>Các bài viết mới sẽ sớm xuất hiện tại đây.</p><a class="landing-button" href="{{ route('landing') }}">Về trang chủ →</a></div>
        @endif
    </div>
</section>
@endsection