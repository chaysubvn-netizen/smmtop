<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { reactive } from "vue";
import AuthLayout from "../../Layouts/AuthLayout.vue";
import { useAuthRequest } from "../../Composables/useAuthRequest.js";
const props = defineProps({
    siteName: String,
    seoTitle: String,
    logoUrl: String,
    forgotConfig: Object,
});
const form = reactive({ email: "" });
const { busy, errors, message, messageType, submit } = useAuthRequest();
const send = async () => {
    try {
        const data = await submit(props.forgotConfig.forgotUrl, form);
        message.value = data.message;
        messageType.value = "success";
    } catch {}
};
</script>
<template>
    <Head :title="seoTitle || 'Quên mật khẩu'" />
    <AuthLayout title="Quên mật khẩu" subtitle="Nhập email để nhận liên kết đặt lại mật khẩu" :logo-url="logoUrl" :site-name="siteName">
        <a-form layout="vertical" :model="form" class="auth-form" @finish="send">
            <a-alert v-if="message" :type="messageType || 'info'" show-icon :message="message" class="form-message" />
            <a-form-item label="Email" required :validate-status="errors.email ? 'error' : ''" :help="errors.email?.[0] || errors.email"><a-input v-model:value="form.email" type="email" size="large" placeholder="example@gmail.com" autocomplete="email" /></a-form-item>
            <a-button type="primary" html-type="submit" size="large" block :loading="busy">Gửi liên kết đặt lại</a-button>
            <p class="auth-switch"><Link href="/auth/login">← Quay lại đăng nhập</Link></p>
        </a-form>
    </AuthLayout>
</template>
<style scoped>.auth-form{margin-top:18px}.form-message{margin-bottom:18px}.auth-switch{margin:17px 0 0;text-align:center}.auth-switch a{font-weight:600}</style>