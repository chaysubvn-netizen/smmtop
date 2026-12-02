<script setup>
import { i18n } from '../../../i18n';

import { Head, router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { message } from "ant-design-vue";
import { ArrowLeftOutlined, DownloadOutlined, SendOutlined } from "@ant-design/icons-vue";
import AppShell from "../../../Layouts/AppShell.vue";
const props = defineProps({ ticket: Object });
const reply = ref(""), sending = ref(false);
const messages = computed(() => [{ id: "initial", message: props.ticket?.content, is_admin: false, sender: "Bạn", created_at: props.ticket?.created_at }, ...(props.ticket?.replies || [])]);
const statusMeta = computed(() => ({ open: [i18n.global.t('client.fix_ticket_open'), "blue"], in_progress: [i18n.global.t('client.fix_ticket_progress'), "cyan"], resolved: [i18n.global.t('client.fix_ticket_resolved'), "green"], closed: [i18n.global.t('client.fix_ticket_closed'), "default"] }[props.ticket?.status] || [props.ticket?.status, "default"]));
const priorityMeta = computed(() => ({ low: [i18n.global.t('client.fix_priority_low'), "cyan"], normal: [i18n.global.t('client.fix_priority_normal'), "orange"], high: [i18n.global.t('client.fix_priority_high'), "red"], urgent: [i18n.global.t('client.fix_priority_urgent'), "magenta"] }[props.ticket?.priority] || [props.ticket?.priority, "default"]));
const sendReply = async () => { if (!reply.value.trim()) return; sending.value = true; try { const { data } = await window.axios.post("/client/tickets/" + props.ticket.id + "/reply", { message: reply.value.trim() }, { headers: { Accept: "application/json" } }); message.success(data.message || i18n.global.t('client.ae097d82163d')); reply.value = ""; router.reload() } catch (error) { message.error(error.response?.data?.message || i18n.global.t('client.e9fd14250a70')) } finally { sending.value = false } };
</script>
<template>

    <Head :title="ticket?.ticket_number || $t('client.919bd68c32b5')" />
    <AppShell>
        <main class="show-page">
            <header><a-button shape="circle" @click="router.visit('/client/tickets')">
                    <ArrowLeftOutlined />
                </a-button>
                <div><span>{{ ticket?.ticket_number }}</span>
                    <h1>{{ ticket?.title }}</h1>
                </div><a-space><a-tag :color="priorityMeta[1]">{{ priorityMeta[0] }}</a-tag><a-tag
                        :color="statusMeta[1]">{{ statusMeta[0] }}</a-tag></a-space>
            </header>
            <section class="layout"><a-card :bordered="false" class="chat-card">
                    <div class="messages">
                        <div v-for="item in messages" :key="item.id" class="message" :class="{ admin: item.is_admin }">
                            <div class="avatar">{{ item.is_admin ? 'HT' : 'B' }}</div>
                            <div>
                                <div class="meta"><b>{{ item.sender }}</b><small>{{ item.created_at }}</small></div>
                                <p>{{ item.message }}</p>
                            </div>
                        </div>
                    </div>
                    <div v-if="ticket?.status !== 'closed'" class="composer"><a-textarea v-model:value="reply" :rows="3"
                            :placeholder="$t('client.93562a23562f')" @keydown.ctrl.enter="sendReply" />
                        <div><small>{{ $t('client.1684f591d94d') }}</small><a-button type="primary" :loading="sending"
                                :disabled="!reply.trim()" @click="sendReply">
                                <SendOutlined /> {{ $t('client.21a05d6e7c52') }}
                            </a-button></div>
                    </div><a-alert v-else type="warning" show-icon
                        :message="$t('client.fix_ticket_no_reply')" />
                </a-card>
                <aside><a-card :bordered="false" class="info-card" :title="$t('client.919bd68c32b5')">
                        <dl>
                            <dt>{{ $t('client.369620cc3457') }}</dt>
                            <dd>{{ ticket?.department || '-' }}</dd>
                            <dt>{{ $t('client.954613680f6b') }}</dt>
                            <dd>{{ ticket?.issue || '-' }}</dd>
                            <dt>{{ $t('client.8b2d9e8a26a5') }}</dt>
                            <dd>{{ ticket?.created_at }}</dd>
                            <dt>{{ $t('client.e03c1401e314') }}</dt>
                            <dd><a-tag :color="statusMeta[1]">{{ statusMeta[0] }}</a-tag></dd>
                        </dl>
                    </a-card><a-card v-if="ticket?.attachments?.length" :bordered="false" class="info-card"
                        :title="$t('client.297e3865ac3c')"><a v-for="file in ticket.attachments" :key="file.id" :href="file.url"
                            target="_blank" class="file">
                            <DownloadOutlined /><span>{{ file.name }}</span>
                        </a></a-card></aside>
            </section>
        </main>
    </AppShell>
</template>
<style
    scoped>
    .show-page {
        min-height: calc(100vh - 64px);
        padding: 22px;
        background: #f5f7fb
    }

    header {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 17px;
        padding: 18px 22px;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 5px 18px #172a4f0d
    }

    header>div {
        flex: 1
    }

    header span {
        color: #2870dc;
        font-size: 11px;
        font-weight: 800
    }

    header h1 {
        margin: 2px 0 0;
        color: #172033;
        font-size: 20px
    }

    .layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 290px;
        gap: 16px
    }

    .chat-card,
    .info-card {
        border-radius: 14px;
        box-shadow: 0 5px 20px #172a4f0d
    }

    .messages {
        display: flex;
        min-height: 380px;
        max-height: 60vh;
        flex-direction: column;
        gap: 18px;
        overflow: auto;
        padding: 5px
    }

    .message {
        display: flex;
        gap: 10px;
        align-self: flex-end;
        width: min(78%, 700px);
        flex-direction: row-reverse
    }

    .message.admin {
        align-self: flex-start;
        flex-direction: row
    }

    .avatar {
        display: grid;
        width: 36px;
        height: 36px;
        flex: 0 0 36px;
        place-items: center;
        border-radius: 10px;
        background: #245fc7;
        color: #fff;
        font-size: 11px;
        font-weight: 800
    }

    .message.admin .avatar {
        background: #16a36a
    }

    .message>div:last-child {
        min-width: 0
    }

    .meta {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-bottom: 5px;
        font-size: 11px
    }

    .admin .meta {
        justify-content: flex-start
    }

    .meta small {
        color: #929cad
    }

    .message p {
        margin: 0;
        padding: 11px 14px;
        border-radius: 13px 3px 13px 13px;
        background: #eaf2ff;
        line-height: 1.6;
        white-space: pre-wrap
    }

    .message.admin p {
        border-radius: 3px 13px 13px 13px;
        background: #edf8f3
    }

    .composer {
        margin-top: 20px;
        padding-top: 16px;
        border-top: 1px solid #edf0f4
    }

    .composer>div {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 8px
    }

    .composer small {
        color: #98a1b0
    }

    .info-card {
        margin-bottom: 16px
    }

    .info-card dl {
        margin: 0
    }

    .info-card dt {
        margin-top: 12px;
        color: #929cad;
        font-size: 11px
    }

    .info-card dd {
        margin: 3px 0;
        color: #27364d;
        font-weight: 650
    }

    .file {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 7px 0;
        padding: 9px;
        border-radius: 8px;
        background: #f5f8fc;
        color: #245fc7
    }

    .file span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap
    }

    @media(max-width:850px) {
        .layout {
            grid-template-columns: 1fr
        }

        .layout aside {
            order: -1
        }
    }

    @media(max-width:600px) {
        .show-page {
            padding: 12px
        }

        header {
            align-items: flex-start;
            flex-wrap: wrap
        }

        .message {
            width: 92%
        }

        .messages {
            min-height: 300px
        }
    }
</style>
