<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { ApiOutlined, CheckOutlined, CopyOutlined, KeyOutlined, MenuOutlined } from "@ant-design/icons-vue";

const props = defineProps({ apiUrl: String, apiKey: String, siteName: String, logoUrl: String, auth: Object, routes: Object });
const mobileOpen = ref(false);
const serviceType = ref("Default");
const copied = ref("");
const displayKey = computed(() => props.apiKey || "Please login to get api key");
const currencyUrl = computed(() => props.auth?.isAuthenticated ? (props.routes?.clientOrder || "/client/order") : props.routes?.login);

const sections = [
    { id: "services", title: "Services list", action: "services", params: [["key", "Your API Key"], ["action", "services"]], response: [{ service: 1, name: "Facebook Like", type: "Default", category: "Facebook", rate: "1", min: "50", max: "1000000", refill: true, cancel: true, description: "description for this service" }, { service: 2, name: "Tiktok Follower", type: "Default", category: "Tiktok", rate: "8", min: "10", max: "1500", refill: false, cancel: true, description: "description for this service" }] },
    { id: "add", title: "Add order", badge: "Default", action: "add", params: [["key", "Your API Key"], ["action", "add"], ["service", "Service ID"], ["link", "Link to page"]], response: { order: 12563 } },
    { id: "status", title: "Order status", action: "status", params: [["key", "Your API Key"], ["action", "status"], ["order", "Order ID"]], response: { charge: "0.5689", start_count: "1525", status: "Partial", remains: "569", currency: "USD" } },
    { id: "multiple-status", title: "Multiple orders status", action: "status", params: [["key", "Your API Key"], ["action", "status"], ["orders", "Order IDs (separated by a comma, up to 100 IDs)"]], response: { 25: { charge: "0.34", start_count: "4562", status: "Partial", remains: "1588", currency: "USD" }, 362: { error: "Incorrect order ID" }, 92: { charge: "1.52", start_count: "48", status: "In progress", remains: "15", currency: "USD" } } },
    { id: "cancel", title: "Create cancel", action: "cancel", params: [["key", "Your API Key"], ["action", "cancel"], ["orders", "Order IDs (separated by a comma, up to 100 IDs)"]], response: [{ order: 1, cancel: { error: "Incorrect order ID" } }, { order: 2, cancel: 1 }] },
    { id: "balance", title: "User balance", action: "balance", params: [["key", "Your API Key"], ["action", "balance"]], response: { balance: "50.1235", currency: "USD" } },
];
const phpCode = computed(() => `<?php

#services list
$post_data = ['action' => 'services'];

#add default order
$post_data = ['action' => 'add', 'link' => 'https://...', 'quantity' => 100, 'service' => 20];

#add custom comments order
$post_data = ['action' => 'add', 'link' => 'https://...', 'comments' => "msg1\\nmsg2\\nmsg3", 'service' => 15];

#add package order
$post_data = ['action' => 'add', 'link' => 'https://...', 'service' => 10];

#order status
$post_data = ['action' => 'status', 'order' => 120494];

#multi order status
$post_data = ['action' => 'status', 'orders' => '10293,10248,102394'];

#create cancel
$post_data = ['action' => 'cancel', 'orders' => '104983,139403,103893'];

#user balance
$post_data = ['action' => 'balance'];

$post_data['key'] = 'Your API Key';
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, '${props.apiUrl}');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
$result = curl_exec($ch);
curl_close($ch);
var_dump($result);

# GET is also supported: ${props.apiUrl}?key=YOUR_API_KEY&action=services
?>`);
const paramsFor = (item) => {
    if (item.id !== "add") return item.params;
    if (serviceType.value === "Default") return [...item.params, ["quantity", "Needed quantity"]];
    if (serviceType.value === "Custom Comments") return [...item.params, ["comments", "Comments list separated by \\r\\n or \\n"]];
    return item.params;
};
const json = (value) => JSON.stringify(value, null, 4);
const copy = async (value, id) => { await navigator.clipboard.writeText(value); copied.value = id; window.setTimeout(() => { if (copied.value === id) copied.value = ""; }, 1500); };
</script>

<template>
    <Head :title="`API Documentation - ${siteName}`" />
    <div class="api-page">
        <header class="nav-wrap">
            <nav class="nav shell">
                <Link href="/" class="brand"><img v-if="logoUrl" :src="logoUrl" :alt="siteName" /><b v-else>{{ siteName }}</b></Link>
                <div class="nav-links" :class="{ open: mobileOpen }"><Link href="/">Home</Link><a href="#services">Services</a><a href="#add">Add order</a><a href="#status">Status</a><a href="#php">PHP example</a></div>
                <div class="nav-actions"><Link :href="auth?.isAuthenticated ? (routes?.clientOrder || '/client/order') : routes?.login" class="sign-in">{{ auth?.isAuthenticated ? 'Dashboard' : 'Login' }}</Link><Link v-if="!auth?.isAuthenticated" :href="routes?.register" class="button">Register</Link><button class="menu" aria-label="Open menu" @click="mobileOpen = !mobileOpen"><MenuOutlined /></button></div>
            </nav>
        </header>

        <main class="docs shell">
            <section class="card api-details">
                <div class="card-body">
                    <h1 class="card-title"><ApiOutlined /> API DETAILS</h1>
                    <div class="info-grid">
                        <div><strong>API URL</strong><div class="value-row"><code>{{ apiUrl }}</code><button title="Copy API URL" @click="copy(apiUrl, 'url')"><CheckOutlined v-if="copied === 'url'" /><CopyOutlined v-else /></button></div></div>
                        <div><strong>API Key</strong><div class="value-row api-key" :class="{ guest: !apiKey }"><KeyOutlined /><code>{{ displayKey }}</code><button v-if="apiKey" title="Copy API Key" @click="copy(apiKey, 'key')"><CheckOutlined v-if="copied === 'key'" /><CopyOutlined v-else /></button></div></div>
                        <div><strong>HTTP Method</strong><code class="value">POST or GET</code></div>
                        <div><strong>Response format</strong><code class="value">JSON</code></div>
                    </div>
                    <Link :href="currencyUrl" class="currency-link">CLICK HERE TO CHANGE CURRENCY</Link>
                </div>
            </section>

            <section v-for="item in sections" :id="item.id" :key="item.id" class="card method-card">
                <div class="card-body">
                    <div class="title-row"><h2 class="card-title">{{ item.title }}</h2><span class="action-tag">action={{ item.action }}</span></div>
                    <select v-if="item.id === 'add'" v-model="serviceType" class="service-select" aria-label="Service type"><option>Default</option><option>Custom Comments</option><option>Package</option></select>
                    <div class="param-grid"><div v-for="param in paramsFor(item)" :key="param[0]" class="param"><strong>{{ param[0] }}</strong><code>{{ param[1] }}</code></div></div>
                    <div class="code-block"><div class="code-toolbar"><span>JSON response</span><button title="Copy JSON" @click="copy(json(item.response), item.id)"><CheckOutlined v-if="copied === item.id" /><CopyOutlined v-else /></button></div><pre><code>{{ json(item.response) }}</code></pre></div>
                </div>
            </section>

            <section id="php" class="card method-card">
                <div class="card-body"><div class="title-row"><h2 class="card-title">Example PHP Code</h2><span class="action-tag">PHP / cURL</span></div><div class="code-block"><div class="code-toolbar"><span>Complete example</span><button title="Copy PHP code" @click="copy(phpCode, 'php')"><CheckOutlined v-if="copied === 'php'" /><CopyOutlined v-else /></button></div><pre class="php-code"><code>{{ phpCode }}</code></pre></div></div>
            </section>
        </main>
        <footer><div class="shell"><b>{{ siteName }}</b><span>API v2 documentation</span></div></footer>
    </div>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Roboto+Mono:wght@400;500&display=swap');
*{box-sizing:border-box}.api-page{--primary:#4f46e5;--primary-hover:#4338ca;--bg:#f8fafc;--card:#fff;--text:#1e293b;--muted:#64748b;--border:#e2e8f0;--code:#0f172a;min-height:100vh;background:var(--bg);color:var(--text);font-family:Inter,system-ui,sans-serif;font-size:15px}.shell{width:min(1100px,calc(100% - 40px));margin:auto}.nav-wrap{position:sticky;top:0;z-index:50;border-top:3px solid var(--primary);border-bottom:1px solid var(--border);background:#fffffff2;backdrop-filter:blur(12px)}.nav{height:72px;display:flex;align-items:center;justify-content:space-between}.brand{display:flex;align-items:center;color:var(--text);text-decoration:none}.brand img{max-width:180px;max-height:44px;object-fit:contain}.nav-links{display:flex;align-items:center;gap:28px}.nav-links a,.sign-in{color:#334155;text-decoration:none;font-size:14px;font-weight:600}.nav-links a:hover,.sign-in:hover{color:var(--primary)}.nav-actions{display:flex;align-items:center;gap:16px}.button{display:inline-flex;height:40px;align-items:center;padding:0 18px;border-radius:7px;background:var(--primary);color:#fff;text-decoration:none;font-weight:600}.button:hover{background:var(--primary-hover);color:#fff}.menu{display:none;border:0;background:transparent;color:var(--text);font-size:21px}.docs{padding-top:30px;padding-bottom:60px}.card{margin-bottom:24px;border:1px solid var(--border);border-radius:8px;background:var(--card);box-shadow:0 4px 8px rgba(15,23,42,.035);scroll-margin-top:96px;transition:box-shadow .2s ease}.card:hover{box-shadow:0 10px 20px rgba(15,23,42,.06)}.card-body{padding:28px}.card-title{margin:0;color:var(--text);font-size:20px;font-weight:700;letter-spacing:0}.api-details .card-title{display:flex;align-items:center;gap:10px;padding-bottom:15px;border-bottom:2px solid var(--bg)}.info-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px 42px;padding:24px 0}.info-grid strong,.param strong{display:block;margin-bottom:7px;color:#334155;font-size:14px;font-weight:600}.value,.value-row,.param code{display:flex;width:max-content;max-width:100%;min-height:34px;align-items:center;padding:6px 12px;border:1px solid var(--border);border-radius:6px;background:#f1f5f9;color:#0f172a;font:13px 'Roboto Mono',monospace;overflow-wrap:anywhere}.value-row{justify-content:space-between;gap:12px}.value-row code{overflow-wrap:anywhere}.value-row button,.code-toolbar button{flex:0 0 auto;border:0;background:transparent;color:var(--primary);cursor:pointer;font-size:15px}.api-key.guest{color:#dc2626}.api-key.guest code{color:#dc2626}.currency-link{color:var(--primary);font-size:13px;font-weight:600;text-decoration:none}.currency-link:hover{text-decoration:underline}.title-row{display:flex;align-items:center;justify-content:space-between;gap:18px;margin-bottom:22px;padding-bottom:13px;border-bottom:2px solid var(--bg)}.action-tag{flex:0 0 auto;padding:6px 10px;border-radius:5px;background:#eef2ff;color:var(--primary);font:12px 'Roboto Mono',monospace}.service-select{width:250px;max-width:100%;height:42px;margin:0 0 22px;padding:0 13px;border:1px solid var(--border);border-radius:8px;background:#fff;color:var(--text);font-weight:500;outline:none}.service-select:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(79,70,229,.15)}.param-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px 42px;margin-bottom:22px}.param code{width:max-content}.code-block{overflow:hidden;border:1px solid #1e293b;border-radius:8px;background:var(--code);color:#e2e8f0}.code-toolbar{display:flex;height:43px;align-items:center;justify-content:space-between;padding:0 16px;border-bottom:1px solid #263449;color:#94a3b8;font-size:11px;font-weight:600;text-transform:uppercase}.code-toolbar button{color:#a5b4fc}.code-block pre{max-height:520px;margin:0;padding:20px;overflow:auto;color:#e2e8f0;font:12px/1.6 'Roboto Mono',monospace}.code-block .php-code{max-height:760px}footer{border-top:1px solid var(--border);background:#fff}footer .shell{display:flex;justify-content:space-between;padding:25px 0;color:var(--muted);font-size:13px}footer b{color:var(--text)}
@media(max-width:850px){.nav-links{display:none;position:absolute;top:72px;left:0;right:0;flex-direction:column;align-items:flex-start;padding:20px;background:#fff;border-bottom:1px solid var(--border)}.nav-links.open{display:flex}.menu{display:block}.info-grid,.param-grid{grid-template-columns:1fr}.info-grid{gap:20px}.param-grid{gap:18px}.card-body{padding:23px}}
@media(max-width:560px){.shell{width:min(100% - 24px,1100px)}.sign-in{display:none}.docs{padding-top:18px}.card{margin-bottom:16px}.card-body{padding:18px}.card-title{font-size:18px}.title-row{align-items:flex-start}.value-row,.value,.param code{width:100%}.code-block pre{padding:15px;font-size:11px}footer .shell{flex-direction:column;gap:7px}}
</style>