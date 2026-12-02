<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { message, Modal } from 'ant-design-vue';
import { CheckCircleOutlined, DeleteOutlined, DollarOutlined, EditOutlined, GlobalOutlined, PauseCircleOutlined, PlusOutlined, SearchOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';

const props = defineProps({ currencies: Array, currencyCodes: Array, stats: Object, config: Object });
const keyword = ref(''), modalOpen = ref(false), saving = ref(false), editingId = ref(null);
const errors = reactive({});
const form = reactive({ name: '', code: undefined, symbol_left: '', symbol_right: '', rate_to_vnd: 1, decimal_places: 0, thousand_separator: 'DOT', is_default: false, is_active: true });
const rows = computed(() => { const term = keyword.value.trim().toLowerCase(); return term ? props.currencies.filter(row => `${row.id} ${row.name} ${row.code}`.toLowerCase().includes(term)) : props.currencies; });
const codeOptions = computed(() => props.currencyCodes.map(item => ({ value: item.code, label: `${item.code} — ${item.name}` })));
const modalTitle = computed(() => editingId.value ? 'Chỉnh sửa tiền tệ' : 'Thêm tiền tệ');
const modalOk = computed(() => editingId.value ? 'Cập nhật' : 'Thêm mới');
const validation = key => errors[key] ? 'error' : '';
const statusClass = row => ['status', row.is_active ? 'active' : 'inactive'];
const url = (template, id) => template.replace('__ID__', id);
const number = value => new Intl.NumberFormat('vi-VN').format(Number(value || 0));
const rate = value => new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 4 }).format(Number(value || 0));
function clearErrors() { Object.keys(errors).forEach(key => delete errors[key]); }
function resetForm() { Object.assign(form, { name: '', code: undefined, symbol_left: '', symbol_right: '', rate_to_vnd: 1, decimal_places: 0, thousand_separator: 'DOT', is_default: false, is_active: true }); editingId.value = null; clearErrors(); }
function openCreate() { resetForm(); modalOpen.value = true; }
function openEdit(row) { resetForm(); editingId.value = row.id; Object.assign(form, { name: row.name, code: row.code, symbol_left: row.symbol_left || '', symbol_right: row.symbol_right || '', rate_to_vnd: row.rate_to_vnd, decimal_places: row.decimal_places, thousand_separator: row.thousand_separator === ',' ? 'COMMA' : 'DOT', is_default: row.is_default, is_active: row.is_active }); modalOpen.value = true; }
function selectCode(code) { if (!form.name) form.name = props.currencyCodes.find(item => item.code === code)?.name || ''; }
async function save() {
    saving.value = true; clearErrors();
    try { const payload = { ...form, is_default: form.is_default ? 1 : 0, is_active: form.is_active ? 1 : 0 }; const response = editingId.value ? await window.axios.put(url(props.config.updateUrl, editingId.value), payload) : await window.axios.post(props.config.storeUrl, payload); message.success(response.data?.message || 'Đã lưu tiền tệ.'); modalOpen.value = false; router.reload({ only: ['currencies', 'stats'] }); }
    catch (error) { Object.assign(errors, error.response?.data?.errors || {}); message.error(error.response?.data?.message || Object.values(error.response?.data?.errors || {})?.[0]?.[0] || 'Không thể lưu tiền tệ.'); }
    finally { saving.value = false; }
}
function remove(row) {
    if (row.is_default) { message.warning('Không thể xóa tiền tệ mặc định.'); return; }
    Modal.confirm({ title: 'Xóa tiền tệ?', content: `Bạn có chắc muốn xóa ${row.name} (${row.code})?`, okText: 'Xóa', cancelText: 'Hủy', okType: 'danger', async onOk() { try { const { data } = await window.axios.delete(url(props.config.deleteUrl, row.id)); message.success(data.message || 'Đã xóa tiền tệ.'); router.reload({ only: ['currencies', 'stats'] }); } catch (error) { message.error(error.response?.data?.message || 'Không thể xóa tiền tệ.'); } } });
}
</script>

<template><Head title='Quản lý tiền tệ - Admin'/><AppShell admin><main class='currency-page'>
<header class='page-head'><div><span>ADMIN / HỆ THỐNG</span><h1>Quản lý tiền tệ</h1><p>Cấu hình tỷ giá, ký hiệu và cách hiển thị tiền tệ.</p></div><a-button type='primary' @click='openCreate'><PlusOutlined/> Thêm tiền tệ</a-button></header>
<section class='stats'><div class='stat'><GlobalOutlined/><span><small>Tổng tiền tệ</small><b>{{number(stats.total)}}</b></span></div><div class='stat green'><CheckCircleOutlined/><span><small>Đang hoạt động</small><b>{{number(stats.active)}}</b></span></div><div class='stat red'><PauseCircleOutlined/><span><small>Tạm dừng</small><b>{{number(stats.inactive)}}</b></span></div><div class='stat purple'><DollarOutlined/><span><small>Mặc định</small><b>{{stats.default}}</b></span></div></section>
<a-card :bordered='false' class='search-card'><a-input v-model:value='keyword' allow-clear placeholder='Tìm tên, mã hoặc ID...'><template #prefix><SearchOutlined/></template></a-input><span>{{rows.length}} / {{currencies.length}} tiền tệ</span></a-card>
<a-card :bordered='false' class='table-card'><div class='table-wrap'><table><thead><tr><th>Tiền tệ</th><th>Tỷ giá</th><th>Ký hiệu</th><th>Định dạng</th><th>Trạng thái</th><th class='right'>Thao tác</th></tr></thead><tbody>
<tr v-for='row in rows' :key='row.id'><td><div class='currency-cell'><a-avatar :size='42'>{{row.code.slice(0,1)}}</a-avatar><span><b>{{row.name}}</b><small>{{row.code}} · ID #{{row.id}}</small></span><a-tag v-if='row.is_default' color='gold'>Mặc định</a-tag></div></td><td><b>1 {{row.code}} = {{rate(row.rate_to_vnd)}} VND</b></td><td><code>{{row.symbol_left || '—'}} 1.000 {{row.symbol_right || '—'}}</code></td><td>{{row.decimal_places}} số lẻ · dấu {{row.thousand_separator}}</td><td><span :class='statusClass(row)'><i></i>{{row.is_active?'Hoạt động':'Tạm dừng'}}</span></td><td class='right'><a-space><a-button size='small' @click='openEdit(row)'><EditOutlined/></a-button><a-button size='small' danger :disabled='row.is_default' @click='remove(row)'><DeleteOutlined/></a-button></a-space></td></tr>
<tr v-if='!rows.length'><td colspan='6'><a-empty description='Không tìm thấy tiền tệ phù hợp'/></td></tr></tbody></table></div></a-card>
<a-modal v-model:open='modalOpen' :title='modalTitle' :confirm-loading='saving' :ok-text='modalOk' cancel-text='Đóng' width='720px' @ok='save'><a-form layout='vertical'><div class='form-grid'>
<a-form-item label='Mã tiền tệ' required :validate-status='validation(`code`)' :help='errors.code?.[0]'><a-select v-model:value='form.code' show-search :options='codeOptions' placeholder='Chọn mã ISO' @change='selectCode'/></a-form-item>
<a-form-item label='Tên tiền tệ' required :validate-status='validation(`name`)' :help='errors.name?.[0]'><a-input v-model:value='form.name' placeholder='Ví dụ: Vietnamese Dong'/></a-form-item>
<a-form-item label='Ký hiệu bên trái' :help='errors.symbol_left?.[0]'><a-input v-model:value='form.symbol_left' maxlength='10' placeholder='Ví dụ: $'/></a-form-item>
<a-form-item label='Ký hiệu bên phải' :help='errors.symbol_right?.[0]'><a-input v-model:value='form.symbol_right' maxlength='10' placeholder='Ví dụ: ₫'/></a-form-item>
<a-form-item label='Tỷ giá sang VND' required :validate-status='validation(`rate_to_vnd`)' :help='errors.rate_to_vnd?.[0]'><a-input-number v-model:value='form.rate_to_vnd' :min='0.0001' :step='0.0001' class='wide'/><small class='hint'>1 {{form.code || 'đơn vị'}} bằng bao nhiêu VND.</small></a-form-item>
<a-form-item label='Số chữ số thập phân' required :help='errors.decimal_places?.[0]'><a-input-number v-model:value='form.decimal_places' :min='0' :max='4' class='wide'/></a-form-item>
<a-form-item label='Dấu phân cách hàng nghìn' required :help='errors.thousand_separator?.[0]'><a-radio-group v-model:value='form.thousand_separator'><a-radio value='DOT'>Dấu chấm (.)</a-radio><a-radio value='COMMA'>Dấu phẩy (,)</a-radio></a-radio-group></a-form-item>
<div class='switches'><label><a-switch v-model:checked='form.is_active'/> Hoạt động</label><label><a-switch v-model:checked='form.is_default'/> Đặt làm mặc định</label></div>
</div></a-form></a-modal>
</main></AppShell></template>

<style scoped>
.currency-page{min-height:calc(100vh - 64px);padding:22px;background:#f5f7fb}.page-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:16px}.page-head span{color:#1677ff;font-size:10px;font-weight:800}.page-head h1{margin:4px 0;font-size:25px}.page-head p{margin:0;color:#7d899b;font-size:12px}.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:11px;margin-bottom:13px}.stat{--color:#1677ff;display:flex;align-items:center;gap:12px;padding:15px;border:1px solid #e4eaf1;border-radius:12px;background:#fff;color:var(--color);font-size:21px}.stat.green{--color:#16a34a}.stat.red{--color:#ef4444}.stat.purple{--color:#7c3aed}.stat span{display:grid}.stat small{color:#8290a2;font-size:9px}.stat b{color:#182230;font-size:18px}.search-card{margin-bottom:11px}.search-card :deep(.ant-card-body){display:flex;align-items:center;gap:12px}.search-card .ant-input-affix-wrapper{max-width:520px}.search-card span{color:#8190a3;font-size:10px}.table-card{border-radius:11px;box-shadow:none}.table-card :deep(.ant-card-body){padding:0}.table-wrap{overflow:auto}table{width:100%;min-width:900px;border-collapse:collapse}th{padding:11px 14px;color:#778398;background:#f8fafc;font-size:10px;text-align:left;text-transform:uppercase}td{padding:12px 14px;border-top:1px solid #edf1f5;font-size:11px;vertical-align:middle}tbody tr:hover{background:#fbfdff}.currency-cell{display:flex;align-items:center;gap:10px;min-width:240px}.currency-cell>span{display:grid}.currency-cell b{font-size:12px}.currency-cell small{color:#8995a7;font-size:9px}code{padding:4px 7px;border-radius:5px;background:#f1f5f9;color:#536176}.status{display:inline-flex;align-items:center;gap:6px;font-weight:600;white-space:nowrap}.status i{width:7px;height:7px;border-radius:50%;background:currentColor}.status.active{color:#16a34a}.status.inactive{color:#ef4444}.right{text-align:right}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 14px}.wide{width:100%}.hint{display:block;margin-top:5px;color:#8995a7;font-size:9px}.switches{display:flex;align-items:center;gap:22px}.switches label{display:flex;align-items:center;gap:8px;font-size:12px}@media(max-width:900px){.stats{grid-template-columns:1fr 1fr}}@media(max-width:600px){.currency-page{padding:12px}.page-head{align-items:flex-start;flex-direction:column}.stats,.form-grid{grid-template-columns:1fr}.search-card :deep(.ant-card-body){align-items:flex-start;flex-direction:column}.switches{align-items:flex-start;flex-direction:column;gap:10px}}
</style>
