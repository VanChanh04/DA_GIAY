<template>
  <section class="auth-section section">
    <div class="container">
      <div class="auth-container">
        <div class="auth-form-container">
          <h2 class="auth-title">Đăng Nhập / Đăng Ký</h2>
          <div class="auth-tabs">
            <button class="auth-tab-btn" :class="{ active: activeTab === 'login' }" @click="switchTab('login')">Đăng
              Nhập</button>
            <button class="auth-tab-btn" :class="{ active: activeTab === 'register' }"
              @click="switchTab('register')">Đăng Ký</button>
          </div>
          <form class="auth-form" :class="{ active: activeTab === 'login' }" id="login-form" @submit.prevent="login">
            <div class="form-group">
              <label class="form-label">Email</label>
              <input type="email" class="form-input" v-model="loginForm.email" placeholder="Nhập email của bạn"
                required>
            </div>
            <div class="form-group">
              <label class="form-label">Mật khẩu</label>
              <input type="password" class="form-input" v-model="loginForm.password" placeholder="Nhập mật khẩu"
                required>
            </div>
            <button type="submit" class="btn form-submit">Đăng Nhập</button>
            <router-link to="/forgot" class="form-link">Quên mật khẩu?</router-link>
          </form>
          <form class="auth-form" :class="{ active: activeTab === 'register' }" id="register-form"
            @submit.prevent="register">
            <div class="form-group">
              <label class="form-label">Họ và tên</label>
              <input type="text" class="form-input" v-model="registerForm.full_name" placeholder="Nhập họ và tên"
                required>
            </div>
            <div class="form-group">
              <label class="form-label">Email</label>
              <input type="email" class="form-input" v-model="registerForm.email" placeholder="Nhập email của bạn"
                required>
            </div>
            <div class="form-group">
              <label class="form-label">Mật khẩu</label>
              <input type="password" class="form-input" v-model="registerForm.password" placeholder="Nhập mật khẩu"
                required>
            </div>
            <div class="form-group">
              <label class="form-label">Xác nhận mật khẩu</label>
              <input type="password" class="form-input" v-model="registerForm.password_confirm"
                placeholder="Xác nhận mật khẩu" required>
            </div>
            <button type="submit" class="btn form-submit">Đăng Ký</button>
          </form>
        </div>
        <div class="auth-image"></div>
      </div>
    </div>
  </section>
  <div id="toast" v-if="toastMessage" v-html="toastContent"></div>
</template>



<script setup>
import { ref, reactive } from 'vue';
import axios from 'axios';
import { useRouter } from 'vue-router';

const router = useRouter();
const toastMessage = ref(false);
const toastContent = ref("");
const activeTab = ref('login');
const isLoading = ref(false);

const registerForm = reactive({
  full_name: "",
  email: "",
  password: "",
  password_confirm: "",
});

const loginForm = reactive({
  email: "",
  password: "",
});

// Setup axios defaults
const api = axios.create({
  baseURL: 'http://127.0.0.1:8000/api',
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json'
  }
});

// Add token to requests if available
api.interceptors.request.use(config => {
  const token = localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

const showToast = (type, icon, title, message) => {
  toastContent.value = `
    <div class="toast toast--${type}">
      <div class="toast__icon">
        <i class="${icon}"></i>
      </div>
      <div class="toast__body">
        <h3 class="toast__title">${title}</h3>
        <p class="toast__msg">${message}</p>
      </div>
      <div class="toast__close" onclick="this.parentElement.remove()">
        <i class="fa-solid fa-circle-xmark"></i>
      </div>
    </div>
  `;
  toastMessage.value = true;
  
  // Auto hide toast after 5 seconds
  setTimeout(() => {
    toastMessage.value = false;
  }, 5000);
}

const login = async () => {
  if (isLoading.value) return;
  
  // Basic validation
  if (!loginForm.email || !loginForm.password) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Vui lòng nhập đầy đủ email và mật khẩu');
    return;
  }

  isLoading.value = true;
  
  try {
    const response = await api.post('/login', {
      email: loginForm.email,
      password: loginForm.password
    });

    if (response.data.status) {
      // Lưu user info và token
      localStorage.setItem('user', JSON.stringify(response.data.user));
      localStorage.setItem('auth_token', response.data.token);
      
      showToast('success', 'fa-solid fa-check-circle', 'Thành công', response.data.message || 'Đăng nhập thành công');
      
      // Clear form
      loginForm.email = '';
      loginForm.password = '';
      
      setTimeout(() => {
        window.dispatchEvent(new Event('user-login'));
        toastMessage.value = false;
        router.push('/');
      }, 2000);
    } else {
      showToast('error', 'fas fa-exclamation-circle', 'Thất bại', response.data.message || 'Đăng nhập thất bại');
    }
  } catch (error) {
    console.error('Login error:', error);
    
    if (error.response?.status === 422) {
      // Validation errors
      const errors = error.response.data.errors;
      if (errors) {
        for (const field in errors) {
          showToast('error', 'fas fa-exclamation-circle', 'Lỗi xác thực', errors[field][0]);
          break; // Show only first error
        }
      }
    } else if (error.response?.status === 401) {
      // Authentication failed
      showToast('error', 'fas fa-exclamation-circle', 'Thất bại', 'Email hoặc mật khẩu không chính xác');
    } else if (error.response?.status === 403) {
      // Account locked
      showToast('error', 'fas fa-lock', 'Tài khoản bị khóa', error.response.data.message || 'Tài khoản đã bị khóa');
    } else if (error.response?.data?.message) {
      // Server error with message
      showToast('error', 'fas fa-exclamation-circle', 'Lỗi', error.response.data.message);
    } else {
      // Network or other errors
      showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Không thể kết nối đến server. Vui lòng thử lại.');
    }
  } finally {
    isLoading.value = false;
  }
}

const register = async () => {
  if (isLoading.value) return;
  
  // Basic validation
  if (!registerForm.full_name || !registerForm.email || !registerForm.password || !registerForm.password_confirm) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Vui lòng điền đầy đủ thông tin');
    return;
  }
  
  if (registerForm.password !== registerForm.password_confirm) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Mật khẩu xác nhận không khớp');
    return;
  }

  isLoading.value = true;
  
  try {
    const response = await api.post('/register', {
      name_user: registerForm.full_name,
      email: registerForm.email,
      password: registerForm.password,
      password_confirmation: registerForm.password_confirm
    });

    if (response.data.status) {
      showToast('success', 'fa-solid fa-check-circle', 'Thành công', response.data.message || 'Đăng ký thành công');
      
      // Clear form
      registerForm.full_name = '';
      registerForm.email = '';
      registerForm.password = '';
      registerForm.password_confirm = '';
      
      setTimeout(() => {
        toastMessage.value = false;
        // Switch to login tab
        activeTab.value = 'login';
      }, 2000);
    } else {
      showToast('error', 'fas fa-exclamation-circle', 'Thất bại', response.data.message || 'Đăng ký thất bại');
    }
  } catch (error) {
    console.error('Register error:', error);
    
    if (error.response?.status === 422) {
      // Validation errors
      const errors = error.response.data.errors;
      if (errors) {
        // Get first error message
        const firstErrorKey = Object.keys(errors)[0];
        const firstError = errors[firstErrorKey][0];
        showToast('error', 'fas fa-exclamation-circle', 'Lỗi xác thực', firstError);
      }
    } else if (error.response?.data?.message) {
      // Server error with message
      showToast('error', 'fas fa-exclamation-circle', 'Lỗi', error.response.data.message);
    } else {
      // Network or other errors
      showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Không thể kết nối đến server. Vui lòng thử lại.');
    }
  } finally {
    isLoading.value = false;
  }
}

const switchTab = (tab) => {
  activeTab.value = tab;
  // Clear forms when switching tabs
  if (tab === 'login') {
    registerForm.full_name = '';
    registerForm.email = '';
    registerForm.password = '';
    registerForm.password_confirm = '';
  } else {
    loginForm.email = '';
    loginForm.password = '';
  }
}

// Utility function to validate email format
const isValidEmail = (email) => {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return emailRegex.test(email);
}

// Real-time validation (optional)
const validateForm = (formType) => {
  if (formType === 'login') {
    return loginForm.email && loginForm.password && isValidEmail(loginForm.email);
  } else {
    return registerForm.full_name && 
           registerForm.email && 
           registerForm.password && 
           registerForm.password_confirm &&
           isValidEmail(registerForm.email) &&
           registerForm.password === registerForm.password_confirm &&
           registerForm.password.length >= 6;
  }
}
</script>

<style scoped>
.auth-section {
  padding: 60px 0;
  background-color: #f5f5f5;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 15px;
}

.auth-container {
  display: flex;
  background: white;
  border-radius: 12px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
  overflow: hidden;
  max-width: 900px;
  margin: 0 auto;
}

.auth-form-container {
  flex: 1;
  padding: 40px;
}

.auth-image {
  flex: 1;
  background: url('./src/assets/images/female-hello.png') center/cover no-repeat;
  min-height: 400px;
}

.auth-title {
  font-size: 28px;
  font-weight: 600;
  text-align: center;
  margin-bottom: 20px;
  color: rgb(255, 110, 97);
}

.auth-tabs {
  display: flex;
  border-bottom: 2px solid #ddd;
  margin-bottom: 30px;
}

.auth-tab-btn {
  flex: 1;
  padding: 15px;
  background: none;
  border: none;
  font-size: 16px;
  font-weight: 500;
  color: #666;
  cursor: pointer;
  transition: color 0.3s ease;
}

.auth-tab-btn.active {
  color: rgb(255, 110, 97);
  border-bottom: 2px solid rgb(255, 110, 97);
}

.auth-form {
  display: none;
}

.auth-form.active {
  display: block;
}

.form-group {
  margin-bottom: 20px;
}

.form-label {
  display: block;
  font-size: 14px;
  font-weight: 500;
  color: rgb(255, 110, 97);
  margin-bottom: 8px;
}

.form-input {
  width: 100%;
  padding: 12px;
  border: 1px solid #ddd;
  border-radius: 6px;
  font-size: 16px;
  transition: border-color 0.3s ease;
}

.form-input:focus {
  outline: none;
  border-color: rgb(255, 110, 97);
}

.form-submit {
  width: 100%;
  padding: 14px;
  background: rgb(255, 110, 97);
  color: white;
  border: 1px solid transparent;
  border-radius: 6px;
  font-size: 16px;
  font-weight: 500;
  cursor: pointer;
  transition: background 0.3s ease, color 0.3s ease, border 0.3s ease;
  display: flex;
  justify-content: center;
  align-items: center;
}

.form-submit:hover {
  color: rgb(255, 110, 97);
  background: none;
  border: 1px solid rgb(255, 110, 97);
}

.form-link {
  display: block;
  text-align: center;
  margin-top: 15px;
  color: rgb(255, 110, 97);
  font-size: 14px;
  text-decoration: none;
}

.form-link:hover {
  text-decoration: underline;
}



/* Responsive */
@media (max-width: 768px) {
  .auth-container {
    flex-direction: column;
  }

  .auth-image {
    display: none;
  }

  .auth-form-container {
    padding: 20px;
  }

  .auth-title {
    font-size: 24px;
  }
}
</style>