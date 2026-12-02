<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import {
    AppstoreOutlined,
    ArrowRightOutlined,
    CheckCircleOutlined,
    CustomerServiceOutlined,
    FireOutlined,
    HistoryOutlined,
    ReloadOutlined,
    SafetyCertificateOutlined,
    SearchOutlined,
    ShoppingOutlined,
    ShoppingCartOutlined,
    TagOutlined,
    ThunderboltOutlined,
    UnorderedListOutlined,
} from '@ant-design/icons-vue';
import AppShell from '../../../Layouts/AppShell.vue';
import { i18n } from '../../../i18n';

const props = defineProps({
    categories: {
        type: Array,
        default: () => [],
    },
    allCategories: {
        type: Array,
        default: () => [],
    },
    selectedCategoryId: {
        type: [String, Number],
        default: null,
    },
    keyword: {
        type: String,
        default: '',
    },
    selectedCurrency: {
        type: Object,
        default: () => ({}),
    },
});

const isEn = computed(() => i18n.global.locale.value === 'en');
const tr = (vi, en) => (isEn.value ? en : vi);

const filters = reactive({
    keyword: props.keyword || '',
    category_id: props.selectedCategoryId ? String(props.selectedCategoryId) : '',
});

const sortBy = ref('default'); // 'default' | 'price_asc' | 'price_desc' | 'name_asc'
const viewMode = ref('categories'); // 'categories' | 'products'
const loading = ref(false);

const apply = () => {
    loading.value = true;
    router.get(
        '/client/products',
        {
            keyword: filters.keyword?.trim() || undefined,
            category_id: filters.category_id || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish: () => {
                loading.value = false;
            },
        },
    );
};

const selectCategoryPill = (catId) => {
    filters.category_id = catId ? String(catId) : '';
    apply();
};

const resetFilters = () => {
    filters.keyword = '';
    filters.category_id = '';
    sortBy.value = 'default';
    apply();
};

const totalProductsCount = computed(() =>
    (props.categories || []).reduce((sum, cat) => sum + (cat.products?.length || 0), 0),
);

const money = (v) => {
    const num = Number(v || 0);
    const code = props.selectedCurrency?.code || 'VND';
    const symbolLeft = props.selectedCurrency?.symbol_left || '';
    const symbolRight = props.selectedCurrency?.symbol_right || (code === 'VND' ? '₫' : '');
    const decimals = code === 'VND' ? 0 : Math.max(2, Number(props.selectedCurrency?.decimal_places || 2));

    const formatted = new Intl.NumberFormat(code === 'VND' ? 'vi-VN' : 'en-US', {
        minimumFractionDigits: num % 1 === 0 ? 0 : decimals,
        maximumFractionDigits: decimals,
    }).format(num);

    if (symbolLeft) return `${symbolLeft}${formatted}`;
    if (symbolRight) return code === 'VND' ? `${formatted}${symbolRight}` : `${formatted} ${symbolRight}`;
    return `${formatted} ${code}`;
};

const sortList = (list) => {
    const arr = [...list];
    if (sortBy.value === 'price_asc') {
        arr.sort((a, b) => Number(a.sortPrice || 0) - Number(b.sortPrice || 0));
    } else if (sortBy.value === 'price_desc') {
        arr.sort((a, b) => Number(b.sortPrice || 0) - Number(a.sortPrice || 0));
    } else if (sortBy.value === 'name_asc') {
        arr.sort((a, b) => String(a.name || '').localeCompare(String(b.name || '')));
    }
    return arr;
};

const catalogItems = computed(() => {
    const list = [];
    for (const cat of props.categories || []) {
        const prods = cat.products || [];
        if (!prods.length) continue;

        const sortedProds = [...prods].sort((a, b) => {
            const pa = Number(a.sale_price_display ?? a.price_display ?? a.sale_price ?? a.price ?? 0);
            const pb = Number(b.sale_price_display ?? b.price_display ?? b.sale_price ?? b.price ?? 0);
            return pa - pb;
        });
        const lowest = sortedProds[0];
        const minPrice = lowest ? Number(lowest.sale_price_display ?? lowest.price_display ?? lowest.price ?? 0) : 0;
        const hasFeatured = prods.some((p) => p.is_featured);
        const hasAuto = prods.some((p) => p.delivery_type === 'auto');
        const totalStock = prods.reduce((sum, p) => sum + (p.delivery_type === 'auto' ? Number(p.available_stock || 0) : 0), 0);
        const durations = [...new Set(prods.map((p) => p.duration_label).filter(Boolean))].slice(0, 3);

        list.push({
            key: `cat-${cat.id}`,
            id: cat.id,
            name: cat.name,
            icon: cat.icon || lowest?.image || null,
            packageCount: prods.length,
            minPrice,
            sortPrice: minPrice,
            hasFeatured,
            hasAuto,
            totalStock,
            durations,
            shortDesc: lowest?.short_description || '',
            url: `/client/products/${cat.slug}`,
        });
    }
    return sortList(list);
});

const flatProducts = computed(() => {
    const list = [];
    for (const cat of props.categories || []) {
        for (const p of cat.products || []) {
            const basePrice = Number(p.price_display ?? p.price ?? 0);
            const salePrice = p.sale_price_display != null ? Number(p.sale_price_display) : (p.sale_price != null ? Number(p.sale_price) : null);
            const effectivePrice = salePrice !== null && salePrice > 0 && salePrice < basePrice ? salePrice : basePrice;
            const discountPct = salePrice !== null && salePrice > 0 && basePrice > salePrice
                ? Math.round(((basePrice - salePrice) / basePrice) * 100)
                : 0;

            list.push({
                key: `prod-${p.id}`,
                id: p.id,
                name: p.name,
                categoryName: cat.name,
                categoryIcon: cat.icon,
                image: p.image || cat.icon || null,
                shortDesc: p.short_description || '',
                duration: p.duration_label || '',
                isFeatured: Boolean(p.is_featured),
                deliveryType: p.delivery_type || 'manual',
                stock: Number(p.available_stock || 0),
                basePrice,
                effectivePrice,
                discountPct,
                sortPrice: effectivePrice,
                url: `/client/products/${cat.slug}?product_id=${p.id}`,
            });
        }
    }
    return sortList(list);
});

const hasActiveFilters = computed(() => Boolean(filters.keyword?.trim() || filters.category_id || sortBy.value !== 'default'));
</script>

<template>
    <Head :title="tr('Cửa hàng sản phẩm', 'Product Store')" />
    <AppShell>
        <main class="ps-page">
            <!-- Header -->
            <section class="ps-header">
                <div class="ps-header-left">
                    <div class="ps-header-icon">
                        <ShoppingOutlined />
                    </div>
                    <div>
                        <h1 class="ps-title">{{ tr('Cửa hàng sản phẩm số', 'Digital Products Store') }}</h1>
                        <p class="ps-subtitle">
                            {{
                                tr(
                                    'Tài khoản bản quyền, công cụ & dịch vụ số • Bàn giao nhanh 24/7, bảo hành uy tín.',
                                    'Verified digital accounts, tools & subscriptions • Fast 24/7 delivery & warranty.',
                                )
                            }}
                        </p>
                    </div>
                </div>
                <div class="ps-header-right">
                    <div class="ps-counter-pill">
                        <TagOutlined />
                        <span>
                            <strong>{{ allCategories?.length || 0 }}</strong> {{ tr('danh mục', 'categories') }}
                            <span class="ps-dot-sep">•</span>
                            <strong>{{ totalProductsCount }}</strong> {{ tr('gói', 'items') }}
                        </span>
                    </div>
                    <Link href="/client/product-orders" class="ant-btn ant-btn-primary ps-orders-btn">
                        <HistoryOutlined />
                        <span>{{ tr('Đơn đã mua', 'My Orders') }}</span>
                    </Link>
                </div>
            </section>

            <!-- Search, Sort, View Mode & Category Pills -->
            <section class="ps-toolbar-card">
                <div class="ps-toolbar-top">
                    <div class="ps-search-box">
                        <a-input-search
                            v-model:value="filters.keyword"
                            allow-clear
                            size="large"
                            :placeholder="tr('Tìm tên sản phẩm, gói tài khoản...', 'Search products, subscriptions...')"
                            @search="apply"
                            @pressEnter="apply"
                        >
                            <template #prefix>
                                <SearchOutlined class="ps-muted-ico" />
                            </template>
                        </a-input-search>
                    </div>

                    <div class="ps-toolbar-actions">
                        <a-select v-model:value="sortBy" size="large" class="ps-sort-select">
                            <a-select-option value="default">{{ tr('Sắp xếp: Mặc định', 'Sort: Default') }}</a-select-option>
                            <a-select-option value="price_asc">{{ tr('Giá: Thấp → Cao', 'Price: Low → High') }}</a-select-option>
                            <a-select-option value="price_desc">{{ tr('Giá: Cao → Thấp', 'Price: High → Low') }}</a-select-option>
                            <a-select-option value="name_asc">{{ tr('Tên: A → Z', 'Name: A → Z') }}</a-select-option>
                        </a-select>

                        <div class="ps-view-toggle">
                            <button
                                type="button"
                                class="ps-toggle-btn"
                                :class="{ active: viewMode === 'categories' }"
                                :title="tr('Xem theo danh mục', 'Browse by category')"
                                @click="viewMode = 'categories'"
                            >
                                <AppstoreOutlined />
                                <span>{{ tr('Danh mục', 'Catalog') }}</span>
                            </button>
                            <button
                                type="button"
                                class="ps-toggle-btn"
                                :class="{ active: viewMode === 'products' }"
                                :title="tr('Xem tất cả gói', 'View all packages')"
                                @click="viewMode = 'products'"
                            >
                                <UnorderedListOutlined />
                                <span>{{ tr('Tất cả gói', 'All Items') }}</span>
                            </button>
                        </div>

                        <a-button v-if="hasActiveFilters" size="large" @click="resetFilters">
                            <ReloadOutlined />
                        </a-button>
                    </div>
                </div>

                <!-- Category Pills -->
                <div v-if="allCategories?.length" class="ps-cat-pills">
                    <button
                        type="button"
                        class="ps-cat-pill"
                        :class="{ active: !filters.category_id }"
                        @click="selectCategoryPill(null)"
                    >
                        <AppstoreOutlined />
                        <span>{{ tr('Tất cả', 'All') }}</span>
                    </button>
                    <button
                        v-for="cat in allCategories"
                        :key="cat.id"
                        type="button"
                        class="ps-cat-pill"
                        :class="{ active: String(filters.category_id) === String(cat.id) }"
                        @click="selectCategoryPill(cat.id)"
                    >
                        <img v-if="cat.icon" :src="cat.icon" :alt="cat.name" class="ps-cat-pill-img" />
                        <span>{{ cat.name }}</span>
                    </button>
                </div>
            </section>

            <!-- Loading Spin -->
            <a-spin :spinning="loading">
                <!-- VIEW 1: Category Catalog Grid -->
                <section v-if="viewMode === 'categories' && catalogItems.length" class="ps-grid">
                    <article
                        v-for="item in catalogItems"
                        :key="item.key"
                        class="ps-card"
                        @click="router.visit(item.url)"
                    >
                        <div class="ps-card-head">
                            <div class="ps-logo-wrap">
                                <img v-if="item.icon" :src="item.icon" :alt="item.name" loading="lazy" />
                                <ShoppingCartOutlined v-else class="ps-logo-fallback" />
                            </div>
                            <div class="ps-card-badges">
                                <span v-if="item.hasFeatured" class="ps-badge hot">
                                    <FireOutlined /> HOT
                                </span>
                                <span v-if="item.hasAuto" class="ps-badge auto">
                                    <ThunderboltOutlined /> {{ tr('Tự động', 'Instant') }}
                                </span>
                                <span class="ps-badge count">
                                    {{ item.packageCount }} {{ tr('gói', 'plans') }}
                                </span>
                            </div>
                        </div>

                        <div class="ps-card-body">
                            <h3 class="ps-card-title" :title="item.name">{{ item.name }}</h3>
                            <p v-if="item.shortDesc" class="ps-card-desc">{{ item.shortDesc }}</p>

                            <div v-if="item.durations.length" class="ps-duration-tags">
                                <span v-for="dur in item.durations" :key="dur" class="ps-dur-tag">
                                    {{ dur }}
                                </span>
                            </div>
                        </div>

                        <div class="ps-card-footer">
                            <div class="ps-price-block">
                                <span class="ps-price-label">{{ tr('Giá từ', 'From') }}</span>
                                <strong class="ps-price-val">{{ money(item.minPrice) }}</strong>
                            </div>
                            <span class="ps-cta-pill">
                                <span>{{ tr('Xem gói', 'Explore') }}</span>
                                <ArrowRightOutlined />
                            </span>
                        </div>
                    </article>
                </section>

                <!-- VIEW 2: All Products Grid -->
                <section v-else-if="viewMode === 'products' && flatProducts.length" class="ps-grid">
                    <article
                        v-for="prod in flatProducts"
                        :key="prod.key"
                        class="ps-card"
                        @click="router.visit(prod.url)"
                    >
                        <div class="ps-card-head">
                            <div class="ps-logo-wrap">
                                <img v-if="prod.image" :src="prod.image" :alt="prod.name" loading="lazy" />
                                <ShoppingCartOutlined v-else class="ps-logo-fallback" />
                            </div>
                            <div class="ps-card-badges">
                                <span v-if="prod.discountPct > 0" class="ps-badge discount">
                                    -{{ prod.discountPct }}%
                                </span>
                                <span v-if="prod.isFeatured" class="ps-badge hot">
                                    <FireOutlined /> HOT
                                </span>
                                <span v-if="prod.deliveryType === 'auto'" class="ps-badge auto">
                                    <ThunderboltOutlined />
                                    {{ prod.stock > 0 ? `${tr('Còn', 'Stock')} ${prod.stock}` : tr('Hết hàng', 'Out of stock') }}
                                </span>
                                <span v-else class="ps-badge manual">
                                    {{ tr('Bàn giao nhanh', 'Fast delivery') }}
                                </span>
                            </div>
                        </div>

                        <div class="ps-card-body">
                            <span class="ps-prod-cat">{{ prod.categoryName }}</span>
                            <h3 class="ps-card-title" :title="prod.name">{{ prod.name }}</h3>
                            <p v-if="prod.shortDesc" class="ps-card-desc">{{ prod.shortDesc }}</p>
                            <div v-if="prod.duration" class="ps-duration-tags">
                                <span class="ps-dur-tag">{{ prod.duration }}</span>
                            </div>
                        </div>

                        <div class="ps-card-footer">
                            <div class="ps-price-block">
                                <span v-if="prod.discountPct > 0" class="ps-old-price">{{ money(prod.basePrice) }}</span>
                                <strong class="ps-price-val">{{ money(prod.effectivePrice) }}</strong>
                            </div>
                            <span class="ps-cta-pill">
                                <span>{{ tr('Mua ngay', 'Buy now') }}</span>
                                <ArrowRightOutlined />
                            </span>
                        </div>
                    </article>
                </section>

                <!-- Empty State -->
                <div v-else class="ps-empty-card">
                    <a-empty :description="tr('Không tìm thấy sản phẩm phù hợp', 'No matching products found')" />
                    <a-button v-if="hasActiveFilters" type="primary" class="mt-3" @click="resetFilters">
                        {{ tr('Xem tất cả sản phẩm', 'Show all products') }}
                    </a-button>
                </div>
            </a-spin>

            <!-- Trust Strip -->
            <section class="ps-trust-strip">
                <div class="ps-trust-item">
                    <div class="ps-trust-icon blue"><ThunderboltOutlined /></div>
                    <div>
                        <strong>{{ tr('Giao hàng nhanh 24/7', '24/7 Fast Delivery') }}</strong>
                        <span>{{ tr('Nhận thông tin đơn hàng ngay sau thanh toán', 'Receive account details right after payment') }}</span>
                    </div>
                </div>
                <div class="ps-trust-item">
                    <div class="ps-trust-icon green"><SafetyCertificateOutlined /></div>
                    <div>
                        <strong>{{ tr('Bảo hành uy tín', 'Reliable Warranty') }}</strong>
                        <span>{{ tr('Cam kết chất lượng & hỗ trợ đổi mới theo gói', 'Quality guaranteed with full plan warranty') }}</span>
                    </div>
                </div>
                <div class="ps-trust-item">
                    <div class="ps-trust-icon purple"><CustomerServiceOutlined /></div>
                    <div>
                        <strong>{{ tr('Hỗ trợ tận tâm', 'Dedicated Support') }}</strong>
                        <span>{{ tr('Đội ngũ CSKH luôn sẵn sàng giải đáp mọi lúc', 'Friendly support team ready whenever you need') }}</span>
                    </div>
                </div>
            </section>
        </main>
    </AppShell>
</template>

<style scoped>
.ps-page {
    min-height: calc(100vh - 64px);
    padding: 20px 24px 36px;
    background: #f4f6fb;
    color: #0f172a;
}

/* Header */
.ps-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}
.ps-header-left {
    display: flex;
    align-items: center;
    gap: 14px;
}
.ps-header-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, #2563eb, #4f46e5);
    color: #ffffff;
    display: grid;
    place-items: center;
    font-size: 22px;
    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.25);
    flex-shrink: 0;
}
.ps-title {
    margin: 0;
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
}
.ps-subtitle {
    margin: 3px 0 0;
    font-size: 13.5px;
    color: #64748b;
}
.ps-header-right {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.ps-counter-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 14px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    font-size: 13px;
    color: #475569;
}
.ps-counter-pill strong {
    color: #2563eb;
}
.ps-dot-sep {
    margin: 0 4px;
    color: #cbd5e1;
}
.ps-orders-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
}

/* Toolbar Card */
.ps-toolbar-card {
    background: #ffffff;
    border: 1px solid #e8edf5;
    border-radius: 16px;
    padding: 16px 18px;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.ps-toolbar-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.ps-search-box {
    flex: 1;
    min-width: 240px;
}
.ps-muted-ico {
    color: #94a3b8;
}
.ps-toolbar-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.ps-sort-select {
    width: 195px;
}
.ps-view-toggle {
    display: inline-flex;
    background: #f1f5f9;
    padding: 3px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
}
.ps-toggle-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border: none;
    border-radius: 8px;
    background: transparent;
    color: #64748b;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.16s ease;
}
.ps-toggle-btn.active {
    background: #ffffff;
    color: #2563eb;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
}

/* Category Pills */
.ps-cat-pills {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    padding-top: 2px;
}
.ps-cat-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 6px 13px;
    border-radius: 999px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #475569;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.16s ease;
}
.ps-cat-pill:hover {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1d4ed8;
}
.ps-cat-pill.active {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.22);
}
.ps-cat-pill-img {
    width: 18px;
    height: 18px;
    border-radius: 4px;
    object-fit: contain;
    background: #ffffff;
}

/* Product Grid */
.ps-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.ps-card {
    background: #ffffff;
    border: 1.5px solid #e8edf5;
    border-radius: 16px;
    padding: 18px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 14px;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
}
.ps-card:hover {
    transform: translateY(-4px);
    border-color: #93c5fd;
    box-shadow: 0 14px 30px rgba(37, 99, 235, 0.1);
}
.ps-card:hover .ps-cta-pill {
    background: #2563eb;
    color: #ffffff;
}

.ps-card-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}
.ps-logo-wrap {
    width: 54px;
    height: 54px;
    border-radius: 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    display: grid;
    place-items: center;
    padding: 7px;
    flex-shrink: 0;
    overflow: hidden;
}
.ps-logo-wrap img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
.ps-logo-fallback {
    font-size: 24px;
    color: #2563eb;
}

.ps-card-badges {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 5px;
}
.ps-badge {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
.ps-badge.hot {
    background: #fff1f2;
    color: #e11d48;
    border: 1px solid #fecdd3;
}
.ps-badge.discount {
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
}
.ps-badge.auto {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
}
.ps-badge.manual {
    background: #f0f9ff;
    color: #0284c7;
    border: 1px solid #bae6fd;
}
.ps-badge.count {
    background: #eff6ff;
    color: #2563eb;
    border: 1px solid #dbeafe;
}

.ps-card-body {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.ps-prod-cat {
    font-size: 11.5px;
    font-weight: 700;
    color: #2563eb;
    text-transform: uppercase;
    letter-spacing: 0.02em;
}
.ps-card-title {
    margin: 0;
    font-size: 15.5px;
    font-weight: 750;
    color: #0f172a;
    line-height: 1.38;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.ps-card-desc {
    margin: 0;
    font-size: 12.5px;
    color: #64748b;
    line-height: 1.45;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.ps-duration-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    margin-top: 4px;
}
.ps-dur-tag {
    padding: 2px 8px;
    border-radius: 6px;
    background: #f1f5f9;
    color: #475569;
    font-size: 11px;
    font-weight: 600;
}

.ps-card-footer {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 10px;
    padding-top: 12px;
    border-top: 1px dashed #e2e8f0;
}
.ps-price-block {
    display: flex;
    flex-direction: column;
}
.ps-price-label {
    font-size: 11px;
    font-weight: 600;
    color: #94a3b8;
}
.ps-old-price {
    font-size: 11.5px;
    color: #94a3b8;
    text-decoration: line-through;
    font-variant-numeric: tabular-nums;
}
.ps-price-val {
    font-size: 17px;
    font-weight: 800;
    color: #2563eb;
    font-variant-numeric: tabular-nums;
    line-height: 1.25;
}
.ps-cta-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 12px;
    border-radius: 9px;
    background: #eff6ff;
    color: #2563eb;
    font-size: 12.5px;
    font-weight: 700;
    white-space: nowrap;
    transition: all 0.16s ease;
}

/* Empty Card */
.ps-empty-card {
    background: #ffffff;
    border: 1px solid #e8edf5;
    border-radius: 16px;
    padding: 48px 20px;
    text-align: center;
    margin-bottom: 24px;
}
.mt-3 {
    margin-top: 12px;
}

/* Trust Strip */
.ps-trust-strip {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}
.ps-trust-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 16px;
    background: #ffffff;
    border: 1px solid #e8edf5;
    border-radius: 14px;
}
.ps-trust-icon {
    width: 40px;
    height: 40px;
    border-radius: 11px;
    display: grid;
    place-items: center;
    font-size: 18px;
    flex-shrink: 0;
}
.ps-trust-icon.blue { color: #2563eb; background: #eff6ff; }
.ps-trust-icon.green { color: #16a34a; background: #ecfdf5; }
.ps-trust-icon.purple { color: #7c3aed; background: #f5f3ff; }
.ps-trust-item strong {
    display: block;
    font-size: 13.5px;
    color: #0f172a;
}
.ps-trust-item span {
    display: block;
    font-size: 12px;
    color: #64748b;
    margin-top: 2px;
}

/* Responsive */
@media (max-width: 1250px) {
    .ps-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
@media (max-width: 900px) {
    .ps-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .ps-trust-strip {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 600px) {
    .ps-page {
        padding: 14px 12px 24px;
    }
    .ps-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }
    .ps-sort-select {
        width: 100%;
    }
    .ps-toolbar-actions {
        width: 100%;
    }
    .ps-view-toggle {
        width: 100%;
    }
    .ps-toggle-btn {
        flex: 1;
        justify-content: center;
    }
}
</style>
