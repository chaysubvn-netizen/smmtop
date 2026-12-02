<script setup>
import AppShell from '../../Layouts/AppShell.vue';
import History from './History.vue';
const props = defineProps({ siteName: String, routes: Object });
</script>
<template><AppShell><History :site-name="props.siteName" :routes="props.routes" /></AppShell></template>
