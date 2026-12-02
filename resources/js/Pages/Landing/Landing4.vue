<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import HeroSocialFloating from './HeroSocialFloating.vue';
import LandingFaqSection from './LandingFaqSection.vue';
import LandingAmbientEffects from './LandingAmbientEffects.vue';

const props = defineProps({
    host: {
        type: String,
        default: '',
    },
    stats: {
        type: Object,
        default: () => ({}),
    },
    site: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const isLoggedIn = computed(() => !!page.props.auth?.user);
const siteTitle = computed(() => props.site?.site_name || props.site?.title || props.host || 'Hệ thống DVMXH');

const scrolled = ref(false);
const menuOpen = ref(false);
const statsVisible = ref(false);
const activeTab = ref('all');
const bursts = ref([]);
const statsRef = ref(null);

const triggerRipple = (e) => {
    const target = e.currentTarget;
    if (!target) return;
    const rect = target.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height) * 1.4;
    const x = e.clientX - rect.left - size / 2;
    const y = e.clientY - rect.top - size / 2;

    const ripple = document.createElement('span');
    ripple.className = 'l4-ripple';
    ripple.style.width = `${size}px`;
    ripple.style.height = `${size}px`;
    ripple.style.left = `${x}px`;
    ripple.style.top = `${y}px`;

    target.appendChild(ripple);
    setTimeout(() => ripple.remove(), 600);
};

const triggerBurst = (e) => {
    triggerRipple(e);
    const id = Date.now() + Math.random();
    bursts.value.push({ id, x: e.clientX, y: e.clientY });
    setTimeout(() => {
        bursts.value = bursts.value.filter((b) => b.id !== id);
    }, 700);
};

// CountUp
function useCountUp(targetNumber, duration = 1600, visibleRef) {
    const count = ref(0);
    let rafId = null;

    const run = () => {
        let startTime = null;
        if (rafId) cancelAnimationFrame(rafId);
        const animate = (timestamp) => {
            if (!startTime) startTime = timestamp;
            const progress = Math.min((timestamp - startTime) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            count.value = Math.floor(eased * targetNumber);
            if (progress < 1) {
                rafId = requestAnimationFrame(animate);
            } else {
                count.value = targetNumber;
            }
        };
        rafId = requestAnimationFrame(animate);
    };

    watch(visibleRef, (v) => { if (v) run(); }, { immediate: true });
    return count;
}

const ordersCount = useCountUp(Number(props.stats?.orders) || 109168, 1600, statsVisible);
const usersCount = useCountUp(Number(props.stats?.users) || 4339, 1400, statsVisible);
const partnersCount = useCountUp(Number(props.stats?.partners) || 168, 1200, statsVisible);

const platforms = [
    { id: 'facebook', name: 'Facebook', icon: 'ti ti-brand-facebook', color: '#3b82f6', desc: 'Like, Follow, Share, Comment, Mắt Live' },
    { id: 'tiktok', name: 'TikTok', icon: 'ti ti-brand-tiktok', color: '#f43f5e', desc: 'Tym, Follow, View Xu Hướng, Mắt Live' },
    { id: 'instagram', name: 'Instagram', icon: 'ti ti-brand-instagram', color: '#ec4899', desc: 'Follow Quốc tế / Thật, Like, Reels View' },
    { id: 'youtube', name: 'YouTube', icon: 'ti ti-brand-youtube', color: '#ef4444', desc: 'Subcribe, View Giờ Xem Kiếm Tiền, Like' },
    { id: 'telegram', name: 'Telegram', icon: 'ti ti-brand-telegram', color: '#0ea5e9', desc: 'Member Channel, Group, View Post Auto' },
    { id: 'shopee', name: 'Shopee', icon: 'ti ti-shopping-bag', color: '#f97316', desc: 'Follow Shop Uy Tín, Tim Sản Phẩm, Live' },
];

const whoCards = [
    {
        icon: 'ti ti-device-camera-phone',
        title: 'Content Creator & KOLs',
        desc: 'Đẩy bài viết và video ngắn lên xu hướng nhanh chóng, xây dựng thương hiệu cá nhân với triệu view uy tín.',
        color: '#3b82f6',
    },
    {
        icon: 'ti ti-building-store',
        title: 'Chủ Shop & Doanh Nghiệp',
        desc: 'Tăng tương tác gian hàng, tạo độ tin cậy xã hội (social proof) giúp tăng tỷ lệ chuyển đổi đơn hàng lên gấp 3 lần.',
        color: '#10b981',
    },
    {
        icon: 'ti ti-briefcase',
        title: 'Marketing Agencies',
        desc: 'Quản lý hàng trăm chiến dịch cho đối tác dễ dàng với hệ thống báo cáo minh bạch và chiết khấu đại lý cực sâu.',
        color: '#8b5cf6',
    },
    {
        icon: 'ti ti-code',
        title: 'Resellers & Web Con',
        desc: 'Kết nối API v1/v2 tự động hoặc tạo Website con bán dịch vụ kiếm thu nhập thụ động bền vững.',
        color: '#f59e0b',
    },
];

const steps = [
    { num: '01', title: 'Tạo tài khoản', desc: 'Chỉ mất 30 giây để đăng ký tài khoản miễn phí với email hoặc username.' },
    { num: '02', title: 'Nạp tiền tự động', desc: 'Nạp qua VietQR hoặc USDT tự động cộng tiền sau 10 giây, hỗ trợ từ 10.000đ.' },
    { num: '03', title: 'Chọn dịch vụ', desc: 'Chọn nền tảng và gói dịch vụ phù hợp, dán link công khai và bấm Mua.' },
    { num: '04', title: 'Theo dõi tiến độ', desc: 'Hệ thống tự động kích hoạt sau vài giây, báo cáo trạng thái đơn hàng chi tiết.' },
];

const scrollTo = (id) => {
    menuOpen.value = false;
    const el = document.getElementById(id);
    if (el) el.scrollIntoView({ behavior: 'smooth' });
};

onMounted(() => {
    const handleScroll = () => { scrolled.value = window.scrollY > 30; };
    window.addEventListener('scroll', handleScroll, { passive: true });

    const obs = new IntersectionObserver(([entry]) => {
        if (entry.isIntersecting) {
            statsVisible.value = true;
            obs.disconnect();
        }
    }, { threshold: 0.15 });
    if (statsRef.value) obs.observe(statsRef.value);

    onUnmounted(() => {
        window.removeEventListener('scroll', handleScroll);
        obs.disconnect();
    });
});
</script>

<template>
    <div class="l4-wrap">
        <Head :title="`${host || siteTitle} | Nền tảng tăng trưởng Mạng Xã Hội số 1`" />

        <!-- Sparkles Layer -->
        <div v-for="b in bursts" :key="b.id" class="l4-burst" :style="{ left: b.x + 'px', top: b.y + 'px' }">
            <span v-for="i in 8" :key="i" class="l4-burst-dot"></span>
        </div>

        <LandingAmbientEffects theme="dark" />

        <!-- Header -->
        <header :class="['l4-header', { 'l4-header-scrolled': scrolled }]">
            <div class="l4-container d-flex align-items-center justify-content-between h-100">
                <Link href="/" class="l4-brand text-decoration-none d-flex align-items-center gap-2">
                    <img v-if="site?.logo" :src="site.logo" alt="Logo" class="l4-logo" />
                    <span v-else class="l4-brand-name">{{ siteTitle }}</span>
                </Link>

                <nav class="l4-nav d-none d-lg-flex align-items-center gap-4">
                    <a href="#services" class="l4-nav-link" @click.prevent="scrollTo('services')">Dịch vụ</a>
                    <a href="#audience" class="l4-nav-link" @click.prevent="scrollTo('audience')">Khách hàng</a>
                    <a href="#how" class="l4-nav-link" @click.prevent="scrollTo('how')">Quy trình</a>
                    <a href="#stats" class="l4-nav-link" @click.prevent="scrollTo('stats')">Thống kê</a>
                    <a href="#faq" class="l4-nav-link" @click.prevent="scrollTo('faq')">FAQ</a>
                </nav>

                <div class="d-none d-lg-flex align-items-center gap-3">
                    <template v-if="isLoggedIn">
                        <Link href="/client/statistics" class="l4-btn-primary">
                            <i class="ti ti-layout-dashboard"></i>
                            <span>Bảng điều khiển</span>
                        </Link>
                    </template>
                    <template v-else>
                        <Link href="/auth/login" class="l4-btn-ghost">Đăng nhập</Link>
                        <Link href="/auth/register" class="l4-btn-primary">
                            <i class="ti ti-user-plus"></i>
                            <span>Đăng ký ngay</span>
                        </Link>
                    </template>
                </div>

                <button type="button" class="l4-toggle-btn d-lg-none" @click="menuOpen = !menuOpen">
                    <i :class="menuOpen ? 'ti ti-x' : 'ti ti-menu-2'"></i>
                </button>
            </div>

            <!-- Mobile Drawer -->
            <div v-if="menuOpen" class="l4-backdrop" @click="menuOpen = false"></div>
            <div :class="['l4-drawer', { open: menuOpen }]">
                <div class="d-flex align-items-center justify-content-between p-3 border-bottom border-dark">
                    <span class="fw-bold fs-18 text-cyan">{{ siteTitle }}</span>
                    <button type="button" class="btn btn-sm btn-dark" @click="menuOpen = false">
                        <i class="ti ti-x"></i>
                    </button>
                </div>
                <div class="p-3 d-flex flex-column gap-2">
                    <a href="#services" class="l4-drawer-link" @click.prevent="scrollTo('services')">Dịch vụ</a>
                    <a href="#audience" class="l4-drawer-link" @click.prevent="scrollTo('audience')">Khách hàng</a>
                    <a href="#how" class="l4-drawer-link" @click.prevent="scrollTo('how')">Quy trình</a>
                    <a href="#stats" class="l4-drawer-link" @click.prevent="scrollTo('stats')">Thống kê</a>
                    <a href="#faq" class="l4-drawer-link" @click.prevent="scrollTo('faq')">FAQ</a>
                </div>
                <div class="p-3 border-top border-dark mt-auto d-flex flex-column gap-2">
                    <template v-if="isLoggedIn">
                        <Link href="/client/statistics" class="l4-btn-primary w-100 text-center">Bảng điều khiển</Link>
                    </template>
                    <template v-else>
                        <Link href="/auth/login" class="l4-btn-ghost w-100 text-center">Đăng nhập</Link>
                        <Link href="/auth/register" class="l4-btn-primary w-100 text-center">Đăng ký ngay</Link>
                    </template>
                </div>
            </div>
        </header>

        <!-- Hero -->
        <section class="l4-hero position-relative">
            <HeroSocialFloating />
            <div class="l4-container position-relative" style="z-index: 2; padding-top: 140px; padding-bottom: 90px;">
                <div class="text-center max-w-850 mx-auto">
                    <div class="l4-hero-pill mb-3 d-inline-flex align-items-center gap-2">
                        <span class="l4-glow-dot"></span>
                        <span>{{ site?.landing_hero_badge || '#1 SMM PANEL CHO PHÁT TRIỂN ĐỘT PHÁ' }}</span>
                    </div>

                    <h1 class="l4-hero-h1">
                        {{ site?.landing_hero_title || 'Bứt Phá Tương Tác Mạng Xã Hội Đa Kênh' }}
                    </h1>

                    <p class="l4-hero-desc">
                        {{ site?.landing_hero_subtitle || 'Nền tảng tự động hóa cung cấp giải pháp tăng Like, Follow, View, Comment, Mắt Live giá gốc số 1 Việt Nam. Kích hoạt tức thì, bảo mật tuyệt đối, hoàn tiền tự động.' }}
                    </p>

                    <div class="d-flex flex-wrap align-items-center justify-content-center gap-3 mt-4">
                        <Link href="/auth/register" class="l4-btn-glow" @click="triggerBurst($event)">
                            <i class="ti ti-rocket"></i>
                            <span>Bắt đầu miễn phí</span>
                        </Link>
                        <a href="#services" class="l4-btn-outline" @click.prevent="scrollTo('services')">
                            <i class="ti ti-compass"></i>
                            <span>Xem bảng giá dịch vụ</span>
                        </a>
                    </div>

                    <!-- Trust indicators -->
                    <div class="l4-trust-strip mt-5 d-flex flex-wrap align-items-center justify-content-center gap-4">
                        <div class="d-flex align-items-center gap-2 text-secondary fs-13">
                            <i class="ti ti-bolt text-cyan"></i>
                            <span>Khởi chạy sau 60 giây</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 text-secondary fs-13">
                            <i class="ti ti-shield-check text-cyan"></i>
                            <span>Bảo hành tụt tự động</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 text-secondary fs-13">
                            <i class="ti ti-lock text-cyan"></i>
                            <span>Không yêu cầu mật khẩu</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Services -->
        <section id="services" class="l4-section">
            <div class="l4-container">
                <div class="text-center max-w-650 mx-auto mb-5">
                    <span class="l4-tag">DỊCH VỤ ĐA NỀN TẢNG</span>
                    <h2 class="l4-section-h2">Hệ Sinh Thái Mạng Xã Hội Toàn Diện</h2>
                    <p class="text-secondary fs-15">Lựa chọn nền tảng bạn muốn tăng trưởng với máy chủ tốc độ cao nhất.</p>
                </div>

                <div class="row g-4">
                    <div v-for="p in platforms" :key="p.id" class="col-md-6 col-lg-4">
                        <div class="l4-card h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="l4-platform-icon" :style="{ color: p.color }">
                                        <i :class="p.icon"></i>
                                    </div>
                                    <span class="l4-badge-auto">Tự động 24/7</span>
                                </div>
                                <h3 class="fs-18 fw-bold text-white mb-2">{{ p.name }}</h3>
                                <p class="text-secondary fs-14 mb-4">{{ p.desc }}</p>
                            </div>
                            <Link :href="isLoggedIn ? '/client/new-order' : '/auth/register'" class="l4-card-btn">
                                <span>Tạo đơn ngay</span>
                                <i class="ti ti-arrow-right"></i>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Who is it for -->
        <section id="audience" class="l4-section l4-section-alt">
            <div class="l4-container">
                <div class="text-center max-w-650 mx-auto mb-5">
                    <span class="l4-tag">ĐỐI TƯỢNG PHÙ HỢP</span>
                    <h2 class="l4-section-h2">Dành Cho Mọi Nhu Cầu Phát Triển</h2>
                    <p class="text-secondary fs-15">Từ cá nhân sáng tạo nội dung đến doanh nghiệp và đại lý phân phối lớn.</p>
                </div>

                <div class="row g-4">
                    <div v-for="(w, i) in whoCards" :key="i" class="col-md-6 col-lg-3">
                        <div class="l4-card h-100">
                            <div class="l4-who-icon mb-3" :style="{ color: w.color }">
                                <i :class="w.icon"></i>
                            </div>
                            <h4 class="fs-17 fw-bold text-white mb-2">{{ w.title }}</h4>
                            <p class="text-secondary fs-14 mb-0" style="line-height: 1.6;">{{ w.desc }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Stats Section -->
        <section id="stats" ref="statsRef" class="l4-section">
            <div class="l4-container">
                <div class="row g-4 text-center">
                    <div class="col-md-4">
                        <div class="l4-stat-box" @click="triggerBurst($event)">
                            <div class="l4-stat-val text-cyan">{{ ordersCount.toLocaleString('vi-VN') }}+</div>
                            <div class="l4-stat-lbl">Đơn Hàng Hoàn Tất</div>
                            <div class="fs-12 text-secondary mt-1">Hệ thống xử lý liên tục 24/7</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="l4-stat-box" @click="triggerBurst($event)">
                            <div class="l4-stat-val text-glow-blue">{{ usersCount.toLocaleString('vi-VN') }}+</div>
                            <div class="l4-stat-lbl">Khách Hàng Tin Dùng</div>
                            <div class="fs-12 text-secondary mt-1">Đánh giá 4.9/5 sao chất lượng</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="l4-stat-box" @click="triggerBurst($event)">
                            <div class="l4-stat-val text-purple">{{ partnersCount.toLocaleString('vi-VN') }}+</div>
                            <div class="l4-stat-lbl">Đại Lý & Website Con</div>
                            <div class="fs-12 text-secondary mt-1">Kết nối API mượt mà 99.9%</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- How it works -->
        <section id="how" class="l4-section l4-section-alt">
            <div class="l4-container">
                <div class="text-center max-w-650 mx-auto mb-5">
                    <span class="l4-tag">QUY TRÌNH 4 BƯỚC</span>
                    <h2 class="l4-section-h2">Đơn Giản. Nhanh Chóng Dưới 5 Phút</h2>
                    <p class="text-secondary fs-15">Bắt đầu tăng trưởng mạng xã hội chỉ với vài thao tác dễ dàng.</p>
                </div>

                <div class="row g-4">
                    <div v-for="s in steps" :key="s.num" class="col-md-6 col-lg-3">
                        <div class="l4-step-card h-100">
                            <div class="l4-step-num">{{ s.num }}</div>
                            <h4 class="fs-16 fw-bold text-white mb-2">{{ s.title }}</h4>
                            <p class="text-secondary fs-13 mb-0" style="line-height: 1.6;">{{ s.desc }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ -->
        <LandingFaqSection theme="amber" :is-logged-in="isLoggedIn" />

        <!-- Footer -->
        <footer class="l4-footer">
            <div class="l4-container">
                <div class="row gy-4 mb-5">
                    <div class="col-lg-5">
                        <Link href="/" class="l4-brand text-decoration-none d-flex align-items-center gap-2 mb-3">
                            <img v-if="site?.logo" :src="site.logo" alt="Logo" class="l4-logo" />
                            <span v-else class="l4-brand-name">{{ siteTitle }}</span>
                        </Link>
                        <p class="text-secondary fs-14 max-w-400" style="line-height: 1.7;">
                            Nền tảng cung cấp dịch vụ mạng xã hội chuyên nghiệp hàng đầu. Cam kết tốc độ, bảo mật và chiết khấu đại lý tốt nhất.
                        </p>
                    </div>

                    <div class="col-sm-6 col-lg-3 offset-lg-1">
                        <h5 class="fs-15 fw-bold text-white mb-3">Liên Kết Nhanh</h5>
                        <ul class="list-unstyled d-flex flex-column gap-2 fs-14">
                            <li><Link href="/auth/login" class="text-secondary text-decoration-none hover-white">Đăng nhập</Link></li>
                            <li><Link href="/auth/register" class="text-secondary text-decoration-none hover-white">Đăng ký tài khoản</Link></li>
                            <li><a href="#services" class="text-secondary text-decoration-none hover-white" @click.prevent="scrollTo('services')">Bảng giá dịch vụ</a></li>
                            <li><a href="#faq" class="text-secondary text-decoration-none hover-white" @click.prevent="scrollTo('faq')">Câu hỏi thường gặp</a></li>
                        </ul>
                    </div>

                    <div class="col-sm-6 col-lg-3">
                        <h5 class="fs-15 fw-bold text-white mb-3">Hỗ Trợ & Bảo Mật</h5>
                        <div class="d-flex flex-column gap-2 text-secondary fs-13">
                            <div><i class="ti ti-check text-cyan me-1"></i> Tự động 24/7/365</div>
                            <div><i class="ti ti-check text-cyan me-1"></i> Bảo mật 2FA & SSL 256-bit</div>
                            <div><i class="ti ti-check text-cyan me-1"></i> Hỗ trợ gửi Ticket trực tuyến</div>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-top border-dark text-center text-secondary fs-13">
                    Copyright © {{ new Date().getFullYear() }} <strong>{{ host || siteTitle }}</strong>. All rights reserved.
                </div>
            </div>
        </footer>
    </div>
</template>

<style>
.l4-wrap {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    background: #030712;
    color: #f3f4f6;
    min-height: 100vh;
    overflow-x: hidden;
}
.l4-container {
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}
.l4-header {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 76px;
    z-index: 100;
    background: rgba(3, 7, 18, 0.7);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    transition: all 0.25s ease;
}
.l4-header-scrolled {
    background: rgba(3, 7, 18, 0.92);
    border-bottom-color: rgba(59, 130, 246, 0.2);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
}
.l4-logo {
    max-height: 38px;
    width: auto;
}
.l4-brand-name {
    font-size: 20px;
    font-weight: 800;
    background: linear-gradient(135deg, #60a5fa, #38bdf8);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
.l4-nav-link {
    font-size: 14.5px;
    font-weight: 500;
    color: #94a3b8;
    text-decoration: none;
    transition: color 0.2s ease;
}
.l4-nav-link:hover {
    color: #ffffff;
}
.l4-btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 20px;
    border-radius: 999px;
    background: linear-gradient(135deg, #2563eb, #0284c7);
    color: #ffffff;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    box-shadow: 0 0 20px rgba(37, 99, 235, 0.4);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.l4-btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 0 28px rgba(37, 99, 235, 0.6);
    color: #fff;
}
.l4-btn-ghost {
    font-size: 14px;
    font-weight: 600;
    color: #cbd5e1;
    text-decoration: none;
    padding: 8px 16px;
    transition: color 0.2s ease;
}
.l4-btn-ghost:hover {
    color: #ffffff;
}
.l4-hero {
    background: radial-gradient(circle at 50% 20%, rgba(37, 99, 235, 0.18) 0%, rgba(3, 7, 18, 0) 65%);
}
.l4-hero-pill {
    padding: 6px 16px;
    border-radius: 999px;
    background: rgba(37, 99, 235, 0.12);
    border: 1px solid rgba(59, 130, 246, 0.3);
    font-size: 12.5px;
    font-weight: 700;
    letter-spacing: 0.5px;
    color: #93c5fd;
}
.l4-glow-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #38bdf8;
    box-shadow: 0 0 8px #38bdf8;
}
.l4-hero-h1 {
    font-size: 48px;
    font-weight: 900;
    line-height: 1.2;
    letter-spacing: -1px;
    color: #ffffff;
    margin: 18px 0;
}
@media (max-width: 768px) {
    .l4-hero-h1 { font-size: 32px; }
}
.l4-text-glow {
    background: linear-gradient(135deg, #60a5fa 0%, #38bdf8 50%, #c084fc 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
.l4-hero-desc {
    font-size: 17px;
    color: #94a3b8;
    line-height: 1.7;
    margin-bottom: 24px;
}
.l4-btn-glow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 13px 28px;
    border-radius: 999px;
    background: linear-gradient(135deg, #2563eb, #06b6d4);
    color: #ffffff;
    font-size: 15px;
    font-weight: 700;
    text-decoration: none;
    box-shadow: 0 0 28px rgba(6, 182, 212, 0.4);
    transition: transform 0.2s ease;
}
.l4-btn-glow:hover {
    transform: translateY(-2px);
    box-shadow: 0 0 36px rgba(6, 182, 212, 0.6);
    color: #fff;
}
.l4-btn-outline {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 13px 26px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.15);
    color: #ffffff;
    font-size: 15px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s ease;
}
.l4-btn-outline:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: rgba(255, 255, 255, 0.3);
    color: #fff;
}
.l4-section {
    padding: 90px 0;
}
.l4-section-alt {
    background: #070d1d;
    border-top: 1px solid rgba(255, 255, 255, 0.04);
    border-bottom: 1px solid rgba(255, 255, 255, 0.04);
}
.l4-tag {
    display: inline-block;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1px;
    color: #38bdf8;
    background: rgba(14, 165, 233, 0.1);
    border: 1px solid rgba(14, 165, 233, 0.2);
    padding: 4px 12px;
    border-radius: 999px;
    margin-bottom: 12px;
}
.l4-section-h2 {
    font-size: 34px;
    font-weight: 800;
    letter-spacing: -0.5px;
    color: #ffffff;
    margin-bottom: 12px;
}
.l4-card {
    background: rgba(15, 23, 42, 0.6);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px;
    padding: 26px;
    transition: all 0.25s ease;
}
.l4-card:hover {
    transform: translateY(-4px);
    border-color: rgba(56, 189, 248, 0.35);
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.4);
}
.l4-platform-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.05);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}
.l4-badge-auto {
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 999px;
    background: rgba(34, 197, 94, 0.12);
    color: #4ade80;
    border: 1px solid rgba(34, 197, 94, 0.25);
}
.l4-card-btn {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-top: 14px;
    border-top: 1px solid rgba(255, 255, 255, 0.06);
    color: #38bdf8;
    font-size: 13.5px;
    font-weight: 700;
    text-decoration: none;
}
.l4-who-icon {
    font-size: 32px;
}
.l4-stat-box {
    background: rgba(15, 23, 42, 0.7);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px;
    padding: 36px 20px;
    cursor: pointer;
    transition: all 0.25s ease;
}
.l4-stat-box:hover {
    transform: translateY(-4px);
    border-color: rgba(56, 189, 248, 0.4);
    box-shadow: 0 16px 36px rgba(6, 182, 212, 0.15);
}
.l4-stat-val {
    font-size: 42px;
    font-weight: 900;
    line-height: 1;
    margin-bottom: 8px;
}
.l4-stat-lbl {
    font-size: 15px;
    font-weight: 700;
    color: #ffffff;
}
.text-cyan { color: #38bdf8; }
.text-glow-blue { color: #60a5fa; }
.text-purple { color: #c084fc; }
.l4-step-card {
    background: rgba(15, 23, 42, 0.5);
    border: 1px solid rgba(255, 255, 255, 0.07);
    border-radius: 18px;
    padding: 24px;
    position: relative;
}
.l4-step-num {
    font-size: 28px;
    font-weight: 900;
    color: rgba(56, 189, 248, 0.35);
    margin-bottom: 8px;
}
.l4-footer {
    padding: 70px 0 30px;
    background: #02040a;
    border-top: 1px solid rgba(255, 255, 255, 0.06);
}
.hover-white:hover { color: #ffffff !important; }
.max-w-850 { max-width: 850px; }
.max-w-650 { max-width: 650px; }
.max-w-400 { max-width: 400px; }
.l4-toggle-btn {
    background: none;
    border: none;
    color: #ffffff;
    font-size: 24px;
    cursor: pointer;
}
.l4-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.7);
    z-index: 198;
}
.l4-drawer {
    position: fixed;
    top: 0;
    right: -280px;
    bottom: 0;
    width: 280px;
    background: #0b1120;
    border-left: 1px solid rgba(255, 255, 255, 0.1);
    z-index: 199;
    transition: right 0.25s ease;
    display: flex;
    flex-direction: column;
}
.l4-drawer.open { right: 0; }
.l4-drawer-link {
    color: #cbd5e1;
    font-size: 15px;
    font-weight: 600;
    padding: 8px 12px;
    border-radius: 8px;
    text-decoration: none;
}
.l4-drawer-link:hover {
    background: rgba(255, 255, 255, 0.05);
    color: #fff;
}
</style>
