@extends('admin.layouts.app')

@section('title', 'Bài viết blog')

@section('content')
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <h1 class="h4 mb-0">Bài viết blog</h1>
        <a href="{{ route('admin.blog-posts.create') }}" class="btn btn-primary">
            <i class="ti ti-plus me-1"></i> Thêm bài viết
        </a>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Tiêu đề</th>
                        <th>Slug</th>
                        <th>Trạng thái</th>
                        <th>Ngày đăng</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($posts as $post)
                        <tr>
                            <td class="fw-semibold">
                                {{ $post->short_title ?: $post->title }}
                            </td>
                            <td class="text-muted small">{{ $post->slug }}</td>
                            <td>
                                @if($post->is_published)
                                    <span class="badge bg-success">Đã xuất bản</span>
                                @else
                                    <span class="badge bg-secondary">Nháp</span>
                                @endif
                            </td>
                            <td class="text-muted small">
                                {{ $post->published_at ? $post->published_at->format('d/m/Y H:i') : '-' }}
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.blog-posts.edit', $post) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="ti ti-edit"></i>
                                </a>
                                <form action="{{ route('admin.blog-posts.destroy', $post) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Xóa bài viết này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="ti ti-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($posts instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <div class="card-footer">
                {{ $posts->links('components.pagination') }}
            </div>
        @endif
    </div>
@endsection