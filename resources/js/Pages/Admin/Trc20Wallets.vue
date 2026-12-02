<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { message, Modal } from 'ant-design-vue';
import { CheckCircleOutlined, DeleteOutlined, EditOutlined, QrcodeOutlined, SearchOutlined, StopOutlined, WalletOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';

const props = defineProps({ wallets: Array });
const keyword = ref(''), modalOpen = ref(false), saving = ref(false), editingId = ref(null);
const errors = reactive({});
const form = reactive({ name: '', address: '', qr_code: '', is_active: true });

const rows = computed(() => { 
    const term = keyword.value.trim().toLowerCase(); 
    return term ? props.wallets.filter(row => `${row.id} ${row.name} ${row.address}`.toLowerCase().includes(term)) : props.wallets; 
});

const modalTitle = computed(() => editingId.value ? 'Chỉnh sửa ví TRC20' : 'Thêm ví TRC20');

function clearErrors(){ Object.keys(errors).forEach(key=>delete errors[key]); }
function reset(){ 
    Object.assign(form,{name:'',address:'',qr_code:'',is_active:true}); 
    editingId.value=null; clearErrors(); 
}

function openCreate(){ reset(); modalOpen.value=true; }

function openEdit(row){ 
    reset(); 
    editingId.value=row.id; 
    Object.assign(form,{name:row.name,address:row.address||'',qr_code:row.qr_code||'',is_active:row.is_active}); 
    modalOpen.value=true; 
}

async function save(){ 
    saving.value=true; clearErrors(); 
    try { 
        const payload={...form,is_active:form.is_active?1:0}; 
        const response=editingId.value ? await window.axios.put(`/admin/trc20-wallets/${editingId.value}`,payload) : await window.axios.post(`/admin/trc20-wallets`,payload); 
        message.success(response.data?.message||'Đã lưu ví TRC20.'); 
        modalOpen.value=false; 
        router.reload({only:['wallets']}); 
    } catch(error){ 
        Object.assign(errors,error.response?.data?.errors||{}); 
        message.error(error.response?.data?.message||Object.values(error.response?.data?.errors||{})?.[0]?.[0]||'Không thể lưu.'); 
    } finally{saving.value=false;} 
}

function remove(row){ 
    Modal.confirm({
        title:'Xóa ví TRC20?',
        content:`Bạn có chắc chắn muốn xóa ví ${row.name}?`,
        okText:'Xóa',cancelText:'Hủy',okType:'danger',
        async onOk(){
            try{
                const {data}=await window.axios.delete(`/admin/trc20-wallets/${row.id}`);
                message.success(data.message||'Đã xóa ví TRC20.');
                router.reload({only:['wallets']});
            }catch(error){
                message.error(error.response?.data?.message||'Không thể xóa.');
            }
        }
    }); 
}
</script>

<template>
    <Head title='Quản lý Ví TRC20 - Admin'/>
    <AppShell admin>
        <main class='sources-page'>
            <header class='page-head'>
                <div><span>ADMIN / THANH TOÁN</span><h1>Ví USDT (TRC20)</h1><p>Quản lý địa chỉ ví nhận USDT tự động qua mạng TRC20 (TronGrid).</p></div>
                <div class='actions'>
                    <a-button type='primary' @click='openCreate'>Thêm ví TRC20</a-button>
                </div>
            </header>

            <a-card :bordered='false' class='search-card'>
                <a-input v-model:value='keyword' allow-clear placeholder='Tìm tên ví, địa chỉ...'>
                    <template #prefix><SearchOutlined/></template>
                </a-input>
                <span>{{rows.length}} / {{wallets.length}} ví</span>
            </a-card>

            <section class='source-grid'>
                <a-card v-for='row in rows' :key='row.id' :bordered='false' class='source-card'>
                    <template #title>
                        <div class='source-title'>
                            <a-avatar><WalletOutlined/></a-avatar>
                            <span><b>{{row.name}}</b><small>ID #{{row.id}}</small></span>
                            <span :class='[`status`,row.is_active?`active`:`inactive`]'><i></i>{{row.is_active?'Hoạt động':'Tạm dừng'}}</span>
                        </div>
                    </template>
                    <div class='details'>
                        <div><small>ĐỊA CHỈ TRC20</small><b>{{row.address||'Chưa cấu hình'}}</b></div>
                        <div><small>MÃ QR</small><a v-if='row.qr_code' :href='row.qr_code' target='_blank'><QrcodeOutlined/> Xem QR</a><b v-else>Không có QR</b></div>
                    </div>
                    <div class='card-actions'>
                        <span></span>
                        <a-space>
                            <a-button @click='openEdit(row)'><EditOutlined/> Sửa</a-button>
                            <a-button danger @click='remove(row)'><DeleteOutlined/> Xóa</a-button>
                        </a-space>
                    </div>
                </a-card>
                <a-empty v-if='!rows.length' description='Chưa có ví TRC20 nào'/>
            </section>

            <a-modal v-model:open='modalOpen' :title='modalTitle' :confirm-loading='saving' :ok-text='editingId?`Cập nhật`:`Thêm mới`' cancel-text='Đóng' width='500px' @ok='save'>
                <a-form layout='vertical'>
                    <div class='form-grid'>
                        <a-form-item class='full' label='Tên hiển thị' required :validate-status='errors.name?`error`:``' :help='errors.name?.[0]'><a-input v-model:value='form.name' placeholder='Ví dụ: Ví USDT Trọng'/></a-form-item>
                        <a-form-item class='full' label='Địa chỉ ví TRC20' required :validate-status='errors.address?`error`:``' :help='errors.address?.[0]'><a-input v-model:value='form.address' placeholder='TXYZ...'/></a-form-item>
                        <a-form-item class='full' label='Link mã QR (Tùy chọn)' :validate-status='errors.qr_code?`error`:``' :help='errors.qr_code?.[0]'><a-input v-model:value='form.qr_code' placeholder='https://...'/></a-form-item>
                        <a-form-item class='full' label='Trạng thái'><span class='switch-row'><a-switch v-model:checked='form.is_active'/> {{form.is_active?'Đang bật':'Đang tắt'}}</span></a-form-item>
                    </div>
                </a-form>
            </a-modal>
        </main>
    </AppShell>
</template>

<style scoped>
.sources-page{min-height:calc(100vh - 64px);padding:22px;background:#f5f7fb}.page-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:16px}.page-head>div:first-child>span{color:#1677ff;font-size:10px;font-weight:800}.page-head h1{margin:4px 0;font-size:25px}.page-head p{margin:0;color:#7d899b;font-size:12px}.actions{display:flex;gap:8px}.search-card{margin-bottom:12px}.search-card :deep(.ant-card-body){display:flex;align-items:center;gap:12px}.search-card .ant-input-affix-wrapper{max-width:520px}.search-card span{color:#8190a3;font-size:10px}.source-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.source-card{border-radius:12px}.source-title{display:flex;align-items:center;gap:10px}.source-title>span:nth-child(2){display:grid}.source-title small{color:#8995a7;font-size:9px}.source-title .status{margin-left:auto}.status{display:inline-flex;align-items:center;gap:6px;font-size:10px;font-weight:600}.status i{width:7px;height:7px;border-radius:50%;background:currentColor}.status.active{color:#16a34a}.status.inactive{color:#ef4444}.details{display:grid;grid-template-columns:1fr 1fr;gap:16px;padding-bottom:15px}.details>div{display:grid;gap:4px;min-width:0}.details small{color:#8995a7;font-size:8px;font-weight:700}.details b,.details a{overflow:hidden;color:#344054;font-size:11px;text-overflow:ellipsis;white-space:nowrap}.card-actions{display:flex;align-items:center;justify-content:space-between;padding-top:12px;border-top:1px solid #edf1f5}.card-actions>span{color:#8995a7;font-size:9px}.form-grid{display:grid;grid-template-columns:1fr;gap:0 14px}.full{grid-column:1/-1}.switch-row{display:flex;align-items:center;gap:8px}@media(max-width:900px){.source-grid{grid-template-columns:1fr 1fr}}@media(max-width:650px){.sources-page{padding:12px}.page-head{align-items:flex-start;flex-direction:column}.actions{width:100%;flex-wrap:wrap}.source-grid,.form-grid{grid-template-columns:1fr}.full{grid-column:auto}.details{grid-template-columns:1fr}.card-actions{align-items:flex-start;flex-direction:column;gap:10px}.search-card :deep(.ant-card-body){align-items:flex-start;flex-direction:column}}
</style>
