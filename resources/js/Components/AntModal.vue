<script setup>
defineProps({
    open: Boolean,
    title: String,
    width: { type: String, default: "520px" },
});
defineEmits(["close"]);
</script>
<template>
    <Teleport to="body"
        ><Transition
            enter-active-class="tw:transition tw:duration-200"
            enter-from-class="tw:opacity-0"
            leave-active-class="tw:transition tw:duration-150"
            leave-to-class="tw:opacity-0"
            ><div
                v-if="open"
                class="tw:fixed tw:inset-0 tw:z-50 tw:grid tw:place-items-center tw:bg-black/45 tw:p-4"
                @mousedown.self="$emit('close')"
            >
                <div
                    class="tw:max-h-[90vh] tw:w-full tw:overflow-auto tw:rounded-lg tw:bg-white tw:shadow-2xl"
                    :style="{ maxWidth: width }"
                >
                    <div
                        class="tw:flex tw:h-14 tw:items-center tw:justify-between tw:border-b tw:border-slate-100 tw:px-5"
                    >
                        <strong>{{ title }}</strong
                        ><button
                            class="tw:grid tw:h-8 tw:w-8 tw:place-items-center tw:rounded tw:hover:bg-slate-100"
                            @click="$emit('close')"
                        >
                            <i class="ti ti-x" />
                        </button>
                    </div>
                    <div class="tw:p-5"><slot /></div>
                    <div
                        v-if="$slots.footer"
                        class="tw:flex tw:justify-end tw:gap-2 tw:border-t tw:border-slate-100 tw:px-5 tw:py-3"
                    >
                        <slot name="footer" />
                    </div>
                </div></div></Transition
    ></Teleport>
</template>
