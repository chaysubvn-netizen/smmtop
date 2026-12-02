<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title inertia>Cài đặt hệ thống</title>
    <script>window.__SITE_NAME__ = 'SMM Panel'; window.__SEO_TITLE__ = 'Cài đặt hệ thống';</script>
    <script>window.__INERTIA_VERSION__ = @json(\Inertia\Inertia::getVersion());</script>
    @vite('resources/js/app.js')
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
