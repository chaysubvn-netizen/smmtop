<script setup>
import { Head, router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';
import { message, Modal } from 'ant-design-vue';
import { CheckCircleOutlined, DeleteOutlined, EditOutlined, GiftOutlined, InboxOutlined, PlusOutlined, ReloadOutlined, SearchOutlined, StarOutlined, TagsOutlined } from '@ant-design/icons-vue';
import AppShell from '../../Layouts/AppShell.vue';

const props = defineProps({ products: Object, categories: Array, filters: Object, stats: Object, isChildSite: Boolean, config: Object });
const filter = reactive({ ...props.filters });
watch(() => props.filters, value => Object.assign(filter, value));
const number = value => new Intl.NumberFormat('vi-VN').format(Number(value || 0));
const money = value => `${number(value)}₫`;
const url = (template, id) => template.replace('__ID__', id);
const TUT = 'tut', MANUAL = 'manual', AUTO = 'auto';
const stockClass = product => product.available_stock > 0 ? 'stock-ok' : 'stock-empty';
const statusClass = product => ['status', product.is_active ? 'active' : 'inactive'];
const pageType = link => link.active ? 'primary' : 'default';
function apply() { router.get(props.config.indexUrl, { search: filter.search || undefined, category_id: filter.category_id || undefined, status: filter.status === 'all' ? undefined : filter.status, per_page: filter.per_page }, { preserveState: true, replace: true }); }
function reset() { Object.assign(filter, { search: '', category_id: '', status: 'all', per_page: '20' }); apply(); }
function visit(link) { if (link.url) router.visit(link.url, { preserveState: true }); }
function remove(product) { Modal.confirm({ title: 'Xóa sản phẩm?', content: `${product.name} và toàn bộ dữ liệu kho liên quan sẽ bị xóa.`, okText: 'Xóa sản phẩm', cancelText: 'Hủy', okType: 'danger', async onOk() { try { const { data } = await window.axios.delete(url(props.config.deleteUrl, product.id)); message.success(data.message || 'Đã xóa sản phẩm.'); router.reload({ only: ['products', 'stats'] }); } catch (error) { message.error(error.response?.data?.message || 'Không thể xóa sản phẩm.'); } } }); }
</script>

<template>

    <Head title='Quản lý sản phẩm - Admin' />
    <AppShell admin>
        <main class='product-page'>
            <header class='page-head'>
                <div><span>ADMIN / SẢN PHẨM</span>
                    <h1>Quản lý sản phẩm</h1>
                    <p>Theo dõi giá bán, trạng thái và kho hàng của các sản phẩm trên hệ thống.</p>
                </div>
                <div class='head-actions'><a-button :href='config.categoriesUrl'>
                        <TagsOutlined /> Danh mục sản phẩm
                    </a-button><a-button v-if='!isChildSite' type='primary' :href='config.createUrl'>
                        <PlusOutlined /> Thêm sản phẩm
                    </a-button></div>
            </header>
            <a-alert v-if='isChildSite' class='child-alert' type='info' show-icon
                message='Dữ liệu được đồng bộ từ Site mẹ'
                description='Bạn chỉ có thể chỉnh sửa giá bán và giá khuyến mãi. Các thao tác thêm, xóa và nhập kho đã được khóa.' />
            <section class='stats'>
                <div class='stat blue'>
                    <GiftOutlined /><span><small>Tổng sản phẩm</small><b>{{ number(stats.total) }}</b></span>
                </div>
                <div class='stat green'>
                    <CheckCircleOutlined /><span><small>Đang hoạt động</small><b>{{ number(stats.active) }}</b></span>
                </div>
                <div class='stat amber'>
                    <StarOutlined /><span><small>Sản phẩm nổi bật</small><b>{{ number(stats.featured) }}</b></span>
                </div>
                <div class='stat purple'>
                    <InboxOutlined /><span><small>Tồn kho khả
                            dụng</small><b>{{ number(stats.available_stock) }}</b></span>
                </div>
            </section>
            <a-card :bordered='false' class='filter-card'>
                <div class='filters'><a-input v-model:value='filter.search' allow-clear
                        placeholder='Tên, SKU hoặc mô tả...' @pressEnter='apply'><template #prefix>
                            <SearchOutlined />
                        </template></a-input><a-select v-model:value='filter.category_id' show-search
                        option-filter-prop='label' placeholder='Tất cả danh mục'><a-select-option value=''
                            label='Tất cả danh mục'>Tất cả danh
                            mục</a-select-option><a-select-option v-for='category in categories' :key='category.id'
                            :value='String(category.id)'
                            :label='category.name'>{{ category.name }}</a-select-option></a-select><a-select
                        v-model:value='filter.status'><a-select-option value='all'>Tất cả trạng
                            thái</a-select-option><a-select-option value='active'>Đang hoạt
                            động</a-select-option><a-select-option value='inactive'>Tạm
                            dừng</a-select-option></a-select><a-select v-model:value='filter.per_page'><a-select-option
                            value='10'>10 /
                            trang</a-select-option><a-select-option value='20'>20 /
                            trang</a-select-option><a-select-option value='50'>50 /
                            trang</a-select-option><a-select-option value='100'>100 /
                            trang</a-select-option></a-select><a-button type='primary' @click='apply'>
                        <SearchOutlined /> Lọc
                    </a-button><a-button @click='reset'>
                        <ReloadOutlined />
                    </a-button></div>
            </a-card>
            <a-card :bordered='false' class='table-card'>
                <div class='table-wrap'>
                    <table>
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th>Danh mục</th>
                                <th>Giá bán</th>
                                <th>Kho hàng</th>
                                <th>Đã bán</th>
                                <th>Trạng thái</th>
                                <th class='right'>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for='product in products.data' :key='product.id'>
                                <td>
                                    <div class='product-cell'><a-avatar shape='square' :size='50'
                                            :src='product.image'><template #icon>
                                                <GiftOutlined />
                                            </template></a-avatar><span><b>{{ product.name }}</b><small><code>#{{ product.id }}</code><template
                                                    v-if='product.sku'> · SKU: {{ product.sku }}</template></small><span
                                                class='badges'><a-tag v-if='product.is_featured' color='gold'>
                                                    <StarOutlined /> Nổi bật
                                                </a-tag><a-tag v-if='product.product_type === TUT'
                                                    color='purple'>TUT</a-tag></span></span></div>
                                </td>
                                <td><a-tag color='blue'>{{ product.category_name || 'Chưa phân loại' }}</a-tag></td>
                                <td>
                                    <div class='price'><del
                                            v-if='product.sale_price !== null'>{{ money(product.price) }}</del><b
                                            :class='{ sale: product.sale_price !== null }'>{{ money(product.sale_price ?? product.price) }}</b>
                                    </div>
                                </td>
                                <td><template v-if='product.delivery_type === MANUAL'><a-tag>Thủ
                                            công</a-tag></template><template v-else><b
                                            :class='stockClass(product)'>{{ number(product.available_stock) }}</b><small
                                            class='stock-total'> / {{ number(product.total_items) }}</small></template>
                                </td>
                                <td><b>{{ number(product.sold_count) }}</b></td>
                                <td><span :class='statusClass(product)'><i></i>{{ product.is_active ? 'Hoạt động' : 'Tạm dừng' }}</span>
                                </td>
                                <td class='right'><a-space><a-tooltip v-if='!isChildSite && product.delivery_type === AUTO'
                                            title='Nhập thêm kho'><a-button size='small' type='primary' ghost
                                                :href='url(config.addItemsUrl, product.id)'>
                                                <PlusOutlined />
                                            </a-button></a-tooltip><a-tooltip title='Chỉnh sửa'><a-button size='small'
                                                :href='url(config.editUrl, product.id)'>
                                                <EditOutlined />
                                            </a-button></a-tooltip><a-tooltip v-if='!isChildSite' title='Xóa'><a-button
                                                size='small' danger @click='remove(product)'>
                                                <DeleteOutlined />
                                            </a-button></a-tooltip></a-space></td>
                            </tr>
                            <tr v-if='!products.data.length'>
                                <td colspan='7'><a-empty description='Không tìm thấy sản phẩm phù hợp'><a-button
                                            v-if='!isChildSite' type='primary' :href='config.createUrl'>
                                            <PlusOutlined /> Thêm sản phẩm đầu tiên
                                        </a-button></a-empty></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </a-card>
            <div v-if='products.data.length' class='footer'><span>Hiển thị {{ products.from }}–{{ products.to }} /
                    {{ products.total }}</span>
                <div class='pages'><a-button v-for='link in products.links' :key='link.label' size='small'
                        :type='pageType(link)' :disabled='!link.url' @click='visit(link)'><span
                            v-html='link.label'></span></a-button></div>
            </div>
        </main>
    </AppShell>
</template>

<style scoped>
.product-page {
    min-height: calc(100vh - 64px);
    padding: 22px;
    background: #f5f7fb
}

.page-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 16px
}

.page-head>div:first-child>span {
    color: #1677ff;
    font-size: 10px;
    font-weight: 800
}

.page-head h1 {
    margin: 4px 0;
    font-size: 25px
}

.page-head p {
    margin: 0;
    color: #7d899b;
    font-size: 12px
}

.head-actions {
    display: flex;
    gap: 8px
}

.child-alert {
    margin-bottom: 13px
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 11px;
    margin-bottom: 13px
}

.stat {
    --color: #1677ff;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px;
    border: 1px solid #e4eaf1;
    border-radius: 12px;
    background: #fff;
    color: var(--color);
    font-size: 21px
}

.stat.green {
    --color: #16a34a
}

.stat.amber {
    --color: #d97706
}

.stat.purple {
    --color: #7c3aed
}

.stat span {
    display: grid
}

.stat small {
    color: #8290a2;
    font-size: 9px
}

.stat b {
    color: #182230;
    font-size: 18px
}

.filter-card {
    margin-bottom: 11px
}

.filters {
    display: grid;
    grid-template-columns: 2fr 1.25fr 145px 105px auto auto;
    gap: 8px
}

.table-card {
    border-radius: 11px;
    box-shadow: none
}

.table-card :deep(.ant-card-body) {
    padding: 0
}

.table-wrap {
    overflow: auto
}

table {
    width: 100%;
    min-width: 940px;
    border-collapse: collapse
}

th {
    padding: 11px 14px;
    color: #778398;
    background: #f8fafc;
    font-size: 10px;
    text-align: left;
    text-transform: uppercase
}

td {
    padding: 12px 14px;
    border-top: 1px solid #edf1f5;
    font-size: 11px;
    vertical-align: middle
}

tbody tr:hover {
    background: #fbfdff
}

.product-cell {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 260px
}

.product-cell>span {
    display: grid;
    gap: 3px
}

.product-cell b {
    font-size: 12px
}

.product-cell small {
    color: #8490a1
}

.badges {
    display: flex !important;
    gap: 3px
}

.badges :deep(.ant-tag) {
    margin: 0;
    font-size: 8px;
    line-height: 17px
}

.price {
    display: grid;
    gap: 2px
}

.price del {
    color: #98a2b3;
    font-size: 9px
}

.price b {
    font-size: 12px
}

.price b.sale {
    color: #e5484d
}

.stock-ok {
    color: #16a34a
}

.stock-empty {
    color: #dc2626
}

.stock-total {
    color: #8a96a7
}

.status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 600;
    white-space: nowrap
}

.status i {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor
}

.status.active {
    color: #16a34a
}

.status.inactive {
    color: #ef4444
}

.right {
    text-align: right
}

.footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 3px;
    color: #7d899b;
    font-size: 10px
}

.pages {
    display: flex;
    gap: 5px
}

@media(max-width:950px) {
    .stats {
        grid-template-columns: 1fr 1fr
    }

    .filters {
        grid-template-columns: 1fr 1fr
    }
}

@media(max-width:600px) {
    .product-page {
        padding: 12px
    }

    .page-head {
        align-items: flex-start;
        flex-direction: column
    }

    .head-actions {
        width: 100%;
        flex-wrap: wrap
    }

    .stats,
    .filters {
        grid-template-columns: 1fr
    }

    .footer {
        align-items: flex-start;
        flex-direction: column;
        gap: 9px
    }

    .pages {
        max-width: 100%;
        overflow: auto
    }
}
</style>
