<template>
  <div class="blog-page">
    <!-- Header Section -->
    <header class="page-header">
      <div class="container">
        <h1 class="page-title">Voucher Khuyến Mãi</h1>
        <p class="page-description">Những ưu đãi đặc biệt dành riêng cho bạn</p>
      </div>
    </header>

    <main class="main-content">
      <div class="container">
        <!-- Vouchers Section -->
        <section class="vouchers-section">
          <div v-if="loading.vouchers" class="loading-state">
            <div class="spinner"></div>
            <p>Đang tải voucher...</p>
          </div>

          <div v-else-if="vouchers.length === 0" class="empty-state">
            <div class="empty-icon">🎫</div>
            <h3>Chưa có voucher nào</h3>
            <p>Hãy quay lại sau để không bỏ lỡ những ưu đãi tuyệt vời!</p>
          </div>

          <div v-else class="vouchers-grid">
            <div 
              v-for="voucher in vouchers" 
              :key="voucher.id" 
              class="voucher-card"
              :class="{ 'voucher-expired': voucher.is_expired }"
            >
              <!-- Voucher Header -->
              <div class="voucher-header">
                <div class="discount-display">
                  <div class="discount-value">{{ voucher.formatted_discount }}</div>
                  <div class="discount-type">{{ getDiscountTypeText(voucher.discount_type) }}</div>
                </div>
                <div class="voucher-status" :class="{ 'active': !voucher.is_expired, 'expired': voucher.is_expired }">
                  {{ voucher.is_expired ? 'Hết hạn' : 'Còn hiệu lực' }}
                </div>
              </div>
              
              <!-- Voucher Body -->
              <div class="voucher-body">
                <h3 class="voucher-title">{{ voucher.voucher_name }}</h3>
                
                <div class="voucher-code-section">
                  <label class="code-label">Mã voucher:</label>
                  <div class="code-container">
                    <span class="voucher-code">{{ voucher.code }}</span>
                    <button 
                      class="copy-button" 
                      @click="copyVoucherCode(voucher.code)"
                      :disabled="voucher.is_expired"
                    >
                      📋
                    </button>
                  </div>
                </div>
                
                <div v-if="voucher.max_discount_amount && voucher.discount_type === 2" class="max-discount">
                  Giảm tối đa {{ formatCurrency(voucher.max_discount_amount) }}
                </div>
                
                <div class="voucher-conditions">
                  <div v-if="voucher.min_order_amount" class="condition-item">
                    <strong>Đơn hàng tối thiểu:</strong> {{ formatCurrency(voucher.min_order_amount) }}
                  </div>
                  <div class="condition-item">
                    <strong>Số lượng còn lại:</strong> {{ voucher.quantity }}
                  </div>
                  <div class="condition-item validity-info">
                    <strong>Thời gian:</strong> {{ formatDate(voucher.start_date) }} - {{ formatDate(voucher.end_date) }}
                  </div>
                </div>

                <div v-if="voucher.description" class="voucher-description">
                  {{ voucher.description }}
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>
    </main>
  </div>
</template>

<script>
import axios from 'axios'

export default {
  name: 'BlogPage',
  data() {
    return {
      vouchers: [],
      loading: {
        vouchers: false
      },
      error: null,
      apiBaseUrl: 'http://localhost:8000/api'
    }
  },

  async mounted() {
    await this.fetchVouchers()
  },

  methods: {
    async fetchVouchers() {
      this.loading.vouchers = true
      try {
        const response = await axios.get(`${this.apiBaseUrl}/getVouchers`)
        
        if (response.data.success) {
          this.vouchers = (response.data.data || response.data.datavouchers || [])
            .filter(voucher => voucher && voucher.code)
            .map(voucher => {
              // Fix format discount - backend đang bị sai
              let correctedDiscount = voucher.formatted_discount
              if (voucher.discount_type === 1) {
                // Type 1 = phần trăm
                correctedDiscount = voucher.discount_value + '%'
              } else if (voucher.discount_type === 2) {
                // Type 2 = cố định (VND)  
                correctedDiscount = this.formatCurrency(voucher.discount_value)
              }
              
              return {
                ...voucher,
                formatted_discount: correctedDiscount,
                is_expired: new Date(voucher.end_date) < new Date()
              }
            })
        }
      } catch (error) {
        console.error('Lỗi khi tải voucher:', error)
        this.vouchers = []
      } finally {
        this.loading.vouchers = false
      }
    },

    formatCurrency(amount) {
      if (!amount) return '0₫'
      return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND',
        minimumFractionDigits: 0
      }).format(amount)
    },

    formatDate(dateString) {
      if (!dateString) return ''
      const date = new Date(dateString)
      return date.toLocaleDateString('vi-VN', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
      })
    },

    getDiscountTypeText(type) {
      switch (parseInt(type)) {
        case 1: return 'Giảm phần trăm'
        case 2: return 'Giảm cố định'  
        case 3: return 'Miễn phí ship'
        default: return 'Khuyến mãi'
      }
    },

    copyVoucherCode(code) {
      if (navigator.clipboard) {
        navigator.clipboard.writeText(code).then(() => {
          this.showCopySuccess(code)
        }).catch(() => {
          this.fallbackCopy(code)
        })
      } else {
        this.fallbackCopy(code)
      }
    },

    fallbackCopy(text) {
      const textArea = document.createElement('textarea')
      textArea.value = text
      document.body.appendChild(textArea)
      textArea.select()
      document.execCommand('copy')
      document.body.removeChild(textArea)
      this.showCopySuccess(text)
    },

    showCopySuccess(code) {
      alert(`Đã sao chép mã voucher: ${code}`)
    }
  }
}
</script>

<style scoped>
.blog-page {
  min-height: 100vh;
  background: linear-gradient(135deg, #fff3e0 0%, #ffcc80 100%);
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}

.page-header {
  background: linear-gradient(135deg, #ff7900 0%, #e65100 100%);
  padding: 100px 0;
  text-align: center;
  color: white;
  position: relative;
  overflow: hidden;
}

.page-header::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.1);
  z-index: 1;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 20px;
  position: relative;
  z-index: 2;
}

.page-title {
  font-size: 3.5rem;
  font-weight: 800;
  margin-bottom: 20px;
  letter-spacing: -0.02em;
  text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.page-description {
  font-size: 1.3rem;
  opacity: 0.95;
  font-weight: 400;
  letter-spacing: 0.3px;
}

.main-content {
  padding: 80px 0;
}

.vouchers-section {
  max-width: 100%;
}

.vouchers-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
  gap: 40px;
  margin-top: 20px;
}

.voucher-card {
  background: white;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 8px 32px rgba(255, 121, 0, 0.12);
  border: 2px solid rgba(255, 121, 0, 0.1);
  transition: all 0.3s ease;
}

.voucher-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 40px rgba(255, 121, 0, 0.2);
  border-color: rgba(255, 121, 0, 0.3);
}

.voucher-card.voucher-expired {
  opacity: 0.6;
  background: #f8f9fa;
  border-color: #dee2e6;
}

.voucher-header {
  background: linear-gradient(135deg, #ff7900 0%, #e65100 100%);
  padding: 24px;
  color: white;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.discount-display {
  text-align: left;
}

.discount-value {
  font-size: 2.5rem;
  font-weight: 900;
  line-height: 1;
  margin-bottom: 4px;
  text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

.discount-type {
  font-size: 1rem;
  font-weight: 500;
  opacity: 0.9;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.voucher-status {
  padding: 8px 16px;
  border-radius: 20px;
  font-size: 0.9rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.voucher-status.active {
  background: rgba(255, 255, 255, 0.2);
  color: white;
  border: 1px solid rgba(255, 255, 255, 0.3);
}

.voucher-status.expired {
  background: #f44336;
  color: white;
}

.voucher-body {
  padding: 28px;
}

.voucher-title {
  font-size: 1.4rem;
  font-weight: 700;
  margin-bottom: 24px;
  color: #2d3436;
  line-height: 1.3;
}

.voucher-code-section {
  margin-bottom: 24px;
}

.code-label {
  display: block;
  font-size: 1rem;
  font-weight: 600;
  color: #636e72;
  margin-bottom: 12px;
}

.code-container {
  display: flex;
  align-items: center;
  background: #fff5f0;
  border: 3px dashed #ff7900;
  border-radius: 12px;
  padding: 16px 20px;
  gap: 16px;
}

.voucher-code {
  flex: 1;
  font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
  font-size: 1.3rem;
  font-weight: 800;
  color: #ff7900;
  letter-spacing: 2px;
  text-transform: uppercase;
}

.copy-button {
  background: #ff7900;
  border: none;
  border-radius: 8px;
  padding: 10px 14px;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 1.1rem;
}

.copy-button:hover:not(:disabled) {
  background: #e65100;
  transform: scale(1.05);
}

.copy-button:disabled {
  background: #bdc3c7;
  cursor: not-allowed;
  transform: none;
}

.max-discount {
  background: #fff3e0;
  border: 1px solid #ffcc02;
  border-radius: 8px;
  padding: 12px 16px;
  margin-bottom: 20px;
  text-align: center;
  font-size: 1rem;
  font-weight: 600;
  color: #e65100;
}

.voucher-conditions {
  border-top: 2px solid #f1f3f4;
  padding-top: 20px;
  margin-bottom: 20px;
}

.condition-item {
  margin-bottom: 12px;
  font-size: 1.05rem;
  color: #495057;
  line-height: 1.5;
}

.condition-item strong {
  color: #2d3436;
  font-weight: 600;
}

.validity-info {
  color: #6c757d;
  font-style: italic;
  margin-bottom: 0;
}

.voucher-description {
  background: #f8f9fa;
  border-radius: 8px;
  padding: 16px;
  font-size: 1rem;
  color: #495057;
  line-height: 1.6;
  border-left: 4px solid #ff7900;
}

/* Loading and Empty States */
.loading-state,
.empty-state {
  text-align: center;
  padding: 100px 20px;
}

.spinner {
  width: 50px;
  height: 50px;
  border: 4px solid #f3f3f3;
  border-top: 4px solid #ff7900;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin: 0 auto 24px;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.loading-state p {
  color: #636e72;
  font-size: 1.2rem;
  margin: 0;
  font-weight: 500;
}

.empty-icon {
  font-size: 5rem;
  margin-bottom: 20px;
  opacity: 0.6;
}

.empty-state h3 {
  color: #2d3436;
  font-weight: 700;
  margin-bottom: 12px;
  font-size: 1.5rem;
}

.empty-state p {
  color: #636e72;
  font-size: 1.1rem;
  margin: 0;
}

/* Responsive Design */
@media (max-width: 768px) {
  .page-header {
    padding: 80px 0;
  }
  
  .page-title {
    font-size: 2.5rem;
  }
  
  .page-description {
    font-size: 1.1rem;
  }
  
  .vouchers-grid {
    grid-template-columns: 1fr;
    gap: 30px;
  }
  
  .voucher-card {
    margin: 0 auto;
    max-width: 450px;
  }

  .discount-value {
    font-size: 2rem;
  }

  .voucher-title {
    font-size: 1.2rem;
  }
}

@media (max-width: 480px) {
  .container {
    padding: 0 15px;
  }
  
  .main-content {
    padding: 50px 0;
  }
  
  .voucher-header {
    padding: 20px;
    flex-direction: column;
    gap: 16px;
    text-align: center;
  }
  
  .voucher-body {
    padding: 20px;
  }
  
  .discount-value {
    font-size: 1.8rem;
  }
  
  .code-container {
    flex-direction: column;
    gap: 16px;
    align-items: stretch;
  }
  
  .copy-button {
    align-self: center;
    padding: 12px 20px;
    font-size: 1rem;
  }

  .voucher-code {
    font-size: 1.1rem;
    text-align: center;
  }

  .page-title {
    font-size: 2rem;
  }
}

@media (max-width: 360px) {
  .vouchers-grid {
    grid-template-columns: 1fr;
    gap: 20px;
  }
  
  .voucher-card {
    max-width: 100%;
  }

  .page-title {
    font-size: 1.8rem;
  }

  .discount-value {
    font-size: 1.6rem;
  }
}
</style>