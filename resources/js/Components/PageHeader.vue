<script setup>
defineProps({ title: String, subtitle: String });
</script>
<template>
    <div
        class="tw:mb-6 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-3"
    >
        <div>
            <h1 class="tw:m-0 tw:text-2xl tw:font-semibold tw:text-slate-900">
                {{ title }}
            </h1>
            <p
                v-if="subtitle"
                class="tw:mt-1 tw:mb-0 tw:text-sm tw:text-slate-500"
            >
                {{ subtitle }}
            </p>
        </div>
        <div class="tw:flex tw:gap-2"><slot /></div>
    </div>
</template>
