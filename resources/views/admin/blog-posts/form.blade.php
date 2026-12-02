@extends('admin.layouts.app')

@section('title', $mode === 'edit' ? 'Sửa bài viết' : 'Thêm bài viết')

@section('content')
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <h1 class="h4 mb-0">
            {{ $mode === 'edit' ? 'Sửa bài viết' : 'Thêm bài viết mới' }}
        </h1>
        <a href="{{ route('admin.blog-posts.index') }}" class="btn btn-light">
            <i class="ti ti-arrow-left me-1"></i> Danh sách bài viết
        </a>
    </div>

    <form method="POST"
          action="{{ $mode === 'edit' ? route('admin.blog-posts.update', $post) : route('admin.blog-posts.store') }}"
          id="blogPostForm"
          enctype="multipart/form-data">
        @csrf
        @if($mode === 'edit')
            @method('PUT')
        @endif

        <div class="row">
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tiêu đề *</label>
                            <input type="text" name="title" class="form-control"
                                   value="{{ old('title', $post->title) }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tiêu đề ngắn (hiển thị ở list)</label>
                            <input type="text" name="short_title" class="form-control"
                                   value="{{ old('short_title', $post->short_title) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Slug (bỏ trống để tự tạo)</label>
                            <input type="text" name="slug" class="form-control"
                                   value="{{ old('slug', $post->slug) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tóm tắt ngắn</label>
                            <textarea name="excerpt" class="form-control" rows="3">{{ old('excerpt', $post->excerpt) }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nội dung bài viết</label>
                            <textarea id="blog_content_editor" name="content" class="form-control" rows="12">{{ old('content', $post->content) }}</textarea>
                            <div class="form-text">Trình soạn thảo TinyMCE sẽ được bật cho ô này.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Ảnh thumbnail</label>
                            @if($post->thumbnail)
                                <div class="mb-2">
                                    <img src="{{ asset($post->thumbnail) }}" alt="Thumbnail hiện tại"
                                         style="max-width: 100%; height: auto; border-radius: 0.5rem;">
                                </div>
                            @endif
                            <input type="file"
                                   name="thumbnail_file"
                                   class="form-control"
                                   accept="image/*">
                            <div class="form-text">
                                Chọn file ảnh từ máy, hệ thống sẽ tự lưu vào <code>public/uploads/blog/</code> và
                                dùng ảnh đó làm thumbnail cho bài viết.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tags (phân cách bằng dấu phẩy)</label>
                            <input type="text" name="tags" class="form-control"
                                   value="{{ old('tags', $post->tags) }}">
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   name="is_published" id="is_published_switch"
                                   value="1" {{ old('is_published', $post->is_published) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_published_switch">Xuất bản bài viết</label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="ti ti-device-floppy me-1"></i>
                            Lưu bài viết
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection


