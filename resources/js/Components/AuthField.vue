<script setup>
import { ref } from "vue";
const props = defineProps({
    modelValue: [String, Number],
    label: String,
    type: { type: String, default: "text" },
    name: String,
    placeholder: String,
    error: [String, Array],
    autocomplete: String,
    required: Boolean,
});
defineEmits(["update:modelValue"]);
const show = ref(false);
</script>
<template>
    <label class="tw:block"
        ><span class="ant-label">{{ label }}</span>
        <div class="tw:relative">
            <input
                :value="modelValue"
                :type="
                    type === 'password' ? (show ? 'text' : 'password') : type
                "
                :name="name"
                :placeholder="placeholder"
                :autocomplete="autocomplete"
                :required="required"
                class="ant-input tw:pr-11"
                @input="$emit('update:modelValue', $event.target.value)"
            /><button
                v-if="type === 'password'"
                type="button"
                class="tw:absolute tw:inset-y-0 tw:right-0 tw:grid tw:w-11 tw:place-items-center tw:text-slate-400"
                @click="show = !show"
            >
                <i :class="['ti', show ? 'ti-eye-off' : 'ti-eye']" />
            </button>
        </div>
        <small v-if="error" class="tw:mt-1 tw:block tw:text-red-600">{{
            Array.isArray(error) ? error[0] : error
        }}</small></label
    >
</template>
