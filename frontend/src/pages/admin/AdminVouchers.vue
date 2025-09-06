<template>
  <div class="vouchers-page">
    <transition name="toast">
      <div v-if="notification.show" :class="['toast-notification', `toast-${notification.type}`]">
        <i :class="['bi', getNotificationIcon(notification.type)]"></i>
        <span>{{ notification.message }}</span>
        <button @click="closeNotification" class="toast-close">
          <i class="bi bi-x"></i>
        </button>
      </div>
    </transition>

    <div class="page-header">
      <div class="header-content">
        <div class="title-section">
          <h1 class="page-title">
            <i class="bi bi-ticket-perforated"></i>
            Quản Lý Voucher
          </h1>
          <p class="page-subtitle">Quản lý và theo dõi các mã giảm giá</p>
          <div class="stats-row" v-if="stats">
            <div class="stat-item">
              <span class="stat-number">{{ stats.total }}</span>
              <span class="stat-label">Tổng số</span>
            </div>
            <div class="stat-item">
              <span class="stat-number">{{ stats.active }}</span>
              <span class="stat-label">Hoạt động</span>
            </div>
            <div class="stat-item">
              <span class="stat-number">{{ stats.expired }}</span>
              <span class="stat-label">Hết hạn</span>
            </div>
            <div class="stat-item">
              <span class="stat-number">{{ stats.hidden }}</span>
              <span class="stat-label">Ẩn</span>
            </div>
          </div>
        </div>
        <div class="header-actions">
          <button class="btn-toggle" @click="toggleShowInactive">
            <i :class="showInactive ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
            <span>{{ showInactive ? 'Hiện voucher hoạt động' : 'Hiện voucher đã ẩn' }}</span>
          </button>
          <!-- <button class="btn-generate" @click="generateVoucherCode">
            <i class="bi bi-magic"></i>
            <span>Tạo mã tự động</span>
          </button> -->
          <button class="btn-add" @click="openAddModal">
            <i class="bi bi-plus-lg"></i>
            <span>Thêm Voucher</span>
          </button>
        </div>
      </div>
    </div>

    <div class="toolbar">
      <div class="search-box">
        <i class="bi bi-search search-icon"></i>
        <input 
          v-model="searchQuery"
          @input="debouncedSearch"
          type="text" 
          placeholder="Tìm kiếm voucher..."
          class="search-input"
        />
      </div>
      <div class="filters">
        <select v-model="statusFilter" @change="applyFilters" class="filter-select">
          <option value="">Tất cả trạng thái</option>
          <option value="1">Hoạt động</option>
          <option value="2">Không hoạt động</option>
          <option value="expired">Hết hạn</option>
        </select>
        <select v-model="typeFilter" @change="applyFilters" class="filter-select">
          <option value="">Tất cả loại</option>
          <option value="1">Phần trăm</option>
          <option value="2">Cố định</option>
        </select>
      </div>
    </div>

    <div v-if="loading" class="loading">
      <div class="loading-spinner"></div>
      <p>Đang tải dữ liệu...</p>
    </div>

    <div v-else-if="filteredVouchers.length > 0" class="vouchers-grid">
      <div v-for="voucher in filteredVouchers" :key="voucher.id" class="voucher-card">
        <div class="voucher-header">
          <div class="voucher-icon">
            <i class="bi bi-tag-fill"></i>
          </div>
          <div class="voucher-status" :class="getStatusClass(voucher.status, voucher)">
            <i :class="getStatusIcon(voucher.status, voucher)"></i>
            {{ getStatusText(voucher.status, voucher) }}
          </div>
        </div>

        <div class="voucher-body">
          <h3 class="voucher-name">{{ voucher.voucher_name }}</h3>
          <div class="voucher-code">
            <span>{{ voucher.code }}</span>
            <button @click="copyVoucherCode(voucher.code)" class="copy-btn" title="Sao chép mã">
              <i class="bi bi-clipboard"></i>
            </button>
          </div>
          <div class="voucher-details">
            <div class="detail-item">
              <span class="label">Loại giảm:</span>
              <span class="value">{{ getDiscountTypeText(voucher.discount_type) }}</span>
            </div>
            <div class="detail-item">
              <span class="label">Giá trị:</span>
              <span class="value">{{ formatDiscountValue(voucher) }}</span>
            </div>
            <div class="detail-item">
              <span class="label">Đơn tối thiểu:</span>
              <span class="value">{{ formatCurrency(voucher.min_order_amount) }}</span>
            </div>
            <div class="detail-item">
              <span class="label">Giảm tối đa:</span>
              <span class="value">{{ formatCurrency(voucher.max_discount_amount) }}</span>
            </div>
            <div class="detail-item">
              <span class="label">Số lượng:</span>
              <span class="value">{{ voucher.quantity }}</span>
            </div>
            <div class="detail-item">
              <span class="label">Thời hạn:</span>
              <span class="value">{{ formatDateRange(voucher.start_date, voucher.end_date) }}</span>
            </div>
          </div>
          <div v-if="voucher.description" class="voucher-description">{{ voucher.description }}</div>
        </div>

        <div class="voucher-actions">
          <!-- Button toggle với logic hết hạn -->
          <button 
            v-if="!isVoucherExpired(voucher)"
            :class="['action-btn', 'toggle-btn', voucher.status === '2' ? 'show-btn' : 'hide-btn']"
            @click="toggleVoucherStatus(voucher)">
            <i :class="voucher.status === '2' ? 'bi bi-eye' : 'bi bi-eye-slash'"></i>
            <span>{{ voucher.status === '2' ? 'Hiện' : 'Ẩn' }}</span>
          </button>
          
          <!-- Button disabled cho voucher hết hạn -->
          <button 
            v-else
            class="action-btn expired-btn" 
            disabled
            title="Voucher đã hết hạn không thể thay đổi trạng thái">
            <i class="bi bi-clock"></i>
            <span>Hết hạn</span>
          </button>

          <button class="action-btn edit-btn" @click="editVoucher(voucher)">
            <i class="bi bi-pencil"></i>
            <span>Sửa</span>
          </button>
          <button class="action-btn delete-btn" @click="deleteVoucher(voucher.id)">
            <i class="bi bi-trash"></i>
            <span>Xóa</span>
          </button>
        </div>
      </div>
    </div>

    <div v-else-if="filteredVouchers.length === 0 && vouchers.length > 0" class="empty-state">
      <div class="empty-icon">
        <i class="bi bi-search"></i>
      </div>
      <h3>Không tìm thấy voucher phù hợp</h3>
      <p v-if="statusFilter === 'expired'">Không có voucher nào đã hết hạn với điều kiện lọc hiện tại.</p>
      <p v-else-if="showInactive">Không có voucher không hoạt động nào phù hợp với điều kiện tìm kiếm.</p>
      <p v-else-if="statusFilter || typeFilter || searchQuery">Không có voucher nào phù hợp với điều kiện lọc hiện tại.</p>
      <p v-else>Không có voucher hoạt động nào phù hợp với điều kiện tìm kiếm.</p>
      <button class="btn-add" @click="clearFilters">
        <i class="bi bi-funnel"></i>
        <span>Xóa bộ lọc</span>
      </button>
    </div>

    <div v-else-if="vouchers.length === 0 && !loading" class="empty-state">
      <div class="empty-icon">
        <i class="bi bi-ticket-perforated"></i>
      </div>
      <h3>Chưa có voucher nào</h3>
      <p>Bắt đầu tạo voucher đầu tiên để quản lý khuyến mãi</p>
      <button class="btn-add" @click="openAddModal">
        <i class="bi bi-plus-lg"></i>
        <span>Tạo Voucher Đầu Tiên</span>
      </button>
    </div>

    <div v-if="showModal" class="modal-overlay" @click="closeModal">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h3>
            <i class="bi bi-ticket-perforated"></i>
            {{ isEditing ? 'Chỉnh sửa Voucher' : 'Tạo Voucher Mới' }}
          </h3>
          <button class="modal-close" @click="closeModal">
            <i class="bi bi-x"></i>
          </button>
        </div>

        <div class="modal-body">
          <form @submit.prevent="submitForm">
            <div class="form-row">
              <div class="form-group">
                <label for="voucher_name">
                  <i class="bi bi-tag"></i>
                  Tên Voucher <span class="required">*</span>
                </label>
                <input 
                  id="voucher_name" 
                  v-model="form.voucher_name" 
                  type="text" 
                  placeholder="Nhập tên voucher..."
                  class="form-input" 
                  required
                />
              </div>

              <div class="form-group">
                <label for="code">
                  <i class="bi bi-qr-code"></i>
                  Mã Voucher <span class="required">*</span>
                </label>
                <div class="code-input-group">
                  <input 
                    id="code" 
                    v-model="form.code" 
                    type="text" 
                    placeholder="Nhập mã voucher..." 
                    class="form-input"
                    required
                  />
                  <button type="button" @click="generateCode" class="generate-code-btn">
                    <i class="bi bi-magic"></i>
                  </button>
                </div>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label for="discount_type">
                  <i class="bi bi-percent"></i>
                  Loại Giảm Giá
                </label>
                <select id="discount_type" v-model="form.discount_type" class="form-select">
                  <option value="1">Phần trăm (%)</option>
                  <option value="2">Cố định (VND)</option>
                </select>
              </div>

              <div class="form-group" v-if="form.discount_type === '1'">
                <label for="discount_value">
                  <i class="bi bi-currency-dollar"></i>
                  Giá Trị Giảm (%) <span class="required">*</span>
                </label>
                <input 
                  id="discount_value" 
                  v-model.number="form.discount_value"
                  type="number" 
                  placeholder="Nhập % giảm..." 
                  class="form-input" 
                  min="0" 
                  max="100"
                  required
                />
              </div>

            </div>

            <div class="form-row">
              <div class="form-group">
                <label for="min_order_amount">
                  <i class="bi bi-cart-check"></i>
                  Đơn Hàng Tối Thiểu
                </label>
                <input 
                  id="min_order_amount" 
                  v-model="form.min_order_amount"
                  type="text" 
                  placeholder="Nhập giá trị đơn hàng tối thiểu..."
                  class="form-input" 
                  @input="formatInputCurrency($event, 'min_order_amount')" 
                  @focus="onCurrencyFocus"
                  @blur="onCurrencyBlur($event, 'min_order_amount')" 
                />
              </div>

              <div class="form-group">
                <label for="max_discount_amount">
                  <i class="bi bi-cash-stack"></i>
                  {{ form.discount_type === '2' ? 'Giá Trị Giảm (VND)' : 'Giảm Tối Đa (VND)' }} 
                  <span v-if="form.discount_type === '2'" class="required">*</span>
                </label>
                <input 
                  id="max_discount_amount" 
                  v-model="form.max_discount_amount"
                  type="text" 
                  :placeholder="form.discount_type === '2' ? 'Nhập số tiền giảm...' : 'Nhập số tiền giảm tối đa...'" 
                  class="form-input"
                  @input="formatInputCurrency($event, 'max_discount_amount')" 
                  @focus="onCurrencyFocus"
                  @blur="onCurrencyBlur($event, 'max_discount_amount')" 
                  :required="form.discount_type === '2'"
                />
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label for="quantity">
                  <i class="bi bi-box"></i>
                  Số Lượng <span class="required">*</span>
                </label>
                <input 
                  id="quantity" 
                  v-model.number="form.quantity" 
                  type="number" 
                  placeholder="Nhập số lượng..."
                  class="form-input"
                  min="1"
                  required
                />
              </div>

              <div class="form-group">
                <label for="status">
                  <i class="bi bi-check-circle"></i>
                  Trạng Thái
                </label>
                <select id="status" v-model="form.status" class="form-select">
                  <option value="1">Hoạt động</option>
                  <option value="2">Không hoạt động</option>
                </select>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label for="start_date">
                  <i class="bi bi-calendar-event"></i>
                  Ngày Bắt Đầu <span class="required">*</span>
                </label>
                <input 
                  id="start_date" 
                  v-model="form.start_date" 
                  type="datetime-local" 
                  class="form-input"
                  required
                />
              </div>

              <div class="form-group">
                <label for="end_date">
                  <i class="bi bi-calendar-x"></i>
                  Ngày Kết Thúc <span class="required">*</span>
                </label>
                <input 
                  id="end_date" 
                  v-model="form.end_date" 
                  type="datetime-local" 
                  class="form-input"
                  required
                />
              </div>
            </div>

            <div class="form-group">
              <label for="description">
                <i class="bi bi-file-text"></i>
                Mô Tả
              </label>
              <textarea 
                id="description" 
                v-model="form.description" 
                placeholder="Nhập mô tả voucher..."
                class="form-textarea" 
                rows="3"
              ></textarea>
            </div>
          </form>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn-secondary" @click="closeModal">
            <i class="bi bi-x-lg"></i>
            <span>Hủy</span>
          </button>
          <button type="button" class="btn-primary" @click="submitForm" :disabled="submitting">
            <i :class="submitting ? 'bi bi-arrow-clockwise spin' : 'bi bi-check-lg'"></i>
            <span>{{ submitting ? 'Đang xử lý...' : (isEditing ? 'Cập nhật' : 'Tạo mới') }}</span>
          </button>
        </div>
      </div>
    </div>

    <div v-if="confirmDialog.show" class="modal-overlay" @click="closeConfirmDialog">
      <div class="confirm-modal" @click.stop>
        <div class="confirm-header">
          <i :class="confirmDialog.type === 'danger' ? 'bi bi-exclamation-triangle-fill' : 'bi bi-question-circle-fill'"></i>
          <h3>{{ confirmDialog.title }}</h3>
        </div>

        <div class="confirm-body">
          <p>{{ confirmDialog.message }}</p>
          <p class="confirm-note">Hành động này sẽ được thực hiện ngay lập tức.</p>
        </div>

        <div class="confirm-footer">
          <button class="btn-secondary" @click="closeConfirmDialog">
            <i class="bi bi-x-lg"></i>
            <span>Hủy</span>
          </button>
          <button :class="confirmDialog.type === 'danger' ? 'btn-danger' : 'btn-primary'" @click="handleConfirm">
            <i :class="confirmDialog.type === 'danger' ? 'bi bi-trash' : 'bi bi-check-lg'"></i>
            <span>{{ confirmDialog.type === 'danger' ? 'Xóa' : 'Xác nhận' }}</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios'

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

export default {
  name: 'VoucherManagement',
  data() {
    return {
      vouchers: [],
      pagination: {
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 0
      },
      stats: null,
      loading: false,
      submitting: false,
      showModal: false,
      isEditing: false,
      showInactive: false,
      searchQuery: '',
      statusFilter: '',
      typeFilter: '',
      searchTimeout: null,
      
      form: {
        id: null,
        voucher_name: '',
        code: '',
        discount_type: '1',
        discount_value: '',
        min_order_amount: '',
        max_discount_amount: '',
        quantity: 1,
        status: '1',
        start_date: '',
        end_date: '',
        description: ''
      },

      notification: {
        show: false,
        type: 'success',
        message: ''
      },

      confirmDialog: {
        show: false,
        type: 'warning',
        title: '',
        message: '',
        action: null
      }
    }
  },

  computed: {
    filteredVouchers() {
      let filtered = this.vouchers

      // Filter theo show/hide inactive
      if (this.showInactive) {
        filtered = filtered.filter(voucher => voucher.status === '2')
      } else {
        filtered = filtered.filter(voucher => voucher.status === '1')
      }

      // Filter theo search query
      if (this.searchQuery) {
        const query = this.searchQuery.toLowerCase()
        filtered = filtered.filter(voucher => 
          voucher.voucher_name.toLowerCase().includes(query) ||
          voucher.code.toLowerCase().includes(query) ||
          (voucher.description && voucher.description.toLowerCase().includes(query))
        )
      }

      // Filter theo status (bao gồm hết hạn)
      if (this.statusFilter !== '') {
        if (this.statusFilter === 'expired') {
          // Lọc voucher hết hạn
          filtered = filtered.filter(voucher => this.isVoucherExpired(voucher))
        } else {
          // Lọc theo status thường và loại bỏ voucher hết hạn
          filtered = filtered.filter(voucher => 
            voucher.status === this.statusFilter && !this.isVoucherExpired(voucher)
          )
        }
      } else {
        // Nếu không có filter status, hiển thị tất cả
        // Không cần filter gì thêm
      }

      // Filter theo discount type
      if (this.typeFilter) {
        filtered = filtered.filter(voucher => voucher.discount_type === this.typeFilter)
      }

      return filtered
    }
  },

  async mounted() {
    await this.loadVouchers()
    await this.loadStats()
  },

  methods: {
    async loadVouchers(page = 1) {
      try {
        this.loading = true
        const response = await api.get(`/admin/vouchers?page=${page}`)
        
        if (response.data.success) {
          this.vouchers = response.data.data.data || []
          this.pagination = {
            current_page: response.data.data.current_page,
            last_page: response.data.data.last_page,
            per_page: response.data.data.per_page,
            total: response.data.data.total
          }
        } else {
          this.showNotification('error', response.data.message || 'Không thể tải danh sách voucher')
        }
      } catch (error) {
        this.showNotification('error', 'Không thể tải danh sách voucher')
        console.error('Load vouchers error:', error)
      } finally {
        this.loading = false
      }
    },

    async loadStats() {
      try {
        const response = await api.get('/admin/vouchers/stats')
        if (response.data.success) {
          this.stats = {
            total: response.data.data.total_vouchers || 0,
            active: response.data.data.active_vouchers || 0,
            expired: response.data.data.expired_vouchers || 0,
            hidden: response.data.data.hidden_vouchers || 0,
            usable: response.data.data.usable_vouchers || 0
          }
        }
      } catch (error) {
        console.error('Load stats error:', error)
      }
    },

          async generateVoucherCode() {
        try {
          const response = await api.get('/admin/vouchers/generate-code')
          if (response.data.success) {
            this.showNotification('success', `Mã voucher được tạo: ${response.data.data.code}`)
          }
        } catch (error) {
          this.showNotification('error', 'Không thể tạo mã voucher')
        }
      },

    async generateCode() {
      try {
        const response = await api.get('/admin/vouchers/generate-code')
        if (response.data.success) {
          this.form.code = response.data.data.code
          this.showNotification('success', 'Đã tạo mã voucher tự động')
        }
      } catch (error) {
        this.showNotification('error', 'Không thể tạo mã voucher')
      }
    },

    async submitForm() {
      try {
        this.submitting = true
        
        const formData = { ...this.form }
        
        formData.discount_type = parseInt(this.form.discount_type)
        formData.status = parseInt(this.form.status)
        formData.quantity = parseInt(this.form.quantity) || 1
        
        if (formData.discount_type === 2) {
          const fixedAmount = this.parseNumber(this.form.max_discount_amount)
          formData.discount_value = fixedAmount
          formData.max_discount_amount = fixedAmount
        } else {
          formData.discount_value = parseFloat(this.form.discount_value) || 0
          formData.max_discount_amount = this.parseNumber(this.form.max_discount_amount) || 0
        }
        
        formData.min_order_amount = this.parseNumber(this.form.min_order_amount) || 0

        console.log('Form data being sent:', formData)

        let response
        if (this.isEditing) {
          response = await api.put(`/admin/vouchers/${this.form.id}`, formData)
          this.showNotification('success', response.data.message || 'Cập nhật voucher thành công')
        } else {
                      response = await api.post('/admin/vouchers', formData)
          this.showNotification('success', response.data.message || 'Tạo voucher thành công')
        }

        await this.loadVouchers()
        await this.loadStats()
        this.closeModal()
        
      } catch (error) {
        const message = error.response?.data?.message || 'Có lỗi xảy ra'
        this.showNotification('error', message)
        console.error('Submit form error:', error)
        console.error('Error response:', error.response?.data)
        console.error('Error details:', error.response?.data?.errors)
      } finally {
        this.submitting = false
      }
    },

    async toggleVoucherStatus(voucher) {
      // Kiểm tra nếu voucher đã hết hạn thì không cho toggle
      if (this.isVoucherExpired(voucher)) {
        this.showNotification('warning', 'Không thể thay đổi trạng thái voucher đã hết hạn')
        return
      }

      const action = voucher.status === '1' ? 'ẩn' : 'hiện'
      this.confirmDialog = {
        show: true,
        type: 'warning',
        title: `${action.charAt(0).toUpperCase() + action.slice(1)} voucher`,
        message: `Bạn có chắc muốn ${action} voucher "${voucher.voucher_name}"?`,
        action: async () => {
          try {
            const response = await api.patch(`/admin/vouchers/${voucher.id}/toggle-status`)
            voucher.status = voucher.status === '1' ? '2' : '1'
            voucher.status_text = voucher.status === '1' ? 'Hiển thị' : 'Ẩn'
            this.showNotification('success', response.data.message || `${action.charAt(0).toUpperCase() + action.slice(1)} voucher thành công`)
            await this.loadStats()
          } catch (error) {
            this.showNotification('error', error.response?.data?.message || `Không thể ${action} voucher`)
          }
        }
      }
    },

    deleteVoucher(voucherId) {
      const voucher = this.vouchers.find(v => v.id === voucherId)
      this.confirmDialog = {
        show: true,
        type: 'danger',
        title: 'Xóa voucher',
        message: `Bạn có chắc muốn xóa voucher "${voucher?.voucher_name}"? Hành động này không thể hoàn tác.`,
        action: async () => {
          try {
            const response = await api.delete(`/admin/vouchers/${voucherId}`)
            this.vouchers = this.vouchers.filter(v => v.id !== voucherId)
            this.showNotification('success', response.data.message || 'Xóa voucher thành công')
            await this.loadStats()
          } catch (error) {
            this.showNotification('error', error.response?.data?.message || 'Không thể xóa voucher')
          }
        }
      }
    },

    openAddModal() {
      this.isEditing = false
      this.resetForm()
      this.showModal = true
    },

    editVoucher(voucher) {
      this.isEditing = true
      this.form = {
        id: voucher.id,
        voucher_name: voucher.voucher_name,
        code: voucher.code,
        discount_type: voucher.discount_type.toString(),
        discount_value: voucher.discount_value,
        min_order_amount: this.formatCurrencyForInput(voucher.min_order_amount),
        max_discount_amount: this.formatCurrencyForInput(voucher.max_discount_amount),
        quantity: voucher.quantity,
        status: voucher.status.toString(),
        start_date: voucher.start_date ? voucher.start_date.slice(0, 16) : '',
        end_date: voucher.end_date ? voucher.end_date.slice(0, 16) : '',
        description: voucher.description || ''
      }
      this.showModal = true
    },

    closeModal() {
      this.showModal = false
      this.resetForm()
    },

    resetForm() {
      this.form = {
        id: null,
        voucher_name: '',
        code: '',
        discount_type: '1',
        discount_value: '',
        min_order_amount: '',
        max_discount_amount: '',
        quantity: 1,
        status: '1',
        start_date: '',
        end_date: '',
        description: ''
      }
    },

    toggleShowInactive() {
      this.showInactive = !this.showInactive
    },

    debouncedSearch() {
      clearTimeout(this.searchTimeout)
      this.searchTimeout = setTimeout(() => {
        // Search sẽ được thực hiện qua computed property
      }, 300)
    },

    // Thêm method mới để apply filters
    applyFilters() {
      // Method này sẽ trigger computed property filteredVouchers
      // Không cần làm gì đặc biệt vì Vue sẽ tự động update
    },

    copyVoucherCode(code) {
      navigator.clipboard.writeText(code).then(() => {
        this.showNotification('success', 'Đã sao chép mã voucher')
      }).catch(() => {
        this.showNotification('error', 'Không thể sao chép mã')
      })
    },

    formatCurrency(amount) {
      if (!amount) return '0₫'
      return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND'
      }).format(amount)
    },

    formatCurrencyForInput(amount) {
      if (!amount || amount === 0) return ''
      return new Intl.NumberFormat('vi-VN').format(amount)
    },

    formatInputCurrency(event, field) {
      const value = event.target.value.replace(/[^\d]/g, '')
      const formatted = value ? new Intl.NumberFormat('vi-VN').format(value) : ''
      event.target.value = formatted
      this.form[field] = formatted
    },

    onCurrencyFocus(event) {
      const value = event.target.value.replace(/[^\d]/g, '')
      event.target.value = value
    },

    onCurrencyBlur(event, field) {
      this.formatInputCurrency(event, field)
    },

    parseNumber(str) {
      if (!str) return 0
      const cleaned = str.toString().replace(/[^\d]/g, '')
      return parseInt(cleaned) || 0
    },

    formatDiscountValue(voucher) {
      if (voucher.formatted_discount) {
        return voucher.formatted_discount
      }
      if (voucher.discount_type === '1') {
        return `${voucher.discount_value}%`
      }
      return this.formatCurrency(voucher.discount_value)
    },

    // Logic kiểm tra voucher hết hạn
    isVoucherExpired(voucher) {
      if (!voucher.end_date) return false
      const endDate = new Date(voucher.end_date)
      const now = new Date()
      return endDate < now
    },

    getDiscountTypeText(type) {
      return type === '1' ? 'Phần trăm' : 'Cố định'
    },

    formatDateRange(startDate, endDate) {
      const start = new Date(startDate).toLocaleDateString('vi-VN')
      const end = new Date(endDate).toLocaleDateString('vi-VN')
      return `${start} - ${end}`
    },

    // Logic trạng thái với voucher hết hạn
    getStatusClass(status, voucher = null) {
      if (voucher && this.isVoucherExpired(voucher)) {
        return 'status-expired'
      }
      return status === '1' ? 'status-active' : 'status-inactive'
    },

    getStatusIcon(status, voucher = null) {
      if (voucher && this.isVoucherExpired(voucher)) {
        return 'bi bi-clock-fill'
      }
      return status === '1' ? 'bi bi-check-circle-fill' : 'bi bi-x-circle-fill'
    },

    getStatusText(status, voucher = null) {
      if (voucher && this.isVoucherExpired(voucher)) {
        return 'Hết hạn'
      }
      return status === '1' ? 'Hoạt động' : 'Không hoạt động'
    },

    // Method xóa bộ lọc
    clearFilters() {
      this.searchQuery = ''
      this.statusFilter = ''
      this.typeFilter = ''
      this.showInactive = false
    },

    // Method kiểm tra có thể toggle status không
    canToggleStatus(voucher) {
      return !this.isVoucherExpired(voucher)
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
        success: 'bi-check-circle-fill',
        error: 'bi-exclamation-triangle-fill',
        warning: 'bi-exclamation-triangle-fill',
        info: 'bi-info-circle-fill'
      }
      return icons[type] || 'bi-info-circle-fill'
    },

    closeConfirmDialog() {
      this.confirmDialog.show = false
    },

    async handleConfirm() {
      if (this.confirmDialog.action) {
        await this.confirmDialog.action()
      }
      this.closeConfirmDialog()
    }
  }
}
</script>

<style scoped>
.vouchers-page {
  padding: 24px;
  background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
  min-height: 100vh;
  position: relative;
}

.vouchers-page::before {
  content: '';
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ff7900' fill-opacity='0.03'%3E%3Ccircle cx='30' cy='30' r='2'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;
  pointer-events: none;
  z-index: 0;
}

.vouchers-page > * {
  position: relative;
  z-index: 1;
}

.page-header {
  background: linear-gradient(135deg, #ffffff 0%, #fef7f0 100%);
  border-radius: 16px;
  padding: 32px;
  margin-bottom: 24px;
  box-shadow: 0 8px 32px rgba(255, 121, 0, 0.1);
  border: 1px solid rgba(255, 121, 0, 0.1);
}

.header-content {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 24px;
}

.title-section h1 {
  color: #ff7900;
  font-size: 32px;
  font-weight: 700;
  margin: 0 0 8px 0;
  display: flex;
  align-items: center;
  gap: 12px;
}

.page-subtitle {
  color: #666;
  font-size: 16px;
  margin: 0 0 16px 0;
}

.stats-row {
  display: flex;
  gap: 24px;
  margin-top: 16px;
}

.stat-item {
  text-align: center;
  padding: 12px 20px;
  background: rgba(255, 121, 0, 0.05);
  border-radius: 12px;
  border: 1px solid rgba(255, 121, 0, 0.1);
}

.stat-number {
  display: block;
  font-size: 24px;
  font-weight: 700;
  color: #ff7900;
}

.stat-label {
  display: block;
  font-size: 12px;
  color: #666;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.header-actions {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.btn-toggle, .btn-generate, .btn-add {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 20px;
  border: none;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
  font-size: 14px;
}

.btn-toggle {
  background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
  color: white;
}

.btn-toggle:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(108, 117, 125, 0.3);
}

.btn-generate {
  background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
  color: white;
}

.btn-generate:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(23, 162, 184, 0.3);
}

.btn-add {
  background: linear-gradient(135deg, #ff7900 0%, #e6690a 100%);
  color: white;
}

.btn-add:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(255, 121, 0, 0.4);
}

.toolbar {
  background: white;
  border-radius: 12px;
  padding: 20px 24px;
  margin-bottom: 24px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.search-box {
  position: relative;
  flex: 1;
  max-width: 400px;
}

.search-icon {
  position: absolute;
  left: 16px;
  top: 50%;
  transform: translateY(-50%);
  color: #ff7900;
  z-index: 1;
}

.search-input {
  width: 100%;
  padding: 12px 16px 12px 48px;
  border: 2px solid #e9ecef;
  border-radius: 25px;
  font-size: 14px;
  transition: all 0.3s ease;
}

.search-input:focus {
  outline: none;
  border-color: #ff7900;
  box-shadow: 0 0 0 3px rgba(255, 121, 0, 0.1);
}

.filters {
  display: flex;
  gap: 12px;
}

.filter-select {
  padding: 12px 16px;
  border: 2px solid #e9ecef;
  border-radius: 8px;
  font-size: 14px;
  min-width: 150px;
  transition: all 0.3s ease;
}

.filter-select:focus {
  outline: none;
  border-color: #ff7900;
}

.loading {
  text-align: center;
  padding: 80px 20px;
  color: #666;
  background: white;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.loading-spinner {
  width: 48px;
  height: 48px;
  border: 4px solid #f3f3f3;
  border-top: 4px solid #ff7900;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin: 0 auto 16px;
}

/* Điều chỉnh grid để hiển thị 4 cột trên màn hình lớn */
.vouchers-grid {
  display: grid;
  gap: 24px;
  /* Màn hình rất lớn (>= 1600px): 4 cột */
  grid-template-columns: repeat(4, 1fr);
}

/* Màn hình lớn (1200px - 1599px): 3 cột */
@media (max-width: 1599px) and (min-width: 1200px) {
  .vouchers-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}

/* Màn hình trung bình (900px - 1199px): 2 cột */
@media (max-width: 1199px) and (min-width: 900px) {
  .vouchers-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

/* Màn hình nhỏ (<= 899px): 1 cột */
@media (max-width: 899px) {
  .vouchers-grid {
    grid-template-columns: 1fr;
  }
}

.voucher-card {
  background: white;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
  transition: all 0.3s ease;
  border: 1px solid rgba(255, 121, 0, 0.1);
}

.voucher-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 32px rgba(255, 121, 0, 0.15);
}

.voucher-header {
  background: linear-gradient(135deg, #ff7900 0%, #e6690a 100%);
  padding: 20px 24px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.voucher-icon {
  width: 48px;
  height: 48px;
  background: rgba(255, 255, 255, 0.2);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 24px;
}

.voucher-status {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.status-active {
  background: rgba(255, 255, 255, 0.2);
  color: white;
}

.status-inactive {
  background: rgba(220, 53, 69, 0.9);
  color: white;
}

/* Style cho voucher hết hạn */
.status-expired {
  background: rgba(255, 193, 7, 0.9);
  color: #333;
}

.voucher-body {
  padding: 24px;
}

.voucher-name {
  font-size: 20px;
  font-weight: 700;
  color: #333;
  margin: 0 0 12px 0;
}

.voucher-code {
  display: flex;
  align-items: center;
  gap: 8px;
  background: #f8f9fa;
  padding: 12px 16px;
  border-radius: 8px;
  margin-bottom: 20px;
  border: 2px dashed #ff7900;
}

.voucher-code span {
  font-family: 'Arial', sans-serif;
  font-weight: 700;
  color: #ff7900;
  font-size: 16px;
  flex: 1;
  letter-spacing: 1px;
}

.copy-btn {
  background: none;
  border: none;
  color: #ff7900;
  cursor: pointer;
  padding: 4px;
  border-radius: 4px;
  transition: all 0.2s ease;
}

.copy-btn:hover {
  background: rgba(255, 121, 0, 0.1);
}

.voucher-details {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px 20px;
  margin-bottom: 16px;
}

.detail-item {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.detail-item .label {
  font-size: 12px;
  color: #666;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  font-weight: 600;
}

.detail-item .value {
  font-size: 14px;
  color: #333;
  font-weight: 600;
}

.voucher-description {
  background: #f8f9fa;
  padding: 12px;
  border-radius: 8px;
  font-size: 14px;
  color: #666;
  border-left: 4px solid #ff7900;
}

.voucher-actions {
  padding: 20px 24px;
  background: #f8f9fa;
  display: flex;
  gap: 8px;
  justify-content: flex-end;
}

.action-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 12px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 12px;
  font-weight: 600;
  transition: all 0.3s ease;
}

.edit-btn {
  background: linear-gradient(135deg, #ff7900 0%, #e6690a 100%);
  color: white;
}

.edit-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(255, 121, 0, 0.3);
}

.delete-btn {
  background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
  color: white;
}

.delete-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
}

.hide-btn {
  background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
  color: white;
}

.show-btn {
  background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
  color: white;
}

.hide-btn:hover, .show-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

/* Style cho button hết hạn */
.expired-btn {
  background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);
  color: #333;
  cursor: not-allowed;
  opacity: 0.8;
}

.expired-btn:hover {
  transform: none;
  box-shadow: none;
}

.empty-state {
  text-align: center;
  padding: 80px 40px;
  background: white;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.empty-icon {
  font-size: 64px;
  color: #ff7900;
  margin-bottom: 20px;
  opacity: 0.6;
}

.empty-state h3 {
  font-size: 24px;
  color: #333;
  margin: 0 0 12px 0;
}

.empty-state p {
  color: #666;
  font-size: 16px;
  margin: 0 0 24px 0;
}

.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.6);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  backdrop-filter: blur(3px);
}

.modal-content {
  background: white;
  border-radius: 16px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  max-width: 800px;
  width: 90%;
  max-height: 90vh;
  overflow-y: auto;
  animation: modalSlideIn 0.3s ease-out;
}

@keyframes modalSlideIn {
  from {
    opacity: 0;
    transform: scale(0.9) translateY(-20px);
  }
  to {
    opacity: 1;
    transform: scale(1) translateY(0);
  }
}

.modal-header {
  background: linear-gradient(135deg, #ff7900 0%, #e6690a 100%);
  color: white;
  padding: 24px 32px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-radius: 16px 16px 0 0;
}

.modal-header h3 {
  margin: 0;
  font-size: 20px;
  font-weight: 700;
  display: flex;
  align-items: center;
  gap: 10px;
}

.modal-close {
  background: rgba(255, 255, 255, 0.2);
  border: none;
  color: white;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s ease;
}

.modal-close:hover {
  background: rgba(255, 255, 255, 0.3);
  transform: rotate(90deg);
}

.modal-body {
  padding: 32px;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
  margin-bottom: 16px;
}

.form-group {
  margin-bottom: 16px;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  color: #333;
  font-weight: 600;
  font-size: 14px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.required {
  color: #dc3545;
}

.form-input, .form-select, .form-textarea {
  width: 100%;
  padding: 12px 16px;
  border: 2px solid #e9ecef;
  border-radius: 8px;
  font-size: 14px;
  transition: all 0.3s ease;
  box-sizing: border-box;
}

.form-input:focus, .form-select:focus, .form-textarea:focus {
  outline: none;
  border-color: #ff7900;
  box-shadow: 0 0 0 3px rgba(255, 121, 0, 0.1);
}

.code-input-group {
  display: flex;
  gap: 8px;
}

.generate-code-btn {
  background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
  border: none;
  color: white;
  padding: 12px 16px;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.3s ease;
  flex-shrink: 0;
}

.generate-code-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(23, 162, 184, 0.3);
}

.modal-footer {
  padding: 24px 32px;
  background: #f8f9fa;
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  border-radius: 0 0 16px 16px;
}

.btn-primary, .btn-secondary, .btn-danger {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 20px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
  font-size: 14px;
}

.btn-primary {
  background: linear-gradient(135deg, #ff7900 0%, #e6690a 100%);
  color: white;
}

.btn-primary:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(255, 121, 0, 0.3);
}

.btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
}

.btn-secondary {
  background: #6c757d;
  color: white;
}

.btn-secondary:hover {
  background: #5a6268;
  transform: translateY(-1px);
}

.btn-danger {
  background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
  color: white;
}

.btn-danger:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(220, 53, 69, 0.3);
}

.confirm-modal {
  background: white;
  border-radius: 12px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  max-width: 500px;
  width: 90%;
  overflow: hidden;
  animation: modalSlideIn 0.3s ease-out;
}

.confirm-header {
  padding: 24px;
  background: #fff5f5;
  display: flex;
  align-items: center;
  gap: 12px;
  border-bottom: 1px solid #fee;
}

.confirm-header i {
  font-size: 24px;
  color: #dc3545;
}

.confirm-header h3 {
  margin: 0;
  color: #333;
  font-size: 18px;
  font-weight: 600;
}

.confirm-body {
  padding: 24px;
}

.confirm-body p {
  margin: 0 0 12px 0;
  color: #333;
  font-size: 16px;
  line-height: 1.5;
}

.confirm-note {
  font-size: 14px;
  color: #666;
}

.confirm-footer {
  padding: 20px 24px;
  background: #f8f9fa;
  display: flex;
  gap: 12px;
  justify-content: flex-end;
}

.toast-notification {
  position: fixed;
  top: 24px;
  right: 24px;
  background: white;
  padding: 16px 24px;
  border-radius: 12px;
  box-shadow: 0 12px 32px rgba(0, 0, 0, 0.15);
  display: flex;
  align-items: center;
  gap: 12px;
  z-index: 2000;
  min-width: 350px;
  border-left: 4px solid;
  animation: slideInRight 0.3s ease-out;
}

@keyframes slideInRight {
  from {
    opacity: 0;
    transform: translateX(100%);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

.toast-success {
  border-left-color: #28a745;
  background: linear-gradient(135deg, #f0f8f0 0%, #ffffff 100%);
}

.toast-success i:first-child {
  color: #28a745;
}

.toast-error {
  border-left-color: #dc3545;
  background: linear-gradient(135deg, #fdf2f2 0%, #ffffff 100%);
}

.toast-error i:first-child {
  color: #dc3545;
}

.toast-warning {
  border-left-color: #ff7900;
  background: linear-gradient(135deg, #fff8f0 0%, #ffffff 100%);
}

.toast-warning i:first-child {
  color: #ff7900;
}

.toast-info {
  border-left-color: #17a2b8;
  background: linear-gradient(135deg, #f0f9fa 0%, #ffffff 100%);
}

.toast-info i:first-child {
  color: #17a2b8;
}

.toast-notification span {
  flex: 1;
  color: #333;
  font-weight: 600;
  font-size: 14px;
}

.toast-notification i:first-child {
  font-size: 20px;
}

.toast-close {
  background: none;
  border: none;
  cursor: pointer;
  padding: 4px;
  border-radius: 4px;
  color: #666;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
}

.toast-close:hover {
  background: rgba(0, 0, 0, 0.1);
  color: #333;
}

.spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.toast-enter-active, .toast-leave-active {
  transition: all 0.3s ease;
}

.toast-enter-from {
  opacity: 0;
  transform: translateX(100%);
}

.toast-leave-to {
  opacity: 0;
  transform: translateX(100%);
}

/* Responsive breakpoints */
@media (max-width: 768px) {
  .vouchers-page {
    padding: 16px;
  }

  .header-content {
    flex-direction: column;
    align-items: stretch;
  }

  .stats-row {
    justify-content: center;
  }

  .header-actions {
    justify-content: center;
    flex-wrap: wrap;
  }

  .toolbar {
    flex-direction: column;
    gap: 16px;
  }

  .search-box {
    max-width: none;
  }

  .form-row {
    grid-template-columns: 1fr;
  }

  .modal-content {
    margin: 20px;
    width: calc(100% - 40px);
  }

  .modal-body {
    padding: 24px;
  }

  .toast-notification {
    left: 16px;
    right: 16px;
    min-width: auto;
    max-width: none;
  }

  .voucher-details {
    grid-template-columns: 1fr;
  }

  .voucher-actions {
    flex-wrap: wrap;
    justify-content: center;
  }
}
</style>