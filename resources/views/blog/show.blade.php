@extends('blog.layout')
@section('title', $pageTitle ?? $post->title)
@section('description', $metaDescription ?? $post->display_excerpt)
@section('content')
<section class="article-hero">
    <div class="blog-shell article-heading">
        <a class="breadcrumb" href="{{ route('blog.index') }}">Blog</a><span>/</span><span>{{ $post->display_breadcrumb_title }}</span>
        <h1>{{ $post->display_title }}</h1>
        @if($post->display_excerpt)<p>{{ $post->display_excerpt }}</p>@endif
        <div class="article-meta"><time>{{ $post->display_date_time }}</time>@if($post->display_tags)<span>{{ $post->display_tags }}</span>@endif</div>
    </div>
</section>
<section class="article-section">
    <article class="blog-shell article-card">
        @if($post->thumbnail)<img class="article-cover" src="{{ asset($post->thumbnail) }}" alt="{{ $post->display_title }}">@endif
        <div class="article-content blog-content">{!! $post->content !!}</div>
        <div class="article-bottom"><a href="{{ route('blog.index') }}">← Quay lại danh sách bài viết</a><a href="{{ route('landing') }}">Về trang chủ →</a></div>
    </article>
</section>
@endsection