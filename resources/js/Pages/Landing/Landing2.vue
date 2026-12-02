<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import LandingFaqSection from './LandingFaqSection.vue';
import HeroSocialFloating from './HeroSocialFloating.vue';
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
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));
const siteTitle = computed(() => props.site?.title || props.site?.site_name || props.site?.name || props.host || 'Hệ thống dịch vụ MXH');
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
        avatarBg: 'linear-gradient(135deg, #059669, #0d9488)',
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
        avatarBg: 'linear-gradient(135deg, #f59e0b, #ea580c)',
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
        avatarBg: 'linear-gradient(135deg, #0284c7, #0f766e)',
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
        avatarBg: 'linear-gradient(135deg, #ec4899, #be185d)',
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
        avatarBg: 'linear-gradient(135deg, #10b981, #047857)',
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
        avatarBg: 'linear-gradient(135deg, #6366f1, #0d9488)',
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
const newReview = ref({ name: '', platform: 'Facebook', rating: 5, content: '' });
const reviewSuccessToast = ref(false);

const statsRef = ref(null);
const servicesRef = ref(null);

function useCountUp(targetRef, duration = 1800, startRef, pulseRef) {
    const count = ref(0);
    const animate = () => {
        if (!startRef.value) return;
        const target = Number(targetRef.value) || 0;
        let startTime = null;
        let rafId = null;

        const step = (timestamp) => {
            if (!startTime) startTime = timestamp;
            const progress = Math.min((timestamp - startTime) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            count.value = Math.floor(eased * target);
            if (progress < 1) {
                rafId = requestAnimationFrame(step);
            } else {
                count.value = target;
            }
        };
        rafId = requestAnimationFrame(step);
    };

    watch([targetRef, startRef, pulseRef], animate);
    onMounted(animate);
    return count;
}

const ordersTarget = computed(() => props.stats?.orders || 109168);
const usersTarget = computed(() => props.stats?.users || 4339);
const partnersTarget = computed(() => props.stats?.partners || 168);

const pulse0 = computed(() => statPulse.value[0]);
const pulse1 = computed(() => statPulse.value[1]);
const pulse2 = computed(() => statPulse.value[2]);

const ordersCount = useCountUp(ordersTarget, 1600, statsVisible, pulse0);
const usersCount = useCountUp(usersTarget, 1400, statsVisible, pulse1);
const partnersCount = useCountUp(partnersTarget, 1200, statsVisible, pulse2);

const triggerRipple = (e, rippleColor = 'rgba(16, 185, 129, 0.25)') => {
    const target = e.currentTarget;
    if (!target) return;
    const rect = target.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height) * 1.4;
    const x = e.clientX - rect.left - size / 2;
    const y = e.clientY - rect.top - size / 2;

    const ripple = document.createElement('span');
    ripple.className = 'l2t-ripple-wave';
    ripple.style.width = `${size}px`;
    ripple.style.height = `${size}px`;
    ripple.style.left = `${x}px`;
    ripple.style.top = `${y}px`;
    ripple.style.background = rippleColor;

    target.appendChild(ripple);
    setTimeout(() => ripple.remove(), 650);
};

const triggerSparkleBurst = (e, idx) => {
    triggerRipple(e, 'rgba(16, 185, 129, 0.28)');
    statPulse.value[idx] = (statPulse.value[idx] || 0) + 1;

    const id = Date.now() + Math.random();
    bursts.value.push({ id, x: e.clientX, y: e.clientY });
    setTimeout(() => {
        bursts.value = bursts.value.filter((b) => b.id !== id);
    }, 750);
};

const handleToggleReviewLike = (e, reviewId) => {
    e.stopPropagation();
    triggerRipple(e, 'rgba(16, 185, 129, 0.24)');
    reviews.value = reviews.value.map((r) =>
        r.id === reviewId
            ? { ...r, liked: !r.liked, likes: r.liked ? r.likes - 1 : r.likes + 1 }
            : r
    );
};

const handleSubmitReview = () => {
    const trimmedName = newReview.value.name.trim();
    const trimmedContent = newReview.value.content.trim();
    if (!trimmedName || !trimmedContent) return;

    const words = trimmedName.split(/\s+/);
    const initials = (words.length >= 2
        ? words[words.length - 2][0] + words[words.length - 1][0]
        : trimmedName.slice(0, 2)
    ).toUpperCase();

    reviews.value.unshift({
        id: Date.now(),
        name: trimmedName,
        role: 'Khách hàng mới',
        avatar: initials,
        avatarBg: 'linear-gradient(135deg, #059669, #0d9488)',
        platform: newReview.value.platform,
        rating: newReview.value.rating,
        date: 'Vừa xong',
        content: trimmedContent,
        likes: 1,
        liked: true,
    });
    newReview.value = { name: '', platform: 'Facebook', rating: 5, content: '' };
    showReviewModal.value = false;
    reviewSuccessToast.value = true;
    setTimeout(() => {
        reviewSuccessToast.value = false;
    }, 3200);
};

const avgRating = computed(() => {
    if (!reviews.value.length) return '5.0';
    return (reviews.value.reduce((sum, r) => sum + r.rating, 0) / reviews.value.length).toFixed(1);
});

const scrollToSection = (id) => {
    menuOpen.value = false;
    const el = document.getElementById(id);
    if (el) el.scrollIntoView({ behavior: 'smooth' });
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
    { value: ordersCount.value, label: 'Đơn Hàng', color: '#059669' },
    { value: usersCount.value, label: 'Khách Hàng', color: '#0d9488' },
    { value: partnersCount.value, label: 'Đối Tác', color: '#d97706' },
]);

onMounted(() => {
    const onScroll = () => {
        scrolled.value = window.scrollY > 40;
    };
    window.addEventListener('scroll', onScroll, { passive: true });

    const obs1 = new IntersectionObserver(([entry]) => {
        if (entry.isIntersecting) {
            statsVisible.value = true;
            obs1.disconnect();
        }
    }, { threshold: 0.15 });
    if (statsRef.value) obs1.observe(statsRef.value);

    const obs2 = new IntersectionObserver(([entry]) => {
        if (entry.isIntersecting) {
            servicesVisible.value = true;
            obs2.disconnect();
        }
    }, { threshold: 0.1 });
    if (servicesRef.value) obs2.observe(servicesRef.value);

    onUnmounted(() => {
        window.removeEventListener('scroll', onScroll);
        obs1.disconnect();
        obs2.disconnect();
    });
});
</script>

<template>
    <div id="top" class="l2t-wrapper">
        <Head :title="`${host || siteTitle} | Hệ thống dịch vụ Mạng Xã Hội đa kênh`" />

        <!-- Sparkle Particle Bursts -->
        <div
            v-for="burst in bursts"
            :key="burst.id"
            class="l2t-sparkle-container"
            :style="{ left: burst.x + 'px', top: burst.y + 'px' }"
        >
            <span
                v-for="(p, i) in [
                    { tx: '-38px', ty: '-36px', c: '#10b981' },
                    { tx: '38px', ty: '-34px', c: '#f59e0b' },
                    { tx: '-44px', ty: '14px', c: '#0d9488' },
                    { tx: '44px', ty: '18px', c: '#34d399' },
                    { tx: '0px', ty: '-48px', c: '#fbbf24' },
                    { tx: '18px', ty: '36px', c: '#06b6d4' },
                    { tx: '-20px', ty: '34px', c: '#059669' },
                ]"
                :key="i"
                class="l2t-sparkle-dot"
                :style="{ '--tx': p.tx, '--ty': p.ty, background: p.c }"
            />
        </div>

        <!-- Header -->
        <header :class="['l2t-header', { scrolled: scrolled }]">
            <div class="l2t-container l2t-header-inner">
                <Link :href="isLoggedIn ? '/client/statistics' : '/auth/login'" class="l2t-brand">
                    <img v-if="logoUrl" :src="logoUrl" :alt="siteTitle" />
                    <span v-else>{{ siteTitle }}</span>
                </Link>

                <nav class="l2t-nav">
                    <button type="button" class="l2t-nav-link" @click="scrollToSection('home')">Trang Chủ</button>
                    <button type="button" class="l2t-nav-link" @click="scrollToSection('services')">Dịch vụ</button>
                    <button type="button" class="l2t-nav-link" @click="scrollToSection('about')">Về chúng tôi</button>
                    <button type="button" class="l2t-nav-link" @click="scrollToSection('reviews')">Đánh giá</button>
                    <button type="button" class="l2t-nav-link" @click="scrollToSection('faq')">FAQ</button>
                </nav>

                <div class="l2t-nav-actions">
                    <template v-if="isLoggedIn">
                        <Link href="/client/statistics" class="l2t-btn-solid l2t-ripple-host" @click="triggerRipple($event, 'rgba(255,255,255,0.35)')">
                            <i class="ti ti-layout-dashboard me-1"></i> Vào hệ thống
                        </Link>
                    </template>
                    <template v-else>
                        <Link href="/auth/login" class="l2t-btn-outline l2t-ripple-host" @click="triggerRipple($event, 'rgba(255,255,255,0.25)')">
                            Đăng nhập
                        </Link>
                        <Link href="/auth/register" class="l2t-btn-solid l2t-ripple-host" @click="triggerRipple($event, 'rgba(255,255,255,0.35)')">
                            Đăng ký ngay
                        </Link>
                    </template>
                </div>

                <button type="button" class="l2t-mobile-btn" aria-label="Mở menu" @click="menuOpen = true">
                    <i class="ti ti-menu-2"></i>
                </button>
            </div>
        </header>

        <!-- Mobile Drawer -->
        <div v-if="menuOpen" style="position: fixed; inset: 0; background: rgba(2,44,34,0.55); z-index: 199;" @click="menuOpen = false" />
        <div v-if="menuOpen" style="position: fixed; top: 0; right: 0; bottom: 0; width: 280px; background: #fff; z-index: 200; padding: 24px; display: flex; flex-direction: column; gap: 14px; box-shadow: -8px 0 30px rgba(0,0,0,0.15);">
            <div class="d-flex justify-content-between align-items-center pb-3 border-bottom">
                <span class="fw-bold fs-18" style="color: #059669;">{{ siteTitle }}</span>
                <button type="button" class="btn btn-sm btn-light" @click="menuOpen = false">
                    <i class="ti ti-x fs-18"></i>
                </button>
            </div>
            <button type="button" class="btn btn-light text-start fw-medium" @click="scrollToSection('home')">Trang Chủ</button>
            <button type="button" class="btn btn-light text-start fw-medium" @click="scrollToSection('services')">Dịch vụ</button>
            <button type="button" class="btn btn-light text-start fw-medium" @click="scrollToSection('about')">Về chúng tôi</button>
            <button type="button" class="btn btn-light text-start fw-medium" @click="scrollToSection('reviews')">Đánh giá</button>
            <hr class="my-1" />
            <template v-if="isLoggedIn">
                <Link href="/client/statistics" class="l2t-btn-solid text-center">Vào hệ thống</Link>
            </template>
            <template v-else>
                <Link href="/auth/login" class="btn btn-outline-success fw-semibold rounded-pill">Đăng nhập</Link>
                <Link href="/auth/register" class="l2t-btn-solid text-center">Đăng ký tài khoản</Link>
            </template>
        </div>

        <!-- Hero Section -->
        <section id="home" class="l2t-hero">
            <HeroSocialFloating />
            <div class="l2t-container l2t-hero-grid">
                <div>
                    <div class="l2t-hero-badge">
                        <i class="ti ti-sparkles"></i>
                        <span>{{ site?.landing_hero_badge || 'Nền tảng SMM tự động 24/7 hàng đầu Việt Nam' }}</span>
                    </div>
                    <h1 class="l2t-hero-title">
                        {{ site?.landing_hero_title || 'Website cung cấp dịch vụ mạng xã hội đa kênh' }}
                    </h1>
                    <p class="l2t-hero-text">
                        {{ site?.landing_hero_subtitle || 'Hệ thống chuyên cung cấp các tương tác Mạng xã hội như Facebook, Instagram, TikTok, YouTube, Telegram... với tốc độ nhanh, ổn định và chi phí tối ưu nhất.' }}
                    </p>
                    <div class="l2t-hero-cta">
                        <Link
                            :href="isLoggedIn ? '/client/statistics' : '/auth/login'"
                            class="l2t-cta-primary l2t-ripple-host"
                            @click="triggerRipple($event, 'rgba(255,255,255,0.4)')"
                        >
                            <i class="ti ti-rocket"></i>
                            <span>{{ isLoggedIn ? 'Vào bảng điều khiển' : 'Bắt đầu ngay' }}</span>
                        </Link>
                        <Link
                            v-if="!isLoggedIn"
                            href="/auth/register"
                            class="l2t-cta-secondary l2t-ripple-host"
                            @click="triggerRipple($event, 'rgba(255,255,255,0.3)')"
                        >
                            <i class="ti ti-user-plus"></i>
                            <span>Tạo tài khoản miễn phí</span>
                        </Link>
                    </div>
                </div>

                <div class="l2t-float">
                    <img
                        src="https://s3.ap-northeast-1.amazonaws.com/h.files/images/1726857652835_tCaMVltXYq.png"
                        alt="hero-banner"
                        width="694"
                        height="529"
                        style="width: 100%; height: auto; display: block;"
                    />
                </div>
            </div>

            <div class="l2t-wave">
                <svg viewBox="0 0 1440 90" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none" style="width: 100%; height: 64px;">
                    <path d="M0 32C240 84 480 96 720 64C960 32 1200 4 1440 42V90H0V32Z" fill="#ffffff" />
                </svg>
            </div>
        </section>

        <!-- Services Section -->
        <section id="services" ref="servicesRef" class="l2t-section">
            <div class="l2t-container">
                <div class="l2t-section-head">
                    <h2 class="l2t-section-title l2t-underline l2t-underline-center">
                        Hệ Sinh Thái Dịch Vụ Đa Nền Tảng
                    </h2>
                    <p class="l2t-section-sub">
                        Bấm vào từng nền tảng để xem chi tiết các gói dịch vụ tăng tương tác nổi bật.
                    </p>
                </div>

                <div class="l2t-platforms-grid">
                    <div
                        v-for="(p, i) in platforms"
                        :key="i"
                        :class="['l2t-platform-card', 'l2t-ripple-host', { revealed: servicesVisible }]"
                        :style="{ transitionDelay: servicesVisible ? `${i * 60}ms` : '0ms' }"
                        @click="triggerRipple($event, 'rgba(16, 185, 129, 0.24)'); setTimeout(() => selectedPlatform = p, 120)"
                    >
                        <div class="l2t-platform-icon" :style="{ background: p.bg, color: p.color }">
                            <i :class="p.icon"></i>
                        </div>
                        <h3>
                            <span>{{ p.name }}</span>
                            <i class="ti ti-arrow-right l2t-platform-arrow"></i>
                        </h3>
                        <p>{{ p.desc }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- About & Stats Section -->
        <section id="about" ref="statsRef" class="l2t-section l2t-section-mint">
            <div class="l2t-container">
                <div class="l2t-about-grid">
                    <div class="l2t-float">
                        <img
                            src="https://s3.ap-northeast-1.amazonaws.com/h.files/images/1726857424772_afwcNP6Ate.png"
                            alt="about banner"
                            width="700"
                            height="532"
                            loading="lazy"
                            style="width: 100%; height: auto; display: block;"
                        />
                    </div>

                    <div>
                        <h2 class="l2t-section-title l2t-underline" style="margin-bottom: 22px;">
                            Vì Sao Nên Chọn Dịch Vụ Của Chúng Tôi ?
                        </h2>
                        <p class="l2t-about-text">
                            Chúng tôi tự hào là một trong những hệ thống cung cấp dịch vụ về nền tảng mạng xã hội Online hàng đầu Việt Nam. Chúng tôi luôn là đối tác lớn mạnh của Cá nhân, Kinh doanh online, Công ty, Ca sĩ, Doanh nghiệp.
                        </p>
                        <p class="l2t-about-text">
                            Với đội ngũ nhân viên chuyên nghiệp, chúng tôi cam kết sẽ đem lại cho Quý Khách những dịch vụ chất lượng đáp ứng đầy đủ nhu cầu của khách hàng khi kinh doanh phát triển trên internet.
                        </p>

                        <div class="l2t-stats-grid">
                            <div
                                v-for="(st, idx) in statItems"
                                :key="idx"
                                class="l2t-stat-card l2t-ripple-host"
                                :style="{ '--stat-color': st.color }"
                                @click="triggerSparkleBurst($event, idx)"
                            >
                                <p class="l2t-stat-num">{{ st.value.toLocaleString('en-US') }}+</p>
                                <p class="l2t-stat-label">{{ st.label }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="l2t-features-grid">
                    <div
                        v-for="(f, i) in features"
                        :key="i"
                        :class="['l2t-feature-card', 'l2t-ripple-host', { active: activeFeature === i }]"
                        @click="triggerRipple($event, 'rgba(16, 185, 129, 0.2)'); activeFeature = activeFeature === i ? -1 : i"
                    >
                        <div class="l2t-feature-icon">
                            <i :class="f.icon"></i>
                        </div>
                        <h4>
                            <span>{{ f.title }}</span>
                            <i
                                :class="['ti', activeFeature === i ? 'ti-circle-check-filled text-success' : 'ti-chevron-down text-muted']"
                                style="font-size: 16px;"
                            ></i>
                        </h4>
                        <p>{{ f.desc }}</p>
                        <div v-if="activeFeature === i" class="l2t-feature-extra">{{ f.extra }}</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Reviews Section -->
        <section id="reviews" class="l2t-section">
            <div class="l2t-container">
                <div class="l2t-section-head">
                    <h2 class="l2t-section-title l2t-underline l2t-underline-center">
                        Đánh Giá Từ Khách Hàng
                    </h2>
                    <p class="l2t-section-sub">
                        Hàng nghìn khách hàng, shop online và đại lý tin tưởng sử dụng hệ thống mỗi ngày.
                    </p>
                </div>

                <div class="l2t-rating-banner">
                    <div class="d-flex align-items-center gap-3">
                        <div style="font-size: 42px; font-weight: 800; color: #064e3b; line-height: 1;">{{ avgRating }}</div>
                        <div>
                            <div class="d-flex gap-1" style="color: #f59e0b; font-size: 16px;">
                                <i v-for="s in 5" :key="s" class="ti ti-star-filled"></i>
                            </div>
                            <div style="font-size: 13.5px; color: #065f46; margin-top: 4px; font-weight: 600;">
                                Dựa trên {{ (2480 + reviews.length).toLocaleString('en-US') }}+ đánh giá xác thực
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <span
                            v-for="(pill, idx) in [
                                { icon: 'ti ti-bolt text-success', label: 'Tốc độ 4.9' },
                                { icon: 'ti ti-coin text-success', label: 'Giá cả 5.0' },
                                { icon: 'ti ti-headset text-warning', label: 'Hỗ trợ 4.9' },
                            ]"
                            :key="idx"
                            class="l2t-rating-pill"
                        >
                            <i :class="pill.icon"></i>
                            <span>{{ pill.label }}</span>
                            <i class="ti ti-star-filled" style="color: #f59e0b; font-size: 13px;"></i>
                        </span>
                    </div>

                    <button
                        type="button"
                        class="l2t-btn-solid l2t-ripple-host border-0"
                        style="cursor: pointer;"
                        @click="triggerRipple($event, 'rgba(255,255,255,0.35)'); showReviewModal = true"
                    >
                        <i class="ti ti-edit me-1"></i> Viết đánh giá
                    </button>
                </div>

                <div class="l2t-reviews-grid">
                    <div
                        v-for="rev in reviews"
                        :key="rev.id"
                        class="l2t-review-card l2t-ripple-host"
                        @click="triggerRipple($event, 'rgba(16, 185, 129, 0.14)')"
                    >
                        <div>
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div
                                        :style="{
                                            width: '44px',
                                            height: '44px',
                                            borderRadius: '12px',
                                            background: rev.avatarBg,
                                            color: '#fff',
                                            fontWeight: '700',
                                            fontSize: '15px',
                                            display: 'flex',
                                            alignItems: 'center',
                                            justifyContent: 'center',
                                        }"
                                    >
                                        {{ rev.avatar }}
                                    </div>
                                    <div>
                                        <div style="font-weight: 700; font-size: 14.5px; color: #064e3b; display: flex; align-items: center; gap: 5px;">
                                            <span>{{ rev.name }}</span>
                                            <i class="ti ti-rosette-discount-check-filled text-success" style="font-size: 15px;"></i>
                                        </div>
                                        <div style="font-size: 12.5px; color: #64748b;">{{ rev.role }}</div>
                                    </div>
                                </div>
                                <span style="background: #ecfdf5; color: #059669; font-size: 11.5px; font-weight: 700; padding: 4px 10px; borderRadius: 999px;">
                                    {{ rev.platform }}
                                </span>
                            </div>

                            <div class="d-flex gap-1 mb-2" style="font-size: 14px;">
                                <i
                                    v-for="s in 5"
                                    :key="s"
                                    :class="s <= rev.rating ? 'ti ti-star-filled' : 'ti ti-star'"
                                    :style="{ color: s <= rev.rating ? '#f59e0b' : '#cbd5e1' }"
                                ></i>
                            </div>

                            <p style="font-size: 14px; line-height: 1.65; color: #475569; margin: 0;">“{{ rev.content }}”</p>
                        </div>

                        <div class="d-flex align-items-center justify-content-between pt-2 border-top" style="font-size: 12.5px; color: #94a3b8;">
                            <span>{{ rev.date }}</span>
                            <button
                                type="button"
                                :class="['l2t-like-btn', 'l2t-ripple-host', { liked: rev.liked }]"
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

        <!-- Platform Modal -->
        <div v-if="selectedPlatform" class="l2t-modal-backdrop" @click="selectedPlatform = null">
            <div class="l2t-modal-box" @click.stop>
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <div :style="{ width: '48px', height: '48px', borderRadius: '14px', background: selectedPlatform.bg, color: selectedPlatform.color, display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '24px' }">
                            <i :class="selectedPlatform.icon"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-bold" style="font-size: 20px; color: #064e3b;">Dịch vụ {{ selectedPlatform.name }}</h4>
                            <span style="font-size: 13px; color: #64748b;">Tự động 24/7 • Giá gốc</span>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-light rounded-circle" style="width: 32px; height: 32px;" @click="selectedPlatform = null">
                        <i class="ti ti-x"></i>
                    </button>
                </div>

                <div class="d-flex flex-column gap-2 my-3">
                    <div
                        v-for="(h, idx) in selectedPlatform.highlights"
                        :key="idx"
                        style="background: #f0fdf4; border: 1px solid #d1fae5; border-radius: 12px; padding: 10px 14px; font-size: 14px; color: #065f46; display: flex; align-items: center; gap: 10px;"
                    >
                        <i class="ti ti-circle-check-filled text-success" style="font-size: 18px;"></i>
                        <span>{{ h }}</span>
                    </div>
                </div>

                <Link
                    :href="isLoggedIn ? '/client/statistics' : '/auth/login'"
                    class="l2t-btn-solid l2t-ripple-host w-100 d-inline-flex align-items-center justify-content-center gap-2 mt-3"
                    style="padding: 12px 18px; font-size: 14.5px;"
                    @click="triggerRipple($event, 'rgba(255,255,255,0.35)')"
                >
                    <span>{{ isLoggedIn ? 'Đặt đơn ngay' : 'Đăng nhập để sử dụng' }}</span>
                    <i class="ti ti-arrow-right"></i>
                </Link>
            </div>
        </div>

        <!-- Write Review Modal -->
        <div v-if="showReviewModal" class="l2t-modal-backdrop" @click="showReviewModal = false">
            <div class="l2t-modal-box" @click.stop>
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-size: 19px; color: #064e3b;">Gửi đánh giá dịch vụ</h4>
                        <span style="font-size: 13px; color: #64748b;">Chia sẻ trải nghiệm thực tế của bạn</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-light rounded-circle" style="width: 32px; height: 32px;" @click="showReviewModal = false">
                        <i class="ti ti-x"></i>
                    </button>
                </div>

                <form @submit.prevent="handleSubmitReview">
                    <div class="mb-3 text-center py-2" style="background: #f0fdf4; border-radius: 12px;">
                        <button
                            v-for="star in 5"
                            :key="star"
                            type="button"
                            style="background: none; border: none; font-size: 28px; cursor: pointer;"
                            @mouseenter="reviewHoverStar = star"
                            @mouseleave="reviewHoverStar = 0"
                            @click="newReview.rating = star"
                        >
                            <i
                                :class="star <= (reviewHoverStar || newReview.rating) ? 'ti ti-star-filled' : 'ti ti-star'"
                                :style="{ color: star <= (reviewHoverStar || newReview.rating) ? '#f59e0b' : '#cbd5e1' }"
                            ></i>
                        </button>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13.5px;">Tên hiển thị</label>
                        <input v-model="newReview.name" type="text" class="form-control" placeholder="Ví dụ: Nguyễn Văn A" required />
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13.5px;">Dịch vụ đã sử dụng</label>
                        <select v-model="newReview.platform" class="form-select">
                            <option value="Facebook">Facebook</option>
                            <option value="TikTok">TikTok</option>
                            <option value="Instagram">Instagram</option>
                            <option value="YouTube">YouTube</option>
                            <option value="Telegram">Telegram</option>
                            <option value="Đại lý API">Đại lý API</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13.5px;">Nội dung đánh giá</label>
                        <textarea v-model="newReview.content" class="form-control" rows="3" placeholder="Nhập cảm nhận của bạn..." required />
                    </div>
                    <button type="submit" class="l2t-btn-solid w-100 border-0 d-inline-flex align-items-center justify-content-center gap-2" style="padding: 12px 18px; font-size: 14.5px;">
                        <i class="ti ti-send"></i>
                        <span>Đăng đánh giá ngay</span>
                    </button>
                </form>
            </div>
        </div>

        <div v-if="reviewSuccessToast" class="l2t-toast">
            <i class="ti ti-circle-check-filled text-success fs-18"></i>
            <span>Cảm ơn bạn đã gửi đánh giá!</span>
        </div>

        <!-- Ambient Snowfall & Floating Social Icons -->
        <LandingAmbientEffects theme="emerald" />

        <!-- FAQ Section -->
        <LandingFaqSection theme="emerald" :is-logged-in="isLoggedIn" />

        <!-- Footer -->
        <footer class="l2t-footer">
            <div class="l2t-container">
                <p class="mb-0">
                    Copyright © {{ new Date().getFullYear() }} <strong>{{ host || siteTitle }}</strong>. All rights reserved.
                </p>
            </div>
        </footer>

        <!-- Go To Top -->
        <a
            href="#top"
            :class="['l2t-go-top', 'l2t-ripple-host', { visible: scrolled }]"
            aria-label="Lên đầu trang"
            @click.prevent="triggerRipple($event, 'rgba(255,255,255,0.4)'); scrollToSection('top')"
        >
            <i class="ti ti-arrow-up"></i>
        </a>
    </div>
</template>

<style>

                /* ==========================================================
                   LANDING 2 — EMERALD & MIDNIGHT TEAL THEME
                   ========================================================== */
                .l2t-wrapper {
                    font-family: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
                    color: #0f172a;
                    background: #ffffff;
                    min-height: 100vh;
                    overflow-x: hidden;
                }
                .l2t-container {
                    width: 100%;
                    max-width: 1180px;
                    margin: 0 auto;
                    padding: 0 20px;
                }
                .l2t-ripple-host {
                    position: relative;
                    overflow: hidden;
                    user-select: none;
                    -webkit-tap-highlight-color: transparent;
                }
                .l2t-ripple-wave {
                    position: absolute;
                    border-radius: 50%;
                    transform: scale(0);
                    animation: l2tRipple 0.65s cubic-bezier(0.22, 1, 0.36, 1);
                    pointer-events: none;
                    z-index: 5;
                }
                @keyframes l2tRipple {
                    to { transform: scale(2.2); opacity: 0; }
                }

                /* Sparkle Burst */
                .l2t-sparkle-container {
                    position: fixed;
                    pointer-events: none;
                    z-index: 9999;
                }
                .l2t-sparkle-dot {
                    position: absolute;
                    width: 7px;
                    height: 7px;
                    border-radius: 50%;
                    animation: l2tSparkleFly 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
                }
                @keyframes l2tSparkleFly {
                    0% { transform: translate(0, 0) scale(1); opacity: 1; }
                    100% { transform: translate(var(--tx), var(--ty)) scale(0); opacity: 0; }
                }

                /* Header */
                .l2t-header {
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    z-index: 100;
                    padding: 16px 0;
                    transition: all 0.3s ease;
                }
                .l2t-header.scrolled {
                    background: rgba(255, 255, 255, 0.96);
                    backdrop-filter: blur(14px);
                    box-shadow: 0 6px 24px rgba(6, 78, 59, 0.08);
                    padding: 11px 0;
                }
                .l2t-header-inner {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 20px;
                }
                .l2t-brand {
                    display: inline-flex;
                    align-items: center;
                    gap: 10px;
                    text-decoration: none;
                    font-size: 20px;
                    font-weight: 800;
                    color: #ffffff;
                    letter-spacing: -0.3px;
                }
                .l2t-header.scrolled .l2t-brand { color: #065f46; }
                .l2t-brand img {
                    height: 40px;
                    max-width: 160px;
                    object-fit: contain;
                }
                .l2t-nav {
                    display: flex;
                    align-items: center;
                    gap: 28px;
                }
                .l2t-nav-link {
                    position: relative;
                    color: rgba(236, 253, 245, 0.9);
                    text-decoration: none;
                    font-size: 15px;
                    font-weight: 500;
                    cursor: pointer;
                    background: none;
                    border: none;
                    padding: 4px 0;
                    transition: color 0.2s;
                }
                .l2t-nav-link::after {
                    content: '';
                    position: absolute;
                    left: 0;
                    bottom: 0;
                    width: 0;
                    height: 2px;
                    background: #34d399;
                    transition: width 0.25s ease;
                }
                .l2t-nav-link:hover { color: #ffffff; }
                .l2t-nav-link:hover::after { width: 100%; }
                .l2t-header.scrolled .l2t-nav-link { color: #334155; }
                .l2t-header.scrolled .l2t-nav-link:hover { color: #059669; }
                .l2t-header.scrolled .l2t-nav-link::after { background: #059669; }

                .l2t-nav-actions {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                }
                .l2t-btn-outline {
                    padding: 9px 18px;
                    border-radius: 999px;
                    border: 1.5px solid rgba(167, 243, 208, 0.55);
                    color: #ffffff;
                    font-size: 14px;
                    font-weight: 600;
                    text-decoration: none;
                    transition: all 0.2s;
                }
                .l2t-btn-outline:hover {
                    background: rgba(255, 255, 255, 0.14);
                    transform: translateY(-2px);
                    color: #ffffff;
                }
                .l2t-btn-outline:active { transform: scale(0.95); }
                .l2t-header.scrolled .l2t-btn-outline {
                    border-color: #a7f3d0;
                    color: #065f46;
                    background: #ecfdf5;
                }
                .l2t-header.scrolled .l2t-btn-outline:hover {
                    border-color: #059669;
                    color: #047857;
                }
                .l2t-btn-solid {
                    padding: 10px 22px;
                    border-radius: 999px;
                    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                    color: #ffffff;
                    font-size: 14px;
                    font-weight: 600;
                    text-decoration: none;
                    box-shadow: 0 8px 20px rgba(16, 185, 129, 0.34);
                    transition: all 0.2s;
                }
                .l2t-btn-solid:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 12px 26px rgba(16, 185, 129, 0.44);
                    color: #ffffff;
                }
                .l2t-btn-solid:active { transform: scale(0.95); }
                .l2t-mobile-btn {
                    display: none;
                    background: rgba(255, 255, 255, 0.14);
                    border: 1px solid rgba(255, 255, 255, 0.25);
                    color: #ffffff;
                    width: 40px;
                    height: 40px;
                    border-radius: 10px;
                    font-size: 22px;
                    align-items: center;
                    justify-content: center;
                    cursor: pointer;
                }
                .l2t-header.scrolled .l2t-mobile-btn {
                    background: #ecfdf5;
                    border-color: #a7f3d0;
                    color: #065f46;
                }

                /* Hero — Emerald Midnight Mesh */
                .l2t-hero {
                    position: relative;
                    background: radial-gradient(circle at 18% 20%, #0f766e 0%, #064e3b 48%, #022c22 100%);
                    color: #ffffff;
                    padding: 142px 0 126px;
                    overflow: hidden;
                }
                .l2t-hero::before {
                    content: '';
                    position: absolute;
                    top: -110px;
                    right: -90px;
                    width: 460px;
                    height: 460px;
                    border-radius: 50%;
                    background: radial-gradient(circle, rgba(52, 211, 153, 0.28) 0%, transparent 70%);
                    pointer-events: none;
                }
                .l2t-hero::after {
                    content: '';
                    position: absolute;
                    bottom: -140px;
                    left: -100px;
                    width: 420px;
                    height: 420px;
                    border-radius: 50%;
                    background: radial-gradient(circle, rgba(251, 191, 36, 0.18) 0%, transparent 70%);
                    pointer-events: none;
                }
                .l2t-hero-grid {
                    position: relative;
                    z-index: 2;
                    display: grid;
                    grid-template-columns: 1.05fr 0.95fr;
                    align-items: center;
                    gap: 48px;
                }
                .l2t-hero-badge {
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    background: rgba(16, 185, 129, 0.2);
                    border: 1px solid rgba(110, 231, 183, 0.35);
                    padding: 6px 15px;
                    border-radius: 999px;
                    font-size: 13px;
                    font-weight: 600;
                    color: #a7f3d0;
                    margin-bottom: 20px;
                }
                .l2t-hero-title {
                    font-size: 44px;
                    font-weight: 800;
                    line-height: 1.2;
                    margin: 0 0 20px;
                    color: #ffffff;
                    letter-spacing: -0.5px;
                }
                .l2t-hero-text {
                    font-size: 16.5px;
                    line-height: 1.7;
                    color: rgba(209, 250, 229, 0.9);
                    margin: 0 0 32px;
                    max-width: 520px;
                }
                .l2t-hero-cta {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 14px;
                }
                .l2t-cta-primary {
                    position: relative;
                    overflow: hidden;
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    padding: 14px 28px;
                    border-radius: 999px;
                    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
                    color: #ffffff;
                    font-size: 16px;
                    font-weight: 700;
                    text-decoration: none;
                    box-shadow: 0 12px 28px rgba(245, 158, 11, 0.36);
                    transition: transform 0.2s, box-shadow 0.2s;
                }
                .l2t-cta-primary::before {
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
                .l2t-cta-primary:hover::before { left: 140%; }
                .l2t-cta-primary:hover {
                    transform: translateY(-3px);
                    box-shadow: 0 16px 34px rgba(245, 158, 11, 0.48);
                    color: #ffffff;
                }
                .l2t-cta-primary:active { transform: scale(0.95); }
                .l2t-cta-secondary {
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    padding: 14px 24px;
                    border-radius: 999px;
                    background: rgba(255, 255, 255, 0.1);
                    border: 1.5px solid rgba(167, 243, 208, 0.4);
                    color: #ffffff;
                    font-size: 15px;
                    font-weight: 600;
                    text-decoration: none;
                    transition: all 0.2s;
                }
                .l2t-cta-secondary:hover {
                    background: rgba(255, 255, 255, 0.2);
                    transform: translateY(-2px);
                    color: #ffffff;
                }
                .l2t-cta-secondary:active { transform: scale(0.95); }
                .l2t-float {
                    animation: l2tFloat 4.6s ease-in-out infinite;
                }
                @keyframes l2tFloat {
                    0%, 100% { transform: translateY(0px); }
                    50% { transform: translateY(-12px); }
                }
                .l2t-wave {
                    position: absolute;
                    bottom: -1px;
                    left: 0;
                    width: 100%;
                    line-height: 0;
                    z-index: 2;
                }

                /* Sections */
                .l2t-section { padding: 88px 0; }
                .l2t-section-mint { background: #f0fdf4; }
                .l2t-section-head {
                    text-align: center;
                    max-width: 640px;
                    margin: 0 auto 48px;
                }
                .l2t-section-title {
                    font-size: 32px;
                    font-weight: 800;
                    color: #064e3b;
                    margin: 0 0 12px;
                    letter-spacing: -0.3px;
                }
                .l2t-underline {
                    position: relative;
                    display: inline-block;
                    padding-bottom: 14px;
                }
                .l2t-underline::after {
                    content: '';
                    position: absolute;
                    bottom: 0;
                    left: 0;
                    width: 84px;
                    height: 5px;
                    border-radius: 99px;
                    background: linear-gradient(90deg, #10b981, #f59e0b);
                }
                .l2t-underline-center::after {
                    left: 50%;
                    transform: translateX(-50%);
                }
                .l2t-section-sub {
                    color: #475569;
                    font-size: 15.5px;
                    line-height: 1.6;
                    margin: 0;
                }

                /* Platform Cards */
                .l2t-platforms-grid {
                    display: grid;
                    grid-template-columns: repeat(3, 1fr);
                    gap: 22px;
                }
                .l2t-platform-card {
                    background: #ffffff;
                    border: 1.5px solid #d1fae5;
                    border-radius: 20px;
                    padding: 26px 24px;
                    cursor: pointer;
                    transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                                box-shadow 0.28s ease,
                                border-color 0.25s ease,
                                opacity 0.5s ease;
                    opacity: 0;
                    transform: translateY(24px);
                }
                .l2t-platform-card.revealed {
                    opacity: 1;
                    transform: translateY(0);
                }
                .l2t-platform-card:hover {
                    transform: translateY(-7px) scale(1.01);
                    box-shadow: 0 18px 36px rgba(5, 150, 105, 0.14);
                    border-color: #10b981;
                }
                .l2t-platform-card:active { transform: scale(0.96); }
                .l2t-platform-icon {
                    width: 52px;
                    height: 52px;
                    border-radius: 14px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 26px;
                    margin-bottom: 16px;
                    transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
                }
                .l2t-platform-card:hover .l2t-platform-icon {
                    transform: scale(1.14) rotate(-6deg);
                }
                .l2t-platform-card h3 {
                    font-size: 18px;
                    font-weight: 700;
                    margin: 0 0 8px;
                    color: #064e3b;
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                }
                .l2t-platform-arrow {
                    font-size: 16px;
                    color: #94a3b8;
                    transition: transform 0.25s ease, color 0.25s ease;
                }
                .l2t-platform-card:hover .l2t-platform-arrow {
                    transform: translateX(5px);
                    color: #059669;
                }
                .l2t-platform-card p {
                    font-size: 14px;
                    color: #64748b;
                    margin: 0;
                    line-height: 1.55;
                }

                /* About & Stats */
                .l2t-about-grid {
                    display: grid;
                    grid-template-columns: 0.95fr 1.05fr;
                    align-items: center;
                    gap: 56px;
                }
                .l2t-about-text {
                    font-size: 15.5px;
                    line-height: 1.75;
                    color: #475569;
                    margin: 0 0 16px;
                }
                .l2t-stats-grid {
                    display: grid;
                    grid-template-columns: repeat(3, 1fr);
                    gap: 16px;
                    margin-top: 28px;
                }
                .l2t-stat-card {
                    background: #ffffff;
                    border: 1.5px solid #d1fae5;
                    border-radius: 18px;
                    padding: 22px 14px;
                    text-align: center;
                    cursor: pointer;
                    box-shadow: 0 6px 20px rgba(6, 78, 59, 0.06);
                    transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
                }
                .l2t-stat-card::before {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: 0;
                    right: 0;
                    height: 3.5px;
                    background: var(--stat-color, #059669);
                    transform: scaleX(0);
                    transform-origin: left;
                    transition: transform 0.3s ease;
                }
                .l2t-stat-card:hover::before { transform: scaleX(1); }
                .l2t-stat-card:hover {
                    transform: translateY(-6px);
                    border-color: var(--stat-color, #059669);
                    box-shadow: 0 16px 32px rgba(5, 150, 105, 0.16);
                }
                .l2t-stat-card:active { transform: scale(0.93); }
                .l2t-stat-num {
                    font-size: 26px;
                    font-weight: 800;
                    color: var(--stat-color, #059669);
                    margin: 0 0 4px;
                }
                .l2t-stat-label {
                    font-size: 13.5px;
                    font-weight: 600;
                    color: #64748b;
                    margin: 0;
                }

                /* Features Grid */
                .l2t-features-grid {
                    display: grid;
                    grid-template-columns: repeat(4, 1fr);
                    gap: 20px;
                    margin-top: 48px;
                }
                .l2t-feature-card {
                    background: #ffffff;
                    border: 1.5px solid #d1fae5;
                    border-radius: 18px;
                    padding: 24px 20px;
                    cursor: pointer;
                    transition: all 0.28s cubic-bezier(0.22, 1, 0.36, 1);
                }
                .l2t-feature-card:hover,
                .l2t-feature-card.active {
                    transform: translateY(-6px);
                    border-color: #10b981;
                    box-shadow: 0 18px 34px rgba(5, 150, 105, 0.14);
                }
                .l2t-feature-card:active { transform: scale(0.95); }
                .l2t-feature-icon {
                    width: 46px;
                    height: 46px;
                    border-radius: 14px;
                    background: #ecfdf5;
                    color: #059669;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 22px;
                    margin-bottom: 14px;
                    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
                }
                .l2t-feature-card:hover .l2t-feature-icon,
                .l2t-feature-card.active .l2t-feature-icon {
                    background: linear-gradient(135deg, #10b981 0%, #0d9488 100%);
                    color: #ffffff;
                    transform: scale(1.12) rotate(-6deg);
                    box-shadow: 0 8px 18px rgba(16, 185, 129, 0.34);
                }
                .l2t-feature-card h4 {
                    font-size: 16px;
                    font-weight: 700;
                    margin: 0 0 6px;
                    color: #064e3b;
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                }
                .l2t-feature-card p {
                    font-size: 13.5px;
                    color: #64748b;
                    margin: 0;
                    line-height: 1.55;
                }
                .l2t-feature-extra {
                    margin-top: 12px;
                    padding-top: 12px;
                    border-top: 1px dashed #a7f3d0;
                    font-size: 12.5px;
                    color: #065f46;
                    line-height: 1.55;
                }

                /* Reviews */
                .l2t-rating-banner {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    justify-content: space-between;
                    gap: 20px;
                    background: linear-gradient(135deg, #ecfdf5 0%, #f0fdfa 100%);
                    border: 1.5px solid #a7f3d0;
                    border-radius: 20px;
                    padding: 24px 28px;
                    margin-bottom: 32px;
                }
                .l2t-rating-pill {
                    background: #ffffff;
                    border: 1px solid #a7f3d0;
                    border-radius: 999px;
                    padding: 6px 14px;
                    font-size: 13px;
                    font-weight: 600;
                    color: #065f46;
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                }
                .l2t-reviews-grid {
                    display: grid;
                    grid-template-columns: repeat(3, 1fr);
                    gap: 22px;
                }
                .l2t-review-card {
                    background: #ffffff;
                    border: 1.5px solid #d1fae5;
                    border-radius: 18px;
                    padding: 22px;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                    gap: 14px;
                    transition: all 0.25s ease;
                }
                .l2t-review-card:hover {
                    transform: translateY(-6px);
                    border-color: #10b981;
                    box-shadow: 0 16px 32px rgba(5, 150, 105, 0.12);
                }
                .l2t-like-btn {
                    display: inline-flex;
                    align-items: center;
                    gap: 5px;
                    padding: 5px 11px;
                    border-radius: 999px;
                    border: 1px solid #d1fae5;
                    background: #f0fdf4;
                    color: #065f46;
                    font-size: 12.5px;
                    font-weight: 600;
                    cursor: pointer;
                    transition: all 0.2s ease;
                }
                .l2t-like-btn:hover { border-color: #059669; background: #d1fae5; }
                .l2t-like-btn.liked { border-color: #059669; background: #059669; color: #ffffff; }

                /* Modal & Toast */
                .l2t-modal-backdrop {
                    position: fixed;
                    inset: 0;
                    background: rgba(2, 44, 34, 0.58);
                    backdrop-filter: blur(4px);
                    z-index: 300;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 20px;
                }
                .l2t-modal-box {
                    background: #ffffff;
                    border-radius: 22px;
                    max-width: 460px;
                    width: 100%;
                    padding: 28px;
                    box-shadow: 0 25px 60px rgba(2, 44, 34, 0.3);
                }
                .l2t-toast {
                    position: fixed;
                    bottom: 24px;
                    left: 50%;
                    transform: translateX(-50%);
                    background: #022c22;
                    color: #ffffff;
                    padding: 12px 22px;
                    border-radius: 999px;
                    font-size: 14px;
                    font-weight: 600;
                    z-index: 400;
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    box-shadow: 0 12px 30px rgba(2, 44, 34, 0.35);
                }

                /* Footer */
                .l2t-footer {
                    background: #022c22;
                    color: #a7f3d0;
                    padding: 34px 0;
                    text-align: center;
                    font-size: 14px;
                }
                .l2t-footer strong { color: #ffffff; }
                .l2t-go-top {
                    position: fixed;
                    right: 22px;
                    bottom: 22px;
                    width: 44px;
                    height: 44px;
                    border-radius: 999px;
                    background: #059669;
                    color: #ffffff;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 20px;
                    text-decoration: none;
                    box-shadow: 0 8px 20px rgba(5, 150, 105, 0.4);
                    opacity: 0;
                    pointer-events: none;
                    transition: all 0.25s ease;
                    z-index: 90;
                }
                .l2t-go-top.visible { opacity: 1; pointer-events: auto; }
                .l2t-go-top:hover { transform: translateY(-3px); color: #ffffff; }

                @media (max-width: 991px) {
                    .l2t-nav, .l2t-nav-actions { display: none; }
                    .l2t-mobile-btn { display: inline-flex; }
                    .l2t-hero { padding: 112px 0 90px; }
                    .l2t-hero-grid, .l2t-about-grid { grid-template-columns: 1fr; text-align: center; }
                    .l2t-hero-title { font-size: 32px; }
                    .l2t-hero-text { margin: 0 auto 28px; }
                    .l2t-hero-cta { justify-content: center; }
                    .l2t-underline::after { left: 50%; transform: translateX(-50%); }
                    .l2t-platforms-grid, .l2t-features-grid, .l2t-reviews-grid { grid-template-columns: repeat(2, 1fr); }
                }
                @media (max-width: 576px) {
                    .l2t-platforms-grid, .l2t-features-grid, .l2t-stats-grid, .l2t-reviews-grid { grid-template-columns: 1fr; }
                }
            
</style>
