<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppShell from '../../../Layouts/AppShell.vue';
import ProductOrderDetailModal from '../../../Components/ProductOrderDetailModal.vue';
import { i18n } from '../../../i18n';

const props = defineProps({
    order: {
        type: Object,
        default: () => ({}),
    },
});

const isEn = computed(() => i18n.global.locale.value === 'en');
const tr = (vi, en) => (isEn.value ? en : vi);

const goBack = () => {
    router.visit('/client/product-orders');
};
</script>

<template>
    <Head :title="tr(`Chi tiết đơn hàng #${order?.id}`, `Order Details #${order?.id}`)" />
    <AppShell>
        <main class="show-container">
            <ProductOrderDetailModal
                :order="order"
                :visible="true"
                :is-standalone="false"
                @close="goBack"
            />
        </main>
    </AppShell>
</template>

<style scoped>
.show-container {
    min-height: calc(100vh - 64px);
    background: #eef2f6;
    padding: 30px 16px;
    display: flex;
    align-items: center;
    justify-content: center;
}
</style>
