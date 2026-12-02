<script setup>
import AppShell from '../../Layouts/AppShell.vue';
import Buy from './Buy.vue';
const props = defineProps({ siteName: String, routes: Object, proxies: Array });
</script>
<template><AppShell><Buy :site-name="props.siteName" :routes="props.routes" :proxies="props.proxies" /></AppShell></template>
