<script setup>
import { Head, router } from '@inertiajs/vue3'
import { reactive, ref } from 'vue'
import { message } from 'ant-design-vue'
import AppShell from '../../Layouts/AppShell.vue'

const props = defineProps({ config: Object, paypal: Object, cryptomus: Object, updateUrl: String })
const saving = ref(false)
const errors = reactive({})
const form = reactive({ ...props.config })
const paypal = reactive({ ...props.paypal, client_secret: '' })
const cryptomus = reactive({ ...props.cryptomus, api_key: '' })
const save = async () => {
  saving.value = true
  Object.keys(errors).forEach(k => delete errors[k])
  try {
    const { data } = await window.axios.post(props.updateUrl, {
      ...form,
      is_active: form.is_active ? 1 : 0,
      paypal: { ...paypal, enabled: paypal.enabled ? 1 : 0 },
      cryptomus: { ...cryptomus, enabled: cryptomus.enabled ? 1 : 0 },
    })
    message.success(data.message || 'Đã lưu cấu hình nạp tiền.')
    router.reload({ only: ['config', 'paypal', 'cryptomus'] })
  } catch (e) {
    Object.assign(errors, e.response?.data?.errors || {})
    message.error(e.response?.data?.message || 'Không thể lưu cấu hình.')
  } finally { saving.value = false }
}
</script>

<template>
  <Head title="Cấu hình nạp tiền - Admin" />
  <AppShell admin>
    <main class="page">
      <header class="head"><div><small>ADMIN / THANH TOÁN</small><h1>Cấu hình nạp tiền</h1><p>Quản lý các phương thức thanh toán tự động.</p></div><a-button type="primary" :loading="saving" @click="save">Lưu cấu hình</a-button></header>
      <div class="grid">
        <a-card title="Thiết lập chung" class="card">
          <a-form layout="vertical">
            <a-form-item label="Nội dung hóa đơn"><a-textarea v-model:value="form.invoice_content_template" :rows="3" /><div class="tokens"><a-tag>{random}</a-tag><span>Mã ngẫu nhiên</span><a-tag>{date}</a-tag><span>Ngày hiện tại</span><a-tag>{time}</a-tag><span>Thời gian hiện tại</span></div></a-form-item>
            <div class="cols"><a-form-item label="Hạn hóa đơn (phút)"><a-input-number v-model:value="form.invoice_expire_minutes" :min="1" class="full" /></a-form-item><a-form-item label="Nạp tối thiểu (VND)"><a-input-number v-model:value="form.min_amount" :min="1000" class="full" /></a-form-item><a-form-item label="Nạp tối đa (VND)"><a-input-number v-model:value="form.max_amount" :min="1000" class="full" /></a-form-item></div>
            <div class="switch"><a-switch v-model:checked="form.is_active" /><span><b>Bật hệ thống nạp tiền</b><small>Cho phép khách tạo hóa đơn mới.</small></span></div>
            <div class="preview"><small>XEM TRƯỚC NỘI DUNG</small><code>{{ String(form.invoice_content_template || '').replaceAll('{random}', '482913').replaceAll('{date}', '27/10/2026').replaceAll('{time}', '12:30:00') || 'Chưa nhập nội dung' }}</code><div><span><small>NẠP TỐI THIỂU</small><b>{{ Number(form.min_amount || 0).toLocaleString('vi-VN') }}₫</b></span><span><small>NẠP TỐI ĐA</small><b>{{ Number(form.max_amount || 0).toLocaleString('vi-VN') }}₫</b></span><span><small>HẠN HÓA ĐƠN</small><b>{{ form.invoice_expire_minutes || 0 }} phút</b></span></div></div>
          </a-form>
        </a-card>
        <a-card title="Cryptomus Crypto" class="card crypto">
          <a-alert type="info" show-icon message="Nạp tiền tự động bằng crypto qua Cryptomus." />
          <a-form layout="vertical" class="form-space">
            <div class="switch"><a-switch v-model:checked="cryptomus.enabled" /><span><b>Bật cổng Cryptomus</b><small>Khách sẽ được chuyển đến trang thanh toán Cryptomus.</small></span></div>
            <a-form-item label="Merchant ID"><a-input v-model:value="cryptomus.merchant_id" placeholder="Merchant UUID" /></a-form-item>
            <a-form-item label="API Key"><a-input-password v-model:value="cryptomus.api_key" :placeholder="cryptomus.has_key ? 'Đã lưu - để trống nếu không đổi' : 'Nhập API Key'" /></a-form-item>
            <div class="cols"><a-form-item label="Tỷ giá USD/VND"><a-input-number v-model:value="cryptomus.usd_vnd_rate" :min="1" class="full" /></a-form-item><a-form-item label="Tối thiểu (USD)"><a-input-number v-model:value="cryptomus.min_usd" :min="0.01" :step="0.01" class="full" /></a-form-item></div>
          </a-form>
        </a-card>
        <a-card title="PayPal Checkout" class="card">
          <div class="switch"><a-switch v-model:checked="paypal.enabled" /><span><b>Bật cổng PayPal</b><small>Thanh toán USD qua PayPal.</small></span></div>
          <a-form layout="vertical" class="form-space"><div class="cols"><a-form-item label="Môi trường"><a-select v-model:value="paypal.mode"><a-select-option value="sandbox">Sandbox</a-select-option><a-select-option value="live">Live</a-select-option></a-select></a-form-item><a-form-item label="Client ID"><a-input v-model:value="paypal.client_id" /></a-form-item></div><a-form-item label="Client Secret"><a-input-password v-model:value="paypal.client_secret" placeholder="Để trống nếu không đổi" /></a-form-item><div class="cols"><a-form-item label="Tỷ giá USD/VND"><a-input-number v-model:value="paypal.usd_vnd_rate" :min="1" class="full" /></a-form-item><a-form-item label="Tối thiểu (USD)"><a-input-number v-model:value="paypal.min_usd" :min="1" class="full" /></a-form-item></div></a-form>
        </a-card>
      </div>
    </main>
  </AppShell>
</template>

<style scoped>
.page{min-height:100vh;padding:28px;background:#f5f7fb}.head{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:20px}.head small{color:#1677ff;font-weight:700}.head h1{margin:5px 0;font-size:26px}.head p{margin:0;color:#8491a5}.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.card{border-radius:14px}.crypto{border:1px solid #b9d6ff}.cols{display:grid;grid-template-columns:1fr 1fr;gap:0 14px}.full{width:100%}.switch{display:flex;align-items:center;gap:12px;padding:13px;margin-bottom:18px;border:1px solid #e8edf3;border-radius:9px}.switch span{display:grid}.switch small{color:#8491a5;margin-top:3px}.form-space{margin-top:18px}.tokens{display:flex;align-items:center;flex-wrap:wrap;gap:6px;margin-top:8px;color:#8491a5;font-size:12px}.preview{margin-top:20px;padding:16px;border:1px dashed #bfd5f3;border-radius:12px;background:#f8fbff}.preview>small,.preview span small{display:block;color:#8491a5;font-size:10px;font-weight:700}.preview code{display:block;margin:8px 0 16px;padding:10px;border:1px solid #d9e6f7;border-radius:8px;background:#fff;color:#1677ff;overflow-wrap:anywhere}.preview>div{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.preview span{padding:10px;border-radius:8px;background:#fff;text-align:center}.preview span b{display:block;margin-top:4px;font-size:12px}@media(max-width:900px){.grid{grid-template-columns:1fr}}@media(max-width:560px){.page{padding:14px}.head{align-items:flex-start;flex-direction:column}.cols,.preview>div{grid-template-columns:1fr}}
</style>
