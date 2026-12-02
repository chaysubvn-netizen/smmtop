<script setup>
import { i18n } from '../../i18n';

import { Head, router } from "@inertiajs/vue3";
import { computed, h, reactive, ref } from "vue";
import { Avatar, message, Modal } from "ant-design-vue";
import {
    CheckCircleOutlined,
    CrownOutlined,
    EyeOutlined,
    FilterOutlined,
    LockOutlined,
    ReloadOutlined,
    SearchOutlined,
    ShoppingCartOutlined,
    StarOutlined,
    WalletOutlined,
} from "@ant-design/icons-vue";
import AppShell from "../../Layouts/AppShell.vue";
import AntPagination from "../../Components/AntPagination.vue";

import ServiceAttributeBadges from '../../Components/ServiceAttributeBadges.vue';
const props = defineProps({
    levels: Array,
    services: Object,
    platforms: Array,
    categories: Array,
    selectedPlatformId: [String, Number],
    selectedCategoryId: [String, Number],
    search: String,
    perPage: [String, Number],
    userName: String,
    currentLevelName: String,
    currentLevelDisplayName: String,
});
const filters = reactive({
    platform_id: props.selectedPlatformId
        ? String(props.selectedPlatformId)
        : undefined,
    category_id: props.selectedCategoryId
        ? String(props.selectedCategoryId)
        : undefined,
    search: props.search || "",
    per_page: Number(props.perPage || 20),
});
const detail = ref(null),
    detailOpen = ref(false),
    filtering = ref(false),
    upgrading = ref(null);
const iconUrl = (value) =>
    !value
        ? undefined
        : /^https?:\/\//.test(value) || value.startsWith("/")
          ? value
          : "/" + value;
const selectLabel = (item, fallbackIcon) =>
    item
        ? h("span", { class: "select-label" }, [
              h(
                  Avatar,
                  { size: 22, src: iconUrl(item.icon || fallbackIcon) },
                  () => item.name?.slice(0, 1),
              ),
              h("span", item.name),
          ])
        : "";
const selectedPlatform = computed(() =>
    props.platforms?.find(
        (item) => String(item.id) === String(filters.platform_id),
    ),
);
const selectedCategory = computed(() =>
    props.categories?.find(
        (item) => String(item.id) === String(filters.category_id),
    ),
);
const rows = computed(() => props.services?.data || []);
const apply = () => {
    filtering.value = true;
    const params = new URLSearchParams();
    if (filters.search?.trim()) params.set("search", filters.search.trim());
    if (filters.platform_id)
        params.set("platform_id", String(filters.platform_id));
    if (filters.category_id)
        params.set("category_id", String(filters.category_id));
    params.set("per_page", String(filters.per_page || 20));
    params.set("page", "1");
    window.location.assign("/client/levels?" + params.toString());
};
const reset = () => router.get("/client/levels");
const changePlatform = (value) => {
    filters.platform_id = value ? String(value) : undefined;
    filters.category_id = undefined;
    apply();
};
const changeCategory = (value) => {
    filters.category_id = value ? String(value) : undefined;
    apply();
};
const translatedLevelName = (name, fallback) => {
    const key = {
        dong: 'client.level_dong',
        bac: 'client.level_bac',
        vang: 'client.level_vang',
        bach_kim: 'client.level_bach_kim',
    }[name];
    return key ? i18n.global.t(key) : fallback;
};

const translatedLevelDesc = (level) => {
    const label = translatedLevelName(level?.name, level?.display_name);
    if (level?.name === 'dong') {
        return i18n.global.t('client.level_desc_dong');
    }
    if (level?.min_deposit_label) {
        return i18n.global.t('client.level_desc_deposit', {
            level: label,
            amount: level.min_deposit_label,
        });
    }
    return level?.description || '';
};

const translatedPriceNote = (level) => {
    const note = String(level?.price_note || '');
    if (note === 'Áp dụng giá tiêu chuẩn') {
        return i18n.global.t('client.level_price_standard_applied');
    }
    if (note === 'Ưu đãi đặc biệt') {
        return i18n.global.t('client.level_price_special');
    }
    if (note === 'Giá tiêu chuẩn') {
        return i18n.global.t('client.level_price_standard');
    }
    const inc = note.match(/Tăng\s+([\d.,]+)%/i);
    if (inc) {
        return i18n.global.t('client.level_price_increase', { percent: inc[1] });
    }
    return note;
};

const upgrade = (level) => {
    const levelLabel = translatedLevelName(level.name, level.display_name);
    return Modal.confirm({
        title: `${i18n.global.t('client.21e732e8e0f8')} ${levelLabel}`,
        content:
            i18n.global.t('client.332955382258') +
            levelLabel +
            i18n.global.t('client.30dd711d8f2c'),
        okText: i18n.global.t('client.21e732e8e0f8'),
        cancelText: i18n.global.t('client.8a09e03d2052'),
        onOk: async () => {
            upgrading.value = level.name;
            try {
                const { data } = await window.axios.post(
                    i18n.global.t('client.14af402ea692'),
                    { level: level.name },
                    { headers: { Accept: i18n.global.t('client.ca9fd0b24141') } },
                );
                if (data.status === i18n.global.t('client.11f9578d05e6')) throw { response: { data } };
                message.success(data.message || i18n.global.t('client.957e6f8eb5dc'));
                router.reload();
            } catch (e) {
                message.error(
                    e.response?.data?.message || i18n.global.t('client.6a298381ffd0'),
                );
            } finally {
                upgrading.value = null;
            }
        },
    });
};
const columns = computed(() => [
    { title: i18n.global.t('client.7183c1a0b3c3'), key: "service", width: 360, fixed: "left" },
    {
        title: `${i18n.global.t('client.71efef066948')} ${translatedLevelName(props.currentLevelName, props.currentLevelDisplayName)}`,
        key: "price",
        width: 150,
    },
    { title: i18n.global.t('client.00f73bde5c50'), dataIndex: "average_time", width: 145 },
    { title: i18n.global.t('client.34ca764caf22'), key: "cancel", width: 90, align: "center" },
    { title: i18n.global.t('client.9e3620be802b'), key: "refill", width: 105, align: "center" },
    {
        title: i18n.global.t('client.d72a6317ec65'),
        key: "action",
        width: 100,
        align: "center",
        fixed: "right",
    },
]);
const frame = (value) =>
    value?.startsWith("http") || value?.startsWith("/") ? value : "/" + value;
const benefitLines = (value) =>
    String(value || "")
        .split(/\r?\n/)
        .map((line) => line.replace(/^[-•*+]\s*/, "").trim())
        .filter(Boolean);
</script>
<template>
    <Head :title="$t('client.8ae1872fbfd7')" /><AppShell
        ><main class="levels-page">
            <div class="page-head">
                <div>
                    <h1>{{ $t('client.8ae1872fbfd7') }}</h1>
                    <p>{{ $t('client.65a7e037ecc4') }}</p>
                </div>
                <a-button type="primary" href="/client/deposit" size="large"
                    ><WalletOutlined /> {{ $t('client.631f31c3a36b') }}</a-button
                >
            </div>
            <a-row :gutter="[16, 16]" class="level-grid"
                ><a-col
                    v-for="level in levels"
                    :key="level.id"
                    :xs="24"
                    :sm="12"
                    :xl="6"
                    ><a-card
                        class="level-card"
                        :class="{
                            current: level.is_current,
                            locked: level.is_locked,
                        }"
                        :bordered="false"
                    >
                        <div class="level-badge">
                            <a-tag v-if="level.is_current" color="blue"
                                ><CheckCircleOutlined /> {{ $t('client.d77bf3afc0d3') }}</a-tag
                            ><a-tag v-else-if="level.can_upgrade" color="gold"
                                ><CrownOutlined /> {{ $t('client.75ae39568767') }}</a-tag
                            ><a-tag v-else-if="level.is_locked"
                                ><LockOutlined /> {{ $t('client.91e6b1b73c3e') }}</a-tag
                            >
                        </div>
                        <div class="rank-avatar">
                            <img class="rank-image" :src="frame(level.rank_image)" :alt="`Ảnh cấp bậc ${level.display_name}`" />
                            <img class="rank-frame" :src="frame(level.frame_image)" :alt="$t('client.6f63dce4787e')" />
                        </div>
                        <h2><CrownOutlined /> {{ translatedLevelName(level.name, level.display_name) }}</h2>
                        <p class="description">{{ translatedLevelDesc(level) }}</p>
                        <div class="benefit">
                            <StarOutlined />
                            <div>
                                <small>{{ $t('client.71efef066948') }} {{ translatedLevelName(level.name, level.display_name) }}</small
                                ><b>{{ translatedPriceNote(level) }}</b>
                            </div>
                        </div>
                        <div class="benefit">
                            <WalletOutlined />
                            <div>
                                <small>{{ $t('client.e37443bcf3cb') }}</small
                                ><b>{{ level.min_deposit_label }}</b>
                            </div>
                        </div>
                        <div
                            v-if="benefitLines(level.benefits).length"
                            class="admin-benefits"
                        >
                            <div class="admin-benefits-title">
                                <CheckCircleOutlined />
                                <span>{{ $t('client.level_benefits_title') }}</span>
                            </div>
                            <ul class="admin-benefits-list">
                                <li
                                    v-for="(line, idx) in benefitLines(level.benefits)"
                                    :key="idx"
                                >
                                    {{ line }}
                                </li>
                            </ul>
                        </div>
                        <a-tag
                            v-if="Number(level.discount_percent) > 0"
                            color="green"
                            class="discount"
                            >{{ $t('client.664253168e4d') }} {{ level.discount_percent }}{{ $t('client.a83860a6afac') }}</a-tag
                        >
                        <a-button
                            v-if="level.can_upgrade"
                            type="primary"
                            block
                            size="large"
                            :loading="upgrading === level.name"
                            @click="upgrade(level)"
                            ><CrownOutlined /> {{ $t('client.58081fcdb24e') }}</a-button
                        >
                        <a-button
                            v-else-if="level.is_locked"
                            block
                            size="large"
                            disabled
                            ><LockOutlined /> {{ $t('client.26272f35381e') }}
                            {{ level.remaining_amount_label }}</a-button
                        >
                        <a-button
                            v-else-if="level.is_current"
                            type="primary"
                            ghost
                            block
                            size="large"
                            ><CheckCircleOutlined /> {{ $t('client.cf8559c87927') }}</a-button
                        >
                    </a-card></a-col
                ></a-row
            >

            <a-card class="price-card" :bordered="false"
                ><template #title
                    ><StarOutlined class="orange" /> {{ $t('client.9483ecfb20db') }}
                    {{ translatedLevelName(currentLevelName, currentLevelDisplayName) }}</template
                >
                <a-form layout="vertical" class="filters" @finish="apply"
                    ><a-row :gutter="12">
                        <a-col :xs="24" :md="8"
                            ><a-form-item :label="$t('client.601eb45ad7b5')"
                                ><a-input
                                    v-model:value="filters.search"
                                    allow-clear
                                    @pressEnter="apply"
                                    :placeholder="$t('client.4f01c6586b4b')"
                                    ><template #prefix
                                        ><SearchOutlined /></template></a-input></a-form-item
                        ></a-col>
                        <a-col :xs="12" :md="5"
                            ><a-form-item :label="$t('client.4676be0dabe4')"
                                ><a-select
                                    v-model:value="filters.platform_id"
                                    allow-clear
                                    :placeholder="$t('client.f7a578dcbdca')"
                                    style="width: 100%"
                                    @change="changePlatform"
                                    ><template #labelRender
                                        ><span class="select-label"
                                            ><a-avatar
                                                :size="22"
                                                :src="
                                                    iconUrl(
                                                        selectedPlatform?.icon,
                                                    )
                                                "
                                                >{{
                                                    selectedPlatform?.name?.slice(
                                                        0,
                                                        1,
                                                    )
                                                }}</a-avatar
                                            ><span>{{
                                                selectedPlatform?.name
                                            }}</span></span
                                        ></template
                                    ><a-select-option
                                        v-for="item in platforms"
                                        :key="item.id"
                                        :value="String(item.id)"
                                        ><span class="select-label"
                                            ><a-avatar
                                                :size="22"
                                                :src="iconUrl(item.icon)"
                                                >{{
                                                    item.name?.slice(0, 1)
                                                }}</a-avatar
                                            ><span>{{ item.name }}</span></span
                                        ></a-select-option
                                    ></a-select
                                ></a-form-item
                            ></a-col
                        >
                        <a-col :xs="12" :md="5"
                            ><a-form-item :label="$t('client.f581d15adc20')"
                                ><a-select
                                    v-model:value="filters.category_id"
                                    allow-clear
                                    :placeholder="$t('client.f7a578dcbdca')"
                                    style="width: 100%"
                                    :disabled="!filters.platform_id"
                                    ><template #labelRender
                                        ><span class="select-label"
                                            ><a-avatar
                                                :size="22"
                                                :src="
                                                    iconUrl(
                                                        selectedCategory?.icon ||
                                                            selectedPlatform?.icon,
                                                    )
                                                "
                                                >{{
                                                    selectedCategory?.name?.slice(
                                                        0,
                                                        1,
                                                    )
                                                }}</a-avatar
                                            ><span>{{
                                                selectedCategory?.name
                                            }}</span></span
                                        ></template
                                    ><a-select-option
                                        v-for="item in categories"
                                        :key="item.id"
                                        :value="String(item.id)"
                                        :label="
                                            selectLabel(
                                                item,
                                                selectedPlatform?.icon,
                                            )
                                        "
                                        ><span class="select-label"
                                            ><a-avatar
                                                :size="22"
                                                :src="
                                                    iconUrl(
                                                        item.icon ||
                                                            selectedPlatform?.icon,
                                                    )
                                                "
                                                >{{
                                                    item.name?.slice(0, 1)
                                                }}</a-avatar
                                            ><span>{{ item.name }}</span></span
                                        ></a-select-option
                                    ></a-select
                                ></a-form-item
                            ></a-col
                        >
                        <a-col :xs="24" :md="6"
                            ><a-form-item label=" "
                                ><a-space
                                    ><a-button
                                        type="primary"
                                        html-type="button"
                                        :loading="filtering"
                                        @click="apply"
                                        ><FilterOutlined /> {{ $t('client.d0242d1abc66') }}</a-button
                                    ><a-button @click="reset"
                                        ><ReloadOutlined /> {{ $t('client.38f5bb9b4587') }}</a-button
                                    ></a-space
                                ></a-form-item
                            ></a-col
                        >
                    </a-row></a-form
                >
                <a-table
                    :columns="columns"
                    :data-source="rows"
                    :row-key="(row) => row.id"
                    :pagination="false"
                    :scroll="{ x: 950 }"
                >
                    <template #emptyText
                        ><a-empty :description="$t('client.e5f58f730b17')"
                    /></template>
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'service'"
                            ><div class="service">
                                <span class="service-platform-image">
                                    <img
                                        v-if="record.icon"
                                        :src="record.icon"
                                        :alt="record.platform_name || ''"
                                    />
                                    <span v-else>{{
                                        record.platform_name?.slice(0, 1)
                                    }}</span>
                                </span>
                                <div>
                                    <b
                                        >#{{ record.service_id }} —
                                        {{ record.name }}</b
                                    ><ServiceAttributeBadges :attributes='record.attributes' />
                                    <small
                                        >{{ record.platform_name }} ·
                                        {{ record.category_name }}</small
                                    >
                                </div>
                            </div></template
                        >
                        <template v-else-if="column.key === 'price'"
                            ><a-tag color="green" class="price"
                                >{{ record.current_price_label
                                }}{{ record.pricing_suffix }}</a-tag
                            ></template
                        >
                        <template
                            v-else-if="column.dataIndex === 'average_time'"
                            ><a-tag>{{
                                record.average_time &&
                                record.average_time !== "-"
                                    ? record.average_time
                                    : $t('client.1a567dab5f04')
                            }}</a-tag></template
                        >
                        <template v-else-if="column.key === 'cancel'"
                            ><a-tag
                                :color="record.cancel ? 'success' : 'error'"
                                >{{ record.cancel ? $t('client.fix_yes') : $t('client.fix_no') }}</a-tag
                            ></template
                        >
                        <template v-else-if="column.key === 'refill'"
                            ><a-tag
                                :color="record.refill ? 'success' : 'error'"
                                >{{ record.refill ? $t('client.fix_yes') : $t('client.fix_no') }}</a-tag
                            ></template
                        >
                        <template v-else-if="column.key === 'action'"
                            ><a-button
                                shape="circle"
                                @click="
                                    detail = record;
                                    detailOpen = true;
                                "
                                ><EyeOutlined /></a-button
                        ></template> </template
                ></a-table>
                <AntPagination
                    :links="services?.links"
                    :from="services?.from"
                    :to="services?.to"
                    :total="services?.total"
                    :current-page="services?.current_page"
                    :per-page="services?.per_page"
                />
            </a-card>

            <a-modal
                v-model:open="detailOpen"
                :title="$t('client.8dfd5222194e')"
                width="680px"
                ><a-descriptions v-if="detail" bordered :column="1" size="small"
                    ><a-descriptions-item :label="$t('client.2c50939960ad')"
                        >#{{ detail.service_id }} —
                        {{ detail.name }} <ServiceAttributeBadges :attributes='detail.attributes' /></a-descriptions-item
                    ><a-descriptions-item :label="$t('client.4676be0dabe4')">{{
                        detail.platform_name
                    }}</a-descriptions-item
                    ><a-descriptions-item :label="$t('client.f581d15adc20')">{{
                        detail.category_name
                    }}</a-descriptions-item
                    ><a-descriptions-item :label="$t('client.71efef066948')"
                        ><b class="green"
                            >{{ detail.current_price_label
                            }}{{ detail.pricing_suffix }}</b
                        ></a-descriptions-item
                    ><a-descriptions-item :label="$t('client.7c8a4dee58e8')"
                        >{{ Number(detail.min).toLocaleString("vi-VN") }} –
                        {{
                            Number(detail.max).toLocaleString("vi-VN")
                        }}</a-descriptions-item
                    ><a-descriptions-item :label="$t('client.00f73bde5c50')">{{
                        detail.average_time && detail.average_time !== "-"
                            ? detail.average_time
                            : $t('client.1a567dab5f04')
                    }}</a-descriptions-item
                    ><a-descriptions-item :label="$t('client.74fd81e8b089')"
                        >{{ detail.cancel ? $t('client.fix_yes') : $t('client.fix_no') }} /
                        {{
                            detail.refill ? $t('client.fix_yes') : $t('client.fix_no')
                        }}</a-descriptions-item
                    ><a-descriptions-item :label="$t('client.7ee34367c03d')"
                        ><div
                            class="desc"
                            v-html="
                                detail.desc || 'Không có mô tả'
                            " /></a-descriptions-item></a-descriptions
                ><template #footer
                    ><a-button @click="detailOpen = false">{{ $t('client.d2b73ab2ada1') }}</a-button
                    ><a-button
                        type="primary"
                        :href="'/client/order?service_id=' + detail?.id"
                        ><ShoppingCartOutlined /> {{ $t('client.489d5357a166') }}</a-button
                    ></template
                ></a-modal
            >
        </main></AppShell
    >
</template>
<style scoped>
.levels-page {
    padding: 22px;
    background: #f5f7fa;
    min-height: calc(100vh - 64px);
}
.page-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}
.page-head h1 {
    margin: 0;
    font-size: 26px;
    color: #172033;
}
.page-head p {
    margin: 5px 0 0;
    color: #7c8799;
}
.level-grid {
    margin-bottom: 18px;
}
.level-card {
    height: 100%;
    position: relative;
    text-align: center;
    border-radius: 14px;
    box-shadow: 0 3px 14px #0f172a0f;
    overflow: hidden;
}
.level-card.current {
    box-shadow: 0 8px 28px #1677ff26;
    border: 1px solid #91caff;
}
.level-card.locked {
    opacity: 0.82;
}
.level-badge {
    position: absolute;
    right: 12px;
    top: 12px;
    z-index: 3;
}
.rank-avatar {
    width: 132px;
    height: 132px;
    position: relative;
    margin: 5px auto 4px;
    display: grid;
    place-items: center;
}
.rank-avatar img {
    position: absolute;
    object-fit: contain;
}
.rank-avatar .rank-image {
    width: 92px;
    height: 92px;
    z-index: 1;
}
.rank-avatar .rank-frame {
    inset: 0;
    width: 132px;
    height: 132px;
    z-index: 2;
    pointer-events: none;
}
.level-card h2 {
    font-size: 19px;
    margin: 5px 0;
    color: #172033;
}
.level-card h2 .anticon {
    color: #faad14;
}
.description {
    height: 42px;
    color: #7c8799;
    font-size: 13px;
}
.benefit {
    display: flex;
    align-items: center;
    text-align: left;
    gap: 10px;
    padding: 10px;
    margin: 8px 0;
    background: #f7f9fc;
    border-radius: 9px;
}
.benefit > .anticon {
    font-size: 20px;
    color: #1677ff;
}
.benefit div {
    display: flex;
    flex-direction: column;
}
.benefit small {
    color: #8c8c8c;
}
.benefit b {
    font-size: 13px;
}
.admin-benefits {
    text-align: left;
    padding: 10px 12px;
    margin: 8px 0 12px;
    background: #f0f7ff;
    border: 1px solid #dbeafe;
    border-radius: 9px;
}
.admin-benefits-title {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 700;
    color: #1d4ed8;
    margin-bottom: 6px;
}
.admin-benefits-list {
    margin: 0;
    padding-left: 16px;
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 12.5px;
    color: #334155;
    line-height: 1.45;
}
.admin-benefits-list li {
    word-break: break-word;
}
.discount {
    margin: 5px 0 12px;
}
.price-card {
    border-radius: 14px;
    box-shadow: 0 2px 12px #0f172a0d;
}
.filters {
    margin-bottom: 5px;
}
.filters :deep(.ant-form-item) {
    margin-bottom: 12px;
}
.service {
    display: flex;
    align-items: center;
    gap: 10px;
    max-width: 340px;
}
.service > div { min-width: 0; }
.service-platform-image {
    display: inline-grid;
    width: 38px;
    height: 38px;
    flex: 0 0 38px;
    place-items: center;
    overflow: hidden;
    padding: 5px;
    border: 1px solid #e7ebf1;
    border-radius: 10px;
    background: #fff;
    color: #64748b;
    font-weight: 700;
}
.service-platform-image img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
    object-position: center;
}
.service b {
    display: inline;
    line-height: 1.4;
}
.service small {
    display: block;
    color: #8c8c8c;
    margin-top: 3px;
}
.price {
    font-weight: 700;
}
.desc {
    max-height: 260px;
    overflow: auto;
    white-space: pre-wrap;
}
.orange {
    color: #faad14;
}
.green {
    color: #22a447;
}
@media (max-width: 767px) {
    .levels-page {
        padding: 12px;
    }
    .page-head {
        align-items: flex-start;
    }
    .page-head h1 {
        font-size: 21px;
    }
    .page-head p {
        font-size: 13px;
    }
    .price-card :deep(.ant-card-body) {
        padding: 12px;
    }
}
</style>
