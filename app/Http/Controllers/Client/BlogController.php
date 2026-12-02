<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    public function index()
    {
        $site = Site::getCurrentSite();

        $posts = BlogPost::query()
            ->where('is_published', true)
            ->when($site, fn ($q) => $q->where('site_id', $site->id))
            ->latest('published_at')
            ->latest('created_at')
            ->paginate(12);

        // Chuẩn bị sẵn dữ liệu hiển thị cho Blade (render-only)
        $posts->getCollection()->transform(function (BlogPost $post) {
            $post->display_title = $post->short_title ?: $post->title;
            $post->display_excerpt = $post->excerpt ?: Str::limit(strip_tags($post->content ?? ''), 120);
            $post->display_date = $post->published_at ? $post->published_at->format('d/m/Y') : '';

            return $post;
        });

        $siteName = $site?->site_name ?: config('app.name', 'SMM Panel');
        $pageTitle = 'Blog - ' . $siteName;
        $metaDescription = 'Chia sẻ kinh nghiệm bán kênh TikTok, xây kênh và mẹo marketing cho khách của panel.';

        return view('blog.index', compact('posts', 'pageTitle', 'metaDescription', 'siteName'));
    }

    public function show(string $slug)
    {
        $site = Site::getCurrentSite();

        $post = BlogPost::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->when($site, fn ($q) => $q->where('site_id', $site->id))
            ->firstOrFail();

        $post->display_title = $post->title;
        $post->display_breadcrumb_title = Str::limit($post->title, 40);
        $post->display_date_time = $post->published_at ? $post->published_at->format('d/m/Y H:i') : '';
        $post->display_excerpt = $post->excerpt ?: Str::limit(strip_tags($post->content ?? ''), 150);
        $post->display_tags = $post->tags;

        $siteName = $site?->site_name ?: config('app.name', 'SMM Panel');
        $pageTitle = $post->display_title . ' - ' . $siteName;
        $metaDescription = $post->display_excerpt;

        return view('blog.show', compact('post', 'pageTitle', 'metaDescription', 'siteName'));
    }
}

