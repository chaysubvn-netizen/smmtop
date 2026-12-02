<script setup>
const props = defineProps({
    type: { type: String, default: "info" },
    message: String,
    closable: Boolean,
});
const emit = defineEmits(["close"]);
const styles = {
    success: "tw:border-emerald-200 tw:bg-emerald-50 tw:text-emerald-800",
    error: "tw:border-red-200 tw:bg-red-50 tw:text-red-800",
    warning: "tw:border-amber-200 tw:bg-amber-50 tw:text-amber-800",
    info: "tw:border-blue-200 tw:bg-blue-50 tw:text-blue-800",
};
</script>
<template>
    <div
        :class="[
            'tw:flex tw:items-start tw:justify-between tw:gap-3 tw:rounded-lg tw:border tw:p-4 tw:text-sm',
            styles[type],
        ]"
    >
        <div>{{ message }}<slot /></div>
        <button v-if="closable" type="button" @click="emit('close')">
            <i class="ti ti-x" />
        </button>
    </div>
</template>
