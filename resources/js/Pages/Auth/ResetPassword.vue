<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { reactive } from "vue";
import AuthLayout from "../../Layouts/AuthLayout.vue";
import { useAuthRequest } from "../../Composables/useAuthRequest.js";
const props = defineProps({
    siteName: String,
    seoTitle: String,
    logoUrl: String,
    token: String,
    email: String,
    resetConfig: Object,
});
const form = reactive({
    token: props.token,
    email: props.email || "",
    password: "",
    password_confirmation: "",
});
const { busy, errors, message, messageType, submit } = useAuthRequest();
const reset = async () => {
    try {
        const data = await submit(props.resetConfig.resetUrl, form);
        message.value = data.message;
        messageType.value = "success";
        setTimeout(
            () => (location.href = data.redirect || props.resetConfig.loginUrl),
            1000,
        );
    } catch {}
};
</script>
<template>
    <Head :title="seoTitle || 'Đặt lại mật khẩu'" />
    <AuthLayout title="Đặt lại mật khẩu" subtitle="Tạo mật khẩu mới an toàn cho tài khoản" :logo-url="logoUrl" :site-name="siteName">
        <a-form layout="vertical" :model="form" class="auth-form" @finish="reset">
            <a-alert v-if="message" :type="messageType || 'info'" show-icon :message="message" class="form-message" />
            <a-form-item label="Email" required :validate-status="errors.email ? 'error' : ''" :help="errors.email?.[0] || errors.email"><a-input v-model:value="form.email" type="email" size="large" autocomplete="email" /></a-form-item>
            <a-form-item label="Mật khẩu mới" required :validate-status="errors.password ? 'error' : ''" :help="errors.password?.[0] || errors.password"><a-input-password v-model:value="form.password" size="large" placeholder="Nhập mật khẩu mới" autocomplete="new-password" /></a-form-item>
            <a-form-item label="Xác nhận mật khẩu" required :validate-status="errors.password_confirmation ? 'error' : ''" :help="errors.password_confirmation?.[0] || errors.password_confirmation"><a-input-password v-model:value="form.password_confirmation" size="large" placeholder="Nhập lại mật khẩu" autocomplete="new-password" /></a-form-item>
            <a-button type="primary" html-type="submit" size="large" block :loading="busy">Đặt lại mật khẩu</a-button>
            <p class="auth-switch"><Link href="/auth/login">← Quay lại đăng nhập</Link></p>
        </a-form>
    </AuthLayout>
</template>
<style scoped>.auth-form{margin-top:18px}.form-message{margin-bottom:18px}.auth-switch{margin:17px 0 0;text-align:center}.auth-switch a{font-weight:600}</style>