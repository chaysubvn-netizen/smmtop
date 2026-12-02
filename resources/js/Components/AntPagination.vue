<script setup>
import { computed } from "vue";
import { router } from "@inertiajs/vue3";
import { i18n } from "../i18n";
const props = defineProps({
    links: { type: Array, default: () => [] },
    from: Number,
    to: Number,
    total: Number,
    currentPage: Number,
    perPage: Number,
});
const current = computed(
    () =>
        props.currentPage ||
        Number(props.links.find((item) => item.active)?.label) ||
        1,
);
const pageSize = computed(
    () => props.perPage || Math.max(1, (props.to || 0) - (props.from || 0) + 1),
);
const go = (page) => {
    const exact = props.links.find((item) => Number(item.label) === page);
    let url = exact?.url;
    if (!url) {
        const target = new URL(window.location.href);
        target.searchParams.set("page", page);
        url = target.pathname + target.search;
    }
    router.visit(url, { preserveScroll: true, preserveState: true });
};
</script>
<template>
    <div class="ant-pagination-wrap">
        <span>{{ i18n.global.t('client.42cf4f8a70c6', { from: from || 0, to: to || 0, total: total || 0 }) }}</span><a-pagination
            :current="current"
            :page-size="pageSize"
            :total="total || 0"
            :show-size-changer="false"
            :show-less-items="true"
            responsive
            @change="go"
        />
    </div>
</template>
<style scoped>
.ant-pagination-wrap {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 18px 4px 4px;
    color: #64748b;
    font-size: 14px;
}
@media (max-width: 640px) {
    .ant-pagination-wrap {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>
