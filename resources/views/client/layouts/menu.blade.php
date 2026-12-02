

<nav class="pc-sidebar">
    <div class="navbar-wrapper">
        <div class="m-header">
            <a href="{{ route('client.statistics') }}" class="b-brand text-primary w-icon">
                @if(isset($site) && $site && $site->logo)
                    <img loading="lazy" style="max-width: 180px; width: 100%; height: auto;" src="{{ asset($site->logo) }}"
                        alt="{{ $site->site_name ?? 'Logo' }}" onerror="this.style.display='none'">
                @else
                    <img loading="lazy" style="max-width: 180px; width: 100%; height: auto;"
                        src="{{ asset('frontend/template/frontend/images/logo.png') }}" alt="Logo"
                        onerror="this.style.display='none'">
                @endif
            </a>
        </div>
        <div class="navbar-content">
            <ul class="pc-navbar">
            <!-- @if($authState['isAuthenticated'] && $authState['isAdmin'])
                    <li class="pc-item pc-caption"><label>{{ trans_db('menu.group.admin') }}</label></li>
                    <li class="pc-item">
                        <a href="{{ route('admin.dashboard') }}"
                            class="pc-link {{ request()->routeIs('admin.*') ? 'active' : '' }}">
                            <span class="pc-micon"><iconify-icon icon="solar:shield-check-linear"></iconify-icon></span>
                            <span class="pc-mtext">{{ trans_db('menu.admin') }}</span>
                        </a>
                    </li>
                @endif -->

                <li class="pc-item pc-caption"><label>Dashboard</label></li>
                <li class="pc-item">
                    <a href="{{ route('client.statistics') }}"
                        class="pc-link {{ request()->routeIs('client.statistics*') ? 'active' : '' }}">
                        <span class="pc-micon"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide c-menu__icon lucide-layout-dashboard-icon lucide-layout-dashboard c-menu__icon"><rect width="7" height="9" x="3" y="3" rx="1"></rect><rect width="7" height="5" x="14" y="3" rx="1"></rect><rect width="7" height="9" x="14" y="12" rx="1"></rect><rect width="7" height="5" x="3" y="16" rx="1"></rect></svg></span>
                        <span class="pc-mtext">Trang chủ</span>
                    </a>
                </li>

                <!-- <li class="pc-item pc-caption"><label>{{ trans_db('menu.group.finance') }}</label></li> -->
                <li class="pc-item">
                    <a href="{{ route('client.deposit.index') }}"
                        class="pc-link {{ request()->routeIs('client.deposit*') ? 'active' : '' }}">
                        <span class="pc-micon"><iconify-icon icon="solar:wallet-2-linear"></iconify-icon></span>
                        <span class="pc-mtext">{{ trans_db('menu.deposit') }}</span>
                    </a>
                </li>

                @foreach($sidebarMenus['topMain'] as $menu)
                    @include('client.layouts.partials.menu-custom-item', ['menu' => $menu])
                @endforeach

                <li class="pc-item pc-caption"><label>Dịch Vụ</label></li>

                <li class="pc-item">
                    <a href="{{ route('client.order') }}"
                        class="pc-link {{ request()->routeIs('client.order*') ? 'active' : '' }}">
                        <span class="pc-micon"><iconify-icon icon="solar:cart-large-4-linear"></iconify-icon></span>
                        <span class="pc-mtext">{{ trans_db('menu.order') }}</span>
                    </a>
                </li>

                @if(($site->custom_auth_template ?? 'custom1') === 'default')
                    @php
                        $platforms = \App\Models\Platform::where('is_active', true)
                            ->with('activeCategories')
                            ->orderedByDisplayOrder()
                            ->get();
                    @endphp

                    @foreach($platforms as $platform)
                        @if($platform->activeCategories->count() > 0)
                            <li
                                class="pc-item pc-hasmenu @if(request('category_id') && $platform->activeCategories->contains('id', request('category_id'))) pc-trigger @endif">
                                <a href="#!" class="pc-link">
                                    <span class="pc-micon">
                                        @if($platform->icon)
                                            @if(str_starts_with($platform->icon, 'http') || str_starts_with($platform->icon, '/') || str_contains($platform->icon, '/uploads') || str_contains($platform->icon, '.'))
                                                <img src="{{ asset($platform->icon) }}" alt="{{ $platform->name }}" class="pc-micon-img"
                                                    style="width: 20px; height: 20px; object-fit: contain;">
                                            @else
                                                <iconify-icon icon="{{ $platform->icon }}"></iconify-icon>
                                            @endif
                                        @else
                                            <iconify-icon icon="solar:monitor-bold"></iconify-icon>
                                        @endif
                                    </span>
                                    <span class="pc-mtext">{{ $platform->name }}</span>
                                    <span class="pc-arrow"><i class="ti ti-chevron-right"></i></span>
                                </a>
                                <ul class="pc-submenu">
                                    @foreach($platform->activeCategories as $category)
                                        <li class="pc-item">
                                            <a class="pc-link" href="{{ route('client.category_order', $category->id) }}"
                                                style="@if(request('category_id') == $category->id) color: #2563eb !important; font-weight: 600 !important; background: transparent !important; border: none !important; @endif">
                                                {{ $category->name }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @endif
                    @endforeach
                @endif
                  <li class="pc-item">
                    <a href="{{ route('client.mass-order') }}"
                        class="pc-link {{ request()->routeIs('client.mass-order*') ? 'active' : '' }}">
                        <span class="pc-micon"><iconify-icon icon="solar:box-linear"></iconify-icon></span>
                        <span class="pc-mtext">Đặt Đơn số lượng lớn</span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="{{ route('client.orders') }}"
                        class="pc-link {{ request()->routeIs('client.orders*') ? 'active' : '' }}">
                        <span class="pc-micon"><iconify-icon icon="solar:history-linear"></iconify-icon></span>
                        <span class="pc-mtext">{{ trans_db('menu.order-history') }}</span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="{{ route('client.refills') }}"
                        class="pc-link {{ request()->routeIs('client.refills*') ? 'active' : '' }}">
                        <span class="pc-micon"><iconify-icon icon="solar:shield-check-linear"></iconify-icon></span>
                        <span class="pc-mtext">{{ trans_db('menu.refills') }}</span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="{{ route('client.levels') }}"
                        class="pc-link {{ request()->routeIs('client.levels*') ? 'active' : '' }}">
                        <span class="pc-micon"><iconify-icon
                                icon="solar:medal-star-square-linear"></iconify-icon></span>
                        <span class="pc-mtext">{{ trans_db('menu.levels') }}</span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="{{ route('client.service-update') }}"
                        class="pc-link {{ request()->routeIs('client.service-update*') ? 'active' : '' }}">
                        <span class="pc-micon"><iconify-icon icon="solar:refresh-linear"></iconify-icon></span>
                        <span class="pc-mtext">{{ trans_db('menu.service-update') }}</span>
                    </a>
                </li>

                @foreach($sidebarMenus['bottomService'] as $menu)
                    @include('client.layouts.partials.menu-custom-item', ['menu' => $menu])
                @endforeach

                @foreach($sidebarMenus['topService'] as $menu)
                    @include('client.layouts.partials.menu-custom-item', ['menu' => $menu])
                @endforeach

                @php
                    $hasActiveProducts = \App\Models\Product::where('is_active', true)->exists();
                    $hasActiveProductCategories = \App\Models\ProductCategory::where('is_active', true)->exists();
                    $hasAnyProductOrders = auth()->check() ? \App\Models\ProductOrder::where('user_id', auth()->id())->exists() : false;
                @endphp

                @if($hasActiveProducts || $hasActiveProductCategories || $hasAnyProductOrders)
                    <li class="pc-item pc-caption"><label>Sản phẩm</label></li>
                    <li class="pc-item">
                        <a href="{{ route('client.products.index') }}"
                            class="pc-link {{ request()->routeIs('client.products.index') ? 'active' : '' }}">
                            <span class="pc-micon"><iconify-icon icon="solar:box-linear"></iconify-icon></span>
                            <span class="pc-mtext">Sản phẩm</span>
                        </a>
                    </li>
                    <li class="pc-item">
                        <a href="{{ route('client.product-orders.index') }}"
                            class="pc-link {{ request()->routeIs('client.product-orders*') ? 'active' : '' }}">
                            <span class="pc-micon"><iconify-icon icon="solar:document-text-linear"></iconify-icon></span>
                            <span class="pc-mtext">Đơn hàng sản phẩm</span>
                        </a>
                    </li>
                @endif

                <li class="pc-item pc-caption"><label>Khác</label></li>
                <li class="pc-item">
                    <a href="{{ route('client.affiliate') }}"
                        class="pc-link {{ request()->routeIs('client.affiliate*') ? 'active' : '' }}">
                        <span class="pc-micon"><iconify-icon
                                icon="solar:users-group-two-rounded-linear"></iconify-icon></span>
                        <span class="pc-mtext">{{ trans_db('menu.affiliate') }}</span>
                    </a>
                </li>

                @if($site->child_panel_enabled)
                    <li class="pc-item">
                        <a href="{{ route('client.child-panel.index') }}"
                            class="pc-link {{ request()->routeIs('client.child-panel*') ? 'active' : '' }}">
                            <span class="pc-micon"><iconify-icon icon="solar:server-linear"></iconify-icon></span>
                            <span class="pc-mtext">Tạo Website Riêng</span>
                        </a>
                    </li>
                @endif

                <li class="pc-item">
                    <a href="{{ route('api.documentation') }}"
                        class="pc-link {{ request()->routeIs('api.documentation*') ? 'active' : '' }}">
                        <span class="pc-micon"><iconify-icon icon="solar:code-2-linear"></iconify-icon></span>
                        <span class="pc-mtext">Tài liệu API</span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="{{ route('proxy.index') }}"
                        class="pc-link {{ request()->routeIs('proxy.*') ? 'active' : '' }}">
                        <span class="pc-micon"><iconify-icon icon="solar:server-square-linear"></iconify-icon></span>
                        <span class="pc-mtext">Proxy API</span>
                    </a>
                </li>

                <li class="pc-item">
                    <a href="{{ route('terms') }}" class="pc-link {{ request()->routeIs('terms*') ? 'active' : '' }}">
                        <span class="pc-micon"><iconify-icon icon="solar:document-text-linear"></iconify-icon></span>
                        <span class="pc-mtext">Điều khoản website</span>
                    </a>
                </li>

                @php
                    $hasBlogPosts = \App\Models\BlogPost::where('site_id', $site->id)
                        ->where('is_published', true)
                        ->exists();
                @endphp

                @if($hasBlogPosts)
                    <li class="pc-item">
                        <a href="{{ route('blog.index') }}"
                            class="pc-link {{ request()->routeIs('blog.*') ? 'active' : '' }}">
                            <span class="pc-micon"><iconify-icon icon="solar:documents-linear"></iconify-icon></span>
                            <span class="pc-mtext">Blog / Bài viết</span>
                        </a>
                    </li>
                @endif

                <li class="pc-item">
                    <a href="{{ route('client.tickets.index') }}"
                        class="pc-link {{ request()->routeIs('client.tickets*') ? 'active' : '' }}">
                        <span class="pc-micon"><iconify-icon icon="solar:ticket-linear"></iconify-icon></span>
                        <span class="pc-mtext">{{ trans_db('menu.support') }}</span>
                        @if(isset($unreadTicketReplies) && $unreadTicketReplies > 0)
                            <span class="badge bg-danger rounded-pill ms-auto" style="font-size: 10px; padding: 2px 6px;">{{ $unreadTicketReplies }}</span>
                        @endif
                    </a>
                </li>

                @foreach($sidebarMenus['bottomMain'] as $menu)
                    @include('client.layouts.partials.menu-custom-item', ['menu' => $menu])
                @endforeach
            </ul>
        </div>
    </div>
</nav>
