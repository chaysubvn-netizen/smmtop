<script setup>
defineProps({
    columns: { type: Array, required: true },
    rows: { type: Array, default: () => [] },
    rowKey: { type: String, default: "id" },
    loading: Boolean,
});
</script>
<template>
    <div class="ant-table-wrap">
        <table class="ant-table">
            <thead>
                <tr>
                    <th
                        v-for="column in columns"
                        :key="column.key"
                        :class="column.class"
                    >
                        {{ column.label }}
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="loading">
                    <td
                        :colspan="columns.length"
                        class="tw:py-12! tw:text-center! tw:text-slate-400"
                    >
                        Đang tải dữ liệu...
                    </td>
                </tr>
                <tr v-else-if="!rows.length">
                    <td
                        :colspan="columns.length"
                        class="tw:py-12! tw:text-center! tw:text-slate-400"
                    >
                        <i
                            class="ti ti-database-off tw:mb-2 tw:block tw:text-3xl"
                        />Không có dữ liệu
                    </td>
                </tr>
                <tr
                    v-for="(row, index) in rows"
                    v-else
                    :key="row[rowKey] ?? index"
                    class="tw:hover:bg-slate-50"
                >
                    <td
                        v-for="column in columns"
                        :key="column.key"
                        :class="column.class"
                    >
                        <slot
                            :name="`cell-${column.key}`"
                            :row="row"
                            :value="row[column.key]"
                            >{{ row[column.key] ?? "—" }}</slot
                        >
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
