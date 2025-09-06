<template>
  <div class="brands-page">
    <!-- Page Header -->
    <div class="page-header">
      <h2>Quản Lí Thương Hiệu</h2>
    </div>

    <!-- Add/Edit Form Panel -->
    <div class="form-panel" v-if="showForm">
      <div class="form-container">
        <div class="form-header">
          <h3>{{ isEditing ? 'Cập Nhật Thương Hiệu' : 'Thêm Thương Hiệu Mới' }}</h3>
          <button class="btn-close" @click="closeForm">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <form @submit.prevent="saveBrand" class="brand-form" enctype="multipart/form-data">
          <div class="form-row">
            <div class="form-group">
              <label for="brandName">Tên Thương Hiệu <span class="required">*</span></label>
              <input 
                id="brandName" 
                ref="brandNameInput" 
                v-model="form.brand_name" 
                type="text" 
                class="form-control"
                :class="{ 'error': errors.brand_name }" 
                placeholder="Nhập tên thương hiệu..." 
                required 
              />
              <span v-if="errors.brand_name" class="error-message">{{ errors.brand_name[0] }}</span>
            </div>

            <div class="form-group">
              <label for="brandLogo">Logo Thương Hiệu</label>
              <div class="file-upload-wrapper">
                <input 
                  id="brandLogo" 
                  ref="logoInput"
                  type="file" 
                  class="file-input"
                  :class="{ 'error': errors.brand_logo }"
                  accept="image/jpeg,image/jpg,image/png,image/gif"
                  @change="handleFileChange"
                />
                <label for="brandLogo" class="file-upload-label">
                  <i class="bi bi-cloud-upload"></i>
                  <div class="upload-text">
                    <span v-if="selectedFileName">{{ selectedFileName }}</span>
                    <span v-else>Chọn ảnh logo...</span>
                  </div>
                </label>
              </div>
              <span v-if="errors.brand_logo" class="error-message">{{ errors.brand_logo[0] }}</span>
              <div class="file-info">
                <small>Chấp nhận: JPG, PNG, GIF. Tối đa: 2MB</small>
              </div>
            </div>
          </div>

          <!-- Logo Preview -->
          <div v-if="logoPreview || (isEditing && form.brand_logo_url)" class="logo-preview-section">
            <label>Xem Trước Logo:</label>
            <div class="logo-preview">
              <img 
                :src="logoPreview || (isEditing && !logoPreview ? form.brand_logo_url : '')" 
                alt="Logo preview"
                class="preview-image"
              />
              <button type="button" class="remove-image" @click="removeImage">
                <i class="bi bi-x"></i>
              </button>
            </div>
          </div>

          <div class="form-actions">
            <button type="button" class="btn btn-secondary" @click="closeForm">
              <i class="bi bi-x-circle"></i> Hủy
            </button>
            <button type="submit" class="btn btn-primary" :disabled="saving">
              <i v-if="saving" class="bi bi-arrow-repeat spin"></i>
              <i v-else-if="isEditing" class="bi bi-check-circle"></i>
              <i v-else class="bi bi-plus-circle"></i>
              <span v-if="saving">Đang lưu...</span>
              <span v-else>{{ isEditing ? 'Cập Nhật' : 'Thêm Mới' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Toolbar -->
    <div class="toolbar">
      <div class="search-box">
        <i class="bi bi-search search-icon"></i>
        <input 
          v-model="search" 
          type="text" 
          placeholder="Tìm kiếm thương hiệu..." 
          class="search-input" 
        />
      </div>
      <div class="actions">
        <button class="btn btn-primary" @click="openAddForm">
          <i class="bi bi-plus"></i> Thêm Thương Hiệu
        </button>
        <button 
          class="btn btn-danger" 
          @click="openBulkDeleteModal" 
          v-if="selectedBrands.length > 0"
        >
          <i class="bi bi-trash"></i> Xóa {{ selectedBrands.length }} mục
        </button>
      </div>
    </div>

    <!-- Data Table -->
    <div class="table-wrapper">
      <div v-if="loading" class="loading">
        <div class="loading-spinner"></div>
        <span>Đang tải dữ liệu...</span>
      </div>
      <table v-else class="data-table">
        <thead>
          <tr>
            <th class="checkbox-col">
              <input 
                type="checkbox" 
                :checked="allSelected"
                @change="toggleSelectAll"
                class="table-checkbox"
              />
            </th>
            <th>STT</th>
            <th>Logo</th>
            <th>Tên Thương Hiệu</th>
            <th>Ngày Tạo</th>
            <th>Hành Động</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="filteredBrands.length === 0 && !loading">
            <td colspan="6" class="empty-state">
              <div class="empty-content">
                <i class="bi bi-shop empty-icon"></i>
                <p>{{ search ? 'Không tìm thấy thương hiệu nào.' : 'Chưa có thương hiệu nào.' }}</p>
              </div>
            </td>
          </tr>
          <tr v-for="(brand, index) in paginatedBrands" :key="brand.id" class="table-row">
            <td class="checkbox-col">
              <input 
                type="checkbox" 
                :value="brand.id"
                v-model="selectedBrands"
                class="table-checkbox"
              />
            </td>
            <td>{{ (currentPage - 1) * itemsPerPage + index + 1 }}</td>
            <td class="logo-cell">
              <div class="brand-logo">
                <img 
                  v-if="brand.brand_logo_url" 
                  :src="brand.brand_logo_url" 
                  :alt="brand.brand_name"
                  class="logo-image"
                  @error="handleImageError"
                />
                <div v-else class="no-logo">
                  <i class="bi bi-image"></i>
                  <span>Không có logo</span>
                </div>
              </div>
            </td>
            <td class="brand-name">
              <strong>{{ brand.brand_name }}</strong>
            </td>
            <td>{{ formatDate(brand.created_at) }}</td>
            <td class="actions-cell">
              <div class="action-buttons">
                <button class="btn btn-sm btn-edit" @click="editBrand(brand)" title="Sửa">
                  <i class="bi bi-pencil-square"></i>
                </button>
                <button class="btn btn-sm btn-delete" @click="deleteBrand(brand)" title="Xóa">
                  <i class="bi bi-trash"></i>
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div class="pagination-wrapper" v-if="totalPages > 1">
      <div class="pagination-info">
        Hiển thị {{ (currentPage - 1) * itemsPerPage + 1 }} -
        {{ Math.min(currentPage * itemsPerPage, filteredBrands.length) }}
        trong tổng số {{ filteredBrands.length }} bản ghi
      </div>
      <div class="pagination">
        <button class="btn btn-sm" @click="changePage(1)" :disabled="currentPage === 1">
          <i class="bi bi-chevron-double-left"></i>
        </button>
        <button class="btn btn-sm" @click="changePage(currentPage - 1)" :disabled="currentPage === 1">
          <i class="bi bi-chevron-left"></i>
        </button>
        <span class="page-info">Trang {{ currentPage }} / {{ totalPages }}</span>
        <button class="btn btn-sm" @click="changePage(currentPage + 1)" :disabled="currentPage === totalPages">
          <i class="bi bi-chevron-right"></i>
        </button>
        <button class="btn btn-sm" @click="changePage(totalPages)" :disabled="currentPage === totalPages">
          <i class="bi bi-chevron-double-right"></i>
        </button>
      </div>
    </div>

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

    <!-- Delete Confirmation Modal -->
    <div v-if="showDeleteModal" class="modal-overlay" @click.self="showDeleteModal = false">
      <div class="modal-content modal-confirm">
        <div class="modal-header">
          <h3><i class="bi bi-exclamation-triangle"></i> Xác nhận xóa</h3>
          <button class="modal-close" @click="showDeleteModal = false"><i class="bi bi-x"></i></button>
        </div>
        <div class="modal-body">
          <p v-if="deleteTarget">
            Bạn có chắc chắn muốn xóa thương hiệu 
            <strong>"{{ deleteTarget.brand_name }}"</strong> không?
          </p>
          <p class="warning-text">
            <i class="bi bi-exclamation-triangle"></i>
            Hành động này không thể hoàn tác!
          </p>
        </div>
        <div class="modal-footer">
          <button class="modal-btn modal-btn-secondary" @click="showDeleteModal = false">
            <i class="bi bi-x-lg"></i> Hủy
          </button>
          <button class="modal-btn modal-btn-danger" @click="confirmDelete">
            <i class="bi bi-trash"></i> Xóa
          </button>
        </div>
      </div>
    </div>

    <!-- Bulk Delete Confirmation Modal -->
    <div v-if="showBulkDeleteModal" class="modal-overlay" @click.self="showBulkDeleteModal = false">
      <div class="modal-content modal-confirm">
        <div class="modal-header">
          <h3><i class="bi bi-exclamation-triangle"></i> Xác nhận xóa nhiều</h3>
          <button class="modal-close" @click="showBulkDeleteModal = false"><i class="bi bi-x"></i></button>
        </div>
        <div class="modal-body">
          <p>
            Bạn có chắc chắn muốn xóa <strong>{{ selectedBrands.length }}</strong> thương hiệu đã chọn không?
          </p>
          <p class="warning-text">
            <i class="bi bi-exclamation-triangle"></i>
            Hành động này không thể hoàn tác!
          </p>
        </div>
        <div class="modal-footer">
          <button class="modal-btn modal-btn-secondary" @click="showBulkDeleteModal = false">
            <i class="bi bi-x-lg"></i> Hủy
          </button>
          <button class="modal-btn modal-btn-danger" @click="confirmBulkDelete">
            <i class="bi bi-trash"></i> Xóa tất cả
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

// API Configuration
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
  name: 'BrandsManagement',
  data() {
    return {
      brands: [],
      loading: false,
      saving: false,
      showForm: false,
      isEditing: false,
      search: '',
      currentPage: 1,
      itemsPerPage: 10,
      selectedBrands: [],
      showDeleteModal: false,
      showBulkDeleteModal: false,
      deleteTarget: null,
      logoPreview: null,
      selectedFileName: '',
      
      form: {
        brand_name: '',
        brand_logo: null,
        brand_logo_url: ''
      },
      
      errors: {},
      
      notification: {
        show: false,
        type: 'success',
        message: ''
      }
    };
  },
  
  computed: {
    filteredBrands() {
      let filtered = this.brands;
      
      if (this.search) {
        filtered = filtered.filter(brand => 
          brand.brand_name.toLowerCase().includes(this.search.toLowerCase())
        );
      }
      
      return filtered;
    },
    
    paginatedBrands() {
      const start = (this.currentPage - 1) * this.itemsPerPage;
      const end = start + this.itemsPerPage;
      return this.filteredBrands.slice(start, end);
    },
    
    totalPages() {
      return Math.ceil(this.filteredBrands.length / this.itemsPerPage);
    },
    
    allSelected() {
      return this.paginatedBrands.length > 0 && 
             this.paginatedBrands.every(brand => this.selectedBrands.includes(brand.id));
    }
  },
  
  mounted() {
    this.loadBrands();
  },
  
  methods: {
    async loadBrands() {
      this.loading = true;
      try {
        const response = await api.get('/admin/brands');
        
        if (response.data.success) {
          this.brands = response.data.data.data || response.data.data;
        } else {
          this.showNotification('error', 'Không thể tải dữ liệu thương hiệu');
        }
      } catch (error) {
        console.error('Error loading brands:', error);
        if (error.response?.status === 401) {
          this.showNotification('error', 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
          // Redirect to login if needed
          // this.$router.push('/login');
        } else {
          this.showNotification('error', 'Có lỗi xảy ra khi tải dữ liệu');
        }
      } finally {
        this.loading = false;
      }
    },
    
    openAddForm() {
      this.isEditing = false;
      this.resetForm();
      this.showForm = true;
      this.$nextTick(() => {
        this.$refs.brandNameInput?.focus();
      });
    },
    
    editBrand(brand) {
      this.isEditing = true;
      this.form = {
        id: brand.id,
        brand_name: brand.brand_name,
        brand_logo: null,
        brand_logo_url: brand.brand_logo_url
      };
      this.errors = {};
      this.logoPreview = null;
      this.selectedFileName = '';
      
      // Show existing logo if available
      if (brand.brand_logo_url) {
        this.logoPreview = brand.brand_logo_url;
      }
      
      this.showForm = true;
      this.$nextTick(() => {
        this.$refs.brandNameInput?.focus();
      });
    },
    
    closeForm() {
      this.showForm = false;
      this.resetForm();
    },
    
    resetForm() {
      this.form = {
        brand_name: '',
        brand_logo: null,
        brand_logo_url: ''
      };
      this.errors = {};
      this.logoPreview = null;
      this.selectedFileName = '';
      this.isEditing = false;
      
      // Reset file input
      if (this.$refs.logoInput) {
        this.$refs.logoInput.value = '';
      }
    },
    
    handleFileChange(event) {
      const file = event.target.files[0];
      if (file) {
        // Validate file size (2MB)
        if (file.size > 2048 * 1024) {
          this.showNotification('error', 'Kích thước file không được vượt quá 2MB');
          event.target.value = '';
          this.selectedFileName = '';
          return;
        }
        
        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!allowedTypes.includes(file.type)) {
          this.showNotification('error', 'Chỉ chấp nhận file JPG, PNG, GIF');
          event.target.value = '';
          this.selectedFileName = '';
          return;
        }
        
        this.form.brand_logo = file;
        this.selectedFileName = file.name;
        
        // Create preview
        const reader = new FileReader();
        reader.onload = (e) => {
          this.logoPreview = e.target.result;
        };
        reader.readAsDataURL(file);
        
        // Clear any previous errors
        if (this.errors.brand_logo) {
          delete this.errors.brand_logo;
        }
      }
    },
    
    removeImage() {
      this.form.brand_logo = null;
      this.logoPreview = null;
      this.selectedFileName = '';
      
      // If editing, also clear the existing logo URL to show no preview
      if (this.isEditing) {
        this.form.brand_logo_url = '';
      }
      
      if (this.$refs.logoInput) {
        this.$refs.logoInput.value = '';
      }
    },
    
    async saveBrand() {
      this.saving = true;
      this.errors = {};
      
      try {
        const formData = new FormData();
        formData.append('brand_name', this.form.brand_name);
        
        if (this.form.brand_logo) {
          formData.append('brand_logo', this.form.brand_logo);
        }
        
        let response;
        
        if (this.isEditing) {
          // PUT request for update - Laravel requires _method for FormData
          formData.append('_method', 'PUT');
          response = await api.post(`/admin/brands/${this.form.id}`, formData, {
            headers: {
              'Content-Type': 'multipart/form-data'
            }
          });
        } else {
          // POST request for create
          response = await api.post('/admin/brands', formData, {
            headers: {
              'Content-Type': 'multipart/form-data'
            }
          });
        }
        
        if (response.data.success) {
          // Show success notification
          this.showNotification('success', 
            this.isEditing 
              ? `Cập nhật thương hiệu "${this.form.brand_name}" thành công!`
              : `Thêm thương hiệu "${this.form.brand_name}" thành công!`
          );
          
          this.closeForm();
          this.loadBrands();
        } else {
          this.showNotification('error', response.data.message || 'Có lỗi xảy ra');
        }
      } catch (error) {
        console.error('Error saving brand:', error);
        
        if (error.response?.status === 422) {
          // Validation errors
          this.errors = error.response.data.errors || {};
          this.showNotification('error', 'Vui lòng kiểm tra lại thông tin đã nhập');
        } else if (error.response?.status === 401) {
          this.showNotification('error', 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
        } else {
          this.showNotification('error', 
            error.response?.data?.message || 'Có lỗi xảy ra khi lưu dữ liệu'
          );
        }
      } finally {
        this.saving = false;
      }
    },
    
    deleteBrand(brand) {
      this.deleteTarget = brand;
      this.showDeleteModal = true;
    },
    
    async confirmDelete() {
      if (!this.deleteTarget) return;
      
      try {
        const response = await api.delete(`/admin/brands/${this.deleteTarget.id}`);
        
        if (response.data.success) {
          this.showNotification('success', 
            `Xóa thương hiệu "${this.deleteTarget.brand_name}" thành công!`
          );
          this.loadBrands();
          
          // Remove from selected list if it was selected
          const index = this.selectedBrands.indexOf(this.deleteTarget.id);
          if (index > -1) {
            this.selectedBrands.splice(index, 1);
          }
        } else {
          this.showNotification('error', response.data.message || 'Có lỗi xảy ra khi xóa');
        }
      } catch (error) {
        console.error('Error deleting brand:', error);
        if (error.response?.status === 401) {
          this.showNotification('error', 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
        } else {
          this.showNotification('error', 'Có lỗi xảy ra khi xóa thương hiệu');
        }
      } finally {
        this.showDeleteModal = false;
        this.deleteTarget = null;
      }
    },
    
    openBulkDeleteModal() {
      if (this.selectedBrands.length === 0) return;
      this.showBulkDeleteModal = true;
    },
    
    async confirmBulkDelete() {
      if (this.selectedBrands.length === 0) return;
      
      try {
        const response = await api.delete('/admin/brands/bulk/delete', {
          data: { ids: this.selectedBrands }
        });
        
        if (response.data.success) {
          this.showNotification('success', 
            `Xóa thành công ${this.selectedBrands.length} thương hiệu!`
          );
          this.selectedBrands = [];
          this.loadBrands();
        } else {
          this.showNotification('error', response.data.message || 'Có lỗi xảy ra khi xóa');
        }
      } catch (error) {
        console.error('Error bulk deleting brands:', error);
        if (error.response?.status === 401) {
          this.showNotification('error', 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
        } else {
          this.showNotification('error', 'Có lỗi xảy ra khi xóa thương hiệu');
        }
      } finally {
        this.showBulkDeleteModal = false;
      }
    },
    
    toggleSelectAll() {
      if (this.allSelected) {
        // Deselect all current page items
        this.paginatedBrands.forEach(brand => {
          const index = this.selectedBrands.indexOf(brand.id);
          if (index > -1) {
            this.selectedBrands.splice(index, 1);
          }
        });
      } else {
        // Select all current page items
        this.paginatedBrands.forEach(brand => {
          if (!this.selectedBrands.includes(brand.id)) {
            this.selectedBrands.push(brand.id);
          }
        });
      }
    },
    
    changePage(page) {
      if (page >= 1 && page <= this.totalPages) {
        this.currentPage = page;
      }
    },
    
    formatDate(dateString) {
      if (!dateString) return '---';
      const date = new Date(dateString);
      return date.toLocaleDateString('vi-VN', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
      });
    },
    
    handleImageError(event) {
      event.target.style.display = 'none';
      const nextElement = event.target.nextElementSibling;
      if (nextElement) {
        nextElement.style.display = 'flex';
      }
    },
    
    showNotification(type, message) {
      this.notification = {
        show: true,
        type,
        message
      };
      
      // Auto close notification after 4 seconds
      setTimeout(() => {
        this.closeNotification();
      }, 4000);
    },
    
    closeNotification() {
      this.notification.show = false;
    },
    
    getNotificationIcon(type) {
      const icons = {
        success: 'bi-check-circle-fill',
        error: 'bi-exclamation-circle-fill',
        warning: 'bi-exclamation-triangle-fill',
        info: 'bi-info-circle-fill'
      };
      return icons[type] || icons.info;
    }
  },
  
  watch: {
    search() {
      this.currentPage = 1;
    }
  }
};
</script>


<style scoped>
.brands-page {
  padding: 24px;
  background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
  min-height: 100vh;
  position: relative;
}

.brands-page::before {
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

.brands-page > * {
  position: relative;
  z-index: 1;
}

.form-panel {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100vh;
  background: rgba(0, 0, 0, 0.6);
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
  backdrop-filter: blur(3px);
  animation: fadeIn 0.3s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

.form-container {
  background: white;
  border-radius: 16px;
  box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
  max-width: 700px;
  width: 90%;
  max-height: 90vh;
  overflow-y: auto;
  animation: slideUp 0.3s ease-out;
}

@keyframes slideUp {
  from {
    opacity: 0;
    transform: translateY(20px) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.form-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 24px 30px;
  border-bottom: 2px solid #ff7900;
  background: linear-gradient(135deg, #fff5e6 0%, #ffffff 100%);
  border-radius: 16px 16px 0 0;
}

.form-header h3 {
  margin: 0;
  color: #ff7900;
  font-size: 24px;
  font-weight: 600;
}

.btn-close {
  background: #fff5e6;
  border: none;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #ff7900;
  transition: all 0.3s ease;
}

.btn-close:hover {
  background: #ff7900;
  color: white;
  transform: scale(1.1);
}

.brand-form {
  padding: 30px;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
  margin-bottom: 20px;
}

.form-group {
  margin-bottom: 25px;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  color: #333;
  font-weight: 600;
  font-size: 14px;
}

.required {
  color: #dc3545;
}

.form-control {
  width: 100%;
  padding: 12px 16px;
  border: 2px solid #e9ecef;
  border-radius: 8px;
  font-size: 14px;
  transition: all 0.3s ease;
}

.form-control:focus {
  outline: none;
  border-color: #ff7900;
  box-shadow: 0 0 0 3px rgba(255, 121, 0, 0.1);
}

.form-control.error {
  border-color: #dc3545;
}

.error-message {
  color: #dc3545;
  font-size: 12px;
  margin-top: 6px;
  display: block;
}

/* File Upload Styles */
.file-upload-wrapper {
  position: relative;
}

.file-input {
  position: absolute;
  opacity: 0;
  width: 0;
  height: 0;
  z-index: -1;
}

.file-upload-label {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 20px;
  border: 2px dashed #e9ecef;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.3s ease;
  background: #f8f9fa;
  color: #6c757d;
  font-size: 14px;
  font-weight: 500;
  text-align: center;
  min-height: 80px;
}

.file-upload-label:hover {
  border-color: #ff7900;
  background: #fff5e6;
  color: #ff7900;
}

.file-upload-label i {
  font-size: 32px;
  color: #ff7900;
  margin-bottom: 8px;
}

.upload-text {
  font-size: 13px;
  line-height: 1.4;
  color: #6c757d;
}

.upload-text span {
  display: block;
}

.file-input.error + .file-upload-label {
  border-color: #dc3545;
  background: #ffeaea;
}

.file-info {
  margin-top: 6px;
}

.file-info small {
  color: #6c757d;
  font-size: 12px;
}

/* Logo Preview Styles */
.logo-preview-section {
  margin: 20px 0;
  padding: 16px;
  background: #f8f9fa;
  border-radius: 8px;
  border: 1px solid #e9ecef;
}

.logo-preview-section label {
  display: block;
  margin-bottom: 12px;
  color: #333;
  font-weight: 600;
  font-size: 14px;
}

.logo-preview {
  position: relative;
  display: inline-block;
  max-width: 120px;
  width: 100%;
}

.preview-image {
  width: 100%;
  max-width: 120px;
  height: 80px;
  object-fit: contain;
  border-radius: 6px;
  border: 2px solid #e9ecef;
  background: white;
  padding: 4px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.remove-image {
  position: absolute;
  top: -6px;
  right: -6px;
  background: #dc3545;
  color: white;
  border: none;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 10px;
  transition: all 0.2s ease;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

.remove-image:hover {
  background: #c82333;
  transform: scale(1.1);
}

.form-actions {
  display: flex;
  gap: 15px;
  justify-content: flex-end;
  padding-top: 30px;
  border-top: 2px solid #fff5e6;
}

.page-header {
  background: white;
  text-align: center;
  padding: 25px 30px;
  border-radius: 12px;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
  margin-bottom: 25px;
  border-top: 4px solid #ff7900;
}

.page-header h2 {
  margin: 0;
  color: #ff7900;
  font-size: 28px;
  font-weight: 700;
}

.toolbar {
  background: white;
  padding: 20px 25px;
  border-radius: 12px;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
  margin-bottom: 25px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 15px;
}

.search-box {
  position: relative;
  flex: 1;
  min-width: 250px;
  max-width: 400px;
}

.search-icon {
  position: absolute;
  left: 15px;
  top: 50%;
  transform: translateY(-50%);
  color: #ff7900;
  z-index: 1;
}

.search-input {
  width: 100%;
  padding: 12px 16px 12px 45px;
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

.actions {
  display: flex;
  gap: 10px;
  align-items: center;
}

.table-wrapper {
  background: white;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
  margin-bottom: 25px;
}

.loading {
  text-align: center;
  padding: 60px;
  color: #666;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 15px;
}

.loading-spinner {
  width: 40px;
  height: 40px;
  border: 4px solid #f3f3f3;
  border-top: 4px solid #ff7900;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
}

.data-table th,
.data-table td {
  padding: 16px 20px;
  text-align: left;
  border-bottom: 1px solid #f0f0f0;
}

.data-table th {
  background: linear-gradient(135deg, #ff7900 0%, #e6690a 100%);
  font-weight: 700;
  color: white;
  font-size: 14px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.checkbox-col {
  width: 50px;
  text-align: center;
}

.table-checkbox {
  width: 18px;
  height: 18px;
  cursor: pointer;
  accent-color: #ff7900;
}

.table-row {
  transition: background-color 0.2s ease;
}

.table-row:hover {
  background: #fff5e6;
}

/* Logo Cell Styles */
.logo-cell {
  width: 100px;
}

.brand-logo {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 60px;
  height: 60px;
  border-radius: 8px;
  border: 2px solid #e9ecef;
  background: white;
  overflow: hidden;
}

.logo-image {
  width: 100%;
  height: 100%;
  object-fit: contain;
  transition: transform 0.2s ease;
}

.logo-image:hover {
  transform: scale(1.1);
}

.no-logo {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  color: #6c757d;
  font-size: 10px;
  text-align: center;
  height: 100%;
}

.no-logo i {
  font-size: 24px;
  color: #ff7900;
  opacity: 0.5;
}

.brand-name strong {
  color: #ff7900;
  font-size: 15px;
}

.actions-cell {
  white-space: nowrap;
}

.action-buttons {
  display: flex;
  gap: 8px;
  align-items: center;
  justify-content: flex-start;
}

.empty-state {
  text-align: center;
  padding: 60px 20px;
  border: none;
}

.empty-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 16px;
  color: #6c757d;
}

.empty-icon {
  font-size: 64px;
  color: #ff7900;
  opacity: 0.6;
}

.empty-content p {
  margin: 0;
  font-size: 16px;
  font-style: italic;
  color: #6c757d;
}

.no-data {
  text-align: center;
  padding: 60px;
  color: #666;
  font-style: italic;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}

.no-data i {
  font-size: 48px;
  color: #ff7900;
  opacity: 0.5;
}

.pagination-wrapper {
  background: white;
  padding: 20px 25px;
  border-radius: 12px;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 15px;
}

.pagination-info {
  color: #666;
  font-size: 14px;
  font-weight: 500;
}

.pagination {
  display: flex;
  align-items: center;
  gap: 8px;
}

.page-info {
  margin: 0 15px;
  font-size: 14px;
  color: #ff7900;
  font-weight: 600;
}

.btn {
  padding: 12px 20px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  text-decoration: none;
  position: relative;
  overflow: hidden;
}

.btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-primary {
  background: linear-gradient(135deg, #ff7900 0%, #e6690a 100%);
  color: white;
}

.btn-primary:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 6px 16px rgba(255, 121, 0, 0.3);
  background: linear-gradient(135deg, #e6690a 0%, #cc5a00 100%);
}

.btn-secondary {
  background: #6c757d;
  color: white;
}

.btn-secondary:hover:not(:disabled) {
  background: #545b62;
  transform: translateY(-1px);
}

.btn-danger {
  background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
  color: white;
}

.btn-danger:hover:not(:disabled) {
  background: linear-gradient(135deg, #c82333 0%, #bd2130 100%);
  transform: translateY(-2px);
  box-shadow: 0 6px 16px rgba(220, 53, 69, 0.3);
}

.btn-edit {
  background: linear-gradient(135deg, #ff7900 0%, #e6690a 100%);
  color: white;
  border-radius: 6px;
  min-width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  border: none;
  box-shadow: 0 2px 4px rgba(255, 121, 0, 0.2);
}

.btn-edit:hover:not(:disabled) {
  background: linear-gradient(135deg, #e6690a 0%, #cc5a00 100%);
  transform: translateY(-1px);
  box-shadow: 0 4px 8px rgba(255, 121, 0, 0.3);
}

.btn-delete {
  background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
  color: white;
  border-radius: 6px;
  min-width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  border: none;
  box-shadow: 0 2px 4px rgba(220, 53, 69, 0.2);
}

.btn-delete:hover:not(:disabled) {
  background: linear-gradient(135deg, #c82333 0%, #bd2130 100%);
  transform: translateY(-1px);
  box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
}

.btn-sm {
  padding: 8px 12px;
  font-size: 12px;
  border-radius: 6px;
}

.toast-notification {
  position: fixed;
  top: 30px;
  right: 30px;
  background: white;
  padding: 16px 20px;
  border-radius: 8px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
  display: flex;
  align-items: center;
  gap: 12px;
  z-index: 2000;
  min-width: 300px;
  border-left: 4px solid;
}

.toast-success {
  border-left-color: #28a745;
  background: #f0fdf4;
}

.toast-success i:first-child {
  color: #10b981;
}

.toast-error {
  border-left-color: #dc3545;
  background: #fef2f2;
}

.toast-error i:first-child {
  color: #ef4444;
}

.toast-warning {
  border-left-color: #ff7900;
  background: #fff5e6;
}

.toast-warning i:first-child {
  color: #ff7900;
}

.toast-info {
  border-left-color: #ff7900;
  background: #fff5e6;
}

.toast-info i:first-child {
  color: #ff7900;
}

.toast-notification span {
  flex: 1;
  color: #374151;
  font-weight: 500;
}

.toast-notification i:first-child {
  font-size: 18px;
}

.toast-close {
  background: none;
  border: none;
  cursor: pointer;
  padding: 4px;
  border-radius: 4px;
  color: #6b7280;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
}

.toast-close:hover {
  background: rgba(255, 121, 0, 0.1);
  color: #ff7900;
}

.toast-close i {
  font-size: 16px;
}

.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1001;
  backdrop-filter: blur(2px);
}

.modal-content {
  background: white;
  border-radius: 12px;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
  max-width: 500px;
  width: 90%;
  max-height: 90vh;
  overflow: hidden;
  animation: modalSlideIn 0.3s ease-out;
  border-top: 4px solid #ff7900;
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
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 20px 24px;
  border-bottom: 1px solid #e5e7eb;
  background: linear-gradient(135deg, #fff5e6 0%, #ffffff 100%);
}

.modal-header h3 {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  display: flex;
  align-items: center;
  color: #ff7900;
}

.modal-header i {
  margin-right: 8px;
  color: #ff7900;
}

.modal-close {
  background: none;
  border: none;
  cursor: pointer;
  padding: 8px;
  border-radius: 6px;
  color: #ff7900;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
}

.modal-close:hover {
  background: rgba(255, 121, 0, 0.1);
  color: #e6690a;
}

.modal-close i {
  font-size: 18px;
}

.modal-body {
  padding: 24px;
}

.modal-body p {
  margin: 0 0 16px 0;
  color: #6b7280;
  font-size: 16px;
  line-height: 1.5;
}

.modal-body p:last-child {
  margin-bottom: 0;
}

.warning-text {
  color: #dc3545 !important;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: 8px;
}

.warning-text i {
  color: #dc3545;
}

.modal-footer {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  padding: 20px 24px;
  border-top: 1px solid #e5e7eb;
  background: #fff5e6;
}

.modal-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  border-radius: 6px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
  border: 1px solid transparent;
  text-decoration: none;
}

.modal-btn-secondary {
  background: white;
  color: #6b7280;
  border-color: #d1d5db;
}

.modal-btn-secondary:hover {
  background: #f9fafb;
  border-color: #9ca3af;
  color: #374151;
}

.modal-btn-primary {
  background: #ff7900;
  color: white;
  border-color: #ff7900;
}

.modal-btn-primary:hover {
  background: #e6690a;
  border-color: #e6690a;
  transform: translateY(-1px);
  box-shadow: 0 4px 8px rgba(255, 121, 0, 0.2);
}

.modal-btn-danger {
  background: #dc3545;
  color: white;
  border-color: #dc3545;
}

.modal-btn-danger:hover {
  background: #c82333;
  border-color: #c82333;
  transform: translateY(-1px);
  box-shadow: 0 4px 8px rgba(220, 53, 69, 0.2);
}

.modal-btn i {
  font-size: 14px;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.spin {
  animation: spin 1s linear infinite;
}

.toast-enter-active,
.toast-leave-active {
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

@media (max-width: 768px) {
  .brands-page {
    padding: 15px;
  }

  .form-container {
    width: 95%;
    margin: 10px;
  }

  .form-row {
    grid-template-columns: 1fr;
  }

  .toolbar {
    flex-direction: column;
    align-items: stretch;
  }

  .search-box {
    max-width: none;
  }

  .actions {
    justify-content: center;
  }

  .pagination-wrapper {
    flex-direction: column;
    text-align: center;
  }

  .data-table {
    font-size: 12px;
  }

  .data-table th,
  .data-table td {
    padding: 12px 8px;
  }

  .brand-logo {
    width: 40px;
    height: 40px;
  }

  .toast-notification {
    left: 15px;
    right: 15px;
    min-width: auto;
    max-width: none;
  }

  .modal-content {
    margin: 20px;
    width: calc(100% - 40px);
  }

  .modal-footer {
    flex-direction: column-reverse;
  }

  .modal-footer .modal-btn {
    width: 100%;
    justify-content: center;
  }

  .logo-preview {
    text-align: center;
    max-width: 100px;
  }

  .preview-image {
    max-width: 100px;
    height: 60px;
  }
}

@media (max-width: 480px) {
  .data-table th:nth-child(5),
  .data-table td:nth-child(5) {
    display: none;
  }
  
  .action-buttons {
    flex-direction: column;
    gap: 4px;
  }
  
  .form-header {
    padding: 20px;
  }
  
  .brand-form {
    padding: 20px;
  }
}
</style>