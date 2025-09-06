  <template>
    <div class="customers-page">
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

      <div v-if="showConfirmModal" class="modal-overlay" @click="closeModal">
        <div class="confirmation-modal" @click.stop>
          <div class="modal-header">
            <div class="modal-icon">
              <i :class="confirmData.icon"></i>
            </div>
            <h3>{{ confirmData.title }}</h3>
          </div>
          <div class="modal-body">
            <p>{{ confirmData.message }}</p>
          </div>
          <div class="modal-footer">
            <button class="btn btn-cancel" @click="closeModal">Hủy</button>
            <button class="btn btn-confirm" :class="confirmData.btnClass" @click="confirmAction" :disabled="isLoading">
              <span v-if="isLoading">
                <i class="bi bi-arrow-repeat" style="animation: spin 1s linear infinite;"></i>
                Đang xử lý...
              </span>
              <span v-else>{{ confirmData.confirmText }}</span>
            </button>
          </div>
        </div>
      </div>

      <div v-if="showUserModal" class="modal-overlay modal-overlay-high" @click="closeUserModal">
        <div class="user-detail-modal" @click.stop>
          <div class="modal-header">
            <div class="modal-icon">
              <i class="bi bi-person-circle text-primary"></i>
            </div>
            <h3>Thông Tin Chi Tiết Khách Hàng</h3>
            <button class="btn-close" @click="closeUserModal">
              <i class="bi bi-x"></i>
            </button>
          </div>

          <div class="modal-body" v-if="selectedUser">
        <div class="user-avatar">
          <div v-if="selectedUser.images_user" class="avatar-container">
            <img :src="getCustomerAvatarSrc(selectedUser)" 
                :alt="selectedUser.name"
                class="avatar-image"
                @error="onImageError"
                @load="onImageLoad">
          </div>
          
          <div v-if="!selectedUser.images_user" class="avatar-placeholder">
            <i class="bi bi-person-fill"></i>
          </div>
          
          <div v-if="selectedUser.images_user" class="avatar-placeholder" style="display: none;">
            <i class="bi bi-person-fill"></i>
            <small class="text-muted">Không thể tải ảnh</small>
          </div>
        </div>
            
            <div class="user-info-grid">
              <div class="info-item">
                <label>Tên khách hàng:</label>
                <span>{{ selectedUser.name }}</span>
              </div>
              
              <div class="info-item">
                <label>Email:</label>
                <span>{{ selectedUser.email }}</span>
              </div>
              
              <div class="info-item">
                <label>Số điện thoại:</label>
                <span>{{ selectedUser.phone || '---' }}</span>
              </div>
              
              <div class="info-item">
                <label>ID:</label>
                <span>{{ selectedUser.id }}</span>
              </div>
              
              <div class="info-item">
                <label>Chức vụ:</label>
                <span class="role-badge" :class="getRoleClass(selectedUser.role)">
                  {{ getRoleText(selectedUser.role) }}
                </span>
              </div>
              
              <div class="info-item">
                <label>Trạng thái:</label>
                <span class="status-badge" :class="{ 'status-active': !selectedUser.is_locked, 'status-inactive': selectedUser.is_locked }">
                  {{ selectedUser.is_locked ? 'Đã Khóa' : 'Hoạt Động' }}
                </span>
              </div>
              
              <div class="info-item">
                <label>Ngày tạo:</label>
                <span>{{ formatDate(selectedUser.created_at) }}</span>
              </div>
              
              <div class="info-item">
                <label>Cập nhật lần cuối:</label>
                <span>{{ formatDate(selectedUser.updated_at) }}</span>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" @click="closeUserModal">Đóng</button>
            <button v-if="selectedUser" 
                    class="btn" 
                    :class="selectedUser.is_locked ? 'btn-success' : 'btn-warning'"
                    @click="toggleLockUser(selectedUser)">
              <i :class="selectedUser.is_locked ? 'bi bi-unlock' : 'bi bi-lock'"></i>
              {{ selectedUser.is_locked ? 'Mở Khóa' : 'Khóa Tài Khoản' }}
            </button>
          </div>
        </div>
      </div>

      <div class="header">
        <h2>Quản Lý Khách Hàng</h2>
      </div>

      <div class="control-panel">
        <div class="stats-section">
          <div class="stat-card" v-if="stats">
            <div class="stat-icon">
              <i class="bi bi-people-fill"></i>
            </div>
            <div class="stat-content">
              <div class="stat-number">{{ stats?.overview?.total_customers ?? '0' }}</div>
              <div class="stat-label">Tổng khách hàng</div>
            </div>
          </div>
          
          <div class="stat-card" v-if="stats">
            <div class="stat-icon active">
              <i class="bi bi-check-circle-fill"></i>
            </div>
            <div class="stat-content">
              <div class="stat-number">{{ stats?.overview?.unlocked_customers ?? '0' }}</div>  
              <div class="stat-label">Đang hoạt động</div>
            </div>
          </div>
          
          <div class="stat-card" v-if="stats">
            <div class="stat-icon inactive">
              <i class="bi bi-x-circle-fill"></i>
            </div>
            <div class="stat-content">
              <div class="stat-number">{{ stats?.overview?.locked_customers ?? '0' }}</div>
              <div class="stat-label">Đã khóa</div>
            </div>
          </div>
        </div>

        <div class="search-filter-section">
          <div class="search-box">
            <div class="search-input-wrapper">
              <i class="bi bi-search search-icon"></i>
              <input v-model="search" 
                    type="text" 
                    placeholder="Tìm kiếm tên, email..."
                    class="search-input" 
                    @input="onSearchChange" />
            </div>
          </div>
          
          <div class="filter-group">
            <label>Trạng Thái:</label>
            <select v-model="statusFilter" @change="onFilterChange" class="filter-select">
              <option value="">--Tất cả--</option>
              <option value="unlocked">Hoạt Động</option>
              <option value="locked">Đã Khóa</option>
            </select>
          </div>
        </div>
      </div>

      <div v-if="isLoading && !customers.length" class="loading-state">
        <div class="loading-spinner">
          <i class="bi bi-arrow-repeat"></i>
        </div>
        <p>Đang tải dữ liệu...</p>
      </div>

      <div class="table-container" v-else>
        <table class="data-table">
          <thead>
            <tr>
              <th>Tên Khách Hàng</th>
              <th>Email</th>
              <th>Số Điện thoại</th>
              <th>Trạng Thái</th>
              <th>Ngày Tạo</th>
              <th>Hành Động</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="customer in customers" :key="customer.id">
              <td>
                <div class="customer-info">
                  <span class="customer-name">{{ customer.name }}</span>
                </div>
              </td>
              <td>{{ customer.email }}</td>
              <td>{{ customer.phone || '---' }}</td>
              <td>
                <span class="status-badge" :class="{ 'status-active': !customer.is_locked, 'status-inactive': customer.is_locked }">
                  {{ customer.is_locked ? 'Đã Khóa' : 'Hoạt Động' }}
                </span>
              </td>
              <td>{{ formatDate(customer.created_at) }}</td>
              <td class="actions-cell">
                <div class="action-buttons">
                  <button class="btn btn-sm btn-info" @click="viewCustomer(customer)" title="Xem thông tin">
                    <i class="bi bi-eye"></i>
                  </button>
                  
                  <button class="btn btn-sm" 
                          :class="customer.is_locked ? 'btn-success' : 'btn-secondary'"
                          @click="showLockConfirmModal(customer)" 
                          :title="customer.is_locked ? 'Mở Khóa' : 'Khóa'">
                    <i :class="customer.is_locked ? 'bi bi-unlock' : 'bi bi-lock'"></i>
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="customers.length === 0 && !isLoading">
              <td colspan="6" class="empty-state">
                <div class="empty-content">
                  <i class="bi bi-inbox empty-icon"></i>
                  <p>Không có khách hàng nào.</p>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="pagination" v-if="pagination.total > 0">
        <button @click="changePage(pagination.current_page - 1)" 
                :disabled="pagination.current_page === 1 || isLoading"
                class="pagination-btn">
          <i class="bi bi-chevron-left"></i>
        </button>
        
        <span class="pagination-info">
          Trang {{ pagination.current_page }} / {{ pagination.last_page }}
          ({{ pagination.total }} khách hàng)
        </span>
        
        <button @click="changePage(pagination.current_page + 1)" 
                :disabled="pagination.current_page === pagination.last_page || isLoading"
                class="pagination-btn">
          <i class="bi bi-chevron-right"></i>
        </button>
      </div>
    </div>
  </template>

<script>
import { ref, reactive, onMounted, nextTick } from 'vue'
import axios from 'axios'

export default {
  name: 'AdminCustomers',
  setup() {
    const customers = ref([])
    const stats = ref(null)
    const pagination = ref({
      current_page: 1,
      last_page: 1,
      per_page: 15,
      total: 0
    })
    
    const search = ref('')
    const statusFilter = ref('')
    const isLoading = ref(false)
    
    const showConfirmModal = ref(false)
    const showUserModal = ref(false)
    const selectedUser = ref(null)
    const selectedCustomers = ref([])
    const selectAll = ref(false)
    
    const toasts = ref([])
    let toastId = 0
    
    const confirmData = reactive({
      title: '',
      message: '',
      icon: '',
      btnClass: '',
      confirmText: '',
      action: null,
      actionData: null
    })

    const getToken = () => {
      return localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token')
    }

    const api = axios.create({
      baseURL: 'http://localhost:8000/api',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json'
      }
    })

    api.interceptors.request.use(config => {
      const token = getToken()
      if (token) {
        config.headers.Authorization = `Bearer ${token}`
      }
      return config
    })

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
      
      nextTick(() => {
        const addedToast = toasts.value.find(t => t.id === toast.id)
        if (addedToast) {
          setTimeout(() => {
            addedToast.show = true
          }, 50)
        }
      })
      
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
        const toast = toasts.value[index]
        toast.hide = true
        
        setTimeout(() => {
          const currentIndex = toasts.value.findIndex(t => t.id === id)
          if (currentIndex > -1) {
            toasts.value.splice(currentIndex, 1)
          }
        }, 300)
      }
    }

    const fetchCustomers = async (page = 1) => {
      try {
        isLoading.value = true
        const params = {
          page,
          per_page: pagination.value.per_page
        }
        
        if (search.value.trim()) {
          params.search = search.value.trim()
        }
        
        if (statusFilter.value) {
          params.status = statusFilter.value
        }

        const response = await api.get('/admin/customers', { params })
        
        if (response.data.success) {
          const customersData = response.data.data.data || []
          
          customers.value = customersData.map(customer => ({
            ...customer,
            name: customer.name_user || customer.name,
            selected: false
          }))
          
          pagination.value = {
            current_page: response.data.data.current_page,
            last_page: response.data.data.last_page,
            per_page: response.data.data.per_page,
            total: response.data.data.total
          }

          selectedCustomers.value = []
          selectAll.value = false
        } else {
          throw new Error(response.data.message || 'Không thể tải danh sách khách hàng')
        }
      } catch (error) {
        console.error('Error fetching customers:', error)
        showToast('error', 'Lỗi', 'Không thể tải danh sách khách hàng')
        customers.value = []
      } finally {
        isLoading.value = false
      }
    }

    const fetchStats = async () => {
      try {
        console.log('Fetching stats...')
        const response = await api.get('/admin/customers/stats')
        console.log('Stats API response:', response.data)
        
        if (response.data.success) {
          stats.value = response.data.data
          console.log('Stats loaded successfully:', stats.value)
        } else {
          console.error('Stats API returned success:false', response.data)
        }
      } catch (error) {
        console.error('Error fetching stats:', error)
        console.error('Error response:', error.response?.data)
        showToast('error', 'Lỗi', 'Không thể tải thống kê')
      }
    }

    const fetchCustomerDetail = async (id) => {
      try {
        const response = await api.get(`/admin/customers/${id}`)
        if (response.data.success) {
          const customer = response.data.data
          return {
            ...customer,
            name: customer.name_user || customer.name
          }
        }
        throw new Error(response.data.message || 'Không thể tải thông tin khách hàng')
      } catch (error) {
        showToast('error', 'Lỗi', 'Không thể tải thông tin khách hàng')
        return null
      }
    }

    const fetchCustomerAvatar = async (customerId) => {
      try {
        const response = await api.get(`/admin/customers/customer/${customerId}/avatar`)
        if (response.data.success) {
          return response.data.data
        }
        return null
      } catch (error) {
        console.error('Error fetching avatar:', error)
        return null
      }
    }

    const toggleLockCustomer = async (customer) => {
      try {
        isLoading.value = true
        const response = await api.patch(`/admin/customers/${customer.id}/toggle-lock`)
        
        if (response.data.success) {
          const updatedCustomer = response.data.data
          
          closeModal()
          
          const index = customers.value.findIndex(c => c.id === customer.id)
          if (index > -1) {
            customers.value[index].is_locked = updatedCustomer.is_locked
          }
          
          if (selectedUser.value && selectedUser.value.id === customer.id) {
            selectedUser.value.is_locked = updatedCustomer.is_locked
          }
          
          await fetchStats()
          
          setTimeout(() => {
            const action = updatedCustomer.is_locked ? 'khóa' : 'mở khóa'
            const toastType = updatedCustomer.is_locked ? 'warning' : 'success'
            const title = updatedCustomer.is_locked ? 'Đã khóa tài khoản' : 'Đã mở khóa tài khoản'
            const message = `Khách hàng "${customer.name}" đã được ${action} thành công`
            
            showToast(toastType, title, message)
          }, 200)
        } else {
          closeModal()
          setTimeout(() => {
            showToast('error', 'Lỗi', response.data.message || 'Không thể thay đổi trạng thái')
          }, 200)
        }
      } catch (error) {
        console.error('Error toggling lock:', error)
        closeModal()
        setTimeout(() => {
          showToast('error', 'Lỗi', error.response?.data?.message || 'Không thể thay đổi trạng thái khách hàng')
        }, 200)
      } finally {
        isLoading.value = false
      }
    }

    const bulkUpdateStatus = async (action) => {
      try {
        if (selectedCustomers.value.length === 0) {
          showToast('warning', 'Cảnh báo', 'Vui lòng chọn ít nhất một khách hàng')
          return
        }

        isLoading.value = true
        const response = await api.patch('/admin/customers/bulk-update', {
          customer_ids: selectedCustomers.value,
          action: action
        })
        
        if (response.data.success) {
          closeModal()
          
          await Promise.all([
            fetchCustomers(pagination.value.current_page),
            fetchStats()
          ])
          
          setTimeout(() => {
            const actionText = action === 'lock' ? 'khóa' : 'mở khóa'
            const title = action === 'lock' ? 'Đã khóa tài khoản' : 'Đã mở khóa tài khoản'
            const message = `Đã ${actionText} ${response.data.data.affected_count} tài khoản thành công`
            const toastType = action === 'lock' ? 'warning' : 'success'
            
            showToast(toastType, title, message)
          }, 200)
        } else {
          closeModal()
          setTimeout(() => {
            showToast('error', 'Lỗi', response.data.message || 'Không thể cập nhật hàng loạt')
          }, 200)
        }
      } catch (error) {
        console.error('Error bulk updating:', error)
        closeModal()
        setTimeout(() => {
          showToast('error', 'Lỗi', error.response?.data?.message || 'Không thể cập nhật hàng loạt')
        }, 200)
      } finally {
        isLoading.value = false
      }
    }

    const showLockConfirmModal = (customer) => {
      const action = customer.is_locked ? 'mở khóa' : 'khóa'
      const actionClass = customer.is_locked ? 'btn-success' : 'btn-warning'
      const icon = customer.is_locked ? 'bi bi-unlock text-success' : 'bi bi-lock text-warning'
      
      confirmData.title = `Xác nhận ${action} tài khoản`
      confirmData.message = `Bạn có chắc chắn muốn ${action} tài khoản "${customer.name}"?`
      confirmData.icon = icon
      confirmData.btnClass = actionClass
      confirmData.confirmText = action === 'khóa' ? 'Khóa' : 'Mở khóa'
      confirmData.action = 'toggleLock'
      confirmData.actionData = customer
      
      showConfirmModal.value = true
    }

    const showBulkConfirmModal = (action) => {
      if (selectedCustomers.value.length === 0) {
        showToast('warning', 'Cảnh báo', 'Vui lòng chọn ít nhất một khách hàng')
        return
      }

      const actionText = action === 'lock' ? 'khóa' : 'mở khóa'
      const actionClass = action === 'lock' ? 'btn-warning' : 'btn-success'
      const icon = action === 'lock' ? 'bi bi-lock text-warning' : 'bi bi-unlock text-success'
      
      confirmData.title = `Xác nhận ${actionText} hàng loạt`
      confirmData.message = `Bạn có chắc chắn muốn ${actionText} ${selectedCustomers.value.length} tài khoản đã chọn?`
      confirmData.icon = icon
      confirmData.btnClass = actionClass
      confirmData.confirmText = actionText === 'khóa' ? 'Khóa hàng loạt' : 'Mở khóa hàng loạt'
      confirmData.action = 'bulkUpdate'
      confirmData.actionData = action
      
      showConfirmModal.value = true
    }

    const viewCustomer = async (customer) => {
      const detail = await fetchCustomerDetail(customer.id)
      if (detail) {
        if (detail.images_user) {
          const avatarInfo = await fetchCustomerAvatar(customer.id)
          if (avatarInfo) {
            detail.avatar_url = avatarInfo.avatar_url
            detail.avatar_exists = avatarInfo.avatar_exists
            detail.avatar_filename = avatarInfo.avatar_filename
            
            if (detail.avatar_url && !detail.avatar_url.startsWith('http')) {
              detail.avatar_url = `http://localhost:8000${detail.avatar_url}`
            }
          } else {
            detail.avatar_url = `http://localhost:8000/storage/users/${detail.images_user}`
            detail.avatar_exists = false
          }
        } else {
          detail.avatar_url = null
          detail.avatar_exists = false
        }
        
        selectedUser.value = detail
        showUserModal.value = true
      }
    }

    const confirmAction = async () => {
      if (confirmData.action === 'toggleLock') {
        await toggleLockCustomer(confirmData.actionData)
      } else if (confirmData.action === 'bulkUpdate') {
        await bulkUpdateStatus(confirmData.actionData)
      }
    }

    const closeModal = () => {
      showConfirmModal.value = false
      confirmData.action = null
      confirmData.actionData = null
    }

    const closeUserModal = () => {
      showUserModal.value = false
      selectedUser.value = null
    }

    const toggleSelectAll = () => {
      selectAll.value = !selectAll.value
      if (selectAll.value) {
        selectedCustomers.value = customers.value.map(c => c.id)
        customers.value.forEach(c => c.selected = true)
      } else {
        selectedCustomers.value = []
        customers.value.forEach(c => c.selected = false)
      }
    }

    const toggleSelectCustomer = (customer) => {
      customer.selected = !customer.selected
      
      if (customer.selected) {
        if (!selectedCustomers.value.includes(customer.id)) {
          selectedCustomers.value.push(customer.id)
        }
      } else {
        const index = selectedCustomers.value.indexOf(customer.id)
        if (index > -1) {
          selectedCustomers.value.splice(index, 1)
        }
      }
      
      selectAll.value = customers.value.length > 0 && customers.value.every(c => c.selected)
    }

    const changePage = (page) => {
      if (page >= 1 && page <= pagination.value.last_page && !isLoading.value) {
        fetchCustomers(page)
      }
    }

    const onSearchChange = debounce(() => {
      fetchCustomers(1)
    }, 500)

    const onFilterChange = () => {
      fetchCustomers(1)
    }

    const formatDate = (dateString) => {
      if (!dateString) return '---'
      try {
        return new Date(dateString).toLocaleDateString('vi-VN', {
          year: 'numeric',
          month: '2-digit',
          day: '2-digit',
          hour: '2-digit',
          minute: '2-digit'
        })
      } catch (error) {
        return '---'
      }
    }

    const getRoleClass = (role) => {
      const roleValue = String(role)
      return roleValue === '2' ? 'role-admin' : 'role-customer'
    }

    const getRoleText = (role) => {
      const roleValue = String(role)
      return roleValue === '2' ? 'Admin' : 'Khách hàng'
    }

    const getStatusBadgeClass = (isLocked) => {
      return isLocked ? 'badge bg-danger' : 'badge bg-success'
    }

    const getStatusText = (isLocked) => {
      return isLocked ? 'Đã khóa' : 'Hoạt động'
    }

    const getCustomerAvatarSrc = (customer) => {
      if (!customer.images_user) return null
      
      if (customer.avatar_url) {
        return customer.avatar_url
      }
      
      return `http://localhost:8000/storage/users/${customer.images_user}`
    }

    const onImageError = (event) => {
      if (event && event.target) {
        event.target.style.display = 'none'
        const container = event.target.closest('.avatar-container')
        if (container) {
          container.style.display = 'none'
          const fallback = container.parentNode.querySelector('.avatar-fallback')
          if (fallback) {
            fallback.style.display = 'flex'
          }
        }
      }
    }

    const onImageLoad = (event) => {
      if (event && event.target) {
        event.target.style.display = 'block'
        const container = event.target.closest('.avatar-container')
        if (container) {
          container.style.display = 'block'
          const fallback = container.parentNode.querySelector('.avatar-fallback')
          if (fallback) {
            fallback.style.display = 'none'
          }
        }
      }
    }

    const hasSelectedCustomers = () => {
      return selectedCustomers.value.length > 0
    }

    function debounce(func, wait) {
      let timeout
      return function executedFunction(...args) {
        const later = () => {
          clearTimeout(timeout)
          func(...args)
        }
        clearTimeout(timeout)
        timeout = setTimeout(later, wait)
      }
    }

    onMounted(async () => {
      try {
        console.log('Component mounting...')
        console.log('API base URL:', api.defaults.baseURL)
        console.log('Auth token:', getToken() ? 'Present' : 'Missing')
        
        await Promise.all([
          fetchCustomers(),
          fetchStats()
        ])
        
        console.log('Component mounted successfully')
        console.log('Final stats value:', stats.value)
      } catch (error) {
        console.error('Error initializing component:', error)
        showToast('error', 'Lỗi', 'Không thể tải dữ liệu ban đầu')
      }
    })
    const toggleLockUser = (customer) => {
  showLockConfirmModal(customer)
}

    return {
      customers,
      stats,
      pagination,
      search,
      statusFilter,
      isLoading,
      showConfirmModal,
      showUserModal,
      selectedUser,
      selectedCustomers,
      selectAll,
      toasts,
      confirmData,

      viewCustomer,
      showLockConfirmModal,
      showBulkConfirmModal,
      confirmAction,
      toggleLockUser,
      
      closeModal,
      closeUserModal,
      
      toggleSelectAll,
      toggleSelectCustomer,
      hasSelectedCustomers,
      
      changePage,
      onSearchChange,
      onFilterChange,
      
      formatDate,
      getRoleClass,
      getRoleText,
      getStatusBadgeClass,
      getStatusText,
      removeToast,
      getCustomerAvatarSrc,
      onImageError,
      onImageLoad
    }
  }
}
</script>

<style scoped>
/* Base Page Styles */
.customers-page {
  padding: 24px;
  background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
  min-height: 100vh;
  position: relative;
}

.customers-page::before {
  content: '';
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Ccircle cx='30' cy='30' r='2'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;
  pointer-events: none;
  z-index: 0;
}

/* Header */
.header {
  background: white;
  border: 1px solid #e2e8f0;
  padding: 32px;
  border-radius: 20px;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
  margin-bottom: 24px;
  position: relative;
  z-index: 1;
  animation: slideInDown 0.6s ease-out;
}

.header h2 {
  margin: 0;
  color: #ff7900;
  font-size: 32px;
  font-weight: 700;
  text-align: center;
  letter-spacing: -0.5px;
}

/* Control Panel */
.control-panel {
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 20px;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
  margin-bottom: 24px;
  position: relative;
  z-index: 1;
  animation: slideInUp 0.6s ease-out 0.1s both;
  overflow: hidden;
}

/* Stats Section */
.stats-section {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0;
  border-bottom: 1px solid #e2e8f0;
}

.stat-card {
  padding: 24px;
  display: flex;
  align-items: center;
  gap: 16px;
  transition: all 0.3s ease;
  border-right: 1px solid #e2e8f0;
  background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
}

.stat-card:last-child {
  border-right: none;
}

.stat-card:hover {
  background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.stat-icon {
  width: 52px;
  height: 52px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24px;
  background: linear-gradient(135deg, #ff7900, #e67021);
  color: white;
  box-shadow: 0 4px 12px rgba(255, 121, 0, 0.3);
}

.stat-icon.active {
  background: linear-gradient(135deg, #22c55e, #16a34a);
  box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
}

.stat-icon.inactive {
  background: linear-gradient(135deg, #ef4444, #dc2626);
  box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
}

.stat-content {
  flex: 1;
}

.stat-number {
  font-size: 28px;
  font-weight: 700;
  color: #1e293b;
  margin-bottom: 4px;
  line-height: 1;
}

.stat-label {
  font-size: 14px;
  color: #64748b;
  font-weight: 500;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

/* Search and Filter Section */
.search-filter-section {
  padding: 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  flex-wrap: wrap;
}

.search-box {
  flex: 1;
  max-width: 400px;
}

.search-input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}

.search-icon {
  position: absolute;
  left: 16px;
  color: #64748b;
  font-size: 16px;
  z-index: 2;
}

.search-input {
  width: 100%;
  padding: 14px 20px 14px 48px;
  border: 2px solid #e2e8f0;
  border-radius: 12px;
  font-size: 14px;
  background: #ffffff;
  color: #1e293b;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.06);
}

.search-input::placeholder {
  color: #94a3b8;
}

.search-input:focus {
  outline: none;
  border-color: #ff7900;
  box-shadow: 0 0 0 3px rgba(255, 121, 0, 0.1), inset 0 2px 4px rgba(0, 0, 0, 0.06);
}

.filter-group {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-shrink: 0;
}

.filter-group label {
  font-size: 14px;
  color: #475569;
  white-space: nowrap;
  font-weight: 600;
}

.filter-select {
  padding: 12px 16px;
  border: 2px solid #e2e8f0;
  border-radius: 10px;
  font-size: 14px;
  min-width: 150px;
  background: white;
  color: #1e293b;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  cursor: pointer;
}

.filter-select:focus {
  outline: none;
  border-color: #ff7900;
  box-shadow: 0 0 0 3px rgba(255, 121, 0, 0.1);
}

.filter-select option {
  background: #ffffff;
  color: #1e293b;
  padding: 8px;
}

/* Table Container */
.table-container {
  background: white;
  border-radius: 16px;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
  overflow: hidden;
  position: relative;
  z-index: 1;
  animation: slideInUp 0.6s ease-out 0.2s both;
  border: 1px solid #e2e8f0;
}

/* Data Table */
.data-table {
  width: 100%;
  border-collapse: collapse;
  background: white;
}

.data-table th,
.data-table td {
  padding: 16px 24px;
  text-align: left;
  transition: all 0.3s ease;
  vertical-align: middle;
}

.data-table th {
  background: linear-gradient(135deg, #ff7900, #e67021);
  font-weight: 600;
  color: white;
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  border-bottom: 2px solid rgba(255, 255, 255, 0.1);
}

.data-table td {
  color: #1e293b;
  font-size: 14px;
  border-bottom: 1px solid #f1f5f9;
}

.data-table tbody tr {
  transition: all 0.3s ease;
}

.data-table tbody tr:hover {
  background: #f8fafc;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.customer-info {
  display: flex;
  align-items: center;
  gap: 12px;
}

.customer-avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: linear-gradient(135deg, #ff7900, #e67021);
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 16px;
  flex-shrink: 0;
}

.customer-name {
  font-weight: 600;
  color: #1e293b;
}

/* Status Badges */
.status-active {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(34, 197, 94, 0.1);
  border: 1px solid rgba(34, 197, 94, 0.3);
  color: #16a34a;
  padding: 6px 12px;
  border-radius: 20px;
  font-weight: 600;
  font-size: 12px;
  white-space: nowrap;
}

.status-active::before {
  content: '';
  width: 8px;
  height: 8px;
  background: #22c55e;
  border-radius: 50%;
  animation: pulse-green 2s infinite;
}

.status-inactive {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(239, 68, 68, 0.1);
  border: 1px solid rgba(239, 68, 68, 0.3);
  color: #dc2626;
  padding: 6px 12px;
  border-radius: 20px;
  font-weight: 600;
  font-size: 12px;
  white-space: nowrap;
}

.status-inactive::before {
  content: '';
  width: 8px;
  height: 8px;
  background: #ef4444;
  border-radius: 50%;
  animation: pulse-red 2s infinite;
}

/* Action Buttons */
.actions-cell {
  text-align: center;
  width: 120px;
  vertical-align: middle;
}

.action-buttons {
  display: flex;
  gap: 8px;
  justify-content: center;
}

.btn {
  padding: 8px 12px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 500;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  position: relative;
  overflow: hidden;
  min-width: 36px;
  height: 36px;
}

.btn-sm {
  padding: 8px 12px;
  font-size: 12px;
  min-width: 36px;
  height: 36px;
}

.btn-info {
  background: linear-gradient(135deg, #3b82f6, #2563eb);
  color: #fff;
  box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
}

.btn-info:hover:not(:disabled) {
  background: linear-gradient(135deg, #2563eb, #1d4ed8);
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
}

.btn-success {
  background: linear-gradient(135deg, #22c55e, #16a34a);
  color: white;
  box-shadow: 0 2px 8px rgba(34, 197, 94, 0.3);
}

.btn-success:hover:not(:disabled) {
  background: linear-gradient(135deg, #16a34a, #15803d);
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(34, 197, 94, 0.4);
}

.btn-secondary {
  background: linear-gradient(135deg, #64748b, #475569);
  color: white;
  box-shadow: 0 2px 8px rgba(100, 116, 139, 0.3);
}

.btn-secondary:hover:not(:disabled) {
  background: linear-gradient(135deg, #475569, #334155);
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(100, 116, 139, 0.4);
}

.btn-warning {
  background: linear-gradient(135deg, #f59e0b, #d97706);
  color: white;
  box-shadow: 0 2px 8px rgba(245, 158, 11, 0.3);
}

.btn-warning:hover:not(:disabled) {
  background: linear-gradient(135deg, #d97706, #b45309);
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(245, 158, 11, 0.4);
}

.btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none !important;
  box-shadow: none !important;
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 60px 20px;
}

.empty-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 16px;
}

.empty-icon {
  font-size: 48px;
  color: #cbd5e1;
}

.empty-content p {
  color: #64748b;
  font-size: 16px;
  margin: 0;
}

/* Loading State */
.loading-state {
  text-align: center;
  padding: 60px 20px;
  color: #64748b;
}

.loading-spinner {
  font-size: 48px;
  color: #ff7900;
  margin-bottom: 16px;
}

.loading-spinner i {
  animation: spin 1s linear infinite;
}

/* Pagination */
.pagination {
  background: white;
  border: 1px solid #e2e8f0;
  padding: 20px 24px;
  border-radius: 16px;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
  margin-top: 24px;
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 16px;
  position: relative;
  z-index: 1;
  animation: slideInUp 0.6s ease-out 0.3s both;
}

.pagination-btn {
  padding: 12px 16px;
  border: 2px solid #e2e8f0;
  border-radius: 10px;
  background: white;
  color: #64748b;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  min-width: 48px;
  height: 48px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.pagination-btn:hover:not(:disabled) {
  background: #ff7900;
  border-color: #ff7900;
  color: white;
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 121, 0, 0.3);
}

.pagination-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
  transform: none;
}

.pagination-info {
  font-size: 14px;
  color: #475569;
  font-weight: 500;
  padding: 0 16px;
  text-align: center;
}

/* Toast Messages */
.toast-message {
  position: fixed;
  top: 24px;
  right: 24px;
  max-width: 400px;
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 18px 22px;
  border-radius: 12px;
  font-size: 14px;
  color: white;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
  border: 1px solid rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(10px);
  opacity: 0;
  transform: translateX(400px) scale(0.95);
  transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  z-index: 10002;
  pointer-events: none;
  overflow: hidden;
}

.toast-message.show {
  opacity: 1;
  transform: translateX(0) scale(1);
  pointer-events: auto;
  animation: bounceInRight 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

.toast-message.hide {
  opacity: 0;
  transform: translateX(400px) scale(0.95);
  transition: all 0.3s cubic-bezier(0.55, 0, 1, 0.45);
}

.toast-message i {
  font-size: 20px;
  flex-shrink: 0;
  margin-top: 1px;
}

.toast-content {
  flex: 1;
  line-height: 1.4;
}

.toast-title {
  font-weight: 600;
  font-size: 15px;
  margin-bottom: 4px;
}

.toast-description {
  font-size: 13px;
  opacity: 0.9;
  font-weight: 400;
}

.toast-close {
  position: absolute;
  top: 8px;
  right: 8px;
  width: 24px;
  height: 24px;
  border: none;
  background: rgba(255, 255, 255, 0.1);
  color: white;
  border-radius: 50%;
  cursor: pointer;
  font-size: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0.7;
  transition: all 0.2s ease;
}

.toast-close:hover {
  opacity: 1;
  background: rgba(255, 255, 255, 0.2);
  transform: scale(1.1);
}

.toast-progress {
  position: absolute;
  bottom: 0;
  left: 0;
  height: 3px;
  background: rgba(255, 255, 255, 0.3);
  border-radius: 0 0 12px 12px;
  transform-origin: left;
  animation: progress-bar 5s linear forwards;
}

.toast-success {
  background: linear-gradient(135deg, #22c55e, #16a34a);
  border-color: rgba(34, 197, 94, 0.3);
}

.toast-error {
  background: linear-gradient(135deg, #ef4444, #dc2626);
  border-color: rgba(239, 68, 68, 0.3);
}

.toast-warning {
  background: linear-gradient(135deg, #f59e0b, #d97706);
  border-color: rgba(245, 158, 11, 0.3);
}

.toast-info {
  background: linear-gradient(135deg, #3b82f6, #2563eb);
  border-color: rgba(59, 130, 246, 0.3);
}

/* Modal Styles */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.6);
  backdrop-filter: blur(8px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  animation: fadeIn 0.3s ease;
}

.modal-overlay-high {
  z-index: 9800;
}

.confirmation-modal {
  background: white;
  border-radius: 16px;
  box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
  max-width: 500px;
  width: 90%;
  animation: slideIn 0.3s ease;
  overflow: hidden;
  z-index: 10000;
}

.user-detail-modal {
  background: white;
  border-radius: 20px;
  box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
  max-width: 650px;
  width: 95%;
  max-height: 90vh;
  overflow-y: auto;
  animation: slideIn 0.3s ease;
  z-index: 9801;
}

.confirmation-modal .modal-header {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 24px 24px 16px;
  background: linear-gradient(135deg, #ff7900 0%, #e67021 100%);
  color: white;
}

.user-detail-modal .modal-header {
  display: flex;
  flex-direction: row;
  align-items: center;
  justify-content: space-between;
  padding: 20px 28px;
  background: linear-gradient(135deg, #ff7900 0%, #e67021 100%);
  color: white;
  border-radius: 20px 20px 0 0;
}

.modal-icon {
  margin-bottom: 12px;
  font-size: 32px;
  width: 50px;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.15);
}

.user-detail-modal .modal-icon {
  margin-bottom: 0;
  margin-right: 12px;
  font-size: 24px;
  width: 44px;
  height: 44px;
}

.modal-header h3 {
  margin: 0;
  font-size: 20px;
  font-weight: 600;
  flex: 1;
}

.btn-close {
  background: rgba(255, 255, 255, 0.1);
  border: none;
  color: white;
  border-radius: 50%;
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 16px;
  transition: all 0.2s ease;
}

.btn-close:hover {
  background: rgba(255, 255, 255, 0.2);
  transform: scale(1.1);
}

.modal-body {
  padding: 28px;
  text-align: center;
  background: #fafafa;
}

.user-detail-modal .modal-body {
  text-align: left;
}

.modal-body p {
  margin: 0;
  font-size: 15px;
  color: #555;
  line-height: 1.5;
}

.modal-footer {
  padding: 20px 28px;
  display: flex;
  gap: 12px;
  justify-content: center;
  background: white;
  border-radius: 0 0 16px 16px;
}

.user-detail-modal .modal-footer {
  justify-content: flex-end;
  border-radius: 0 0 20px 20px;
  border-top: 1px solid rgba(0, 0, 0, 0.08);
}

.user-avatar {
  display: flex;
  justify-content: center;
  margin-bottom: 24px;
}

.avatar-container {
  width: 100px;
  height: 100px;
  border-radius: 50%;
  overflow: hidden;
  border: 3px solid #ff7900;
  box-shadow: 0 6px 20px rgba(255, 121, 0, 0.3);
}

.avatar-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.avatar-placeholder {
  width: 100px;
  height: 100px;
  border-radius: 50%;
  background: linear-gradient(135deg, #ff7900, #e67021);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 40px;
  color: white;
  box-shadow: 0 6px 20px rgba(255, 121, 0, 0.3);
}

.user-info-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.info-item {
  background: white;
  padding: 14px 18px;
  border-radius: 10px;
  border: 1px solid rgba(0, 0, 0, 0.08);
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
  transition: all 0.2s ease;
}

.info-item:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.info-item label {
  display: block;
  font-size: 11px;
  font-weight: 600;
  color: #666;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin-bottom: 6px;
}

.info-item span {
  display: block;
  font-size: 14px;
  font-weight: 500;
  color: #333;
  word-break: break-word;
}

.role-badge {
  display: inline-flex;
  align-items: center;
  padding: 4px 10px;
  border-radius: 16px;
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.role-admin {
  background: rgba(220, 53, 69, 0.1);
  color: #dc3545;
  border: 1px solid rgba(220, 53, 69, 0.3);
}

.role-customer {
  background: rgba(13, 110, 253, 0.1);
  color: #0d6efd;
  border: 1px solid rgba(13, 110, 253, 0.3);
}

.btn-cancel {
  background: #f8f9fa;
  color: #6c757d;
  border: 2px solid #dee2e6;
  padding: 10px 20px;
  border-radius: 8px;
  font-weight: 500;
  transition: all 0.2s ease;
}

.btn-cancel:hover {
  background: #e9ecef;
  border-color: #adb5bd;
  color: #495057;
  transform: translateY(-1px);
}

.btn-confirm {
  color: white;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
  padding: 10px 20px;
  border-radius: 8px;
  font-weight: 500;
  border: none;
  transition: all 0.2s ease;
}

.btn-confirm:hover {
  transform: translateY(-1px);
  box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
}

/* Animations */
@keyframes slideInDown {
  from {
    opacity: 0;
    transform: translate3d(0, -100%, 0);
  }
  to {
    opacity: 1;
    transform: translate3d(0, 0, 0);
  }
}

@keyframes slideInUp {
  from {
    opacity: 0;
    transform: translate3d(0, 100%, 0);
  }
  to {
    opacity: 1;
    transform: translate3d(0, 0, 0);
  }
}

@keyframes pulse-green {
  0%, 100% {
    box-shadow: 0 0 4px rgba(34, 197, 94, 0.6);
    transform: scale(1);
  }
  50% {
    box-shadow: 0 0 8px rgba(34, 197, 94, 0.8);
    transform: scale(1.1);
  }
}

@keyframes pulse-red {
  0%, 100% {
    box-shadow: 0 0 4px rgba(239, 68, 68, 0.6);
    transform: scale(1);
  }
  50% {
    box-shadow: 0 0 8px rgba(239, 68, 68, 0.8);
    transform: scale(1.1);
  }
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateY(-30px) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

@keyframes bounceInRight {
  0% {
    opacity: 0;
    transform: translateX(400px) scale(0.8);
  }
  60% {
    opacity: 1;
    transform: translateX(-15px) scale(1.05);
  }
  100% {
    opacity: 1;
    transform: translateX(0) scale(1);
  }
}

@keyframes progress-bar {
  0% { transform: scaleX(1); }
  100% { transform: scaleX(0); }
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* Mobile Responsive */
@media (max-width: 768px) {
  .customers-page {
    padding: 16px;
  }

  .header {
    padding: 24px 20px;
    border-radius: 16px;
  }

  .header h2 {
    font-size: 24px;
  }

  .control-panel {
    border-radius: 16px;
  }

  .stats-section {
    grid-template-columns: 1fr;
  }

  .stat-card {
    border-right: none;
    border-bottom: 1px solid #e2e8f0;
  }

  .stat-card:last-child {
    border-bottom: none;
  }

  .search-filter-section {
    flex-direction: column;
    align-items: stretch;
    gap: 16px;
    padding: 20px;
  }

  .search-box {
    max-width: none;
  }

  .filter-group {
    justify-content: space-between;
  }

  .filter-select {
    min-width: 120px;
  }

  .table-container {
    border-radius: 12px;
  }

  .data-table {
    font-size: 12px;
  }

  .data-table th,
  .data-table td {
    padding: 12px 16px;
  }

  .customer-info {
    gap: 8px;
  }

  .customer-avatar {
    width: 32px;
    height: 32px;
    font-size: 14px;
  }

  .action-buttons {
    flex-direction: column;
    gap: 4px;
  }

  .btn-sm {
    min-width: 32px;
    height: 32px;
    padding: 6px 8px;
  }

  .pagination {
    padding: 16px;
    border-radius: 12px;
    flex-wrap: wrap;
    gap: 12px;
  }

  .pagination-info {
    font-size: 12px;
    padding: 0 8px;
  }

  .toast-message {
    right: 16px;
    left: 16px;
    max-width: unset;
  }

  .confirmation-modal,
  .user-detail-modal {
    width: 95%;
    margin: 16px;
  }

  .user-info-grid {
    grid-template-columns: 1fr;
    gap: 12px;
  }
}

@media (max-width: 480px) {
  .stats-section {
    gap: 0;
  }
  
  .stat-card {
    padding: 16px;
  }
  
  .stat-icon {
    width: 40px;
    height: 40px;
    font-size: 18px;
  }
  
  .stat-number {
    font-size: 24px;
  }
  
  .stat-label {
    font-size: 12px;
  }
  
  .search-filter-section {
    padding: 16px;
  }
  
  .data-table th,
  .data-table td {
    padding: 8px 12px;
    font-size: 11px;
  }
  
  .customer-name {
    font-size: 12px;
  }
}
</style>

