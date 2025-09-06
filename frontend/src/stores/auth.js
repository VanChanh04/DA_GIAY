// stores/auth.js
import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import axios from 'axios'

export const useAuthStore = defineStore('auth', () => {
  // Initialize with null to avoid localStorage access during SSR
  const token = ref(null)
  const user = ref(null)
  const isLoading = ref(false)
  const isInitialized = ref(false)

  const isAuthenticated = computed(() => !!token.value)
  const isAdmin = computed(() => user.value && (user.value.role == 2 || user.value.role === 2 || user.value.roles == 2 || user.value.roles === '2'))

  // Create axios instance
  const api = axios.create({
    baseURL: 'http://localhost:8000/api',
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/json'
    }
  })

  // Request interceptor
  api.interceptors.request.use(config => {
    if (token.value) {
      config.headers.Authorization = `Bearer ${token.value}`
    }
    return config
  })

  // Response interceptor
  api.interceptors.response.use(
    response => response,
    error => {
      if (error.response?.status === 401) {
        logout()
      }
      return Promise.reject(error)
    }
  )

  const setAuth = (authData) => {
    token.value = authData.token
    user.value = authData.user
    
    // Only access localStorage/sessionStorage in browser environment
    if (typeof window !== 'undefined') {
      if (authData.remember) {
        localStorage.setItem('auth_token', authData.token)
        localStorage.setItem('user_info', JSON.stringify(authData.user))
        // Clear session storage if using localStorage
        sessionStorage.removeItem('auth_token')
        sessionStorage.removeItem('user_info')
      } else {
        sessionStorage.setItem('auth_token', authData.token)
        sessionStorage.setItem('user_info', JSON.stringify(authData.user))
        // Clear localStorage if using sessionStorage
        localStorage.removeItem('auth_token')
        localStorage.removeItem('user_info')
      }
    }
  }

  const login = async (credentials) => {
    try {
      isLoading.value = true
      const response = await api.post('/admin-login', credentials)
      
      // Handle new Laravel API response format
      if (response.data.success && response.data.data) {
        // New format: { success: true, data: { user: {...}, token: "..." } }
        const authData = {
          token: response.data.data.token,
          user: response.data.data.user,
          remember: credentials.remember
        }
        
        setAuth(authData)
        return { 
          success: true, 
          data: authData,
          message: response.data.message 
        }
      } else if (response.data.status && response.data.user) {
        // Old format: { status: true, user: {...}, token: "..." }
        const authData = {
          token: response.data.token || response.data.access_token || generateTempToken(),
          user: response.data.user,
          remember: credentials.remember
        }
        
        setAuth(authData)
        return { 
          success: true, 
          data: authData,
          message: response.data.message 
        }
      }
      
      return { 
        success: false, 
        message: response.data.message || 'Đăng nhập thất bại' 
      }
    } catch (error) {
      console.error('Login error:', error)
      
      // Handle different error response formats
      let errorMessage = 'Đăng nhập thất bại'
      
      if (error.response?.data?.message) {
        errorMessage = error.response.data.message
      } else if (error.response?.data?.error) {
        errorMessage = error.response.data.error
      } else if (error.message) {
        errorMessage = error.message
      }
      
      return { 
        success: false, 
        message: errorMessage
      }
    } finally {
      isLoading.value = false
    }
  }

  // Temporary token generator (fallback only)
  const generateTempToken = () => {
    return 'temp_' + Math.random().toString(36).substr(2, 9) + '_' + Date.now()
  }

  const logout = async () => {
    try {
      if (token.value && !token.value.startsWith('temp_')) {
        await api.post('/admin/logout')
      }
    } catch (error) {
      console.error('Logout error:', error)
    } finally {
      // Clear all auth data
      token.value = null
      user.value = null
      
      if (typeof window !== 'undefined') {
        localStorage.removeItem('auth_token')
        localStorage.removeItem('user_info')
        sessionStorage.removeItem('auth_token')
        sessionStorage.removeItem('user_info')
      }
    }
  }

  const loadUserFromStorage = () => {
    if (typeof window === 'undefined') return

    try {
      // Check localStorage first, then sessionStorage
      const storedToken = localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token')
      const storedUser = localStorage.getItem('user_info') || sessionStorage.getItem('user_info')
      
      if (storedToken && storedUser) {
        token.value = storedToken
        user.value = JSON.parse(storedUser)
      }
    } catch (error) {
      console.error('Error loading user from storage:', error)
      logout()
    }
  }

  const fetchCurrentUser = async () => {
    if (!token.value) {
      throw new Error('No authentication token')
    }

    try {
      const response = await api.get('/admin/me')
      
      // Handle different response formats
      let userData = null
      if (response.data.success && response.data.data) {
        userData = response.data.data
      } else if (response.data.status && response.data.user) {
        userData = response.data.user
      } else if (response.data.user) {
        userData = response.data.user
      } else {
        throw new Error('Invalid user data format')
      }
      
      user.value = userData
      
      // Update storage with fresh user data
      if (typeof window !== 'undefined') {
        const userInfo = JSON.stringify(userData)
        if (localStorage.getItem('auth_token')) {
          localStorage.setItem('user_info', userInfo)
        } else if (sessionStorage.getItem('auth_token')) {
          sessionStorage.setItem('user_info', userInfo)
        }
      }
      
      return userData
    } catch (error) {
      console.error('Error fetching current user:', error)
      logout()
      throw error
    }
  }

  const init = async () => {
    if (isInitialized.value) return
    
    try {
      // Load from storage first
      loadUserFromStorage()
      
      // If we have a token but no user, fetch user data
      if (token.value && !user.value) {
        await fetchCurrentUser()
      }
    } catch (error) {
      console.error('Auth initialization error:', error)
      // Don't throw error here, just log it
    } finally {
      isInitialized.value = true
    }
  }

  // Check if user has specific permission
  const hasPermission = (permission) => {
    if (!user.value) return false
    return user.value.permissions?.includes(permission) || isAdmin.value
  }

  // Refresh token functionality (if your API supports it)
  const refreshToken = async () => {
    try {
      const response = await api.post('/admin/refresh-token')
      if (response.data.success && response.data.token) {
        const newToken = response.data.token
        token.value = newToken
        
        // Update storage
        if (typeof window !== 'undefined') {
          if (localStorage.getItem('auth_token')) {
            localStorage.setItem('auth_token', newToken)
          } else if (sessionStorage.getItem('auth_token')) {
            sessionStorage.setItem('auth_token', newToken)
          }
        }
        
        return true
      }
      return false
    } catch (error) {
      console.error('Token refresh failed:', error)
      logout()
      return false
    }
  }

  return {
    // State
    token,
    user,
    isLoading,
    isInitialized,
    
    // Getters
    isAuthenticated,
    isAdmin,
    
    // API instance
    api,
    
    // Actions
    login,
    logout,
    setAuth,
    fetchCurrentUser,
    init,
    hasPermission,
    refreshToken
  }
})