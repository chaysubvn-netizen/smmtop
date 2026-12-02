<script setup>
import { Link, router, usePage } from "@inertiajs/vue3";
import { computed, ref, onMounted } from "vue";
import {
    AppstoreOutlined,
    ApiOutlined,
    BarChartOutlined,
    DollarOutlined,
    FileTextOutlined,
    GlobalOutlined,
    CustomerServiceOutlined,
    HistoryOutlined,
    PlusCircleOutlined,
    ReloadOutlined,
    GiftOutlined,
    SafetyCertificateOutlined,
    SettingOutlined,
    ShoppingCartOutlined,
    TeamOutlined,
    UserOutlined,
    WalletOutlined,
    KeyOutlined,
    LogoutOutlined,
    ThunderboltOutlined,
    RightOutlined,
    
} from "@ant-design/icons-vue";
import { Heart, Accessibility } from 'defeat-icons-vue';
import OrderSelectionModal from "./OrderSelectionModal.vue";
import ApiSelectionModal from "./ApiSelectionModal.vue";
import { i18n } from "../i18n";

const props = defineProps({
    items: {
        type: Array,
        default: () => []
    }
});

const emit = defineEmits(['close-mobile']);

const page = usePage();
const profileMenuOpen = ref(false);
const orderSelectionOpen = ref(false);
const apiSelectionOpen = ref(false);
const isEn = computed(() => i18n.global.locale.value === "en");

const user = computed(() => page.props.auth?.user || {});
const site = computed(() => page.props.site || {});
const userInitial = computed(() => {
    const label = (user.value?.name || user.value?.username || "u").trim();
    return label.charAt(0).toUpperCase();
});

const brandName = computed(() => {
    const name = site.value.name || "";
    return /^(127\.0\.0\.1|localhost|laravel)$/i.test(name) ? "TOP1SMM" : name || "TOP1SMM";
});

const currencies = computed(() => page.props.preferences?.currencies || []);
const currentCurrencyVal = computed(() => page.props.preferences?.current_currency);
const currency = computed(() => {
    const val = currentCurrencyVal.value;
    return (
        currencies.value.find((c) => Number(c.id) === Number(val) || (typeof val === "string" && c.code === val)) ||
        page.props.currency || {
            code: "VND",
            symbol_left: "",
            symbol_right: "₫",
            rate_to_vnd: 1,
            decimal_places: 0,
        }
    );
});

const formattedBalance = computed(() => {
    const raw = Number(user.value?.balance || 0);
    const cur = currency.value;
    if (cur.code && cur.code !== "VND") {
        const rate = Number(cur.rate_to_vnd || 25000);
        const converted = rate > 0 ? raw / rate : raw;
        const decimals = converted === 0 ? 0 : Math.max(2, Number(cur.decimal_places ?? 2));
        const numStr = new Intl.NumberFormat("en-US", {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        }).format(converted);
        const left = cur.symbol_left || "";
        const right = cur.symbol_right || (!left ? ` ${cur.code}` : "");
        return `${left}${numStr}${right}`;
    }
    return `${new Intl.NumberFormat("vi-VN").format(raw)}₫`;
});

const isOrderV1 = computed(() => {
    return (site.value?.custom_auth_template || 'custom1') === 'default' || Boolean(site.value?.order_v1_enabled);
});
const navPlatforms = computed(() => page.props.nav_platforms || page.props.sidebarPlatforms || []);
const activeDropdown = ref(null);

const toggleSubmenu = (slug, e) => {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }
    activeDropdown.value = activeDropdown.value === slug ? null : slug;
};

const closeMobileSidebar = () => {
    emit('close-mobile');
};

const isCategoryActive = (service) => {
    if (page.url.startsWith('/service/')) {
        const parts = page.url.split('?')[0].split('/');
        return parts[3] === service.slug || page.props.initialCategoryId === service.id;
    }
    if (!page.url.startsWith('/client/order')) return false;
    const searchPart = page.url.includes('?') ? page.url.split('?')[1] : '';
    const params = new URLSearchParams(searchPart);
    return params.get('category_id') === String(service.id);
};

const isPlatformActive = (platform) => {
    if (page.url.startsWith('/service/')) {
        const parts = page.url.split('?')[0].split('/');
        return parts[2] === platform.slug || page.props.initialPlatformId === platform.id;
    }
    if (!page.url.startsWith('/client/order')) return false;
    const searchPart = page.url.includes('?') ? page.url.split('?')[1] : '';
    const params = new URLSearchParams(searchPart);
    const currentCatId = params.get('category_id');
    if (currentCatId && platform.services) {
        return platform.services.some(s => String(s.id) === String(currentCatId));
    }
    return params.get('platform') === platform.slug;
};

onMounted(() => {
    if (isOrderV1.value) {
        if (page.url.startsWith('/service/')) {
            const parts = page.url.split('?')[0].split('/');
            if (parts[2]) {
                activeDropdown.value = parts[2];
            }
        }
        const searchPart = window.location.search;
        const params = new URLSearchParams(searchPart);
        const catId = params.get('category_id');
        if (catId) {
            const found = navPlatforms.value.find(p => p.services?.some(s => String(s.id) === String(catId)));
            if (found) {
                activeDropdown.value = found.slug;
            }
        }
    }
});

const clientPath = computed(() => page.url.split('?')[0]);
const isActive = (path) => path && path !== '#' && (clientPath.value === path || clientPath.value.startsWith(path + '/'));

const navigateFromProfile = (url) => {
    profileMenuOpen.value = false;
    router.visit(url);
};

const logout = () => {
    profileMenuOpen.value = false;
    router.post("/logout");
};

// Unified Structured Menu Sections
const menuSections = computed(() => [
    {
        title: isEn.value ? "OVERVIEW" : "TỔNG QUAN",
        items: [
            {
                key: "/client/statistics",
                label: isEn.value ? "Dashboard" : "Bảng điều khiển",
                icon: BarChartOutlined,
            },
        ],
    },
    {
        title: isEn.value ? "SMM SERVICES" : "DỊCH VỤ SMM",
        isSmmSection: true,
        items: [
            {
                key: "/client/order",
                label: isEn.value ? "New Order" : "Đặt hàng mới",
                icon: PlusCircleOutlined,
                badgeType: "primary",
            },
            {
                key: "/client/orders",
                label: isEn.value ? "Order History" : "Lịch sử đơn hàng",
                icon: HistoryOutlined,
                action: "orderModal",
            },
           
            {
                key: "/client/mass-order",
                label: isEn.value ? "Mass Order" : "Đặt hàng hàng loạt",
                icon: AppstoreOutlined,
            },
            {
                key: "/client/levels",
                label: isEn.value ? "Service Pricing" : "Bảng giá dịch vụ",
                icon: FileTextOutlined,
            },
            {
                key: "/client/service-update",
                label: isEn.value ? "Service Updates" : "Biến động dịch vụ",
                icon: ReloadOutlined,
            },
        ],
    },
    {
        title: isEn.value ? "FINANCE & WALLET" : "TIỀN TỆ & TÀI CHÍNH",
        items: [
            {
                key: "/client/deposit",
                label: isEn.value ? "Auto Deposit" : "Nạp tiền tự động",
                icon: WalletOutlined,
                badge: "24/7",
                badgeType: "primary",
            },
            {
                key: "/client/cashflow",
                label: isEn.value ? "Cashflow History" : "Lịch sử dòng tiền",
                icon: DollarOutlined,
            },
           
        ],
    },
    {
        title: isEn.value ? "PRODUCTS " : "SẢN PHẨM ",
        items: [
            {
                key: "/client/products",
                label: isEn.value ? "Account Store" : "Cửa hàng tài khoản",
                icon: GiftOutlined,
            },
            
        ],
    },
    {
        title: isEn.value ? "TOOLS & SUPPORT" : "CÔNG CỤ & HỖ TRỢ",
        items: [
            {
                key: "/client/affiliate",
                label: isEn.value ? "Affiliate Program" : "Tiếp thị liên kết",
                icon: TeamOutlined,
            },
            {
                key: "/client/child-panel",
                label: isEn.value ? "Child Panel" : "Tạo Web Con",
                icon: GlobalOutlined,
            },
            {
                key: "/client/tickets",
                label: isEn.value ? "Support / Tickets" : "Hỗ trợ / Tickets",
                icon: CustomerServiceOutlined,
            },
            {
                key: "/client/api",
                label: isEn.value ? "API Docs" : "Tài liệu API",
                icon: KeyOutlined,
                action: "apiModal",
            },
            {
                key: "/client/account",
                label: isEn.value ? "Account Profile" : "Hồ sơ cá nhân",
                icon: UserOutlined,
            },
        ],
    },
]);
</script>

<template>
    <aside class="client-sidebar">
        <!-- Brand Header -->
        <div class="sidebar-brand">
            <Link href="/client/statistics" class="brand-link">
                <img v-if="site.logo" :src="site.logo" :alt="brandName" class="brand-img" />
                <div v-else class="brand-text-wrap">
                    <div class="brand-logo-badge">
                        <AppstoreOutlined />
                    </div>
                    <span class="brand-title">{{ brandName }}</span>
                </div>
            </Link>
        </div>

        <!-- Admin Quick Switch (if admin) -->
        <div v-if="user.role === 'admin'" class="admin-entry">
            <Link href="/admin/dashboard" class="admin-link">
                <div class="admin-link-left">
                    <span class="admin-dot"></span>
                    <span>{{ isEn ? "Admin Dashboard" : "Trang quản trị" }}</span>
                </div>
                <RightOutlined class="admin-arrow" />
            </Link>
        </div>

        <!-- Navigation Sections -->
        <div class="sidebar-scroll">
            <nav class="sidebar-nav">
                <div v-for="section in menuSections" :key="section.title" class="nav-section">
                    <div class="nav-section-title">{{ section.title }}</div>
                    <div class="nav-section-items">
                        <!-- Nút Đặt hàng mới gốc (Luôn hiển thị ở đầu) -->
                        <template v-if="section.isSmmSection">
                            <Link
                                href="/client/order"
                                class="nav-item"
                                :class="{ 'is-active': isActive('/client/order') && !page.url.includes('category_id=') && !page.url.includes('platform=') }"
                                @click="closeMobileSidebar"
                            >
                                <PlusCircleOutlined class="nav-icon" />
                                <span class="nav-label">{{ isEn ? "New Order" : "Đặt hàng mới" }}</span>
                            </Link>
                        </template>

                        <!-- Dịch vụ từ Laravel Database Platform & Service (Khi bật giao diện đặt đơn v1) -->
                        <template v-if="section.isSmmSection && isOrderV1">
                            <template v-if="navPlatforms && navPlatforms.length > 0">
                                <div
                                    v-for="platform in navPlatforms"
                                    :key="platform.id"
                                    class="platform-item-wrap"
                                >
                                    <!-- Platform có dịch vụ / danh mục con -->
                                    <template v-if="platform.services && platform.services.length > 0">
                                        <button
                                            type="button"
                                            class="nav-item platform-trigger-btn"
                                            :class="{
                                                'is-open': activeDropdown === platform.slug,
                                                'is-active': isPlatformActive(platform)
                                            }"
                                            @click="toggleSubmenu(platform.slug, $event)"
                                        >
                                            <img
                                                v-if="platform.icon"
                                                :src="platform.icon.startsWith('/') || platform.icon.startsWith('http') ? platform.icon : `/${platform.icon}`"
                                                :alt="platform.name"
                                                class="platform-icon-img"
                                            />
                                            <GlobalOutlined v-else class="nav-icon" />
                                            <span class="nav-label">{{ platform.name }}</span>
                                            <span class="platform-arrow" :class="{ 'is-rotated': activeDropdown === platform.slug }">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="m9 18 6-6-6-6"/>
                                                </svg>
                                            </span>
                                        </button>
                                        <div
                                            v-show="activeDropdown === platform.slug"
                                            class="platform-submenu"
                                        >
                                            <Link
                                                v-for="service in platform.services"
                                                :key="service.id"
                                                :href="`/service/${platform.slug}/${service.slug}`"
                                                class="platform-sublink"
                                                :class="{ 'is-active': isCategoryActive(service) }"
                                                @click="closeMobileSidebar"
                                            >
                                                <span class="sublink-dot"></span>
                                                <span class="sublink-title">{{ service.name }}</span>
                                            </Link>
                                        </div>
                                    </template>

                                    <!-- Platform không có dịch vụ con: link trực tiếp -->
                                    <Link
                                        v-else
                                        :href="`/service/${platform.slug}`"
                                        class="nav-item"
                                        :class="{ 'is-active': isPlatformActive(platform) }"
                                        @click="closeMobileSidebar"
                                    >
                                        <img
                                            v-if="platform.icon"
                                            :src="platform.icon.startsWith('/') || platform.icon.startsWith('http') ? platform.icon : `/${platform.icon}`"
                                            :alt="platform.name"
                                            class="platform-icon-img"
                                        />
                                        <GlobalOutlined v-else class="nav-icon" />
                                        <span class="nav-label">{{ platform.name }}</span>
                                    </Link>
                                </div>
                            </template>
                            <div v-else class="nav-item nav-item--empty">
                                <span class="text-muted fs-12 ps-3">Đang cập nhật dịch vụ...</span>
                            </div>
                        </template>

                        <template v-for="item in (section.isSmmSection ? section.items.filter(x => x.key !== '/client/order') : section.items)" :key="item.key">
                            <!-- Action Modal Button -->
                            <button
                                v-if="item.action === 'orderModal'"
                                type="button"
                                class="nav-item"
                                :class="{ 'is-active': isActive('/client/orders') || isActive('/client/product-orders') }"
                                @click="orderSelectionOpen = true"
                            >
                                <component :is="item.icon" class="nav-icon" />
                                <span class="nav-label">{{ item.label }}</span>
                                <span v-if="item.badge" class="nav-badge">{{ item.badge }}</span>
                            </button>

                            <button
                                v-else-if="item.action === 'apiModal'"
                                type="button"
                                class="nav-item"
                                :class="{ 'is-active': isActive('/client/api') || isActive('/client/api/products') }"
                                @click="apiSelectionOpen = true"
                            >
                                <component :is="item.icon" class="nav-icon" />
                                <span class="nav-label">{{ item.label }}</span>
                                <span v-if="item.badge" class="nav-badge">{{ item.badge }}</span>
                            </button>

                            <!-- Direct Inertia Link -->
                            <Link
                                v-else
                                :href="item.key"
                                class="nav-item"
                                :class="{ 'is-active': isActive(item.key) }"
                                @click="closeMobileSidebar"
                            >
                                <component :is="item.icon" class="nav-icon" />
                                <span class="nav-label">{{ item.label }}</span>
                                <span v-if="item.badge" class="nav-badge">{{ item.badge }}</span>
                            </Link>
                        </template>
                    </div>
                </div>

                   
            </nav>
        </div>

        <!-- Sidebar Footer: Deposit Button & User Profile -->
        <div class="sidebar-footer">
           

            <a-popover
                v-model:open="profileMenuOpen"
                trigger="click"
                placement="top"
                :arrow="false"
                overlay-class-name="client-profile-popover"
            >
                <template #content>
                    <div class="profile-pop-menu">
                        <div class="pop-user-card">
                            <div class="pop-avatar">
                                <img v-if="user.avatar" :src="user.avatar" :alt="user.name || user.username" />
                                <span v-else>{{ userInitial }}</span>
                            </div>
                            <div class="pop-meta">
                                <div class="pop-name">{{ user.name || user.username }}</div>
                                <div class="pop-role">{{ user.email || `@${user.username}` }}</div>
                            </div>
                        </div>

                        <div class="pop-balance-row" @click="navigateFromProfile('/client/deposit')">
                            <span class="pop-balance-label">{{ isEn ? "Balance:" : "Số dư ví:" }}</span>
                            <span class="pop-balance-val">{{ formattedBalance }}</span>
                        </div>

                        <div class="pop-divider"></div>

                        <div class="pop-links">
                            <button type="button" class="pop-link" @click="navigateFromProfile('/client/account?tab=profile')">
                                <SettingOutlined />
                                <span>{{ isEn ? "Account Settings" : "Cài đặt tài khoản" }}</span>
                            </button>
                            <button type="button" class="pop-link" @click="navigateFromProfile('/client/account?tab=security')">
                                <SafetyCertificateOutlined />
                                <span>{{ isEn ? "Security" : "Bảo mật & Mật khẩu" }}</span>
                            </button>
                            <button type="button" class="pop-link" @click="profileMenuOpen = false; apiSelectionOpen = true">
                                <KeyOutlined />
                                <span>{{ isEn ? "API Documentation" : "Tài liệu API" }}</span>
                            </button>
                        </div>

                        <div class="pop-divider"></div>

                        <button type="button" class="pop-link pop-link--danger" @click="logout">
                            <LogoutOutlined />
                            <span>{{ isEn ? "Log Out" : "Đăng xuất" }}</span>
                        </button>
                    </div>
                </template>

                <div class="user-profile-strip" :class="{ 'is-active': profileMenuOpen }">
                    <div class="strip-avatar-wrap">
                        <img v-if="user.avatar" :src="user.avatar" :alt="user.name || user.username" class="strip-avatar" />
                        <span v-else class="strip-initial">{{ userInitial }}</span>
                        <span class="strip-dot"></span>
                    </div>
                    <div class="strip-details">
                        <span class="strip-name">{{ user.name || user.username }}</span>
                        <span class="strip-balance">{{ formattedBalance }}</span>
                    </div>
                    <div class="strip-chevron">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </div>
                </div>
            </a-popover>
        </div>

        <OrderSelectionModal v-model:open="orderSelectionOpen" />
        <ApiSelectionModal v-model:open="apiSelectionOpen" />
    </aside>
</template>

<style scoped>
/* ── Main Container: Sleek Dark Metronic Slate ── */
.client-sidebar {
    display: flex;
    flex-direction: column;
    height: 100vh;
    width: 100%;
    background-color: #0f172a; /* Slate 900 */
    border-right: 1px solid rgba(255, 255, 255, 0.07);
    color: #94a3b8; /* Slate 400 */
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    user-select: none;
    box-sizing: border-box;
}

.client-sidebar * {
    box-sizing: border-box;
}

/* ── Brand Header ── */
.sidebar-brand {
    height: 76px;
    padding: 10px 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-bottom: 1px solid rgba(255, 255, 255, 0.07);
    flex-shrink: 0;
}

.brand-link {
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    width: 100%;
    height: 100%;
}

.brand-img {
    max-height: 54px;
    max-width: 224px;
    width: auto;
    height: auto;
    object-fit: contain;
    filter: drop-shadow(0 2px 10px rgba(22, 119, 255, 0.28));
    transition: transform 0.2s ease, filter 0.2s ease;
}

.brand-link:hover .brand-img {
    transform: scale(1.03);
    filter: drop-shadow(0 4px 16px rgba(56, 189, 248, 0.45));
}

.brand-text-wrap {
    display: flex;
    align-items: center;
    gap: 10px;
}

.brand-logo-badge {
    width: 34px;
    height: 34px;
    background: #1677ff;
    color: #ffffff;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    box-shadow: 0 4px 12px rgba(22, 119, 255, 0.35);
}

.brand-title {
    font-size: 17px;
    font-weight: 700;
    color: #ffffff;
    letter-spacing: -0.2px;
}

/* ── Admin Switcher ── */
.admin-entry {
    padding: 10px 14px 4px;
    flex-shrink: 0;
}

.admin-link {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 12px;
    background: rgba(22, 119, 255, 0.08);
    border: 1px solid rgba(22, 119, 255, 0.22);
    border-radius: 8px;
    color: #93c5fd;
    font-size: 12.5px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s ease;
}

.admin-link:hover {
    background: rgba(22, 119, 255, 0.16);
    color: #ffffff;
}

.admin-link-left {
    display: flex;
    align-items: center;
    gap: 8px;
}

.admin-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #3b82f6;
    box-shadow: 0 0 6px #3b82f6;
}

.admin-arrow {
    font-size: 10px;
    opacity: 0.7;
}

/* ── Navigation Scroll Area ── */
.sidebar-scroll {
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 12px 10px;
    scrollbar-width: thin;
    scrollbar-color: rgba(255, 255, 255, 0.12) transparent;
}

.sidebar-scroll::-webkit-scrollbar {
    width: 4px;
}

.sidebar-scroll::-webkit-scrollbar-track {
    background: transparent;
}

.sidebar-scroll::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.12);
    border-radius: 4px;
}

.nav-section {
    margin-bottom: 18px;
}

.nav-section-title {
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #64748b; /* Slate 500 */
    padding: 6px 12px 6px;
}

.nav-section-items {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

/* ── Navigation Item ── */
.nav-item {
    display: flex;
    align-items: center;
    width: 100%;
    gap: 12px;
    padding: 9px 12px;
    border-radius: 8px;
    color: #cbd5e1; /* Slate 300 - clearly readable! */
    font-size: 13.5px;
    font-weight: 500;
    text-decoration: none;
    background: transparent;
    border: none;
    cursor: pointer;
    text-align: left;
    transition: all 0.15s ease;
}

.nav-item:hover {
    background: rgba(255, 255, 255, 0.06);
    color: #ffffff;
}

.nav-icon {
    font-size: 16px;
    color: #94a3b8;
    flex-shrink: 0;
    transition: color 0.15s ease;
}

.nav-item:hover .nav-icon {
    color: #ffffff;
}

.nav-label {
    flex: 1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Active State: Unified Primary Blue (#1677ff) */
.nav-item.is-active {
    background: #1677ff;
    color: #ffffff;
    font-weight: 600;
    box-shadow: 0 4px 12px rgba(22, 119, 255, 0.35);
}

.nav-item.is-active .nav-icon {
    color: #ffffff;
}

.nav-badge {
    font-size: 10px;
    font-weight: 700;
    padding: 2px 6px;
    border-radius: 4px;
    background: rgba(22, 119, 255, 0.2);
    color: #60a5fa;
    letter-spacing: 0.3px;
    border: 1px solid rgba(59, 130, 246, 0.3);
}

.nav-item.is-active .nav-badge {
    background: rgba(255, 255, 255, 0.25);
    color: #ffffff;
    border-color: rgba(255, 255, 255, 0.4);
}

/* ── Platforms Quick Grid ── */
.platforms-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 6px;
    padding: 0 4px;
}

.platform-pill {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 6px 8px;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.05);
    color: #94a3b8;
    font-size: 12px;
    text-decoration: none;
    transition: all 0.15s ease;
}

.platform-pill:hover {
    background: rgba(255, 255, 255, 0.08);
    color: #ffffff;
    border-color: rgba(255, 255, 255, 0.12);
}

.platform-icon {
    width: 15px;
    height: 15px;
    border-radius: 3px;
    object-fit: cover;
}

.platform-char {
    width: 15px;
    height: 15px;
    border-radius: 3px;
    background: #1e293b;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 9px;
    font-weight: 700;
    color: #94a3b8;
}

.platform-name {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* ── Sidebar Footer ── */
.sidebar-footer {
    padding: 12px 12px 14px;
    border-top: 1px solid rgba(255, 255, 255, 0.06);
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
    background: #0f172a;
}

/* Unified Primary Deposit Action */
.deposit-action-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 10px;
    background: #1677ff;
    color: #ffffff;
    font-size: 13.5px;
    font-weight: 600;
    border-radius: 10px;
    text-decoration: none;
    box-shadow: 0 4px 14px rgba(22, 119, 255, 0.35);
    transition: all 0.2s ease;
}

.deposit-action-btn:hover {
    background: #0958d9;
    box-shadow: 0 6px 18px rgba(22, 119, 255, 0.45);
    transform: translateY(-1px);
}

.deposit-btn-icon {
    font-size: 16px;
}

/* User Profile Bottom Strip */
.user-profile-strip {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 10px;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.06);
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.user-profile-strip:hover,
.user-profile-strip.is-active {
    background: rgba(255, 255, 255, 0.08);
    border-color: rgba(255, 255, 255, 0.12);
}

.strip-avatar-wrap {
    position: relative;
    width: 34px;
    height: 34px;
    flex-shrink: 0;
}

.strip-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    object-fit: cover;
    border: 1.5px solid #1677ff;
}

.strip-initial {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #1e293b;
    border: 1.5px solid #1677ff;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 13px;
}

.strip-dot {
    position: absolute;
    bottom: 0;
    right: 0;
    width: 8px;
    height: 8px;
    background: #10b981;
    border: 1.5px solid #0f172a;
    border-radius: 50%;
}

.strip-details {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
}

.strip-name {
    font-size: 13px;
    font-weight: 600;
    color: #f1f5f9;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.strip-balance {
    font-size: 12px;
    font-weight: 600;
    color: #60a5fa;
}

.strip-chevron {
    color: #64748b;
    font-size: 12px;
    flex-shrink: 0;
}

/* ── Profile Popover Modal ── */
.profile-pop-menu {
    width: 230px;
    padding: 10px 0;
}

.pop-user-card {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 4px 14px 10px;
}

.pop-avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #1677ff;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    overflow: hidden;
}

.pop-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.pop-meta {
    flex: 1;
    min-width: 0;
}

.pop-name {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.pop-role {
    font-size: 11.5px;
    color: #64748b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.pop-balance-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 4px 12px;
    padding: 8px 10px;
    background: #f0f7ff;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    cursor: pointer;
    font-size: 12.5px;
}

.pop-balance-label {
    color: #1e40af;
    font-weight: 500;
}

.pop-balance-val {
    color: #1677ff;
    font-weight: 700;
}

.pop-divider {
    height: 1px;
    background: #e2e8f0;
    margin: 8px 0;
}

.pop-links {
    display: flex;
    flex-direction: column;
}

.pop-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 14px;
    width: 100%;
    border: none;
    background: transparent;
    color: #334155;
    font-size: 13px;
    cursor: pointer;
    text-align: left;
    transition: background 0.15s ease;
}

.pop-link:hover {
    background: #f1f5f9;
    color: #1677ff;
}

.pop-link--danger {
    color: #ef4444;
}

.pop-link--danger:hover {
    background: #fef2f2;
    color: #dc2626;
}

/* ── Platform Dropdown Tree (V1) ── */
.platform-item-wrap {
    display: flex;
    flex-direction: column;
}

.platform-trigger-btn {
    position: relative;
    user-select: none;
}

.platform-icon-img {
    width: 18px;
    height: 18px;
    object-fit: contain;
    flex-shrink: 0;
    border-radius: 4px;
}

.platform-arrow {
    margin-left: auto;
    display: flex;
    align-items: center;
    color: #64748b;
    transition: transform 0.2s ease, color 0.2s ease;
}

.platform-arrow.is-rotated {
    transform: rotate(90deg);
    color: #60a5fa;
}

.platform-submenu {
    display: flex;
    flex-direction: column;
    padding: 3px 0 6px 14px;
    margin-left: 18px;
    margin-top: 2px;
    margin-bottom: 4px;
    border-left: 1px dashed rgba(255, 255, 255, 0.14);
    gap: 2px;
}

.platform-sublink {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 10px;
    border-radius: 6px;
    color: #94a3b8;
    font-size: 12.5px;
    font-weight: 400;
    text-decoration: none;
    transition: all 0.15s ease;
    line-height: 1.35;
}

.platform-sublink:hover {
    background: rgba(255, 255, 255, 0.06);
    color: #ffffff;
}

.platform-sublink.is-active {
    background: rgba(37, 99, 235, 0.18);
    color: #60a5fa;
    font-weight: 600;
}

.sublink-dot {
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: currentColor;
    opacity: 0.6;
    flex-shrink: 0;
}

.platform-sublink.is-active .sublink-dot {
    background: #60a5fa;
    opacity: 1;
    box-shadow: 0 0 6px rgba(96, 165, 250, 0.9);
}

.sublink-title {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.nav-item--empty {
    padding: 8px 12px;
    font-style: italic;
    opacity: 0.7;
}
</style>
