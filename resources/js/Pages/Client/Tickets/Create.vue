<script setup>
import { i18n } from '../../../i18n';

import { Head, router } from "@inertiajs/vue3";
import { reactive, ref } from "vue";
import { message } from "ant-design-vue";
import { ArrowLeftOutlined, CustomerServiceOutlined, InboxOutlined, SendOutlined } from "@ant-design/icons-vue";
import AppShell from "../../../Layouts/AppShell.vue";
const props = defineProps({ departments: Array, user: Object });
const form = reactive({ name: props.user?.name || "", email: props.user?.email || "", phone: props.user?.phone || "", title: "", support_department_id: undefined, support_issue_id: undefined, priority: "normal", content: "" });
const issues = ref([]), files = ref([]), submitting = ref(false);
const loadIssues = async (id) => { form.support_issue_id = undefined; issues.value = []; if (!id) return; const { data } = await window.axios.get("/client/tickets/get-issues", { params: { department_id: id } }); issues.value = data.issues || []; };
const beforeUpload = (file) => { if (file.size > 10 * 1024 * 1024) { message.error(file.name + i18n.global.t('client.cbfa560fe248')); return false } files.value.push(file); return false; };
const removeFile = (file) => { files.value = files.value.filter(item => item.uid !== file.uid); };
const submit = async () => {
    if (submitting.value) return;
    if (!form.name?.trim() || !form.email?.trim() || !form.title?.trim() || !form.support_department_id || !form.content?.trim()) {
        message.warning(i18n.global.t('client.1aff69bf65ba'));
        return;
    }

    submitting.value = true;
    const data = new FormData();
    Object.entries(form).forEach(([key, value]) => {
        if (value !== undefined && value !== null) data.append(key, value);
    });
    files.value.forEach(file => data.append("attachments[]", file.originFileObj || file));

    try {
        const response = await window.axios.post("/client/tickets", data, {
            headers: { Accept: "application/json" },
        });
        message.success(response.data.message);
        router.visit(response.data.redirect || "/client/tickets");
    } catch (error) {
        const errors = error.response?.data?.errors;
        const firstError = errors ? Object.values(errors).flat()[0] : null;
        message.error(firstError || error.response?.data?.message || i18n.global.t('client.4ad1547c1cb8'));
    } finally {
        submitting.value = false;
    }
};
</script>
<template>

    <Head :title="$t('client.93cd1cdf2181')" />
    <AppShell>
        <main class="create-page">
            <div class="head"><a-button html-type="button" shape="circle" @click="router.visit('/client/tickets')">
                    <ArrowLeftOutlined />
                </a-button>
                <div>
                    <h1>{{ $t('client.93cd1cdf2181') }}</h1>
                    <p>{{ $t('client.55b136b2713e') }}</p>
                </div>
            </div><a-form layout="vertical" class="form-card" @finish="submit">
                <section>
                    <h2>{{ $t('client.88ff1551b071') }}</h2><a-row :gutter="16"><a-col :xs="24" :md="8"><a-form-item :label="$t('client.ad9f29940174')"
                                required><a-input v-model:value="form.name" size="large" /></a-form-item></a-col><a-col
                            :xs="24" :md="8"><a-form-item :label="$t('client.84add5b29527')" required><a-input v-model:value="form.email"
                                    type="email" size="large" /></a-form-item></a-col><a-col :xs="24"
                            :md="8"><a-form-item :label="$t('client.58f52301a801')"><a-input v-model:value="form.phone"
                                    size="large" /></a-form-item></a-col></a-row>
                </section><a-divider />
                <section>
                    <h2>{{ $t('client.919bd68c32b5') }}</h2><a-form-item :label="$t('client.6bf2f1a186ad')" required><a-input v-model:value="form.title"
                            size="large" :placeholder="$t('client.182b033f969d')" /></a-form-item><a-row
                        :gutter="16"><a-col :xs="24" :md="12"><a-form-item :label="$t('client.05c8301bc4f7')" required><a-select
                                    v-model:value="form.support_department_id" size="large" :placeholder="$t('client.0ee7eda32f41')"
                                    @change="loadIssues"
                                    :options="(departments || []).map(item => ({ value: item.id, label: item.name }))" /></a-form-item></a-col><a-col
                            :xs="24" :md="12"><a-form-item :label="$t('client.8266518a5d68')"><a-select
                                    v-model:value="form.support_issue_id" size="large" allow-clear
                                    :placeholder="$t('client.7b0fd7f33eb5')" :disabled="!form.support_department_id"
                                    :options="issues.map(item => ({ value: item.id, label: item.name }))" /></a-form-item></a-col></a-row><a-form-item
                        :label="$t('client.28cb68d96338')" required><a-radio-group v-model:value="form.priority"
                            button-style="solid"><a-radio-button value="low">{{ $t('client.1a479af3125d') }}</a-radio-button><a-radio-button
                                value="normal">{{ $t('client.7a1fa86972c5') }}</a-radio-button><a-radio-button
                                value="high">{{ $t('client.061419df13e5') }}</a-radio-button><a-radio-button value="urgent">{{ $t('client.cb83ed3dacd1') }}</a-radio-button></a-radio-group></a-form-item><a-form-item
                        :label="$t('client.11fd1666a5d2')" required><a-textarea v-model:value="form.content" :rows="7"
                            :placeholder="$t('client.1db7a823c38e')" /></a-form-item><a-form-item
                        :label="$t('client.297e3865ac3c')"><a-upload-dragger :file-list="files" :before-upload="beforeUpload"
                            :remove="removeFile" multiple accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.xls,.xlsx,.txt">
                            <p class="upload-icon">
                                <InboxOutlined />
                            </p>
                            <p>{{ $t('client.4db785a826c7') }}</p><small>{{ $t('client.576d2dbe6bb0') }}</small>
                        </a-upload-dragger></a-form-item>
                </section>
                <div class="actions"><a-button html-type="button" size="large"
                        @click="router.visit('/client/tickets')">{{ $t('client.34ca764caf22') }}</a-button><a-button type="primary"
                        html-type="button" size="large" :loading="submitting" @click="submit">
                        <SendOutlined /> {{ $t('client.a9944f52fb83') }}
                    </a-button></div>
            </a-form>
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

    .head {
        display: flex;
        align-items: center;
        gap: 14px;
        max-width: 1000px;
        margin: 0 auto 17px
    }

    .head h1 {
        margin: 0;
        color: #172033;
        font-size: 25px
    }

    .head p {
        margin: 4px 0 0;
        color: #7b8799
    }

    .form-card {
        max-width: 1000px;
        margin: auto;
        padding: 25px 28px;
        border-radius: 15px;
        background: #fff;
        box-shadow: 0 6px 22px #172a4f0d
    }

    .form-card h2 {
        margin: 0 0 18px;
        font-size: 16px
    }

    .upload-icon {
        margin: 0;
        color: #1677ff;
        font-size: 35px
    }

    .actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 20px
    }

    @media(max-width:600px) {
        .create-page {
            padding: 12px
        }

        .form-card {
            padding: 18px
        }

        .actions {
            flex-direction: column-reverse
        }

        .actions .ant-btn {
            width: 100%
        }
    }
</style>
