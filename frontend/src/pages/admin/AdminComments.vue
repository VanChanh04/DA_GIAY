<template>
  <div class="comments-page">
    <!-- Toast Notification -->
    <transition name="toast">
      <div v-if="notification.show" :class="['toast-notification', `toast-${notification.type}`]">
        <i :class="['bi', getNotificationIcon(notification.type)]"></i>
        <span>{{ notification.message }}</span>
        <button @click="closeNotification" class="toast-close">
          <i class="bi bi-x"></i>
        </button>
      </div>
    </transition>

    <!-- Page Header -->
    <div class="page-header">
      <div class="header-content">
        <div class="title-section">
          <h1 class="page-title">
            <i class="bi bi-chat-dots"></i>
            Quản Lý Bình Luận
          </h1>
          <p class="page-subtitle">Quản lý và kiểm duyệt bình luận người dùng</p>
        </div>
        <div class="header-stats">
          <div class="stat-card">
            <div class="stat-number">{{ pagination.total }}</div>
            <div class="stat-label">Tổng số</div>
          </div>
          <div class="stat-card">
            <div class="stat-number">{{ stats.approved }}</div>
            <div class="stat-label">Hiện thị</div>
          </div>
          <div class="stat-card">
            <div class="stat-number">{{ stats.hidden }}</div>
            <div class="stat-label">Đã ẩn</div>
          </div>
          <div class="stat-card">
            <div class="stat-number">{{ stats.replied || 0 }}</div>
            <div class="stat-label">Đã trả lời</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Filters Section -->
    <div class="filters-section">
      <div class="search-group">
        <div class="search-wrapper">
          <i class="bi bi-search"></i>
          <input 
            type="text" 
            placeholder="Tìm kiếm bình luận theo nội dung hoặc người dùng..." 
            v-model="searchTerm"
            @input="handleSearch" 
            class="search-input" 
          />
        </div>
      </div>

      <div class="filter-group">
        <label>
          <i class="bi bi-funnel"></i>
          Lọc theo sản phẩm
        </label>
        <select v-model="selectedProduct" @change="handleFilter" class="filter-select">
          <option value="">-- Tất cả sản phẩm --</option>
          <option v-for="product in products" :key="product" :value="product">
            {{ product }}
          </option>
        </select>
      </div>

      <div class="filter-group">
        <label>
          <i class="bi bi-flag"></i>
          Lọc theo trạng thái
        </label>
        <select v-model="selectedStatus" @change="handleFilter" class="filter-select">
          <option value="">-- Tất cả trạng thái --</option>
          <option value="Hiện thị">Hiện thị</option>
          <option value="Ẩn">Ẩn</option>
        </select>
      </div>

      <div class="filter-group">
        <label>
          <i class="bi bi-reply"></i>
          Lọc theo phản hồi
        </label>
        <select v-model="selectedReplied" @change="handleFilter" class="filter-select">
          <option value="">-- Tất cả --</option>
          <option value="yes">Đã trả lời</option>
          <option value="no">Chưa trả lời</option>
        </select>
      </div>

      <div class="filter-actions">
        <button @click="clearFilters" class="clear-filters-btn">
          <i class="bi bi-x-circle"></i>
          Xóa bộ lọc
        </button>
        <button @click="refreshData" class="refresh-btn" :disabled="loading">
          <i class="bi bi-arrow-clockwise"></i>
          Làm mới
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="loading-state">
      <div class="loading-spinner"></div>
      <p>Đang tải dữ liệu...</p>
    </div>

    <!-- Error State -->
    <div v-else-if="error" class="error-state">
      <i class="bi bi-exclamation-triangle"></i>
      <p>{{ error }}</p>
      <button @click="retryFetch" class="retry-btn">
        <i class="bi bi-arrow-clockwise"></i>
        Thử lại
      </button>
    </div>

    <!-- Comments Grid -->
    <div v-else-if="comments.length > 0" class="comments-grid">
      <div v-for="comment in comments" :key="comment.id" class="comment-card">
        <!-- Comment Header -->
        <div class="comment-header">
          <div class="user-info">
            <div class="user-avatar">
              <template v-if="comment.user?.images_user">
                <img :src="comment.user.images_user" :alt="comment.user?.name_user" @error="handleImageError($event)" />
              </template>
              <template v-else>
                <span class="user-avatar-text">
                  {{ (comment.user?.name_user || 'U').charAt(0) }}
                </span>
              </template>
            </div>
            <div class="user-details">
              <div class="user-name">{{ comment.user?.name_user || 'N/A' }}</div>
              <div class="user-email">{{ comment.user?.email || 'N/A' }}</div>
              <div class="comment-date">{{ formatDate(comment.created_at) }}</div>
            </div>
          </div>
          <div class="comment-status" :class="getStatusClass(comment.status)">
            <i :class="['bi', getStatusIcon(comment.status)]"></i>
            {{ comment.status }}
          </div>
        </div>

        <!-- Comment Body -->
        <div class="comment-body">
          <div class="product-info">
            <i class="bi bi-box"></i>
            <span>{{ comment.product?.product_name || 'N/A' }}</span>
          </div>
          <div class="comment-content">
            {{ comment.comment_content }}
          </div>
          <div class="comment-rating" v-if="comment.rating">
            <i class="bi bi-star-fill"></i>
            <span>{{ comment.rating }}/5</span>
          </div>

          <!-- Admin Reply Status -->
          <div v-if="comment.has_admin_reply" class="has-reply-indicator">
            <i class="bi bi-check-circle"></i>
            <span>Đã có phản hồi admin</span>
          </div>
        </div>

        <!-- Comment Actions -->
        <div class="comment-actions">
          <button 
            v-if="comment.status === 'Ẩn'" 
            @click="updateStatus(comment.id, 'Hiện thị')" 
            class="action-btn show-btn"
            :disabled="loading"
          >
            <i class="bi bi-eye"></i>
            <span>Hiện</span>
          </button>

          <button 
            v-if="comment.status === 'Hiện thị'" 
            @click="updateStatus(comment.id, 'Ẩn')" 
            class="action-btn hide-btn"
            :disabled="loading"
          >
            <i class="bi bi-eye-slash"></i>
            <span>Ẩn</span>
          </button>

          <button 
            @click="showReplyModal(comment)" 
            class="action-btn reply-btn"
            :disabled="loading"
          >
            <i class="bi bi-reply"></i>
            <span>Trả lời</span>
          </button>

          <button 
            @click="deleteComment(comment.id)" 
            class="action-btn delete-btn"
            :disabled="loading"
          >
            <i class="bi bi-trash"></i>
            <span>Xóa</span>
          </button>
        </div>

        <!-- Admin Replies Section - CHỈ hiển thị khi có phản hồi -->
        <div v-if="comment.has_admin_reply" class="admin-replies-section">
          <button 
            @click="toggleReplies(comment.id)" 
            class="replies-toggle"
          >
            <i :class="['bi', showRepliesFor[comment.id] ? 'bi-chevron-up' : 'bi-chevron-down']"></i>
            <span v-if="showRepliesFor[comment.id]">Ẩn phản hồi</span>
            <span v-else>Xem phản hồi ({{ getReplyCount(comment.id) }})</span>
          </button>

          <div v-show="showRepliesFor[comment.id] && adminReplies[comment.id] && adminReplies[comment.id].length > 0" class="admin-replies-list">
            <div 
              v-for="reply in adminReplies[comment.id]" 
              :key="reply.id" 
              class="admin-reply-card"
            >
              <div class="admin-reply-header">
                <div class="admin-info">
                  <span class="admin-badge">Admin</span>
                  <span class="admin-name">{{ getAdminDisplayName(reply.admin) }}</span>
                </div>
                <div class="reply-date">{{ formatDate(reply.created_at) }}</div>
              </div>
              
              <div class="admin-reply-content">
                {{ reply.reply_content }}
              </div>

              <div class="reply-actions-mini">
                <button 
                  v-if="reply.status === 'Hiện thị'" 
                  @click="updateReplyStatus(reply.id, comment.id, 'Ẩn')" 
                  class="reply-action-btn reply-hide-btn"
                >
                  <i class="bi bi-eye-slash"></i>
                  <span>Ẩn</span>
                </button>

                <button 
                  v-if="reply.status === 'Ẩn'" 
                  @click="updateReplyStatus(reply.id, comment.id, 'Hiện thị')" 
                  class="reply-action-btn reply-show-btn"
                >
                  <i class="bi bi-eye"></i>
                  <span>Hiện</span>
                </button>

                <button 
                  @click="deleteAdminReply(reply.id, comment.id)" 
                  class="reply-action-btn reply-delete-btn"
                >
                  <i class="bi bi-trash"></i>
                  <span>Xóa</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-else class="empty-state">
      <div class="empty-icon">
        <i class="bi bi-chat-dots"></i>
      </div>
      <h3>Không có bình luận nào</h3>
      <p>Chưa có bình luận nào phù hợp với tiêu chí tìm kiếm</p>
    </div>

    <!-- Pagination -->
    <div v-if="pagination.last_page > 1" class="pagination">
      <button class="page-btn" @click="changePage(pagination.current_page - 1)" :disabled="pagination.current_page === 1">
        <i class="bi bi-chevron-left"></i>
      </button>
      <button 
        v-for="page in visiblePages" 
        :key="page" 
        class="page-btn" 
        :class="{ active: page === pagination.current_page }"
        @click="changePage(page)"
      >
        {{ page }}
      </button>
      <button class="page-btn" @click="changePage(pagination.current_page + 1)" :disabled="pagination.current_page === pagination.last_page">
        <i class="bi bi-chevron-right"></i>
      </button>
    </div>

    <div class="pagination-info" v-if="pagination.total > 0">
      <p>Hiển thị {{ pagination.from }} - {{ pagination.to }} của {{ pagination.total }} bình luận</p>
    </div>

    <!-- Reply Modal -->
    <div v-if="showReplyModalFlag" class="reply-modal-overlay" @click.self="closeReplyModal">
      <div class="reply-modal">
        <div class="reply-modal-header">
          <h3 class="reply-modal-title">
            <i class="bi bi-reply"></i>
            Trả lời bình luận
          </h3>
          <button @click="closeReplyModal" class="reply-modal-close">
            <i class="bi bi-x"></i>
          </button>
        </div>

        <div v-if="selectedCommentForReply" class="original-comment">
          <div class="original-comment-user">
            <i class="bi bi-person"></i>
            {{ selectedCommentForReply.user?.name_user || 'Người dùng' }}
          </div>
          <div class="original-comment-content">
            {{ selectedCommentForReply.comment_content }}
          </div>
        </div>

        <div class="reply-input-group">
          <label for="reply-content">Nội dung phản hồi:</label>
          <textarea
            id="reply-content"
            v-model="replyContent"
            class="reply-textarea"
            placeholder="Nhập phản hồi của bạn..."
            :disabled="submittingReply"
          ></textarea>
        </div>

        <div class="reply-actions">
          <button @click="closeReplyModal" class="reply-cancel-btn" :disabled="submittingReply">
            Hủy
          </button>
          <button @click="submitAdminReply" class="reply-submit-btn" :disabled="submittingReply || !replyContent.trim()">
            <i v-if="submittingReply" class="bi bi-arrow-clockwise spinning"></i>
            <i v-else class="bi bi-send"></i>
            {{ submittingReply ? 'Đang gửi...' : 'Gửi phản hồi' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios'

export default {
  name: 'AdminCommentsWithReply',
  data() {
    return {
      comments: [],
      pagination: {
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 0,
        from: 0,
        to: 0
      },
      stats: {
        total: 0,
        approved: 0,
        hidden: 0,
        replied: 0
      },
      loading: false,
      error: '',
      searchTerm: '',
      selectedStatus: '',
      selectedProduct: '',
      selectedReplied: '',
      notification: {
        show: false,
        type: '',
        message: ''
      },
      products: [],
      searchTimeout: null,
      
      // Reply functionality - sử dụng reactive objects
      showReplyModalFlag: false,
      selectedCommentForReply: null,
      replyContent: '',
      submittingReply: false,
      adminReplies: {}, // Vue 3 sẽ tự động làm reactive
      showRepliesFor: {} // Vue 3 sẽ tự động làm reactive
    }
  },
  computed: {
    visiblePages() {
      const pages = []
      const start = Math.max(1, this.pagination.current_page - 2)
      const end = Math.min(this.pagination.last_page, this.pagination.current_page + 2)
      
      for (let i = start; i <= end; i++) {
        pages.push(i)
      }
      return pages
    }
  },
  created() {
    this.setupApi()
    this.fetchComments()
  },
  methods: {
    setupApi() {
      const getToken = () => {
        return localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token')
      }

      this.api = axios.create({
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
    },
    
    async fetchComments(page = 1) {
      this.loading = true
      this.error = ''
      try {
        const params = { page }
        
        if (this.searchTerm) params.search = this.searchTerm
        if (this.selectedStatus) params.status = this.selectedStatus
        if (this.selectedProduct) params.product = this.selectedProduct
        if (this.selectedReplied) params.replied = this.selectedReplied

        const response = await this.api.get('/admin/comments', { params })
        
        if (response.data.success) {
          this.comments = response.data.data.data || []
          this.pagination = {
            current_page: response.data.data.current_page,
            last_page: response.data.data.last_page,
            per_page: response.data.data.per_page,
            total: response.data.data.total,
            from: response.data.data.from,
            to: response.data.data.to
          }
          
          const uniqueProducts = [...new Set(this.comments.map(comment => comment.product?.product_name).filter(Boolean))]
          this.products = uniqueProducts
          
          this.comments.forEach(comment => {
            if (comment.has_admin_reply && comment.admin_replies) {
              this.adminReplies[comment.id] = comment.admin_replies
            }
          })
          
          this.calculateStats()
        }
      } catch (err) {
        this.error = 'Không thể tải dữ liệu bình luận'
        this.showNotification('error', 'Lỗi khi tải dữ liệu')
        console.error('Fetch comments error:', err)
      } finally {
        this.loading = false
      }
    },

    calculateStats() {
      this.stats = {
        total: this.pagination.total,
        approved: this.comments.filter(c => c.status === 'Hiện thị').length,
        hidden: this.comments.filter(c => c.status === 'Ẩn').length,
        replied: this.comments.filter(c => c.has_admin_reply).length
      }
    },

    async updateStatus(id, status) {
      try {
        await this.api.patch(`/admin/comments/${id}`, { status })
        await this.fetchComments(this.pagination.current_page)
        
        const statusMessage = status === 'Hiện thị' ? 'hiện thị' : 'ẩn'
        this.showNotification('success', `Đã ${statusMessage} bình luận thành công`)
      } catch (err) {
        this.showNotification('error', 'Lỗi khi cập nhật trạng thái bình luận')
        console.error('Update status error:', err)
      }
    },

    async deleteComment(id) {
      const confirmDelete = await this.showConfirmDialog(
        'Xóa bình luận',
        'Bạn có chắc muốn xóa bình luận này.',
        'Xóa',
        'Hủy'
      )
      
      if (!confirmDelete) return
      
      try {
        await this.api.delete(`/admin/comments/${id}`)
        await this.fetchComments(this.pagination.current_page)
        this.showNotification('success', 'Đã xóa bình luận thành công')
      } catch (err) {
        this.showNotification('error', 'Lỗi khi xóa bình luận')
        console.error('Delete comment error:', err)
      }
    },

    showReplyModal(comment) {
      this.selectedCommentForReply = comment
      this.replyContent = ''
      this.showReplyModalFlag = true
      this.loadCommentReplies(comment.id)
    },

    closeReplyModal() {
      this.showReplyModalFlag = false
      this.selectedCommentForReply = null
      this.replyContent = ''
    },

    async submitAdminReply() {
      if (!this.replyContent.trim()) {
        this.showNotification('warning', 'Vui lòng nhập nội dung phản hồi')
        return
      }

      this.submittingReply = true
      try {
        const response = await this.api.post(
          `/admin/comments/${this.selectedCommentForReply.id}/replies`,
          { reply_content: this.replyContent }
        )

        if (response.data.success) {
          this.showNotification('success', '✨ Đã gửi phản hồi thành công!')
          
          if (!this.adminReplies[this.selectedCommentForReply.id]) {
            this.adminReplies[this.selectedCommentForReply.id] = []
          }
          this.adminReplies[this.selectedCommentForReply.id].push(response.data.data)
          
          const commentIndex = this.comments.findIndex(c => c.id === this.selectedCommentForReply.id)
          if (commentIndex !== -1) {
            this.comments[commentIndex].has_admin_reply = true
            this.comments[commentIndex].admin_replied_at = new Date().toISOString()
          }

          this.closeReplyModal()
          this.refreshData()
        }
      } catch (err) {
        this.showNotification('error', 'Lỗi khi trả lời comment')
        console.error('Reply error:', err)
      } finally {
        this.submittingReply = false
      }
    },

    async loadCommentReplies(commentId) {
      try {
        const response = await this.api.get(`/admin/comments/${commentId}/replies`)
        if (response.data.success) {
          this.adminReplies[commentId] = response.data.data
        }
      } catch (err) {
        console.error('Error loading replies:', err)
      }
    },

    toggleReplies(commentId) {
      this.showRepliesFor[commentId] = !this.showRepliesFor[commentId]
      
      if (this.showRepliesFor[commentId] && !this.adminReplies[commentId]) {
        this.loadCommentReplies(commentId)
      }
    },

    async deleteAdminReply(replyId, commentId) {
      const confirmDelete = await this.showConfirmDialog(
        'Xóa phản hồi',
        'Bạn có chắc muốn xóa phản hồi này?',
        'Xóa',
        'Hủy'
      )

      if (!confirmDelete) return

      try {
        const response = await this.api.delete(`/admin/replies/${replyId}`)
        if (response.data.success) {
          const replies = this.adminReplies[commentId]
          if (replies) {
            const index = replies.findIndex(r => r.id === replyId)
            if (index !== -1) {
              replies.splice(index, 1)
            }
          }
          
          this.showNotification('success', 'Xóa phản hồi thành công')
          this.refreshData()
        }
      } catch (err) {
        this.showNotification('error', 'Lỗi khi xóa phản hồi')
        console.error('Delete reply error:', err)
      }
    },

    async updateReplyStatus(replyId, commentId, status) {
      try {
        const response = await this.api.patch(`/admin/replies/${replyId}`, { status })
        
        if (response.data.success) {
          const replies = this.adminReplies[commentId]
          if (replies) {
            const reply = replies.find(r => r.id === replyId)
            if (reply) {
              reply.status = status
            }
          }
          
          const statusText = status === 'Hiện thị' ? 'hiển thị' : 'ẩn'
          this.showNotification('success', `Đã ${statusText} phản hồi`)
        }
      } catch (err) {
        this.showNotification('error', 'Lỗi khi cập nhật trạng thái phản hồi')
        console.error('Update reply status error:', err)
      }
    },

   showConfirmDialog(title, message, confirmText = 'Xác nhận', cancelText = 'Hủy') {
  return new Promise((resolve) => {
    // Tạo unique ID để tránh conflict
    const modalId = `confirm-modal-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`
    
    const modal = document.createElement('div')
    modal.className = 'confirm-modal-overlay'
    modal.id = modalId
    
    // Sử dụng textContent thay vì innerHTML để tránh XSS
    modal.innerHTML = `
      <div class="confirm-modal">
        <div class="confirm-modal-header">
          <h3 class="confirm-modal-title">
            ⚠️ ${this.escapeHtml(title)}
          </h3>
        </div>
        <div class="confirm-modal-body">
          <p>${this.escapeHtml(message)}</p>
        </div>
        <div class="confirm-modal-actions">
          <button class="confirm-cancel-btn" data-action="cancel">
            ${this.escapeHtml(cancelText)}
          </button>
          <button class="confirm-delete-btn" data-action="confirm">
            🗑️ ${this.escapeHtml(confirmText)}
          </button>
        </div>
      </div>
    `
    
    // Thêm event listeners thay vì onclick inline
    const handleClick = (e) => {
      const action = e.target.getAttribute('data-action')
      if (action === 'cancel' || action === 'confirm') {
        modal.remove()
        resolve(action === 'confirm')
      }
    }
    
    // Click outside to close
    const handleOverlayClick = (e) => {
      if (e.target === modal) {
        modal.remove()
        resolve(false)
      }
    }
    
    // Keyboard escape to close
    const handleKeydown = (e) => {
      if (e.key === 'Escape') {
        modal.remove()
        resolve(false)
        document.removeEventListener('keydown', handleKeydown)
      }
    }
    
    // Add event listeners
    modal.addEventListener('click', handleClick)
    modal.addEventListener('click', handleOverlayClick)
    document.addEventListener('keydown', handleKeydown)
    
    // Append to body
    document.body.appendChild(modal)
    
    // Focus first button after render
    setTimeout(() => {
      const cancelBtn = modal.querySelector('.confirm-cancel-btn')
      if (cancelBtn) cancelBtn.focus()
    }, 50)
    
    // Auto cleanup after 30 seconds to prevent memory leaks
    setTimeout(() => {
      if (document.getElementById(modalId)) {
        modal.remove()
        resolve(false)
        document.removeEventListener('keydown', handleKeydown)
      }
    }, 30000)
  })
},

// Helper method để escape HTML
escapeHtml(text) {
  const div = document.createElement('div')
  div.textContent = text
  return div.innerHTML
},

    getAdminDisplayName(admin) {
      return admin ? (admin.name_user || admin.name || admin.email) : 'Admin'
    },

    hasVisibleReplies(commentId) {
      const replies = this.adminReplies[commentId]
      return replies && replies.length > 0
    },

    getReplyCount(commentId) {
      const replies = this.adminReplies[commentId]
      return replies && replies.length ? replies.length : 0
    },

    showNotification(type, message) {
      this.notification = { show: true, type, message }
      setTimeout(() => {
        this.notification.show = false
      }, 5000)
    },

    closeNotification() {
      this.notification.show = false
    },

    getNotificationIcon(type) {
      switch (type) {
        case 'success': return 'bi-check-circle'
        case 'error': return 'bi-x-circle'
        case 'warning': return 'bi-exclamation-triangle'
        case 'info': return 'bi-info-circle'
        default: return 'bi-info-circle'
      }
    },

    getStatusClass(status) {
      switch (status) {
        case 'Hiện thị': return 'status-approved'
        case 'Ẩn': return 'status-hidden'
        default: return 'status-approved'
      }
    },

    getStatusIcon(status) {
      switch (status) {
        case 'Hiện thị': return 'bi-check-circle'
        case 'Ẩn': return 'bi-eye-slash'
        default: return 'bi-check-circle'
      }
    },

    formatDate(dateString) {
      if (!dateString) return 'N/A'
      return new Date(dateString).toLocaleDateString('vi-VN', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      })
    },

    handleSearch() {
      clearTimeout(this.searchTimeout)
      this.searchTimeout = setTimeout(() => {
        this.fetchComments(1)
      }, 500)
    },

    handleFilter() {
      this.fetchComments(1)
    },

    clearFilters() {
      this.searchTerm = ''
      this.selectedStatus = ''
      this.selectedProduct = ''
      this.selectedReplied = ''
      this.fetchComments(1)
    },

    refreshData() {
      this.fetchComments(this.pagination.current_page)
    },

    retryFetch() {
      this.fetchComments(this.pagination.current_page)
    },

    changePage(page) {
      if (page >= 1 && page <= this.pagination.last_page) {
        this.fetchComments(page)
      }
    },

    handleImageError(event) {
      event.target.style.display = 'none'
    }
  }
}
</script>

<style>
/* CSS Global cho Confirm Modal - cần thiết vì modal được tạo bằng JavaScript */
.confirm-modal-overlay {
  position: fixed !important;
  top: 0 !important;
  left: 0 !important;
  right: 0 !important;
  bottom: 0 !important;
  background: rgba(0, 0, 0, 0.6) !important;
  backdrop-filter: blur(4px) !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  z-index: 2000 !important;
  animation: fadeIn 0.2s ease !important;
  padding: 20px !important;
}

.confirm-modal {
  background: white !important;
  border-radius: 16px !important;
  width: 100% !important;
  max-width: 420px !important;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3) !important;
  animation: slideIn 0.3s ease !important;
  max-height: 90vh !important;
  overflow-y: auto !important;
  position: relative !important;
}

.confirm-modal-header {
  padding: 24px 24px 16px 24px !important;
  border-bottom: 1px solid #e5e7eb !important;
  background: #fefefe !important;
  border-radius: 16px 16px 0 0 !important;
}

.confirm-modal-title {
  font-size: 1.25rem !important;
  font-weight: 600 !important;
  color: #dc2626 !important;
  margin: 0 !important;
  display: flex !important;
  align-items: center !important;
  gap: 12px !important;
}

.confirm-modal-title i {
  font-size: 1.5rem !important;
  color: #f59e0b !important;
}

.confirm-modal-body {
  padding: 20px 24px !important;
  background: white !important;
}

.confirm-modal-body p {
  color: #4b5563 !important;
  line-height: 1.6 !important;
  margin: 0 !important;
  font-size: 1rem !important;
}

.confirm-modal-actions {
  display: flex !important;
  gap: 12px !important;
  padding: 20px 24px !important;
  justify-content: flex-end !important;
  background: #f9fafb !important;
  border-radius: 0 0 16px 16px !important;
  border-top: 1px solid #e5e7eb !important;
}

.confirm-cancel-btn,
.confirm-delete-btn {
  padding: 12px 24px !important;
  border-radius: 10px !important;
  font-weight: 600 !important;
  cursor: pointer !important;
  transition: all 0.3s ease !important;
  border: none !important;
  font-size: 0.9rem !important;
  display: flex !important;
  align-items: center !important;
  gap: 8px !important;
}

.confirm-cancel-btn {
  background: #f3f4f6 !important;
  color: #374151 !important;
  border: 2px solid #e5e7eb !important;
}

.confirm-cancel-btn:hover {
  background: #e5e7eb !important;
  border-color: #d1d5db !important;
  transform: translateY(-1px) !important;
}

.confirm-delete-btn {
  background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
  color: white !important;
  box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3) !important;
}

.confirm-delete-btn:hover {
  background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%) !important;
  transform: translateY(-2px) !important;
  box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4) !important;
}

.confirm-cancel-btn:focus,
.confirm-delete-btn:focus {
  outline: none !important;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateY(-20px) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

/* Responsive cho Confirm Modal */
@media (max-width: 768px) {
  .confirm-modal {
    max-width: calc(100% - 40px) !important;
    margin: 0 !important;
  }

  .confirm-modal-header,
  .confirm-modal-body,
  .confirm-modal-actions {
    padding: 16px 20px !important;
  }
}

@media (max-width: 480px) {
  .confirm-modal {
    max-width: calc(100% - 20px) !important;
  }

  .confirm-modal-header,
  .confirm-modal-body,
  .confirm-modal-actions {
    padding: 12px 16px !important;
  }

  .confirm-modal-actions {
    flex-direction: column !important;
  }

  .confirm-cancel-btn,
  .confirm-delete-btn {
    width: 100% !important;
    justify-content: center !important;
  }
}

</style>

<style scoped>
/* Giữ nguyên style từ component cũ và thêm style mới cho admin replies */

.comments-page {
  padding: 20px;
  background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
  min-height: 100vh;
  font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

/* Toast notifications */
.toast-notification {
  position: fixed;
  top: 20px;
  right: 20px;
  padding: 12px 20px;
  border-radius: 10px;
  color: white;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: 10px;
  z-index: 1000;
  box-shadow: 0 6px 24px rgba(0, 0, 0, 0.15);
  backdrop-filter: blur(10px);
  font-size: 0.9rem;
}

.toast-success {
  background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
}

.toast-error {
  background: linear-gradient(135deg, #ef4444 0%, #f87171 100%);
}

.toast-warning {
  background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
}

.toast-info {
  background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
}

.toast-close {
  background: none;
  border: none;
  color: white;
  cursor: pointer;
  padding: 2px;
  border-radius: 4px;
  transition: background-color 0.2s;
}

.toast-close:hover {
  background: rgba(255, 255, 255, 0.2);
}

/* Admin Reply Status Indicator */
.has-reply-indicator {
  display: flex;
  align-items: center;
  gap: 6px;
  color: #10b981;
  font-size: 0.8rem;
  margin-top: 8px;
  padding: 4px 8px;
  background: rgba(16, 185, 129, 0.1);
  border-radius: 6px;
  border: 1px solid rgba(16, 185, 129, 0.2);
}

/* Admin Replies Section */
.admin-replies-section {
  margin-top: 16px;
  border-top: 1px solid #e2e8f0;
  padding-top: 16px;
}

.replies-toggle {
  background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 10px 16px;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.9rem;
  color: #64748b;
  width: 100%;
  justify-content: center;
  font-weight: 500;
}

.replies-toggle:hover {
  background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
  border-color: #ff7900;
  color: #ff7900;
  transform: translateY(-1px);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.admin-replies-list {
  margin-top: 16px;
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding: 0;
}

.admin-reply-card {
  background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%);
  border-radius: 12px;
  padding: 16px;
  border-left: 4px solid #10b981;
  border: 1px solid #e2e8f0;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
  transition: all 0.3s ease;
  position: relative;
}

.admin-reply-card::before {
  content: '';
  position: absolute;
  top: -1px;
  right: -1px;
  bottom: -1px;
  left: -1px;
  background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(52, 211, 153, 0.1) 100%);
  border-radius: 12px;
  z-index: -1;
  opacity: 0;
  transition: opacity 0.3s ease;
}

.admin-reply-card:hover::before {
  opacity: 1;
}

.admin-reply-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
  border-color: rgba(16, 185, 129, 0.3);
}

.admin-reply-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
}

.admin-info {
  display: flex;
  align-items: center;
  gap: 10px;
}

.admin-badge {
  background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
  color: white;
  padding: 4px 12px;
  border-radius: 16px;
  font-size: 0.75rem;
  font-weight: 600;
  letter-spacing: 0.5px;
  text-transform: uppercase;
  box-shadow: 0 2px 4px rgba(16, 185, 129, 0.3);
}

.admin-name {
  color: #1e293b;
  font-weight: 600;
  font-size: 0.9rem;
}

.reply-date {
  color: #94a3b8;
  font-size: 0.8rem;
  font-weight: 500;
}

.admin-reply-content {
  color: #1e293b;
  line-height: 1.6;
  font-size: 0.95rem;
  margin-bottom: 14px;
  padding: 12px 16px;
  background: white;
  border-radius: 8px;
  border: 1px solid rgba(16, 185, 129, 0.1);
  position: relative;
}

.admin-reply-content::before {
  content: '"';
  position: absolute;
  top: -5px;
  left: 8px;
  font-size: 2rem;
  color: #10b981;
  opacity: 0.3;
  font-family: Georgia, serif;
}

.reply-actions-mini {
  display: flex;
  gap: 8px;
  justify-content: flex-end;
}

.reply-action-btn {
  padding: 6px 12px;
  border: none;
  border-radius: 8px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 5px;
  font-size: 0.8rem;
  min-width: 70px;
  justify-content: center;
}

.reply-hide-btn {
  background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
  color: white;
}

.reply-hide-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 3px 12px rgba(245, 158, 11, 0.4);
}

.reply-show-btn {
  background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
  color: white;
}

.reply-show-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 3px 12px rgba(59, 130, 246, 0.4);
}

.reply-delete-btn {
  background: linear-gradient(135deg, #ef4444 0%, #f87171 100%);
  color: white;
}

.reply-delete-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 3px 12px rgba(239, 68, 68, 0.4);
}

.reply-action-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

/* Reply Modal */
.reply-modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 20px;
}

.reply-modal {
  background: white;
  border-radius: 16px;
  width: 100%;
  max-width: 600px;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.reply-modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px;
  border-bottom: 1px solid #e2e8f0;
}

.reply-modal-title {
  font-size: 1.2rem;
  font-weight: 600;
  color: #1e293b;
  margin: 0;
  display: flex;
  align-items: center;
  gap: 8px;
}

.reply-modal-close {
  background: none;
  border: none;
  cursor: pointer;
  padding: 8px;
  border-radius: 8px;
  transition: background-color 0.2s;
  color: #64748b;
}

.reply-modal-close:hover {
  background: #f1f5f9;
  color: #1e293b;
}

.original-comment {
  padding: 20px;
  border-bottom: 1px solid #e2e8f0;
  background: #f8fafc;
}

.original-comment-user {
  display: flex;
  align-items: center;
  gap: 6px;
  color: #64748b;
  font-size: 0.9rem;
  margin-bottom: 8px;
}

.original-comment-content {
  color: #1e293b;
  line-height: 1.5;
  padding: 12px;
  background: white;
  border-radius: 8px;
  border-left: 3px solid #ff7900;
}

.reply-input-group {
  padding: 20px;
}

.reply-input-group label {
  display: block;
  color: #374151;
  font-weight: 500;
  margin-bottom: 8px;
}

.reply-textarea {
  width: 100%;
  min-height: 120px;
  padding: 12px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  font-family: inherit;
  font-size: 0.9rem;
  line-height: 1.5;
  resize: vertical;
  transition: all 0.3s ease;
}

.reply-textarea:focus {
  outline: none;
  border-color: #ff7900;
  box-shadow: 0 0 0 3px rgba(255, 121, 0, 0.1);
}

.reply-textarea::placeholder {
  color: #94a3b8;
}

.reply-textarea:disabled {
  background: #f1f5f9;
  cursor: not-allowed;
}

.reply-actions {
  display: flex;
  gap: 12px;
  padding: 20px;
  border-top: 1px solid #e2e8f0;
  justify-content: flex-end;
}

.reply-cancel-btn {
  padding: 10px 20px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: white;
  color: #64748b;
  cursor: pointer;
  transition: all 0.3s ease;
  font-weight: 500;
}

.reply-cancel-btn:hover:not(:disabled) {
  background: #f8fafc;
  border-color: #94a3b8;
}

.reply-submit-btn {
  padding: 10px 20px;
  border: none;
  border-radius: 8px;
  background: linear-gradient(135deg, #ff7900 0%, #ff9100 100%);
  color: white;
  cursor: pointer;
  transition: all 0.3s ease;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: 6px;
}

.reply-submit-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 121, 0, 0.3);
}

.reply-submit-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  transform: none;
}

.spinning {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* Reply button styling */
.reply-btn {
  background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%);
  color: white;
}

.reply-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3);
}

/* Giữ nguyên tất cả style còn lại từ component cũ */
.page-header {
  background: white;
  border-radius: 16px;
  padding: 24px;
  margin-bottom: 20px;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
  border: 1px solid rgba(0, 0, 0, 0.06);
}

.header-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 20px;
}

.title-section {
  flex: 1;
}

.page-title {
  font-size: 2rem;
  font-weight: 700;
  color: #ff7900;
  margin: 0 0 6px 0;
  display: flex;
  align-items: center;
  gap: 12px;
}

.page-title i {
  font-size: 1.8rem;
  color: #ff7900;
}

.page-subtitle {
  color: #64748b;
  font-size: 1rem;
  margin: 0;
}

.header-stats {
  display: flex;
  gap: 12px;
}

.stat-card {
  background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
  border-radius: 12px;
  padding: 16px;
  text-align: center;
  border: 1px solid rgba(0, 0, 0, 0.06);
  min-width: 85px;
  transition: transform 0.2s ease;
}

.stat-card:hover {
  transform: translateY(-2px);
}

.stat-number {
  display: block;
  font-size: 1.6rem;
  font-weight: 700;
  color: #ff7900;
  line-height: 1;
}

.stat-label {
  display: block;
  color: #64748b;
  font-size: 0.8rem;
  margin-top: 4px;
}

.filters-section {
  display: flex;
  gap: 16px;
  margin-bottom: 20px;
  flex-wrap: nowrap;
  align-items: flex-end;
  background: white;
  padding: 20px;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
  border: 1px solid rgba(0, 0, 0, 0.06);
}

.search-group {
  flex: 2;
  min-width: 300px;
}

.search-wrapper {
  position: relative;
}

.search-wrapper i {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  color: #94a3b8;
  font-size: 1rem;
}

.search-input {
  width: 100%;
  padding: 12px 12px 12px 40px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: white;
  color: #1e293b;
  font-size: 0.9rem;
  transition: all 0.3s ease;
}

.search-input::placeholder {
  color: #94a3b8;
}

.search-input:focus {
  outline: none;
  border-color: #ff7900;
  box-shadow: 0 0 0 3px rgba(255, 121, 0, 0.1);
}

.filter-group {
  flex: 1;
  min-width: 180px;
}

.filter-group label {
  display: block;
  color: #374151;
  font-weight: 500;
  margin-bottom: 6px;
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 0.9rem;
}

.filter-select {
  width: 100%;
  padding: 12px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: white;
  color: #1e293b;
  font-size: 0.9rem;
  transition: all 0.3s ease;
}

.filter-select:focus {
  outline: none;
  border-color: #ff7900;
  box-shadow: 0 0 0 3px rgba(255, 121, 0, 0.1);
}

.filter-actions {
  display: flex;
  gap: 10px;
  flex-shrink: 0;
  align-self: flex-end;
}

.clear-filters-btn,
.refresh-btn,
.retry-btn {
  padding: 12px 16px;
  border: none;
  border-radius: 8px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 0.85rem;
  white-space: nowrap;
}

.clear-filters-btn {
  background: linear-gradient(135deg, #ef4444 0%, #f87171 100%);
  color: white;
}

.clear-filters-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
}

.refresh-btn {
  background: linear-gradient(135deg, #ff7900 0%, #ff9100 100%);
  color: white;
}

.refresh-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 121, 0, 0.3);
}

.retry-btn {
  background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
  color: white;
}

.retry-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
}

.loading-state,
.error-state {
  text-align: center;
  padding: 60px 20px;
  color: #1e293b;
}

.loading-spinner {
  width: 40px;
  height: 40px;
  border: 3px solid #e2e8f0;
  border-top: 3px solid #ff7900;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin: 0 auto 16px;
}

.error-state i {
  font-size: 2.5rem;
  margin-bottom: 12px;
  color: #ef4444;
}

.comments-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 18px;
  margin-bottom: 28px;
  align-items: start; /* Các cards sẽ align từ trên xuống, không stretch */
}

.comment-card {
  background: white;
  border-radius: 16px;
  padding: 20px;
  border: 1px solid rgba(0, 0, 0, 0.06);
  transition: all 0.3s ease;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
  display: flex;
  flex-direction: column;
  height: fit-content; /* Chỉ cao vừa đủ nội dung */
}

.comment-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
  border-color: rgba(255, 121, 0, 0.2);
}

/* Đảm bảo comment-body không có margin bottom thừa */
.comment-body {
  margin-bottom: 16px;
  flex-grow: 1; /* Chiếm không gian còn lại */
}

/* Comment actions luôn ở dưới cùng */
.comment-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-top: auto; /* Đẩy xuống dưới cùng */
}

/* Admin Replies Section - chỉ xuất hiện khi cần */
.admin-replies-section {
  margin-top: 16px;
  border-top: 1px solid #e2e8f0;
  padding-top: 16px;
  flex-shrink: 0; /* Không co lại */
}

.comment-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 14px;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 10px;
}

.user-avatar {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  position: relative;
  border: 2px solid #e2e8f0;
  background: linear-gradient(135deg, #ff7900 0%, #ff9100 100%);
  flex-shrink: 0;
  transition: all 0.3s ease;
}

.user-avatar:hover {
  border-color: #ff7900;
  transform: scale(1.05);
}

.user-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.user-avatar-text {
  color: white;
  font-weight: 600;
  font-size: 0.9rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.user-details {
  flex: 1;
}

.user-name {
  color: #1e293b;
  font-weight: 600;
  font-size: 0.9rem;
  margin-bottom: 2px;
}

.user-email {
  color: #64748b;
  font-size: 0.8rem;
  margin-bottom: 2px;
}

.comment-date {
  color: #94a3b8;
  font-size: 0.75rem;
}

.comment-status {
  padding: 4px 10px;
  border-radius: 16px;
  font-size: 0.75rem;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: 4px;
}

.comment-status.status-approved {
  background: rgba(34, 197, 94, 0.1);
  color: #22c55e;
  border: 1px solid rgba(34, 197, 94, 0.2);
}

.comment-status.status-hidden {
  background: rgba(239, 68, 68, 0.1);
  color: #ef4444;
  border: 1px solid rgba(239, 68, 68, 0.2);
}

.comment-body {
  margin-bottom: 16px;
}

.product-info {
  display: flex;
  align-items: center;
  gap: 6px;
  color: #64748b;
  font-size: 0.8rem;
  margin-bottom: 10px;
}

.product-info i {
  color: #94a3b8;
}

.comment-content {
  color: #1e293b;
  line-height: 1.5;
  font-size: 0.9rem;
  padding: 12px;
  background: #f8fafc;
  border-radius: 10px;
  border-left: 3px solid #ff7900;
}

.comment-rating {
  display: flex;
  align-items: center;
  gap: 4px;
  color: #f59e0b;
  font-size: 0.8rem;
  margin-top: 8px;
}

.comment-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.action-btn {
  padding: 8px 12px;
  border: none;
  border-radius: 8px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 0.8rem;
}

.hide-btn {
  background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
  color: white;
}

.hide-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
}

.show-btn {
  background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
  color: white;
}

.show-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.delete-btn {
  background: linear-gradient(135deg, #ef4444 0%, #f87171 100%);
  color: white;
}

.delete-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
}

.action-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  transform: none;
}

.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: #1e293b;
}

.empty-icon {
  font-size: 3rem;
  margin-bottom: 20px;
  opacity: 0.6;
  color: #94a3b8;
}

.empty-state h3 {
  font-size: 1.3rem;
  margin-bottom: 10px;
  font-weight: 600;
  color: #1e293b;
}

.empty-state p {
  color: #64748b;
  font-size: 1rem;
}

.pagination {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 6px;
  margin-top: 28px;
}

.page-btn {
  padding: 10px 14px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: white;
  color: #1e293b;
  cursor: pointer;
  transition: all 0.3s ease;
  font-weight: 500;
  font-size: 0.9rem;
}

.page-btn:hover:not(:disabled) {
  background: #f8fafc;
  transform: translateY(-2px);
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
}

.page-btn.active {
  background: linear-gradient(135deg, #ff7900 0%, #ff9100 100%);
  color: white;
  border-color: #ff7900;
}

.page-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.pagination-info {
  text-align: center;
  margin-top: 16px;
}

.pagination-info p {
  color: #64748b;
  font-size: 0.9rem;
}

/* Confirm Modal CSS đã được chuyển sang global style */
@media (max-width: 1024px) {
  .filters-section {
    flex-wrap: wrap;
    gap: 12px;
  }

  .search-group {
    flex: 1;
    min-width: 250px;
  }

  .filter-group {
    flex: 1;
    min-width: 160px;
  }

  .comments-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .comments-page {
    padding: 12px;
  }

  .page-header {
    padding: 20px;
  }

  .header-content {
    flex-direction: column;
    align-items: flex-start;
  }

  .header-stats {
    width: 100%;
    justify-content: center;
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 8px;
  }

  .filters-section {
    flex-direction: column;
    flex-wrap: wrap;
    padding: 16px;
  }

  .search-group,
  .filter-group {
    min-width: unset;
    flex: none;
  }

  .filter-actions {
    width: 100%;
    justify-content: center;
    align-self: center;
    margin-top: 16px;
  }

  .comments-grid {
    grid-template-columns: 1fr;
  }

  .page-title {
    font-size: 1.6rem;
  }

  .comment-actions {
    justify-content: center;
  }

  .comment-card {
    padding: 16px;
  }

  .reply-modal {
    margin: 10px;
    max-width: calc(100% - 20px);
  }

  /* Confirm Modal responsive đã được chuyển sang global style */
}

@media (max-width: 480px) {
  .comment-header {
    flex-direction: column;
    gap: 10px;
  }

  .comment-status {
    align-self: flex-start;
  }

  .filters-section {
    padding: 12px;
  }

  .filter-actions {
    flex-direction: column;
    gap: 8px;
  }

  .clear-filters-btn,
  .refresh-btn {
    width: 100%;
    justify-content: center;
  }

  .comments-grid {
    grid-template-columns: 1fr;
  }

  /* Confirm Modal responsive đã được chuyển sang global style */
}
</style>