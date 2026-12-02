<script setup>
import { onMounted, ref } from "vue";
import { useI18n } from "vue-i18n";
const { t, locale } = useI18n();
const props = defineProps({
    google: Boolean,
    zalo: Boolean,
    googleClientId: String,
    googleUrl: String,
});
const error = ref("");
const googleCallback = async (response) => {
    try {
        const { data } = await window.axios.post(props.googleUrl, {
            credential: response.credential,
        });
        if (data.redirect) location.href = data.redirect;
    } catch (e) {
        error.value =
            e.response?.data?.message || t('client.auth_landing_e251c814c085');
    }
};
onMounted(() => {
    if (!props.google || !props.googleClientId) return;
    const ready = () => {
        google.accounts.id.initialize({
            client_id: props.googleClientId,
            callback: googleCallback,
        });
        google.accounts.id.renderButton(
            document.getElementById("registerGoogleButton"),
            { theme: "outline", size: "large", width: 400, locale: locale.value },
        );
    };
    if (window.google?.accounts) ready();
    else {
        const s = document.createElement("script");
        s.src = `https://accounts.google.com/gsi/client?hl=${locale.value}`;
        s.async = true;
        s.onload = ready;
        document.head.appendChild(s);
    }
});
</script>
<template>
    <div v-if="google || zalo" class="social-login">
        <div v-if="google" id="registerGoogleButton" class="google-button" />
        <a v-if="zalo" href="/auth/zalo" class="zalo-button"><img :src="'/images/icon_zalo.png'" alt=""/><span>{{ $t('client.auth_landing_9330ddaec675') }}</span></a>
        <small v-if="error" class="error">{{ error }}</small>
        <div class="divider"><span></span><b>{{ $t('client.auth_landing_a1210435fa2c') }}</b><span></span></div>
    </div>
</template>
<style scoped>
.social-login{display:grid;width:min(400px,100%);gap:10px;margin:0 auto 20px}.google-button{display:flex;min-height:44px;justify-content:center;overflow:hidden;border-radius:8px}.zalo-button{display:flex;height:44px;align-items:center;justify-content:center;gap:10px;border:1px solid #c9d8ee;border-radius:8px;background:#fff;color:#172033;font-weight:500;text-decoration:none}.zalo-button:hover{border-color:#0068ff;background:#f3f8ff;color:#005bdc}.zalo-button img{width:22px;height:22px;object-fit:contain}.divider{display:flex;align-items:center;gap:12px;padding-top:3px}.divider span{height:1px;flex:1;background:#e5eaf1}.divider b{color:#94a3b8;font-size:11px;font-weight:500}.error{color:#dc2626;text-align:center}
</style>
