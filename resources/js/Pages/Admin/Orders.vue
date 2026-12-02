<script setup>
import { Head, router } from "@inertiajs/vue3";
import { computed, reactive, ref } from "vue";
import { message, Modal } from "ant-design-vue";
import { CheckCircleOutlined, ClockCircleOutlined, CloseCircleOutlined, CopyOutlined, DeleteOutlined, DollarOutlined, EditOutlined, EyeOutlined, FilterOutlined, FundOutlined, LinkOutlined, ReloadOutlined, SafetyCertificateOutlined, SaveOutlined, ShoppingCartOutlined, StopOutlined, SyncOutlined } from "@ant-design/icons-vue";
import AppShell from "../../Layouts/AppShell.vue";
import AntPagination from "../../Components/AntPagination.vue";

const props = defineProps({ orders: Object, stats: Object, totals: Object, filters: Object, options: Object, config: Object, isMainSite: Boolean });
const rows = computed(() => props.orders?.data || []);
const filter = reactive({ ...props.filters });
const busy = ref(null), filterBusy = ref(false), detailOpen = ref(false), detailLoading = ref(false), detailData = ref(null);
const editOpen = ref(false), editSaving = ref(false), editRow = ref(null);
const editForm = reactive({ status: "Pending", link: "", quantity: 0, start_count: 0, remains: 0, charge: 0, api_order_id: "" });
const statusOptions = [
    { value: "Pending", label: "Đang chờ (Pending)" },
    { value: "Processing", label: "Đang xử lý (Processing)" },
    { value: "In progress", label: "Đang chạy (In progress)" },
    { value: "Completed", label: "Hoàn thành (Completed)" },
    { value: "Partial", label: "Một phần (Partial)" },
    { value: "Canceled", label: "Đã hủy (Canceled)" },
];
const openEdit = row => {
    editRow.value = row;
    editForm.status = row.status || "Pending";
    editForm.link = row.link || "";
    editForm.quantity = Number(row.quantity || 0);
    editForm.start_count = Number(row.start_count || 0);
    editForm.remains = Number(row.remains || 0);
    editForm.charge = Number(row.charge || 0);
    editForm.api_order_id = row.api_order_id || "";
    editOpen.value = true;
};
const submitEdit = async () => {
    if (!editRow.value) return;
    editSaving.value = true;
    try {
        const { data } = await window.axios.post(url(props.config.updateStatusUrl, editRow.value.id), {
            status: editForm.status,
            link: editForm.link,
            quantity: Number(editForm.quantity || 1),
            start_count: Number(editForm.start_count || 0),
            remains: Number(editForm.remains || 0),
            charge: Number(editForm.charge || 0),
            api_order_id: editForm.api_order_id,
        });
        message.success(data.message || "Đã cập nhật đơn hàng thành công");
        editOpen.value = false;
        router.reload({ only: ["orders", "stats", "totals"] });
    } catch (e) {
        const errs = e.response?.data?.errors;
        const firstErr = errs ? Object.values(errs).flat()[0] : null;
        message.error(firstErr || e.response?.data?.message || "Không thể cập nhật đơn hàng");
    } finally {
        editSaving.value = false;
    }
};
const money = value => `${new Intl.NumberFormat("vi-VN").format(Number(value || 0))}đ`;
const number = value => new Intl.NumberFormat("vi-VN").format(Number(value || 0));
const url = (template, id) => template.replace("__ID__", id);
const safeUrl = value => { const s = String(value || "").trim(); if (!s || /^(javascript|vbscript|data):/i.test(s)) return "#"; return /^https?:\/\//i.test(s) ? s : `https://${s}`; };
const statusColor = status => ({ Completed: "success", Pending: "warning", Processing: "processing", "In progress": "blue", Partial: "cyan", Canceled: "error", Scheduled: "purple" })[status] || "default";
const statusLabel = status => ({ Completed: "Hoàn thành", Pending: "Đang chờ", Processing: "Đang xử lý", "In progress": "Đang chạy", Partial: "Một phần", Canceled: "Đã hủy", Scheduled: "Đặt lịch" })[status] || status;
const apply = () => { filterBusy.value = true; const params = Object.fromEntries(Object.entries(filter).filter(([,v]) => v !== "" && v != null)); params.page = 1; router.get("/admin/orders", params, { preserveState: true, preserveScroll: true, replace: true, onError: () => message.error("Không thể áp dụng bộ lọc"), onFinish: () => filterBusy.value = false }); };
const reset = () => router.visit("/admin/orders");
const show = async row => {
    detailOpen.value = true; detailLoading.value = true; detailData.value = null;
    try { const { data } = await window.axios.get(url(props.config.showUrl, row.id), { headers: { Accept: "application/json" } }); detailData.value = data.order; }
    catch { message.error("Không thể tải chi tiết đơn hàng."); detailOpen.value = false; }
    finally { detailLoading.value = false; }
};
const formatJson = value => {
    if (value === null || value === undefined || value === "") return "—";
    if (typeof value === "string") { try { return JSON.stringify(JSON.parse(value), null, 2); } catch { return value; } }
    return JSON.stringify(value, null, 2);
};
const copyText = async value => { if (!value) return; await navigator.clipboard.writeText(typeof value === "string" ? value : JSON.stringify(value, null, 2)); message.success("Đã sao chép"); };
const action = (type, row) => {
    const settings = {
        cancel: ["Hủy đơn hàng", "Bạn chắc chắn muốn hủy đơn này?", props.config.cancelUrl, "post"],
        refill: ["Gửi bảo hành", "Gửi yêu cầu bảo hành cho đơn này?", props.config.refillUrl, "post"],
        process: ["Xử lý đơn đặt lịch", "Xử lý đơn đặt lịch này ngay?", props.config.processScheduledUrl, "post"],
        destroy: ["Xóa đơn hàng", "Dữ liệu đơn sẽ bị xóa vĩnh viễn.", props.config.destroyUrl, "delete"],
    }[type];
    Modal.confirm({ title: settings[0], content: settings[1], okText: "Xác nhận", cancelText: "Quay lại", okType: ["cancel","destroy"].includes(type) ? "danger" : "primary", onOk: async () => { busy.value = row.id; try { const endpoint = url(settings[2], row.id); const response = settings[3] === "delete" ? await window.axios.delete(endpoint) : await window.axios.post(endpoint); message.success(response.data?.message || "Thao tác thành công"); router.reload({ only: ["orders", "stats", "totals"] }); } catch (e) { message.error(e.response?.data?.message || "Không thể thực hiện thao tác"); } finally { busy.value = null; } } });
};
const saveStatus = async row => { busy.value = row.id; try { const { data } = await window.axios.post(url(props.config.updateStatusUrl,row.id), { status: row.status }); message.success(data.message || "Đã cập nhật trạng thái"); router.reload({ only:["orders","stats","totals"] }); } catch(e){ message.error(e.response?.data?.message || "Không thể cập nhật"); } finally { busy.value=null; } };
const statCards = computed(() => [
    { label:"Tổng đơn", value:props.stats?.total, status:"all", icon:ShoppingCartOutlined, color:"blue" },
    { label:"Hoàn thành", value:props.stats?.completed, status:"Completed", icon:CheckCircleOutlined, color:"green" },
    { label:"Đang chờ", value:props.stats?.pending, status:"Pending", icon:ClockCircleOutlined, color:"orange" },
    { label:"Đang xử lý", value:Number(props.stats?.processing||0)+Number(props.stats?.in_progress||0), status:"Processing", icon:SyncOutlined, color:"cyan" },
    { label:"Đã hủy", value:props.stats?.canceled, status:"Canceled", icon:CloseCircleOutlined, color:"red" },
    { label:"Tổng doanh thu", value:money(props.totals?.revenue), icon:DollarOutlined, color:"purple" },
    { label:"Tổng lợi nhuận", value:money(props.totals?.profit), icon:FundOutlined, color:"emerald" },
]);
</script>
<template>
<Head title="Quản lý đơn hàng"/><AppShell admin><main class="orders-admin">
    <div class="page-head"><div><span>ADMIN / ĐƠN HÀNG</span><h1>Quản lý đơn hàng</h1><p>Theo dõi và xử lý toàn bộ đơn hàng trên hệ thống.</p></div><a-button @click="router.reload()"><ReloadOutlined/> Làm mới</a-button></div>
    <div class="stats"><component :is="card.status ? 'button' : 'div'" v-for="card in statCards" :key="card.label" class="stat-card" :class="card.color" @click="card.status && (filter.status=card.status,apply())"><span class="stat-icon"><component :is="card.icon"/></span><span class="stat-content"><small>{{card.label}}</small><b>{{typeof card.value==='number'?number(card.value):card.value}}</b></span></component></div>
    <a-card class="filter-card" :bordered="false"><a-form layout="vertical" @finish="apply"><div class="filter-grid">
        <a-form-item label="Mã đơn"><a-input v-model:value="filter.order_code" allow-clear placeholder="Nhập mã đơn"/></a-form-item>
        <a-form-item label="Trạng thái"><a-select v-model:value="filter.status" show-search option-filter-prop="label"><a-select-option v-for="item in options?.statuses||[]" :key="item.value" :value="item.value" :label="item.label">{{item.label}}</a-select-option></a-select></a-form-item>
        <a-form-item label="Người đặt"><a-select v-model:value="filter.user_id" show-search allow-clear option-filter-prop="label" placeholder="Tất cả"><a-select-option v-for="item in options?.users||[]" :key="item.value" :value="item.value" :label="item.label">{{item.label}}</a-select-option></a-select></a-form-item>
        <a-form-item label="Dịch vụ"><a-select v-model:value="filter.service_id" show-search allow-clear option-filter-prop="label" placeholder="Tất cả"><a-select-option v-for="item in options?.services||[]" :key="item.value" :value="item.value" :label="item.label">{{item.label}}</a-select-option></a-select></a-form-item>
        <a-form-item label="Từ ngày"><a-input v-model:value="filter.start_date" type="date"/></a-form-item><a-form-item label="Đến ngày"><a-input v-model:value="filter.end_date" type="date"/></a-form-item>
        <a-form-item label="Hiển thị"><a-select v-model:value="filter.per_page"><a-select-option v-for="item in options?.perPage||[]" :key="item.value" :value="Number(item.value)">{{item.label}}</a-select-option></a-select></a-form-item>
    </div><div class="filter-actions"><a-button @click="reset"><ReloadOutlined/> Đặt lại</a-button><a-button type="primary" html-type="button" :loading="filterBusy" @click="apply"><FilterOutlined/> Áp dụng bộ lọc</a-button></div></a-form></a-card>
    <a-card class="table-card" :bordered="false"><div class="table-title"><div><h2>Danh sách đơn hàng</h2><p>{{orders?.total||0}} kết quả</p></div></div>
        <a-table :data-source="rows" :pagination="false" :row-key="row=>row.id" :scroll="{x:1250}" size="small">
            <a-table-column title="Đơn hàng / Dịch vụ" :width="330"><template #default="{record}"><div class="service"><a-avatar :src="record.view_platform_icon_url" shape="square">S</a-avatar><span><b>{{record.service_name_display||record.service_name||record.service?.name}}</b><small>#{{record.order_id}} · API {{record.api_order_id||'—'}}</small></span></div></template></a-table-column>
            <a-table-column title="Người đặt" :width="130"><template #default="{record}"><a :href="`/admin/users/${record.user_id}`">{{record.user?.username||'—'}}</a></template></a-table-column>
            <a-table-column title="Liên kết" :width="190"><template #default="{record}"><a :href="safeUrl(record.link)" target="_blank" rel="noopener noreferrer" class="link">{{record.link}}</a></template></a-table-column>
            <a-table-column title="Số lượng" :width="100" align="center"><template #default="{record}"><b>{{number(record.quantity)}}</b></template></a-table-column>
            <a-table-column title="Thanh toán" :width="115" align="right"><template #default="{record}"><b>{{money(record.charge)}}</b></template></a-table-column>
            <a-table-column title="Lợi nhuận" :width="115" align="right"><template #default="{record}"><b :class="record.profit>=0?'profit':'loss'">{{money(record.profit)}}</b></template></a-table-column>
            <a-table-column title="Trạng thái" :width="145" align="center"><template #default="{record}"><div v-if="record.provider?.domain==='manual'" class="manual-status"><a-select v-model:value="record.status" size="small"><a-select-option v-for="s in ['Pending','Processing','In progress','Completed','Partial','Canceled']" :key="s" :value="s">{{statusLabel(s)}}</a-select-option></a-select><a-button size="small" type="primary" :loading="busy===record.id" @click="saveStatus(record)">Lưu</a-button></div><a-tag v-else :color="statusColor(record.status)" :class="{ 'status-clickable': isMainSite }" @click="isMainSite && openEdit(record)">{{statusLabel(record.status)}}</a-tag></template></a-table-column>
            <a-table-column title="Thao tác" :width="210" fixed="right" align="center"><template #default="{record}"><a-space><a-tooltip title="Chi tiết"><a-button shape="circle" size="small" @click="show(record)"><EyeOutlined/></a-button></a-tooltip><a-tooltip v-if="isMainSite" title="Sửa đơn & trạng thái"><a-button shape="circle" size="small" type="primary" ghost @click="openEdit(record)"><EditOutlined/></a-button></a-tooltip><a-button v-if="record.view_can_process_scheduled" size="small" @click="action('process',record)">Xử lý</a-button><a-button v-if="record.view_can_cancel" danger size="small" @click="action('cancel',record)"><StopOutlined/> Hủy</a-button><a-dropdown><a-button size="small">•••</a-button><template #overlay><a-menu><a-menu-item v-if="isMainSite" @click="openEdit(record)"><EditOutlined/> Sửa đơn hàng</a-menu-item><a-menu-item v-if="record.view_can_refill" @click="action('refill',record)"><SafetyCertificateOutlined/> Bảo hành</a-menu-item><a-menu-item v-if="isMainSite" danger @click="action('destroy',record)"><DeleteOutlined/> Xóa</a-menu-item></a-menu></template></a-dropdown></a-space></template></a-table-column>
        </a-table><AntPagination :links="orders?.links" :from="orders?.from" :to="orders?.to" :total="orders?.total" :current-page="orders?.current_page" :per-page="orders?.per_page"/>
    </a-card>
    <a-modal v-model:open="detailOpen" :footer="null" width="820px" class="order-detail-modal">
        <template #title><div class="modal-heading"><span><EyeOutlined/></span><div><b>Chi tiết đơn hàng #{{detailData?.order_id}}</b><small v-if="detailData">Tạo {{detailData.created_at}} · Cập nhật {{detailData.updated_at}}</small></div></div></template>
        <div v-if="detailLoading" class="detail-loading"><a-spin/><span>Đang tải dữ liệu đơn hàng...</span></div>
        <div v-else-if="detailData" class="order-detail">
            <div class="detail-hero"><div><small>Mã đơn hệ thống</small><b>#{{detailData.order_id}}</b></div><div><small>Mã đơn API</small><b>{{detailData.api_order_id||'Chưa có'}}</b></div><a-tag :color="statusColor(detailData.status)">{{statusLabel(detailData.status)}}</a-tag></div>
            <div class="detail-columns">
                <section class="detail-card"><header>Người đặt</header><div class="user-line"><a-avatar>{{detailData.username?.charAt(0)?.toUpperCase()}}</a-avatar><span><b>{{detailData.username||'Không xác định'}}</b><a :href="`mailto:${detailData.email}`">{{detailData.email||'—'}}</a><small v-if="detailData.child_panel">{{detailData.child_panel}}</small></span></div></section>
                <section class="detail-card finance-card"><header>Tài chính</header><div class="finance-grid"><span><small>Giá bán</small><b>{{money(detailData.charge)}}</b></span><span><small>Giá gốc</small><b>{{money(detailData.base_cost)}}</b></span><span><small>Lợi nhuận</small><b :class="detailData.profit>=0?'profit':'loss'">{{money(detailData.profit)}}</b></span></div></section>
            </div>
            <section class="detail-card service-detail"><header>Dịch vụ & đơn hàng</header><div class="service-name"><a-avatar :src="detailData.platform_icon" shape="square">S</a-avatar><span><small>{{detailData.platform||'Dịch vụ SMM'}} · #{{detailData.service_id}}</small><b>{{detailData.service_name||'Dịch vụ đã xóa'}}</b><em v-if="detailData.provider">Nhà cung cấp: {{detailData.provider}}</em></span></div><div class="link-box"><LinkOutlined/><a :href="safeUrl(detailData.link)" target="_blank" rel="noopener noreferrer">{{detailData.link}}</a><a-button size="small" type="text" @click="copyText(detailData.link)"><CopyOutlined/></a-button></div><div class="quantity-grid"><span><small>Số lượng</small><b>{{number(detailData.quantity)}}</b></span><span><small>Bắt đầu</small><b>{{number(detailData.start_count)}}</b></span><span><small>Còn lại</small><b>{{number(detailData.remains)}}</b></span><span><small>Đã chạy</small><b>{{number(Math.max(0,detailData.quantity-detailData.remains))}}</b></span></div></section>
            <section class="detail-card api-detail"><header><span>Dữ liệu API</span><a-tag color="default">Gỡ lỗi</a-tag></header><div class="api-grid"><div class="api-code"><div class="api-code-head"><b>Request</b><a-button v-if="detailData.request" size="small" type="text" @click="copyText(detailData.request)"><CopyOutlined/> Sao chép</a-button></div><pre :class="{empty:!detailData.request}">{{formatJson(detailData.request)}}</pre></div><div class="api-code"><div class="api-code-head"><b>Response</b><a-button v-if="detailData.response" size="small" type="text" @click="copyText(detailData.response)"><CopyOutlined/> Sao chép</a-button></div><pre :class="{empty:!detailData.response}">{{formatJson(detailData.response)}}</pre></div></div></section>
        </div>
    </a-modal>
    <a-modal v-model:open="editOpen" :footer="null" width="600px" centered class="order-edit-modal">
        <template #title>
            <div class="modal-heading">
                <span><EditOutlined/></span>
                <div>
                    <b>Sửa đơn hàng #{{editRow?.order_id}}</b>
                    <small v-if="editRow">{{editRow.user?.username || '—'}} · {{editRow.service_name_display || editRow.service_name || editRow.service?.name}}</small>
                </div>
            </div>
        </template>
        <a-form v-if="editRow" :model="editForm" layout="vertical" class="edit-order-form" @finish="submitEdit">
            <a-alert
                v-if="['Canceled','Partial'].includes(editForm.status) && editForm.status !== editRow.status"
                type="warning"
                show-icon
                class="edit-refund-alert"
                message="Chuyển sang Hủy hoặc Một phần sẽ tự động hoàn tiền phần chưa chạy (theo Số lượng còn lại) cho khách hàng."
            />
            <div class="edit-grid-2">
                <a-form-item label="Trạng thái đơn hàng">
                    <a-select v-model:value="editForm.status" size="large">
                        <a-select-option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{opt.label}}</a-select-option>
                    </a-select>
                </a-form-item>
                <a-form-item label="Mã đơn API (Provider Order ID)">
                    <a-input v-model:value="editForm.api_order_id" size="large" placeholder="Để trống nếu không có" />
                </a-form-item>
            </div>
            <a-form-item label="Liên kết / UID (Link)">
                <a-input v-model:value="editForm.link" size="large" placeholder="Nhập đường dẫn hoặc UID..." />
            </a-form-item>
            <div class="edit-grid-3">
                <a-form-item label="Số lượng đặt">
                    <a-input-number v-model:value="editForm.quantity" :min="1" :precision="0" size="large" style="width:100%" />
                </a-form-item>
                <a-form-item label="Bắt đầu (Start count)">
                    <a-input-number v-model:value="editForm.start_count" :min="0" :precision="0" size="large" style="width:100%" />
                </a-form-item>
                <a-form-item label="Còn lại (Remains)">
                    <a-input-number v-model:value="editForm.remains" :min="0" :precision="0" size="large" style="width:100%" />
                </a-form-item>
            </div>
            <div class="edit-quick-remains">
                <span>Điền nhanh Còn lại:</span>
                <a-button size="small" @click="editForm.remains = 0">0 (Đã xong)</a-button>
                <a-button size="small" @click="editForm.remains = Number(editForm.quantity || 0)">= Số lượng ({{number(editForm.quantity)}})</a-button>
            </div>
            <a-form-item label="Tổng tiền thanh toán (VNĐ)">
                <a-input-number v-model:value="editForm.charge" :min="0" :step="100" size="large" style="width:100%" addon-after="đ" />
            </a-form-item>
            <div class="edit-modal-actions">
                <a-button @click="editOpen = false">Hủy</a-button>
                <a-button type="primary" html-type="button" :loading="editSaving" @click="submitEdit"><SaveOutlined/> Lưu thay đổi</a-button>
            </div>
        </a-form>
    </a-modal>
</main></AppShell>
</template>
<style scoped>
.orders-admin{min-height:calc(100vh - 64px);padding:22px;background:#f5f7fb}.page-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}.page-head span{color:#1677ff;font-size:10px;font-weight:800}.page-head h1{margin:4px 0;font-size:25px}.page-head p{margin:0;color:#7d899b;font-size:12px}.stats{display:grid;grid-template-columns:repeat(7,1fr);gap:10px;margin-bottom:14px}.stat-card{position:relative;display:flex;align-items:center;gap:10px;min-width:0;min-height:72px;padding:12px;border:1px solid #e5eaf1;border-radius:11px;text-align:left;background:#fff;box-shadow:0 3px 12px #17203308;overflow:hidden}.stat-card:after{position:absolute;left:0;top:14px;bottom:14px;width:3px;border-radius:0 4px 4px 0;background:var(--accent);content:""}.stats button.stat-card{font:inherit;cursor:pointer;transition:.18s}.stats button.stat-card:hover{transform:translateY(-2px);box-shadow:0 8px 20px #17203314}.stat-icon{display:grid;place-items:center;width:36px;height:36px;flex:0 0 36px;border-radius:10px;color:var(--accent);background:var(--soft);font-size:17px}.stat-content{display:grid;min-width:0}.stats small{color:#78859a;font-size:9px}.stats b{margin-top:4px;overflow:hidden;color:#17233a;font-size:15px;text-overflow:ellipsis;white-space:nowrap}.stat-card.blue{--accent:#1677ff;--soft:#eaf3ff}.stat-card.green{--accent:#22a447;--soft:#eaf8ee}.stat-card.orange{--accent:#f59e0b;--soft:#fff6df}.stat-card.cyan{--accent:#0891b2;--soft:#e7f9fc}.stat-card.red{--accent:#ef4444;--soft:#fff0f0}.stat-card.purple{--accent:#8b5cf6;--soft:#f3edff}.stat-card.emerald{--accent:#059669;--soft:#e9faf4}.stat-card.emerald b{color:#059669}.profit{color:#16a34a}.loss{color:#dc2626}.filter-card,.table-card{margin-bottom:12px;border-radius:10px;box-shadow:none}.filter-card :deep(.ant-card-body){padding:14px}.filter-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:10px}.filter-grid :deep(.ant-form-item){margin:0}.filter-grid :deep(.ant-form-item-label>label){font-size:10px;font-weight:600}.filter-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:12px;padding-top:12px;border-top:1px solid #edf0f4}.table-card :deep(.ant-card-body){padding:0}.table-title{padding:14px 16px;border-bottom:1px solid #edf0f4}.table-title h2{margin:0;font-size:14px}.table-title p{margin:3px 0 0;color:#8994a5;font-size:9px}.service{display:flex;align-items:center;gap:9px}.service span{display:grid;min-width:0}.service b{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px}.service small{margin-top:3px;color:#8994a5;font-size:9px}.link{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.manual-status{display:flex;gap:4px}.manual-status .ant-select{width:95px}.status-clickable{cursor:pointer}.edit-order-form{margin-top:8px}.edit-refund-alert{margin-bottom:14px;border-radius:9px}.edit-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}.edit-grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.edit-quick-remains{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:-8px 0 14px;font-size:12px;color:#64748b}.edit-modal-actions{display:flex;justify-content:flex-end;gap:8px;padding-top:8px;border-top:1px solid #edf1f5}.modal-heading{display:flex;align-items:center;gap:10px}.modal-heading>span{display:grid;place-items:center;width:36px;height:36px;border-radius:10px;color:#1677ff;background:#eaf3ff}.modal-heading>div{display:grid}.modal-heading b{font-size:15px}.modal-heading small{margin-top:2px;color:#8793a5;font-size:9px;font-weight:400}.detail-loading{display:flex;align-items:center;justify-content:center;gap:10px;min-height:280px;color:#7d899b}.order-detail{display:grid;gap:13px}.detail-hero{display:grid;grid-template-columns:1fr 1fr auto;align-items:center;gap:15px;padding:14px 16px;border:1px solid #dbe9ff;border-radius:11px;background:linear-gradient(110deg,#f4f8ff,#f8fbff)}.detail-hero>div{display:grid}.detail-hero small,.detail-card small{color:#8490a2;font-size:9px}.detail-hero b{margin-top:3px;color:#17233a;font-size:13px}.detail-columns{display:grid;grid-template-columns:1fr 1.25fr;gap:13px}.detail-card{padding:15px;border:1px solid #e7ebf1;border-radius:11px;background:#fff}.detail-card>header{margin-bottom:13px;padding-bottom:10px;border-bottom:1px solid #edf1f5;color:#26354d;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em}.user-line,.service-name{display:flex;align-items:center;gap:11px}.user-line>span,.service-name>span{display:grid;min-width:0}.user-line b{font-size:12px}.user-line a{margin-top:3px;font-size:10px}.user-line small{margin-top:3px}.finance-grid,.quantity-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.finance-grid>span,.quantity-grid>span{display:grid;padding:10px;border-radius:8px;background:#f7f9fc}.finance-grid b,.quantity-grid b{margin-top:4px;font-size:13px}.service-name b{margin-top:3px;overflow:hidden;color:#17233a;font-size:12px;text-overflow:ellipsis;white-space:nowrap}.service-name em{margin-top:3px;color:#8692a4;font-size:9px;font-style:normal}.link-box{display:flex;align-items:center;gap:8px;margin:13px 0;padding:8px 10px;border:1px solid #e1e7ef;border-radius:8px;background:#f8fafc}.link-box>a{min-width:0;flex:1;overflow:hidden;font-size:10px;text-overflow:ellipsis;white-space:nowrap}.quantity-grid{grid-template-columns:repeat(4,1fr)}.api-detail>header{display:flex;align-items:center;justify-content:space-between}.api-detail>header .ant-tag{margin:0}.api-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}.api-code{min-width:0;overflow:hidden;border:1px solid #dfe6ef;border-radius:9px;background:#17233a}.api-code-head{display:flex;align-items:center;justify-content:space-between;min-height:38px;padding:6px 10px;border-bottom:1px solid #ffffff18;color:#e5edf8;background:#202f49}.api-code-head b{font-size:10px;text-transform:uppercase;letter-spacing:.05em}.api-code-head :deep(.ant-btn){color:#b9c8db;font-size:9px}.api-code pre{min-height:130px;max-height:250px;margin:0;overflow:auto;padding:12px;color:#bfdbfe;font-size:9px;line-height:1.65;white-space:pre-wrap;word-break:break-word}.api-code pre.empty{display:grid;place-items:center;color:#71809a}:deep(.ant-table){font-size:11px}:deep(.ant-table-thead>tr>th){background:#f8fafc;font-size:10px;text-transform:uppercase}@media(max-width:1200px){.stats{grid-template-columns:repeat(4,1fr)}.filter-grid{grid-template-columns:repeat(4,1fr)}}@media(max-width:700px){.detail-columns{grid-template-columns:1fr}.api-grid{grid-template-columns:1fr}.detail-hero{grid-template-columns:1fr 1fr}.detail-hero>.ant-tag{grid-column:1/-1;width:max-content}.quantity-grid{grid-template-columns:1fr 1fr}.orders-admin{padding:12px}.stats{grid-template-columns:repeat(2,1fr)}.filter-grid{grid-template-columns:1fr 1fr}.page-head{align-items:flex-start}.page-head p{display:none}}
</style>