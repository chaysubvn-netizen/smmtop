<script setup>
import { Head, router } from '@inertiajs/vue3'; import { computed, reactive, ref } from 'vue'; import { message, Modal } from 'ant-design-vue'; import { component as CKEditor } from '@ckeditor/ckeditor5-vue'; import ClassicEditor from '@ckeditor/ckeditor5-build-classic/build/ckeditor.js'; import AppShell from '../../Layouts/AppShell.vue'; import LandingPageConfig from './Partials/LandingPageConfig.vue';
const p = defineProps({ settings: Object, config: Object, telegramTemplates: Array, isMainSite: Boolean, currentVersion: String }), f = reactive({ ...p.settings }), templates = reactive((p.telegramTemplates || []).map(x => ({ ...x }))), tab = ref(new URLSearchParams(window.location.search).get('tab') === 'update' ? 'update' : 'seo'), saving = ref(false), checking = ref(false), running = ref(false), files = reactive({}), updateInfo = ref(null), previewType = ref('login'), updateHistory = ref([]), logVisible = ref(false), selectedLog = ref(null), lastChecked = ref(null), htmlMode = reactive({});
try { updateHistory.value = JSON.parse(localStorage.getItem('update_history') || '[]') } catch (e) { updateHistory.value = [] }
const secrets = ['recaptcha_secret_key', 'smtp_password', 'resend_api_key', 'resend_webhook_secret', 'google_client_secret', 'zalo_secret_key', 'telegram_bot_token', 'zalo_bot_token', 'zalo_webhook_secret_token', 'cron_job_secret', 'openai_api_key']; secrets.forEach(k => f[k] = '');
const B = ['recaptcha_enabled', 'smtp_enabled', 'resend_enabled', 'google_login_enabled', 'zalo_login_enabled', 'telegram_enabled', 'openai_enabled', 'zalo_enabled', 'support_popup_enabled', 'alert_notification_enabled', 'modal_notification_enabled', 'admin_single_ip', 'admin_single_device', 'client_single_device', 'maintenance_enabled', 'payment_pin_required', 'email_verification_required', 'terms_acceptance_required', 'enable_landing_page', 'mobile_footer_enabled', 'telegram_announcement_enabled'];
const N = ['smtp_port', 'usd_exchange_rate', 'max_login_attempts_ip', 'max_login_attempts_account', 'max_api_key_attempts_ip', 'max_2fa_attempts_ip', 'max_otp_attempts_ip', 'max_deposit_attempts_ip', 'max_password_reset_attempts_ip', 'max_api_whitelist_attempts_ip', 'max_admin_panel_attempts_ip', 'max_register_accounts_per_ip', 'max_maintenance_login_attempts_ip'];
const A = { ai: ['openai_enabled', 'openai_api_key', 'openai_model'], seo: ['site_name', 'seo_title', 'site_author', 'custom_auth_template', 'site_description', 'site_keywords', 'custom_script_header', 'custom_script_body', 'custom_script_footer'], images: ['logo', 'banner', 'favicon'], social: ['og_title', 'og_image', 'og_description', 'twitter_card', 'twitter_image', 'twitter_title', 'twitter_description'], contact: ['admin_name', 'admin_email', 'admin_phone', 'admin_facebook', 'admin_zalo', 'admin_telegram', 'telegram_announcement_enabled', 'telegram_announcement_channel', 'telegram_announcement_embed_url'], recaptcha: ['recaptcha_enabled', 'recaptcha_site_key', 'recaptcha_secret_key'], smtp: ['smtp_enabled', 'smtp_host', 'smtp_port', 'smtp_username', 'smtp_password', 'smtp_encryption', 'smtp_from_address', 'smtp_from_name', 'resend_enabled', 'resend_api_key', 'resend_webhook_secret'], google: ['google_login_enabled', 'google_client_id', 'google_client_secret'], zalo: ['zalo_login_enabled', 'zalo_app_id', 'zalo_secret_key'], connection: ['telegram_enabled', 'telegram_bot_token', 'telegram_chat_id', 'zalo_enabled', 'zalo_bot_token', 'zalo_chat_id', 'zalo_webhook_url', 'zalo_webhook_secret_token'], security: ['maintenance_enabled', 'max_maintenance_login_attempts_ip', 'max_login_attempts_ip', 'max_login_attempts_account', 'max_api_key_attempts_ip', 'max_2fa_attempts_ip', 'max_otp_attempts_ip', 'max_deposit_attempts_ip', 'max_password_reset_attempts_ip', 'max_api_whitelist_attempts_ip', 'max_register_accounts_per_ip', 'cron_job_secret', 'max_admin_panel_attempts_ip', 'admin_single_ip', 'admin_single_device', 'client_single_device', 'email_verification_required', 'terms_acceptance_required', 'payment_pin_required'], widget: ['support_popup_enabled'], usd: ['usd_exchange_rate'], notifications: ['alert_notification_enabled', 'alert_notification', 'modal_notification_enabled', 'modal_notification'], theme: ['enable_landing_page', 'landing_page_theme', 'mobile_footer_enabled', 'landing_hero_badge', 'landing_hero_title', 'landing_hero_subtitle'], terms: ['terms_of_service'] };
const tabs = [['ai', 'AI kiểm tra link'], ['seo', 'SEO & Thông tin'], ['images', 'Logo & Hình ảnh'], ['social', 'SEO Mạng xã hội'], ['contact', 'Thông tin liên hệ'], ['recaptcha', 'reCAPTCHA'], ['smtp', 'SMTP Mail'], ['google', 'Google Login'], ['zalo', 'Zalo Login'], ['connection', 'Kết nối'], ['notification', 'Thông báo hệ thống'], ['telegram', 'Telegram Template'], ['security', 'Bảo mật'], ['widget', 'Widget'], ['usd', 'Tỉ giá USD API'], ['notifications', 'Nhóm thông báo'], ['theme', 'Cấu hình Landing Page'], ['terms', 'Điều khoản website'], ...(p.isMainSite ? [['update', 'Cập nhật hệ thống']] : [])];
const rows = computed(() => A[tab.value] || []), label = k => ({ site_name: 'Tên website', seo_title: 'Tiêu đề SEO', site_author: 'Tác giả', site_description: 'Mô tả website', site_keywords: 'Từ khóa', custom_auth_template: 'Bật tắt giao diện đặt đơn v1', terms_of_service: 'Điều khoản website', usd_exchange_rate: 'Tỷ giá VNĐ / USD', support_popup_enabled: 'Bật widget hỗ trợ', telegram_announcement_enabled: 'Hiển thị kênh thông báo Telegram (Announcement Channel ở trang Đặt hàng)', telegram_announcement_channel: 'Kênh Telegram thông báo', telegram_announcement_embed_url: 'Nguồn feed riêng (để trống dùng kênh ở trên)', openai_enabled: 'Bật AI kiểm tra link', openai_api_key: 'OpenAI API key', openai_model: 'Model OpenAI' }[k] || k.replaceAll('_', ' ').replace(/\b\w/g, x => x.toUpperCase())), text = k => ['site_description', 'og_description', 'twitter_description', 'alert_notification', 'modal_notification', 'custom_script_header', 'custom_script_body', 'custom_script_footer', 'terms_of_service'].includes(k), richText = k => ['site_description', 'og_description', 'twitter_description', 'alert_notification', 'modal_notification', 'terms_of_service'].includes(k), image = k => ['logo', 'banner', 'favicon', 'og_image', 'twitter_image'].includes(k), select = k => ({ twitter_card: ['summary', 'summary_large_image'], smtp_encryption: ['tls', 'ssl'], openai_model: ['gpt-5-mini', 'gpt-4o-mini', 'gpt-4o'], landing_page_theme: ['landing1', 'landing2', 'landing3', 'landing4', 'landing5', 'landing6', 'landing7', 'landing8'] }[k]), previewUrl = computed(() => p.config.previewUrl + '?type=' + previewType.value + '&template=' + encodeURIComponent(previewType.value === 'landing' ? f.landing_page_theme : f.custom_auth_template));
async function save() { saving.value = true; const d = new FormData; Object.entries(f).forEach(([k, v]) => { if (k.startsWith('has_') || image(k) || (secrets.includes(k) && !v)) return; d.append(k, B.includes(k) ? (v ? '1' : '0') : (v ?? '')) }); Object.entries(files).forEach(([k, v]) => d.append(k, v)); templates.forEach(x => { d.append('telegram_template[' + x.type + ']', x.template || ''); d.append('telegram_template_enabled[' + x.type + ']', x.enabled ? '1' : '0') }); try { const { data } = await axios.post(p.config.updateUrl, d, { headers: { Accept: 'application/json' } }); message.success(data.message || 'Đã lưu'); secrets.forEach(k => f[k] = ''); router.reload({ only: ['settings', 'telegramTemplates'] }) } catch (e) { const x = e.response?.data?.errors; message.error(x ? Object.values(x).flat()[0] : (e.response?.data?.message || 'Không thể lưu')) } finally { saving.value = false } }
async function checkUpdate() { checking.value = true; try { const { data } = await axios.get(p.config.checkUpdateUrl); if (data.status !== 'success') throw new Error(data.message); updateInfo.value = data; message.success(data.has_update ? 'Có phiên bản mới' : 'Đang dùng phiên bản mới nhất') } catch (e) { message.error(e.response?.data?.message || e.message || 'Không thể kiểm tra') } finally { checking.value = false } }
function runUpdate() { if (!updateInfo.value?.data) return; Modal.confirm({ title: 'Cập nhật hệ thống?', content: 'Tải code và chạy migration lên ' + updateInfo.value.data.version + '. Hãy sao lưu trước khi tiếp tục.', okText: 'Cập nhật', okType: 'danger', async onOk() { running.value = true; try { const { data } = await axios.post(p.config.runUpdateUrl, { url: updateInfo.value.data.url, version: updateInfo.value.data.version }); if (data.status !== 'success') throw new Error(data.message); message.success('Cập nhật thành công'); setTimeout(() => location.reload(), 1500) } catch (e) { message.error(e.response?.data?.message || e.message || 'Cập nhật thất bại') } finally { running.value = false } } }) }
function randomCron() { const s = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789'; f.cron_job_secret = Array.from({ length: 16 }, () => s[Math.floor(Math.random() * s.length)]).join('') }
function showLog(log) { selectedLog.value = log; logVisible.value = true }
function clearHistory() { Modal.confirm({ title: 'Xóa lịch sử cập nhật?', okType: 'danger', onOk() { updateHistory.value = []; localStorage.removeItem('update_history') } }) }
</script>
<template>

    <Head title="Cài đặt hệ thống" />
    <AppShell admin>
        <main class="page">
            <header>
                <div>
                    <h1>Cài đặt hệ thống</h1>
                    <p>Quản lý cấu hình website và hệ thống</p>
                </div><a-space><a-button @click="router.reload()">Làm mới</a-button><a-button type="primary"
                        :loading="saving" @click="save">Lưu cài đặt</a-button></a-space>
            </header><a-card class="tabs" :bordered="false"><button v-for="x in tabs" :key="x[0]"
                    :class="{ on: tab === x[0] }" @click="tab = x[0]">{{ x[1] }}</button></a-card><a-card
                :title="tabs.find(x => x[0] === tab)?.[1]" :bordered="false">
                <div v-if="tab === 'notification'"><a-alert type="info" show-icon
                        message="Thông báo tự động qua Telegram" /><a-list
                        :data-source="['Đăng ký tài khoản mới', 'Đăng nhập', 'Nạp tiền', 'Mua đơn hàng', 'Hoàn tiền', 'Bảo hành đơn', 'Ticket mới / trả lời ticket', 'Rút hoa hồng']"
                        bordered class="mt"><template #renderItem="{ item }"><a-list-item>{{ item
                                }}</a-list-item></template></a-list>
                </div>
                <div v-else-if="tab === 'telegram'"><a-alert type="warning" show-icon
                        message="Có thể dùng các biến được liệt kê cho từng loại thông báo." />
                    <div v-for="x in templates" :key="x.type" class="template">
                        <div><b>{{ x.description }}</b><small>{{ x.variables }}</small></div><a-textarea
                            v-model:value="x.template" :rows="7" class="mono" /><a-switch v-model:checked="x.enabled" />
                        <span>Bật thông báo này</span>
                    </div>
                </div>
                <div v-else-if="tab === 'update'"><a-descriptions bordered :column="1"><a-descriptions-item
                            label="Phiên bản hiện tại">{{ currentVersion }}</a-descriptions-item><a-descriptions-item
                            v-if="updateInfo?.has_update" label="Phiên bản mới">{{ updateInfo.data.version
                            }}</a-descriptions-item><a-descriptions-item v-if="updateInfo?.has_update"
                            label="Nội dung">{{
                            updateInfo.data.message }}</a-descriptions-item></a-descriptions><a-space
                        class="mt"><a-button type="primary" :loading="checking" @click="checkUpdate">Kiểm tra cập
                            nhật</a-button><a-button v-if="updateInfo?.has_update" danger :loading="running"
                            @click="runUpdate">Chạy cập
                            nhật</a-button></a-space></div>
                <template v-else><a-alert v-if="tab === 'google'" type="info" show-icon
                        :message="'Callback URL: ' + config.googleCallbackUrl" /><a-alert v-if="tab === 'zalo'"
                        type="info" show-icon :message="'Callback URL: ' + config.zaloCallbackUrl" />
                    <LandingPageConfig v-if="tab === 'theme'" :form="f" :config="config" />
                    <a-form v-else layout="vertical" class="mt">
                        <div class="grid"><a-form-item v-for="k in rows" :key="k" :label="label(k)"
                                :class="{ wide: text(k) || k === 'custom_auth_template' }">
                                <div v-if="k === 'custom_auth_template'" style="display: flex; flex-direction: column; gap: 6px;">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <a-switch
                                            :checked="f.custom_auth_template === 'default'"
                                            @update:checked="val => f.custom_auth_template = val ? 'default' : 'custom1'"
                                            checked-children="Bật V1"
                                            un-checked-children="Tắt V1"
                                        />
                                        <span style="font-size: 13.5px; font-weight: 500; color: #334155;">
                                            {{ f.custom_auth_template === 'default' ? 'Đang bật giao diện đặt đơn V1' : 'Tắt giao diện đặt đơn V1 (Dùng giao diện mới)' }}
                                        </span>
                                    </div>
                                    <div style="font-size: 12px; color: #64748b;">
                                        Khi bật V1: Sidebar hiển thị phân loại theo nền tảng/dịch vụ, đăng nhập chuyển vào Thống kê. Khi tắt: Dùng giao diện Đặt hàng tập trung hiện đại (V2).
                                    </div>
                                </div>
                                <a-switch v-else-if="B.includes(k)"
                                    v-model:checked="f[k]" /><a-input-number v-else-if="N.includes(k)"
                                    v-model:value="f[k]" :min="0" class="full" /><a-select v-else-if="select(k)"
                                    v-model:value="f[k]"><a-select-option v-for="o in select(k)" :key="o" :value="o">{{
                                        o }}</a-select-option></a-select>
                                <div v-else-if="richText(k)" class="rich-editor-wrap"><div class="editor-actions"><a-button size="small" @click="htmlMode[k] = !htmlMode[k]">{{ htmlMode[k] ? 'Trình soạn thảo' : 'HTML' }}</a-button></div><CKEditor
                                    :editor="ClassicEditor" v-model="f[k]"
                                    :config="{ toolbar: ['heading', '|', 'bold', 'italic', 'underline', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'insertTable', 'undo', 'redo'] }"
                                    class="rich-editor" v-if="!htmlMode[k]" /><div v-else class="html-source"><a-textarea v-model:value="f[k]" :rows="10" class="html-source-input" /></div></div><a-textarea v-else-if="text(k)" v-model:value="f[k]"
                                    :rows="k.includes('script') || k === 'terms_of_service' ? 10 : 4" /><a-input-password
                                    v-else-if="secrets.includes(k)" v-model:value="f[k]"
                                    :placeholder="settings['has_' + k] ? 'Đã cấu hình — để trống để giữ nguyên' : ''" />
                                <div v-else-if="image(k)" class="upload"><img v-if="files[k] || f[k]"
                                        :src="files[k] ? URL.createObjectURL(files[k]) : f[k]" /><a-upload
                                        :show-upload-list="false" :before-upload="x => (files[k] = x, false)"
                                        accept="image/*"><a-button>Chọn ảnh mới</a-button></a-upload></div>
                                <a-input-group compact v-else-if="k === 'cron_job_secret'"><a-input-password
                                        v-model:value="f[k]" style="width:calc(100% - 100px)" /><a-button
                                        @click="randomCron">Tạo mã</a-button></a-input-group><a-input v-else
                                    v-model:value="f[k]"
                                    :placeholder="k === 'telegram_announcement_channel' ? '@smmtop_channel or https://t.me/smmtop_channel' : k === 'telegram_announcement_embed_url' ? 'URL Worker riêng, để trống dùng feed của kênh đã chọn' : ''" />
                            </a-form-item></div>
                    </a-form>
                </template>
                <footer v-if="tab !== 'update' && tab !== 'notification'"><a-button type="primary" size="large"
                        :loading="saving" @click="save">Lưu cài đặt</a-button></footer>
            </a-card>
        </main>
    </AppShell>
</template>
<style scoped>
.page {
    padding: 22px;
    min-height: calc(100vh - 64px);
    background: #f5f7fb
}

header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px
}

h1 {
    margin: 0;
    font-size: 25px
}

p,
small {
    color: #8190a3
}

.tabs {
    margin-bottom: 14px
}

.tabs :deep(.ant-card-body) {
    display: flex;
    flex-wrap: wrap;
    gap: 7px
}

.tabs button {
    padding: 8px 12px;
    border: 1px solid #e5eaf1;
    border-radius: 7px;
    background: #fff;
    cursor: pointer
}

.tabs button.on,
.tabs button:hover {
    background: #1677ff;
    border-color: #1677ff;
    color: #fff
}

.grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 16px
}

.wide {
    grid-column: 1/-1
}

.full {
    width: 100%
}

.mt {
    margin-top: 16px
}

.upload {
    display: flex;
    align-items: center;
    gap: 10px
}

.upload img {
    width: 90px;
    height: 55px;
    object-fit: contain;
    border: 1px solid #ddd
}

.template {
    padding: 18px 0;
    border-bottom: 1px solid #eee
}

.template small {
    display: block;
    margin: 4px 0 10px
}

.mono {
    font-family: monospace;
    margin-bottom: 10px
}

.rich-editor {
    width: 100%;
    margin-bottom: 8px
}

.rich-editor-wrap{display:grid;gap:8px}.editor-actions{display:flex;justify-content:flex-end}.html-source{display:grid;gap:8px}.html-source-input{font-family:monospace}.rich-editor :deep(.ck-editor__editable) {
    min-height: 180px
}

.preview {
    margin: 0 0 18px
}

.preview iframe {
    display: block;
    width: 100%;
    height: 520px;
    border: 1px solid #ddd;
    border-radius: 8px;
    margin-top: 12px
}

footer {
    display: flex;
    justify-content: flex-end;
    border-top: 1px solid #eee;
    padding-top: 16px
}

@media(max-width:700px) {
    .page {
        padding: 12px
    }

    header {
        align-items: flex-start;
        gap: 10px;
        flex-direction: column
    }

    .tabs :deep(.ant-card-body) {
        flex-wrap: nowrap;
        overflow: auto
    }

    .tabs button {
        white-space: nowrap
    }

    .grid {
        grid-template-columns: 1fr
    }

    .wide {
        grid-column: auto
    }
}
</style>





