<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">

<head>
    @include('landing.partials.structured-data')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $seo['title'] ?? $siteName }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <meta name="keywords" content="{{ $seo['keywords'] }}">
    <meta name="author" content="{{ $seo['author'] }}">

    <!-- Open Graph -->
    <meta property="og:title" content="{{ $og['title'] }}">
    <meta property="og:description" content="{{ $og['description'] }}">
    <meta property="og:image" content="{{ $og['image'] }}">
    <meta property="og:url" content="{{ $og['url'] }}">
    <meta property="og:type" content="website">

    <!-- Twitter -->
    <meta name="twitter:card" content="{{ $twitter['card'] }}">
    <meta name="twitter:title" content="{{ $twitter['title'] }}">
    <meta name="twitter:description" content="{{ $twitter['description'] }}">
    <meta name="twitter:image" content="{{ $twitter['image'] }}">

    <link rel="shortcut icon" href="{{ $faviconUrl }}" type="image/x-icon">

    <!-- Fonts (Hỗ trợ tiếng Việt) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

    <!-- Scripts -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <style>
        :root {
            --primary: #3b82f6;
            --primary-hover: #2563eb;
            --dark-bg: #030712;
            --card-bg: #0f172a;
            --border-color: rgba(255, 255, 255, 0.1);
            --radius: 8px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Be Vietnam Pro', 'Inter', sans-serif;
        }

        h1, h2, h3, h4, .font-heading {
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: var(--dark-bg);
            color: #f3f4f6;
            overflow-x: hidden;
            scroll-behavior: smooth;
        }

        /* Radius Mặc định 8px cho tất cả */
        .rounded-8px {
            border-radius: 8px !important;
        }

        .rounded-full {
            border-radius: 8px !important;
        }

        .rounded-xl {
            border-radius: 8px !important;
        }

        .rounded-2xl {
            border-radius: 8px !important;
        }

        .rounded-3xl {
            border-radius: 8px !important;
        }

        /* Grid Background Pattern */
        .grid-bg-pattern {
            background-image: linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 50px 50px;
        }

        /* Hero Glow Overlay */
        .hero-glow {
            position: absolute;
            top: 20%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 80%;
            height: 60%;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.1) 0%, transparent 70%);
            filter: blur(100px);
            z-index: -1;
            pointer-events: none;
        }

        /* Headers & Text */
        .text-gradient {
            background: linear-gradient(to right, #60a5fa, #3b82f6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Buttons matching image style */
        .btn-primary-custom {
            background-color: #1e293b;
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 10px 24px;
            font-weight: 600;
            transition: all 0.2s;
            cursor: pointer;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
        }

        .btn-primary-custom:hover {
            background-color: #334155;
            border-color: rgba(255, 255, 255, 0.2);
        }

        .btn-blue-custom {
            background-color: #0f172a;
            color: #60a5fa;
            border: 1px solid rgba(96, 165, 250, 0.2);
            padding: 10px 24px;
            font-weight: 600;
            transition: all 0.2s;
        }

        .btn-blue-custom:hover {
            background-color: rgba(59, 130, 246, 0.1);
            border-color: #3b82f6;
        }

        /* Stats Box */
        .stats-container {
            background: rgba(30, 41, 59, 0.4);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            padding: 1px;
        }

        .stats-item {
            padding: 20px 40px;
            text-align: center;
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .stats-item:last-child {
            border-right: none;
        }

        .stats-value {
            font-size: 24px;
            font-weight: 800;
            color: #60a5fa;
            margin-bottom: 4px;
        }

        .stats-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #94a3b8;
        }

        /* Navbar Links */
        .nav-link {
            font-size: 13px;
            font-weight: 500;
            color: #94a3b8;
            transition: color 0.2s;
        }

        .nav-link:hover {
            color: #fff;
        }

        /* Logos Row */
        .logo-item {
            opacity: 0.4;
            filter: grayscale(1);
            transition: all 0.3s;
            cursor: pointer;
        }

        .logo-item:hover {
            opacity: 0.9;
            filter: grayscale(0);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-track {
            background: var(--dark-bg);
        }

        ::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 10px;
        }
    </style>
</head>

<body class="grid-bg-pattern">

    <!-- Header -->
    <header class="fixed top-0 left-0 w-full z-50 border-b border-white/5 bg-slate-950/80 backdrop-blur-md">
    @include('landing.partials.structured-data')
        <div class="container mx-auto px-6 h-16 flex items-center justify-between">
            <a href="{{ $routes['home'] }}" class="flex items-center">
                <img src="{{ $logoUrl }}" alt="Logo" class="h-8 w-auto object-contain">
            </a>

            <nav class="hidden md:flex items-center gap-8">
                <a href="#services" class="nav-link">Services</a>
                <a href="#features" class="nav-link">Features</a>
                <a href="#how-it-works" class="nav-link">How It Works</a>
                <a href="#faq" class="nav-link">FAQ</a>
            </nav>

            <div class="flex items-center gap-6">
                @if($auth['isAuthenticated'])
                    <a href="{{ $routes['clientOrder'] }}" class="text-sm font-semibold text-slate-300 hover:text-white">Bảng điều khiển</a>
                    <a href="{{ $routes['logout'] }}"
                        class="bg-red-600 hover:bg-red-700 text-white text-xs font-bold px-5 py-2.5 rounded-[8px] transition-all">
                        Đăng xuất
                    </a>
                @else
                    <a href="{{ $routes['login'] }}" class="text-sm font-semibold text-slate-300 hover:text-white">Log in</a>
                    <a href="{{ $routes['register'] }}"
                        class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-5 py-2.5 rounded-[8px] transition-all">
                        Get Started
                    </a>
                @endif
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <main class="relative min-h-screen flex flex-col items-center justify-center pt-20">
        <div class="hero-glow"></div>

        <div class="container mx-auto px-6 text-center max-w-5xl">
            <!-- Processing Badge -->
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-[8px] bg-blue-500/5 border border-blue-500/10 text-[10px] font-bold text-blue-400/80 uppercase tracking-widest mb-10 mx-auto"
                data-aos="fade-down">
                <span class="relative flex h-2 w-2">
                    <span
                        class="animate-ping absolute inline-flex h-full w-full rounded-[8px] bg-blue-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-[8px] h-2 w-2 bg-blue-500"></span>
                </span>
                Processing orders right now — every 0.2s
            </div>

            <!-- Main Heading -->
            <h1 class="text-5xl md:text-7xl font-extrabold leading-[1.1] mb-8 text-white" data-aos="fade-up">
                The #1 SMM panel for <br>
                <span class="text-blue-500">serious growth</span>
            </h1>

            <!-- Sub Description -->
            <p class="text-lg text-slate-400/80 mb-12 max-w-3xl mx-auto leading-relaxed font-medium" data-aos="fade-up"
                data-aos-delay="100">
                {{ $siteName }} là SMM Panel Việt Nam uy tín, cung cấp dịch vụ tăng like, follow, view, comment, share
                cho Facebook, TikTok, Instagram, YouTube và nhiều nền tảng mạng xã hội khác. Hệ thống xử lý nhanh, giá
                rẻ, dễ sử dụng, hỗ trợ 24/7, phù hợp cho cá nhân, doanh nghiệp, marketer và đại lý cần tăng tương tác
                mạng xã hội hiệu quả.
            </p>

            <!-- CTA Buttons -->
            <div class="flex flex-col sm:flex-row gap-4 justify-center mb-10" data-aos="fade-up" data-aos-delay="200">
                <a href="{{ $auth['isAuthenticated'] ? $routes['clientOrder'] : $routes['register'] }}"
                    class="btn-blue-custom rounded-[8px] flex items-center justify-center gap-2">
                    Get started for free <i class="bi bi-arrow-right"></i>
                </a>
                <a href="#services" class="btn-primary-custom rounded-[8px] flex items-center justify-center">
                    Explore Services
                </a>
            </div>

            <!-- Features Badges Row -->
            <div class="flex flex-wrap items-center justify-center gap-x-8 gap-y-4 mb-20 text-[11px] font-bold text-slate-500 tracking-wide uppercase"
                data-aos="fade-up" data-aos-delay="300">
                <div class="flex items-center gap-2">
                    <i class="bi bi-check-circle-fill text-blue-500/80"></i> No credit card required
                </div>
                <div class="flex items-center gap-2">
                    <i class="bi bi-check-circle-fill text-blue-500/80"></i> Instant activation
                </div>
                <div class="flex items-center gap-2">
                    <i class="bi bi-check-circle-fill text-blue-500/80"></i> Cancel anytime
                </div>
                <div class="flex items-center gap-2">
                    <i class="bi bi-check-circle-fill text-blue-500/80"></i> 24/7 live support
                </div>
            </div>

            <!-- Floating Brands Logos -->
            <div class="flex flex-wrap justify-center items-center gap-10 md:gap-14 mb-24 grayscale opacity-40"
                data-aos="fade-up" data-aos-delay="400">
                <div class="flex items-center gap-2">
                    <i class="fa-brands fa-facebook text-2xl"></i> <span class="text-xs font-bold">Facebook</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-brands fa-twitter text-2xl"></i> <span class="text-xs font-bold">Twitter / X</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-brands fa-telegram text-2xl"></i> <span class="text-xs font-bold">Telegram</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-brands fa-spotify text-2xl"></i> <span class="text-xs font-bold">Spotify</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-brands fa-discord text-2xl"></i> <span class="text-xs font-bold">Discord</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-brands fa-linkedin text-2xl"></i> <span class="text-xs font-bold">LinkedIn</span>
                </div>
            </div>

            <!-- Stats Box -->
            <div class="stats-container rounded-[8px] mx-auto block md:inline-flex mb-20 overflow-hidden"
                data-aos="zoom-in" data-aos-delay="500">
                <div class="stats-item">
                    <div class="stats-value">50M+</div>
                    <div class="stats-label">Orders Delivered</div>
                </div>
                <div class="stats-item">
                    <div class="stats-value">
                        < 30s</div>
                            <div class="stats-label">Avg. Delivery Time</div>
                    </div>
                    <div class="stats-item">
                        <div class="stats-value">$0.001</div>
                        <div class="stats-label">Starting Price</div>
                    </div>
                </div>
            </div>
    </main>

    <!-- Services Section -->
    <section id="services" class="py-24 border-t border-white/5 bg-slate-950/30 scroll-mt-24">
        <div class="container mx-auto px-6">
            <!-- Platform Tabs -->
            <div class="flex flex-wrap items-center justify-center gap-3 mb-16 overflow-x-auto pb-4">
                @foreach($platforms as $pIdx => $platform)
                    @php $p = (array)$platform; $pId = $p['id'] ?? $platform->id; @endphp
                    <button 
                        class="platform-tab flex items-center gap-2 px-6 py-2.5 rounded-[8px] border transition-all whitespace-nowrap {{ $pIdx == 0 ? 'bg-blue-600 border-blue-500 text-white' : 'bg-slate-900 border-white/5 text-slate-400 hover:text-white' }}"
                        onclick="switchPlatform('platform-{{ $pId }}', this)"
                    >
                        @php $pName = $p['name'] ?? $platform->name; $pIcon = $p['icon'] ?? $platform->icon; @endphp
                        @if($pIcon)
                            <i class="{{ $pIcon }}"></i>
                        @endif
                        <span class="text-xs font-bold uppercase tracking-wide">{{ $pName }}</span>
                    </button>
                @endforeach
                @if(count($platforms) > 4)
                    <button class="bg-slate-900 border border-white/5 text-slate-400 hover:text-white flex items-center gap-2 px-6 py-2.5 rounded-[8px] transition-all whitespace-nowrap">
                        <i class="bi bi-plus-circle"></i>
                        <span class="text-xs font-bold uppercase tracking-wide">More Platforms</span>
                    </button>
                @endif
            </div>

            <!-- Platform Contents -->
            <div id="platform-contents">
                @foreach($platforms as $pIdx => $platform)
                    @php 
                        $p = (array)$platform; 
                        $pId = $p['id'] ?? $platform->id;
                        $pName = $p['name'] ?? $platform->name;
                        $pIcon = $p['icon'] ?? $platform->icon;
                        $pCategories = $p['categories'] ?? $platform->activeCategories;
                    @endphp
                    <div id="platform-{{ $pId }}" class="platform-content {{ $pIdx == 0 ? 'block' : 'hidden' }}" data-aos="fade-up">
                        <div class="grid lg:grid-cols-2 gap-16 items-start">
                            <!-- Left: Details -->
                            <div class="space-y-8">
                                <h2 class="text-5xl font-extrabold text-white">{{ $pName }}</h2>
                                <p class="text-lg text-slate-400 leading-relaxed">
                                    Nâng tầm sự hiện diện của bạn trên {{ $pName }} với các dịch vụ chất lượng cao: tăng tương tác, người theo dõi thực và lượt xem tự nhiên. Giải pháp hoàn hảo cho thương hiệu cá nhân và doanh nghiệp muốn phát triển nhanh chóng. An toàn 100%, không cần mật khẩu.
                                </p>
                                
                                <div class="flex flex-wrap gap-2">
                                    @foreach($pCategories as $cat)
                                        @php $c = (array)$cat; $cName = $c['name'] ?? $cat->name; @endphp
                                        <button class="px-4 py-2 bg-slate-900 border border-white/5 rounded-[8px] text-[10px] font-bold text-slate-500 uppercase hover:bg-slate-800 transition-colors">
                                            {{ $cName }}
                                        </button>
                                    @endforeach
                                </div>

                                <a href="{{ $auth['isAuthenticated'] ? $routes['clientOrder'] : $routes['register'] }}" 
                                   class="btn-blue-custom inline-flex items-center gap-3">
                                    Bắt đầu ngay <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>

                            <!-- Right: Single Image Placeholder -->
                            <div class="relative group">
                                <div class="absolute -inset-1 bg-gradient-to-r from-blue-600 to-indigo-600 rounded-[8px] blur opacity-10 group-hover:opacity-20 transition duration-1000 group-hover:duration-200"></div>
                                <div class="relative bg-slate-900 border border-white/5 rounded-[8px] overflow-hidden min-h-[400px] flex items-center justify-center">
                                    <!-- CHÈN LINK ẢNH MINH HỌA DỊCH VỤ VÀO SRC DƯỚI ĐÂY -->
                                    <img src="{{ asset("images/langding4.png") }}" 
                                         alt="Marketing Image" 
                                         class="w-full h-full object-cover">
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Who Is This For Section -->
    <section id="who-is-it-for" class="py-24 border-t border-white/5 bg-slate-950/20 scroll-mt-24">
        <div class="container mx-auto px-6">
            <div class="text-center max-w-3xl mx-auto mb-20" data-aos="fade-up">
                <h4 class="text-blue-500 text-[10px] font-bold uppercase tracking-[0.2em] mb-4">Who Is This For</h4>
                <h2 class="text-4xl md:text-5xl font-extrabold text-white mb-6 leading-tight">Built for anyone serious about social media growth</h2>
                <p class="text-slate-400 text-sm font-medium leading-relaxed">
                    Whether you're a solo creator or a 50-person agency, our panel scales with you.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @php
                    $audiences = [
                        [
                            'icon' => 'bi-graph-up',
                            'title' => 'Digital Marketers',
                            'desc' => 'Run campaigns at scale. Bulk ordering, analytics, A/B testing, API automations — everything you need to deliver results for clients.'
                        ],
                        [
                            'icon' => 'bi-stars',
                            'title' => 'Influencers & Creators',
                            'desc' => 'Boost new posts, hit follower milestones, increase engagement rates, and get brand deals faster. Your secret growth tool.'
                        ],
                        [
                            'icon' => 'bi-people',
                            'title' => 'Agencies',
                            'desc' => 'Manage 100+ client accounts from one dashboard. Sub-accounts, mass CSV orders, branded reports. Built for teams.'
                        ],
                        [
                            'icon' => 'bi-shop',
                            'title' => 'SMM Resellers',
                            'desc' => 'Build your own SMM panel using our API. Wholesale prices, child panel support, drip-feed — everything to start your business.'
                        ]
                    ];
                @endphp

                @foreach($audiences as $idx => $a)
                    <div class="p-10 bg-slate-900/40 border border-white/5 rounded-[8px] text-center hover:bg-slate-900/60 transition-all group" data-aos="fade-up" data-aos-delay="{{ $idx * 100 }}">
                        <div class="w-16 h-16 bg-slate-800 border border-white/5 rounded-[8px] flex items-center justify-center text-slate-400 mb-8 mx-auto group-hover:text-blue-500 group-hover:border-blue-500/20 transition-all">
                            <i class="bi {{ $a['icon'] }} text-3xl"></i>
                        </div>
                        <h3 class="text-white font-bold mb-4 tracking-tight">{{ $a['title'] }}</h3>
                        <p class="text-slate-500 text-sm leading-relaxed">{{ $a['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    <section id="features" class="py-24 relative overflow-hidden scroll-mt-24">
        <!-- Subtle Zigzag Background Pattern -->
        <div class="absolute inset-0 opacity-[0.03] pointer-events-none" style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 0); background-size: 32px 32px;"></div>
        
        <div class="container mx-auto px-6 relative z-10">
            <div class="text-center max-w-3xl mx-auto mb-20" data-aos="fade-up">
                <h4 class="text-blue-500 text-[10px] font-bold uppercase tracking-[0.2em] mb-4">Why Choose Us</h4>
                <h2 class="text-4xl md:text-5xl font-extrabold text-white mb-6 leading-tight">Built for people who take social media seriously</h2>
                <p class="text-slate-400 text-sm font-medium leading-relaxed">
                    We're not just another panel — we're the direct provider behind many panels. That means lower prices, better quality, and faster delivery.
                </p>
            </div>

            <div class="grid md:grid-cols-2 gap-4 max-w-6xl mx-auto">
                @php
                    $features = [
                        [
                            'icon' => 'bi-rocket-takeoff',
                            'title' => 'Instant Processing',
                            'desc' => 'Orders begin within seconds, not hours. Our automated system processes thousands simultaneously, 24/7. No manual queues, no waiting.'
                        ],
                        [
                            'icon' => 'bi-shield-check',
                            'title' => '100% Secure',
                            'desc' => 'We never ask for passwords. All services delivered via public URLs with bank-grade encrypted transactions and privacy protection.'
                        ],
                        [
                            'icon' => 'bi-tag',
                            'title' => 'Cheapest Prices',
                            'desc' => 'We\'re the direct provider — no middleman markup. You get wholesale pricing that resellers charge double for, ensuring maximum ROI.'
                        ],
                        [
                            'icon' => 'bi-arrow-repeat',
                            'title' => 'Auto-Refill',
                            'desc' => 'Turn on auto-refill for any order. If numbers drop, we top them up automatically — at no extra cost. Set it and forget it.'
                        ],
                        [
                            'icon' => 'bi-code-slash',
                            'title' => 'API for Resellers',
                            'desc' => 'Full REST API v2 with webhooks. Build your own panel, automate bulk orders, or plug into your CRM. Full documentation included.'
                        ],
                        [
                            'icon' => 'bi-chat-dots',
                            'title' => '24/7 Support',
                            'desc' => 'Real humans, not chatbots. Average response time under 5 minutes, day or night. We\'ve got your back whenever you need help.'
                        ],
                        [
                            'icon' => 'bi-bar-chart-line',
                            'title' => 'Live Tracking',
                            'desc' => 'Watch every order from submission to completion in real-time. Detailed analytics and full history in your dashboard.'
                        ],
                        [
                            'icon' => 'bi-layers',
                            'title' => 'Mass & Drip Orders',
                            'desc' => 'Upload thousands of orders via CSV or API batch. Drip-feed to simulate natural, organic-looking growth over time.'
                        ]
                    ];
                @endphp

                @foreach($features as $idx => $f)
                    <div class="p-8 bg-[#0f172a]/40 border border-white/5 rounded-[8px] flex items-start gap-6 hover:bg-[#0f172a]/60 transition-all group" data-aos="fade-up" data-aos-delay="{{ $idx * 50 }}">
                        <div class="w-12 h-12 flex-shrink-0 bg-slate-900 border border-white/5 rounded-[8px] flex items-center justify-center text-slate-400 group-hover:text-blue-500 group-hover:border-blue-500/30 transition-all">
                            <i class="bi {{ $f['icon'] }} text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-white font-bold mb-2 tracking-tight">{{ $f['title'] }}</h3>
                            <p class="text-slate-500 text-[13px] leading-relaxed">{{ $f['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section id="how-it-works" class="py-24 bg-slate-950/50 scroll-mt-24">
        <div class="container mx-auto px-6">
            <div class="text-center max-w-3xl mx-auto mb-20" data-aos="fade-up">
                <h4 class="text-blue-500 text-[10px] font-bold uppercase tracking-[0.2em] mb-4">How It Works</h4>
                <h2 class="text-4xl md:text-5xl font-extrabold text-white mb-6 leading-tight">4 steps. Under 5 minutes. Seriously.</h2>
                <p class="text-slate-400 text-sm font-medium leading-relaxed">
                    No complicated setup, no technical knowledge needed. Just sign up, fund your account, and start growing your social media presence.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @php
                    $steps = [
                        [
                            'num' => '01',
                            'icon' => 'bi-person-plus',
                            'title' => 'Create Account',
                            'desc' => 'Sign up for free in 30 seconds. No credit card required. No commitments. No hidden fees.'
                        ],
                        [
                            'num' => '02',
                            'icon' => 'bi-wallet2',
                            'title' => 'Add Funds',
                            'desc' => 'Deposit via bank transfer, crypto (USDT/BTC/ETH), PayPal, MoMo, ZaloPay, or e-wallet. Instant balance.'
                        ],
                        [
                            'num' => '03',
                            'icon' => 'bi-cart-plus',
                            'title' => 'Place an Order',
                            'desc' => 'Pick a service, paste your public link, set the quantity, and hit submit. It\'s literally that easy.'
                        ],
                        [
                            'num' => '04',
                            'icon' => 'bi-graph-up-arrow',
                            'title' => 'Track & Grow',
                            'desc' => 'Monitor your order in real-time. Watch your numbers climb. Rinse and repeat for consistent growth.'
                        ]
                    ];
                @endphp

                @foreach($steps as $idx => $s)
                    <div class="relative p-10 bg-[#0f172a]/20 border border-white/5 rounded-[8px] overflow-hidden group hover:border-blue-500/20 transition-all" data-aos="fade-up" data-aos-delay="{{ $idx * 100 }}">
                        <!-- Large Faded Background Number -->
                        <div class="absolute -right-4 -top-8 text-8xl font-black text-white/5 select-none transition-all group-hover:text-blue-500/5 group-hover:-right-2">{{ $s['num'] }}</div>
                        
                        <div class="relative z-10">
                            <div class="w-12 h-12 bg-slate-900 border border-white/5 rounded-[8px] flex items-center justify-center text-slate-400 mb-8 group-hover:text-blue-500 transition-colors">
                                <i class="bi {{ $s['icon'] }} text-xl"></i>
                            </div>
                            <span class="text-[10px] font-bold text-blue-500 uppercase tracking-widest mb-4 block">Step {{ $s['num'] }}</span>
                            <h3 class="text-xl font-bold text-white mb-4 tracking-tight">{{ $s['title'] }}</h3>
                            <p class="text-slate-500 text-sm leading-relaxed">{{ $s['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Customer Reviews Section -->
    <section id="reviews" class="py-24 relative overflow-hidden bg-slate-950/40 scroll-mt-24">
        <!-- Subtle Background Glow -->
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full h-full bg-blue-500/5 blur-[120px] pointer-events-none rounded-full"></div>
        
        <div class="container mx-auto px-6 relative z-10">
            <div class="text-center max-w-3xl mx-auto mb-20" data-aos="fade-up">
                <h4 class="text-blue-500 text-[10px] font-bold uppercase tracking-[0.2em] mb-4">Customer Reviews</h4>
                <h2 class="text-4xl md:text-5xl font-extrabold text-white mb-6 leading-tight">What our users are saying</h2>
                <p class="text-slate-400 text-sm font-medium leading-relaxed">
                    Don't just take our word for it. Here's what real customers have to say about their experience with {{ $siteName }}.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @php
                    $reviews = [
                        [
                            'name' => 'Lê Văn Nam',
                            'role' => 'CEO - Digital Agency Saigon',
                            'text' => 'Panel này xử lý đơn nhanh không tưởng. Mình đặt hàng nghìn đơn mỗi ngày cho khách mà chưa bao giờ gặp lỗi. API tích hợp cực kỳ dễ, chỉ 10 phút là xong.'
                        ],
                        [
                            'name' => 'Phan Thị Khánh Linh',
                            'role' => 'Social Media Manager - FPT Digital',
                            'text' => 'Dùng 6 tháng rồi, giá rẻ nhất thị trường mà chất lượng ổn định. Team support trả lời nhanh cực, kể cả lúc 2h sáng. Recommend cho ai làm SMM.'
                        ],
                        [
                            'name' => 'Đặng Minh Quân',
                            'role' => 'Founder - MediaBoost VN',
                            'text' => 'Từ khi dùng API v2 của panel này, team mình tiết kiệm được 20 tiếng/tuần. Doanh thu resell tăng từ 50 triệu lên 200 triệu/tháng chỉ trong 3 tháng.'
                        ],
                        [
                            'name' => 'Trương Thế Vinh',
                            'role' => 'Content Creator - 500K+ Followers',
                            'text' => 'Chất lượng follow tốt nhất mình từng thử - không bị tụt sau 30 ngày. Tính năng auto-refill rất tiện, không cần lo lắng gì nữa.'
                        ],
                        [
                            'name' => 'Bùi Thu Hà',
                            'role' => 'Agency Owner - SocialScale Vietnam',
                            'text' => 'Agency mình quản lý 200+ tài khoản qua panel này. Tính năng mass order và upload CSV giúp tiết kiệm rất nhiều thời gian cho team.'
                        ],
                        [
                            'name' => 'Nguyễn Tuấn Kiệt',
                            'role' => 'Freelance Digital Marketer',
                            'text' => 'Mình đã thử qua hầu hết các panel SMM trên thị trường. Đây là panel duy nhất mà tốc độ delivery thực sự đúng như quảng cáo.'
                        ]
                    ];
                @endphp

                @foreach($reviews as $idx => $r)
                    <div class="p-8 bg-[#0f172a]/20 border border-white/5 rounded-[8px] hover:bg-[#0f172a]/40 transition-all" data-aos="fade-up" data-aos-delay="{{ $idx * 100 }}">
                        <!-- Stars -->
                        <div class="flex items-center gap-1 mb-6">
                            @for($i = 0; $i < 5; $i++)
                                <i class="bi bi-star-fill text-yellow-500 text-xs"></i>
                            @endfor
                        </div>
                        
                        <!-- Blockquote Style -->
                        <div class="pl-4 border-l-2 border-blue-600/30 mb-8">
                            <p class="text-slate-300 text-[13px] leading-relaxed italic">"{{ $r['text'] }}"</p>
                        </div>
                        
                        <!-- Author -->
                        <div>
                            <h4 class="text-white font-bold text-sm tracking-tight">{{ $r['name'] }}</h4>
                            <p class="text-slate-500 text-[10px] mt-1 font-medium">{{ $r['role'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    <section id="faq" class="py-24 relative overflow-hidden scroll-mt-24">
        <div class="container mx-auto px-6 relative z-10">
            <div class="text-center max-w-3xl mx-auto mb-20" data-aos="fade-up">
                <h4 class="text-blue-500 text-[10px] font-bold uppercase tracking-[0.2em] mb-4">Questions & Answers</h4>
                <h2 class="text-4xl md:text-5xl font-extrabold text-white mb-6 leading-tight">Got questions? We've got answers.</h2>
                <p class="text-slate-400 text-sm font-medium leading-relaxed">
                    Everything you need to know about our services. Can't find the answer you're looking for? Reach out to our 24/7 support team.
                </p>
            </div>

            <div class="grid md:grid-cols-2 gap-6 max-w-6xl mx-auto">
                @php
                    $faqs = [
                        [
                            'q' => 'What is an SMM Panel?',
                            'a' => 'An SMM Panel is an online shop where people buy social media marketing services like followers, likes, views, and comments for platforms like Facebook, Instagram, TikTok, and YouTube.'
                        ],
                        [
                            'q' => 'Are your services real and safe?',
                            'a' => 'Yes, our services are 100% safe. We use high-quality accounts and delivery methods that comply with social media platform guidelines to ensure your account remains secure.'
                        ],
                        [
                            'q' => 'How long does delivery take?',
                            'a' => 'Delivery times vary by service. Most orders begin instantly or within 30 seconds of placement. You can see the estimated delivery time for each service before you buy.'
                        ],
                        [
                            'q' => 'Can I get a refund if I\'m not happy?',
                            'a' => 'We offer refunds for orders that cannot be completed or if there is a significant issue with the service. Please contact our support team for any refund requests.'
                        ],
                        [
                            'q' => 'What payment methods do you accept?',
                            'a' => 'We accept a wide range of payment methods including Bank Transfers, Crypto (BTC, USDT, ETH), MoMo, ZaloPay, PayPal, and more to ensure ease of funding for everyone.'
                        ],
                        [
                            'q' => 'What is Drip-feed?',
                            'a' => 'Drip-feed is a feature that allows you to build social media interactions more naturally over time. For example, instead of getting 1,000 likes at once, you can get 100 likes every hour.'
                        ]
                    ];
                @endphp

                @foreach($faqs as $idx => $faq)
                    <div class="p-8 bg-slate-900/30 border border-white/5 rounded-[8px] hover:border-blue-500/10 transition-all cursor-help group" data-aos="fade-up" data-aos-delay="{{ $idx * 50 }}">
                        <h3 class="text-white font-bold mb-4 tracking-tight flex items-center gap-3">
                            <span class="w-6 h-6 rounded-full bg-blue-500/10 flex items-center justify-center text-blue-500 text-xs">?</span>
                            {{ $faq['q'] }}
                        </h3>
                        <p class="text-slate-500 text-sm leading-relaxed">{{ $faq['a'] }}</p>
                    </div>
                @endforeach
            </div>
            
            <!-- Contact Box -->
            <div class="mt-20 text-center p-12 bg-blue-600/5 border border-blue-500/10 rounded-[8px] max-w-4xl mx-auto" data-aos="zoom-in">
                <h3 class="text-2xl font-bold text-white mb-4">Still have questions?</h3>
                <p class="text-slate-400 mb-8 max-w-xl mx-auto">Nếu bạn không tìm thấy câu trả lời cho thắc mắc của mình, đừng ngần ngại liên hệ với đội ngũ hỗ trợ nhiệt tình của chúng tôi.</p>
                <div class="flex flex-wrap items-center justify-center gap-4">
                    @if(!empty($social['telegram']))
                        <a href="{{ $social['telegram'] }}" target="_blank" class="btn-blue-custom rounded-[8px] flex items-center gap-2">
                            <i class="bi bi-telegram"></i> Liên hệ Telegram
                        </a>
                    @endif
                    
                    @if(!empty($social['facebook']))
                        <a href="{{ $social['facebook'] }}" target="_blank" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-6 py-3 rounded-[8px] transition-all flex items-center gap-2">
                            <i class="bi bi-messenger"></i> Messenger Support
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- CTA & Payment Methods Section -->
    <section class="py-24 relative overflow-hidden">
        <div class="container mx-auto px-6">
            <!-- Main CTA Box -->
            <div class="relative group max-w-5xl mx-auto mb-20" data-aos="zoom-in">
                <!-- Background Glow -->
                <div class="absolute -inset-1 bg-gradient-to-r from-blue-600 to-blue-400 rounded-[8px] blur opacity-10 group-hover:opacity-20 transition duration-1000"></div>
                
                <div class="relative bg-[#0f172a]/80 backdrop-blur-xl border border-white/5 rounded-[8px] p-16 text-center overflow-hidden">
                    <!-- Faint Pattern -->
                    <div class="absolute inset-0 opacity-[0.02] pointer-events-none" style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 0); background-size: 24px 24px;"></div>
                    
                    <h2 class="text-1xl md:text-5xl font-extrabold text-white mb-6 relative z-10 leading-tight">Ready to grow your social media?</h2>
                    <p class="text-slate-400 text-lg mb-10 max-w-2xl mx-auto relative z-10 font-medium">
                        Join 10,000+ marketers, agencies, and creators who trust us to deliver results. Start free — no credit card needed.
                    </p>
                    
                    <div class="relative z-10">
                        <a href="{{ $auth['isAuthenticated'] ? $routes['clientOrder'] : $routes['register'] }}" 
                           class="inline-flex items-center gap-3 bg-white hover:bg-slate-100 text-slate-950 px-10 py-5 rounded-[8px] font-bold text-lg transition-all shadow-xl hover:shadow-white/10 group/btn">
                            Create free account <i class="bi bi-arrow-right group-hover/btn:translate-x-1 transition-transform"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Payment Methods -->
            <div class="text-center" data-aos="fade-up" data-aos-delay="200">
                <h4 class="text-slate-500 text-[10px] font-bold uppercase tracking-[0.2em] mb-12">Accepted Payment Methods</h4>
                <div class="flex flex-wrap items-center justify-center gap-x-12 gap-y-8 opacity-40 grayscale group hover:opacity-100 hover:grayscale-0 transition-all duration-500">
                    <div class="flex items-center gap-3 text-white">
                        <i class="fa-brands fa-cc-visa text-3xl"></i> <span class="text-xs font-bold font-heading">Visa</span>
                    </div>
                    <div class="flex items-center gap-3 text-white">
                        <i class="fa-brands fa-cc-mastercard text-3xl"></i> <span class="text-xs font-bold font-heading">MasterCard</span>
                    </div>
                    <div class="flex items-center gap-3 text-white">
                        <i class="fa-brands fa-paypal text-3xl"></i> <span class="text-xs font-bold font-heading">PayPal</span>
                    </div>
                    <div class="flex items-center gap-3 text-white">
                        <i class="fa-brands fa-bitcoin text-3xl"></i> <span class="text-xs font-bold font-heading">Bitcoin</span>
                    </div>
                    <div class="flex items-center gap-3 text-white">
                        <i class="fa-solid fa-building-columns text-2xl"></i> <span class="text-xs font-bold font-heading">USDT</span>
                    </div>
                    <div class="flex items-center gap-3 text-white">
                        <i class="fa-brands fa-ethereum text-3xl"></i> <span class="text-xs font-bold font-heading">Ethereum</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
        function switchPlatform(id, btn) {
            // Hide all contents
            document.querySelectorAll('.platform-content').forEach(content => {
                content.classList.add('hidden');
                content.classList.remove('block');
            });
            
            // Show target content
            const target = document.getElementById(id);
            if(target) {
                target.classList.remove('hidden');
                target.classList.add('block');
                // Potential AOS refresh if needed
            }

            // Update tab styles
            document.querySelectorAll('.platform-tab').forEach(tab => {
                tab.classList.remove('bg-blue-600', 'border-blue-500', 'text-white');
                tab.classList.add('bg-slate-900', 'border-white/5', 'text-slate-400');
            });
            
            btn.classList.remove('bg-slate-900', 'border-white/5', 'text-slate-400');
            btn.classList.add('bg-blue-600', 'border-blue-500', 'text-white');
        }
    </script>

    <!-- Footer -->
    <footer class="py-20 border-t border-white/5 bg-slate-950/80">
        <div class="container mx-auto px-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 mb-16">
                <!-- Col 1: About -->
                <div class="space-y-8">
                    <img src="{{ $logoUrl }}" alt="Logo" class="h-10 w-auto object-contain">
                    <p class="text-slate-500 text-[13px] leading-relaxed max-w-sm">
                        {{ $siteName }} là SMM Panel Việt Nam uy tín, cung cấp dịch vụ tăng like, follow, view, comment, share cho Facebook, TikTok, Instagram, YouTube và nhiều nền tảng mạng xã hội khác. Hệ thống xử lý nhanh, giá rẻ, dễ sử dụng, hỗ trợ 24/7.
                    </p>
                    <div class="flex items-center gap-3">
                        @if(!empty($social['facebook']))
                            <a href="{{ $social['facebook'] }}" target="_blank" class="w-8 h-8 rounded-[8px] bg-slate-900 border border-white/5 flex items-center justify-center text-slate-500 hover:text-white hover:border-blue-500/30 transition-all">
                                <i class="fa-brands fa-facebook-f text-xs"></i>
                            </a>
                        @endif
                        @if(!empty($social['instagram']))
                            <a href="#" target="_blank" class="w-8 h-8 rounded-[8px] bg-slate-900 border border-white/5 flex items-center justify-center text-slate-500 hover:text-white hover:border-blue-500/30 transition-all">
                                <i class="fa-brands fa-instagram text-xs"></i>
                            </a>
                        @endif
                        @if(!empty($social['twitter']))
                            <a href="#" target="_blank" class="w-8 h-8 rounded-[8px] bg-slate-900 border border-white/5 flex items-center justify-center text-slate-500 hover:text-white hover:border-blue-500/30 transition-all">
                                <i class="fa-brands fa-twitter text-xs"></i>
                            </a>
                        @endif
                        @if(!empty($social['telegram']))
                            <a href="{{ $social['telegram'] }}" target="_blank" class="w-8 h-8 rounded-[8px] bg-slate-900 border border-white/5 flex items-center justify-center text-slate-500 hover:text-white hover:border-blue-500/30 transition-all">
                                <i class="fa-brands fa-telegram text-xs"></i>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Col 2: Platform -->
                <div>
                    <h4 class="text-white text-[10px] font-bold uppercase tracking-[0.2em] mb-8">Platform</h4>
                    <ul class="space-y-4 text-slate-500 text-xs font-medium">
                        <li><a href="#services" class="hover:text-white transition-colors">Services</a></li>
                        <li><a href="{{ $routes['clientApi'] ?? '#' }}" class="hover:text-white transition-colors">API Documentation</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Pricing</a></li>
                    </ul>
                </div>

                <!-- Col 3: Legal -->
                <div>
                    <h4 class="text-white text-[10px] font-bold uppercase tracking-[0.2em] mb-8">Legal</h4>
                    <ul class="space-y-4 text-slate-500 text-xs font-medium">
                        <li><a href="{{ $routes['terms'] }}" class="hover:text-white transition-colors">Terms of Service</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Privacy Policy</a></li>
                        <li><a href="#faq" class="hover:text-white transition-colors">Faqs</a></li>
                    </ul>
                </div>

                <!-- Col 4: Support -->
                <div>
                    <h4 class="text-white text-[10px] font-bold uppercase tracking-[0.2em] mb-8">Support</h4>
                    <ul class="space-y-4 text-slate-500 text-xs font-medium">
                        <li><a href="#faq" class="hover:text-white transition-colors">Help Center</a></li>
                        <li><a href="{{ $social['telegram'] ?? '#' }}" class="hover:text-white transition-colors">Contact Us</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">System Status</a></li>
                    </ul>
                </div>
            </div>

            <!-- Bottom Bar -->
            <div class="pt-8 border-t border-white/5 flex flex-col md:flex-row items-center justify-between gap-4 text-[10px] text-slate-600 font-bold uppercase tracking-widest">
                <p>&copy; {{ date('Y') }} {{ $siteName }} - SMM Panel Việt Nam. All rights reserved.</p>
                <div class="flex items-center gap-6">
                    <a href="{{ $routes['terms'] }}" class="hover:text-white transition-colors">Terms</a>
                    <a href="#" class="hover:text-white transition-colors">Privacy</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        AOS.init({
            once: true,
            duration: 800,
            easing: 'ease-out'
        });

        // Navbar interaction
        window.addEventListener('scroll', () => {
            const header = document.querySelector('header');
            if (window.scrollY > 20) {
                header.classList.add('bg-slate-950', 'py-2');
                header.classList.remove('bg-slate-950/80', 'py-0');
            } else {
                header.classList.remove('bg-slate-950', 'py-2');
                header.classList.add('bg-slate-950/80', 'py-0');
            }
        });
    </script>
    @include('landing.partials.i18n')
</body>

</html>