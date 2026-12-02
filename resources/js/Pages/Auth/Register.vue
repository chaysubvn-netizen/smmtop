<script setup>
import AuthSplitView from './AuthSplitView.vue';

defineProps({
    site: { type: Object, default: () => ({}) },
    siteName: { type: String, default: '' },
    seoTitle: { type: String, default: '' },
    logoUrl: { type: String, default: '' },
    showGoogleLogin: { type: Boolean, default: false },
    showZaloLogin: { type: Boolean, default: false },
    googleClientId: { type: String, default: '' },
    recaptchaEnabled: { type: Boolean, default: false },
    recaptchaSiteKey: { type: String, default: '' },
    referralCode: { type: String, default: '' },
    referrer: { type: Object, default: null },
    verified: { type: Boolean, default: false },
    loginConfig: { type: Object, default: () => ({}) },
    registerConfig: { type: Object, default: () => ({}) },
});
</script>

<template>
    <AuthSplitView initial-mode="register" v-bind="$props" />
</template>
