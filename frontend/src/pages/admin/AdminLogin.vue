<template>
  <div class="login-page">
    <!-- Toast Messages -->
    <div v-for="toast in toasts" :key="toast.id" 
         class="toast-message" 
         :class="[toast.type, { show: toast.show, hide: toast.hide }]">
      <i :class="toast.icon"></i>
      <div class="toast-content">
        <div class="toast-title">{{ toast.title }}</div>
        <div class="toast-description">{{ toast.message }}</div>
      </div>
      <div class="toast-progress"></div>
      <button class="toast-close" @click="removeToast(toast.id)">
        <i class="bi bi-x"></i>
      </button>
    </div>

    <div class="login-container">
      <div class="login-card">
        <!-- Header -->
        <div class="login-header">
          <div class="logo">
            <i class="bi bi-shield-lock-fill"></i>
          </div>
          <h1>Đăng Nhập Admin</h1>
          <p>Vui lòng đăng nhập để truy cập hệ thống quản lý</p>
        </div>

        <!-- Form -->
        <form @submit.prevent="handleLogin" class="login-form">
          <div class="form-group">
            <label for="email">Email</label>
            <div class="input-wrapper">
              <i class="bi bi-envelope-fill input-icon"></i>
              <input 
                id="email"
                v-model="form.email" 
                type="email" 
                placeholder="admin@example.com"
                :class="{ 'error': errors.email }"
                :disabled="currentIsLoading"
                required 
              />
            </div>
            <span v-if="errors.email" class="error-message">{{ errors.email }}</span>
          </div>

          <div class="form-group">
            <label for="password">Mật khẩu</label>
            <div class="input-wrapper">
              <i class="bi bi-lock-fill input-icon"></i>
              <input 
                id="password"
                v-model="form.password" 
                :type="showPassword ? 'text' : 'password'"
                placeholder="Nhập mật khẩu"
                :class="{ 'error': errors.password }"
                :disabled="currentIsLoading"
                required 
              />
              <button 
                type="button" 
                class="password-toggle" 
                @click="togglePassword"
                :disabled="currentIsLoading"
              >
                <i :class="showPassword ? 'bi bi-eye-slash-fill' : 'bi bi-eye-fill'"></i>
              </button>
            </div>
            <span v-if="errors.password" class="error-message">{{ errors.password }}</span>
          </div>

          <div class="form-group">
            <label class="checkbox-wrapper">
              <input 
                type="checkbox" 
                v-model="form.remember"
                :disabled="currentIsLoading"
              />
              <span class="checkmark"></span>
              Ghi nhớ đăng nhập
            </label>
          </div>

          <button 
            type="submit" 
            class="login-btn"
            :disabled="currentIsLoading || !form.email || !form.password"
          >
            <span v-if="currentIsLoading" class="loading">
              <i class="bi bi-arrow-repeat"></i>
              Đang đăng nhập...
            </span>
            <span v-else>
              <i class="bi bi-box-arrow-in-right"></i>
              Đăng Nhập
            </span>
          </button>
        </form>

        <!-- Demo Credentials -->
        <div class="demo-section">
          <h3>Thông tin demo:</h3>
          <div class="demo-credentials">
            <div class="demo-item">
              <strong>Email:</strong> admin@example.com
            </div>
            <div class="demo-item">
              <strong>Mật khẩu:</strong> admin123456
            </div>
          </div>
          <button 
            type="button" 
            class="fill-demo-btn"
            @click="fillDemoCredentials"
            :disabled="currentIsLoading"
          >
            <i class="bi bi-magic"></i>
            Điền thông tin demo
          </button>
        </div>

        <!-- Footer -->
        <div class="login-footer">
          <p>&copy; 2025 Admin Panel. Tất cả quyền được bảo lưu.</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../../stores/auth'

export default {
  name: 'AdminLogin',
  setup() {
    const router = useRouter()
    const route = useRoute()
    
    // Initialize auth store with error handling
    let authStore = null
    try {
      authStore = useAuthStore()
    } catch (error) {
      console.error('Error initializing auth store:', error)
    }
    
    // Reactive data
    const form = reactive({
      email: '',
      password: '',
      remember: false
    })
    
    const errors = ref({})
    const showPassword = ref(false)
    const isLoading = ref(false) // Local loading state as fallback
    
    // Toast system
    const toasts = ref([])
    let toastId = 0

    // Toast functions
    const showToast = (type, title, message, duration = 5000) => {
      const toast = {
        id: toastId++,
        type: `toast-${type}`,
        icon: getToastIcon(type),
        title,
        message,
        show: false,
        hide: false
      }
      
      toasts.value.push(toast)
      
      setTimeout(() => {
        toast.show = true
      }, 100)
      
      setTimeout(() => {
        removeToast(toast.id)
      }, duration)
    }

    const getToastIcon = (type) => {
      const icons = {
        success: 'bi bi-check-circle-fill',
        error: 'bi bi-exclamation-circle-fill',
        warning: 'bi bi-exclamation-triangle-fill',
        info: 'bi bi-info-circle-fill'
      }
      return icons[type] || 'bi bi-info-circle-fill'
    }

    const removeToast = (id) => {
      const index = toasts.value.findIndex(toast => toast.id === id)
      if (index > -1) {
        toasts.value[index].hide = true
        setTimeout(() => {
          toasts.value.splice(index, 1)
        }, 300)
      }
    }

    // Form validation
    const validateForm = () => {
      errors.value = {}
      
      if (!form.email) {
        errors.value.email = 'Email là bắt buộc'
      } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)) {
        errors.value.email = 'Email không đúng định dạng'
      }
      
      if (!form.password) {
        errors.value.password = 'Mật khẩu là bắt buộc'
      } else if (form.password.length < 6) {
        errors.value.password = 'Mật khẩu phải có ít nhất 6 ký tự'
      }
      
      return Object.keys(errors.value).length === 0
    }

    // Login function
    const handleLogin = async () => {
      if (!authStore) {
        showToast('error', 'Lỗi hệ thống', 'Không thể khởi tạo auth store')
        return
      }

      if (!validateForm()) {
        showToast('error', 'Lỗi xác thực', 'Vui lòng kiểm tra lại thông tin đăng nhập')
        return
      }

      try {
        errors.value = {}
        isLoading.value = true
        
        const result = await authStore.login({
          email: form.email,
          password: form.password,
          remember: form.remember
        })

        if (result.success) {
          // Check if user is admin
          if (!authStore.isAdmin) {
            showToast('error', 'Truy cập bị từ chối', 'Chỉ có admin mới được phép truy cập hệ thống này')
            await authStore.logout()
            return
          }

          showToast('success', 'Đăng nhập thành công', `Chào mừng ${result.data.user.name || result.data.user.email}!`)
          
          // Redirect to intended page or dashboard
          const redirectPath = route.query.redirect || '/admin'
          setTimeout(() => {
            router.push(redirectPath)
          }, 1000)

        } else {
          showToast('error', 'Đăng nhập thất bại', result.message)
        }

      } catch (error) {
        console.error('Login error:', error)
        showToast('error', 'Lỗi kết nối', 'Không thể kết nối đến server. Vui lòng thử lại sau')
      } finally {
        isLoading.value = false
      }
    }

    // Utility functions
    const togglePassword = () => {
      showPassword.value = !showPassword.value
    }

    const fillDemoCredentials = () => {
      form.email = 'admin@example.com'
      form.password = 'admin123456'
      showToast('info', 'Đã điền thông tin demo', 'Bạn có thể đăng nhập ngay bây giờ')
    }

    // Computed for loading state
    const currentIsLoading = computed(() => {
      return authStore?.isLoading || isLoading.value
    })

    // Lifecycle
    onMounted(async () => {
      if (authStore) {
        try {
          // Initialize auth store quietly
          await authStore.init()
          
          // If already authenticated and is admin, redirect
          if (authStore.isAuthenticated && authStore.isAdmin) {
            const redirectPath = route.query.redirect || '/admin'
            router.push(redirectPath)
            return
          }
        } catch (error) {
          console.error('Auth init error:', error)
        }
      }
      
      showToast('info', 'Chào mừng!', 'Vui lòng đăng nhập để tiếp tục')
    })

    return {
      // Data
      form,
      errors,
      showPassword,
      toasts,
      authStore,
      currentIsLoading,

      // Methods
      handleLogin,
      togglePassword,
      fillDemoCredentials,
      removeToast
    }
  }
}
</script>

<style scoped>
/* Copy toàn bộ CSS từ component Login trước đó */
.login-page {
  min-height: 100vh;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  position: relative;
  overflow: hidden;
}

.login-page::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.1'%3E%3Ccircle cx='30' cy='30' r='2'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;
  pointer-events: none;
}

.login-container {
  width: 100%;
  max-width: 450px;
  position: relative;
  z-index: 1;
}

.login-card {
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(20px);
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 24px;
  box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
  overflow: hidden;
  animation: slideIn 0.6s ease-out;
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateY(-30px) scale(0.9);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.login-header {
  background: linear-gradient(135deg, #ff7900 0%, #e67021 100%);
  padding: 40px 32px;
  text-align: center;
  color: white;
  position: relative;
}

.login-header::after {
  content: '';
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  height: 20px;
  background: linear-gradient(135deg, #ff7900 0%, #e67021 100%);
  border-radius: 50% 50% 0 0 / 100% 100% 0 0;
}

.logo {
  width: 80px;
  height: 80px;
  margin: 0 auto 20px;
  background: rgba(255, 255, 255, 0.15);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 36px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
}

.login-header h1 {
  margin: 0 0 8px;
  font-size: 28px;
  font-weight: 700;
  text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.login-header p {
  margin: 0;
  font-size: 16px;
  opacity: 0.9;
  font-weight: 400;
}

.login-form {
  padding: 40px 32px 32px;
}

.form-group {
  margin-bottom: 24px;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  font-weight: 600;
  color: #333;
  font-size: 14px;
}

.input-wrapper {
  position: relative;
}

.input-wrapper input {
  width: 100%;
  padding: 16px 20px 16px 50px;
  border: 2px solid rgba(0, 0, 0, 0.1);
  border-radius: 12px;
  font-size: 16px;
  background: rgba(255, 255, 255, 0.8);
  backdrop-filter: blur(10px);
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  box-sizing: border-box;
}

.input-wrapper input:focus {
  outline: none;
  border-color: #ff7900;
  background: rgba(255, 255, 255, 0.95);
  box-shadow: 0 0 0 3px rgba(255, 121, 0, 0.1);
  transform: translateY(-1px);
}

.input-wrapper input.error {
  border-color: #dc3545;
  background: rgba(220, 53, 69, 0.05);
}

.input-wrapper input:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  background: rgba(248, 249, 250, 0.8);
}

.input-icon {
  position: absolute;
  left: 18px;
  top: 50%;
  transform: translateY(-50%);
  color: #666;
  font-size: 18px;
  pointer-events: none;
  z-index: 2;
}

.password-toggle {
  position: absolute;
  right: 16px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: #666;
  cursor: pointer;
  font-size: 18px;
  padding: 4px;
  border-radius: 50%;
  transition: all 0.3s ease;
  z-index: 2;
}

.password-toggle:hover {
  color: #ff7900;
  background: rgba(255, 121, 0, 0.1);
}

.password-toggle:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.error-message {
  color: #dc3545;
  font-size: 13px;
  margin-top: 4px;
  display: block;
  font-weight: 500;
}

.checkbox-wrapper {
  display: flex;
  align-items: center;
  cursor: pointer;
  user-select: none;
  font-size: 14px;
  color: #555;
}

.checkbox-wrapper input[type="checkbox"] {
  display: none;
}

.checkmark {
  width: 20px;
  height: 20px;
  border: 2px solid rgba(0, 0, 0, 0.2);
  border-radius: 4px;
  margin-right: 12px;
  position: relative;
  transition: all 0.3s ease;
  flex-shrink: 0;
}

.checkbox-wrapper input[type="checkbox"]:checked + .checkmark {
  background: #ff7900;
  border-color: #ff7900;
}

.checkbox-wrapper input[type="checkbox"]:checked + .checkmark::after {
  content: '';
  position: absolute;
  left: 6px;
  top: 2px;
  width: 6px;
  height: 10px;
  border: solid white;
  border-width: 0 2px 2px 0;
  transform: rotate(45deg);
}

.login-btn {
  width: 100%;
  padding: 16px 24px;
  background: linear-gradient(135deg, #ff7900 0%, #e67021 100%);
  color: white;
  border: none;
  border-radius: 12px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  box-shadow: 0 4px 16px rgba(255, 121, 0, 0.3);
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.login-btn:hover:not(:disabled) {
  background: linear-gradient(135deg, #e67021 0%, #cc5a1a 100%);
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(255, 121, 0, 0.4);
}

.login-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

.loading i {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.demo-section {
  background: rgba(248, 249, 250, 0.8);
  margin: 0 32px 32px;
  padding: 24px;
  border-radius: 12px;
  border: 1px solid rgba(0, 0, 0, 0.05);
}

.demo-section h3 {
  margin: 0 0 16px;
  font-size: 16px;
  color: #333;
  font-weight: 600;
}

.demo-credentials {
  margin-bottom: 16px;
}

.demo-item {
  margin-bottom: 8px;
  font-size: 14px;
  color: #555;
}

.demo-item strong {
  color: #333;
  margin-right: 8px;
}

.fill-demo-btn {
  width: 100%;
  padding: 12px 16px;
  background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
  color: white;
  border: none;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.fill-demo-btn:hover:not(:disabled) {
  background: linear-gradient(135deg, #138496 0%, #0f6674 100%);
  transform: translateY(-1px);
}

.fill-demo-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.login-footer {
  padding: 20px 32px;
  text-align: center;
  border-top: 1px solid rgba(0, 0, 0, 0.05);
  background: rgba(248, 249, 250, 0.5);
}

.login-footer p {
  margin: 0;
  font-size: 13px;
  color: #666;
}

/* Toast Styles */
.toast-message {
  position: fixed;
  top: 24px;
  right: 24px;
  max-width: 380px;
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 18px 24px;
  border-radius: 16px;
  font-size: 15px;
  font-weight: 500;
  color: white;
  background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
  box-shadow: 0 12px 32px rgba(0, 0, 0, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(10px);
  opacity: 0;
  transform: translateY(-30px) scale(0.95);
  transition: all 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
  z-index: 9999;
  pointer-events: none;
}

.toast-message.show {
  opacity: 1;
  transform: translateY(0) scale(1);
  pointer-events: auto;
}

.toast-message.hide {
  opacity: 0;
  transform: translateY(-20px) scale(0.9);
  transition: all 0.3s ease-in;
}

.toast-message i {
  font-size: 22px;
  margin-top: 2px;
  flex-shrink: 0;
}

.toast-content {
  flex: 1;
  line-height: 1.4;
}

.toast-title {
  font-weight: 600;
  font-size: 16px;
  margin-bottom: 4px;
}

.toast-description {
  font-size: 14px;
  opacity: 0.9;
  font-weight: 400;
}

.toast-close {
  position: absolute;
  top: 12px;
  right: 12px;
  width: 24px;
  height: 24px;
  border: none;
  background: rgba(255, 255, 255, 0.1);
  color: white;
  border-radius: 50%;
  cursor: pointer;
  font-size: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0.7;
  transition: all 0.3s ease;
}

.toast-close:hover {
  opacity: 1;
  background: rgba(255, 255, 255, 0.2);
}

.toast-progress {
  position: absolute;
  bottom: 0;
  left: 0;
  height: 3px;
  background: rgba(255, 255, 255, 0.3);
  border-radius: 0 0 16px 16px;
  transform-origin: left;
  animation: progress-bar 5s linear forwards;
}

@keyframes progress-bar {
  0% { transform: scaleX(1); }
  100% { transform: scaleX(0); }
}

.toast-success {
  background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
}

.toast-error {
  background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
}

.toast-warning {
  background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
}

.toast-info {
  background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
}

/* Mobile Responsive */
@media (max-width: 768px) {
  .login-page {
    padding: 16px;
  }
  
  .login-card {
    border-radius: 16px;
  }
  
  .login-header {
    padding: 32px 24px;
  }
  
  .login-header h1 {
    font-size: 24px;
  }
  
  .logo {
    width: 70px;
    height: 70px;
    font-size: 32px;
  }
  
  .login-form {
    padding: 32px 24px 24px;
  }
  
  .demo-section {
    margin: 0 24px 24px;
    padding: 20px;
  }
  
  .login-footer {
    padding: 16px 24px;
  }
  
  .toast-message {
    right: 16px;
    left: 16px;
    max-width: unset;
  }
}
</style>