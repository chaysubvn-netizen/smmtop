<script setup>
import { i18n } from '../../i18n';

import { Head, router } from "@inertiajs/vue3";
import { ref } from "vue";
import { message } from "ant-design-vue";
import { CheckCircleFilled, FileProtectOutlined, FileTextOutlined, LockOutlined, SafetyCertificateOutlined } from "@ant-design/icons-vue";
import AppShell from "../../Layouts/AppShell.vue";
const props = defineProps({ siteName: String, content: String, mustAccept: Boolean, hasAccepted: Boolean, acceptedAt: String, authenticated: Boolean });
const accepted = ref(false), submitting = ref(false);
const submit = async () => { if (!accepted.value) { message.warning(i18n.global.t('client.ed51bdb7f7ba')); return } submitting.value = true; try { const { data } = await window.axios.post('/terms/accept', { accepted: 1 }, { headers: { Accept: 'application/json' } }); message.success(data.message); router.visit(data.redirect || '/client/statistics') } catch (e) { message.error(e.response?.data?.message || i18n.global.t('client.a26353ed2a15')) } finally { submitting.value = false } };
</script>
<template>

    <Head :title="$t('client.26fd80327552')" />
    <AppShell>
        <main class="terms-page">
            <section class="hero">
                <div class="hero-icon">
                    <FileProtectOutlined />
                </div>
                <div><span>{{ $t('client.b28c1814c518') }}</span>
                    <h1>{{ $t('client.26fd80327552') }}</h1>
                    <p>{{ $t('client.6bcc03e2e85e') }} {{ siteName || 'website' }}.</p>
                </div>
                <SafetyCertificateOutlined class="watermark" />
            </section><a-alert v-if="mustAccept && !hasAccepted" type="warning" show-icon class="required"><template
                    #message>{{ $t('client.dc3aebb8053c') }}</template><template #description>{{ $t('client.ac585ffd75db') }}</template></a-alert>
            <section class="layout">
                <aside><a-card :bordered="false" class="side-card">
                        <FileTextOutlined />
                        <h3>{{ $t('client.bda48e5f0cec') }}</h3>
                        <p>{{ $t('client.7f22181ce7ed') }}</p>
                        <div>
                            <LockOutlined /><span>{{ $t('client.ffc7051502d6') }}</span>
                        </div>
                    </a-card></aside><a-card :bordered="false" class="document"><template #title>
                        <FileTextOutlined /> {{ $t('client.66044fefde3e') }}
                    </template><template #extra><a-tag color="blue">{{ siteName }}</a-tag></template>
                    <div v-if="content" class="terms-content" v-html="content"></div><a-empty v-else
                        :description="$t('client.02909e09433c')" />
                    <div v-if="content" class="acceptance"><template v-if="hasAccepted"><a-alert type="success"
                                show-icon><template #message>{{ $t('client.649fb6adeee9') }}</template><template
                                    #description>{{ $t('client.24662da869b5') }} {{ acceptedAt || 'Không xác định'
                                    }}</template></a-alert><a-button type="primary" size="large"
                                @click="router.visit('/client/order')">{{ $t('client.61e61f62be7f') }}</a-button></template><template v-else-if="authenticated"><a-checkbox
                                v-model:checked="accepted">{{ $t('client.fcfc7beb3c71') }}</a-checkbox>
                            <div class="actions"><a-button v-if="!mustAccept" size="large"
                                    @click="router.visit('/client/order')">{{ $t('client.8a09e03d2052') }}</a-button><a-button type="primary"
                                    size="large" :disabled="!accepted" :loading="submitting" @click="submit">
                                    <CheckCircleFilled /> {{ $t('client.d70f2800beab') }}
                                </a-button></div>
                        </template><template v-else><a-alert type="info" show-icon
                                message="Vui lòng đăng nhập để xác nhận đồng ý với điều khoản." /><a-button
                                type="primary" size="large" @click="router.visit('/auth/login')">{{ $t('client.1d5caf099ff0') }}</a-button></template>
                    </div>
                </a-card>
            </section>
        </main>
    </AppShell>
</template>
<style
    scoped>
    .terms-page {
        min-height: calc(100vh - 64px);
        padding: 22px;
        background: #f5f7fb;
        color: #172033
    }

    .hero {
        position: relative;
        display: flex;
        align-items: center;
        gap: 16px;
        overflow: hidden;
        margin-bottom: 16px;
        padding: 27px 31px;
        border-radius: 17px;
        background: linear-gradient(125deg, #172348, #264f93 65%, #297db5);
        color: #fff
    }

    .hero-icon {
        display: grid;
        width: 55px;
        height: 55px;
        flex: none;
        place-items: center;
        border: 1px solid #ffffff30;
        border-radius: 14px;
        background: #ffffff14;
        font-size: 27px
    }

    .hero span {
        color: #85ccff;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 1.5px
    }

    .hero h1 {
        margin: 3px 0;
        color: #fff;
        font-size: 28px
    }

    .hero p {
        margin: 0;
        color: #cfddf0
    }

    .watermark {
        position: absolute;
        right: 35px;
        color: #ffffff13;
        font-size: 92px
    }

    .required {
        margin-bottom: 16px
    }

    .layout {
        display: grid;
        grid-template-columns: 245px minmax(0, 1fr);
        gap: 16px;
        align-items: start
    }

    .side-card,
    .document {
        border-radius: 14px;
        box-shadow: 0 5px 20px #172a4f0d
    }

    .side-card {
        text-align: center
    }

    .side-card>.anticon {
        color: #2770d5;
        font-size: 42px
    }

    .side-card h3 {
        margin: 10px 0 5px
    }

    .side-card p {
        color: #7d899b;
        font-size: 12px;
        line-height: 1.6
    }

    .side-card div {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        margin-top: 17px;
        padding: 10px;
        border-radius: 8px;
        background: #f3f7fc;
        color: #778497;
        font-size: 11px;
        text-align: left
    }

    .document :deep(.ant-card-head-title) {
        display: flex;
        align-items: center;
        gap: 8px
    }

    .terms-content {
        overflow: auto;
        max-height: 65vh;
        padding: 7px 12px 20px;
        line-height: 1.8
    }

    .terms-content :deep(h1),
    .terms-content :deep(h2),
    .terms-content :deep(h3) {
        color: #1f2d42
    }

    .terms-content :deep(img) {
        max-width: 100%;
        height: auto
    }

    .terms-content :deep(table) {
        display: block;
        overflow: auto;
        max-width: 100%;
        border-collapse: collapse
    }

    .terms-content :deep(td),
    .terms-content :deep(th) {
        padding: 8px;
        border: 1px solid #dfe4eb
    }

    .acceptance {
        margin-top: 20px;
        padding-top: 20px;
        border-top: 1px solid #e8ecf1
    }

    .acceptance>.ant-btn {
        margin-top: 14px
    }

    .actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 17px
    }

    @media(max-width:850px) {
        .layout {
            grid-template-columns: 1fr
        }

        .side-card {
            display: none
        }
    }

    @media(max-width:600px) {
        .terms-page {
            padding: 12px
        }

        .hero {
            padding: 22px
        }

        .hero-icon,
        .watermark {
            display: none
        }

        .hero h1 {
            font-size: 23px
        }

        .document :deep(.ant-card-body) {
            padding: 16px
        }

        .actions {
            flex-direction: column-reverse
        }

        .actions .ant-btn {
            width: 100%
        }
    }
</style>
