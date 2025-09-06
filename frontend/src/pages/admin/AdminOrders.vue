<template>
  <div class="order-management">
    <div class="page-header">
      <div class="header-content">
        <div class="title-section">
          <h1 class="page-title">
            <i class="bi bi-cart-check"></i>
            Quản Lý Đơn Hàng
          </h1>
          <p class="page-subtitle">Quản lý và theo dõi tất cả đơn hàng của khách hàng</p>
        </div>
        
        <div class="stats-grid">
          <div class="stat-item">
            <div class="stat-icon">
              <i class="bi bi-list-ul"></i>
            </div>
            <div class="stat-content">
              <div class="stat-number">{{ stats.total_orders }}</div>
              <div class="stat-label">Tổng đơn hàng</div>
            </div>
          </div>
          
          <div class="stat-item">
            <div class="stat-icon pending">
              <i class="bi bi-clock"></i>
            </div>
            <div class="stat-content">
              <div class="stat-number">{{ stats.pending_orders }}</div>
              <div class="stat-label">Chờ xác nhận</div>
            </div>
          </div>
          
          <div class="stat-item">
            <div class="stat-icon confirmed">
              <i class="bi bi-check-circle"></i>
            </div>
            <div class="stat-content">
              <div class="stat-number">{{ stats.confirmed_orders }}</div>
              <div class="stat-label">Đã xác nhận</div>
            </div>
          </div>
          
          <div class="stat-item">
            <div class="stat-icon delivered">
              <i class="bi bi-truck"></i>
            </div>
            <div class="stat-content">
              <div class="stat-number">{{ stats.delivered_orders }}</div>
              <div class="stat-label">Đã giao hàng</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div v-if="notification.show" class="notification-wrapper">
      <div class="notification" :class="notification.type">
        <i :class="['notification-icon', getNotificationIcon(notification.type)]"></i>
        <span class="notification-message">{{ notification.message }}</span>
        <button class="notification-close" @click="closeNotification">
          <i class="bi bi-x"></i>
        </button>
      </div>
    </div>

    <div class="filters-container">
      <div class="filters-main-row">
        <div class="search-wrapper">
          <div class="search-input-group">
            <i class="bi bi-search search-icon"></i>
            <input 
              type="text" 
              class="search-input" 
              placeholder="Tìm kiếm theo tên khách hàng, mã đơn hàng..." 
              v-model="filters.search"
              @input="debounceSearch"
            >
          </div>
        </div>

        <div class="filter-item">
          <label class="filter-label">
            <i class="bi bi-funnel"></i>
            Trạng thái
          </label>
          <select v-model="filters.status" @change="loadOrders" class="filter-select">
            <option value="">Tất cả trạng thái</option>
            <option value="1">Chờ xác nhận</option>
            <option value="2">Đã xác nhận</option>
            <option value="3">Đang vận chuyển</option>
            <option value="4">Đã giao hàng</option>
            <option value="5">Đã hủy</option>
          </select>
        </div>

        <div class="filter-item">
          <label class="filter-label">
            <i class="bi bi-credit-card"></i>
            Thanh toán
          </label>
          <select v-model="filters.payment_method" @change="loadOrders" class="filter-select">
            <option value="">Tất cả phương thức</option>
            <option value="1">COD</option>
            <option value="2">VNPay</option>
            <option value="3">Chuyển khoản</option>
            <option value="4">QR Code</option>
          </select>
        </div>

        <div class="filter-item">
          <label class="filter-label">
            <i class="bi bi-cash"></i>
            TT Thanh toán
          </label>
          <select v-model="filters.payment_status" @change="loadOrders" class="filter-select">
            <option value="">Tất cả</option>
            <option value="1">Chưa Thanh Toán</option>
            <option value="2">Đã Thanh Toán</option>
          </select>
        </div>

        <div class="filter-item">
          <label class="filter-label">
            <i class="bi bi-calendar-range"></i>
            Từ ngày
          </label>
          <input type="date" v-model="filters.date_from" @change="loadOrders" class="filter-date">
        </div>

        <div class="filter-item">
          <label class="filter-label">
            <i class="bi bi-calendar-range"></i>
            Đến ngày
          </label>
          <input type="date" v-model="filters.date_to" @change="loadOrders" class="filter-date">
        </div>

        <button @click="clearFilters" class="clear-btn">
          <i class="bi bi-arrow-clockwise"></i>
          Làm mới
        </button>
      </div>
    </div>

    <div class="main-content">
      <div v-if="loading" class="loading-container">
        <div class="loading-spinner"></div>
        <p class="loading-text">Đang tải dữ liệu đơn hàng...</p>
      </div>

      <div v-else-if="error" class="error-container">
        <div class="error-icon">
          <i class="bi bi-exclamation-triangle"></i>
        </div>
        <h3 class="error-title">Có lỗi xảy ra</h3>
        <p class="error-message">{{ error }}</p>
        <button @click="loadOrders" class="retry-btn">
          <i class="bi bi-arrow-clockwise"></i>
          Thử lại
        </button>
      </div>

      <div v-else-if="!loading && orders.length === 0" class="empty-container">
        <div class="empty-icon">
          <i class="bi bi-inbox"></i>
        </div>
        <h3 class="empty-title">Không có đơn hàng nào</h3>
        <p class="empty-message">Không tìm thấy đơn hàng phù hợp với bộ lọc hiện tại</p>
        <button @click="clearFilters" class="empty-btn">
          <i class="bi bi-funnel"></i>
          Xóa bộ lọc
        </button>
      </div>

      <div v-else class="table-wrapper">
        <div v-if="selectedOrders.length > 0" class="bulk-actions">
          <div class="bulk-info">
            <i class="bi bi-check-square"></i>
            Đã chọn <strong>{{ selectedOrders.length }}</strong> đơn hàng
          </div>
          <div class="bulk-controls">
            <select v-model="bulkStatus" class="bulk-select">
              <option value="">Chọn trạng thái cập nhật</option>
              <option value="2">Xác nhận đơn hàng</option>
              <option value="3">Đang vận chuyển</option>
              <option value="4">Đã giao hàng</option>
              <option value="5">Hủy đơn hàng</option>
            </select>
            <button 
              @click="bulkUpdateStatus" 
              :disabled="!bulkStatus"
              class="bulk-apply-btn"
            >
              <i class="bi bi-check-all"></i>
              Áp dụng
            </button>
          </div>
        </div>

        <div class="data-table">
          <div class="table-header">
            <div class="th checkbox-col">
              <input 
                type="checkbox" 
                class="table-checkbox"
                @change="toggleSelectAll"
                :checked="isAllSelected"
              >
            </div>
            <div class="th">Mã ĐH</div>
            <div class="th">Khách hàng</div>
            <div class="th">Ngày đặt</div>
            <div class="th">Tổng tiền</div>
            <div class="th">Trạng thái</div>
            <div class="th">TT Thanh toán</div>
            <div class="th">PT Thanh toán</div>
            <div class="th">Thao tác</div>
          </div>

          <div class="table-body">
            <div 
              v-for="(order, index) in orders" 
              :key="order.id" 
              class="table-row"
              :style="{ animationDelay: `${index * 0.1}s` }"
            >
              <div class="td checkbox-col">
                <input 
                  type="checkbox" 
                  class="table-checkbox" 
                  :value="order.id"
                  v-model="selectedOrders"
                >
              </div>

              <div class="td" data-label="Mã đơn hàng">
                <div class="order-id-wrapper">
                  <div class="order-icon">
                    <i class="bi bi-receipt"></i>
                  </div>
                  <div class="order-details">
                    <span class="order-number">#{{ order.id }}</span>
                  </div>
                </div>
              </div>

              <div class="td" data-label="Khách hàng">
                <div class="customer-info">
                  <div class="customer-name">{{ order.user?.name || 'N/A' }}</div>
                  <div class="customer-email">{{ order.user?.email || 'N/A' }}</div>
                </div>
              </div>

              <div class="td" data-label="Ngày đặt">
                <span class="order-date">{{ formatDate(order.created_at) }}</span>
              </div>

              <div class="td" data-label="Tổng tiền">
                <span class="order-amount">{{ formatCurrency(order.total_amount) }}</span>
              </div>

              <div class="td" data-label="Trạng thái">
                <span :class="['status-badge', getStatusClass(order.status.code)]">
                  <i :class="getStatusIcon(order.status.code)"></i>
                  {{ order.status.text }}
                </span>
              </div>

              <div class="td" data-label="TT Thanh toán">
                <span :class="['payment-badge', getPaymentStatusClass(order.payment_status.code)]">
                  <i :class="order.payment_status.code === '2' ? 'bi-check-circle' : 'bi-x-circle'"></i>
                  {{ order.payment_status.text }}
                </span>
              </div>

              <div class="td" data-label="PT Thanh toán">
                <span :class="['method-badge', getPaymentMethodClass(order.payment_method.code)]">
                  {{ getPaymentMethodText(order.payment_method.code) }}
                </span>
              </div>

              <div class="td actions-col">
                <div class="action-buttons">
                  <div class="dropdown-wrapper" :class="{ active: showStatusDropdown === order.id }" v-if="getAvailableStatusTransitions(order.status.code).length > 0">
                    <button 
                      class="action-btn status-btn" 
                      @click.stop="openStatusDropdown(order.id, $event)"
                      :class="{ active: showStatusDropdown === order.id }"
                    >
                      <i class="bi bi-arrow-repeat"></i>
                    </button>
                    <div v-show="showStatusDropdown === order.id" class="dropdown-menu" @click.stop>
                      <button 
                        v-for="statusCode in getAvailableStatusTransitions(order.status.code)" 
                        :key="statusCode"
                        @click="updateOrderStatus(order.id, statusCode)" 
                        class="dropdown-item"
                      >
                        <i :class="getStatusIcon(statusCode)"></i>
                        {{ getStatusText(statusCode) }}
                      </button>
                    </div>
                  </div>

                  <button 
                    v-if="order.payment_status.code === '1'"
                    class="action-btn payment-btn" 
                    @click="updatePaymentStatus(order.id, '2')"
                    title="Đánh dấu đã thanh toán"
                  >
                    <i class="bi bi-credit-card-2-front"></i>
                  </button>

                  <button 
                    class="action-btn detail-btn" 
                    @click="showOrderDetail(order.id)" 
                    title="Xem chi tiết đơn hàng"
                  >
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="pagination-wrapper" v-if="pagination.last_page > 1">
          <div class="pagination-info">
            Hiển thị {{ ((pagination.current_page - 1) * pagination.per_page) + 1 }} - 
            {{ Math.min(pagination.current_page * pagination.per_page, pagination.total) }} 
            trong tổng số {{ pagination.total }} đơn hàng
          </div>
          <div class="pagination-controls">
            <button 
              class="page-btn prev-btn" 
              @click="goToPage(pagination.current_page - 1)" 
              :disabled="pagination.current_page === 1"
            >
              <i class="bi bi-chevron-left"></i>
              Trước
            </button>
            
            <div class="page-numbers">
              <button 
                v-for="page in visiblePages" 
                :key="page" 
                class="page-btn number-btn" 
                :class="{ active: page === pagination.current_page }"
                @click="goToPage(page)"
              >
                {{ page }}
              </button>
            </div>
            
            <button 
              class="page-btn next-btn" 
              @click="goToPage(pagination.current_page + 1)" 
              :disabled="pagination.current_page === pagination.last_page"
            >
              Sau
              <i class="bi bi-chevron-right"></i>
            </button>
          </div>
        </div>
      </div>
    </div>

    <div class="modal-overlay" :class="{ active: showDetail }" @click="closeOrderDetail">
      <div class="modal-container" @click.stop v-if="selectedOrder">
        <div class="modal-header">
          <div class="modal-title">
            <i class="bi bi-receipt-cutoff"></i>
            Chi tiết đơn hàng #{{ selectedOrder.id }}
          </div>
          <button class="modal-close-btn" @click="closeOrderDetail">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <div class="modal-content">
          <div class="order-info-grid">
            <div class="info-section">
              <h4 class="section-title">
                <i class="bi bi-info-circle"></i>
                Thông tin đơn hàng
              </h4>
              <div class="info-list">
                <div class="info-item">
                  <span class="info-label">Ngày đặt hàng:</span>
                  <span class="info-value">{{ formatDate(selectedOrder.created_at) }}</span>
                </div>
                <div class="info-item">
                  <span class="info-label">Tổng tiền:</span>
                  <span class="info-value amount">{{ formatCurrency(selectedOrder.total_amount) }}</span>
                </div>
                <div class="info-item">
                  <span class="info-label">Trạng thái:</span>
                  <span :class="['status-badge', getStatusClass(selectedOrder.status.code)]">
                    <i :class="getStatusIcon(selectedOrder.status.code)"></i>
                    {{ selectedOrder.status.text }}
                  </span>
                </div>
                <div class="info-item">
                  <span class="info-label">Thanh toán:</span>
                  <span :class="['payment-badge', getPaymentStatusClass(selectedOrder.payment_status.code)]">
                    <i :class="selectedOrder.payment_status.code === '2' ? 'bi-check-circle' : 'bi-x-circle'"></i>
                    {{ selectedOrder.payment_status.text }}
                  </span>
                </div>
                <div class="info-item">
                  <span class="info-label">Phương thức:</span>
                  <span :class="['method-badge', getPaymentMethodClass(selectedOrder.payment_method.code)]">
                    {{ getPaymentMethodText(selectedOrder.payment_method.code) }}
                  </span>
                </div>
                <div class="info-item" v-if="selectedOrder.note">
                  <span class="info-label">Ghi chú:</span>
                  <span class="info-value note">{{ selectedOrder.note }}</span>
                </div>
              </div>
            </div>

            <div class="info-section">
              <h4 class="section-title">
                <i class="bi bi-person"></i>
                Thông tin khách hàng
              </h4>
              <div class="info-list">
                <div class="info-item">
                  <span class="info-label">Tên khách hàng:</span>
                  <span class="info-value">{{ selectedOrder.user?.name || 'N/A' }}</span>
                </div>
                <div class="info-item">
                  <span class="info-label">Email:</span>
                  <span class="info-value">{{ selectedOrder.user?.email || 'N/A' }}</span>
                </div>
                <div class="info-item">
                  <span class="info-label">Người nhận:</span>
                  <span class="info-value">{{ selectedOrder.shipping_address?.consignee || 'N/A' }}</span>
                </div>
                <div class="info-item">
                  <span class="info-label">Số điện thoại:</span>
                  <span class="info-value">{{ selectedOrder.shipping_address?.phone || 'N/A' }}</span>
                </div>
                <div class="info-item">
                  <span class="info-label">Địa chỉ giao hàng:</span>
                  <span class="info-value address">{{ selectedOrder.shipping_address?.address || 'N/A' }}</span>
                </div>
              </div>
            </div>
          </div>

          <div class="items-section">
            <h4 class="section-title">
              <i class="bi bi-bag"></i>
              Sản phẩm đã đặt ({{ selectedOrder.order_items?.length || 0 }} sản phẩm)
            </h4>
            <div class="items-table">
              <div class="items-header">
                <div class="item-th">Sản phẩm</div>
                <div class="item-th">Kích thước</div>
                <div class="item-th">Đơn giá</div>
                <div class="item-th">Số lượng</div>
                <div class="item-th">Thành tiền</div>
              </div>
              
              <div class="items-body">
                <div v-for="item in selectedOrder.order_items" :key="item.id" class="item-row">
                  <div class="item-td product-name" data-label="Sản phẩm">{{ item.product?.product_name || 'N/A' }}</div>
                  <div class="item-td" data-label="Kích thước">{{ item.variant?.size || 'N/A' }}</div>
                  <div class="item-td price" data-label="Đơn giá">{{ formatCurrency(item.price) }}</div>
                  <div class="item-td quantity" data-label="Số lượng">{{ item.quantity }}</div>
                  <div class="item-td total" data-label="Thành tiền">{{ formatCurrency(item.total_price) }}</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <div class="modal-actions" v-if="getAvailableStatusTransitions(selectedOrder.status.code).length > 0">
            <select v-model="modalStatusUpdate" class="modal-select">
              <option value="">Chọn trạng thái mới</option>
              <option 
                v-for="statusCode in getAvailableStatusTransitions(selectedOrder.status.code)" 
                :key="statusCode"
                :value="statusCode"
              >
                {{ getStatusText(statusCode) }}
              </option>
            </select>
            <button 
              @click="updateOrderStatusFromModal" 
              :disabled="!modalStatusUpdate"
              class="modal-btn primary"
            >
              <i class="bi bi-check-circle"></i>
              Cập nhật trạng thái
            </button>
          </div>
          <button class="modal-btn secondary" @click="closeOrderDetail">
            <i class="bi bi-x-circle"></i>
            Đóng
          </button>
        </div>
      </div>
    </div>

    <div class="modal-overlay" :class="{ active: showConfirmation }" @click="closeConfirmation">
      <div class="modal-container confirmation" @click.stop>
        <div class="modal-header">
          <div class="modal-title">
            <i class="bi bi-question-circle"></i>
            {{ confirmationTitle }}
          </div>
        </div>
        <div class="modal-content">
          <p class="confirmation-text">{{ confirmationMessage }}</p>
        </div>
        <div class="modal-footer">
          <button class="modal-btn secondary" @click="closeConfirmation">
            <i class="bi bi-x"></i>
            Hủy bỏ
          </button>
          <button class="modal-btn primary" @click="executeConfirmation">
            <i class="bi bi-check"></i>
            Xác nhận
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
export default {
  name: 'OrderManagement',
  data() {
    return {
      api: null,
      orders: [],
      stats: {
        total_orders: 0,
        pending_orders: 0,
        confirmed_orders: 0,
        delivered_orders: 0,
        cancelled_orders: 0 // Sửa từ returned_orders thành cancelled_orders
      },
      pagination: {
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 0
      },
      filters: {
        search: '',
        status: '',
        payment_method: '',
        payment_status: '',
        date_from: '',
        date_to: '',
        per_page: 15
      },
      selectedOrders: [],
      bulkStatus: '',
      loading: false,
      error: null,
      showDetail: false,
      selectedOrder: null,
      showStatusDropdown: null,
      showConfirmation: false,
      confirmationTitle: '',
      confirmationMessage: '',
      confirmationAction: null,
      modalStatusUpdate: '',
      notification: {
        show: false,
        type: 'success',
        message: ''
      },
      searchTimeout: null
    }
  },
  computed: {
    isAllSelected() {
      return this.orders.length > 0 && this.selectedOrders.length === this.orders.length
    },
    visiblePages() {
      const pages = []
      const current = this.pagination.current_page
      const last = this.pagination.last_page
      
      for (let i = Math.max(1, current - 2); i <= Math.min(last, current + 2); i++) {
        pages.push(i)
      }
      
      return pages
    },

  },
  mounted() {
    this.setupApi()
    this.loadStats()
    this.loadOrders()
    
    this.closeDropdownHandler = (e) => {
      if (!e.target.closest('.dropdown-wrapper')) {
        this.showStatusDropdown = null
      }
    }
    document.addEventListener('click', this.closeDropdownHandler)
  },

  beforeUnmount() {
    if (this.closeDropdownHandler) {
      document.removeEventListener('click', this.closeDropdownHandler)
    }
  },
  methods: {
    openStatusDropdown(orderId, event) {
      const buttonEl = event.currentTarget
      if (!buttonEl) return
      
      if (this.showStatusDropdown && this.showStatusDropdown !== orderId) {
        this.showStatusDropdown = null
      }
      
      if (this.showStatusDropdown === orderId) {
        this.showStatusDropdown = null
      } else {
        this.showStatusDropdown = orderId
      }
    },
    setupApi() {
      const getToken = () => {
        return localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token')
      }

      const axiosInstance = window.axios || axios

      this.api = axiosInstance.create({
        baseURL: 'http://localhost:8000/api',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json'
        }
      })

      this.api.interceptors.request.use(config => {
        const token = getToken()
        if (token) {
          config.headers.Authorization = `Bearer ${token}`
        }
        return config
      })

      this.api.interceptors.response.use(
        response => {
          console.log('API Response:', response.data)
          return response
        },
        error => {
          console.error('API Error:', error.response?.data || error.message)
          return Promise.reject(error)
        }
      )
    },

    async loadStats() {
      try {
        const response = await this.api.get('/admin/orders/stats')
        if (response.data.success) {
          this.stats = response.data.data
        }
      } catch (error) {
        console.error('Error loading stats:', error)
      }
    },

    async loadOrders(page = 1) {
      this.loading = true
      this.error = null
      
      try {
        const params = {
          page,
          per_page: this.filters.per_page,
          ...this.filters
        }
        
        Object.keys(params).forEach(key => {
          if (params[key] === '' || params[key] === null || params[key] === undefined) {
            delete params[key]
          }
        })

        const response = await this.api.get('/admin/orders', { params })
        
        if (response.data.success) {
          this.orders = response.data.data
          this.pagination = response.data.meta
          this.selectedOrders = []
        } else {
          throw new Error(response.data.message || 'Có lỗi xảy ra')
        }
      } catch (error) {
        this.error = error.response?.data?.message || error.message || 'Có lỗi xảy ra khi tải dữ liệu'
        this.orders = []
      } finally {
        this.loading = false
      }
    },

    debounceSearch() {
      clearTimeout(this.searchTimeout)
      this.searchTimeout = setTimeout(() => {
        this.loadOrders(1)
      }, 500)
    },

    clearFilters() {
      this.filters = {
        search: '',
        status: '',
        payment_method: '',
        payment_status: '',
        date_from: '',
        date_to: '',
        per_page: 15
      }
      this.loadOrders(1)
    },

    toggleSelectAll() {
      if (this.isAllSelected) {
        this.selectedOrders = []
      } else {
        this.selectedOrders = this.orders.map(order => order.id)
      }
    },

    async showOrderDetail(orderId) {
      try {
        const response = await this.api.get(`/admin/orders/${orderId}`)
        if (response.data.success) {
          this.selectedOrder = response.data.data
          this.showDetail = true
          this.modalStatusUpdate = ''
          document.body.style.overflow = 'hidden'
        }
      } catch (error) {
        this.showNotification('error', 'Không thể tải chi tiết đơn hàng')
      }
    },

    closeOrderDetail() {
      this.showDetail = false
      this.selectedOrder = null
      this.modalStatusUpdate = ''
      document.body.style.overflow = ''
    },

    toggleStatusDropdown(orderId) {
      if (this.showStatusDropdown && this.showStatusDropdown !== orderId) {
        this.showStatusDropdown = null
      }
      if (this.showStatusDropdown === orderId) {
        this.showStatusDropdown = null
        this.dropdownCoords = null
      } else {
        this.showStatusDropdown = orderId
      }
    },

    async updateOrderStatus(orderId, status, note = '') {
      try {
        this.showStatusDropdown = null
        
        const response = await this.api.patch(`/admin/orders/${orderId}/status`, {
          status,
          note
        })
        
        if (response.data.success) {
          this.showNotification('success', 'Cập nhật trạng thái thành công')
          this.loadOrders(this.pagination.current_page)
          this.loadStats()
          if (this.selectedOrder && this.selectedOrder.id === orderId) {
            this.selectedOrder = response.data.data
          }
        }
      } catch (error) {
        this.showNotification('error', error.response?.data?.message || 'Có lỗi xảy ra')
      }
    },

    async updatePaymentStatus(orderId, paymentStatus) {
      try {
        const response = await this.api.patch(`/admin/orders/${orderId}/payment-status`, {
          payment_status: paymentStatus
        })
        
        if (response.data.success) {
          this.showNotification('success', 'Cập nhật trạng thái thanh toán thành công')
          this.loadOrders(this.pagination.current_page)
          this.loadStats()
        }
      } catch (error) {
        this.showNotification('error', error.response?.data?.message || 'Có lỗi xảy ra')
      }
    },

    updateOrderStatusFromModal() {
      if (this.modalStatusUpdate && this.selectedOrder) {
        this.updateOrderStatus(this.selectedOrder.id, this.modalStatusUpdate)
      }
    },

    async bulkUpdateStatus() {
      if (!this.bulkStatus || this.selectedOrders.length === 0) return

      this.confirmationTitle = 'Xác nhận cập nhật hàng loạt'
      this.confirmationMessage = `Bạn có chắc chắn muốn cập nhật trạng thái của ${this.selectedOrders.length} đơn hàng sang "${this.getStatusText(this.bulkStatus)}"?`
      this.confirmationAction = async () => {
        try {
          const response = await this.api.patch('/admin/orders/bulk/update-status', {
            order_ids: this.selectedOrders,
            status: this.bulkStatus
          })
          
          if (response.data.success) {
            this.showNotification('success', response.data.message)
            if (response.data.data.errors && response.data.data.errors.length > 0) {
              console.warn('Some orders could not be updated:', response.data.data.errors)
            }
            this.loadOrders(this.pagination.current_page)
            this.loadStats()
            this.selectedOrders = []
            this.bulkStatus = ''
          }
        } catch (error) {
          this.showNotification('error', error.response?.data?.message || 'Có lỗi xảy ra')
        }
      }
      this.showConfirmation = true
    },

    goToPage(page) {
      if (page >= 1 && page <= this.pagination.last_page) {
        this.loadOrders(page)
      }
    },

    getStatusClass(status) {
      const classes = {
        '1': 'status-pending',
        '2': 'status-confirmed', 
        '3': 'status-shipping',
        '4': 'status-delivered',
        '5': 'status-cancelled' 
      }
      return classes[status] || 'status-pending'
    },

    getPaymentStatusClass(status) {
      return status === '2' ? 'payment-paid' : 'payment-unpaid'
    },

    getPaymentMethodClass(method) {
      const classes = {
        '1': 'cod',
        '2': 'vnpay',
        '3': 'transfer',
        '4': 'qr'
      }
      return classes[method] || 'cod'
    },

    getStatusText(status) {
      const statuses = {
        '1': 'Chờ xác nhận',
        '2': 'Xác nhận',
        '3': 'Đã vận chuyển', 
        '4': 'Đã giao',
        '5': 'Hủy' // Sửa từ 'Hủy đơn' thành 'Đã hủy'
      }
      return statuses[status] || 'Không xác định'
    },

    getStatusIcon(status) {
      const icons = {
        '1': 'bi-clock',
        '2': 'bi-check-circle',
        '3': 'bi-truck', 
        '4': 'bi-check-circle-fill',
        '5': 'bi-x-circle'
      }
      return icons[status] || 'bi-question-circle'
    },

    // Cập nhật logic transitions cho admin
    getAvailableStatusTransitions(currentStatus) {
      console.log('getAvailableStatusTransitions called with currentStatus:', currentStatus)
      
      // Logic chuyển trạng thái cho admin:
      // 1 (Chờ xác nhận) -> 2 (Xác nhận) hoặc 5 (Hủy)
      // 2 (Xác nhận) -> 3 (Đã vận chuyển) hoặc 5 (Hủy)
      // 3 (Đã vận chuyển) -> 4 (Đã giao) (không cho phép hủy khi đang vận chuyển)
      // 4 (Đã giao) -> không thể chuyển
      // 5 (Đã hủy) -> không thể chuyển
      
      const transitions = {
        '1': ['2', '5'], // Chờ xác nhận -> Xác nhận hoặc Hủy
        '2': ['3', '5'], // Xác nhận -> Vận chuyển hoặc Hủy
        '3': ['4'],      // Đã vận chuyển -> Đã giao (không cho phép hủy)
        '4': [],         // Đã giao -> không thể chuyển
        '5': []          // Đã hủy -> không thể chuyển
      }
      
      const result = transitions[currentStatus] || []
      console.log('Available transitions for status', currentStatus, ':', result)
      return result
    },

    getPaymentMethodText(methodCode) {
      const methods = {
        '1': 'COD',
        '2': 'VNPay',
        '3': 'Chuyển khoản',
        '4': 'QR Code'
      }
      return methods[methodCode] || 'N/A'
    },

    formatDate(dateString) {
      if (!dateString) return 'N/A'
      const date = new Date(dateString)
      return date.toLocaleDateString('vi-VN', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
      })
    },

    formatCurrency(amount) {
      if (!amount) return '0 ₫'
      const numAmount = typeof amount === 'string' ? parseFloat(amount) : amount
      return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
      }).format(numAmount)
    },

    showNotification(type, message) {
      this.notification = {
        show: true,
        type,
        message
      }
      setTimeout(() => {
        this.closeNotification()
      }, 5000)
    },

    closeNotification() {
      this.notification.show = false
    },

    getNotificationIcon(type) {
      const icons = {
        success: 'bi-check-circle',
        error: 'bi-exclamation-triangle',
        warning: 'bi-exclamation-triangle',
        info: 'bi-info-circle'
      }
      return icons[type] || 'bi-info-circle'
    },

    closeConfirmation() {
      this.showConfirmation = false
      this.confirmationAction = null
    },

    executeConfirmation() {
      if (this.confirmationAction) {
        this.confirmationAction()
      }
      this.closeConfirmation()
    }
  }
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

.order-management {
  min-height: 100vh;
  background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  color: #1e293b;
  padding: 24px;
  max-width: 100%;
  margin: 0 auto;
}

.page-header {
  background: white;
  border-radius: 20px;
  padding: 32px;
  margin-bottom: 24px;
  box-shadow: 0 4px 20px rgba(255, 121, 0, 0.08);
  border: 1px solid rgba(255, 121, 0, 0.1);
}

.header-content {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 32px;
  flex-wrap: wrap;
}

.title-section {
  flex: 1;
  min-width: 300px;
}

.page-title {
  font-size: 32px;
  font-weight: 700;
  color: #ff7900;
  margin: 0 0 8px 0;
  display: flex;
  align-items: center;
  gap: 12px;
}

.page-title i {
  font-size: 28px;
}

.page-subtitle {
  font-size: 16px;
  color: #64748b;
  margin: 0;
  font-weight: 400;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 16px;
  flex: 2;
  min-width: 400px;
}

.stat-item {
  background: linear-gradient(135deg, #fff7f0 0%, #ffede0 100%);
  border: 1px solid rgba(255, 121, 0, 0.2);
  border-radius: 16px;
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 16px;
  transition: all 0.3s ease;
}

.stat-item:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(255, 121, 0, 0.15);
}

.stat-icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  background: #ff7900;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 20px;
  flex-shrink: 0;
}

.stat-icon.pending {
  background: linear-gradient(135deg, #f59e0b, #d97706);
}

.stat-icon.confirmed {
  background: linear-gradient(135deg, #10b981, #059669);
}

.stat-icon.delivered {
  background: linear-gradient(135deg, #3b82f6, #2563eb);
}

.stat-number {
  font-size: 24px;
  font-weight: 700;
  color: #ff7900;
  line-height: 1;
  margin-bottom: 4px;
}

.stat-label {
  font-size: 13px;
  color: #64748b;
  font-weight: 500;
}

.notification-wrapper {
  position: fixed;
  top: 24px;
  right: 24px;
  z-index: 10000;
}

.notification {
  background: white;
  border-radius: 12px;
  padding: 16px 20px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
  border-left: 4px solid #ff7900;
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 300px;
  max-width: 400px;
  animation: slideInRight 0.3s ease-out;
}

.notification.success {
  border-left-color: #10b981;
}

.notification.error {
  border-left-color: #ef4444;
}

.notification.warning {
  border-left-color: #f59e0b;
}

.notification-icon {
  font-size: 18px;
  color: #ff7900;
}

.notification.success .notification-icon {
  color: #10b981;
}

.notification.error .notification-icon {
  color: #ef4444;
}

.notification.warning .notification-icon {
  color: #f59e0b;
}

.notification-message {
  flex: 1;
  font-weight: 500;
  color: #1e293b;
}

.notification-close {
  background: none;
  border: none;
  color: #94a3b8;
  cursor: pointer;
  padding: 4px;
  border-radius: 6px;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.notification-close:hover {
  background: #f1f5f9;
  color: #64748b;
}

@keyframes slideInRight {
  from {
    opacity: 0;
    transform: translateX(100px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

.filters-container {
  background: white;
  border-radius: 16px;
  padding: 20px;
  margin-bottom: 20px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
  border: 1px solid #e2e8f0;
}

.filters-main-row {
  display: flex;
  align-items: flex-end;
  gap: 12px;
  flex-wrap: nowrap;
}

.search-wrapper {
  flex: 1;
  min-width: 200px;
  flex-shrink: 1;
}

.search-input-group {
  position: relative;
}

.search-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #ff7900;
  font-size: 14px;
  z-index: 2;
}

.search-input {
  width: 100%;
  padding: 10px 14px 10px 40px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 13px;
  background: #f9fafb;
  transition: all 0.2s ease;
  font-weight: 400;
}

.search-input:focus {
  outline: none;
  border-color: #ff7900;
  background: white;
  box-shadow: 0 0 0 2px rgba(255, 121, 0, 0.1);
}

.filter-item {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 120px;
  flex-shrink: 0;
}

.filter-label {
  font-size: 10px;
  font-weight: 500;
  color: #6b7280;
  display: flex;
  align-items: center;
  gap: 4px;
}

.filter-label i {
  color: #ff7900;
  font-size: 11px;
}

.filter-select,
.filter-date {
  padding: 8px 10px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  background: white;
  font-size: 12px;
  font-weight: 400;
  color: #374151;
  transition: all 0.2s ease;
  cursor: pointer;
}

.filter-select:focus,
.filter-date:focus {
  outline: none;
  border-color: #ff7900;
  box-shadow: 0 0 0 2px rgba(255, 121, 0, 0.1);
}

.clear-btn {
  padding: 8px 12px;
  background: #ff7900;
  color: white;
  border: none;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  gap: 4px;
  height: fit-content;
  white-space: nowrap;
  flex-shrink: 0;
}

.clear-btn:hover {
  background: #e66b00;
}

.main-content {
  background: white;
  border-radius: 20px;
  box-shadow: 0 4px 20px rgba(255, 121, 0, 0.08);
  border: 1px solid rgba(255, 121, 0, 0.1);
  position: relative;
  z-index: 1;
  width: 100%;
  overflow: visible;
}

.loading-container,
.error-container,
.empty-container {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 80px 40px;
  text-align: center;
}

.loading-spinner {
  width: 48px;
  height: 48px;
  border: 4px solid #f1f5f9;
  border-top: 4px solid #ff7900;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin-bottom: 20px;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.loading-text {
  font-size: 16px;
  color: #64748b;
  font-weight: 500;
  margin: 0;
}

.error-icon,
.empty-icon {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 20px;
  font-size: 32px;
}

.error-icon {
  background: linear-gradient(135deg, #fee2e2, #fecaca);
  color: #dc2626;
}

.empty-icon {
  background: linear-gradient(135deg, #fff7f0, #ffede0);
  color: #ff7900;
}

.error-title,
.empty-title {
  font-size: 20px;
  font-weight: 600;
  color: #1e293b;
  margin: 0 0 8px 0;
}

.error-message,
.empty-message {
  font-size: 14px;
  color: #64748b;
  margin: 0 0 24px 0;
  max-width: 400px;
}

.retry-btn,
.empty-btn {
  padding: 12px 24px;
  background: linear-gradient(135deg, #ff7900, #e66b00);
  color: white;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.retry-btn:hover,
.empty-btn:hover {
  background: linear-gradient(135deg, #e66b00, #cc5500);
  transform: translateY(-1px);
}

.bulk-actions {
  background: linear-gradient(135deg, #fff7f0, #ffede0);
  border-bottom: 1px solid rgba(255, 121, 0, 0.2);
  padding: 16px 24px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  flex-wrap: wrap;
}

.bulk-info {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 600;
  color: #ff7900;
  font-size: 14px;
}

.bulk-info i {
  font-size: 16px;
}

.bulk-controls {
  display: flex;
  align-items: center;
  gap: 12px;
}

.bulk-select {
  padding: 10px 14px;
  border: 2px solid #e2e8f0;
  border-radius: 8px;
  background: white;
  font-size: 13px;
  font-weight: 500;
  min-width: 180px;
}

.bulk-apply-btn {
  padding: 10px 16px;
  background: linear-gradient(135deg, #10b981, #059669);
  color: white;
  border: none;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 6px;
}

.bulk-apply-btn:disabled {
  background: #d1d5db;
  cursor: not-allowed;
}

.bulk-apply-btn:not(:disabled):hover {
  background: linear-gradient(135deg, #059669, #047857);
  transform: translateY(-1px);
}

.table-wrapper {
  width: 100%;
  position: relative;
  overflow-x: auto;
  overflow-y: visible;
  z-index: 1;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.data-table {
  width: 100%;
  min-width: 1200px; /* Đảm bảo bảng có độ rộng tối thiểu */
  display: block;
  overflow: visible;
  position: relative;
}

.table-header {
  display: grid;
  grid-template-columns: 50px 100px 250px 120px 130px 140px 150px 130px 150px;
  gap: 12px;
  padding: 16px 24px;
  background: linear-gradient(135deg, #ff7900, #e66b00);
  color: white;
  font-weight: 600;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  align-items: center;
}

.table-body {
  background: white;
}

/* Override mọi style có thể conflict */
.table-wrapper,
.data-table,
.table-body,
.main-content {
  overflow: visible !important;
  z-index: auto !important;
  position: relative;
}

.table-row {
  display: grid;
  grid-template-columns: 50px 100px 250px 120px 130px 140px 150px 130px 150px;
  gap: 12px;
  padding: 16px 24px;
  border-bottom: 1px solid #f1f5f9;
  align-items: center;
  transition: all 0.3s ease;
  animation: fadeInUp 0.6s ease-out forwards;
  opacity: 0;
  position: relative;
  overflow: visible !important;
  z-index: 1;
}

@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.table-row:hover {
  background: rgba(255, 121, 0, 0.03);
  z-index: 5;
}

.table-row:hover .dropdown-wrapper {
  z-index: 10001;
}

.th,
.td {
  display: flex;
  align-items: center;
  font-size: 13px;
  word-wrap: break-word;
  overflow: visible;
}

.checkbox-col {
  justify-content: center;
}

.actions-col {
  position: relative;
  overflow: visible !important;
  z-index: 10;
}

/* Đảm bảo dropdown không bị cắt */
.table-row {
  overflow: visible !important;
}

.table-body {
  overflow: visible !important;
}

.data-table {
  overflow: visible !important;
}

.table-checkbox {
  width: 18px;
  height: 18px;
  border: 2px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  transition: all 0.3s ease;
  appearance: none;
  position: relative;
}

.table-checkbox:checked {
  background: #ff7900;
  border-color: #ff7900;
}

.table-checkbox:checked::after {
  content: '✓';
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  color: white;
  font-weight: bold;
  font-size: 12px;
}

.order-id-wrapper {
  display: flex;
  align-items: center;
  gap: 8px;
}

.order-icon {
  width: 26px;
  height: 26px;
  background: linear-gradient(135deg, #fff7f0, #ffede0);
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #ff7900;
  font-size: 12px;
  flex-shrink: 0;
}

.order-number {
  font-weight: 700;
  color: #1e293b;
  font-size: 13px;
}

.customer-info {
  display: flex;
  flex-direction: column;
  gap: 2px;
  overflow: hidden;
}

.customer-name {
  font-weight: 600;
  color: #1e293b;
  font-size: 13px;
  line-height: 1.2;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 200px;
}

.customer-email {
  font-size: 11px;
  color: #64748b;
  line-height: 1.2;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 200px;
}

.order-date {
  font-weight: 500;
  color: #1e293b;
  font-size: 12px;
}

.order-amount {
  font-weight: 700;
  color: #059669;
  font-size: 13px;
}

.status-badge,
.payment-badge,
.method-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 6px 10px;
  border-radius: 12px;
  font-size: 10px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  white-space: nowrap;
  border: 1px solid transparent;
  max-width: 100%;
  overflow: hidden;
}

.status-badge.status-pending {
  background: linear-gradient(135deg, #fef3c7, #fde68a);
  color: #92400e;
  border-color: #f59e0b;
}

.status-badge.status-confirmed {
  background: linear-gradient(135deg, #d1fae5, #a7f3d0);
  color: #065f46;
  border-color: #10b981;
}

.status-badge.status-shipping {
  background: linear-gradient(135deg, #dbeafe, #bfdbfe);
  color: #1e40af;
  border-color: #3b82f6;
}

.status-badge.status-delivered {
  background: linear-gradient(135deg, #d1fae5, #a7f3d0);
  color: #065f46;
  border-color: #10b981;
}

.status-badge.status-cancelled {
  background: linear-gradient(135deg, #fee2e2, #fecaca);
  color: #991b1b;
  border-color: #ef4444;
}

.payment-badge.payment-paid {
  background: linear-gradient(135deg, #d1fae5, #a7f3d0);
  color: #065f46;
  border-color: #10b981;
}

.payment-badge.payment-unpaid {
  background: linear-gradient(135deg, #fee2e2, #fecaca);
  color: #991b1b;
  border-color: #ef4444;
}

.method-badge {
  background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
  color: #475569;
  border-color: #cbd5e1;
  font-size: 9px;
}

.method-badge.cod {
  background: linear-gradient(135deg, #fef3c7, #fde68a);
  color: #92400e;
  border-color: #f59e0b;
}

.method-badge.transfer {
  background: linear-gradient(135deg, #d1fae5, #a7f3d0);
  color: #065f46;
  border-color: #10b981;
}

.method-badge.vnpay {
  background: linear-gradient(135deg, #e0f2fe, #bae6fd);
  color: #0c4a6e;
  border-color: #0ea5e9;
}

.method-badge.qr {
  background: linear-gradient(135deg, #dbeafe, #bfdbfe);
  color: #1e40af;
  border-color: #3b82f6;
}

.action-buttons {
  display: flex;
  gap: 4px;
  align-items: center;
  justify-content: center;
}

.action-btn {
  width: 28px;
  height: 28px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  transition: all 0.2s ease;
  position: relative;
}

.status-btn {
  background: #fff7f0;
  color: #ff7900;
  border: 1px solid rgba(255, 121, 0, 0.2);
}

.status-btn:hover,
.status-btn.active {
  background: #ff7900;
  color: white;
}

.payment-btn {
  background: #f0fdf4;
  color: #059669;
  border: 1px solid rgba(5, 150, 105, 0.2);
}

.payment-btn:hover {
  background: #059669;
  color: white;
}

.detail-btn {
  background: #f8fafc;
  color: #64748b;
  border: 1px solid rgba(100, 116, 139, 0.2);
}

.detail-btn:hover {
  background: #64748b;
  color: white;
}

/* Dropdown wrapper */
.dropdown-wrapper {
  position: relative;
  display: inline-block;
}

.dropdown-menu {
  position: absolute;
  top: 100%;
  right: 0;
  background: white;
  border: 1px solid #ff7900;
  border-radius: 8px;
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
  min-width: 160px;
  padding: 4px 0;
  margin-top: 4px;
  z-index: 10000;
  animation: dropdownFadeIn 0.2s ease-out;
  transform-origin: top right;
}

@keyframes dropdownFadeIn {
  from {
    opacity: 0;
    transform: scale(0.95) translateY(-5px);
  }
  to {
    opacity: 1;
    transform: scale(1) translateY(0);
  }
}

.dropdown-item {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  padding: 8px 12px;
  border: none;
  background: none;
  text-align: left;
  font-size: 12px;
  color: #1e293b;
  cursor: pointer;
  transition: all 0.2s ease;
  font-weight: 500;
  white-space: nowrap;
  border-radius: 6px;
  margin: 1px 6px;
}

.dropdown-item:hover {
  background: linear-gradient(135deg, #fff7f0, #ffede0);
  color: #ff7900;
  transform: translateX(4px);
}

.dropdown-item:active {
  transform: translateX(4px) scale(0.98);
}

.dropdown-item i {
  width: 14px;
  font-size: 12px;
}

/* Thêm overlay cho mobile */
@media (max-width: 768px) {
  .dropdown-menu::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: -1;
  }
  
  .dropdown-item {
    margin: 1px 8px;
    padding: 12px 16px;
    font-size: 14px;
  }
  
  .dropdown-item:hover {
    transform: none;
  }
  
  .dropdown-item:active {
    transform: scale(0.98);
  }
}

/* Status Action Modal Style */
.status-action-modal {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 999999;
  opacity: 0;
  visibility: hidden;
  transition: all 0.3s ease;
}

.status-action-modal.active {
  opacity: 1;
  visibility: visible;
}

.status-action-content {
  background: white;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  border: 2px solid #ff7900;
  min-width: 300px;
  max-width: 400px;
  transform: scale(0.9) translateY(30px);
  transition: transform 0.3s ease;
}

.status-action-modal.active .status-action-content {
  transform: scale(1) translateY(0);
}

.status-action-header {
  text-align: center;
  margin-bottom: 20px;
}

.status-action-title {
  font-size: 18px;
  font-weight: 700;
  color: #ff7900;
  margin: 0 0 8px 0;
}

.status-action-subtitle {
  font-size: 14px;
  color: #64748b;
  margin: 0;
}

.status-action-buttons {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.status-action-btn {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  padding: 16px 20px;
  border: 2px solid #e2e8f0;
  border-radius: 12px;
  background: white;
  color: #1e293b;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  transition: all 0.3s ease;
  text-align: left;
}

.status-action-btn:hover {
  border-color: #ff7900;
  background: linear-gradient(135deg, #fff7f0, #ffede0);
  color: #ff7900;
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(255, 121, 0, 0.15);
}

.status-action-btn i {
  width: 20px;
  font-size: 16px;
  color: #ff7900;
}

.status-action-close {
  margin-top: 16px;
  padding: 12px 20px;
  background: #64748b;
  color: white;
  border: none;
  border-radius: 10px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  transition: all 0.3s ease;
  width: 100%;
}

.status-action-close:hover {
  background: #475569;
  transform: translateY(-1px);
}

.pagination-wrapper {
  padding: 24px;
  border-top: 1px solid #f1f5f9;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  flex-wrap: wrap;
}

.pagination-info {
  font-size: 14px;
  color: #64748b;
  font-weight: 500;
}

.pagination-controls {
  display: flex;
  align-items: center;
  gap: 8px;
}

.page-btn {
  padding: 8px 12px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: white;
  color: #64748b;
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 6px;
}

.page-btn:hover:not(:disabled) {
  background: #f8fafc;
  border-color: #ff7900;
  color: #ff7900;
}

.page-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.page-btn.active {
  background: linear-gradient(135deg, #ff7900, #e66b00);
  color: white;
  border-color: #ff7900;
}

.number-btn {
  min-width: 36px;
  justify-content: center;
}

.page-numbers {
  display: flex;
  gap: 4px;
}

.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background: rgba(0, 0, 0, 0.6);
  backdrop-filter: blur(8px);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 1000;
  padding: 20px;
  opacity: 0;
  visibility: hidden;
  transition: all 0.3s ease;
}

.modal-overlay.active {
  opacity: 1;
  visibility: visible;
}

.modal-container {
  background: white;
  border-radius: 20px;
  width: 100%;
  max-width: 900px;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  transform: scale(0.9) translateY(30px);
  transition: transform 0.3s ease;
}

.modal-overlay.active .modal-container {
  transform: scale(1) translateY(0);
}

.modal-container.confirmation {
  max-width: 500px;
}

.modal-header {
  padding: 24px 24px 0 24px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-bottom: 1px solid #f1f5f9;
  margin-bottom: 24px;
  padding-bottom: 20px;
}

.modal-title {
  font-size: 20px;
  font-weight: 700;
  color: #ff7900;
  display: flex;
  align-items: center;
  gap: 10px;
}

.modal-close-btn {
  width: 40px;
  height: 40px;
  border: none;
  border-radius: 10px;
  background: #f1f5f9;
  color: #64748b;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s ease;
  font-size: 16px;
}

.modal-close-btn:hover {
  background: #ef4444;
  color: white;
  transform: rotate(90deg);
}

.modal-content {
  padding: 0 24px;
}

.order-info-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 24px;
  margin-bottom: 32px;
}

.info-section {
  background: #f8fafc;
  border-radius: 12px;
  padding: 20px;
  border: 1px solid #e2e8f0;
}

.section-title {
  font-size: 16px;
  font-weight: 600;
  color: #ff7900;
  margin: 0 0 16px 0;
  display: flex;
  align-items: center;
  gap: 8px;
  padding-bottom: 8px;
  border-bottom: 2px solid #ff7900;
}

.info-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.info-item {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 16px;
  padding: 8px 0;
  border-bottom: 1px solid #f1f5f9;
  flex-wrap: wrap;
}

.info-item:last-child {
  border-bottom: none;
}

.info-label {
  font-weight: 600;
  color: #475569;
  font-size: 13px;
  flex-shrink: 0;
  min-width: 100px;
}

.info-value {
  font-weight: 500;
  color: #1e293b;
  font-size: 13px;
  text-align: right;
  word-wrap: break-word;
}

.info-value.amount {
  font-size: 16px;
  font-weight: 700;
  color: #ff7900;
}

.info-value.address {
  text-align: left;
  line-height: 1.4;
  word-break: break-word;
  max-width: 200px;
}

.info-value.note {
  text-align: left;
  color: #64748b;
  word-break: break-word;
  max-width: 200px;
}

.items-section {
  background: #f8fafc;
  border-radius: 12px;
  padding: 20px;
  border: 1px solid #e2e8f0;
  margin-bottom: 24px;
}

.items-table {
  background: white;
  border-radius: 8px;
  overflow: hidden;
  border: 1px solid #e2e8f0;
}

.items-header {
  display: grid;
  grid-template-columns: 2fr 1fr 1.2fr 1fr 1.2fr;
  gap: 16px;
  padding: 16px;
  background: linear-gradient(135deg, #ff7900, #e66b00);
  color: white;
  font-weight: 600;
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.items-body {
  display: flex;
  flex-direction: column;
}

.item-row {
  display: grid;
  grid-template-columns: 2fr 1fr 1.2fr 1fr 1.2fr;
  gap: 16px;
  padding: 16px;
  border-bottom: 1px solid #f1f5f9;
  align-items: center;
}

.item-row:last-child {
  border-bottom: none;
}

.item-row:hover {
  background: #fafafa;
}

.item-td {
  font-size: 13px;
  color: #1e293b;
  font-weight: 500;
}

.item-td.product-name {
  font-weight: 600;
  color: #1e293b;
}

.item-td.price,
.item-td.total {
  font-weight: 700;
  color: #059669;
}

.item-td.quantity {
  text-align: center;
  font-weight: 600;
}

.modal-footer {
  padding: 24px;
  border-top: 1px solid #f1f5f9;
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.modal-actions {
  display: flex;
  gap: 12px;
  align-items: center;
}

.modal-select {
  padding: 10px 14px;
  border: 2px solid #e2e8f0;
  border-radius: 8px;
  background: white;
  font-size: 13px;
  font-weight: 500;
  min-width: 180px;
}

.modal-btn {
  padding: 12px 20px;
  border: none;
  border-radius: 10px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.modal-btn.primary {
  background: linear-gradient(135deg, #ff7900, #e66b00);
  color: white;
}

.modal-btn.primary:hover:not(:disabled) {
  background: linear-gradient(135deg, #e66b00, #cc5500);
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(255, 121, 0, 0.3);
}

.modal-btn.secondary {
  background: linear-gradient(135deg, #64748b, #475569);
  color: white;
}

.modal-btn.secondary:hover {
  background: linear-gradient(135deg, #475569, #334155);
  transform: translateY(-1px);
}

.modal-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  transform: none !important;
}

.confirmation-text {
  font-size: 15px;
  color: #374151;
  line-height: 1.6;
  margin: 0;
  text-align: center;
  padding: 20px 0;
}

@media (min-width: 2560px) {
  .order-management {
    max-width: 100%;
    padding: 40px;
  }
  
  .table-header,
  .table-row {
    grid-template-columns: 70px 140px 350px 160px 180px 200px 220px 180px 200px;
    gap: 20px;
    padding: 24px 40px;
  }
  
  .customer-name,
  .customer-email {
    max-width: 320px;
  }
  
  .page-title {
    font-size: 40px;
  }
  
  .stats-grid {
    grid-template-columns: repeat(4, 1fr);
    min-width: 800px;
  }
  
  .stat-item {
    padding: 24px;
  }
  
  .stat-number {
    font-size: 28px;
  }
}

@media (min-width: 1920px) and (max-width: 2559px) {
  .order-management {
    max-width: 100%;
    padding: 32px;
  }
  
  .table-header,
  .table-row {
    grid-template-columns: 60px 120px 300px 140px 150px 160px 180px 150px 180px;
    gap: 16px;
    padding: 20px 32px;
  }
  
  .customer-name,
  .customer-email {
    max-width: 280px;
  }
  
  .page-title {
    font-size: 36px;
  }
  
  .stats-grid {
    grid-template-columns: repeat(4, 1fr);
    min-width: 600px;
  }
}

@media (min-width: 1440px) and (max-width: 1919px) {
  .order-management {
    max-width: 100%;
    padding: 28px;
  }
  
  .table-header,
  .table-row {
    grid-template-columns: 55px 110px 280px 130px 140px 150px 170px 140px 160px;
    gap: 14px;
    padding: 18px 28px;
  }
  
  .customer-name,
  .customer-email {
    max-width: 260px;
  }
  
  .page-title {
    font-size: 32px;
  }
  
  .stats-grid {
    grid-template-columns: repeat(4, 1fr);
    min-width: 500px;
  }
}

@media (min-width: 1366px) and (max-width: 1439px) {
  .table-header,
  .table-row {
    grid-template-columns: 50px 100px 260px 120px 130px 140px 160px 130px 150px;
    gap: 12px;
    padding: 16px 24px;
  }
  
  .customer-name,
  .customer-email {
    max-width: 240px;
  }
}

@media (max-width: 1600px) {
  .table-header,
  .table-row {
    grid-template-columns: 50px 100px 220px 120px 130px 140px 150px 130px 140px;
    gap: 12px;
  }
  
  .data-table {
    min-width: 1100px;
  }
}

@media (max-width: 1400px) {
  .table-header,
  .table-row {
    grid-template-columns: 45px 90px 200px 110px 120px 130px 140px 120px 130px;
    gap: 10px;
    padding: 14px 20px;
  }
  
  .customer-name,
  .customer-email {
    max-width: 180px;
  }
  
  .page-title {
    font-size: 28px;
  }
}

@media (max-width: 1200px) {
  .header-content {
    flex-direction: column;
    align-items: center;
    text-align: center;
  }

  .stats-grid {
    width: 100%;
    min-width: auto;
    grid-template-columns: repeat(2, 1fr);
  }

  .table-header,
  .table-row {
    grid-template-columns: 40px 80px 180px 100px 110px 120px 130px 110px 120px;
    gap: 8px;
    padding: 12px 16px;
  }

  .order-info-grid {
    grid-template-columns: 1fr;
    gap: 20px;
  }
  
  .customer-name,
  .customer-email {
    max-width: 160px;
  }
  
  .page-title {
    font-size: 26px;
  }
}

@media (max-width: 768px) {
  .order-management {
    padding: 16px;
  }

  .page-header,
  .filters-container,
  .main-content {
    border-radius: 12px;
    padding: 16px;
  }

  .page-title {
    font-size: 24px;
  }

  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .filters-main-row {
    flex-direction: column;
    align-items: stretch;
  }

  .search-wrapper {
    min-width: auto;
  }

  .filter-item {
    min-width: auto;
  }

  .table-header {
    display: none;
  }

  .table-row {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 16px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    margin-bottom: 8px;
    background: white;
  }

  .td {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 6px 0;
    border-bottom: 1px solid #f1f5f9;
  }

  .td:last-child {
    border-bottom: none;
  }

  .td::before {
    content: attr(data-label);
    font-weight: 600;
    color: #64748b;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    flex-shrink: 0;
    width: 120px;
  }

  .checkbox-col::before {
    display: none;
  }

  .actions-col {
    justify-content: center;
    padding-top: 8px;
    margin-top: 8px;
    border-top: 1px solid #f1f5f9;
  }

  .actions-col::before {
    display: none;
  }

  /* Mobile dropdown adjustments */
  .dropdown-menu {
    position: fixed;
    top: 50% !important;
    left: 50% !important;
    transform: translate(-50%, -50%) !important;
    right: auto !important;
    margin-top: 0 !important;
    max-width: 90vw;
    min-width: 200px;
    z-index: 10001;
  }

  .pagination-wrapper {
    flex-direction: column;
    gap: 16px;
  }

  .modal-container {
    margin: 10px;
    max-width: none;
    width: calc(100% - 20px);
  }

  .info-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
  }

  .info-label {
    min-width: auto;
    font-size: 12px;
  }

  .info-value {
    text-align: left;
    font-size: 12px;
  }

  .info-value.address,
  .info-value.note {
    max-width: 100%;
  }

  .items-header {
    display: none;
  }

  .item-row {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 12px;
  }

  .item-td {
    display: flex;
    justify-content: space-between;
    padding: 4px 0;
  }

  .item-td::before {
    content: attr(data-label);
    font-weight: 600;
    color: #64748b;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  .bulk-actions {
    flex-direction: column;
    gap: 12px;
    align-items: stretch;
  }

  .bulk-controls {
    justify-content: center;
  }
}

@media (max-width: 480px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }

  .stat-item {
    padding: 16px;
  }

  .page-title {
    font-size: 20px;
  }

  .page-title i {
    font-size: 18px;
  }

  .search-input-group {
    max-width: none;
  }

  .action-buttons {
    flex-wrap: wrap;
    justify-content: center;
  }

  .modal-footer {
    flex-direction: column;
    gap: 12px;
  }

  .modal-actions {
    width: 100%;
    justify-content: center;
  }

  .modal-select {
    min-width: auto;
    width: 100%;
  }
}

.table-row:nth-child(1) { animation-delay: 0.1s; }
.table-row:nth-child(2) { animation-delay: 0.2s; }
.table-row:nth-child(3) { animation-delay: 0.3s; }
.table-row:nth-child(4) { animation-delay: 0.4s; }
.table-row:nth-child(5) { animation-delay: 0.5s; }
.table-row:nth-child(6) { animation-delay: 0.6s; }
.table-row:nth-child(7) { animation-delay: 0.7s; }
.table-row:nth-child(8) { animation-delay: 0.8s; }
.table-row:nth-child(9) { animation-delay: 0.9s; }
.table-row:nth-child(10) { animation-delay: 1s; }

::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 4px;
}

::-webkit-scrollbar-thumb {
  background: linear-gradient(135deg, #ff7900, #e66b00);
  border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(135deg, #e66b00, #cc5500);
}

::-webkit-scrollbar-corner {
  background: #f1f5f9;
}

::selection {
  background: rgba(255, 121, 0, 0.2);
  color: #cc5500;
}

::-moz-selection {
  background: rgba(255, 121, 0, 0.2);
  color: #cc5500;
}

.search-input:focus-visible,
.filter-select:focus-visible,
.filter-date:focus-visible,
.table-checkbox:focus-visible,
.action-btn:focus-visible,
.modal-btn:focus-visible,
.modal-select:focus-visible {
  outline: 2px solid #ff7900;
  outline-offset: 2px;
}

.modal-btn.loading,
.bulk-apply-btn.loading,
.clear-btn.loading {
  position: relative;
  color: transparent !important;
  pointer-events: none;
}

.modal-btn.loading::after,
.bulk-apply-btn.loading::after,
.clear-btn.loading::after {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  width: 16px;
  height: 16px;
  margin: -8px 0 0 -8px;
  border: 2px solid transparent;
  border-top-color: currentColor;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  color: white;
}

.stat-item:hover .stat-icon {
  transform: scale(1.05);
}

.table-row:hover .order-icon {
  background: #ff7900;
  color: white;
}

@media print {
  .filters-container,
  .pagination-wrapper,
  .actions-col,
  .notification-wrapper,
  .modal-overlay,
  .bulk-actions {
    display: none !important;
  }

  .order-management {
    background: white !important;
    padding: 20px !important;
  }

  .page-header,
  .main-content {
    background: white !important;
    border: 1px solid #ddd !important;
    box-shadow: none !important;
  }

  .table-row {
    break-inside: avoid;
  }

  .page-title {
    color: #000 !important;
  }

  .stat-item {
    background: white !important;
    border: 1px solid #ddd !important;
  }
}

@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
  }
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

@media (prefers-contrast: high) {
  .status-badge,
  .payment-badge,
  .method-badge {
    border-width: 2px;
  }

  .action-btn {
    border-width: 2px;
  }

  .table-row:hover {
    background: #f0f0f0;
  }
}

/* Desktop Responsive Improvements */
@media (min-width: 1601px) {
  .filters-main-row {
    flex-wrap: nowrap;
    gap: 14px;
  }
  
  .search-wrapper {
    flex: 1;
    min-width: 250px;
  }
  
  .filter-item {
    flex-shrink: 0;
    min-width: 130px;
  }
  
  .clear-btn {
    flex-shrink: 0;
    white-space: nowrap;
  }
}

@media (max-width: 1600px) {
  .order-management {
    padding: 20px;
  }
  
  .table-header,
  .table-row {
    grid-template-columns: 45px 90px 200px 110px 120px 130px 140px 120px 130px;
    gap: 10px;
    padding: 14px 20px;
  }
  
  .customer-name,
  .customer-email {
    max-width: 180px;
  }
  
  .page-title {
    font-size: 28px;
  }
  
  .stats-grid {
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
  }
  
  .stat-item {
    padding: 16px;
  }
  
  .stat-number {
    font-size: 20px;
  }
  
  .filters-main-row {
    gap: 10px;
    flex-wrap: nowrap;
  }
  
  .filter-item {
    min-width: 110px;
    flex-shrink: 0;
  }
  
  .search-wrapper {
    min-width: 220px;
    flex: 1;
  }
  
  .clear-btn {
    flex-shrink: 0;
  }
  
  .data-table {
    min-width: 1100px;
  }
}

@media (max-width: 1400px) {
  .order-management {
    padding: 18px;
  }
  
  .table-header,
  .table-row {
    grid-template-columns: 40px 80px 180px 100px 110px 120px 130px 110px 120px;
    gap: 8px;
    padding: 12px 16px;
  }
  
  .customer-name,
  .customer-email {
    max-width: 160px;
  }
  
  .page-title {
    font-size: 26px;
  }
  
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
  }
  
  .stat-item {
    padding: 14px;
  }
  
  .stat-number {
    font-size: 18px;
  }
  
  .filters-main-row {
    gap: 8px;
    flex-wrap: nowrap;
  }
  
  .filter-item {
    min-width: 100px;
    flex-shrink: 0;
  }
  
  .search-wrapper {
    min-width: 200px;
    flex: 1;
  }
  
  .clear-btn {
    flex-shrink: 0;
  }
  
  .action-btn {
    width: 26px;
    height: 26px;
    font-size: 11px;
  }
  
  .status-badge,
  .payment-badge,
  .method-badge {
    padding: 4px 8px;
    font-size: 9px;
  }
  
  .data-table {
    min-width: 950px;
  }
}

@media (max-width: 1200px) {
  .order-management {
    padding: 16px;
  }
  
  .header-content {
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 20px;
  }
  
  .stats-grid {
    width: 100%;
    min-width: auto;
    grid-template-columns: repeat(2, 1fr);
  }
  
  .table-header,
  .table-row {
    grid-template-columns: 35px 70px 160px 90px 100px 110px 120px 100px 110px;
    gap: 6px;
    padding: 10px 12px;
  }
  
  .customer-name,
  .customer-email {
    max-width: 140px;
  }
  
  .page-title {
    font-size: 24px;
  }
  
  .order-info-grid {
    grid-template-columns: 1fr;
    gap: 20px;
  }
  
  .filters-main-row {
    flex-wrap: nowrap;
    gap: 8px;
  }
  
  .filter-item {
    min-width: 100px;
    flex-shrink: 0;
  }
  
  .search-wrapper {
    min-width: 200px;
    flex: 1;
  }
  
  .clear-btn {
    flex-shrink: 0;
  }
  
  .action-btn {
    width: 24px;
    height: 24px;
    font-size: 10px;
  }
  
  .status-badge,
  .payment-badge,
  .method-badge {
    padding: 3px 6px;
    font-size: 8px;
  }
  
  .th,
  .td {
    font-size: 11px;
  }
  
  .order-number {
    font-size: 11px;
  }
  
  .order-date {
    font-size: 10px;
  }
  
  .order-amount {
    font-size: 11px;
  }
  
  .data-table {
    min-width: 800px;
  }
}

@media (max-width: 1024px) {
  .order-management {
    padding: 14px;
  }
  
  .table-header,
  .table-row {
    grid-template-columns: 30px 60px 140px 80px 90px 100px 110px 90px 100px;
    gap: 4px;
    padding: 8px 10px;
  }
  
  .customer-name,
  .customer-email {
    max-width: 120px;
  }
  
  .page-title {
    font-size: 22px;
  }
  
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 8px;
  }
  
  .stat-item {
    padding: 12px;
  }
  
  .stat-number {
    font-size: 16px;
  }
  
  .filters-main-row {
    flex-direction: column;
    align-items: stretch;
    gap: 8px;
  }
  
  .filter-item {
    min-width: auto;
  }
  
  .search-wrapper {
    min-width: auto;
  }
  
  .action-btn {
    width: 22px;
    height: 22px;
    font-size: 9px;
  }
  
  .status-badge,
  .payment-badge,
  .method-badge {
    padding: 2px 4px;
    font-size: 7px;
  }
  
  .th,
  .td {
    font-size: 10px;
  }
  
  .order-number {
    font-size: 10px;
  }
  
  .order-date {
    font-size: 9px;
  }
  
  .order-amount {
    font-size: 10px;
  }
  
  .bulk-actions {
    flex-direction: column;
    gap: 10px;
    align-items: stretch;
  }
  
  .bulk-controls {
    justify-content: center;
  }
  
  .data-table {
    min-width: 700px;
  }
}
</style>