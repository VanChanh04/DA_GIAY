<template>
  <div class="admin-page">
    <div class="admin-container" :class="{ active: sidebarActive }">
      <AdminSidebar :is-active="sidebarActive" />
              <div class="main" :class="{ active: sidebarActive }">
          <div class="admin-content">
            <router-view />
          </div>
        </div>
    </div>
  </div>
  
</template>

<script setup>
import { ref } from 'vue'
import AdminSidebar from '../components/admin/AdminSidebar.vue'

const sidebarActive = ref(false)

const toggleSidebar = () => {
  sidebarActive.value = !sidebarActive.value
}
</script>

<style src="../assets/css/admin.css"></style>
<style src="../assets/css/admin-pages.css"></style>

