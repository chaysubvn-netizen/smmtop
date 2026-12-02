<script setup>
import { Head, Link, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { useI18n } from "vue-i18n";
const { t } = useI18n();
import {
    ApiOutlined,
    BankOutlined,
    ArrowRightOutlined,
    CheckCircleFilled,
    ClockCircleOutlined,
    CustomerServiceOutlined,
    GlobalOutlined,
    MenuOutlined,
    RocketOutlined,
    SafetyCertificateOutlined,
    ShoppingCartOutlined,
    ThunderboltOutlined,
    UserOutlined,
} from "@ant-design/icons-vue";

const heroImage = '/images/landing-smm-hero.png';
const heroPlatforms = [
    { name: 'Facebook', logo: '/images/payments/facebook.svg' },
    { name: 'Instagram', logo: '/images/payments/instagram.svg' },
    { name: 'LinkedIn', logo: '/images/payments/linkedin.png' },
    { name: 'Spotify', logo: '/images/payments/spotify.svg' },
    { name: 'Telegram', logo: '/images/payments/telegram.svg' },
    { name: 'TikTok', logo: '/images/payments/tiktok.svg' },
];

const props = defineProps({
    siteName: String,
    logoUrl: String,
    seo: Object,
    og: Object,
    routes: Object,
    auth: Object,
    stats: Object,
    contact: Object,
    social: Object,
    blogPosts: { type: Array, default: () => [] },
});

const page = usePage();
const currentLocale = computed(() => page.props.preferences?.current_language || 'vi');
const intlLocale = computed(() => currentLocale.value === 'vi' ? 'vi-VN' : currentLocale.value);
const ogLocale = computed(() => currentLocale.value === 'vi' ? 'vi_VN' : currentLocale.value.replace('-', '_'));

const mobileOpen = ref(false);
const activePlatform = ref(0);
const landingPlatforms = [
    { id: 'facebook', name: 'Facebook', logo: '/images/payments/facebook.svg', color: '#0866ff', description: 'Build credibility with Facebook followers, page likes, reactions, comments, video views and engagement campaigns.' },
    { id: 'instagram', name: 'Instagram', logo: '/images/payments/instagram.svg', color: '#e4405f', description: 'Grow Instagram profiles with followers, likes, Reel views, story views, saves and targeted engagement.' },
    { id: 'youtube', name: 'YouTube', logo: '/images/payments/youtube.svg', color: '#ff0000', description: 'Promote YouTube channels with subscribers, views, watch time, likes, comments and Shorts engagement.' },
    { id: 'linkedin', name: 'LinkedIn', logo: '/images/payments/linkedin.png', color: '#0a66c2', description: 'Strengthen professional presence with LinkedIn followers, connections, reactions and post engagement.' },
    { id: 'x', name: 'X (Twitter)', logo: '/images/payments/x.svg', color: '#111111', description: 'Grow your X audience with followers, reposts, likes, impressions, video views and post engagement.' },
    { id: 'tiktok', name: 'TikTok', logo: '/images/payments/tiktok.svg', color: '#111111', description: 'Increase TikTok reach through followers, likes, video views, shares, comments and live-stream engagement.' },
    { id: 'telegram', name: 'Telegram', logo: '/images/payments/telegram.svg', color: '#26a5e4', description: 'Expand Telegram channels and groups with members, post views, reactions and poll participation.' },
    { id: 'spotify', name: 'Spotify', logo: '/images/payments/spotify.svg', color: '#1db954', description: 'Support Spotify releases with plays, followers, saves, playlist reach and monthly listeners.' },
    { id: 'soundcloud', name: 'SoundCloud', logo: '/images/payments/soundcloud.svg', color: '#ff5500', description: 'Increase SoundCloud plays, followers, likes, reposts and track engagement for artists and labels.' },
    { id: 'threads', name: 'Threads', logo: '/images/payments/threads.svg', color: '#111111', description: 'Build a stronger Threads profile with followers, likes, reposts, views and conversation engagement.' },
    { id: 'discord', name: 'Discord', logo: '/images/payments/discord.svg', color: '#5865f2', description: 'Grow Discord communities with server members and engagement solutions for active communities.' },
    { id: 'traffic', name: 'Website Traffic', logo: '/images/payments/traffic.svg', color: '#e37400', description: 'Drive targeted website visits with configurable locations, devices, referrers and campaign volumes.' },
    { id: 'shopee', name: 'Shopee', logo: '/images/payments/shopee.svg', color: '#ee4d2d', description: 'Improve Shopee visibility through followers, product likes, views and store engagement campaigns.' },
];
const currentLandingPlatform = computed(() => landingPlatforms[activePlatform.value] || landingPlatforms[0]);
const format = (value) => new Intl.NumberFormat(intlLocale.value).format(Number(value || 0));
const primaryUrl = computed(() =>
    props.auth?.isAuthenticated ? props.routes?.clientOrder : props.routes?.register,
);
const affiliateUrl = computed(() => props.auth?.isAuthenticated ? '/client/affiliate' : props.routes?.login);
const childPanelUrl = computed(() => props.auth?.isAuthenticated ? '/client/child-panel' : props.routes?.login);
const faqs = ref([
    { q: t('client.auth_landing_f9c1948a27b4'), a: t('client.auth_landing_d96f8d3a338f') },
    { q: t('client.auth_landing_7c22b6ea744d'), a: t('client.auth_landing_25282e6cd472') },
    { q: t('client.auth_landing_5fe64fd25690'), a: t('client.auth_landing_6d1300d6286a') },
    { q: t('client.auth_landing_ea00fe0586f3'), a: t('client.auth_landing_62b10d04207e') },
    { q: t('client.auth_landing_b14cffde5db0'), a: t('client.auth_landing_d7a07641be1e') },
]);
const structuredData = computed(() => {
    const canonical = props.seo?.canonical || (typeof window !== "undefined" ? window.location.origin : "");
    const sameAs = Object.values(props.social || {}).filter((url) => typeof url === "string" && url.startsWith("http"));
    return JSON.stringify({
        "@context": "https://schema.org",
        "@graph": [
            {
                "@type": "Organization",
                "@id": `${canonical}#organization`,
                name: props.siteName,
                url: canonical,
                logo: props.logoUrl ? { "@type": "ImageObject", url: props.logoUrl } : undefined,
                description: props.seo?.description,
                email: props.contact?.email || undefined,
                sameAs: sameAs.length ? sameAs : undefined,
            },
            {
                "@type": "WebSite",
                "@id": `${canonical}#website`,
                url: canonical,
                name: props.siteName,
                description: props.seo?.description,
                publisher: { "@id": `${canonical}#organization` },
                inLanguage: intlLocale.value,
            },
            {
                "@type": "Service",
                "@id": `${canonical}#service`,
                name: `Dịch vụ SMM - ${props.siteName}`,
                serviceType: "Social Media Marketing Services",
                provider: { "@id": `${canonical}#organization` },
                areaServed: "VN",
                url: `${canonical}#services`,
                description: props.seo?.description,
            },
            {
                "@type": "FAQPage",
                "@id": `${canonical}#faq`,
                mainEntity: faqs.value.map((item) => ({
                    "@type": "Question",
                    name: item.q,
                    acceptedAnswer: { "@type": "Answer", text: item.a },
                })),
            },
        ],
    });
});
const openFaq = ref(0);
const paymentMethods = [
    { name: "Visa", logo: "/images/payments/visa.svg" },
    { name: "Mastercard", logo: "/images/payments/mastercard.svg" },
    { name: "MoMo", logo: "/images/payments/momo.png" },
    { name: "ZaloPay", logo: "/images/payments/zalopay.png" },
    { name: "VNPay", logo: "/images/payments/vnpay.png" },
    { name: "Transfer", icon: BankOutlined },
    { name: "USDT", logo: "/images/payments/usdt.svg" },
    { name: "Perfect Money", badge: "PM" },
];
const advancedFeatures = [
    { icon: ApiOutlined, title: t('client.auth_landing_40c7caa8cdf9'), text: t('client.auth_landing_d3449091343b') },
    { icon: ShoppingCartOutlined, title: t('client.auth_landing_68ec006b65c6'), text: t('client.auth_landing_457f3f78be6d') },
    { icon: RocketOutlined, title: t('client.auth_landing_b5135b89ffce'), text: t('client.auth_landing_73b30f928fa5') },
    { icon: ClockCircleOutlined, title: t('client.auth_landing_de995292f6f2'), text: t('client.auth_landing_6d9ccb1639aa') },
    { icon: SafetyCertificateOutlined, title: t('client.auth_landing_8b9a51e62e04'), text: t('client.auth_landing_1ab1f2d4e0af') },
    { icon: CustomerServiceOutlined, title: t('client.auth_landing_6ed8a4116484'), text: t('client.auth_landing_e39ea52b9a60') },
];
const audiences = ["Agency marketing", t('client.auth_landing_0b70a4068f0d'), "Creator & Influencer", t('client.auth_landing_1353f67edfce'), t('client.auth_landing_3bac39b76b49'), t('client.auth_landing_30ead0ac3950')];
const testimonials = [
    { name: "Minh Anh", role: t('client.auth_landing_29e2e4d93e28'), text: t('client.auth_landing_4cca0a70168d') },
    { name: t('client.auth_landing_6c3b9d57a3ce'), role: "SMM Reseller", text: t('client.auth_landing_5f9b066b6d18') },
    { name: t('client.auth_landing_ce6d172b8722'), role: "Content Creator", text: t('client.auth_landing_c8b5e532aabf') },
];
const countries = [t('client.auth_landing_69fa3409f7ee'), t('client.auth_landing_20a5293f8381'), t('client.auth_landing_3f243f985b14'), t('client.auth_landing_b70ecd26ea6b'), "Indonesia", "Philippines"];
</script>

<template>

    <Head>
        <title>{{ seo?.title || siteName }}</title>
        <meta name="description" :content="seo?.description" />
        <meta name="keywords" :content="seo?.keywords" />
        <link rel="canonical" :href="seo?.canonical" />
        <meta property="og:title" :content="og?.title" />
        <meta property="og:description" :content="og?.description" />
        <meta property="og:image" :content="og?.image" />
        <meta property="og:type" content="website" />
        <meta property="og:locale" :content="ogLocale" />
        <meta name="twitter:card" content="summary_large_image" />
        <component :is="'script'" type="application/ld+json" v-text="structuredData" />
    </Head>

    <div class="landing">
        <header class="nav-wrap">
            <nav class="nav shell">
                <a href="#top" class="brand"><img :src="logoUrl" :alt="siteName" /><b v-if="!logoUrl">{{ siteName
                }}</b></a>
                <div class="nav-links" :class="{ open: mobileOpen }">
                    <a href="#top" @click="mobileOpen = false">{{ $t('client.auth_landing_738a4cd14852') }}</a>
                    <a href="#services" @click="mobileOpen = false">{{ $t('client.2c50939960ad') }}</a>
                    <a href="#why" @click="mobileOpen = false">{{ $t('client.auth_landing_1f64f42ea845') }}</a>
                    <a href="#faq" @click="mobileOpen = false">FAQ</a>
                    <a href="/api" @click="mobileOpen = false">API</a>
                    <a href="/blog" @click="mobileOpen = false">Blog</a>
                </div>
                <div class="nav-actions">
                    <Link :href="auth?.isAuthenticated ? routes?.clientOrder : routes?.login" class="sign-in">{{
                        auth?.isAuthenticated ? 'Bảng điều khiển' : 'Đăng nhập' }}</Link>
                    <Link v-if="!auth?.isAuthenticated" :href="routes?.register" class="button small">{{ $t('client.auth_landing_d07fbd12f4cb') }}</Link>
                    <button class="menu" @click="mobileOpen = !mobileOpen">
                        <MenuOutlined />
                    </button>
                </div>
            </nav>
        </header>

        <main id="top">
            <section class="hero">
                <div class="shell hero-grid">
                    <div class="hero-copy">
                        <span
                            class="font-geist letter-spacing-3 mb-2 inline-block rounded-lg border border-primary bg-transparent px-4 py-[6px] text-[12px] font-semibold tracking-widest text-primary dark:border-primary dark:bg-[#231f20] dark:text-primary-light">World's
                            #1 SMM PANEL</span>
                        <h1>{{ $t('client.auth_landing_895a1d9980a0') }} <em>{{ $t('client.auth_landing_7b4add3ba040') }}</em>{{ $t('client.auth_landing_8e9b47716d48') }}</h1>
                        <p>{{ seo?.description || `${siteName} cung cấp hệ sinh thái dịch vụ mạng xã hội dành cho
                            creator, doanh nghiệp, agency và reseller.` }}</p>
                        <div class="trust">
                            <CheckCircleFilled /> {{ $t('client.auth_landing_703ca08183d1') }} <CheckCircleFilled /> {{ $t('client.auth_landing_5e6a8fd36531') }} <CheckCircleFilled /> {{ $t('client.auth_landing_8bf249275ca7') }} </div>
                        <div class="hero-actions">
                            <Link :href="primaryUrl" class="button">{{ $t('client.auth_landing_6a435e3ddc53') }} <ArrowRightOutlined />
                            </Link>
                            <a href="#services" class="button outline">{{ $t('client.auth_landing_bb11c445ff40') }}</a>
                        </div>
                        <div class="mini-proof">
                            <div><b>{{ format(stats?.services) }}+</b><span>{{ $t('client.2c50939960ad') }}</span></div>
                            <div><b>{{ format(stats?.orders) }}+</b><span>{{ $t('client.auth_landing_0aba562fe097') }}</span></div>
                            <div><b>24/7</b><span>{{ $t('client.auth_landing_149b45253ab8') }}</span></div>
                        </div>
                    </div>
                    <div class="hero-visual">
                        <div class="orb"></div>
                        <img class="hero-image" :src="heroImage" :alt="$t('client.auth_landing_c51463ff3173')" />
                        <div class="float-card speed">
                            <ThunderboltOutlined /><span><b>{{ $t('client.auth_landing_e0ce3daf3c2a') }}</b><small>{{ $t('client.auth_landing_451f327eb298') }}</small></span>
                        </div>
                        <div class="float-card secure">
                            <SafetyCertificateOutlined /><span><b>{{ $t('client.auth_landing_62b5831a1277') }}</b><small>{{ $t('client.auth_landing_5d2d898b434b') }}</small></span>
                        </div>
                        <div class="hero-platforms" :aria-label="$t('client.auth_landing_65dfc14fdaa9')">
                            <span v-for="platform in heroPlatforms" :key="platform.name" :title="platform.name">
                                <img :src="platform.logo" :alt="`${platform.name} logo`" />
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="stats-band">
                <div class="shell stats-grid">
                    <div>
                        <UserOutlined /><span><small>{{ $t('client.auth_landing_0f366f2fccb4') }}</small><b>21,143+</b></span>
                    </div>
                    <div>
                        <ShoppingCartOutlined /><span><small>{{ $t('client.auth_landing_59d3cc90a5f1') }}</small><b>9.077.293</b></span>
                    </div>
                    <div>
                        <CheckCircleFilled /><span><small>{{ $t('client.auth_landing_f15252046091') }}</small><b>7.796.005

                            </b></span>
                    </div>
                    <div>
                        <GlobalOutlined /><span><small>{{ $t('client.4676be0dabe4') }}</small><b>{{ format(landingPlatforms.length) }}+</b></span>
                    </div>
                </div>
            </section>

            <section id="services" class="section services-section">
                <div class="services-glow top"></div>
                <div class="shell">
                    <div class="services-heading">
                        <span class="services-kicker">SMM PANEL SERVICES</span>
                        <h2>Social media growth for <em>every major platform</em></h2>
                        <p>Select a platform to explore a dedicated growth solution for creators, resellers and businesses.</p>
                    </div>
                    <div class="platform-tabs" role="tablist" aria-label="Social media platforms">
                        <button v-for="(platform, index) in landingPlatforms" :key="platform.id" type="button"
                            role="tab" :aria-selected="index === activePlatform" :class="{ active: index === activePlatform }"
                            :style="index === activePlatform ? { '--platform-color': platform.color } : null"
                            @click="activePlatform = index">
                            <img :src="platform.logo" :alt="`${platform.name} logo`" />
                            <span>{{ platform.name }}</span>
                        </button>
                    </div>
                    <div class="platform-showcase" :style="{ '--platform-color': currentLandingPlatform.color }">
                        <div class="platform-scene">
                            <img class="platform-presenter" :src="'/images/services/platform-presenter-v1.png'" alt="Social media marketing specialist" />
                            <div class="platform-brand-badge"><img :src="currentLandingPlatform.logo" :alt="`${currentLandingPlatform.name} logo`" /></div>
                        </div>
                        <div class="platform-copy">
                            <span>{{ currentLandingPlatform.name }}</span>
                            <h3>{{ currentLandingPlatform.name }} SMM Panel</h3>
                            <p>{{ currentLandingPlatform.description }}</p>
                            <ul><li><CheckCircleFilled /> Fast automated delivery</li><li><CheckCircleFilled /> Clear limits and pricing</li><li><CheckCircleFilled /> Available around the clock</li></ul>
                            <Link :href="primaryUrl" class="button">View {{ currentLandingPlatform.name }} services <ArrowRightOutlined /></Link>
                        </div>
                    </div>
                    <div class="services-more"><Link :href="primaryUrl" class="button outline">View more services and prices</Link></div>
                </div>
                <div class="services-glow bottom"></div>
            </section>

            <section id="why" class="section why-section">
                <div class="shell why-grid">
                    <div class="why-copy">
                        <div class="section-head left"><span>{{ $t('client.auth_landing_b35ad1659dfe') }} {{ siteName }}</span>
                            <h2>{{ $t('client.auth_landing_99a206546e30') }}</h2>
                            <p>{{ $t('client.auth_landing_f6010fb04466') }}</p>
                        </div>
                        <Link :href="primaryUrl" class="button">{{ $t('client.auth_landing_18211af3ef71') }} <ArrowRightOutlined />
                        </Link>
                    </div>
                    <div class="feature-grid">
                        <article>
                            <ClockCircleOutlined />
                            <h3>{{ $t('client.auth_landing_f4d0d8ecf71a') }}</h3>
                            <p>{{ $t('client.auth_landing_b88072ab7ca5') }}</p>
                        </article>
                        <article>
                            <ApiOutlined />
                            <h3>API cho reseller</h3>
                            <p>{{ $t('client.auth_landing_5ed5b001f9f5') }}</p>
                        </article>
                        <article>
                            <CustomerServiceOutlined />
                            <h3>{{ $t('client.auth_landing_e36a5bbe62b3') }}</h3>
                            <p>{{ $t('client.auth_landing_fdac3a3dff33') }}</p>
                        </article>
                        <article>
                            <SafetyCertificateOutlined />
                            <h3>{{ $t('client.auth_landing_5d5d575a5b02') }}</h3>
                            <p>{{ $t('client.auth_landing_720bf24c5ae2') }}</p>
                        </article>
                    </div>
                </div>
            </section>

            <section class="section payment-section">
                <div class="shell payment-layout">
                    <div class="section-head left"><span>{{ $t('client.auth_landing_1ea800ec7452') }}</span>
                        <h2>{{ $t('client.auth_landing_8c5c323be253') }}</h2>
                        <p>{{ $t('client.auth_landing_e2633c17ed07') }}</p>
                        <Link :href="primaryUrl" class="text-link">{{ $t('client.auth_landing_e6469afc8526') }} <ArrowRightOutlined />
                        </Link>
                    </div>
                    <div class="payment-cloud"><span v-for="method in paymentMethods" :key="method.name"
                            class="payment-method">
                            <img v-if="method.logo" :src="method.logo" :alt="`${method.name} logo`" loading="lazy" />
                            <component :is="method.icon" v-else-if="method.icon" class="payment-icon" />
                            <b v-else class="payment-badge">{{ method.badge }}</b>
                            <small>{{ method.name }}</small>
                        </span>
                    </div>
                </div>
            </section>

            <section id="features" class="section advanced-section">
                <div class="shell">
                    <div class="section-head"><span>{{ $t('client.auth_landing_8b812933693a') }}</span>
                        <h2>{{ $t('client.auth_landing_a1c7ebeb1685') }} <em>{{ $t('client.auth_landing_825060b53554') }}</em></h2>
                        <p>{{ $t('client.auth_landing_6bd1fdf1f6eb') }}</p>
                    </div>
                    <div class="advanced-grid">
                        <article v-for="item in advancedFeatures" :key="item.title">
                            <component :is="item.icon" />
                            <h3>{{ item.title }}</h3>
                            <p>{{ item.text }}</p>
                        </article>
                    </div>
                </div>
            </section>

            <section class="section about-section">
                <div class="shell about-grid">
                    <div>
                        <div class="section-head left"><span>{{ $t('client.auth_landing_08fe65b5bd43') }}</span>
                            <h2>{{ $t('client.auth_landing_011076079165') }}</h2>
                            <p>{{ siteName }} {{ $t('client.auth_landing_a9ba5a587869') }}</p>
                        </div>
                        <Link :href="primaryUrl" class="button">{{ $t('client.auth_landing_ac98c634aec7') }} <ArrowRightOutlined />
                        </Link>
                    </div>
                    <div class="about-points">
                        <div><b>24/7</b><span>{{ $t('client.auth_landing_edd031720e9a') }}</span></div>
                        <div><b>{{ format(stats?.services) }}+</b><span>{{ $t('client.auth_landing_3ebb70007c23') }}</span></div>
                        <div><b>{{ format(stats?.completed) }}+</b><span>{{ $t('client.auth_landing_f15252046091') }}</span></div>
                        <div><b>API</b><span>{{ $t('client.auth_landing_a1d4a07e1bd2') }}</span></div>
                    </div>
                </div>
            </section>

            <section class="section audience-section">
                <div class="shell">
                    <div class="section-head"><span>{{ $t('client.auth_landing_26b531714985') }}</span>
                        <h2>{{ $t('client.auth_landing_0f5fc28e6aa7') }} <em>{{ $t('client.auth_landing_68faf22cbcdd') }}</em></h2>
                    </div>
                    <div class="audience-grid">
                        <article v-for="(item, index) in audiences" :key="item"><i>{{ String(index + 1).padStart(2, '0')
                        }}</i><b>{{ item }}</b>
                            <ArrowRightOutlined />
                        </article>
                    </div>
                </div>
            </section>

            <section class="section earn-section">
                <div class="shell affiliate-layout">
                    <div class="affiliate-copy">
                        <div class="affiliate-sparkles" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
                        <span class="affiliate-kicker">Affiliate &amp; Child Panel</span>
                        <h2>Earn With Reseller, Affiliate &amp; <em>Child Panel</em></h2>
                        <p>Three ways to earn with no upfront investment needed. Resellers bring the customers, and we handle the orders. Affiliates earn commission on every successful referral, while child panel owners receive a fully branded SMM panel with no technical setup.</p>
                        <p>Set your own prices, grow your customer base and reach our team through support tickets whenever you need help.</p>
                        <div class="affiliate-actions">
                            <Link :href="affiliateUrl" class="button"><ArrowRightOutlined /> Join Affiliate Program</Link>
                            <Link :href="childPanelUrl" class="affiliate-secondary">Explore Child Panel <ArrowRightOutlined /></Link>
                        </div>
                    </div>
                    <div class="affiliate-visual">
                        <img :src="'/images/services/affiliate-child-panel-v2.png'" alt="Affiliate and child panel program" loading="lazy" />
                    </div>
                </div>
            </section>

            <section class="section review-section">
                <div class="shell">
                    <div class="section-head"><span>{{ $t('client.auth_landing_30eb7187a14f') }}</span>
                        <h2>{{ $t('client.auth_landing_dd7eb6ddd151') }}</h2>
                    </div>
                    <div class="review-grid">
                        <article v-for="item in testimonials" :key="item.name">
                            <div class="stars">★★★★★</div>
                            <p>“{{ item.text }}”</p><b>{{ item.name }}</b><small>{{ item.role }}</small>
                        </article>
                    </div>
                    <div class="country-strip"><span>{{ $t('client.auth_landing_fd2a495352f4') }}</span><b v-for="country in countries"
                            :key="country">{{ country }}</b></div>
                </div>
            </section>
            <section v-if="blogPosts.length" id="blog" class="section blog-section">
                <div class="shell">
                    <div class="blog-heading"><div class="blog-sparkles" aria-hidden="true"><i></i><i></i><i></i><i></i></div><span class="blog-kicker">Our Blogs</span><h2>Recently Posted <em>Blog</em></h2><p>Discover the latest articles, guides and insights from {{ siteName }}.</p></div>
                    <div class="blog-grid">
                        <article v-for="post in blogPosts" :key="post.id" class="blog-card">
                            <Link :href="post.url" class="blog-image-link"><img v-if="post.thumbnail" :src="post.thumbnail" :alt="post.title" loading="lazy" /><div v-else class="blog-image-placeholder">{{ siteName }}</div><time>{{ post.published_at }}</time></Link>
                            <div class="blog-meta"><span>{{ post.category }}</span><b>BY {{ siteName }}</b></div>
                            <h3><Link :href="post.url">{{ post.title }}</Link></h3><p>{{ post.excerpt }}</p>
                            <Link :href="post.url" class="blog-read-more">Read More <ArrowRightOutlined /></Link>
                        </article>
                    </div>
                    <div class="blog-all"><a href="/blog" class="button">View Our All Blog Post <ArrowRightOutlined /></a></div>
                </div>
            </section>            <section class="section steps-section">
                <div class="shell">
                    <div class="section-head"><span>{{ $t('client.auth_landing_1f9f9eb899e7') }}</span>
                        <h2>{{ $t('client.auth_landing_06f96320742b') }}</h2>
                    </div>
                    <div class="steps">
                        <article><i>01</i>
                            <h3>{{ $t('client.auth_landing_98f4b91a8809') }}</h3>
                            <p>{{ $t('client.auth_landing_86878e06c4f3') }}</p>
                        </article><span></span>
                        <article><i>02</i>
                            <h3>{{ $t('client.auth_landing_6336926f0909') }}</h3>
                            <p>{{ $t('client.auth_landing_2e43408c8cec') }}</p>
                        </article><span></span>
                        <article><i>03</i>
                            <h3>{{ $t('client.auth_landing_01abc8f885dd') }}</h3>
                            <p>{{ $t('client.auth_landing_c621fd8b8939') }}</p>
                        </article>
                    </div>
                </div>
            </section>

            <section id="faq" class="section faq-section">
                <div class="shell faq-grid">
                    <div class="section-head left"><span>{{ $t('client.auth_landing_91bb5bcf9b2f') }}</span>
                        <h2>{{ $t('client.auth_landing_9ef7b2b431a8') }}</h2>
                        <p>{{ $t('client.auth_landing_575ea7820191') }}</p><a v-if="contact?.email"
                            :href="`mailto:${contact.email}`" class="text-link">{{ $t('client.auth_landing_554c1a63096e') }} <ArrowRightOutlined />
                        </a>
                    </div>
                    <div class="accordion">
                        <article v-for="(item, index) in faqs" :key="item.q" :class="{ open: openFaq === index }">
                            <button @click="openFaq = openFaq === index ? -1 : index"><b>{{ item.q }}</b><i>{{ openFaq
                                === index ?
                                '−' : '+' }}</i></button>
                            <p v-show="openFaq === index">{{ item.a }}</p>
                        </article>
                    </div>
                </div>
            </section>

            <section class="cta">
                <div class="shell cta-box">
                    <div><span>{{ $t('client.auth_landing_007ac60ca332') }}</span>
                        <h2>{{ $t('client.auth_landing_a5f6fb8cda99') }} {{ siteName }} {{ $t('client.auth_landing_ad270df6fcc0') }}</h2>
                        <p>{{ $t('client.auth_landing_42a6046e318d') }}</p>
                    </div>
                    <Link :href="primaryUrl" class="button white">{{ auth?.isAuthenticated ? 'Đi tới bảng điều khiển' :
                        'Tạo tài khoản miễn phí' }}
                        <ArrowRightOutlined />
                    </Link>
                </div>
            </section>
        </main>

        <footer>
            <div class="shell footer-grid">
                <div><a href="#top" class="brand footer-brand"><img :src="logoUrl" :alt="siteName" /></a>
                    <p>{{ $t('client.auth_landing_ea781115df5d') }}</p>
                </div>
                <div><b>{{ $t('client.auth_landing_2dcfd93c9baf') }}</b><a href="#services">{{ $t('client.2c50939960ad') }}</a><a href="#why">{{ $t('client.auth_landing_1f64f42ea845') }}</a><a href="/blog">Blog</a>
                </div>
                <div><b>{{ $t('client.ed2a55ae3bd5') }}</b><a href="#faq">FAQ</a>
                    <Link :href="routes?.terms">{{ $t('client.auth_landing_a60647a1e9db') }}</Link><a v-if="contact?.email"
                        :href="`mailto:${contact.email}`">{{ contact.email }}</a>
                </div>
                <div><b>{{ $t('client.auth_landing_4a60abe52524') }}</b>
                    <Link :href="routes?.login">{{ $t('client.auth_landing_1d5caf099ff0') }}</Link>
                    <Link :href="routes?.register">{{ $t('client.auth_landing_d07fbd12f4cb') }}</Link>
                </div>
            </div>
            <div class="shell copyright">© {{ new Date().getFullYear() }} {{ siteName }}. All rights reserved.</div>
        </footer>
    </div>
</template>

<style scoped>
@font-face {
    font-family: 'Landing Inter';
    src: url('/frontend/template/frontend/fonts/inter/Inter-roman.var32a8.woff2@v=3.18') format('woff2');
    font-style: normal;
    font-weight: 100 900;
    font-display: swap
}

@font-face {
    font-family: 'Landing Inter';
    src: url('/frontend/template/frontend/fonts/inter/Inter-italic.var32a8.woff2@v=3.18') format('woff2');
    font-style: italic;
    font-weight: 100 900;
    font-display: swap
}

* {
    box-sizing: border-box
}

.landing {
    --orange: #ff6b19;
    --orange2: #ff923e;
    --ink: #211b18;
    --cream: #fff8ef;
    --line: #f0d9c7;
    --muted: #6f625b;
    min-height: 100vh;
    color: var(--ink);
    background: #fff;
    font-family: 'Landing Inter', 'Segoe UI', Arial, sans-serif;
    font-synthesis: none
}

.shell {
    width: min(1180px, calc(100% - 40px));
    margin: auto
}

.nav-wrap {
    position: sticky;
    top: 0;
    z-index: 50;
    border-top: 3px solid var(--orange);
    border-bottom: 1px solid #eadfd5;
    background: #fffaf4eF;
    backdrop-filter: blur(14px)
}

.nav {
    height: 76px;
    display: flex;
    align-items: center;
    justify-content: space-between
}

.brand {
    display: flex;
    align-items: center;
    color: var(--ink);
    text-decoration: none
}

.brand img {
    max-width: 180px;
    max-height: 47px;
    object-fit: contain
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 33px
}

.nav-links a,
.sign-in {
    color: #312824;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600
}

.nav-links a:hover,
.sign-in:hover {
    color: var(--orange)
}

.nav-actions {
    display: flex;
    align-items: center;
    gap: 17px
}

.button {
    display: inline-flex;
    min-height: 48px;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 0 24px;
    border: 1px solid var(--orange);
    border-radius: 10px;
    background: linear-gradient(135deg, var(--orange), var(--orange2));
    box-shadow: 0 10px 25px #ff6b1926;
    color: #fff;
    text-decoration: none;
    font-weight: 700;
    transition: .25s
}

.button:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 30px #ff6b1933;
    color: #fff
}

.button.small {
    min-height: 40px;
    padding: 0 18px
}

.button.outline {
    background: transparent;
    box-shadow: none;
    color: var(--orange)
}

.button.white {
    border-color: #fff;
    background: #fff;
    color: var(--orange);
    box-shadow: none
}

.menu {
    display: none;
    border: 0;
    background: transparent;
    font-size: 21px
}

.hero {
    position: relative;
    overflow: hidden;
    background: radial-gradient(circle at 85% 40%, #ffd7ba 0, transparent 27%), linear-gradient(180deg, #fff9f2, #fff5e9);
    border-bottom: 1px solid #f5dfcf
}

.hero:before {
    content: "";
    position: absolute;
    inset: 0;
    background-image: linear-gradient(#efcdb833 1px, transparent 1px), linear-gradient(90deg, #efcdb833 1px, transparent 1px);
    background-size: 60px 60px;
    mask-image: linear-gradient(to bottom, transparent, #000 40%, transparent)
}

.hero-grid {
    position: relative;
    display: grid;
    min-height: 690px;
    grid-template-columns: 1.02fr .98fr;
    align-items: center;
    gap: 35px;
    padding-block: 70px
}

.eyebrow,
.section-head>span,
.cta-box>div>span {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    color: var(--orange);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.4px
}

.eyebrow span {
    width: 26px;
    height: 3px;
    border-radius: 3px;
    background: var(--orange)
}

.hero h1 {
    max-width: 670px;
    margin: 18px 0;
    font-size: 54px;
    line-height: 1.13;
    letter-spacing: -2.5px
}

.hero h1 em,
.section-head h2 em {
    color: var(--orange);
    font-style: normal
}

.hero-copy>p {
    max-width: 650px;
    color: var(--muted);
    font-size: 16px;
    line-height: 1.75
}

.trust {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 7px 16px;
    margin: 22px 0;
    color: #4c413b;
    font-size: 12px;
    font-weight: 600
}

.trust .anticon {
    color: #22a06b
}

.hero-actions {
    display: flex;
    gap: 13px
}

.mini-proof {
    display: flex;
    gap: 36px;
    margin-top: 34px
}

.mini-proof div {
    display: flex;
    flex-direction: column
}

.mini-proof b {
    font-size: 20px
}

.mini-proof span {
    color: var(--muted);
    font-size: 11px
}

.hero-visual {
    position: relative;
    display: grid;
    place-items: center;
    align-self: stretch
}

.hero-image {
    position: relative;
    z-index: 2;
    width: min(610px, 110%);
    max-height: 620px;
    object-fit: contain;
    filter: drop-shadow(0 25px 30px #9a4a1922)
}

.orb {
    position: absolute;
    width: 440px;
    height: 440px;
    border: 1px solid #ff9a594d;
    border-radius: 50%;
    background: radial-gradient(circle, #ffd7b0 0, #fff1e100 68%)
}

.float-card {
    position: absolute;
    z-index: 3;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 15px;
    border: 1px solid #fff;
    border-radius: 12px;
    background: #fffffff2;
    box-shadow: 0 15px 35px #5d2c151f
}

.float-card>.anticon {
    display: grid;
    width: 34px;
    height: 34px;
    place-items: center;
    border-radius: 9px;
    background: #fff0e5;
    color: var(--orange)
}

.float-card span {
    display: flex;
    flex-direction: column
}

.float-card b {
    font-size: 12px
}

.float-card small {
    color: var(--muted);
    font-size: 10px
}

.hero-platforms {
    position: absolute;
    z-index: 5;
    bottom: -6px;
    left: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    width: max-content;
    max-width: calc(100% - 24px);
    padding: 12px 18px;
    border: 1px solid #fff;
    border-radius: 22px;
    background: #fffaf4f2;
    box-shadow: 0 18px 38px #5d2c1524;
    backdrop-filter: blur(12px);
    transform: translateX(-50%)
}

.hero-platforms span {
    display: grid;
    width: 48px;
    height: 48px;
    flex: 0 0 48px;
    place-items: center;
    border: 1px solid #f3e2d6;
    border-radius: 13px;
    background: #fff;
    box-shadow: 0 5px 12px #5d2c1514
}

.hero-platforms img {
    width: 30px;
    height: 30px;
    object-fit: contain
}

.hero-platforms span {
    animation: platform-bounce 2.4s ease-in-out infinite;
    animation-delay: calc(var(--platform-index, 0) * .14s)
}

.hero-platforms span:nth-child(1) { --platform-index: 0 }
.hero-platforms span:nth-child(2) { --platform-index: 1 }
.hero-platforms span:nth-child(3) { --platform-index: 2 }
.hero-platforms span:nth-child(4) { --platform-index: 3 }
.hero-platforms span:nth-child(5) { --platform-index: 4 }
.hero-platforms span:nth-child(6) { --platform-index: 5 }

.hero-platforms:hover span {
    animation-play-state: paused
}

@keyframes platform-bounce {
    0%, 12%, 100% { transform: translateY(0) }
    6% { transform: translateY(-9px) }
}

@media (prefers-reduced-motion: reduce) {
    .hero-platforms span { animation: none }
}

.float-card.speed {
    top: 25%;
    left: 0
}

.float-card.secure {
    right: 0;
    bottom: 20%
}

.stats-band {
    background: #211b18;
    color: #fff
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr)
}

.stats-grid>div {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 13px;
    padding: 26px;
    border-right: 1px solid #ffffff17
}

.stats-grid>div:last-child {
    border: 0
}

.stats-grid .anticon {
    color: var(--orange2);
    font-size: 25px
}

.stats-grid span {
    display: flex;
    flex-direction: column
}

.stats-grid small {
    color: #c6bab4;
    font-size: 10px
}

.stats-grid b {
    font-size: 20px
}

.section {
    padding: 100px 0
}

.section-head {
    max-width: 720px;
    margin: 0 auto 45px;
    text-align: center
}

.section-head.left {
    margin: 0;
    text-align: left
}

.section-head h2 {
    margin: 12px 0;
    color: var(--ink);
    font-size: 38px;
    line-height: 1.25;
    letter-spacing: -1.4px
}

.section-head p {
    color: var(--muted);
    line-height: 1.7
}

.services-section {
    background: #fff
}

.platform-tabs {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 9px;
    margin-bottom: 30px
}

.platform-tabs button {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 11px 17px;
    border: 1px solid var(--line);
    border-radius: 9px;
    background: #fffaf6;
    color: #40352f;
    font: 600 13px inherit;
    cursor: pointer
}

.platform-tabs button.active {
    border-color: var(--orange);
    background: var(--orange);
    color: #fff;
    box-shadow: 0 9px 20px #ff6b1926
}

.platform-tabs img {
    width: 20px;
    height: 20px;
    object-fit: contain;
    border-radius: 50%
}

.service-showcase {
    display: grid;
    grid-template-columns: .82fr 1.18fr;
    overflow: hidden;
    border: 1px solid var(--line);
    border-radius: 22px;
    background: linear-gradient(135deg, #fff9f2, #fff);
    box-shadow: 0 24px 55px #6e31100d
}

.showcase-intro {
    padding: 45px;
    background: linear-gradient(145deg, #291f1b, #3b2820);
    color: #fff
}

.showcase-intro>span {
    color: #ffb17c;
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase
}

.showcase-intro h3 {
    margin: 13px 0;
    font-size: 28px
}

.showcase-intro p {
    color: #d4c8c3;
    line-height: 1.7
}

.text-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 12px;
    color: var(--orange);
    text-decoration: none;
    font-weight: 700
}

.service-list {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1px;
    background: var(--line)
}

.service-item {
    display: grid;
    grid-template-columns: 42px 1fr auto;
    align-items: center;
    gap: 12px;
    padding: 19px;
    background: #fff
}

.service-icon {
    display: grid;
    width: 42px;
    height: 42px;
    place-items: center;
    border-radius: 11px;
    background: #fff0e6;
    color: var(--orange)
}

.service-item div:nth-child(2) {
    display: flex;
    min-width: 0;
    flex-direction: column
}

.service-item b {
    display: -webkit-box;
    overflow: hidden;
    font-size: 12px;
    line-height: 1.45;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2
}

.service-item small {
    margin-top: 4px;
    color: var(--orange);
    font-size: 10px
}

.service-item>.anticon {
    color: #b8aaa1
}

.empty-services {
    grid-column: 1/-1;
    padding: 50px;
    background: #fff;
    text-align: center
}

.services-section {
    position: relative;
    overflow: hidden;
    background: radial-gradient(circle at 50% 45%, #fff4e9 0, #fff 52%);
}

.services-glow {
    position: absolute;
    right: 0;
    left: 0;
    height: 1px;
    background: linear-gradient(90deg, transparent, var(--orange), transparent);
    box-shadow: 0 4px 16px #ff6b1966
}

.services-glow.top { top: 0 }
.services-glow.bottom { bottom: 0 }

.services-heading {
    max-width: 800px;
    margin: 0 auto 42px;
    text-align: center
}

.services-kicker {
    display: inline-block;
    padding: 7px 15px;
    border: 1px solid var(--orange);
    border-radius: 8px;
    background: #fff6ed;
    color: var(--orange);
    font-size: 11px;
    font-weight: 800
}

.services-heading h2 {
    margin: 16px 0 12px;
    font-size: 38px;
    line-height: 1.25;
    letter-spacing: 0
}

.services-heading h2 em { color: var(--orange); font-style: normal }
.services-heading p { color: var(--muted); line-height: 1.7 }

.platform-tabs {
    display: flex;
    max-width: 100%;
    justify-content: center;
    gap: 8px;
    margin-bottom: 38px;
    overflow-x: auto;
    padding: 5px 2px 10px
}

.platform-tabs button {
    display: inline-flex;
    min-height: 44px;
    flex: 0 0 auto;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border: 1px solid var(--line);
    border-radius: 8px;
    background: #fff;
    color: #40352f;
    font: 600 14px inherit;
    cursor: pointer;
    transition: .2s
}

.platform-tabs button.active {
    border-color: var(--orange);
    background: var(--orange);
    color: #fff;
    box-shadow: 0 9px 20px #ff6b1926
}

.platform-tabs img {
    width: 26px;
    height: 26px;
    padding: 3px;
    border: 1px solid #e9e2dc;
    border-radius: 7px;
    background: #fff;
    object-fit: contain
}

.platform-showcase {
    display: grid;
    min-height: 430px;
    grid-template-columns: 1fr 1fr;
    overflow: hidden;
    border: 1px solid #efd7c7;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 25px 60px #71351112
}

.platform-art {
    position: relative;
    display: grid;
    min-height: 430px;
    place-items: center;
    overflow: hidden;
    background: linear-gradient(145deg, #211a17, #41291f)
}

.platform-art::before {
    content: '';
    position: absolute;
    width: 330px;
    height: 330px;
    border: 1px solid #ffb27d55;
    border-radius: 50%;
    box-shadow: 0 0 80px #ff6b1933
}

.platform-logo-ring {
    position: relative;
    z-index: 2;
    display: grid;
    width: 150px;
    height: 150px;
    place-items: center;
    border: 1px solid #ffffff55;
    border-radius: 28px;
    background: #fff;
    box-shadow: 0 24px 55px #0005;
    transform: rotate(-4deg)
}

.platform-logo-ring img { width: 86px; height: 86px; object-fit: contain }

.platform-service-pills {
    position: absolute;
    right: 24px;
    bottom: 25px;
    left: 24px;
    z-index: 2;
    display: flex;
    gap: 7px;
    overflow: hidden
}

.platform-service-pills span {
    max-width: 33.333%;
    overflow: hidden;
    padding: 8px 10px;
    border: 1px solid #ffffff3d;
    border-radius: 6px;
    background: #ffffff17;
    color: #fff;
    font-size: 10px;
    text-overflow: ellipsis;
    white-space: nowrap;
    backdrop-filter: blur(8px)
}

.platform-copy { display: flex; justify-content: center; flex-direction: column; padding: 50px }
.platform-copy>span { color: var(--orange); font-size: 12px; font-weight: 800; text-transform: uppercase }
.platform-copy h3 { margin: 12px 0 16px; font-size: 31px; letter-spacing: 0 }
.platform-copy p { margin: 0; color: var(--muted); line-height: 1.75 }
.platform-metrics { display: flex; gap: 38px; margin: 25px 0 }
.platform-metrics div { display: flex; flex-direction: column }
.platform-metrics b { font-size: 22px }
.platform-metrics small { color: var(--muted); font-size: 11px }
.platform-copy .button { align-self: flex-start }
.services-more { display: flex; justify-content: center; padding-top: 32px }

.why-section {
    background: var(--cream)
}

.why-grid {
    display: grid;
    grid-template-columns: .78fr 1.22fr;
    gap: 70px;
    align-items: center
}

.feature-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px
}

.feature-grid article {
    padding: 27px;
    border: 1px solid var(--line);
    border-radius: 17px;
    background: #fff;
    box-shadow: 0 10px 35px #632c1008
}

.feature-grid article>.anticon {
    display: grid;
    width: 44px;
    height: 44px;
    place-items: center;
    border-radius: 12px;
    background: #fff0e6;
    color: var(--orange);
    font-size: 20px
}

.feature-grid h3 {
    margin: 18px 0 8px;
    font-size: 16px
}

.feature-grid p {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.65
}

.steps-section {
    background: #fff
}

.steps {
    display: grid;
    grid-template-columns: 1fr 70px 1fr 70px 1fr;
    align-items: center
}

.steps article {
    padding: 32px;
    border: 1px solid var(--line);
    border-radius: 17px;
    text-align: center
}

.steps i {
    display: grid;
    width: 52px;
    height: 52px;
    margin: auto;
    place-items: center;
    border-radius: 50%;
    background: #fff0e6;
    color: var(--orange);
    font-style: normal;
    font-weight: 800
}

.steps h3 {
    margin: 16px 0 7px
}

.steps p {
    margin: 0;
    color: var(--muted);
    font-size: 13px
}

.steps>span {
    height: 1px;
    background: repeating-linear-gradient(90deg, var(--orange), var(--orange) 5px, transparent 5px, transparent 10px)
}

.faq-section {
    background: #fff8f1
}

.faq-grid {
    display: grid;
    grid-template-columns: .7fr 1.3fr;
    gap: 75px
}

.accordion {
    display: grid;
    gap: 10px
}

.accordion article {
    border: 1px solid var(--line);
    border-radius: 12px;
    background: #fff
}

.accordion button {
    display: flex;
    width: 100%;
    align-items: center;
    justify-content: space-between;
    padding: 18px 20px;
    border: 0;
    background: transparent;
    color: var(--ink);
    font: inherit;
    text-align: left;
    cursor: pointer
}

.accordion button b {
    font-size: 14px
}

.accordion button i {
    color: var(--orange);
    font-size: 23px;
    font-style: normal
}

.accordion p {
    margin: 0;
    padding: 0 20px 19px;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.7
}

.accordion article.open {
    border-color: #ff9b5d;
    box-shadow: 0 10px 25px #ff6b190d
}

.cta {
    padding: 70px 0;
    background: #fff
}

.cta-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 35px;
    padding: 52px 60px;
    border-radius: 22px;
    background: linear-gradient(120deg, #ff5f0f, #ff8d3e);
    color: #fff;
    box-shadow: 0 25px 55px #ff6b1933
}

.cta-box h2 {
    margin: 10px 0;
    font-size: 34px
}

.cta-box p {
    margin: 0;
    color: #fff5ec
}

footer {
    padding-top: 65px;
    background: #211b18;
    color: #fff
}

.footer-grid {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr;
    gap: 50px
}

.footer-grid>div {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 12px
}

.footer-brand img {
    max-width: 170px;
    filter: brightness(0) invert(1)
}

.footer-grid p {
    max-width: 380px;
    color: #bfb2ab;
    line-height: 1.7
}

.footer-grid b {
    margin-bottom: 7px
}

.footer-grid a {
    color: #bfb2ab;
    text-decoration: none;
    font-size: 13px
}

.footer-grid a:hover {
    color: var(--orange2)
}

.copyright {
    margin-top: 45px;
    padding: 22px 0;
    border-top: 1px solid #ffffff14;
    color: #8f827b;
    font-size: 12px
}

.payment-section {
    background: #fff
}

.payment-layout {
    display: grid;
    grid-template-columns: .9fr 1.1fr;
    gap: 70px;
    align-items: center
}

.payment-cloud {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px
}

.payment-method {
    display: flex;
    min-height: 96px;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 9px;
    padding: 14px 10px;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: #fffaf6;
    box-shadow: 0 12px 30px #6e31100a
}

.payment-method img {
    width: 76px;
    height: 34px;
    object-fit: contain
}

.payment-method small {
    color: var(--ink);
    font-size: 12px;
    font-weight: 700;
    line-height: 1.2;
    text-align: center
}

.payment-icon {
    color: #2563eb;
    font-size: 32px
}

.payment-badge {
    display: grid;
    width: 42px;
    height: 34px;
    place-items: center;
    border-radius: 6px;
    background: #e31b23;
    color: #fff;
    font-size: 15px;
    letter-spacing: 0
}

.advanced-section {
    background: var(--cream)
}

.advanced-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px
}

.advanced-grid article {
    padding: 30px;
    border: 1px solid var(--line);
    border-radius: 18px;
    background: #fff
}

.advanced-grid article>.anticon {
    display: grid;
    width: 48px;
    height: 48px;
    place-items: center;
    border-radius: 13px;
    background: #fff0e6;
    color: var(--orange);
    font-size: 22px
}

.advanced-grid h3 {
    margin: 19px 0 9px
}

.advanced-grid p {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.7
}

.about-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 80px;
    align-items: center
}

.about-points {
    display: grid;
    grid-template-columns: 1fr 1fr;
    overflow: hidden;
    border: 1px solid var(--line);
    border-radius: 22px;
    background: var(--line);
    gap: 1px
}

.about-points div {
    display: flex;
    min-height: 150px;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    background: #fffaf6
}

.about-points b {
    color: var(--orange);
    font-size: 30px
}

.about-points span {
    margin-top: 7px;
    color: var(--muted);
    font-size: 12px
}

.audience-section {
    background: #fff8f1
}

.audience-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 13px
}

.audience-grid article {
    display: grid;
    grid-template-columns: 48px 1fr auto;
    align-items: center;
    gap: 14px;
    padding: 19px;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: #fff
}

.audience-grid i {
    display: grid;
    width: 42px;
    height: 42px;
    place-items: center;
    border-radius: 11px;
    background: #fff0e6;
    color: var(--orange);
    font-style: normal;
    font-weight: 800
}

.audience-grid .anticon {
    color: var(--orange)
}

.earn-section {
    padding-top: 0;
    background: #fff8f1
}

.earn-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 50px;
    padding: 52px 60px;
    border-radius: 22px;
    background: #211b18;
    color: #fff
}

.earn-box>div>span {
    color: var(--orange2);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.3px
}

.earn-box h2 {
    margin: 12px 0;
    font-size: 34px
}

.earn-box p {
    max-width: 760px;
    margin: 0;
    color: #cdbfb8;
    line-height: 1.7
}

.review-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px
}

.review-grid article {
    display: flex;
    min-height: 240px;
    flex-direction: column;
    padding: 29px;
    border: 1px solid var(--line);
    border-radius: 17px;
    background: #fffaf6
}

.stars {
    color: #ff8a32;
    letter-spacing: 3px
}

.review-grid p {
    flex: 1;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.75
}

.review-grid small {
    margin-top: 4px;
    color: var(--muted)
}

.country-strip {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-top: 35px
}

.country-strip span {
    margin-right: 8px;
    color: var(--muted)
}

.country-strip b {
    padding: 9px 14px;
    border: 1px solid var(--line);
    border-radius: 999px;
    font-size: 12px
}

@media(max-width:980px) {

    .payment-layout,
    .about-grid {
        grid-template-columns: 1fr;
        gap: 40px
    }

    .advanced-grid,
    .audience-grid {
        grid-template-columns: 1fr 1fr
    }

    .earn-box {
        align-items: flex-start;
        flex-direction: column
    }

    .review-grid {
        grid-template-columns: 1fr 1fr
    }

    .nav-links {
        position: absolute;
        top: 76px;
        left: 20px;
        right: 20px;
        display: none;
        align-items: stretch;
        flex-direction: column;
        gap: 0;
        padding: 10px;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 15px 35px #32180c20
    }

    .nav-links.open {
        display: flex
    }

    .nav-links a {
        padding: 13px
    }

    .menu {
        display: block
    }

    .sign-in,
    .nav-actions .button {
        display: none
    }

    .hero-grid {
        min-height: auto;
        grid-template-columns: 1fr;
        padding-block: 65px 30px
    }

    .hero-copy {
        text-align: center
    }

    .hero-copy>p {
        margin-inline: auto
    }

    .trust,
    .hero-actions,
    .mini-proof {
        justify-content: center
    }

    .hero h1 {
        margin-inline: auto;
        font-size: 44px
    }

    .hero-visual {
        min-height: 500px
    }

    .stats-grid {
        grid-template-columns: 1fr 1fr
    }

    .stats-grid>div:nth-child(2) {
        border-right: 0
    }

    .why-grid,
    .faq-grid {
        grid-template-columns: 1fr;
        gap: 45px
    }

    .section-head.left {
        text-align: center;
        margin: auto
    }

    .why-copy {
        text-align: center
    }

    .service-showcase {
        grid-template-columns: 1fr
    }

    .steps {
        grid-template-columns: 1fr;
        gap: 12px
    }

    .steps>span {
        width: 1px;
        height: 25px;
        margin: auto
    }

    .footer-grid {
        grid-template-columns: 2fr 1fr 1fr
    }
}

@media(max-width:620px) {
    .payment-cloud {
        grid-template-columns: 1fr 1fr
    }

    .advanced-grid,
    .audience-grid,
    .review-grid {
        grid-template-columns: 1fr
    }

    .about-points div {
        min-height: 120px
    }

    .earn-box {
        padding: 35px 28px
    }

    .earn-box h2 {
        font-size: 27px
    }

    .shell {
        width: min(100% - 24px, 1180px)
    }

    .nav {
        height: 66px
    }

    .nav-links {
        top: 66px
    }

    .brand img {
        max-width: 135px
    }

    .hero-grid {
        padding-top: 48px
    }

    .hero h1 {
        font-size: 35px;
        letter-spacing: -1.5px
    }

    .hero-actions {
        flex-direction: column
    }

    .hero-actions .button {
        width: 100%
    }

    .mini-proof {
        gap: 18px
    }

    .hero-visual {
        min-height: 390px
    }

    .hero-image {
        max-height: 420px
    }

    .float-card {
        display: none
    }

    .hero-platforms {
        bottom: -8px;
        gap: 7px;
        padding: 9px 11px;
        border-radius: 18px
    }

    .hero-platforms span {
        width: 39px;
        height: 39px;
        flex-basis: 39px;
        border-radius: 11px
    }

    .hero-platforms img {
        width: 25px;
        height: 25px
    }

    .stats-grid {
        grid-template-columns: 1fr 1fr
    }

    .stats-grid>div {
        padding: 18px 10px
    }

    .stats-grid b {
        font-size: 15px
    }

    .section {
        padding: 70px 0
    }

    .section-head h2 {
        font-size: 30px
    }

    .platform-tabs {
        justify-content: flex-start;
        flex-wrap: nowrap;
        overflow: auto;
        padding-bottom: 8px
    }

    .platform-tabs button {
        flex: none
    }

    .service-list,
    .feature-grid {
        grid-template-columns: 1fr
    }

    .showcase-intro {
        padding: 30px
    }

    .service-item {
        padding: 15px
    }

    .cta-box {
        align-items: flex-start;
        flex-direction: column;
        padding: 35px 28px
    }

    .cta-box h2 {
        font-size: 27px
    }

    .footer-grid {
        grid-template-columns: 1fr 1fr
    }

    .footer-grid>div:first-child {
        grid-column: 1/-1
    }
}

@media(max-width:900px) {
    .platform-showcase { grid-template-columns: 1fr }
    .platform-art { min-height: 330px }
    .platform-copy { padding: 34px }
}

@media(max-width:620px) {
    .services-heading h2 { font-size: 30px }
    .platform-tabs { justify-content: flex-start }
    .platform-showcase { min-height: auto }
    .platform-art { min-height: 280px }
    .platform-logo-ring { width: 120px; height: 120px }
    .platform-logo-ring img { width: 68px; height: 68px }
    .platform-copy { padding: 27px 22px }
    .platform-copy h3 { font-size: 25px }
    .platform-copy .button { width: 100% }
}

.platform-tabs button.active {
    border-color: var(--platform-color);
    background: var(--platform-color)
}

.platform-showcase {
    grid-template-columns: 1.08fr .92fr;
    border-color: color-mix(in srgb, var(--platform-color) 28%, #ead8cc)
}

.platform-scene {
    position: relative;
    min-height: 500px;
    overflow: hidden;
    background: radial-gradient(circle at 72% 28%, color-mix(in srgb, var(--platform-color) 16%, white), transparent 31%), linear-gradient(145deg, #fff9f4, #fff)
}

.platform-presenter {
    position: absolute;
    z-index: 2;
    right: 0;
    bottom: 0;
    width: 100%;
    height: 100%;
    object-fit: contain;
    object-position: center bottom
}

.platform-brand-badge {
    position: absolute;
    z-index: 3;
    top: 40px;
    right: 36px;
    display: grid;
    width: 116px;
    height: 116px;
    place-items: center;
    border: 7px solid #fff;
    border-radius: 50%;
    background: color-mix(in srgb, var(--platform-color) 12%, white);
    box-shadow: 0 20px 45px color-mix(in srgb, var(--platform-color) 28%, transparent)
}

.platform-brand-badge img { width: 64px; height: 64px; object-fit: contain }
.platform-copy>span { color: var(--platform-color) }
.platform-copy ul { display: grid; gap: 10px; margin: 24px 0; padding: 0; list-style: none }
.platform-copy li { display: flex; align-items: center; gap: 9px; color: #4d423d; font-size: 13px }
.platform-copy li .anticon { color: var(--platform-color) }
.platform-copy .button { border-color: var(--platform-color); background: var(--platform-color); box-shadow: 0 10px 25px color-mix(in srgb, var(--platform-color) 22%, transparent) }

@media(max-width:900px) {
    .platform-showcase { grid-template-columns: 1fr }
    .platform-scene { min-height: 480px }
}

@media(max-width:620px) {
    .platform-scene { min-height: 360px }
    .platform-brand-badge { top: 20px; right: 18px; width: 82px; height: 82px; border-width: 5px }
    .platform-brand-badge img { width: 44px; height: 44px }
}

.platform-tabs {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    overflow: visible
}

.platform-tabs button {
    width: 100%;
    justify-content: center;
    padding-inline: 10px
}

@media(max-width:1000px) {
    .platform-tabs { grid-template-columns: repeat(4, minmax(0, 1fr)) }
}

@media(max-width:620px) {
    .platform-tabs { grid-template-columns: repeat(2, minmax(0, 1fr)); overflow: visible }
    .platform-tabs button { justify-content: flex-start }
}

.earn-section {
    position: relative;
    padding: 80px 0;
    overflow: hidden;
    border-top: 1px solid #f0d9c7;
    border-bottom: 1px solid #f0d9c7;
    background: radial-gradient(circle at 75% 40%, #ffe3ce 0, #fff5ec 34%, #fffaf5 72%)
}

.affiliate-layout {
    display: grid;
    min-height: 480px;
    grid-template-columns: 1.08fr .92fr;
    align-items: center;
    gap: 70px
}

.affiliate-copy { max-width: 680px }

.affiliate-sparkles {
    display: flex;
    align-items: center;
    gap: 6px;
    height: 24px;
    margin-bottom: 8px
}

.affiliate-sparkles i {
    width: 8px;
    height: 8px;
    background: var(--orange);
    clip-path: polygon(50% 0, 61% 39%, 100% 50%, 61% 61%, 50% 100%, 39% 61%, 0 50%, 39% 39%)
}

.affiliate-sparkles i:nth-child(2) { width: 19px; height: 19px }
.affiliate-sparkles i:nth-child(3) { width: 25px; height: 25px }
.affiliate-sparkles i:nth-child(4) { width: 11px; height: 11px }

.affiliate-kicker {
    display: inline-block;
    padding: 7px 15px;
    border: 1px solid var(--orange);
    border-radius: 7px;
    color: var(--orange);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px
}

.affiliate-copy h2 {
    margin: 20px 0 18px;
    color: var(--ink);
    font-size: 36px;
    line-height: 1.25;
    letter-spacing: 0
}

.affiliate-copy h2 em { color: var(--orange); font-style: normal }
.affiliate-copy p { margin: 0 0 8px; color: #564a44; line-height: 1.75 }
.affiliate-actions { display: flex; align-items: center; gap: 24px; margin-top: 38px }
.affiliate-secondary { display: inline-flex; align-items: center; gap: 8px; color: var(--orange); font-size: 13px; font-weight: 700; text-decoration: none }

.affiliate-visual {
    position: relative;
    min-height: 460px
}

.affiliate-visual img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: contain;
    object-position: center
}

@media(max-width:900px) {
    .affiliate-layout { grid-template-columns: 1fr; gap: 30px }
    .affiliate-copy { max-width: none; text-align: center }
    .affiliate-sparkles, .affiliate-actions { justify-content: center }
    .affiliate-visual { min-height: 470px }
}

@media(max-width:620px) {
    .earn-section { padding: 58px 0 }
    .affiliate-copy h2 { font-size: 29px }
    .affiliate-actions { align-items: stretch; flex-direction: column; gap: 16px }
    .affiliate-secondary { justify-content: center }
    .affiliate-visual { min-height: 330px }
}

.blog-section { border-top: 1px solid var(--line); background: #fffaf4 }
.blog-heading { max-width: 820px; margin: 0 auto 55px; text-align: center }
.blog-sparkles { display: flex; align-items: center; justify-content: center; gap: 5px; height: 27px; margin-bottom: 8px }
.blog-sparkles i { width: 8px; height: 8px; background: var(--orange); clip-path: polygon(50% 0,61% 39%,100% 50%,61% 61%,50% 100%,39% 61%,0 50%,39% 39%) }
.blog-sparkles i:nth-child(2) { width: 18px; height: 18px }
.blog-sparkles i:nth-child(3) { width: 25px; height: 25px }
.blog-kicker { display: inline-block; padding: 8px 16px; border: 1px solid var(--orange); border-radius: 8px; color: var(--orange); font-size: 11px; font-weight: 700; letter-spacing: 1px }
.blog-heading h2 { margin: 18px 0 12px; font-size: 38px; letter-spacing: -1px }
.blog-heading h2 em { color: var(--orange); font-style: normal }
.blog-heading p { margin: 0; color: var(--muted); line-height: 1.7 }
.blog-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 24px }
.blog-card { display: flex; min-width: 0; flex-direction: column }
.blog-image-link { position: relative; display: block; overflow: hidden; aspect-ratio: 1.72; border-radius: 13px; background: #f7e9dc }
.blog-image-link img { width: 100%; height: 100%; object-fit: cover; transition: transform .35s ease }
.blog-card:hover .blog-image-link img { transform: scale(1.035) }
.blog-image-placeholder { display: grid; width: 100%; height: 100%; place-items: center; padding: 20px; background: linear-gradient(135deg,#fff,#ffe4ce); color: var(--orange); font-size: 24px; font-weight: 800; text-align: center }
.blog-image-link time { position: absolute; bottom: 16px; left: 16px; max-width: 62px; padding: 8px 10px; border-radius: 6px; background: #29201be8; color: #fff; font-size: 10px; font-weight: 800; line-height: 1.2; text-align: center; text-transform: uppercase }
.blog-meta { display: flex; justify-content: space-between; gap: 15px; margin-top: 17px; color: var(--orange); font-size: 11px; font-weight: 800; text-transform: uppercase }
.blog-meta span,.blog-meta b { overflow: hidden; text-overflow: ellipsis; white-space: nowrap }
.blog-card h3 { margin: 14px 0 10px; font-size: 20px; line-height: 1.4 }
.blog-card h3 a { display: -webkit-box; overflow: hidden; color: var(--ink); text-decoration: none; -webkit-box-orient: vertical; -webkit-line-clamp: 2 }
.blog-card>p { display: -webkit-box; overflow: hidden; margin: 0 0 17px; color: var(--muted); font-size: 13px; line-height: 1.75; -webkit-box-orient: vertical; -webkit-line-clamp: 3 }
.blog-read-more { display: inline-flex; align-items: center; gap: 7px; margin-top: auto; color: var(--orange); font-size: 13px; font-weight: 800; text-decoration: none }
.blog-all { display: flex; justify-content: center; margin-top: 58px }
@media(max-width:980px) { .blog-grid { grid-template-columns: 1fr 1fr } }
@media(max-width:620px) { .blog-grid { grid-template-columns: 1fr; gap: 38px } .blog-heading h2 { font-size: 30px } .blog-meta { font-size: 10px } }
</style>
