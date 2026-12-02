<script setup>
import { computed, ref, watch } from 'vue';
import { message } from 'ant-design-vue';
import {
    ShoppingCartOutlined,
    CloseOutlined,
    DeleteOutlined,
    PlusOutlined,
    PauseOutlined,
    LoadingOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
    ClockCircleOutlined
} from '@ant-design/icons-vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    servers: { type: Array, default: () => [] },
    initialServerId: { type: [Number, String], default: null },
    money: { type: Function, required: true },
    userBalance: { type: Number, default: 0 },
});

const emit = defineEmits(['close', 'order-completed']);

const selectedServerId = ref(props.initialServerId);
const quantity = ref(50);
const rawLinks = ref('');
const items = ref([]); // { id, server, link, quantity, price, cost, status, error, order_id }
const selectedIds = ref([]);
const isRunning = ref(false);
const isStopped = ref(false);

// Watch initialServerId
watch(
    () => props.initialServerId,
    (id) => {
        if (id && (!selectedServerId.value || !props.servers.some(s => String(s.id) === String(selectedServerId.value)))) {
            selectedServerId.value = id;
        }
    },
    { immediate: true }
);

// If no server selected, pick first server
watch(
    () => props.servers,
    (list) => {
        if (list && list.length && (!selectedServerId.value || !list.some(s => String(s.id) === String(selectedServerId.value)))) {
            selectedServerId.value = list[0].id;
        }
    },
    { immediate: true }
);

const currentServer = computed(() => {
    return props.servers.find(s => String(s.id) === String(selectedServerId.value)) || props.servers[0] || null;
});

const filterServerOption = (input, option) => {
    const label = option?.label || '';
    return String(label).toLowerCase().includes(String(input || '').toLowerCase());
};

// Update default quantity when server changes
watch(
    currentServer,
    (srv) => {
        if (srv) {
            const min = Number(srv.min || 50);
            if (!quantity.value || quantity.value < min) {
                quantity.value = min;
            }
        }
    },
    { immediate: true }
);

// Count of links typed in textarea
const parsedInputLinks = computed(() => {
    return String(rawLinks.value || '')
        .split('\n')
        .map(l => l.trim())
        .filter(Boolean);
});

const linkInputCount = computed(() => parsedInputLinks.value.length);

// Add to list
const handleAddToList = () => {
    const srv = currentServer.value;
    if (!srv) {
        message.error('Vui lòng chọn một máy chủ!');
        return;
    }
    const links = parsedInputLinks.value;
    if (!links.length) {
        message.warning('Vui lòng nhập ít nhất 1 link vào ô bên dưới!');
        return;
    }
    const qty = Number(quantity.value || srv.min || 50);
    if (srv.min && qty < srv.min) {
        message.error(`Số lượng tối thiểu là ${srv.min.toLocaleString()}`);
        return;
    }
    if (srv.max && qty > srv.max) {
        message.error(`Số lượng tối đa là ${srv.max.toLocaleString()}`);
        return;
    }

    const rate = Number(srv.rate_display ?? srv.rate ?? srv.price ?? 0);
    const isPerUnit = srv.pricing_type === 'per_unit' || srv.pricing_type === 'per_1';
    const cost = isPerUnit ? (rate * qty) : ((rate * qty) / 1000);

    const newItems = links.map((link) => {
        let finalLink = link;
        let finalQty = qty;
        let finalCost = cost;

        if (link.includes('|')) {
            const parts = link.split('|');
            finalLink = parts[0].trim();
            const customQty = parseInt(parts[1]?.trim() || '', 10);
            if (!isNaN(customQty) && customQty > 0) {
                finalQty = customQty;
                finalCost = isPerUnit ? (rate * finalQty) : ((rate * finalQty) / 1000);
            }
        }

        return {
            id: 'item_' + Date.now() + '_' + Math.random().toString(36).substring(2, 7),
            server: srv,
            service_id: srv.id,
            service_name: srv.name,
            link: finalLink,
            quantity: finalQty,
            price: rate,
            cost: finalCost,
            status: 'pending', // 'pending' | 'running' | 'success' | 'error'
            error: null,
            order_id: null,
        };
    });

    items.value.push(...newItems);
    rawLinks.value = '';
    message.success(`Đã thêm ${newItems.length} link vào danh sách!`);
};

// Checkbox select all
const isAllSelected = computed(() => {
    return items.value.length > 0 && selectedIds.value.length === items.value.length;
});

const toggleSelectAll = (e) => {
    if (e.target.checked) {
        selectedIds.value = items.value.map(i => i.id);
    } else {
        selectedIds.value = [];
    }
};

const toggleSelectItem = (id) => {
    const idx = selectedIds.value.indexOf(id);
    if (idx > -1) {
        selectedIds.value.splice(idx, 1);
    } else {
        selectedIds.value.push(id);
    }
};

// Delete actions
const deleteSingleItem = (index) => {
    const item = items.value[index];
    if (item) {
        selectedIds.value = selectedIds.value.filter(id => id !== item.id);
        items.value.splice(index, 1);
    }
};

const deleteAllItems = () => {
    if (isRunning.value) {
        message.warning('Đang có tiến trình mua đơn, vui lòng bấm Dừng mua trước khi xóa!');
        return;
    }
    items.value = [];
    selectedIds.value = [];
    message.info('Đã xóa tất cả các đơn trong danh sách.');
};

const deleteSelectedItems = () => {
    if (isRunning.value) {
        message.warning('Đang có tiến trình mua đơn, vui lòng bấm Dừng mua trước khi xóa!');
        return;
    }
    if (!selectedIds.value.length) {
        message.warning('Vui lòng chọn ít nhất 1 đơn cần xóa!');
        return;
    }
    items.value = items.value.filter(i => !selectedIds.value.includes(i.id));
    selectedIds.value = [];
    message.info('Đã xóa các đơn đã chọn.');
};

// Total calculation
const totalAmount = computed(() => {
    return items.value.reduce((sum, item) => sum + Number(item.cost || 0), 0);
});

// Run orders
const startPurchase = async () => {
    const pendingItems = items.value.filter(i => i.status === 'pending' || i.status === 'error');
    if (!pendingItems.length) {
        message.warning('Không có link nào ở trạng thái Chờ mua!');
        return;
    }

    if (props.userBalance < totalAmount.value) {
        message.error('Số dư tài khoản không đủ để thanh toán toàn bộ đơn!');
        return;
    }

    isRunning.value = true;
    isStopped.value = false;
    let successCount = 0;
    let failCount = 0;

    for (let i = 0; i < items.value.length; i++) {
        if (isStopped.value) {
            message.info('Đã dừng tiến trình mua đơn!');
            break;
        }

        const item = items.value[i];
        if (item.status === 'success') continue;

        item.status = 'running';
        item.error = null;

        try {
            const res = await window.axios.post('/client/order/store', {
                service: item.service_id,
                link: item.link,
                quantity: item.quantity,
                comments: '',
            });

            if (res.data?.status === 'success') {
                item.status = 'success';
                item.order_id = res.data?.order_id || res.data?.data?.order_id || res.data?.code;
                successCount++;
            } else {
                item.status = 'error';
                item.error = res.data?.message || 'Lỗi đặt đơn';
                failCount++;
            }
        } catch (err) {
            item.status = 'error';
            const data = err.response?.data;
            const validation = data?.errors ? Object.values(data.errors).flat()[0] : null;
            item.error = validation || data?.message || err.message || 'Lỗi kết nối';
            failCount++;
        }

        // Small pause between requests
        await new Promise(r => setTimeout(r, 200));
    }

    isRunning.value = false;
    emit('order-completed');

    if (successCount > 0) {
        message.success(`Đã mua thành công ${successCount} đơn!`);
    }
    if (failCount > 0) {
        message.warning(`Có ${failCount} đơn thất bại, kiểm tra cột Trạng thái.`);
    }
};

const stopPurchase = () => {
    isStopped.value = true;
    isRunning.value = false;
    message.info('Đang gửi tín hiệu dừng mua...');
};

const closeModal = () => {
    emit('close');
};
</script>

<template>
    <div v-if="open" class="multi-order-modal-backdrop" @click.self="closeModal">
        <div class="multi-order-modal-dialog">
            <!-- Modal Header -->
            <div class="multi-order-modal-header d-flex align-items-center justify-content-between px-4 py-3 border-bottom bg-white">
                <div class="d-flex align-items-center gap-2 text-primary fs-16 fw-bold">
                    <ShoppingCartOutlined class="fs-18 text-primary" />
                    <span>Mua nhiều đơn cùng lúc</span>
                </div>
                <button
                    type="button"
                    class="btn-close-modal d-flex align-items-center justify-content-center text-muted"
                    @click="closeModal"
                >
                    <CloseOutlined />
                </button>
            </div>

            <!-- Modal Body -->
            <div class="multi-order-modal-body p-4 bg-light">
                <div class="row g-3">
                    <!-- Left Column: Add Links Form -->
                    <div class="col-lg-4 col-md-5">
                        <div class="card h-100 border shadow-none rounded-3 bg-white p-3">
                            <!-- Field 1: Server Select (Ant Design UI) -->
                            <div class="mb-3">
                                <label class="form-label fw-bold text-dark fs-13 mb-1">Chọn máy chủ</label>
                                <a-select
                                    v-model:value="selectedServerId"
                                    show-search
                                    :filter-option="filterServerOption"
                                    option-label-prop="label"
                                    class="w-100 custom-ant-select"
                                    size="large"
                                    placeholder="-- Chọn máy chủ --"
                                >
                                    <a-select-option
                                        v-for="s in servers"
                                        :key="s.id"
                                        :value="s.id"
                                        :label="`[${s.id}] ${s.name} - ${money(s.rate_display ?? s.rate)}`"
                                    >
                                        <div class="d-flex align-items-center justify-content-between gap-2 py-1">
                                            <div class="d-flex align-items-center gap-1.5 text-truncate" style="max-width: 75%;">
                                                <span class="badge bg-primary-subtle text-primary fw-bold" style="font-size: 11px;">#{{ s.id }}</span>
                                                <span class="fw-medium text-dark text-truncate" style="font-size: 12.5px;">{{ s.name }}</span>
                                            </div>
                                            <span class="badge bg-success-subtle text-success fw-bold flex-shrink-0" style="font-size: 11px;">
                                                {{ money(s.rate_display ?? s.rate) }}
                                            </span>
                                        </div>
                                    </a-select-option>
                                </a-select>
                            </div>

                            <!-- Field 2: Quantity -->
                            <div class="mb-3">
                                <label class="form-label fw-bold text-dark fs-13 mb-1">
                                    Số lượng: ({{ Number(currentServer?.min || 1).toLocaleString() }} ~ {{ Number(currentServer?.max || 9999999).toLocaleString() }})
                                </label>
                                <input
                                    v-model.number="quantity"
                                    type="number"
                                    class="form-control fs-13 py-2"
                                    placeholder="50"
                                    :min="currentServer?.min || 1"
                                    :max="currentServer?.max || 9999999"
                                    style="border-radius: 8px; border-color: #cbd5e1;"
                                />
                            </div>

                            <!-- Field 3: Textarea Link -->
                            <div class="mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label class="form-label fw-bold text-dark fs-13 mb-0">Nhập Link</label>
                                    <span class="fs-12 fw-bold">
                                        Số lượng link nhập <span style="color: #ef4444;">{{ linkInputCount }}</span>
                                    </span>
                                </div>
                                <textarea
                                    v-model="rawLinks"
                                    rows="6"
                                    class="form-control fs-12 font-monospace py-2"
                                    placeholder="Mỗi dòng 1 link, nhập nhiều link và nhấn Thêm"
                                    style="border-radius: 8px; border-color: #cbd5e1; resize: vertical;"
                                ></textarea>
                            </div>

                            <!-- Add Button -->
                            <button
                                type="button"
                                class="btn btn-add-list w-100 py-2 d-flex align-items-center justify-content-center gap-1.5 fw-semibold fs-13 text-white"
                                @click="handleAddToList"
                            >
                                <PlusOutlined />
                                <span>Thêm vào danh sách</span>
                            </button>
                        </div>
                    </div>

                    <!-- Right Column: Order List Table -->
                    <div class="col-lg-8 col-md-7">
                        <div class="card h-100 border shadow-none rounded-3 bg-white p-3 d-flex flex-column">
                            <!-- Action Buttons -->
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <button
                                    type="button"
                                    class="btn btn-danger-soft d-flex align-items-center gap-1.5 px-3 py-1.5 rounded-2 fs-12 fw-semibold"
                                    @click="deleteAllItems"
                                >
                                    <DeleteOutlined />
                                    <span>Xóa nhanh tất cả</span>
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-warning-outline d-flex align-items-center gap-1.5 px-3 py-1.5 rounded-2 fs-12 fw-semibold"
                                    @click="deleteSelectedItems"
                                >
                                    <CloseOutlined />
                                    <span>Xóa các đơn đã chọn</span>
                                </button>
                            </div>

                            <!-- Table Container -->
                            <div class="table-responsive flex-grow-1 border rounded-2" style="max-height: 380px; overflow-y: auto;">
                                <table class="table table-hover align-middle mb-0 fs-12">
                                    <thead class="table-light sticky-top" style="background-color: #f8fafc; z-index: 2;">
                                        <tr class="text-secondary fw-semibold">
                                            <th style="width: 40px;" class="text-center">#</th>
                                            <th style="width: 35px;" class="text-center">
                                                <input
                                                    type="checkbox"
                                                    class="form-check-input"
                                                    :checked="isAllSelected"
                                                    @change="toggleSelectAll"
                                                />
                                            </th>
                                            <th style="width: 70px;">Thao tác</th>
                                            <th style="width: 95px;">Trạng thái</th>
                                            <th style="min-width: 140px;">Link</th>
                                            <th style="width: 75px;">Số lượng</th>
                                            <th style="width: 80px;">Giá</th>
                                            <th style="width: 85px;">Tạm tính</th>
                                            <th style="min-width: 120px;">Máy chủ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template v-if="items.length > 0">
                                            <tr v-for="(it, idx) in items" :key="it.id">
                                                <td class="text-center fw-medium text-muted">{{ idx + 1 }}</td>
                                                <td class="text-center">
                                                    <input
                                                        type="checkbox"
                                                        class="form-check-input"
                                                        :checked="selectedIds.includes(it.id)"
                                                        @change="toggleSelectItem(it.id)"
                                                    />
                                                </td>
                                                <td>
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-light text-danger border p-1 rounded"
                                                        title="Xóa dòng này"
                                                        @click="deleteSingleItem(idx)"
                                                    >
                                                        <DeleteOutlined />
                                                    </button>
                                                </td>
                                                <td>
                                                    <span v-if="it.status === 'pending'" class="badge bg-secondary-subtle text-secondary py-1 px-1.5 f-10">
                                                        <ClockCircleOutlined class="me-1" />Chờ mua
                                                    </span>
                                                    <span v-else-if="it.status === 'running'" class="badge bg-warning-subtle text-warning py-1 px-1.5 f-10">
                                                        <LoadingOutlined class="me-1" />Đang mua...
                                                    </span>
                                                    <span v-else-if="it.status === 'success'" class="badge bg-success-subtle text-success py-1 px-1.5 f-10" :title="'Mã đơn: ' + it.order_id">
                                                        <CheckCircleOutlined class="me-1" />Thành công
                                                    </span>
                                                    <span v-else class="badge bg-danger-subtle text-danger py-1 px-1.5 f-10" :title="it.error || 'Lỗi'">
                                                        <CloseCircleOutlined class="me-1" />Thất bại
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="text-truncate text-dark fw-medium" style="max-width: 160px;" :title="it.link">
                                                        {{ it.link }}
                                                    </div>
                                                </td>
                                                <td class="fw-semibold text-dark">{{ it.quantity.toLocaleString() }}</td>
                                                <td class="text-muted">{{ money(it.price) }}</td>
                                                <td class="text-primary fw-bold">{{ money(it.cost) }}</td>
                                                <td>
                                                    <div class="text-truncate text-muted fs-11" style="max-width: 130px;" :title="it.service_name">
                                                        [{{ it.service_id }}] {{ it.service_name }}
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                        <tr v-else>
                                            <td colspan="9" class="text-center py-5 text-muted">
                                                Chưa có link nào
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="multi-order-modal-footer d-flex align-items-center justify-content-between px-4 py-3 border-top bg-white flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3 fs-13">
                    <div>
                        Tổng số link: <span class="fw-bold" style="color: #2563eb;">{{ items.length }}</span>
                    </div>
                    <div>
                        Đã chọn: <span class="fw-bold" style="color: #dc2626;">{{ selectedIds.length }}</span>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="me-2 fs-13">
                        Tổng tiền: <strong class="fs-15" style="color: #dc2626;">{{ money(totalAmount) }} VNĐ</strong>
                    </div>

                    <button
                        type="button"
                        class="btn btn-outline-secondary px-3 py-1.5 rounded-2 fs-13 fw-medium"
                        @click="closeModal"
                    >
                        Đóng (Vẫn mua đơn)
                    </button>

                    <button
                        type="button"
                        class="btn btn-primary-soft d-inline-flex align-items-center gap-1.5 px-3 py-1.5 rounded-2 fs-13 fw-semibold text-white shadow-xs"
                        :disabled="isRunning || !items.length"
                        @click="startPurchase"
                    >
                        <LoadingOutlined v-if="isRunning" />
                        <ShoppingCartOutlined v-else />
                        <span>{{ isRunning ? 'Đang chạy...' : 'Mua hàng' }}</span>
                    </button>

                    <button
                        type="button"
                        class="btn btn-danger-soft-cancel d-inline-flex align-items-center gap-1 px-3 py-1.5 rounded-2 fs-13 fw-semibold text-white shadow-xs"
                        :disabled="!isRunning"
                        @click="stopPurchase"
                    >
                        <PauseOutlined />
                        <span>Dừng mua</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.multi-order-modal-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(4px);
    z-index: 1050;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
}

.multi-order-modal-dialog {
    width: 100%;
    max-width: 1080px;
    background: #ffffff;
    border-radius: 14px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.18);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    max-height: 92vh;
    animation: modalFadeIn 0.2s ease-out;
}

@keyframes modalFadeIn {
    from {
        opacity: 0;
        transform: scale(0.96) translateY(-10px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

.btn-close-modal {
    background: transparent;
    border: none;
    font-size: 16px;
    width: 32px;
    height: 32px;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.15s ease;
}
.btn-close-modal:hover {
    background: #f1f5f9;
    color: #0f172a !important;
}

.btn-add-list {
    background: #7c98f8 !important;
    border: none;
    border-radius: 8px;
    transition: background 0.15s ease;
}
.btn-add-list:hover {
    background: #6366f1 !important;
}

.btn-danger-soft {
    background-color: #f87171 !important;
    border: none;
    color: #ffffff !important;
}
.btn-danger-soft:hover {
    background-color: #ef4444 !important;
}

.btn-warning-outline {
    background-color: #ffffff !important;
    border: 1px solid #fed7aa !important;
    color: #ea580c !important;
}
.btn-warning-outline:hover {
    background-color: #fff7ed !important;
    border-color: #fdba74 !important;
}

.btn-primary-soft {
    background-color: #6da2fb !important;
    border: none;
}
.btn-primary-soft:hover:not(:disabled) {
    background-color: #3b82f6 !important;
}
.btn-primary-soft:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.btn-danger-soft-cancel {
    background-color: #fca5a5 !important;
    border: none;
}
.btn-danger-soft-cancel:hover:not(:disabled) {
    background-color: #f87171 !important;
}
.btn-danger-soft-cancel:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.custom-ant-select :deep(.ant-select-selector) {
    border-radius: 8px !important;
    border-color: #cbd5e1 !important;
    min-height: 40px !important;
    display: flex;
    align-items: center;
    box-shadow: none !important;
}
.custom-ant-select :deep(.ant-select-selection-item) {
    font-size: 12.5px !important;
    font-weight: 500 !important;
    color: #1e293b !important;
    line-height: 38px !important;
}
.custom-ant-select :deep(.ant-select-selection-search-input) {
    height: 38px !important;
}
</style>
