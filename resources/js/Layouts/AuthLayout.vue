<script setup>
import { Link } from "@inertiajs/vue3";
import {
    CheckCircleOutlined,
    HomeOutlined,
    ReloadOutlined,
    SafetyCertificateOutlined,
    ThunderboltOutlined,
} from "@ant-design/icons-vue";
defineProps({
    title: String,
    subtitle: String,
    logoUrl: String,
    siteName: String,
    badge: String,
});
</script>
<template>
    <div class="auth-shell">
        <section class="auth-showcase">
            <Link href="/" class="home-link">
                <HomeOutlined /> {{ $t('client.auth_home') }} </Link>
            <div class="welcome-badge">{{ $t('client.auth_landing_0c343c969402') }}</div>
            <div class="showcase-main">
                <h1>{{ $t('client.auth_landing_71f25c81719e') }}<br />{{ $t('client.auth_landing_4b5062858147') }}</h1>
                <p> {{ $t('client.auth_landing_8eacec8cec34') }} </p>
                <ul>
                    <li><ThunderboltOutlined /> {{ $t('client.auth_landing_24dbe320a223') }}</li>
                    <li>
                        <SafetyCertificateOutlined /> {{ $t('client.auth_landing_81d25765f06d') }} </li>
                    <li><ReloadOutlined /> {{ $t('client.auth_landing_86089b6ede28') }}</li>
                </ul>
                <div class="testimonial">
                    <div>★★★★★</div>
                    <i
                        >{{ $t('client.auth_landing_2d3e6561e6e0') }}</i
                    ><small>{{ $t('client.auth_landing_56bb66a54fb0') }} {{ siteName }}</small>
                </div>
            </div>
            <div class="numbers">
                <div><b>50K+</b><span>{{ $t('client.auth_landing_12f47913dd82') }}</span></div>
                <div><b>1.2M+</b><span>{{ $t('client.auth_landing_faff3d917ff5') }}</span></div>
                <div><b>99.9%</b><span>{{ $t('client.auth_uptime') }}</span></div>
            </div>
        </section>
        <main class="auth-main">
            <div class="auth-box">
                <Link href="/" class="mobile-brand"
                    ><img v-if="logoUrl" :src="logoUrl" /><b v-else>{{
                        siteName
                    }}</b></Link
                >
                <div class="auth-badge">{{ badge || $t('client.auth_safe_login') }}</div>
                <a-typography-title :level="2">{{ title }}</a-typography-title
                ><a-typography-text type="secondary">{{
                    subtitle
                }}</a-typography-text>
                <div class="form-slot">
                    <slot />
                </div>
            </div>
        </main>
    </div>
</template>
<style scoped>
.auth-shell {
    min-height: 100vh;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: #fff;
}

.auth-showcase {
    position: relative;
    min-height: 100vh;
    padding: 54px 6%;
    overflow: hidden;
    color: #fff;
    background: linear-gradient(135deg, #10a8c5 0%, #2468ef 55%, #2d8eb4 100%);
}

.auth-showcase:after,
.auth-main:before {
    content: "";
    position: absolute;
    inset: 0;
    pointer-events: none;
    background-image:
        linear-gradient(rgba(255, 255, 255, 0.08) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, 0.08) 1px, transparent 1px);
    background-size: 40px 40px;
}

.home-link {
    position: relative;
    z-index: 2;
    color: #fff;
    font-weight: 600;
}

.welcome-badge {
    position: absolute;
    right: 6%;
    top: 60px;
    z-index: 2;
    padding: 7px 15px;
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 20px;
    background: rgba(255, 255, 255, 0.14);
    font-size: 13px;
}

.showcase-main {
    position: relative;
    z-index: 2;
    max-width: 540px;
    margin-top: 105px;
}

.showcase-main h1 {
    margin: 0 0 18px;
    color: #fff;
    font-size: 40px;
    line-height: 1.05;
}

.showcase-main > p {
    font-size: 18px;
    line-height: 1.55;
    color: rgba(255, 255, 255, 0.9);
}

ul {
    list-style: none;
    padding: 13px 0;
    margin: 0;
}

li {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 14px 0;
}

li .anticon {
    width: 36px;
    height: 36px;
    border: 1px solid rgba(255, 255, 255, 0.25);
    border-radius: 8px;
    display: grid;
    place-items: center;
}

.testimonial {
    margin-top: 20px;
    padding: 22px;
    border: 1px solid rgba(255, 255, 255, 0.25);
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.12);
    display: grid;
    gap: 9px;
}

.testimonial > div {
    color: #ffd43b;
}

.testimonial small {
    font-weight: 600;
}

.numbers {
    position: absolute;
    z-index: 2;
    left: 6%;
    right: 6%;
    bottom: 45px;
    display: flex;
    justify-content: space-between;
    padding-top: 30px;
    border-top: 1px solid rgba(255, 255, 255, 0.2);
}

.numbers div {
    display: grid;
}

.numbers b {
    font-size: 25px;
}

.numbers span {
    font-size: 11px;
}

.auth-main {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 38px;
    background:
        radial-gradient(circle at 80% 20%, #e6fbff 0, transparent 35%), #fff;
}

.auth-main:before {
    background-image: radial-gradient(#d9eef3 1px, transparent 1px);
    background-size: 22px 22px;
}

.auth-box {
    position: relative;
    z-index: 2;
    width: 100%;
    max-width: 448px;
    text-align: center;
}

.auth-box h2 {
    margin: 12px 0 3px !important;
    color: #109ed6;
}

.auth-badge {
    display: inline-block;
    padding: 3px 12px;
    border: 1px solid #91d5ff;
    border-radius: 15px;
    color: #096dd9;
    font-size: 10px;
    font-weight: 700;
}

.form-slot {
    margin-top: 25px;
    text-align: left;
}

.mobile-brand {
    display: none;
}

@media (max-width: 900px) {
    .auth-shell {
        grid-template-columns: 1fr;
    }

    .auth-showcase {
        display: none;
    }

    .auth-main {
        min-height: 100vh;
        padding: 24px;
    }

    .mobile-brand {
        display: flex;
        justify-content: center;
        margin-bottom: 20px;
    }

    .mobile-brand img {
        max-width: 190px;
        max-height: 48px;
    }

    .auth-box {
        max-width: 460px;
    }
}
</style>
