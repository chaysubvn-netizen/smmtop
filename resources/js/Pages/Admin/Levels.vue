<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { message } from 'ant-design-vue';
import { CheckCircleOutlined, CrownOutlined, DollarOutlined, PercentageOutlined, SaveOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';

const props = defineProps({ levels: Array, stats: Object, config: Object });
const saving = ref(false);
const errors = reactive({});
const rows = reactive(props.levels.map(level => ({ ...level })));
const number = value => new Intl.NumberFormat('vi-VN').format(Number(value || 0));
const cards = computed(() => [
    { label: 'Tổng cấp bậc', value: props.stats.total, icon: CrownOutlined, tone: 'blue' },
    { label: 'Đang hoạt động', value: props.stats.active, icon: CheckCircleOutlined, tone: 'green' },
    { label: 'Mốc nạp cao nhất', value: `${number(props.stats.highest_deposit)} VND`, icon: DollarOutlined, tone: 'purple' },
    { label: '% giá cao nhất', value: `${number(props.stats.highest_price_percent)}%`, icon: PercentageOutlined, tone: 'orange' },
]);
const levelTone = name => ({ dong: 'default', bac: 'blue', vang: 'gold', bach_kim: 'purple' }[name] || 'blue');
const fieldError = (index, field) => errors[`levels.${index}.${field}`]?.[0];
async function save() {
    saving.value = true; Object.keys(errors).forEach(key => delete errors[key]);
    try {
        await window.axios.post(props.config.updateThresholdsUrl, { levels: rows.map(row => ({ id: row.id, min_deposit: Number(row.min_deposit || 0), benefits: row.benefits || null })) });
        await window.axios.post(props.config.updateDefaultPricesUrl, { level_prices: rows.filter(row => row.is_active).map(row => ({ level: row.name, price_increase_percent: Number(row.price_increase_percent || 0) })) });
        message.success('Đã cập nhật cấp bậc và cấu hình giá.');
        router.reload({ only: ['levels', 'stats'] });
    } catch (error) {
        Object.assign(errors, error.response?.data?.errors || {});
        message.error(error.response?.data?.message || Object.values(error.response?.data?.errors || {})?.[0]?.[0] || 'Không thể cập nhật cấp bậc.');
    } finally { saving.value = false; }
}
</script>

<template>
<Head title='Quản lý cấp bậc - Admin'/><AppShell admin><main class='levels-admin-page'>
<header class='page-head'><div><span>ADMIN / NGƯỜI DÙNG</span><h1>Quản lý cấp bậc</h1><p>Cấu hình mốc nạp, quyền lợi và phần trăm giá cho từng cấp thành viên.</p></div><a-button type='primary' :loading='saving' @click='save'><SaveOutlined/> Lưu cấu hình</a-button></header>
<section class='stats'><a-card v-for='card in cards' :key='card.label' :bordered='false' class='stat'><span :class='[`stat-icon`,card.tone]'><component :is='card.icon'/></span><div><small>{{card.label}}</small><b>{{card.value}}</b></div></a-card></section>
<a-alert class='notice' type='info' show-icon message='Cách áp dụng cấp bậc' description='Thành viên được tự động xếp cấp theo tổng tiền nạp. Phần trăm giá là mức tăng mặc định áp dụng cho dịch vụ ở cấp tương ứng.'/>
<a-card :bordered='false' class='table-card'><template #title><CrownOutlined class='blue-text'/> Danh sách cấp bậc</template><div class='table-wrap'><table><thead><tr><th>Cấp bậc</th><th>Mốc nạp tối thiểu</th><th>% tăng giá mặc định</th><th>Quyền lợi</th><th>Trạng thái</th></tr></thead><tbody>
<tr v-for='(row,index) in rows' :key='row.id'><td><div class='level-cell'><a-avatar :class='[`level-avatar`,row.name]'><CrownOutlined/></a-avatar><span><a-tag :color='levelTone(row.name)'>{{row.display_name}}</a-tag><small>{{row.name}} · Thứ tự #{{row.order}}</small><p>{{row.description}}</p></span></div></td>
<td><a-input-number v-model:value='row.min_deposit' :min='0' :step='1000' class='wide' :status='fieldError(index,`min_deposit`)?`error`:``' addon-after='VND'/><small v-if='fieldError(index,`min_deposit`)' class='error'>{{fieldError(index,'min_deposit')}}</small><small v-else class='hint'>Hiện tại: {{number(row.min_deposit)}} VND</small></td>
<td><a-input-number v-model:value='row.price_increase_percent' :min='0' :max='1000' :step='0.1' class='percent-input' addon-after='%'/><small class='hint'>Tính trên giá gốc dịch vụ</small></td>
<td><a-textarea v-model:value='row.benefits' :rows='3' :maxlength='1000' placeholder='Nhập quyền lợi của cấp bậc...'/><small v-if='fieldError(index,`benefits`)' class='error'>{{fieldError(index,'benefits')}}</small><small v-else class='hint'>Hiển thị tại trang cấp bậc khách hàng</small></td>
<td><span :class='[`status`,row.is_active?`active`:`inactive`]'><i></i>{{row.is_active?'Hoạt động':'Tạm dừng'}}</span></td></tr>
</tbody></table></div><div class='card-footer'><span>Thay đổi chỉ có hiệu lực sau khi bấm lưu.</span><a-button type='primary' :loading='saving' @click='save'><SaveOutlined/> Lưu cấu hình</a-button></div></a-card>
</main></AppShell>
</template>

<style scoped>
.levels-admin-page{min-height:calc(100vh - 64px);padding:22px;background:#f5f7fb}.page-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:16px}.page-head>div>span{color:#1677ff;font-size:10px;font-weight:800}.page-head h1{margin:4px 0;font-size:25px;color:#182230}.page-head p{margin:0;color:#7d899b;font-size:12px}.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:13px}.stat{border-radius:12px}.stat :deep(.ant-card-body){display:flex;align-items:center;gap:12px;padding:15px}.stat-icon{display:grid;width:42px;height:42px;place-items:center;border-radius:11px;font-size:20px}.stat-icon.blue{color:#1677ff;background:#eaf3ff}.stat-icon.green{color:#16a34a;background:#ecfdf3}.stat-icon.purple{color:#7c3aed;background:#f3e8ff}.stat-icon.orange{color:#ea580c;background:#fff3e8}.stat small{display:block;color:#8290a2;font-size:9px}.stat b{display:block;color:#182230;font-size:17px}.notice{margin-bottom:13px}.table-card{border-radius:12px;box-shadow:none}.blue-text{color:#1677ff}.table-card :deep(.ant-card-body){padding:0}.table-wrap{overflow:auto}table{width:100%;min-width:1050px;border-collapse:collapse}th{padding:11px 14px;color:#778398;background:#f8fafc;font-size:10px;text-align:left;text-transform:uppercase}td{padding:14px;border-top:1px solid #edf1f5;font-size:11px;vertical-align:top}tbody tr:hover{background:#fbfdff}.level-cell{display:flex;gap:10px;min-width:225px}.level-cell>span{display:block}.level-cell small,.level-cell p{display:block;margin:3px 0 0;color:#8995a7;font-size:9px}.level-cell p{max-width:230px;white-space:normal}.level-avatar{flex:none}.level-avatar.dong{background:#a16207}.level-avatar.bac{background:#64748b}.level-avatar.vang{background:#d97706}.level-avatar.bach_kim{background:#7c3aed}.wide{width:230px}.percent-input{width:165px}.hint,.error{display:block;margin-top:5px;color:#8995a7;font-size:9px}.error{color:#ef4444}.status{display:inline-flex;align-items:center;gap:6px;font-weight:600;white-space:nowrap}.status i{width:7px;height:7px;border-radius:50%;background:currentColor}.status.active{color:#16a34a}.status.inactive{color:#ef4444}.card-footer{display:flex;align-items:center;justify-content:flex-end;gap:14px;padding:14px;border-top:1px solid #edf1f5}.card-footer span{color:#8995a7;font-size:10px}@media(max-width:900px){.stats{grid-template-columns:1fr 1fr}}@media(max-width:600px){.levels-admin-page{padding:12px}.page-head{align-items:flex-start;flex-direction:column}.stats{grid-template-columns:1fr}.card-footer{align-items:flex-end;flex-direction:column}}
</style>
