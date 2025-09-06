<template>
  <div class="navigation" :class="{ active: isActive }">
    <ul>
      <li>
        <router-link to="/admin">
          <span class="icon">
            <img src="/src/assets/images/logo_ngang.png" alt="F4 Store Shoes" style="width: 24px; height: 24px;">
          </span>
          <span class="title">F4 Store Shoes</span>
        </router-link>
      </li>

      <li>
        <router-link to="/admin" active-class="hovered">
          <span class="icon">
            <i class="bi bi-house"></i>
          </span>
          <span class="title">Dashboard</span>
        </router-link>
      </li>

      <li>
        <router-link to="/admin/customers" active-class="hovered">
          <span class="icon">
            <i class="bi bi-people"></i>
          </span>
          <span class="title">Quản lý Khách Hàng</span>
        </router-link>
      </li>

      <li>
        <router-link to="/admin/categories" active-class="hovered">
          <span class="icon">
            <i class="bi bi-grid"></i>
          </span>
          <span class="title">Quản lý Danh Mục</span>
        </router-link>
      </li>

      <li>
        <router-link to="/admin/brands" active-class="hovered">
          <span class="icon">
            <i class="bi bi-tags"></i>
          </span>
          <span class="title">Quản lý Thương Hiệu</span>
        </router-link>
      </li>


      <li>
        <router-link to="/admin/products" active-class="hovered">
          <span class="icon">
            <i class="bi bi-bag"></i>
          </span>
          <span class="title">Quản lý Sản Phẩm</span>
        </router-link>
      </li>

      <li>
        <router-link to="/admin/vouchers" active-class="hovered">
          <span class="icon">
            <i class="bi bi-gift"></i>
          </span>
          <span class="title">Quản lý Mã Giảm Giá</span>
        </router-link>
      </li>

      <li>
        <router-link to="/admin/comments" active-class="hovered">
          <span class="icon">
            <ion-icon name="chatbubbles-outline"></ion-icon>
          </span>
          <span class="title">Quản lý Bình Luận</span>
        </router-link>
      </li>

      <li>
        <router-link to="/admin/orders" active-class="hovered">
          <span class="icon">
            <i class="bi bi-box"></i>
          </span>
          <span class="title">Quản lý Đơn Hàng</span>
        </router-link>
      </li>

      <!-- <li>
        <router-link to="/admin/posts" active-class="hovered">
          <span class="icon">
            <ion-icon name="newspaper-outline"></ion-icon>
          </span>
          <span class="title">Quản lý Bài Viết</span>
        </router-link>
      </li>

      <li>
        <router-link to="/admin/settings" active-class="hovered">
          <span class="icon">
            <ion-icon name="settings-outline"></ion-icon>
          </span>
          <span class="title">Settings</span>
        </router-link>
      </li> -->

      <li>
        <a href="#" @click="showLogoutConfirm">
          <span class="icon">
            <i class="bi bi-box-arrow-right"></i>
          </span>
          <span class="title">Đăng Xuất</span>
        </a>
      </li>
    </ul>
  </div>

  <!-- Logout Confirmation Modal -->
  <div v-if="showLogoutModal" class="logout-modal-overlay" @click="closeLogoutModal">
    <div class="logout-modal-content" @click.stop>
      <div class="logout-modal-header">
        <div class="logout-modal-icon">
          <i class="bi bi-box-arrow-right"></i>
        </div>
        <h3>Xác nhận đăng xuất</h3>
      </div>
      
      <div class="logout-modal-body">
        <p>Bạn có chắc chắn muốn đăng xuất khỏi trang quản trị?</p>
        <p class="logout-modal-note">Bạn sẽ cần đăng nhập lại để truy cập hệ thống.</p>
      </div>
      
      <div class="logout-modal-footer">
        <button class="logout-btn-cancel" @click="closeLogoutModal">
          <i class="bi bi-x"></i>
          Hủy bỏ
        </button>
        <button class="logout-btn-confirm" @click="confirmLogout">
          <i class="bi bi-box-arrow-right"></i>
          Đăng xuất
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/auth'

defineProps({
  isActive: {
    type: Boolean,
    default: false
  }
})

const router = useRouter()
const authStore = useAuthStore()
const showLogoutModal = ref(false)

const showLogoutConfirm = () => {
  showLogoutModal.value = true
}

const closeLogoutModal = () => {
  showLogoutModal.value = false
}

const confirmLogout = async () => {
  try {
    closeLogoutModal()
    await authStore.logout()
    
    // Hiển thị thông báo thành công
    showToast('success', 'Đăng xuất thành công', 'Bạn đã đăng xuất khỏi hệ thống admin')
    
    // Chuyển hướng về trang đăng nhập admin
    setTimeout(() => {
      router.push('/admin/login')
    }, 1000)
    
  } catch (error) {
    console.error('Logout error:', error)
    showToast('error', 'Lỗi đăng xuất', 'Có lỗi xảy ra khi đăng xuất. Vui lòng thử lại')
  }
}

// Toast system
const showToast = (type, title, message, duration = 3000) => {
  // Tạo toast element
  const toast = document.createElement('div')
  toast.className = `toast-message toast-${type} show`
  toast.innerHTML = `
    <i class="bi bi-${getToastIcon(type)}"></i>
    <div class="toast-content">
      <div class="toast-title">${title}</div>
      <div class="toast-description">${message}</div>
    </div>
    <div class="toast-progress"></div>
    <button class="toast-close" onclick="this.parentElement.remove()">
      <i class="bi bi-x"></i>
    </button>
  `
  
  // Thêm vào body
  document.body.appendChild(toast)
  
  // Tự động xóa sau thời gian
  setTimeout(() => {
    if (toast.parentElement) {
      toast.classList.add('hide')
      setTimeout(() => {
        if (toast.parentElement) {
          toast.remove()
        }
      }, 300)
    }
  }, duration)
}

const getToastIcon = (type) => {
  const icons = {
    success: 'check-circle-fill',
    error: 'exclamation-circle-fill',
    warning: 'exclamation-triangle-fill',
    info: 'info-circle-fill'
  }
  return icons[type] || 'info-circle-fill'
}
</script>
