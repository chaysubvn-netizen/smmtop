<script setup>
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import { message, Modal } from 'ant-design-vue';
import { CloudDownloadOutlined, FileSearchOutlined, HistoryOutlined, ReloadOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';

const props = defineProps({ currentVersion: String, checkUrl: String, runUrl: String, phpVersion: String, laravelVersion: String });
const checking = ref(false), running = ref(false), result = ref(null), history = ref([]), log = ref(null), logOpen = ref(false), checkedAt = ref('Chưa kiểm tra');

try { history.value = JSON.parse(localStorage.getItem('system_update_history') || '[]'); } catch (_) {}
const saveHistory = () => localStorage.setItem('system_update_history', JSON.stringify(history.value));
async function checkUpdate() {
    checking.value = true;
    try { const { data } = await axios.get(props.checkUrl); if (data.status !== 'success') throw new Error(data.message); result.value = data; checkedAt.value = new Date().toLocaleString('vi-VN'); message.success(data.has_update ? 'Đã tìm thấy phiên bản mới' : 'Bạn đang dùng phiên bản mới nhất'); }
    catch (e) { message.error(e.response?.data?.message || e.message || 'Không thể kiểm tra cập nhật'); }
    finally { checking.value = false; }
}
function showLog(item) { log.value = item; logOpen.value = true; }
function clearHistory() { Modal.confirm({ title: 'Xóa toàn bộ lịch sử cập nhật?', okType: 'danger', onOk() { history.value = []; saveHistory(); } }); }
function runUpdate() {
    if (!result.value?.has_update) return;
    Modal.confirm({ title: 'Bắt đầu cập nhật?', content: 'Hệ thống sẽ tải mã nguồn, giải nén và chạy migration. Hãy sao lưu trước khi tiếp tục.', okText: 'Bắt đầu cập nhật', cancelText: 'Hủy', async onOk() {
        running.value = true; const version = result.value.data.version;
        try { const { data } = await axios.post(props.runUrl, { url: result.value.data.url, version }); if (data.status !== 'success') throw new Error(data.message); const item = { version, status: 'success', time: new Date().toLocaleString('vi-VN'), file: result.value.data.url.split('/').pop(), logs: ['Bắt đầu tải file update...', 'Tải file thành công.', 'Đang giải nén thành công.', 'Đang chạy migration...', 'Cập nhật hoàn tất thành công!'] }; history.value.unshift(item); saveHistory(); showLog(item); message.success('Cập nhật thành công'); }
        catch (e) { const item = { version, status: 'error', time: new Date().toLocaleString('vi-VN'), logs: ['Cập nhật thất bại: ' + (e.response?.data?.message || e.message)] }; history.value.unshift(item); saveHistory(); message.error(item.logs[0]); }
        finally { running.value = false; }
    } });
}
</script>

<template><Head title="Cập nhật hệ thống"/><AppShell admin><main class="page"><header><div><h1><CloudDownloadOutlined/> Cập nhật hệ thống</h1><p>Kiểm tra phiên bản và nâng cấp nền tảng</p></div><a-button :loading="checking" @click="checkUpdate"><ReloadOutlined/> Kiểm tra cập nhật</a-button></header><section class="cards"><div><small>PHIÊN BẢN</small><b>{{ currentVersion }}</b></div><div><small>LẦN CUỐI</small><b>{{ checkedAt }}</b></div><div><small>PHP</small><b>{{ phpVersion }}</b></div><div><small>LARAVEL</small><b>{{ laravelVersion }}</b></div></section><a-alert v-if="result" :type="result.has_update ? 'warning' : 'success'" show-icon :message="result.has_update ? 'Có phiên bản mới: '+result.data.version : 'Hệ thống đã được cập nhật phiên bản mới nhất: '+currentVersion"/><a-card class="progress" :bordered="false"><h2><CloudDownloadOutlined/> Tiến trình cập nhật</h2><a-alert type="warning" show-icon message="Lưu ý: Hệ thống nên được sao lưu trước khi nâng cấp."/><a-button class="install" type="primary" :loading="running" :disabled="!result?.has_update" @click="runUpdate"><CloudDownloadOutlined/> Tải và cài đặt hệ thống</a-button></a-card><div class="history-head"><h2><HistoryOutlined/> Lịch sử cập nhật</h2><a-button danger size="small" @click="clearHistory">Xóa tất cả</a-button></div><a-table :data-source="history" :pagination="false" row-key="time"><a-table-column title="PHIÊN BẢN" key="version"><template #default="{record}"><a-tag>{{record.version}}</a-tag></template></a-table-column><a-table-column title="TRẠNG THÁI" key="status"><template #default="{record}"><span :class="record.status">● {{record.status==='success'?'Hoàn tất':'Thất bại'}}</span></template></a-table-column><a-table-column title="ADMIN" key="admin">Admin</a-table-column><a-table-column title="THỜI GIAN" data-index="time"/><a-table-column title="" key="action"><template #default="{record}"><a-button type="text" @click="showLog(record)"><FileSearchOutlined/></a-button></template></a-table-column></a-table><a-modal v-model:open="logOpen" title="Nhật ký cập nhật" :footer="null"><a-descriptions bordered :column="2"><a-descriptions-item label="Phiên bản">{{log?.version}}</a-descriptions-item><a-descriptions-item label="Trạng thái">{{log?.status==='success'?'Hoàn tất':'Thất bại'}}</a-descriptions-item><a-descriptions-item label="File" :span="2">{{log?.file||'—'}}</a-descriptions-item><a-descriptions-item label="Thời gian" :span="2">{{log?.time}}</a-descriptions-item></a-descriptions><pre>{{(log?.logs||[]).join('\n')}}</pre></a-modal></main></AppShell></template>

<style scoped>.page{padding:22px;min-height:calc(100vh - 64px);background:#f5f7fb}header,.history-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}h1{margin:0;font-size:25px}h2{font-size:16px;margin:0 0 16px}p{margin:4px 0;color:#8190a3}.cards{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-bottom:24px}.cards div{padding:24px;border-radius:15px;background:#fff;box-shadow:0 2px 8px #172b4d12}.cards small{display:block;color:#8190a3;font-size:11px;margin-bottom:8px}.cards b{font-size:20px}.progress{margin:24px 0}.install{width:100%;height:48px;margin-top:18px}.history-head{margin-top:24px}.success{color:#35a853}.error{color:#ef4444}pre{white-space:pre-wrap;line-height:1.7;margin-top:18px}@media(max-width:750px){.page{padding:12px}.cards{grid-template-columns:1fr 1fr}header{align-items:flex-start;gap:10px;flex-direction:column}} </style>
