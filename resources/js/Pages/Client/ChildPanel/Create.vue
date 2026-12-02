<script setup>
import { i18n } from '../../../i18n';

import { Head, router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { message } from "ant-design-vue";
import { ArrowLeftOutlined, CheckCircleFilled, CopyOutlined, GlobalOutlined, RocketOutlined, SearchOutlined } from "@ant-design/icons-vue";
import AppShell from "../../../Layouts/AppShell.vue";
const props = defineProps({ monthlyPrice: Number, balance: Number });
const step = ref(1), domain = ref(""), checkedDomain = ref(""), checking = ref(false), creating = ref(false), agreed = ref(false), result = ref(null);
const enough = computed(() => Number(props.balance) >= Number(props.monthlyPrice));
const money = v => Number(v || 0).toLocaleString("vi-VN") + "₫";
const checkDomain = async () => { checking.value = true; checkedDomain.value = ""; try { const { data } = await window.axios.post("/client/child-panel/check-domain", { domain: domain.value.trim() }); checkedDomain.value = data.domain; domain.value = data.domain; message.success(data.message) } catch (e) { message.error(e.response?.data?.message || i18n.global.t('client.08105a1ef70d')) } finally { checking.value = false } };
const create = async () => { if (!agreed.value || !enough.value) return; creating.value = true; try { const { data } = await window.axios.post("/client/child-panel", { domain: checkedDomain.value }, { headers: { Accept: "application/json" } }); result.value = data; step.value = 3; message.success(i18n.global.t('client.e39a7527e57a')) } catch (e) { const errors = e.response?.data?.errors; message.error(e.response?.data?.message || (errors ? Object.values(errors).flat()[0] : null) || i18n.global.t('client.c5c314c965fc')) } finally { creating.value = false } };
const copy = async value => { await navigator.clipboard.writeText(value || ""); message.success(i18n.global.t('client.40e825dba70d')) };
</script>
<template>

    <Head :title="$t('client.5ec58078f0f6')" />
    <AppShell>
        <main class="create-page">
            <header><a-button shape="circle" @click="router.visit('/client/child-panel')">
                    <ArrowLeftOutlined />
                </a-button>
                <div>
                    <h1>{{ $t('client.5ec58078f0f6') }}</h1>
                    <p>{{ $t('client.ed32e99bf7b2') }}</p>
                </div>
                <div class="price"><small>{{ $t('client.aac21da50546') }}</small><b>{{ money(monthlyPrice) }}</b></div>
            </header>
            <section class="steps">
                <div v-for="item in 3" :key="item" :class="{ active: step >= item }"><span>{{ step > item ? '✓' : item
                        }}</span><small>{{ ['Kiểm tra tên miền', 'Xác nhận', 'Hoàn thành'][item - 1] }}</small></div>
            </section><a-card :bordered="false" class="wizard"><template v-if="step === 1">
                    <div class="section-title">
                        <GlobalOutlined />
                        <div>
                            <h2>{{ $t('client.0f914395ae2a') }}</h2>
                            <p>{{ $t('client.64939692d18e') }}</p>
                        </div>
                    </div><a-alert type="info" show-icon class="guide"><template #message>{{ $t('client.1cf48b206c9f') }}</template><template #description>{{ $t('client.fa93d66f2fcf') }}</template></a-alert><label>{{ $t('client.01c21684f612') }}</label><a-input-search v-model:value="domain" size="large"
                        :placeholder="$t('client.5188ba6ca701')" enter-button="Kiểm tra" :loading="checking"
                        @search="checkDomain"><template #prefix>
                            <GlobalOutlined />
                        </template></a-input-search>
                    <div v-if="checkedDomain" class="valid">
                        <CheckCircleFilled />
                        <div><b>{{ checkedDomain }}</b><span>{{ $t('client.90297d948f9a') }}</span></div>
                    </div>
                    <div class="footer"><a-button type="primary" size="large" :disabled="!checkedDomain"
                            @click="step = 2">{{ $t('client.f202ea231224') }}</a-button></div>
                </template><template v-else-if="step === 2">
                    <div class="section-title">
                        <RocketOutlined />
                        <div>
                            <h2>{{ $t('client.1138c9ce3b21') }}</h2>
                            <p>{{ $t('client.a2cfb8de01f1') }}</p>
                        </div>
                    </div>
                    <div class="summary">
                        <div><span>{{ $t('client.ff2d97b46ce7') }}</span><b>{{ checkedDomain }}</b></div>
                        <div><span>{{ $t('client.a558032a4b14') }}</span><b>{{ money(monthlyPrice) }}</b></div>
                        <div><span>{{ $t('client.0f33e086d651') }}</span><b :class="{ danger: !enough }">{{ money(balance) }}</b></div>
                        <div><span>{{ $t('client.da6857b87e20') }}</span><b>{{ money(Math.max(0, balance - monthlyPrice)) }}</b></div>
                    </div><a-alert v-if="!enough" type="error" show-icon
                        message="Số dư không đủ. Vui lòng nạp thêm tiền trước khi tạo website." /><a-alert v-else
                        type="warning" show-icon
                        message="Hệ thống sẽ trừ phí tháng đầu và tự động thêm tên miền vào Cloudflare cùng hosting." /><a-checkbox
                        v-model:checked="agreed" class="agree">{{ $t('client.61033922c398') }}</a-checkbox>
                    <div class="footer between"><a-button size="large" @click="step = 1">{{ $t('client.8a09e03d2052') }}</a-button><a-button
                            type="primary" size="large" :loading="creating" :disabled="!agreed || !enough"
                            @click="create">
                            <RocketOutlined /> {{ $t('client.1a73744c01cb') }}
                        </a-button></div>
                </template><template v-else>
                    <div class="success">
                        <CheckCircleFilled />
                        <h2>{{ $t('client.53336b25c89e') }}</h2>
                        <p>{{ $t('client.773d05090f82') }}</p>
                    </div>
                    <div class="ns-grid">
                        <div v-for="(value, index) in [result?.panel?.nameserver1, result?.panel?.nameserver2]"
                            :key="index"><small>{{ $t('client.66453ab8d1b5') }} {{ index + 1
                                }}</small><code>{{ value || 'Đang cập nhật...' }}</code><a-button v-if="value" type="text"
                                @click="copy(value)">
                                <CopyOutlined />
                            </a-button></div>
                    </div>
                    <div class="install"><span>{{ $t('client.5190be0c7ccc') }}</span><a :href="result?.install_url" target="_blank">{{
                            result?.install_url }}</a></div><a-steps direction="vertical" size="small" :current="0"
                        class="instructions"><a-step :title="$t('client.c8e27fd114ed')"
                            :description="$t('client.caae8ff2b93f')" /><a-step
                            :title="$t('client.5eb04bd68121')"
                            :description="$t('client.47af25eb1f87')" /><a-step
                            :title="$t('client.11adef479098')"
                            :description="$t('client.45a7b417f805')" /></a-steps>
                    <div class="footer"><a-space><a-button @click="router.visit('/client/child-panel')">{{ $t('client.ef9cafbb5dc5') }}</a-button><a-button type="primary" :href="result?.install_url"
                                target="_blank">{{ $t('client.11adef479098') }}</a-button></a-space></div>
                </template></a-card>
        </main>
    </AppShell>
</template>
<style
    scoped>
    .create-page {
        min-height: calc(100vh - 64px);
        padding: 22px;
        background: #f5f7fb
    }

    header {
        display: flex;
        align-items: center;
        gap: 14px;
        max-width: 900px;
        margin: 0 auto 17px
    }

    header>div:nth-child(2) {
        flex: 1
    }

    header h1 {
        margin: 0;
        color: #172033;
        font-size: 25px
    }

    header p {
        margin: 4px 0 0;
        color: #7b8799
    }

    .price {
        display: flex;
        flex-direction: column;
        padding: 10px 14px;
        border-radius: 10px;
        background: #eaf3ff;
        color: #55729f
    }

    .price b {
        color: #185dc4;
        font-size: 17px
    }

    .steps {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        max-width: 650px;
        margin: 0 auto 18px
    }

    .steps div {
        position: relative;
        display: flex;
        align-items: center;
        flex-direction: column;
        gap: 5px;
        color: #a1a9b6
    }

    .steps div:after {
        position: absolute;
        top: 15px;
        left: 60%;
        width: 80%;
        height: 2px;
        background: #dfe4eb;
        content: ""
    }

    .steps div:last-child:after {
        display: none
    }

    .steps span {
        z-index: 1;
        display: grid;
        width: 31px;
        height: 31px;
        place-items: center;
        border-radius: 50%;
        background: #e5e9ef;
        font-weight: 700
    }

    .steps div.active {
        color: #1765d1
    }

    .steps div.active span {
        background: #1677ff;
        color: #fff
    }

    .steps small {
        font-weight: 650
    }

    .wizard {
        max-width: 900px;
        margin: auto;
        border-radius: 15px;
        box-shadow: 0 7px 25px #172a4f12
    }

    .wizard :deep(.ant-card-body) {
        padding: 28px
    }

    .section-title {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px
    }

    .section-title>.anticon {
        display: grid;
        width: 45px;
        height: 45px;
        place-items: center;
        border-radius: 11px;
        background: #eaf3ff;
        color: #1677ff;
        font-size: 22px
    }

    .section-title h2 {
        margin: 0;
        font-size: 19px
    }

    .section-title p {
        margin: 3px 0 0;
        color: #7d899c
    }

    .guide {
        margin-bottom: 20px
    }

    .wizard label {
        display: block;
        margin-bottom: 7px;
        font-weight: 650
    }

    .valid {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 13px;
        padding: 12px;
        border-radius: 9px;
        background: #eaf8f1;
        color: #159463
    }

    .valid>.anticon {
        font-size: 23px
    }

    .valid div {
        display: flex;
        flex-direction: column
    }

    .valid span {
        font-size: 12px
    }

    .footer {
        display: flex;
        justify-content: flex-end;
        margin-top: 24px
    }

    .footer.between {
        justify-content: space-between
    }

    .summary {
        margin-bottom: 18px;
        border: 1px solid #e5e9ef;
        border-radius: 11px
    }

    .summary div {
        display: flex;
        justify-content: space-between;
        padding: 13px 15px;
        border-bottom: 1px solid #edf0f4
    }

    .summary div:last-child {
        border: 0
    }

    .summary span {
        color: #748095
    }

    .danger {
        color: #e5484d
    }

    .agree {
        margin-top: 18px
    }

    .success {
        text-align: center
    }

    .success>.anticon {
        color: #22ad70;
        font-size: 58px
    }

    .success h2 {
        margin: 10px 0 4px
    }

    .success p {
        margin: 0 auto 22px;
        max-width: 600px;
        color: #778397
    }

    .ns-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px
    }

    .ns-grid>div {
        position: relative;
        display: flex;
        flex-direction: column;
        padding: 13px;
        border: 1px solid #dfe7f2;
        border-radius: 10px;
        background: #f7faff
    }

    .ns-grid small {
        color: #8994a5
    }

    .ns-grid code {
        color: #245fc7;
        font-weight: 700
    }

    .ns-grid .ant-btn {
        position: absolute;
        right: 5px;
        top: 10px
    }

    .install {
        display: flex;
        justify-content: space-between;
        margin: 14px 0;
        padding: 13px;
        border-radius: 9px;
        background: #edf8f3
    }

    .instructions {
        margin-top: 20px
    }

    @media(max-width:600px) {
        .create-page {
            padding: 12px
        }

        header {
            align-items: flex-start;
            flex-wrap: wrap
        }

        .price {
            width: 100%
        }

        .wizard :deep(.ant-card-body) {
            padding: 18px
        }

        .steps small {
            font-size: 10px
        }

        .ns-grid {
            grid-template-columns: 1fr
        }

        .footer.between {
            gap: 8px
        }

        .install {
            flex-direction: column
        }
    }
</style>
