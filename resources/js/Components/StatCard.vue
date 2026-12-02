<script setup>
defineProps({
    label: String,
    value: [String, Number],
    icon: String,
    color: { type: String, default: "blue" },
});
</script>
<template>
    <div class="ant-card tw:p-5">
        <div class="tw:flex tw:items-start tw:justify-between">
            <div>
                <div class="tw:text-sm tw:text-slate-500">{{ label }}</div>
                <div class="tw:mt-2 tw:text-2xl tw:font-semibold">
                    {{ value ?? "—" }}
                </div>
            </div>
            <div
                class="tw:grid tw:h-11 tw:w-11 tw:place-items-center tw:rounded-lg tw:bg-blue-50 tw:text-blue-600"
            >
                <i :class="['ti', icon, 'tw:text-xl']" />
            </div>
        </div>
    </div>
</template>
