<script setup>
import { Head, router } from "@inertiajs/vue3";
import { computed, onMounted, ref } from "vue";
import { Empty, message, Modal } from "ant-design-vue";
import {
    HistoryOutlined, BellOutlined, CheckCircleOutlined, ClockCircleOutlined,
    CustomerServiceOutlined, DollarOutlined, DownloadOutlined, EyeInvisibleOutlined,
    LineChartOutlined, ReloadOutlined, ShoppingCartOutlined, SyncOutlined,
    TeamOutlined, ToolOutlined, UserAddOutlined, WalletOutlined,
} from "@ant-design/icons-vue";
import AppShell from "../../Layouts/AppShell.vue";

const props = defineProps({ dashboard: Object, system: Object });
const d = computed(() => props.dashboard || {});
const money = value => `${new Intl.NumberFormat("vi-VN").format(Number(value || 0))}đ`;
const number = value => new Intl.NumberFormat("vi-VN").format(Number(value || 0));
const statusColor = status => ({ Completed:"success", Pending:"warning", Processing:"processing", "In progress":"blue", Canceled:"error", open:"warning", in_progress:"processing", resolved:"success", closed:"default" })[status] || "default";
const ticketLabel = status => ({ open:"Đang mở", in_progress:"Đang xử lý", resolved:"Đã giải quyết", closed:"Đã đóng" })[status] || status;

const updateVisible = ref(false), checking = ref(false), updating = ref(false), updateResult = ref(null);
const checkUpdate = async (silent=false) => {
    checking.value = true;
    try { const {data}=await window.axios.get(props.system.checkUrl); updateResult.value=data; if(data.has_update) updateVisible.value=true; else if(!silent) message.success("Hệ thống đang ở phiên bản mới nhất"); }
    catch(e){ if(!silent) message.error(e.response?.data?.message || "Không thể kết nối máy chủ cập nhật"); }
    finally{ checking.value=false; }
};
const hideUpdate = () => { localStorage.setItem("hideSystemInfoUntil", String(Date.now()+86400000)); updateVisible.value=false; };
const runUpdate = () => Modal.confirm({ title:"Cập nhật hệ thống", content:"Quá trình cập nhật có thể làm gián đoạn hệ thống trong giây lát.", okText:"Bắt đầu cập nhật", cancelText:"Quay lại", onOk: async()=>{ updating.value=true; try{ const {data}=await window.axios.post(props.system.updateUrl,{url:updateResult.value?.data?.url,version:updateResult.value?.data?.version}); if(!(data.success||data.status==="success")) throw new Error(data.message); message.success("Cập nhật thành công"); setTimeout(()=>location.reload(),1200); }catch(e){message.error(e.response?.data?.message||e.message||"Cập nhật thất bại");}finally{updating.value=false;} } });
onMounted(()=>{ if(!props.system?.isMainSite)return; const until=Number(localStorage.getItem("hideSystemInfoUntil")||0); updateVisible.value=Date.now()>=until; checkUpdate(true); });

const headlineCards = computed(()=>[
    {label:"Tổng thành viên",value:number(d.value.totalUsers),note:`${number(d.value.usersToday)} đăng ký hôm nay`,icon:TeamOutlined,color:"blue",href:"/admin/users"},
    {label:"Tổng nạp tiền",value:money(d.value.totalDeposits),note:`${money(d.value.depositsToday)} hôm nay`,icon:WalletOutlined,color:"green",href:"/admin/deposits"},
    {label:"Tổng đơn hàng",value:number(d.value.totalOrders),note:`${number(d.value.ordersToday)} đơn hôm nay`,icon:ShoppingCartOutlined,color:"orange",href:"/admin/orders"},
    {label:"Tổng lợi nhuận",value:money(d.value.totalProfit),note:`Doanh thu ${money(d.value.totalRevenue)}`,icon:DollarOutlined,color:"purple",href:"/admin/cashflows"},
]);
const userStats=computed(()=>[["Đăng ký hôm nay",d.value.usersToday],["Tuần này",d.value.usersThisWeek],["Tháng này",d.value.usersThisMonth],["Tổng số dư",money(d.value.totalUserBalance)]]);
const depositStats=computed(()=>[["Tổng nạp",money(d.value.totalDeposits)],["Hôm nay",money(d.value.depositsToday)],["Tuần này",money(d.value.depositsThisWeek)],["Tháng này",money(d.value.depositsThisMonth)]]);
const orderStats=computed(()=>[["Tổng đơn",d.value.totalOrders],["Hôm nay",d.value.ordersToday],["Đang chờ",d.value.ordersPending],["Xử lý",d.value.ordersProcessing],["Đang chạy",d.value.ordersInProgress],["Hoàn thành",d.value.ordersCompleted]]);
const financeStats=computed(()=>[["Tổng doanh thu",money(d.value.totalRevenue)],["Tổng chi tiêu",money(d.value.totalUserSpending)],["Lợi nhuận",money(d.value.totalProfit)],["Tổng nạp Cashflow",money(d.value.totalCashflowDeposit)]]);
const ticketStats=computed(()=>[["Tổng tickets",d.value.totalTickets],["Đang mở",d.value.ticketsOpen],["Đang xử lý",d.value.ticketsInProgress],["Đã giải quyết",d.value.ticketsResolved]]);
const hoveredChart = ref({ type: null, index: null });
const chartData = values => {
    const list = (values || []).map(value => Number(value || 0));
    const max = Math.max(...list, 1);
    return list.map((value, index) => ({ value, x: list.length === 1 ? 50 : (index / (list.length - 1)) * 100, y: 36 - (value / max) * 31 }));
};
const chartPoints = values => chartData(values).map(point => `${point.x},${point.y}`).join(" ");
const chartTotal = values => (values || []).reduce((total, value) => total + Number(value || 0), 0);
const setChartHover = (type, index) => { hoveredChart.value = { type, index }; };
const clearChartHover = type => { if (hoveredChart.value.type === type) hoveredChart.value = { type: null, index: null }; };
const isChartHovered = (type, index) => hoveredChart.value.type === type && hoveredChart.value.index === index;
const filterOptions = [
    { key: "today", label: "Hôm nay" }, { key: "yesterday", label: "Hôm qua" },
    { key: "week", label: "Tuần" }, { key: "month", label: "Tháng" },
    { key: "year", label: "Năm" }, { key: "custom", label: "Tùy chọn" },
];
const customStart = ref(d.value.analysisFilter?.startDate || "");
const customEnd = ref(d.value.analysisFilter?.endDate || "");
const filtering = ref(false);
const applyPeriod = period => {
    filtering.value = true;
    const data = period === "custom" ? { period, start_date: customStart.value, end_date: customEnd.value } : { period };
    router.get("/admin/dashboard", data, { preserveState: true, preserveScroll: true, replace: true, onFinish: () => filtering.value = false });
};
const applyCustomPeriod = () => {
    if (!customStart.value || !customEnd.value) return message.warning("Vui lòng chọn đủ ngày bắt đầu và kết thúc");
    filtering.value = true;
    router.get("/admin/dashboard", { period: "custom", start_date: customStart.value, end_date: customEnd.value }, { preserveState: true, preserveScroll: true, replace: true, onFinish: () => filtering.value = false });
};
</script>

<template><Head title="Tổng quan quản trị"/><AppShell admin><main class="admin-dashboard">
    <div class="page-head"><div><span class="eyebrow">ADMIN CONTROL PANEL</span><h1>Tổng quan hệ thống</h1><p>Toàn bộ số liệu vận hành website trong một màn hình.</p></div><div class="head-actions"><a-button @click="router.reload()"><ReloadOutlined/> Làm mới</a-button><a-button type="primary" href="/admin/orders"><ShoppingCartOutlined/> Quản lý đơn</a-button></div></div>

    <section class="analysis-filter">
        <div class="analysis-title"><LineChartOutlined/><span><b>PHÂN TÍCH TÀI CHÍNH SMM</b><small>{{d.analysisFilter?.label}}</small></span><a-spin v-if="filtering" size="small"/></div>
        <div class="period-tabs">
            <button v-for="item in filterOptions" :key="item.key" :class="{active:d.analysisFilter?.period===item.key}" @click="applyPeriod(item.key)">{{item.label}}</button>
        </div>
        <div v-if="d.analysisFilter?.period==='custom'" class="custom-period">
            <label>Từ ngày <input v-model="customStart" type="date"/></label><span>đến</span><label>Đến ngày <input v-model="customEnd" type="date"/></label><a-button type="primary" :loading="filtering" @click="applyCustomPeriod">Áp dụng</a-button>
        </div>
    </section>

    <section v-if="system?.isMainSite && updateVisible" class="update-card">
        <div class="update-head"><div><BellOutlined/><span><b>SMM Panel V2 · Version {{system.version}}</b><small>Kiểm tra phiên bản mới và bản vá hệ thống.</small></span></div><a-space><a-button size="small" :loading="checking" @click="checkUpdate()"><ReloadOutlined/> Kiểm tra</a-button><a-button size="small" @click="hideUpdate"><EyeInvisibleOutlined/> Ẩn 24 giờ</a-button></a-space></div>
        <div v-if="checking" class="update-empty"><a-spin/> Đang giao tiếp với máy chủ SMM...</div>
        <div v-else-if="updateResult?.has_update" class="update-found"><div><b>Đã có phiên bản mới: v{{updateResult.data?.version}}</b><p>{{updateResult.data?.message||updateResult.data?.changelog||'Vui lòng cập nhật để nhận tính năng và bản vá mới.'}}</p></div><a-button type="primary" :loading="updating" @click="runUpdate"><DownloadOutlined/> Bắt đầu cập nhật</a-button></div>
        <div v-else class="update-empty"><CheckCircleOutlined class="green-text"/> Hệ thống đang ở phiên bản mới nhất.</div>
    </section>

    <div class="headline-stats"><button v-for="card in headlineCards" :key="card.label" @click="router.visit(card.href)"><span class="big-icon" :class="card.color"><component :is="card.icon"/></span><span><small>{{card.label}}</small><b>{{card.value}}</b><em>{{card.note}}</em></span></button></div>

    <div class="stat-sections">
        <section class="metric-card"><header><TeamOutlined/><b>Thành viên</b></header><div class="metric-grid"><div v-for="item in userStats" :key="item[0]"><small>{{item[0]}}</small><b>{{typeof item[1]==='number'?number(item[1]):item[1]}}</b></div></div></section>
        <section class="metric-card"><header><WalletOutlined/><b>Nạp tiền</b></header><div class="metric-grid"><div v-for="item in depositStats" :key="item[0]"><small>{{item[0]}}</small><b>{{item[1]}}</b></div></div></section>
    </div>
    <section class="metric-card wide"><header><ShoppingCartOutlined/><b>Đơn hàng</b></header><div class="metric-grid six"><div v-for="item in orderStats" :key="item[0]"><small>{{item[0]}}</small><b>{{number(item[1])}}</b></div></div></section>
    <div class="stat-sections">
        <section class="metric-card"><header><DollarOutlined/><b>Tài chính</b></header><div class="metric-grid"><div v-for="item in financeStats" :key="item[0]"><small>{{item[0]}}</small><b>{{item[1]}}</b></div></div></section>
        <section class="metric-card"><header><CustomerServiceOutlined/><b>Tickets</b></header><div class="metric-grid"><div v-for="item in ticketStats" :key="item[0]"><small>{{item[0]}}</small><b>{{number(item[1])}}</b></div></div></section>
    </div>

    <div class="stat-sections">
        <section class="metric-card"><header><HistoryOutlined/><b>Nhật ký hoạt động</b><a href="/admin/activity-logs">Xem tất cả</a></header><div class="metric-grid"><div><small>Tổng nhật ký</small><b>{{number(d.totalActivityLogs)}}</b></div><div><small>Hôm nay</small><b>{{number(d.activityLogsToday)}}</b></div><div><small>Tuần này</small><b>{{number(d.activityLogsThisWeek)}}</b></div><div><small>Tháng này</small><b>{{number(d.activityLogsThisMonth)}}</b></div></div><div class="tag-list"><a-tag v-for="item in d.activityByType||[]" :key="item.activity_type" color="blue">{{item.activity_type}}: {{item.count}}</a-tag></div></section>
        <section class="metric-card"><header><ToolOutlined/><b>Cập nhật dịch vụ</b><a href="/admin/service-update">Xem tất cả</a></header><div class="metric-grid"><div><small>Tổng cập nhật</small><b>{{number(d.totalServiceUpdates)}}</b></div><div><small>Hôm nay</small><b>{{number(d.serviceUpdatesToday)}}</b></div><div><small>Tuần này</small><b>{{number(d.serviceUpdatesThisWeek)}}</b></div><div><small>Tháng này</small><b>{{number(d.serviceUpdatesThisMonth)}}</b></div></div></section>
    </div>

    <div class="charts">
        <section class="chart-card">
            <header><LineChartOutlined/><b>Nạp tiền theo tháng</b><span class="chart-total">Tổng kỳ: <strong>{{money(chartTotal(d.monthlyDeposits))}}</strong></span></header>
            <div class="chart-wrap" @mouseleave="clearChartHover('deposit')">
                <svg viewBox="0 0 100 40" preserveAspectRatio="none"><defs><linearGradient id="depositFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1677ff" stop-opacity=".3"/><stop offset="1" stop-color="#1677ff" stop-opacity="0"/></linearGradient></defs><polyline :points="`0,40 ${chartPoints(d.monthlyDeposits)} 100,40`" fill="url(#depositFill)" stroke="none"/><polyline :points="chartPoints(d.monthlyDeposits)" fill="none" stroke="#1677ff" stroke-width="1.2" vector-effect="non-scaling-stroke"/><g v-for="(point,index) in chartData(d.monthlyDeposits)" :key="index"><line v-if="isChartHovered('deposit',index)" :x1="point.x" :x2="point.x" y1="2" y2="40" class="hover-line"/><circle :cx="point.x" :cy="point.y" :r="isChartHovered('deposit',index)?1.25:.55" class="chart-dot deposit-dot" vector-effect="non-scaling-stroke"/><rect :x="Math.max(0,point.x-4.4)" y="0" width="8.8" height="40" class="chart-hit" @mouseenter="setChartHover('deposit',index)"/></g></svg>
                <div v-if="hoveredChart.type==='deposit'" class="chart-tooltip" :style="{left:`${chartData(d.monthlyDeposits)[hoveredChart.index]?.x}%`}"><small>{{d.monthlyLabels?.[hoveredChart.index]}}</small><b>{{money(d.monthlyDeposits?.[hoveredChart.index])}}</b><span>Nạp thành công</span></div>
            </div><div class="chart-labels"><span v-for="label in d.monthlyLabels||[]" :key="label">{{label}}</span></div>
        </section>
        <section class="chart-card">
            <header><LineChartOutlined/><b>Đơn hàng theo tháng</b><span class="chart-total">Tổng kỳ: <strong>{{number(chartTotal(d.monthlyOrders))}} đơn</strong></span></header>
            <div class="chart-wrap" @mouseleave="clearChartHover('order')">
                <svg viewBox="0 0 100 40" preserveAspectRatio="none"><polyline :points="chartPoints(d.monthlyOrders)" fill="none" stroke="#22a447" stroke-width="1.2" vector-effect="non-scaling-stroke"/><g v-for="(point,index) in chartData(d.monthlyOrders)" :key="index"><line v-if="isChartHovered('order',index)" :x1="point.x" :x2="point.x" y1="2" y2="40" class="hover-line"/><circle :cx="point.x" :cy="point.y" :r="isChartHovered('order',index)?1.25:.55" class="chart-dot order-dot" vector-effect="non-scaling-stroke"/><rect :x="Math.max(0,point.x-4.4)" y="0" width="8.8" height="40" class="chart-hit" @mouseenter="setChartHover('order',index)"/></g></svg>
                <div v-if="hoveredChart.type==='order'" class="chart-tooltip green" :style="{left:`${chartData(d.monthlyOrders)[hoveredChart.index]?.x}%`}"><small>{{d.monthlyLabels?.[hoveredChart.index]}}</small><b>{{number(d.monthlyOrders?.[hoveredChart.index])}} đơn</b><span>Đơn đã tạo</span></div>
            </div><div class="chart-labels"><span v-for="label in d.monthlyLabels||[]" :key="label">{{label}}</span></div>
        </section>
    </div>

    <div class="recent-grid">
        <a-card title="Đơn hàng gần đây" :bordered="false"><template #extra><a href="/admin/orders">Xem tất cả</a></template><div class="simple-list"><a v-for="row in d.recentOrders||[]" :key="row.id" :href="`/admin/orders/${row.id}`"><span><b>#{{row.order_id}}</b><small>{{row.user?.username||'N/A'}}</small></span><em>{{money(row.charge)}}</em></a><a-empty v-if="!(d.recentOrders||[]).length" :image="Empty.PRESENTED_IMAGE_SIMPLE" description="Chưa có đơn hàng"/></div></a-card>
        <a-card title="Thành viên mới" :bordered="false"><template #extra><a href="/admin/users">Xem tất cả</a></template><div class="simple-list"><a v-for="row in d.recentUsers||[]" :key="row.id" :href="`/admin/users/${row.id}`"><span><b>{{row.name||row.username}}</b><small>{{row.email}}</small></span><em>{{row.created_at?.slice(0,10)}}</em></a><a-empty v-if="!(d.recentUsers||[]).length" :image="Empty.PRESENTED_IMAGE_SIMPLE" description="Chưa có thành viên"/></div></a-card>
        <a-card title="Tickets gần đây" :bordered="false"><template #extra><a href="/admin/tickets">Xem tất cả</a></template><div class="simple-list"><a v-for="row in d.recentTickets||[]" :key="row.id" :href="`/admin/tickets/${row.id}`"><span><b>{{row.ticket_number}}</b><small>{{row.title}}</small></span><a-tag :color="statusColor(row.status)">{{ticketLabel(row.status)}}</a-tag></a><a-empty v-if="!(d.recentTickets||[]).length" :image="Empty.PRESENTED_IMAGE_SIMPLE" description="Chưa có ticket"/></div></a-card>
    </div>
</main></AppShell></template>

<style scoped>
.admin-dashboard{--surface:#fff;--border:#e5eaf1;--text:#172033;--muted:#748197;min-height:calc(100vh - 64px);padding:28px;background:linear-gradient(180deg,#f1f5fb 0,#f7f9fc 320px)}
.page-head{position:relative;display:flex;align-items:center;justify-content:space-between;gap:24px;margin-bottom:18px;padding:25px 28px;overflow:hidden;border-radius:16px;color:#fff;background:linear-gradient(125deg,#1677ff 0%,#169bd5 55%,#18b7c7 100%);box-shadow:0 14px 35px #1677ff2e}.page-head:after{position:absolute;right:-55px;top:-105px;width:280px;height:280px;border:42px solid #ffffff16;border-radius:50%;content:""}.page-head>div{position:relative;z-index:1}.eyebrow{color:#dff7ff;font-size:10px;font-weight:800;letter-spacing:.13em}.page-head h1{margin:5px 0 4px;color:#fff;font-size:29px;line-height:1.2;letter-spacing:-.035em}.page-head p{margin:0;color:#e6f5ff;font-size:12px}.head-actions{display:flex;gap:9px}.head-actions :deep(.ant-btn){height:38px;border-color:#ffffff50;color:#fff;background:#ffffff18;font-weight:600}.head-actions :deep(.ant-btn-primary){border-color:#fff;color:#1677ff;background:#fff}.head-actions :deep(.ant-btn:hover){border-color:#fff!important;color:#1677ff!important;background:#fff!important}
.update-card,.metric-card,.chart-card{margin-bottom:16px;border:1px solid var(--border);border-radius:14px;background:var(--surface);box-shadow:0 5px 18px #1720330a}.update-card{overflow:hidden}.update-head{display:flex;align-items:center;justify-content:space-between;padding:15px 18px;border-bottom:1px solid #edf1f5}.update-head>div:first-child{display:flex;align-items:center;gap:12px}.update-head>div:first-child>.anticon{display:grid;place-items:center;width:38px;height:38px;border-radius:10px;color:#f59e0b;background:#fff6df;font-size:19px}.update-head>div:first-child>span{display:grid}.update-head b{color:#1b2a42;font-size:13px}.update-head small{margin-top:3px;color:#8490a3;font-size:10px}.update-head :deep(.ant-btn){display:inline-flex;align-items:center;gap:5px;white-space:nowrap}.update-empty,.update-found{display:flex;align-items:center;justify-content:center;gap:9px;min-height:66px;padding:15px;color:#718096;font-size:11px}.update-found{justify-content:space-between;color:#92400e;background:#fffbeb}.update-found b{font-size:13px}.update-found p{margin:4px 0 0}.green-text{color:#22a447}
.headline-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:16px}.headline-stats button{position:relative;display:flex;align-items:center;gap:14px;min-height:104px;padding:18px;border:1px solid var(--border);border-radius:14px;text-align:left;background:#fff;box-shadow:0 5px 18px #1720330a;cursor:pointer;transition:.2s}.headline-stats button:before{position:absolute;left:0;top:20px;bottom:20px;width:3px;border-radius:0 4px 4px 0;content:"";background:#1677ff}.headline-stats button:nth-child(2):before{background:#22a447}.headline-stats button:nth-child(3):before{background:#f97316}.headline-stats button:nth-child(4):before{background:#8b5cf6}.headline-stats button:hover{transform:translateY(-2px);border-color:#cbdcf5;box-shadow:0 12px 28px #17203316}.big-icon{display:grid;place-items:center;width:48px;height:48px;flex:0 0 48px;border-radius:13px;font-size:21px}.big-icon.blue{color:#1677ff;background:#eaf3ff}.big-icon.green{color:#16a34a;background:#eafbee}.big-icon.orange{color:#ea780c;background:#fff4e5}.big-icon.purple{color:#7c3aed;background:#f2ebff}.headline-stats button>span:last-child{display:grid;min-width:0}.headline-stats small,.metric-grid small{color:#778499;font-size:10px}.headline-stats b{margin:4px 0;color:#172033;font-size:21px;line-height:1.1}.headline-stats em{color:#8b96a7;font-size:9px;font-style:normal}
.stat-sections,.charts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.metric-card{padding:18px}.metric-card header,.chart-card header{display:flex;align-items:center;gap:9px;padding-bottom:14px;border-bottom:1px solid #edf1f5;color:#23324a;font-size:13px}.metric-card header>.anticon,.chart-card header>.anticon{display:grid;place-items:center;width:30px;height:30px;border-radius:8px;color:#1677ff;background:#edf5ff;font-size:15px}.metric-card header>a{margin-left:auto;font-size:10px}.metric-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-top:14px}.metric-grid.six{grid-template-columns:repeat(6,minmax(0,1fr))}.metric-grid>div{position:relative;display:grid;min-height:72px;padding:13px;border:1px solid #edf1f5;border-radius:10px;background:#fafcff}.metric-grid>div:after{position:absolute;left:12px;right:60%;bottom:0;height:2px;border-radius:3px 3px 0 0;content:"";background:#cfe1ff}.metric-grid b{margin-top:6px;color:#152239;font-size:17px;line-height:1.1}.metric-card.wide{margin-bottom:16px}.tag-list{display:flex;flex-wrap:wrap;gap:5px;margin-top:13px}.tag-list :deep(.ant-tag){margin:0;border:0;border-radius:15px;font-size:9px}
.analysis-filter{margin-bottom:16px;padding:16px 18px;border:1px solid var(--border);border-radius:14px;background:#fff;box-shadow:0 5px 18px #1720330a}.analysis-title{display:flex;align-items:center;gap:9px;color:#8a93a1}.analysis-title>.anticon{color:#1677ff}.analysis-title>span{display:grid}.analysis-title b{font-size:11px;letter-spacing:.04em}.analysis-title small{margin-top:2px;color:#9aa5b5;font-size:9px}.analysis-title>.ant-spin{margin-left:auto}.period-tabs{display:flex;flex-wrap:wrap;gap:5px;margin-top:12px}.period-tabs button{min-width:74px;padding:7px 13px;border:1px solid transparent;border-radius:9px;color:#3c4657;background:transparent;font-size:11px;font-weight:600;cursor:pointer;transition:.15s}.period-tabs button:hover{color:#1677ff;background:#f2f7ff}.period-tabs button.active{border-color:#e2e8f0;color:#1677ff;background:#fff;box-shadow:0 3px 10px #17203318}.custom-period{display:flex;align-items:flex-end;gap:10px;margin-top:12px;padding-top:12px;border-top:1px solid #edf1f5}.custom-period label{display:grid;gap:5px;color:#7b8798;font-size:9px}.custom-period input{height:34px;padding:0 10px;border:1px solid #d9e0e9;border-radius:8px;color:#27364d;background:#fff;outline:none}.custom-period input:focus{border-color:#1677ff;box-shadow:0 0 0 2px #1677ff18}.custom-period>span{padding-bottom:8px;color:#a0a9b7;font-size:10px}.chart-card{padding:18px}.chart-total{margin-left:auto;color:#7b8799;font-size:10px;font-weight:400}.chart-total strong{color:#27364d}.chart-wrap{position:relative;margin-top:16px}.chart-card svg{display:block;width:100%;height:220px;overflow:visible;border-bottom:1px solid #e9eef5;background-image:linear-gradient(#eef2f7 1px,transparent 1px);background-size:100% 25%}.chart-dot{stroke:#fff;stroke-width:2px;transition:r .12s}.deposit-dot{fill:#1677ff}.order-dot{fill:#22a447}.hover-line{stroke:#98a4b5;stroke-width:.6;stroke-dasharray:1.5 1.5;vector-effect:non-scaling-stroke}.chart-hit{fill:transparent;cursor:crosshair}.chart-tooltip{position:absolute;top:8px;z-index:3;display:grid;min-width:120px;padding:9px 11px;border-radius:9px;color:#fff;background:#172b4d;box-shadow:0 8px 22px #17203336;pointer-events:none;transform:translateX(-50%)}.chart-tooltip:after{position:absolute;left:50%;bottom:-5px;width:10px;height:10px;background:#172b4d;content:"";transform:translateX(-50%) rotate(45deg)}.chart-tooltip.green{background:#16783a}.chart-tooltip.green:after{background:#16783a}.chart-tooltip small{position:relative;z-index:1;color:#cdd8e8;font-size:9px}.chart-tooltip b{position:relative;z-index:1;margin:2px 0;color:#fff;font-size:13px}.chart-tooltip span{position:relative;z-index:1;color:#d7e0ec;font-size:8px}.chart-labels{display:flex;justify-content:space-between;padding-top:9px;color:#8a96a8;font-size:8px}
.recent-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.recent-grid :deep(.ant-card){overflow:hidden;border:1px solid var(--border);border-radius:14px;box-shadow:0 5px 18px #1720330a}.recent-grid :deep(.ant-card-head){min-height:52px;background:#fbfcfe}.recent-grid :deep(.ant-card-head-title){font-size:13px;font-weight:700}.recent-grid :deep(.ant-card-body){padding:0}.simple-list>a{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:55px;padding:11px 16px;border-bottom:1px solid #edf1f5;color:#172033;transition:.15s}.simple-list>a:hover{background:#f5f9ff}.simple-list>a:last-child{border:0}.simple-list span{display:grid;min-width:0}.simple-list b,.simple-list em{font-size:11px}.simple-list small{max-width:210px;margin-top:4px;overflow:hidden;color:#8994a5;font-size:9px;text-overflow:ellipsis;white-space:nowrap}.simple-list em{color:#526176;font-style:normal}
@media(max-width:1200px){.headline-stats{grid-template-columns:repeat(2,1fr)}.metric-grid.six{grid-template-columns:repeat(3,1fr)}.recent-grid{grid-template-columns:1fr}}
@media(max-width:760px){.period-tabs{display:grid;grid-template-columns:repeat(3,1fr)}.period-tabs button{min-width:0}.custom-period{align-items:stretch;flex-direction:column}.custom-period>span{display:none}.admin-dashboard{padding:12px}.page-head{align-items:flex-start;flex-direction:column;padding:20px}.page-head h1{font-size:23px}.head-actions{width:100%}.head-actions>*{flex:1}.headline-stats,.stat-sections,.charts{grid-template-columns:1fr}.metric-grid,.metric-grid.six{grid-template-columns:1fr 1fr}.update-head{align-items:flex-start;flex-direction:column;gap:12px}.chart-card svg{height:150px}.chart-labels span:nth-child(even){display:none}}
</style>