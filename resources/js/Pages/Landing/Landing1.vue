<script setup>
import { ref, reactive, computed, onMounted, onUnmounted, watch } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import LandingFaqSection from './LandingFaqSection.vue';
import LandingAmbientEffects from './LandingAmbientEffects.vue';
import HeroSocialFloating from './HeroSocialFloating.vue';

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
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));
const siteTitle = computed(() => props.site?.title || props.site?.site_name || props.host || 'Hệ thống dịch vụ MXH');
const logoUrl = computed(() => props.site?.logo || '');

const menuOpen = ref(false);
const scrolled = ref(false);
const statsVisible = ref(false);
const servicesVisible = ref(false);
const activeFeature = ref(0);
const selectedPlatform = ref(null);
const statPulse = ref({ 0: 0, 1: 0, 2: 0 });
const bursts = ref([]);

const reviews = ref([
    {
        id: 1,
        name: 'Nguyễn Minh Quân',
        role: 'Chủ Shop Thời Trang',
        avatar: 'MQ',
        avatarBg: 'linear-gradient(135deg, #2563eb, #4f46e5)',
        platform: 'Facebook',
        rating: 5,
        date: '2 ngày trước',
        content: 'Mình dùng buff like và mắt livestream bên này hơn 1 năm rồi. Lên đơn cực nhanh, nạp tiền QR tự động chưa tới 10 giây là có số dư, rất ổn định.',
        likes: 42,
        liked: false,
    },
    {
        id: 2,
        name: 'Trần Thảo Vy',
        role: 'KOC / Content Creator',
        avatar: 'TV',
        avatarBg: 'linear-gradient(135deg, #ec4899, #f43f5e)',
        platform: 'TikTok',
        rating: 5,
        date: '5 ngày trước',
        content: 'Dịch vụ tăng view và follow TikTok giá rất mềm so với các bên khác. Có bảo hành rõ ràng, giao diện đặt đơn trên điện thoại mượt lắm.',
        likes: 36,
        liked: false,
    },
    {
        id: 3,
        name: 'Lê Hoàng Nam',
        role: 'Đại lý Website Con',
        avatar: 'HN',
        avatarBg: 'linear-gradient(135deg, #10b981, #059669)',
        platform: 'Đại lý API',
        rating: 5,
        date: '1 tuần trước',
        content: 'Mình tạo site con và đấu API v2 chạy tự động hoàn toàn. Chiết khấu đại lý tốt, có nút cập nhật tiến độ và bảo hành cho khách cực tiện.',
        likes: 58,
        liked: false,
    },
    {
        id: 4,
        name: 'Phạm Khánh Linh',
        role: 'Kinh doanh Mỹ Phẩm',
        avatar: 'KL',
        avatarBg: 'linear-gradient(135deg, #f59e0b, #ea580c)',
        platform: 'Instagram',
        rating: 5,
        date: '2 tuần trước',
        content: 'Mình thường xuyên mua follow Instagram và like Reels. Tài khoản lên đều, tự nhiên, nhân viên hỗ trợ ticket trả lời rất nhiệt tình.',
        likes: 29,
        liked: false,
    },
    {
        id: 5,
        name: 'Đặng Quốc Bảo',
        role: 'Quản trị Cộng Đồng',
        avatar: 'QB',
        avatarBg: 'linear-gradient(135deg, #0ea5e9, #0284c7)',
        platform: 'Telegram',
        rating: 5,
        date: '3 tuần trước',
        content: 'Kéo member channel Telegram và auto view bài mới chuẩn giờ. Bảo mật tốt, có 2FA nên nạp số dư lớn vẫn rất yên tâm.',
        likes: 31,
        liked: false,
    },
    {
        id: 6,
        name: 'Vũ Anh Tuấn',
        role: 'Agency Marketing',
        avatar: 'AT',
        avatarBg: 'linear-gradient(135deg, #8b5cf6, #6d28d9)',
        platform: 'YouTube',
        rating: 5,
        date: '1 tháng trước',
        content: 'Bên mình chạy nhiều dự án YouTube và Shopee cho khách. Hệ thống báo tiến độ minh bạch, hoàn tiền nhanh nếu đơn bị lỗi.',
        likes: 47,
        liked: false,
    },
]);

const showReviewModal = ref(false);
const reviewHoverStar = ref(0);
const newReview = reactive({ name: '', platform: 'Facebook', rating: 5, content: '' });
const reviewSuccessToast = ref(false);

const handleToggleReviewLike = (e, reviewId) => {
    e.stopPropagation();
    triggerRipple(e, 'rgba(37, 99, 235, 0.22)');
    reviews.value = reviews.value.map((r) =>
        r.id === reviewId
            ? { ...r, liked: !r.liked, likes: r.liked ? r.likes - 1 : r.likes + 1 }
            : r
    );
};

const handleSubmitReview = (e) => {
    e.preventDefault();
    const trimmedName = newReview.name.trim();
    const trimmedContent = newReview.content.trim();
    if (!trimmedName || !trimmedContent) return;

    const words = trimmedName.split(/\s+/);
    const initials = (
        words.length >= 2
            ? words[words.length - 2][0] + words[words.length - 1][0]
            : trimmedName.slice(0, 2)
    ).toUpperCase();

    const created = {
        id: Date.now(),
        name: trimmedName,
        role: 'Khách hàng mới',
        avatar: initials,
        avatarBg: 'linear-gradient(135deg, #2563eb, #06b6d4)',
        platform: newReview.platform,
        rating: newReview.rating,
        date: 'Vừa xong',
        content: trimmedContent,
        likes: 1,
        liked: true,
    };

    reviews.value = [created, ...reviews.value];
    newReview.name = '';
    newReview.platform = 'Facebook';
    newReview.rating = 5;
    newReview.content = '';
    showReviewModal.value = false;
    reviewSuccessToast.value = true;
    setTimeout(() => {
        reviewSuccessToast.value = false;
    }, 3200);
};

const avgRating = computed(() => {
    if (!reviews.value.length) return '5.0';
    const sum = reviews.value.reduce((acc, r) => acc + Number(r.rating || 5), 0);
    return (sum / reviews.value.length).toFixed(1);
});

const statsRef = ref(null);
const servicesRef = ref(null);

function useCountUp(targetNumber, duration = 1600, visibleRef, pulseKey) {
    const count = ref(0);
    let rafId = null;

    const run = () => {
        let startTime = null;
        if (rafId) cancelAnimationFrame(rafId);
        const animate = (timestamp) => {
            if (!startTime) startTime = timestamp;
            const progress = Math.min((timestamp - startTime) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            count.value = Math.floor(eased * targetNumber.value);
            if (progress < 1) {
                rafId = requestAnimationFrame(animate);
            } else {
                count.value = targetNumber.value;
            }
        };
        rafId = requestAnimationFrame(animate);
    };

    watch(
        [visibleRef, () => statPulse.value[pulseKey]],
        ([v]) => {
            if (v) run();
        },
        { immediate: true }
    );

    return count;
}

const ordersTarget = computed(() => Number(props.stats?.orders) || 109168);
const usersTarget = computed(() => Number(props.stats?.users) || 4339);
const partnersTarget = computed(() => Number(props.stats?.partners) || 168);

const ordersCount = useCountUp(ordersTarget, 1600, statsVisible, 0);
const usersCount = useCountUp(usersTarget, 1400, statsVisible, 1);
const partnersCount = useCountUp(partnersTarget, 1200, statsVisible, 2);

const triggerRipple = (e, rippleColor = 'rgba(37, 99, 235, 0.22)') => {
    const target = e.currentTarget;
    if (!target) return;
    const rect = target.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height) * 1.4;
    const x = e.clientX - rect.left - size / 2;
    const y = e.clientY - rect.top - size / 2;

    const ripple = document.createElement('span');
    ripple.className = 'l1-ripple-wave';
    ripple.style.width = `${size}px`;
    ripple.style.height = `${size}px`;
    ripple.style.left = `${x}px`;
    ripple.style.top = `${y}px`;
    ripple.style.background = rippleColor;

    target.appendChild(ripple);
    setTimeout(() => ripple.remove(), 650);
};

const triggerSparkleBurst = (e, idx) => {
    triggerRipple(e, 'rgba(37, 99, 235, 0.25)');
    statPulse.value[idx] = (statPulse.value[idx] || 0) + 1;

    const id = Date.now() + Math.random();
    bursts.value.push({ id, x: e.clientX, y: e.clientY });
    setTimeout(() => {
        bursts.value = bursts.value.filter((b) => b.id !== id);
    }, 750);
};

const scrollToSection = (id) => {
    menuOpen.value = false;
    const el = document.getElementById(id);
    if (el) {
        el.scrollIntoView({ behavior: 'smooth' });
    }
};

const platforms = [
    {
        name: 'Facebook',
        desc: 'Tăng Like, Follow, Share, Comment, Mắt Live',
        icon: 'ti ti-brand-facebook',
        color: '#1877f2',
        bg: '#eff6ff',
        highlights: ['Tăng Follow cá nhân / Fanpage siêu tốc', 'Tăng Like bài viết, cảm xúc đa dạng', 'Tăng Mắt Livestream ổn định & Buff Comment'],
    },
    {
        name: 'TikTok',
        desc: 'Tăng Tym, Follow, View Video, Mắt Live TikTok',
        icon: 'ti ti-brand-tiktok',
        color: '#0f172a',
        bg: '#f1f5f9',
        highlights: ['Tăng View TikTok lên xu hướng nhanh chóng', 'Tăng Follow mở khóa Livestream & TikTok Shop', 'Tăng Tym, Share & Bình luận tự nhiên'],
    },
    {
        name: 'Instagram',
        desc: 'Tăng Follow, Like bài viết, View Story/Reels',
        icon: 'ti ti-brand-instagram',
        color: '#e1306c',
        bg: '#fdf2f8',
        highlights: ['Tăng Follow thật/quốc tế có bảo hành', 'Tăng Like ảnh & View Reels tự động', 'Tăng tương tác Story & Comment'],
    },
    {
        name: 'YouTube',
        desc: 'Tăng Subscribe, View giờ xem, Like bình luận',
        icon: 'ti ti-brand-youtube',
        color: '#ff0000',
        bg: '#fef2f2',
        highlights: ['Tăng Subscribe kênh an toàn, ổn định', 'Tăng 4000 giờ xem hỗ trợ bật kiếm tiền', 'Tăng View & Like video đề xuất'],
    },
    {
        name: 'Telegram',
        desc: 'Tăng Member Group/Channel, View bài viết',
        icon: 'ti ti-brand-telegram',
        color: '#0088cc',
        bg: '#f0f9ff',
        highlights: ['Tăng Member Channel/Group tốc độ cao', 'Tăng View & Reaction bài đăng tự động', 'Hỗ trợ VIP auto view bài mới'],
    },
    {
        name: 'Shopee & Khác',
        desc: 'Tăng Follow Shop, Yêu thích sản phẩm đa kênh',
        icon: 'ti ti-shopping-bag',
        color: '#ee4d2d',
        bg: '#fff7ed',
        highlights: ['Tăng Follow gian hàng Shopee uy tín', 'Tăng Tim sản phẩm & Lượt xem Livestream', 'Hỗ trợ thêm X (Twitter), Threads, Discord'],
    },
];

const features = [
    {
        icon: 'ti ti-bolt',
        title: 'Tự động hóa 24/7',
        desc: 'Hệ thống nạp tiền và xử lý đơn hàng hoàn toàn tự động chỉ sau vài giây.',
        extra: 'Nạp ngân hàng QR / USDT tự động cộng tiền trong 5-30 giây, lên đơn ngay lập tức kể cả ban đêm.',
    },
    {
        icon: 'ti ti-shield-lock',
        title: 'Bảo mật tuyệt đối',
        desc: 'Không yêu cầu mật khẩu tài khoản MXH, bảo vệ dữ liệu chuẩn bảo mật cao.',
        extra: 'Chỉ cần dán Link/UID công khai. Hỗ trợ bảo mật 2FA Google Authenticator và mã hóa dữ liệu chuẩn OWASP.',
    },
    {
        icon: 'ti ti-coin',
        title: 'Chi phí tối ưu nhất',
        desc: 'Bảng giá gốc cạnh tranh cho cả khách lẻ, cộng tác viên và đại lý.',
        extra: 'Hệ thống tự động nâng cấp bậc chiết khấu (CTV, Đại lý, Nhà phân phối) khi đạt mốc tổng nạp.',
    },
    {
        icon: 'ti ti-headset',
        title: 'Hỗ trợ tận tâm',
        desc: 'Đội ngũ kỹ thuật hỗ trợ xử lý đơn hàng và bảo hành nhanh chóng.',
        extra: 'Tích hợp nút cập nhật tiến độ, bảo hành & hủy đơn trực tiếp trên lịch sử đơn hàng 1 chạm.',
    },
];

const statItems = computed(() => [
    { value: ordersCount.value, label: 'Đơn Hàng', icon: 'ti ti-shopping-cart-check', color: '#2563eb' },
    { value: usersCount.value, label: 'Khách Hàng', icon: 'ti ti-users', color: '#7c3aed' },
    { value: partnersCount.value, label: 'Đối Tác', icon: 'ti ti-building-store', color: '#059669' },
]);

let onScroll = null;
let obs1 = null;
let obs2 = null;

onMounted(() => {
    onScroll = () => {
        scrolled.value = window.scrollY > 40;
    };
    window.addEventListener('scroll', onScroll, { passive: true });

    obs1 = new IntersectionObserver(
        ([entry]) => {
            if (entry.isIntersecting) {
                statsVisible.value = true;
                obs1.disconnect();
            }
        },
        { threshold: 0.15 }
    );
    if (statsRef.value) obs1.observe(statsRef.value);

    obs2 = new IntersectionObserver(
        ([entry]) => {
            if (entry.isIntersecting) {
                servicesVisible.value = true;
                obs2.disconnect();
            }
        },
        { threshold: 0.1 }
    );
    if (servicesRef.value) obs2.observe(servicesRef.value);
});

onUnmounted(() => {
    if (onScroll) window.removeEventListener('scroll', onScroll);
    if (obs1) obs1.disconnect();
    if (obs2) obs2.disconnect();
});
</script>

<template>
    <div id="top" class="l1-wrapper">
        <Head :title="`${host || siteTitle} | Hệ thống dịch vụ Mạng Xã Hội đa kênh`" />

        <!-- Sparkle Particle Bursts -->
        <div
            v-for="burst in bursts"
            :key="burst.id"
            class="l1-sparkle-container"
            :style="{ left: burst.x + 'px', top: burst.y + 'px' }"
        >
            <span
                v-for="(p, i) in [
                    { tx: '-38px', ty: '-34px', c: '#2563eb' },
                    { tx: '38px', ty: '-34px', c: '#f97316' },
                    { tx: '-44px', ty: '14px', c: '#10b981' },
                    { tx: '44px', ty: '18px', c: '#7c3aed' },
                    { tx: '0px', ty: '-48px', c: '#ef4444' },
                    { tx: '18px', ty: '36px', c: '#06b6d4' },
                    { tx: '-20px', ty: '34px', c: '#eab308' },
                ]"
                :key="i"
                class="l1-sparkle-dot"
                :style="{ '--tx': p.tx, '--ty': p.ty, background: p.c }"
            />
        </div>

        <!-- Header -->
        <header :class="['l1-header', { scrolled: scrolled }]">
            <div class="l1-container l1-header-inner">
                <Link :href="isLoggedIn ? '/client/statistics' : '/auth/login'" class="l1-brand">
                    <img v-if="logoUrl" :src="logoUrl" :alt="siteTitle" />
                    <span v-else>{{ siteTitle }}</span>
                </Link>

                <nav class="l1-nav">
                    <button type="button" @click="scrollToSection('home')" class="l1-nav-link">
                        Trang Chủ
                    </button>
                    <button type="button" @click="scrollToSection('services')" class="l1-nav-link">
                        Dịch vụ
                    </button>
                    <button type="button" @click="scrollToSection('about')" class="l1-nav-link">
                        Về chúng tôi
                    </button>
                    <button type="button" @click="scrollToSection('reviews')" class="l1-nav-link">
                        Đánh giá
                    </button>
                    <button type="button" @click="scrollToSection('faq')" class="l1-nav-link">
                        FAQ
                    </button>
                </nav>

                <div class="l1-nav-actions">
                    <template v-if="isLoggedIn">
                        <Link href="/client/statistics" class="l1-btn-solid l1-ripple-host" @click="triggerRipple($event, 'rgba(255,255,255,0.35)')">
                            <i class="ti ti-layout-dashboard me-1"></i> Vào hệ thống
                        </Link>
                    </template>
                    <template v-else>
                        <Link href="/auth/login" class="l1-btn-outline l1-ripple-host" @click="triggerRipple($event, 'rgba(255,255,255,0.25)')">
                            Đăng nhập
                        </Link>
                        <Link href="/auth/register" class="l1-btn-solid l1-ripple-host" @click="triggerRipple($event, 'rgba(255,255,255,0.35)')">
                            Đăng ký ngay
                        </Link>
                    </template>
                </div>

                <button
                    type="button"
                    class="l1-mobile-btn"
                    aria-label="Mở menu"
                    @click="menuOpen = true"
                >
                    <i class="ti ti-menu-2"></i>
                </button>
            </div>
        </header>

        <!-- Mobile Drawer -->
        <template v-if="menuOpen">
            <div class="l1-drawer-backdrop" @click="menuOpen = false"></div>
            <div class="l1-drawer">
                <div class="d-flex justify-content-between align-items-center pb-3 border-bottom">
                    <span class="fw-bold fs-18 text-primary">{{ siteTitle }}</span>
                    <button
                        type="button"
                        class="btn btn-sm btn-light"
                        @click="menuOpen = false"
                    >
                        <i class="ti ti-x fs-18"></i>
                    </button>
                </div>
                <button type="button" @click="scrollToSection('home')" class="btn btn-light text-start fw-medium">
                    Trang Chủ
                </button>
                <button type="button" @click="scrollToSection('services')" class="btn btn-light text-start fw-medium">
                    Dịch vụ
                </button>
                <button type="button" @click="scrollToSection('about')" class="btn btn-light text-start fw-medium">
                    Về chúng tôi
                </button>
                <button type="button" @click="scrollToSection('reviews')" class="btn btn-light text-start fw-medium">
                    Đánh giá
                </button>
                <hr class="my-1" />
                <template v-if="isLoggedIn">
                    <Link href="/client/statistics" class="l1-btn-solid text-center">
                        Vào hệ thống
                    </Link>
                </template>
                <template v-else>
                    <Link href="/auth/login" class="btn btn-outline-primary fw-semibold">
                        Đăng nhập
                    </Link>
                    <Link href="/auth/register" class="l1-btn-solid text-center">
                        Đăng ký tài khoản
                    </Link>
                </template>
            </div>
        </template>

        <!-- Hero Section -->
        <section class="l1-hero" id="home">
            <HeroSocialFloating />
            <div class="l1-container l1-hero-grid">
                <div>
                    <div class="l1-hero-badge">
                        <i class="ti ti-sparkles"></i>
                        <span>{{ site?.landing_hero_badge || 'Nền tảng SMM tự động 24/7 hàng đầu Việt Nam' }}</span>
                    </div>
                    <h1 class="l1-hero-title">
                        {{ site?.landing_hero_title || 'Website cung cấp dịch vụ mạng xã hội đa kênh' }}
                    </h1>
                    <p class="l1-hero-text">
                        {{ site?.landing_hero_subtitle || 'Hệ thống chuyên cung cấp các tương tác Mạng xã hội như Facebook, Instagram, TikTok, YouTube, Telegram... với tốc độ nhanh, ổn định và chi phí tối ưu nhất.' }}
                    </p>
                    <div class="l1-hero-cta">
                        <Link
                            :href="isLoggedIn ? '/client/statistics' : '/auth/login'"
                            class="l1-cta-primary l1-ripple-host"
                            @click="triggerRipple($event, 'rgba(255,255,255,0.4)')"
                        >
                            <i class="ti ti-rocket"></i>
                            <span>{{ isLoggedIn ? 'Vào bảng điều khiển' : 'Bắt đầu ngay' }}</span>
                        </Link>
                        <Link
                            v-if="!isLoggedIn"
                            href="/auth/register"
                            class="l1-cta-secondary l1-ripple-host"
                            @click="triggerRipple($event, 'rgba(255,255,255,0.3)')"
                        >
                            <i class="ti ti-user-plus"></i>
                            <span>Tạo tài khoản miễn phí</span>
                        </Link>
                    </div>
                </div>

                <div class="l1-hero-visual">
                    <img
                        :src="'/assets/images/1234.png'"
                        alt="hero-banner"
                        width="694"
                        height="529"
                        style="width: 100%; height: auto; display: block;"
                    />
                </div>
            </div>

            <!-- Bottom SVG Wave -->
            <div class="l1-wave">
                <svg viewBox="0 0 1440 90" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none" style="width: 100%; height: 64px;">
                    <path d="M0 32C240 84 480 96 720 64C960 32 1200 4 1440 42V90H0V32Z" fill="#ffffff" />
                </svg>
            </div>
        </section>

        <!-- Services Section -->
        <section class="l1-section" id="services" ref="servicesRef">
            <div class="l1-container">
                <div class="l1-section-head">
                    <h2 class="l1-section-title l1-underline l1-underline-center">
                        Hệ Sinh Thái Dịch Vụ Đa Nền Tảng
                    </h2>
                    <p class="l1-section-sub">
                        Bấm vào từng nền tảng để xem chi tiết các gói dịch vụ tăng tương tác nổi bật.
                    </p>
                </div>

                <div class="l1-platforms-grid">
                    <div
                        v-for="(p, i) in platforms"
                        :key="i"
                        :class="['l1-platform-card l1-ripple-host', { revealed: servicesVisible }]"
                        :style="{
                            '--brand-color': p.color,
                            transitionDelay: servicesVisible ? `${i * 60}ms` : '0ms',
                        }"
                        @click="triggerRipple($event, `${p.color}28`); setTimeout(() => selectedPlatform = p, 120);"
                    >
                        <div class="l1-platform-icon" :style="{ background: p.bg, color: p.color }">
                            <i :class="p.icon"></i>
                        </div>
                        <h3>
                            <span>{{ p.name }}</span>
                            <i class="ti ti-arrow-right l1-platform-arrow"></i>
                        </h3>
                        <p>{{ p.desc }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- About & Stats Section -->
        <section class="l1-section l1-section-alt" id="about" ref="statsRef">
            <div class="l1-container">
                <div class="l1-about-grid">
                    <div class="l1-hero-visual">
                        <img
                            :src="'/assets/images/icon.svg'"
                            alt="about banner"
                            width="700"
                            height="532"
                            loading="lazy"
                            style="width: 100%; height: auto; display: block;"
                        />
                    </div>

                    <div>
                        <h2 class="l1-section-title l1-underline" style="margin-bottom: 22px;">
                            Vì Sao Nên Chọn Dịch Vụ Của Chúng Tôi ?
                        </h2>
                        <p class="l1-about-text">
                            Chúng tôi tự hào là một trong những hệ thống cung cấp dịch vụ về nền tảng mạng xã hội Online hàng đầu Việt Nam. Chúng tôi luôn là đối tác lớn mạnh của Cá nhân, Kinh doanh online, Công ty, Ca sĩ, Doanh nghiệp.
                        </p>
                        <p class="l1-about-text">
                            Với đội ngũ nhân viên chuyên nghiệp, chúng tôi cam kết sẽ đem lại cho Quý Khách những dịch vụ chất lượng đáp ứng đầy đủ nhu cầu của khách hàng khi kinh doanh phát triển trên internet.
                        </p>

                        <div class="l1-stats-grid">
                            <div
                                v-for="(st, idx) in statItems"
                                :key="idx"
                                class="l1-stat-card l1-ripple-host"
                                :style="{ '--stat-color': st.color }"
                                title="Bấm để xem hiệu ứng"
                                @click="triggerSparkleBurst($event, idx)"
                            >
                                <p class="l1-stat-num">{{ st.value.toLocaleString('en-US') }}+</p>
                                <p class="l1-stat-label">{{ st.label }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="l1-features-grid">
                    <div
                        v-for="(f, i) in features"
                        :key="i"
                        :class="['l1-feature-card l1-ripple-host', { active: activeFeature === i }]"
                        @click="triggerRipple($event, 'rgba(37, 99, 235, 0.2)'); activeFeature = (activeFeature === i ? -1 : i);"
                    >
                        <div class="l1-feature-icon">
                            <i :class="f.icon"></i>
                        </div>
                        <h4>
                            <span>{{ f.title }}</span>
                            <i
                                :class="['ti', activeFeature === i ? 'ti-circle-check-filled text-primary' : 'ti-chevron-down text-muted']"
                                style="font-size: 16px; transition: transform 0.25s;"
                            ></i>
                        </h4>
                        <p>{{ f.desc }}</p>
                        <div v-if="activeFeature === i" class="l1-feature-extra">
                            {{ f.extra }}
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Interactive Platform Modal -->
        <div v-if="selectedPlatform" class="l1-modal-backdrop" @click="selectedPlatform = null">
            <div class="l1-modal-box" @click.stop>
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <div
                            :style="{
                                width: '48px',
                                height: '48px',
                                borderRadius: '12px',
                                background: selectedPlatform.bg,
                                color: selectedPlatform.color,
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                fontSize: '24px',
                            }"
                        >
                            <i :class="selectedPlatform.icon"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-bold" style="font-size: 20px; color: #0f172a;">
                                Dịch vụ {{ selectedPlatform.name }}
                            </h4>
                            <span style="font-size: 13px; color: #64748b;">Tự động 24/7 • Giá gốc</span>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="btn btn-sm btn-light rounded-circle"
                        style="width: 32px; height: 32px;"
                        @click="selectedPlatform = null"
                    >
                        <i class="ti ti-x"></i>
                    </button>
                </div>

                <div class="d-flex flex-column gap-2 my-3">
                    <div
                        v-for="(h, idx) in selectedPlatform.highlights"
                        :key="idx"
                        style="background: #f8fafc; border: 1px solid #e2e8f0; borderRadius: 10px; padding: 10px 14px; font-size: 14px; color: #334155; display: flex; align-items: center; gap: 10px;"
                    >
                        <i class="ti ti-circle-check-filled" :style="{ color: selectedPlatform.color, fontSize: '18px' }"></i>
                        <span>{{ h }}</span>
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <Link
                        :href="isLoggedIn ? '/client/statistics' : '/auth/login'"
                        class="l1-cta-primary l1-ripple-host w-100 justify-content-center"
                        style="padding: 11px 18px; font-size: 14.5px;"
                        @click="triggerRipple($event, 'rgba(255,255,255,0.35)')"
                    >
                        <span>{{ isLoggedIn ? 'Đặt đơn ngay' : 'Đăng nhập để sử dụng' }}</span>
                        <i class="ti ti-arrow-right"></i>
                    </Link>
                </div>
            </div>
        </div>

        <!-- Customer Reviews Section -->
        <section class="l1-section" id="reviews">
            <div class="l1-container">
                <div class="l1-section-head">
                    <h2 class="l1-section-title l1-underline l1-underline-center">
                        Đánh Giá Từ Khách Hàng
                    </h2>
                    <p class="l1-section-sub">
                        Hàng nghìn khách hàng, shop online và đại lý tin tưởng sử dụng hệ thống mỗi ngày.
                    </p>
                </div>

                <!-- Summary Rating Banner -->
                <div class="l1-rating-banner">
                    <div class="l1-rating-score-wrap">
                        <div class="l1-rating-big">{{ avgRating }}</div>
                        <div>
                            <div class="l1-stars-row">
                                <i v-for="s in [1, 2, 3, 4, 5]" :key="s" class="ti ti-star-filled"></i>
                            </div>
                            <div style="font-size: 13.5px; color: #475569; margin-top: 4px; font-weight: 600;">
                                Dựa trên {{ (2480 + reviews.length).toLocaleString('en-US') }}+ đánh giá xác thực
                            </div>
                        </div>
                    </div>

                    <div class="l1-rating-pills">
                        <span class="l1-rating-pill">
                            <i class="ti ti-bolt text-primary"></i>
                            <span>Tốc độ 4.9</span>
                            <i class="ti ti-star-filled" style="color: #f59e0b; font-size: 13px;"></i>
                        </span>
                        <span class="l1-rating-pill">
                            <i class="ti ti-coin text-success"></i>
                            <span>Giá cả 5.0</span>
                            <i class="ti ti-star-filled" style="color: #f59e0b; font-size: 13px;"></i>
                        </span>
                        <span class="l1-rating-pill">
                            <i class="ti ti-headset text-warning"></i>
                            <span>Hỗ trợ 4.9</span>
                            <i class="ti ti-star-filled" style="color: #f59e0b; font-size: 13px;"></i>
                        </span>
                    </div>

                    <button
                        type="button"
                        class="l1-btn-solid l1-ripple-host border-0"
                        style="cursor: pointer;"
                        @click="triggerRipple($event, 'rgba(255,255,255,0.35)'); showReviewModal = true;"
                    >
                        <i class="ti ti-edit me-1"></i> Viết đánh giá
                    </button>
                </div>

                <!-- Reviews Grid -->
                <div class="l1-reviews-grid">
                    <div
                        v-for="rev in reviews"
                        :key="rev.id"
                        class="l1-review-card l1-ripple-host"
                        @click="triggerRipple($event, 'rgba(37, 99, 235, 0.14)')"
                    >
                        <div>
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="l1-review-avatar" :style="{ background: rev.avatarBg }">
                                        {{ rev.avatar }}
                                    </div>
                                    <div>
                                        <div style="font-weight: 700; font-size: 14.5px; color: #0f172a; display: flex; align-items: center; gap: 5px;">
                                            <span>{{ rev.name }}</span>
                                            <i class="ti ti-rosette-discount-check-filled text-primary" style="font-size: 15px;" title="Khách hàng xác thực"></i>
                                        </div>
                                        <div style="font-size: 12.5px; color: #64748b;">{{ rev.role }}</div>
                                    </div>
                                </div>
                                <span
                                    style="background: #eff6ff; color: #2563eb; font-size: 11.5px; font-weight: 700; padding: 4px 10px; border-radius: 999px;"
                                >
                                    {{ rev.platform }}
                                </span>
                            </div>

                            <div class="l1-stars-row mb-2" style="font-size: 14px;">
                                <i
                                    v-for="s in [1, 2, 3, 4, 5]"
                                    :key="s"
                                    :class="s <= rev.rating ? 'ti ti-star-filled' : 'ti ti-star'"
                                    :style="{ color: s <= rev.rating ? '#f59e0b' : '#cbd5e1' }"
                                ></i>
                            </div>

                            <p class="l1-review-content">“{{ rev.content }}”</p>
                        </div>

                        <div class="l1-review-footer">
                            <span>{{ rev.date }}</span>
                            <button
                                type="button"
                                :class="['l1-like-btn l1-ripple-host', { liked: rev.liked }]"
                                @click="handleToggleReviewLike($event, rev.id)"
                            >
                                <i :class="rev.liked ? 'ti ti-thumb-up-filled' : 'ti ti-thumb-up'"></i>
                                <span>Hữu ích ({{ rev.likes }})</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Write Review Modal -->
        <div v-if="showReviewModal" class="l1-modal-backdrop" @click="showReviewModal = false">
            <div class="l1-modal-box" @click.stop>
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-size: 19px; color: #0f172a;">
                            Gửi đánh giá dịch vụ
                        </h4>
                        <span style="font-size: 13px; color: #64748b;">
                            Chia sẻ trải nghiệm thực tế của bạn với mọi người
                        </span>
                    </div>
                    <button
                        type="button"
                        class="btn btn-sm btn-light rounded-circle"
                        style="width: 32px; height: 32px;"
                        @click="showReviewModal = false"
                    >
                        <i class="ti ti-x"></i>
                    </button>
                </div>

                <form @submit="handleSubmitReview">
                    <div class="mb-3 text-center py-2" style="background: #f8fafc; border-radius: 12px;">
                        <div style="font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 4px;">
                            Mức độ hài lòng của bạn
                        </div>
                        <div>
                            <button
                                v-for="star in [1, 2, 3, 4, 5]"
                                :key="star"
                                type="button"
                                class="l1-star-picker"
                                @mouseenter="reviewHoverStar = star"
                                @mouseleave="reviewHoverStar = 0"
                                @click="newReview.rating = star"
                            >
                                <i
                                    :class="(star <= (reviewHoverStar || newReview.rating)) ? 'ti ti-star-filled' : 'ti ti-star'"
                                    :style="{ color: (star <= (reviewHoverStar || newReview.rating)) ? '#f59e0b' : '#cbd5e1' }"
                                ></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13.5px;">
                            Tên hiển thị
                        </label>
                        <input
                            type="text"
                            class="form-control"
                            placeholder="Ví dụ: Nguyễn Văn A"
                            v-model="newReview.name"
                            required
                        />
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13.5px;">
                            Dịch vụ đã sử dụng
                        </label>
                        <select
                            class="form-select"
                            v-model="newReview.platform"
                        >
                            <option value="Facebook">Facebook</option>
                            <option value="TikTok">TikTok</option>
                            <option value="Instagram">Instagram</option>
                            <option value="YouTube">YouTube</option>
                            <option value="Telegram">Telegram</option>
                            <option value="Đại lý API">Đại lý API</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13.5px;">
                            Nội dung đánh giá
                        </label>
                        <textarea
                            class="form-control"
                            rows="3"
                            placeholder="Nhập cảm nhận của bạn về tốc độ, giá cả, hỗ trợ..."
                            v-model="newReview.content"
                            required
                        ></textarea>
                    </div>

                    <button
                        type="submit"
                        class="l1-cta-primary l1-ripple-host w-100 justify-content-center border-0"
                        style="padding: 11px 18px; font-size: 14.5px;"
                    >
                        <i class="ti ti-send"></i>
                        <span>Đăng đánh giá ngay</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Toast notification -->
        <div v-if="reviewSuccessToast" class="l1-toast">
            <i class="ti ti-circle-check-filled text-success fs-18"></i>
            <span>Cảm ơn bạn đã gửi đánh giá!</span>
        </div>

        <!-- Ambient Snowfall & Floating Social Icons -->
        <LandingAmbientEffects theme="indigo" />

        <!-- FAQ Section -->
        <LandingFaqSection theme="indigo" :isLoggedIn="isLoggedIn" />

        <!-- Footer -->
        <footer class="l1-footer">
            <div class="l1-container">
                <p class="mb-0">
                    Copyright © {{ new Date().getFullYear() }} <strong>{{ host || siteTitle }}</strong>. All rights reserved.
                </p>
            </div>
        </footer>

        <!-- Go To Top -->
        <a
            href="#top"
            :class="['l1-go-top l1-ripple-host', { visible: scrolled }]"
            aria-label="Lên đầu trang"
            @click.prevent="triggerRipple($event, 'rgba(255,255,255,0.4)'); window.scrollTo({ top: 0, behavior: 'smooth' });"
        >
            <i class="ti ti-arrow-up"></i>
        </a>
    </div>
</template>

<style>
.l1-wrapper {
                    font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
                    color: #1e293b;
                    background: #ffffff;
                    min-height: 100vh;
                    overflow-x: hidden;
                }
                .l1-container {
                    width: 100%;
                    max-width: 1180px;
                    margin: 0 auto;
                    padding: 0 20px;
                }

                /* Ripple wave animation */
                .l1-ripple-host {
                    position: relative;
                    overflow: hidden;
                    user-select: none;
                    -webkit-tap-highlight-color: transparent;
                }
                .l1-ripple-wave {
                    position: absolute;
                    border-radius: 50%;
                    transform: scale(0);
                    animation: l1RippleAnim 0.65s cubic-bezier(0.22, 1, 0.36, 1);
                    pointer-events: none;
                    z-index: 5;
                }
                @keyframes l1RippleAnim {
                    to {
                        transform: scale(2.2);
                        opacity: 0;
                    }
                }

                /* Sparkle Burst */
                .l1-sparkle-container {
                    position: fixed;
                    pointer-events: none;
                    z-index: 9999;
                }
                .l1-sparkle-dot {
                    position: absolute;
                    width: 7px;
                    height: 7px;
                    border-radius: 50%;
                    animation: l1SparkleFly 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
                }
                @keyframes l1SparkleFly {
                    0% {
                        transform: translate(0, 0) scale(1);
                        opacity: 1;
                    }
                    100% {
                        transform: translate(var(--tx), var(--ty)) scale(0);
                        opacity: 0;
                    }
                }

                /* Header */
                .l1-header {
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    z-index: 100;
                    padding: 16px 0;
                    transition: all 0.3s ease;
                }
                .l1-header.scrolled {
                    background: rgba(255, 255, 255, 0.96);
                    backdrop-filter: blur(12px);
                    box-shadow: 0 4px 24px rgba(15, 23, 42, 0.08);
                    padding: 12px 0;
                }
                .l1-header-inner {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 20px;
                }
                .l1-brand {
                    display: inline-flex;
                    align-items: center;
                    gap: 10px;
                    text-decoration: none;
                    font-size: 20px;
                    font-weight: 800;
                    color: #ffffff;
                    letter-spacing: -0.3px;
                    transition: transform 0.2s;
                }
                .l1-brand:active { transform: scale(0.96); }
                .l1-header.scrolled .l1-brand { color: #1e3a8a; }
                .l1-brand img {
                    height: 40px;
                    max-width: 160px;
                    object-fit: contain;
                }
                .l1-nav {
                    display: flex;
                    align-items: center;
                    gap: 28px;
                }
                .l1-nav-link {
                    position: relative;
                    color: rgba(255, 255, 255, 0.9);
                    text-decoration: none;
                    font-size: 15px;
                    font-weight: 500;
                    cursor: pointer;
                    background: none;
                    border: none;
                    padding: 4px 0;
                    transition: color 0.2s, transform 0.15s;
                }
                .l1-nav-link::after {
                    content: '';
                    position: absolute;
                    left: 0;
                    bottom: 0;
                    width: 0;
                    height: 2px;
                    border-radius: 2px;
                    background: currentColor;
                    transition: width 0.25s ease;
                }
                .l1-nav-link:hover::after { width: 100%; }
                .l1-nav-link:active { transform: scale(0.94); }
                .l1-nav-link:hover { color: #ffffff; }
                .l1-header.scrolled .l1-nav-link { color: #334155; }
                .l1-header.scrolled .l1-nav-link:hover { color: #2563eb; }
                .l1-nav-actions {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                }
                .l1-btn-outline {
                    padding: 9px 18px;
                    border-radius: 8px;
                    border: 1.5px solid rgba(255, 255, 255, 0.5);
                    color: #ffffff;
                    font-size: 14px;
                    font-weight: 600;
                    text-decoration: none;
                    transition: all 0.2s cubic-bezier(0.22, 1, 0.36, 1);
                }
                .l1-btn-outline:hover {
                    background: rgba(255, 255, 255, 0.16);
                    transform: translateY(-2px);
                    color: #ffffff;
                }
                .l1-btn-outline:active { transform: scale(0.95); }
                .l1-header.scrolled .l1-btn-outline {
                    border-color: #cbd5e1;
                    color: #1e293b;
                }
                .l1-header.scrolled .l1-btn-outline:hover {
                    border-color: #2563eb;
                    color: #2563eb;
                    background: #eff6ff;
                }
                .l1-btn-solid {
                    position: relative;
                    overflow: hidden;
                    padding: 10px 20px;
                    border-radius: 8px;
                    background: linear-gradient(135deg, #f97316 0%, #ef4444 100%);
                    color: #ffffff;
                    font-size: 14px;
                    font-weight: 600;
                    text-decoration: none;
                    box-shadow: 0 6px 18px rgba(239, 68, 68, 0.3);
                    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s;
                }
                .l1-btn-solid:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 10px 24px rgba(239, 68, 68, 0.42);
                    color: #ffffff;
                }
                .l1-btn-solid:active { transform: scale(0.95); }
                .l1-mobile-btn {
                    display: none;
                    background: rgba(255, 255, 255, 0.16);
                    border: 1px solid rgba(255, 255, 255, 0.25);
                    color: #ffffff;
                    width: 40px;
                    height: 40px;
                    border-radius: 8px;
                    font-size: 22px;
                    align-items: center;
                    justify-content: center;
                    cursor: pointer;
                    transition: transform 0.15s;
                }
                .l1-mobile-btn:active { transform: scale(0.9); }
                .l1-header.scrolled .l1-mobile-btn {
                    background: #f1f5f9;
                    border-color: #e2e8f0;
                    color: #0f172a;
                }

                /* Hero */
                .l1-hero {
                    position: relative;
                    background: linear-gradient(135deg, #1e1b4b 0%, #312e81 45%, #2563eb 100%);
                    color: #ffffff;
                    padding: 140px 0 120px;
                    overflow: hidden;
                }
                .l1-hero::before {
                    content: '';
                    position: absolute;
                    top: -120px;
                    right: -120px;
                    width: 480px;
                    height: 480px;
                    border-radius: 50%;
                    background: radial-gradient(circle, rgba(96, 165, 250, 0.28) 0%, transparent 70%);
                    pointer-events: none;
                }
                .l1-hero::after {
                    content: '';
                    position: absolute;
                    bottom: -140px;
                    left: -100px;
                    width: 420px;
                    height: 420px;
                    border-radius: 50%;
                    background: radial-gradient(circle, rgba(244, 114, 182, 0.2) 0%, transparent 70%);
                    pointer-events: none;
                }
                .l1-hero-grid {
                    position: relative;
                    z-index: 2;
                    display: grid;
                    grid-template-columns: 1.05fr 0.95fr;
                    align-items: center;
                    gap: 48px;
                }
                .l1-hero-badge {
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    background: rgba(255, 255, 255, 0.14);
                    border: 1px solid rgba(255, 255, 255, 0.22);
                    padding: 6px 14px;
                    border-radius: 999px;
                    font-size: 13px;
                    font-weight: 600;
                    color: #e0e7ff;
                    margin-bottom: 20px;
                }
                .l1-hero-title {
                    font-size: 44px;
                    font-weight: 800;
                    line-height: 1.2;
                    margin: 0 0 20px;
                    color: #ffffff;
                    letter-spacing: -0.5px;
                }
                .l1-hero-text {
                    font-size: 16.5px;
                    line-height: 1.7;
                    color: rgba(224, 231, 255, 0.92);
                    margin: 0 0 32px;
                    max-width: 520px;
                }
                .l1-hero-cta {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 14px;
                }
                .l1-cta-primary {
                    position: relative;
                    overflow: hidden;
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    padding: 14px 28px;
                    border-radius: 10px;
                    background: linear-gradient(135deg, #f97316 0%, #ef4444 100%);
                    color: #ffffff;
                    font-size: 16px;
                    font-weight: 700;
                    text-decoration: none;
                    box-shadow: 0 10px 28px rgba(239, 68, 68, 0.38);
                    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s;
                }
                .l1-cta-primary::before {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: -100%;
                    width: 60%;
                    height: 100%;
                    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.35), transparent);
                    transform: skewX(-20deg);
                    transition: left 0.6s ease;
                }
                .l1-cta-primary:hover::before { left: 140%; }
                .l1-cta-primary:hover {
                    transform: translateY(-3px);
                    box-shadow: 0 16px 34px rgba(239, 68, 68, 0.48);
                    color: #ffffff;
                }
                .l1-cta-primary:active { transform: scale(0.95); }
                .l1-cta-secondary {
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    padding: 14px 24px;
                    border-radius: 10px;
                    background: rgba(255, 255, 255, 0.12);
                    border: 1.5px solid rgba(255, 255, 255, 0.3);
                    color: #ffffff;
                    font-size: 15px;
                    font-weight: 600;
                    text-decoration: none;
                    transition: all 0.2s cubic-bezier(0.22, 1, 0.36, 1);
                }
                .l1-cta-secondary:hover {
                    background: rgba(255, 255, 255, 0.22);
                    transform: translateY(-2px);
                    color: #ffffff;
                }
                .l1-cta-secondary:active { transform: scale(0.95); }
                .l1-hero-visual {
                    animation: l1Float 4.5s ease-in-out infinite;
                }
                @keyframes l1Float {
                    0%, 100% { transform: translateY(0px); }
                    50% { transform: translateY(-12px); }
                }
                .l1-wave {
                    position: absolute;
                    bottom: -1px;
                    left: 0;
                    width: 100%;
                    line-height: 0;
                    z-index: 2;
                }

                /* Sections */
                .l1-section { padding: 88px 0; }
                .l1-section-alt { background: #f8fafc; }
                .l1-section-head {
                    text-align: center;
                    max-width: 640px;
                    margin: 0 auto 48px;
                }
                .l1-section-title {
                    font-size: 32px;
                    font-weight: 800;
                    color: #0f172a;
                    margin: 0 0 12px;
                    letter-spacing: -0.3px;
                }
                .l1-underline {
                    position: relative;
                    display: inline-block;
                    padding-bottom: 14px;
                }
                .l1-underline::after {
                    content: '';
                    position: absolute;
                    bottom: 0;
                    left: 0;
                    width: 84px;
                    height: 5px;
                    border-radius: 99px;
                    background: linear-gradient(90deg, #ef4444, #f97316);
                }
                .l1-underline-center::after {
                    left: 50%;
                    transform: translateX(-50%);
                }
                .l1-section-sub {
                    color: #64748b;
                    font-size: 15.5px;
                    line-height: 1.6;
                    margin: 0;
                }

                /* Platform Cards with Interactive Hover & Click */
                .l1-platforms-grid {
                    display: grid;
                    grid-template-columns: repeat(3, 1fr);
                    gap: 22px;
                }
                .l1-platform-card {
                    background: #ffffff;
                    border: 1.5px solid #e2e8f0;
                    border-radius: 16px;
                    padding: 26px 24px;
                    cursor: pointer;
                    transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                                box-shadow 0.28s ease,
                                border-color 0.25s ease,
                                opacity 0.5s ease;
                    opacity: 0;
                    transform: translateY(24px);
                }
                .l1-platform-card.revealed {
                    opacity: 1;
                    transform: translateY(0);
                }
                .l1-platform-card:hover {
                    transform: translateY(-7px) scale(1.01);
                    box-shadow: 0 18px 36px rgba(37, 99, 235, 0.12);
                    border-color: var(--brand-color, #2563eb);
                }
                .l1-platform-card:active {
                    transform: scale(0.96);
                }
                .l1-platform-icon {
                    width: 52px;
                    height: 52px;
                    border-radius: 12px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 26px;
                    margin-bottom: 16px;
                    transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.3s;
                }
                .l1-platform-card:hover .l1-platform-icon {
                    transform: scale(1.14) rotate(-6deg);
                    box-shadow: 0 8px 18px rgba(15, 23, 42, 0.1);
                }
                .l1-platform-card h3 {
                    font-size: 18px;
                    font-weight: 700;
                    margin: 0 0 8px;
                    color: #0f172a;
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                }
                .l1-platform-arrow {
                    font-size: 16px;
                    color: #94a3b8;
                    transition: transform 0.25s ease, color 0.25s ease;
                }
                .l1-platform-card:hover .l1-platform-arrow {
                    transform: translateX(5px);
                    color: var(--brand-color, #2563eb);
                }
                .l1-platform-card p {
                    font-size: 14px;
                    color: #64748b;
                    margin: 0;
                    line-height: 1.55;
                }

                /* About & Interactive Stats */
                .l1-about-grid {
                    display: grid;
                    grid-template-columns: 0.95fr 1.05fr;
                    align-items: center;
                    gap: 56px;
                }
                .l1-about-text {
                    font-size: 15.5px;
                    line-height: 1.75;
                    color: #475569;
                    margin: 0 0 16px;
                }
                .l1-stats-grid {
                    display: grid;
                    grid-template-columns: repeat(3, 1fr);
                    gap: 16px;
                    margin-top: 28px;
                }
                .l1-stat-card {
                    background: #ffffff;
                    border: 1.5px solid #e2e8f0;
                    border-radius: 16px;
                    padding: 22px 14px;
                    text-align: center;
                    cursor: pointer;
                    box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
                    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1),
                                box-shadow 0.25s ease,
                                border-color 0.25s ease;
                }
                .l1-stat-card::before {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: 0;
                    right: 0;
                    height: 3.5px;
                    background: var(--stat-color, #2563eb);
                    transform: scaleX(0);
                    transform-origin: left;
                    transition: transform 0.3s ease;
                }
                .l1-stat-card:hover::before { transform: scaleX(1); }
                .l1-stat-card:hover {
                    transform: translateY(-6px);
                    border-color: var(--stat-color, #2563eb);
                    box-shadow: 0 16px 32px rgba(37, 99, 235, 0.14);
                }
                .l1-stat-card:active {
                    transform: scale(0.93);
                }
                .l1-stat-num {
                    font-size: 26px;
                    font-weight: 800;
                    color: var(--stat-color, #2563eb);
                    margin: 0 0 4px;
                    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
                }
                .l1-stat-card:hover .l1-stat-num {
                    transform: scale(1.08);
                }
                .l1-stat-label {
                    font-size: 13.5px;
                    font-weight: 600;
                    color: #64748b;
                    margin: 0;
                }

                /* Interactive Feature Cards */
                .l1-features-grid {
                    display: grid;
                    grid-template-columns: repeat(4, 1fr);
                    gap: 20px;
                    margin-top: 48px;
                }
                .l1-feature-card {
                    background: #ffffff;
                    border: 1.5px solid #e2e8f0;
                    border-radius: 16px;
                    padding: 24px 20px;
                    cursor: pointer;
                    transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                                box-shadow 0.28s ease,
                                border-color 0.25s ease,
                                background 0.25s ease;
                }
                .l1-feature-card::after {
                    content: '';
                    position: absolute;
                    bottom: 0;
                    left: 0;
                    right: 0;
                    height: 3.5px;
                    background: linear-gradient(90deg, #2563eb, #6366f1);
                    transform: scaleX(0);
                    transition: transform 0.3s ease;
                }
                .l1-feature-card:hover,
                .l1-feature-card.active {
                    transform: translateY(-6px);
                    border-color: #2563eb;
                    box-shadow: 0 18px 34px rgba(37, 99, 235, 0.13);
                }
                .l1-feature-card:hover::after,
                .l1-feature-card.active::after {
                    transform: scaleX(1);
                }
                .l1-feature-card:active {
                    transform: scale(0.95);
                }
                .l1-feature-icon {
                    width: 46px;
                    height: 46px;
                    border-radius: 12px;
                    background: #eff6ff;
                    color: #2563eb;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 22px;
                    margin-bottom: 14px;
                    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
                }
                .l1-feature-card:hover .l1-feature-icon,
                .l1-feature-card.active .l1-feature-icon {
                    background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
                    color: #ffffff;
                    transform: scale(1.12) rotate(-6deg);
                    box-shadow: 0 8px 18px rgba(37, 99, 235, 0.32);
                }
                .l1-feature-card h4 {
                    font-size: 16px;
                    font-weight: 700;
                    margin: 0 0 6px;
                    color: #0f172a;
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                }
                .l1-feature-card p {
                    font-size: 13.5px;
                    color: #64748b;
                    margin: 0;
                    line-height: 1.55;
                }
                .l1-feature-extra {
                    margin-top: 12px;
                    padding-top: 12px;
                    border-top: 1px dashed #cbd5e1;
                    font-size: 12.5px;
                    color: #1e40af;
                    line-height: 1.55;
                    animation: l1FadeSlide 0.3s ease;
                }
                @keyframes l1FadeSlide {
                    from { opacity: 0; transform: translateY(-6px); }
                    to { opacity: 1; transform: translateY(0); }
                }

                /* Platform Detail Modal */
                .l1-modal-backdrop {
                    position: fixed;
                    inset: 0;
                    background: rgba(15, 23, 42, 0.55);
                    backdrop-filter: blur(4px);
                    z-index: 300;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 20px;
                    animation: l1FadeIn 0.2s ease;
                }
                @keyframes l1FadeIn {
                    from { opacity: 0; }
                    to { opacity: 1; }
                }
                .l1-modal-box {
                    background: #ffffff;
                    border-radius: 20px;
                    max-width: 460px;
                    width: 100%;
                    padding: 28px;
                    box-shadow: 0 25px 60px rgba(15, 23, 42, 0.28);
                    animation: l1PopIn 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
                }
                @keyframes l1PopIn {
                    from { opacity: 0; transform: scale(0.9) translateY(16px); }
                    to { opacity: 1; transform: scale(1) translateY(0); }
                }

                /* Reviews / Testimonials Section */
                .l1-rating-banner {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    justify-content: space-between;
                    gap: 20px;
                    background: linear-gradient(135deg, #eff6ff 0%, #f5f3ff 100%);
                    border: 1.5px solid #dbeafe;
                    border-radius: 18px;
                    padding: 24px 28px;
                    margin-bottom: 32px;
                }
                .l1-rating-score-wrap {
                    display: flex;
                    align-items: center;
                    gap: 18px;
                }
                .l1-rating-big {
                    font-size: 42px;
                    font-weight: 800;
                    color: #1e3a8a;
                    line-height: 1;
                }
                .l1-stars-row {
                    display: flex;
                    align-items: center;
                    gap: 3px;
                    color: #f59e0b;
                    font-size: 16px;
                }
                .l1-rating-pills {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 10px;
                }
                .l1-rating-pill {
                    background: #ffffff;
                    border: 1px solid #dbeafe;
                    border-radius: 999px;
                    padding: 6px 14px;
                    font-size: 13px;
                    font-weight: 600;
                    color: #334155;
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                }
                .l1-reviews-grid {
                    display: grid;
                    grid-template-columns: repeat(3, 1fr);
                    gap: 22px;
                }
                .l1-review-card {
                    background: #ffffff;
                    border: 1.5px solid #e2e8f0;
                    border-radius: 16px;
                    padding: 22px;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                    gap: 14px;
                    transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1),
                                box-shadow 0.25s ease,
                                border-color 0.25s ease;
                }
                .l1-review-card:hover {
                    transform: translateY(-6px);
                    border-color: #93c5fd;
                    box-shadow: 0 16px 32px rgba(37, 99, 235, 0.1);
                }
                .l1-review-avatar {
                    width: 44px;
                    height: 44px;
                    border-radius: 12px;
                    color: #ffffff;
                    font-weight: 700;
                    font-size: 15px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    flex-shrink: 0;
                }
                .l1-review-content {
                    font-size: 14px;
                    line-height: 1.65;
                    color: #475569;
                    margin: 0;
                }
                .l1-review-footer {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    padding-top: 12px;
                    border-top: 1px solid #f1f5f9;
                    font-size: 12.5px;
                    color: #94a3b8;
                }
                .l1-like-btn {
                    display: inline-flex;
                    align-items: center;
                    gap: 5px;
                    padding: 5px 11px;
                    border-radius: 999px;
                    border: 1px solid #e2e8f0;
                    background: #f8fafc;
                    color: #475569;
                    font-size: 12.5px;
                    font-weight: 600;
                    cursor: pointer;
                    transition: all 0.2s ease;
                }
                .l1-like-btn:hover {
                    border-color: #2563eb;
                    color: #2563eb;
                    background: #eff6ff;
                }
                .l1-like-btn.liked {
                    border-color: #2563eb;
                    background: #2563eb;
                    color: #ffffff;
                }
                .l1-like-btn:active { transform: scale(0.92); }
                .l1-star-picker {
                    background: none;
                    border: none;
                    padding: 2px 4px;
                    font-size: 28px;
                    cursor: pointer;
                    transition: transform 0.15s ease;
                }
                .l1-star-picker:hover { transform: scale(1.2); }
                .l1-toast {
                    position: fixed;
                    bottom: 24px;
                    left: 50%;
                    transform: translateX(-50%);
                    background: #0f172a;
                    color: #ffffff;
                    padding: 12px 22px;
                    border-radius: 12px;
                    font-size: 14px;
                    font-weight: 600;
                    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.3);
                    z-index: 400;
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    animation: l1PopIn 0.25s ease;
                }

                /* Footer */
                .l1-footer {
                    background: #0f172a;
                    color: #cbd5e1;
                    padding: 32px 0;
                    text-align: center;
                    font-size: 14px;
                }
                .l1-footer strong { color: #ffffff; }
                .l1-go-top {
                    position: fixed;
                    right: 22px;
                    bottom: 22px;
                    width: 44px;
                    height: 44px;
                    border-radius: 10px;
                    background: #2563eb;
                    color: #ffffff;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 20px;
                    text-decoration: none;
                    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.35);
                    opacity: 0;
                    pointer-events: none;
                    transition: all 0.25s ease;
                    z-index: 90;
                }
                .l1-go-top:hover { transform: translateY(-3px); color: #ffffff; }
                .l1-go-top:active { transform: scale(0.9); }
                .l1-go-top.visible {
                    opacity: 1;
                    pointer-events: auto;
                }

                /* Mobile Drawer */
                .l1-drawer-backdrop {
                    position: fixed;
                    inset: 0;
                    background: rgba(15, 23, 42, 0.55);
                    z-index: 199;
                }
                .l1-drawer {
                    position: fixed;
                    top: 0;
                    right: 0;
                    bottom: 0;
                    width: 280px;
                    background: #ffffff;
                    z-index: 200;
                    padding: 24px;
                    display: flex;
                    flex-direction: column;
                    gap: 16px;
                    box-shadow: -8px 0 30px rgba(0, 0, 0, 0.15);
                }

                @media (max-width: 991px) {
                    .l1-nav, .l1-nav-actions { display: none; }
                    .l1-mobile-btn { display: inline-flex; }
                    .l1-hero { padding: 112px 0 90px; }
                    .l1-hero-grid, .l1-about-grid { grid-template-columns: 1fr; text-align: center; }
                    .l1-hero-title { font-size: 32px; }
                    .l1-hero-text { margin: 0 auto 28px; }
                    .l1-hero-cta { justify-content: center; }
                    .l1-underline::after { left: 50%; transform: translateX(-50%); }
                    .l1-platforms-grid { grid-template-columns: repeat(2, 1fr); }
                    .l1-features-grid { grid-template-columns: repeat(2, 1fr); }
                    .l1-reviews-grid { grid-template-columns: repeat(2, 1fr); }
                }
                @media (max-width: 576px) {
                    .l1-platforms-grid, .l1-features-grid, .l1-stats-grid, .l1-reviews-grid { grid-template-columns: 1fr; }
                }
</style>
