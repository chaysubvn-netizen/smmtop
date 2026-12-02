<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Site;
use App\Helpers\FileUploadHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class BlogPostController extends Controller
{
    /** Danh sách bài viết */
    public function index()
    {
        $site = Site::getCurrentSite();

        $posts = BlogPost::query()
            ->when($site, fn ($q) => $q->where('site_id', $site->id))
            ->latest('published_at')
            ->latest('created_at')
            ->paginate(20);

        $posts->through(fn (BlogPost $post) => [
            'id' => $post->id, 'title' => $post->title, 'short_title' => $post->short_title,
            'slug' => $post->slug, 'thumbnail' => $post->thumbnail ? asset($post->thumbnail) : null,
            'is_published' => (bool) $post->is_published,
            'published_at' => $post->published_at?->format('d/m/Y H:i'),
            'edit_url' => route('admin.blog-posts.edit', $post),
            'delete_url' => route('admin.blog-posts.destroy', $post),
        ]);
        return Inertia::render('Admin/BlogPosts', [
            'posts' => $posts,
            'config' => ['createUrl' => route('admin.blog-posts.create')],
        ]);
    }

    /** Form thêm bài viết */
    public function create()
    {
        $post = new BlogPost();

        return Inertia::render('Admin/BlogPostForm', [
            'post' => null,
            'mode' => 'create',
            'config' => ['submitUrl' => route('admin.blog-posts.store'), 'indexUrl' => route('admin.blog-posts.index')],
        ]);
    }

    /** Lưu bài viết mới */
    public function store(Request $request)
    {
        $site = Site::getCurrentSite();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'short_title' => ['nullable', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'is_published' => ['sometimes', 'boolean'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
        ]);

        $title = $data['title'];
        $slug = $data['slug'] ?: Str::slug($title);

        if (BlogPost::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::random(5);
        }

        $data['slug'] = $slug;
        $data['site_id'] = $site?->id;
        $data['user_id'] = auth()->id();
        $data['is_published'] = (bool)($data['is_published'] ?? false);
        $data['published_at'] = $data['is_published'] ? now() : null;

        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $extension = strtolower($file->getClientOriginalExtension());
            if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                return back()->withErrors(['thumbnail_file' => 'Định dạng ảnh không được phép.']);
            }
            $uploadDir = public_path('uploads/blog');
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $filename = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            $filenameWithExt = $filename . '.' . $extension;
            $file->move($uploadDir, $filenameWithExt);
            $data['thumbnail'] = 'uploads/blog/' . $filenameWithExt;
        }

        BlogPost::create($data);

        return redirect()
            ->route('admin.blog-posts.index')
            ->with('success', 'Đã tạo bài viết mới.');
    }

    /** Chi tiết bài viết */
    public function show(string $id)
    {
        //
    }

    /** Form sửa bài viết */
    public function edit(BlogPost $blogPost)
    {
        return Inertia::render('Admin/BlogPostForm', [
            'post' => [
                'id' => $blogPost->id, 'title' => $blogPost->title, 'short_title' => $blogPost->short_title,
                'slug' => $blogPost->slug, 'tags' => $blogPost->tags, 'excerpt' => $blogPost->excerpt,
                'content' => $blogPost->content, 'is_published' => (bool) $blogPost->is_published,
                'thumbnail' => $blogPost->thumbnail ? asset($blogPost->thumbnail) : null,
            ],
            'mode' => 'edit',
            'config' => ['submitUrl' => route('admin.blog-posts.update', $blogPost), 'indexUrl' => route('admin.blog-posts.index')],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, BlogPost $blogPost)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'short_title' => ['nullable', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'is_published' => ['sometimes', 'boolean'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
        ]);

        $title = $data['title'];
        $slug = $data['slug'] ?: Str::slug($title);

        if (BlogPost::where('slug', $slug)->where('id', '!=', $blogPost->id)->exists()) {
            $slug .= '-' . Str::random(5);
        }

        $data['slug'] = $slug;
        $data['is_published'] = (bool)($data['is_published'] ?? false);
        if ($data['is_published'] && ! $blogPost->published_at) {
            $data['published_at'] = now();
        } elseif (! $data['is_published']) {
            $data['published_at'] = null;
        }

        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $extension = strtolower($file->getClientOriginalExtension());
            if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                return back()->withErrors(['thumbnail_file' => 'Định dạng ảnh không được phép.']);
            }

            // Delete old thumbnail
            if ($blogPost->thumbnail) {
                FileUploadHelper::deleteFile($blogPost->thumbnail);
            }

            $uploadDir = public_path('uploads/blog');
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $filename = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            $filenameWithExt = $filename . '.' . $extension;
            $file->move($uploadDir, $filenameWithExt);
            $data['thumbnail'] = 'uploads/blog/' . $filenameWithExt;
        }

        $blogPost->update($data);

        return redirect()
            ->route('admin.blog-posts.index')
            ->with('success', 'Đã cập nhật bài viết.');
    }

    /** Xóa bài viết */
    public function destroy(BlogPost $blogPost)
    {
        // Delete thumbnail
        if ($blogPost->thumbnail) {
            FileUploadHelper::deleteFile($blogPost->thumbnail);
        }

        $blogPost->delete();

        return redirect()
            ->route('admin.blog-posts.index')
            ->with('success', 'Đã xóa bài viết.');
    }
}
