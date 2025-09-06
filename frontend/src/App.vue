<template>
  <div id="app">
    <!-- Chỉ hiển thị Header và Footer khi không phải trang admin -->
    <Header v-if="!isAdminRoute"/>
    <router-view />
    <Footer v-if="!isAdminRoute"/>

    <a href="#top" class="go-top-btn" data-go-top v-if="!isAdminRoute">
      <ion-icon name="arrow-up-outline"></ion-icon>
    </a>
  </div>
</template>

<script setup>
import { computed, watch, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import Header from './components/Header.vue'
import Footer from './components/Footer.vue'

// Import Font Awesome cho user pages
// import '@fortawesome/fontawesome-free/css/all.min.css'

const route = useRoute()

// Kiểm tra xem có phải route admin không
const isAdminRoute = computed(() => {
  return route.path.startsWith('/admin')
})

// Import CSS style.css chỉ cho user pages
let styleLink = null

const loadUserCSS = () => {
  if (!isAdminRoute.value) {
    if (!styleLink) {
      styleLink = document.createElement('link')
      styleLink.rel = 'stylesheet'
      styleLink.href = '/src/assets/css/style.css'
      document.head.appendChild(styleLink)
    }
  } else {
    if (styleLink) {
      document.head.removeChild(styleLink)
      styleLink = null
    }
  }
}

// Theo dõi thay đổi route
watch(isAdminRoute, loadUserCSS)

// Load CSS khi component được mount
onMounted(() => {
  loadUserCSS()
})
</script>

