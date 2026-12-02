<template>
  <div class="not-found-container">
    <div class="content">
      <h1 class="error-code">404</h1>
      <h2>Không Tìm Thấy Trang</h2>
      <p>Xin lỗi, trang bạn đang tìm kiếm không tồn tại hoặc đã bị di chuyển.</p>
      <Link href="/" class="home-btn">Quay về Trang chủ</Link>
    </div>
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
</script>

<style scoped>
.not-found-container {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 100vh;
  padding: 24px;
  box-sizing: border-box;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  background-color: #f8f9fa;
  color: #343a40;
  text-align: center;
}

.content { width: 100%; max-width: 500px; padding: 20px; }
.error-code { margin: 0; color: #42b883; font-size: clamp(6rem, 18vw, 8rem); font-weight: 700; line-height: 1; }
h2 { margin: 10px 0 20px; font-size: 2rem; }
p { margin-bottom: 30px; color: #6c757d; font-size: 1.1rem; line-height: 1.6; }
.home-btn { display: inline-block; padding: 12px 24px; border-radius: 6px; background-color: #42b883; color: #fff; font-weight: 600; text-decoration: none; transition: background-color .2s ease, transform .2s ease; }
.home-btn:hover { background-color: #35495e; transform: translateY(-1px); }
</style>
