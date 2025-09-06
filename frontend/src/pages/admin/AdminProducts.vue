<template>
  <div class="products-page">
    <div v-if="pageLoading" class="content-loading-overlay">
      <div class="content-loading">
        <div class="loading-spinner"></div>
        <p>Đang tải dữ liệu...</p>
      </div>
    </div>

    <transition name="toast">
      <div v-if="notification.show" :class="['toast-notification', `toast-${notification.type}`]">
        <i :class="['bi', getNotificationIcon(notification.type)]"></i>
        <span>{{ notification.message }}</span>
        <button @click="closeNotification" class="toast-close">
          <i class="bi bi-x"></i>
        </button>
      </div>
    </transition>

    <div class="header content-fade-in" :class="{ 'loading-blur': pageLoading }">
      <div class="header-content">
        <h2>
          <i class="bi bi-box-seam"></i>
          Quản Lí Sản Phẩm
        </h2>
        <p class="header-subtitle">Quản lý và theo dõi sản phẩm của bạn</p>
      </div>
      <div class="header-stats">
        <div class="stat-card" :class="{ loading: statsLoading }">
          <div class="stat-number">{{ statsLoading ? '---' : (stats.total_products || 0) }}</div>
          <div class="stat-label">Tổng sản phẩm</div>
        </div>
        <div class="stat-card" :class="{ loading: statsLoading }">
          <div class="stat-number">{{ statsLoading ? '---' : (stats.visible_products || 0) }}</div>
          <div class="stat-label">Hiển thị</div>
        </div>
        <div class="stat-card" :class="{ loading: statsLoading }">
          <div class="stat-number">{{ statsLoading ? '---' : (stats.hidden_products || 0) }}</div>
          <div class="stat-label">Đã ẩn</div>
        </div>
        <div class="stat-card" :class="{ loading: statsLoading }">
          <div class="stat-number">{{ statsLoading ? '---' : (stats.out_of_stock_products || 0) }}</div>
          <div class="stat-label">Hết hàng</div>
        </div>
      </div>
    </div>

    <div class="toolbar content-fade-in" :class="{ 'loading-blur': pageLoading }">
      <div class="search-section">
        <div class="search-box">
          <i class="bi bi-search search-icon"></i>
          <input 
            v-model="searchTerm" 
            type="text" 
            placeholder="Tìm kiếm tên sản phẩm..." 
            class="search-input"
            :disabled="pageLoading || dataLoading"
          />
        </div>
      </div>

      <div class="filters-section">
        <div class="filter-group">
          <label>
            <i class="bi bi-flag"></i>
            Trạng Thái
          </label>
          <select v-model="statusFilter" :disabled="pageLoading || dataLoading">
            <option value="">Tất cả</option>
            <option value="1">Hiện</option>
            <option value="2">Ẩn</option>
          </select>
        </div>

        <div class="filter-group">
          <label>
            <i class="bi bi-tags"></i>
            Hãng
          </label>
          <select v-model="brandFilter" :disabled="pageLoading || dataLoading">
            <option value="">Tất cả</option>
            <option v-for="brand in brands" :key="brand.id" :value="brand.id">
              {{ brand.brand_name }}
            </option>
          </select>
        </div>

        <div class="filter-group">
          <label>
            <i class="bi bi-grid-3x3-gap"></i>
            Danh mục
          </label>
          <select v-model="categoryFilter" :disabled="pageLoading || dataLoading">
            <option value="">Tất cả</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
              {{ cat.category_name }}
            </option>
          </select>
        </div>
      </div>

      <div class="actions-section">
        <button 
          class="btn btn-primary" 
          @click="openAddModal"
          :disabled="pageLoading || dataLoading"
        >
          <i class="bi bi-plus-lg"></i>
          Thêm Sản Phẩm
        </button>
      </div>
    </div>

    <div class="table-container content-fade-in" :class="{ 'loading-blur': pageLoading }">
      <table class="data-table">
        <thead>
          <tr>
            <th class="image-column">
              <i class="bi bi-image"></i>
              Hình Ảnh
            </th>
            <th>
              <i class="bi bi-box"></i>
              Tên Sản Phẩm
            </th>
            <th>
              <i class="bi bi-grid-3x3-gap"></i>
              Danh Mục
            </th>
            <th>
              <i class="bi bi-currency-dollar"></i>
              Giá Gốc
            </th>
            <th>
              <i class="bi bi-currency-dollar"></i>
              Giá Bán
            </th>
            <th>
              <i class="bi bi-award"></i>
              Hãng
            </th>
            <th>
              <i class="bi bi-star"></i>
              Đánh Giá
            </th>
            <th>
              <i class="bi bi-eye"></i>
              Hiển thị
            </th>
            <th>
              <i class="bi bi-gear"></i>
              Hành Động
            </th>
          </tr>
        </thead>
        <tbody>
          <template v-if="dataLoading">
            <tr v-for="n in 5" :key="'skeleton-' + n" class="skeleton-row">
              <td class="image-cell">
                <div class="skeleton-loader skeleton-avatar skeleton-cell"></div>
              </td>
              <td class="product-name">
                <div class="product-info">
                  <div class="skeleton-loader skeleton-avatar skeleton-cell"></div>
                  <div>
                    <div class="skeleton-loader skeleton-text skeleton-cell" style="width: 150px; margin-bottom: 4px;"></div>
                    <div class="skeleton-loader skeleton-text-sm skeleton-cell" style="width: 60px;"></div>
                  </div>
                </div>
              </td>
              <td>
                <div class="skeleton-loader skeleton-badge skeleton-cell"></div>
              </td>
              <td>
                <div class="skeleton-loader skeleton-price skeleton-cell"></div>
              </td>
              <td>
                <div class="skeleton-loader skeleton-price skeleton-cell"></div>
              </td>
              <td>
                <div class="skeleton-loader skeleton-badge skeleton-cell"></div>
              </td>
              <td>
                <div class="skeleton-loader skeleton-rating skeleton-cell"></div>
              </td>
              <td>
                <div class="skeleton-loader skeleton-badge skeleton-cell"></div>
              </td>
              <td class="actions-cell">
                <div class="skeleton-buttons">
                  <div class="skeleton-loader skeleton-btn skeleton-cell"></div>
                  <div class="skeleton-loader skeleton-btn skeleton-cell"></div>
                  <div class="skeleton-loader skeleton-btn skeleton-cell"></div>
                  <div class="skeleton-loader skeleton-btn skeleton-cell"></div>
                </div>
              </td>
            </tr>
          </template>

          <template v-else>
            <tr 
              v-for="(product, index) in paginatedProducts" 
              :key="product.id" 
              class="table-row"
              :class="{ 
                'row-hidden': product.status === '2',
                'row-faded': product.status === '2'
              }"
              :style="{ 'animation-delay': (index * 0.1) + 's' }"
            >
              <td class="image-cell">
                <div class="product-image">
                  <img 
                    v-if="getProductImage(product)" 
                    :src="getProductImage(product)" 
                    :alt="product.product_name"
                    @error="handleImageError" 
                  />
                  <div v-else class="no-image">
                    <i class="bi bi-image"></i>
                  </div>
                </div>
              </td>

              <td class="product-name">
                <div class="product-info">
                  <div class="product-avatar">
                    <i class="bi bi-box-seam"></i>
                  </div>
                  <div>
                    <div class="name">{{ product.product_name }}</div>
                    <div class="id">#{{ product.id }}</div>
                  </div>
                </div>
              </td>
              <td>
                <span class="category-badge">
                  {{ product.category?.category_name || '---' }}
                </span>
              </td>
              <td class="price">{{ formatVND(product.price_original) }}</td>
              <td class="price">{{ formatVND(product.sale_price) }}</td>
              <td>
                <span class="brand-tag">
                  {{ product.brand?.brand_name || '---' }}
                </span>
              </td>
              <td>
                <div class="rating">
                  <span class="rating-score">{{ product.average_rating || 0 }}</span>
                  <div class="stars">
                    <i 
                      v-for="n in 5" 
                      :key="n"
                      :class="['bi', n <= Math.floor(product.average_rating || 0) ? 'bi-star-fill' : 'bi-star']"
                    ></i>
                  </div>
                </div>
              </td>
              <td>
                <span :class="['visibility-badge', product.status === '2' ? 'visibility-hidden' : 'visibility-visible']">
                  <i :class="['bi', product.status === '2' ? 'bi-eye-slash' : 'bi-eye']"></i>
                  {{ product.status === '2' ? 'Đã ẩn' : 'Hiển thị' }}
                </span>
              </td>
              <td class="actions-cell">
                <div class="action-buttons">
                  <button 
                    class="btn btn-sm btn-info"
                    @click="viewProductDetail(product)" 
                    title="Xem chi tiết"
                    :disabled="isLoading"
                  >
                    <i class="bi bi-info-circle"></i>
                  </button>
                  <button 
                    :class="['btn', 'btn-sm', product.status === '2' ? 'btn-success' : 'btn-secondary']"
                    @click="toggleVisibility(product)" 
                    :title="product.status === '2' ? 'Hiển thị' : 'Ẩn'"
                    :disabled="isLoading"
                  >
                    <i :class="['bi', product.status === '2' ? 'bi-eye' : 'bi-eye-slash']"></i>
                  </button>
                  <button 
                    class="btn btn-sm btn-warning" 
                    @click="editProduct(product)" 
                    title="Chỉnh sửa"
                    :disabled="isLoading"
                  >
                    <i class="bi bi-pencil"></i>
                  </button>
                  <button 
                    class="btn btn-sm btn-danger" 
                    @click="deleteProduct(product.id)" 
                    title="Xóa"
                    :disabled="isLoading"
                  >
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </td>
            </tr>

            <tr v-if="!dataLoading && paginatedProducts.length === 0">
              <td colspan="9" class="empty-state">
                <div class="empty-content">
                  <i class="bi bi-inbox"></i>
                  <h4>Không tìm thấy sản phẩm</h4>
                  <p>Thử thay đổi bộ lọc hoặc thêm sản phẩm mới</p>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <div class="pagination content-fade-in" v-if="!dataLoading">
      <button 
        @click="changePage(currentPage - 1)" 
        :disabled="currentPage === 1 || pageLoading" 
        class="pagination-btn"
      >
        <i class="bi bi-chevron-left"></i>
      </button>
      <div class="pagination-info">
        <span>Trang {{ currentPage }} / {{ totalPages || 1 }}</span>
        <small>{{ filteredProducts.length }} sản phẩm</small>
      </div>
      <button 
        @click="changePage(currentPage + 1)" 
        :disabled="currentPage === totalPages || pageLoading" 
        class="pagination-btn"
      >
        <i class="bi bi-chevron-right"></i>
      </button>
    </div>

    <div v-if="dataLoading" class="text-center" style="padding: 20px;">
      <span class="mini-spinner"></span>
      Đang tải dữ liệu...
    </div>

    <!-- Modal chi tiết sản phẩm -->
    <div class="modal-overlay" v-if="showDetailModal" @click.self="closeDetailModal">
      <div class="modal-content modal-detail">
        <div class="modal-header">
          <h3>
            <i class="bi bi-info-circle"></i>
            Chi Tiết Sản Phẩm
          </h3>
          <button @click="closeDetailModal" class="modal-close">
            <i class="bi bi-x"></i>
          </button>
        </div>

        <div class="modal-body" v-if="selectedProduct">
          <div class="product-detail-container">
            <div class="detail-section">
              <h4><i class="bi bi-box-seam"></i> Thông Tin Cơ Bản</h4>
              <div class="detail-grid">
                <div class="detail-item">
                  <label>ID Sản Phẩm:</label>
                  <span>#{{ selectedProduct.id }}</span>
                </div>
                <div class="detail-item">
                  <label>Tên Sản Phẩm:</label>
                  <span>{{ selectedProduct.product_name }}</span>
                </div>
                <div class="detail-item">
                  <label>Danh Mục:</label>
                  <span class="category-badge">{{ selectedProduct.category?.category_name || '---' }}</span>
                </div>
                <div class="detail-item">
                  <label>Thương Hiệu:</label>
                  <span class="brand-tag">{{ selectedProduct.brand?.brand_name || '---' }}</span>
                </div>
                <div class="detail-item">
                  <label>Giá Gốc:</label>
                  <span class="price-highlight">{{ formatVND(selectedProduct.price_original) }}</span>
                </div>
                <div class="detail-item">
                  <label>Giá Bán:</label>
                  <span class="price-highlight">{{ formatVND(selectedProduct.sale_price) }}</span>
                </div>
                <div class="detail-item">
                  <label>Trạng Thái:</label>
                  <span :class="['visibility-badge', selectedProduct.status === '2' ? 'visibility-hidden' : 'visibility-visible']">
                    <i :class="['bi', selectedProduct.status === '2' ? 'bi-eye-slash' : 'bi-eye']"></i>
                    {{ selectedProduct.status === '2' ? 'Đã ẩn' : 'Hiển thị' }}
                  </span>
                </div>
                <div class="detail-item">
                  <label>Đánh Giá:</label>
                  <div class="rating">
                    <span class="rating-score">{{ selectedProduct.average_rating || 0 }}</span>
                    <div class="stars">
                      <i 
                        v-for="n in 5" 
                        :key="n"
                        :class="['bi', n <= Math.floor(selectedProduct.average_rating || 0) ? 'bi-star-fill' : 'bi-star']"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="detail-section">
              <h4><i class="bi bi-text-paragraph"></i> Mô Tả Sản Phẩm</h4>
              <div class="description-content">
                {{ selectedProduct.description || 'Chưa có mô tả' }}
              </div>
            </div>

            <div class="detail-section" v-if="getAllProductImages(selectedProduct).length > 0">
              <h4><i class="bi bi-image"></i> Hình Ảnh Sản Phẩm ({{ getAllProductImages(selectedProduct).length }})</h4>
              <div class="images-gallery">
                <div 
                  v-for="(imageUrl, index) in getAllProductImages(selectedProduct)" 
                  :key="index" 
                  class="gallery-item"
                >
                  <img 
                    :src="imageUrl" 
                    :alt="`${selectedProduct.product_name} - ${index + 1}`" 
                    @error="handleImageError"
                  />
                </div>
              </div>
            </div>

            <div class="detail-section">
              <h4><i class="bi bi-resize"></i> Biến Thể Sản Phẩm</h4>
              <div class="variants-table">
                <table class="variants-grid">
                  <thead>
                    <tr>
                      <th>Size</th>
                      <th>Số Lượng</th>
                      <th>Trạng Thái</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-if="!selectedProduct.variants || selectedProduct.variants.length === 0">
                      <td colspan="3" class="no-variants">Chưa có biến thể nào</td>
                    </tr>
                    <tr 
                      v-for="variant in selectedProduct.variants" 
                      :key="variant.id"
                      :class="{ 'out-of-stock': variant.stock_quantity === 0 }"
                    >
                      <td class="variant-size">{{ variant.size }}</td>
                      <td class="variant-stock">
                        <span :class="['stock-badge', variant.stock_quantity === 0 ? 'stock-out' : 'stock-available']">
                          {{ variant.stock_quantity }}
                        </span>
                      </td>
                      <td class="variant-status">
                        <span :class="['status-badge', variant.stock_quantity === 0 ? 'status-out' : 'status-available']">
                          <i :class="['bi', variant.stock_quantity === 0 ? 'bi-x-circle' : 'bi-check-circle']"></i>
                          {{ variant.stock_quantity === 0 ? 'Hết hàng' : 'Còn hàng' }}
                        </span>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="detail-section">
              <h4><i class="bi bi-bar-chart"></i> Thống Kê</h4>
              <div class="stats-grid">
                <div class="stat-box">
                  <div class="stat-value">{{ getTotalStock() }}</div>
                  <div class="stat-title">Tổng Số Lượng</div>
                </div>
                <div class="stat-box">
                  <div class="stat-value">{{ getAvailableVariants() }}</div>
                  <div class="stat-title">Biến Thể Còn Hàng</div>
                </div>
                <div class="stat-box">
                  <div class="stat-value">{{ getOutOfStockVariants() }}</div>
                  <div class="stat-title">Biến Thể Hết Hàng</div>
                </div>
                <div class="stat-box">
                  <div class="stat-value">{{ getAllProductImages(selectedProduct).length }}</div>
                  <div class="stat-title">Số Hình Ảnh</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button @click="closeDetailModal" class="btn btn-secondary">
            <i class="bi bi-x-lg"></i>
            Đóng
          </button>
          <button @click="editProductFromDetail" class="btn btn-warning">
            <i class="bi bi-pencil"></i>
            Chỉnh Sửa
          </button>
        </div>
      </div>
    </div>

    <!-- Modal thêm/sửa sản phẩm -->
    <div class="modal-overlay" v-if="showModal" @click.self="closeModal">
      <div class="modal-content">
        <div class="modal-header">
          <h3>
            <i :class="['bi', editingProduct ? 'bi-pencil-square' : 'bi-plus-circle']"></i>
            {{ editingProduct ? 'Chỉnh sửa Sản Phẩm' : 'Thêm Sản Phẩm Mới' }}
          </h3>
          <button @click="closeModal" class="modal-close" :disabled="isLoading">
            <i class="bi bi-x"></i>
          </button>
        </div>

        <div class="modal-body">
          <div class="form-group">
            <label>
              <i class="bi bi-box"></i>
              Tên sản phẩm *
            </label>
            <input 
              v-model="form.product_name" 
              type="text" 
              placeholder="Nhập tên sản phẩm" 
              required 
              :disabled="isLoading"
            />
            <span v-if="formErrors.product_name" class="error">{{ formErrors.product_name[0] }}</span>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>
                <i class="bi bi-currency-dollar"></i>
                Giá gốc (VND) *
              </label>
              <input 
                :value="displayPrices.price_original" 
                @input="onPriceOriginalInput"
                @focus="onPriceFocus($event, 'original')" 
                @blur="onPriceBlur($event, 'original')" 
                type="text"
                placeholder="0" 
                required 
                :disabled="isLoading"
              />
              <span v-if="formErrors.price_original" class="error">{{ formErrors.price_original[0] }}</span>
            </div>
            <div class="form-group">
              <label>
                <i class="bi bi-tag"></i>
                Giá bán (VND) *
              </label>
              <input 
                :value="displayPrices.sale_price" 
                @input="onSalePriceInput" 
                @focus="onPriceFocus($event, 'sale')"
                @blur="onPriceBlur($event, 'sale')" 
                type="text" 
                placeholder="0" 
                required 
                :disabled="isLoading"
              />
              <span v-if="formErrors.sale_price" class="error">{{ formErrors.sale_price[0] }}</span>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>
                <i class="bi bi-grid-3x3-gap"></i>
                Danh Mục *
              </label>
              <select v-model="form.category_id" required :disabled="isLoading">
                <option disabled :value="null">Chọn danh mục</option>
                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                  {{ cat.category_name }}
                </option>
              </select>
              <span v-if="formErrors.category_id" class="error">{{ formErrors.category_id[0] }}</span>
            </div>
            <div class="form-group">
              <label>
                <i class="bi bi-award"></i>
                Thương hiệu *
              </label>
              <select v-model="form.brand_id" required :disabled="isLoading">
                <option disabled :value="null">Chọn thương hiệu</option>
                <option v-for="brand in brands" :key="brand.id" :value="brand.id">
                  {{ brand.brand_name }}
                </option>
              </select>
              <span v-if="formErrors.brand_id" class="error">{{ formErrors.brand_id[0] }}</span>
            </div>
          </div>

          <div class="form-group">
            <label>
              <i class="bi bi-flag"></i>
              Trạng thái *
            </label>
            <select v-model="form.status" required :disabled="isLoading">
              <option disabled value="">Chọn trạng thái</option>
              <option value="1">Hiện</option>
              <option value="2">Ẩn</option>
            </select>
            <span v-if="formErrors.status" class="error">{{ formErrors.status[0] }}</span>
          </div>

          <div class="form-group">
            <label>
              <i class="bi bi-text-paragraph"></i>
              Mô tả sản phẩm *
            </label>
            <textarea 
              v-model="form.description" 
              placeholder="Nhập mô tả sản phẩm" 
              rows="4" 
              required
              :disabled="isLoading"
            ></textarea>
            <span v-if="formErrors.description" class="error">{{ formErrors.description[0] }}</span>
          </div>

          <div class="form-group">
            <label>
              <i class="bi bi-image"></i>
              Hình ảnh sản phẩm
            </label>
            <div class="image-upload-container">
              <input 
                type="file" 
                @change="handleImageUpload" 
                multiple 
                accept="image/*" 
                class="file-input"
                ref="imageInput"
                :disabled="isLoading"
              />
              <div class="image-preview-container" v-if="existingImages.length || newImages.length">
                <div v-for="(image, index) in existingImages" :key="'existing-' + image.id" class="image-preview-item">
                  <img :src="getImageDisplayUrl(image)" :alt="'Product image ' + (index + 1)" />
                  <button 
                    type="button" 
                    @click="removeExistingImage(image.id)" 
                    class="remove-image-btn"
                    :disabled="isLoading"
                  >
                    <i class="bi bi-x"></i>
                  </button>
                </div>
                <div v-for="(image, index) in newImages" :key="'new-' + index" class="image-preview-item">
                  <img :src="image.preview" :alt="'New image ' + (index + 1)" />
                  <button 
                    type="button" 
                    @click="removeNewImage(index)" 
                    class="remove-image-btn"
                    :disabled="isLoading"
                  >
                    <i class="bi bi-x"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div class="form-group">
            <label>
              <i class="bi bi-resize"></i>
              Biến thể sản phẩm (Size & Số lượng) *
            </label>
            <div class="variants-container">
              <div v-for="(variant, index) in form.variants" :key="index" class="variant-row">
                <input 
                  v-model="variant.size" 
                  type="text" 
                  placeholder="Size (VD: 36, 37...)" 
                  class="variant-size"
                  :disabled="isLoading"
                />
                <input 
                  v-model.number="variant.stock_quantity" 
                  type="number" 
                  min="0" 
                  placeholder="Số lượng"
                  class="variant-stock"
                  :disabled="isLoading"
                />
                <button 
                  type="button" 
                  @click="removeVariant(index)" 
                  class="btn btn-sm btn-danger"
                  :disabled="isLoading"
                >
                  <i class="bi bi-trash"></i>
                </button>
              </div>
              <button 
                type="button" 
                @click="addVariant" 
                class="btn btn-sm btn-secondary"
                :disabled="isLoading"
              >
                <i class="bi bi-plus"></i>
                Thêm biến thể
              </button>
            </div>
            <span v-if="formErrors.variants" class="error">{{ formErrors.variants[0] }}</span>
          </div>
        </div>

        <div class="modal-footer">
          <button @click="closeModal" class="btn btn-secondary" :disabled="isLoading">
            <i class="bi bi-x-lg"></i>
            Hủy
          </button>
          <button 
            @click="saveProduct" 
            class="btn btn-primary" 
            :class="{ loading: isLoading }" 
            :disabled="isLoading"
          >
            <template v-if="!isLoading">
              <i class="bi bi-check-lg"></i>
              {{ editingProduct ? 'Cập nhật' : 'Lưu' }}
            </template>
          </button>
        </div>
      </div>
    </div>

    <!-- Modal xác nhận xóa -->
    <div class="modal-overlay" v-if="showDeleteModal" @click.self="closeDeleteModal">
      <div class="modal-content modal-delete">
        <div class="modal-header">
          <h3><i class="bi bi-exclamation-triangle"></i> Xác nhận xóa</h3>
          <button @click="closeDeleteModal" class="modal-close" :disabled="isLoading">
            <i class="bi bi-x"></i>
          </button>
        </div>
        <div class="modal-body">
          <p>Bạn có chắc chắn muốn xóa sản phẩm này? Hành động này không thể hoàn tác.</p>
        </div>
        <div class="modal-footer">
          <button @click="closeDeleteModal" class="btn btn-secondary" :disabled="isLoading">
            <i class="bi bi-x-lg"></i> 
            Hủy
          </button>
          <button 
            @click="confirmDelete" 
            class="btn btn-danger" 
            :class="{ loading: isLoading }" 
            :disabled="isLoading"
          >
            <template v-if="!isLoading">
              <i class="bi bi-trash"></i>
              Xóa
            </template>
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
  name: 'ProductsManagement',
  data() {
    return {
      products: [],
      categories: [],
      brands: [],
      stats: {
        total_products: 0,
        visible_products: 0,
        hidden_products: 0,
        out_of_stock_products: 0
      },

      searchTerm: '',
      statusFilter: '',
      categoryFilter: '',
      brandFilter: '',

      currentPage: 1,
      itemsPerPage: 10,

      showModal: false,
      showDeleteModal: false,
      showDetailModal: false,
      
      editingProduct: null,
      selectedProduct: null,
      deleteProductId: null,
      isLoading: false,

      pageLoading: true,
      dataLoading: false,
      statsLoading: false,

      existingImages: [],
      newImages: [],
      deleteImageIds: [],

      form: {
        product_name: '',
        price_original: 0,
        sale_price: 0,
        status: '',
        description: '',
        category_id: null,
        brand_id: null,
        variants: [{ size: '', stock_quantity: 0 }]
      },

      displayPrices: {
        price_original: '',
        sale_price: ''
      },

      formErrors: {},

      notification: {
        show: false,
        type: 'success',
        message: ''
      }
    }
  },

  computed: {
    filteredProducts() {
      let filtered = this.products.filter(product => {
        const matchesSearch = !this.searchTerm ||
          product.product_name.toLowerCase().includes(this.searchTerm.toLowerCase())

        const matchesStatus = !this.statusFilter ||
          String(product.status) === String(this.statusFilter)

        const matchesCategory = !this.categoryFilter ||
          product.category_id == this.categoryFilter

        const matchesBrand = !this.brandFilter ||
          product.brand_id == this.brandFilter

        return matchesSearch && matchesStatus && matchesCategory && matchesBrand
      })

      return filtered
    },

    totalPages() {
      return Math.ceil(this.filteredProducts.length / this.itemsPerPage)
    },

    paginatedProducts() {
      const start = (this.currentPage - 1) * this.itemsPerPage
      const end = start + this.itemsPerPage
      return this.filteredProducts.slice(start, end)
    }
  },

  watch: {
    filteredProducts() {
      if (this.currentPage > this.totalPages && this.totalPages > 0) {
        this.currentPage = 1
      }
    }
  },

  async mounted() {
    await this.loadInitialData()
  },

 // Thay thế toàn bộ phần methods trong Vue component
methods: {
    // === IMAGE HANDLING METHODS ===
    getProductImage(product) {
      console.log('Getting image for product:', product.id, product.product_name);
      
      // Kiểm tra main_image từ API response trước
      if (product.main_image) {
        console.log('Using main_image:', product.main_image);
        return product.main_image;
      }
      
      // Nếu có images array
      if (product.images && product.images.length > 0) {
        const firstImage = product.images[0];
        console.log('First image:', firstImage);
        
        // Nếu có full_url từ API
        if (firstImage.full_url) {
          console.log('Using full_url:', firstImage.full_url);
          return firstImage.full_url;
        }
        
        // Fallback sử dụng url
        const fallbackUrl = `../src/assets/images/${firstImage.url}`;
        console.log('Using fallback url:', fallbackUrl);
        return fallbackUrl;
      }
      
      console.log('No image found for product:', product.id);
      return null;
    },

    getImageDisplayUrl(image) {
      // Ưu tiên full_url từ API
      if (image.full_url) {
        return image.full_url;
      }
      // Fallback
      return `../src/assets/images/${image.url}`;
    },

    getAllProductImages(product) {
      if (product.images && product.images.length > 0) {
        return product.images.map(img => {
          // Ưu tiên full_url từ API
          if (img.full_url) {
            return img.full_url;
          }
          // Fallback
          return `../src/assets/images/${img.url}`;
        });
      }
      return [];
    },

    hasProductImage(product) {
      return this.getProductImage(product) !== null;
    },

    handleImageError(event) {
      console.warn('Image failed to load:', event.target.src);
      
      // Thử fallback URL nếu có
      const currentSrc = event.target.src;
      if (!currentSrc.includes('../src/assets/images/')) {
        // Thử với đường dẫn local
        const imgName = currentSrc.split('/').pop();
        const fallbackUrl = `../src/assets/images/${imgName}`;
        console.log('Trying fallback URL:', fallbackUrl);
        event.target.src = fallbackUrl;
        return;
      }
      
      // Nếu vẫn không load được, ẩn ảnh và hiển thị placeholder
      event.target.style.display = 'none';
      
      const parent = event.target.parentElement;
      if (!parent.querySelector('.no-image-placeholder')) {
        const placeholder = document.createElement('div');
        placeholder.className = 'no-image-placeholder d-flex align-items-center justify-content-center';
        placeholder.innerHTML = '<i class="bi bi-image text-muted"></i><span class="ms-1">Không có ảnh</span>';
        placeholder.style.cssText = 'width: 100%; height: 100%; background: #f8f9fa; border: 1px dashed #dee2e6; min-height: 60px;';
        parent.appendChild(placeholder);
      }
    },

    // Debug method để kiểm tra data
    debugProductImages(product) {
      console.log('=== Product Images Debug ===');
      console.log('Product ID:', product.id);
      console.log('Product Name:', product.product_name);
      console.log('Main Image:', product.main_image);
      console.log('Images Array:', product.images);
      console.log('Images Count:', product.images ? product.images.length : 0);
      
      if (product.images && product.images.length > 0) {
        product.images.forEach((img, index) => {
          console.log(`Image ${index + 1}:`, {
            id: img.id,
            url: img.url,
            full_url: img.full_url
          });
        });
      }
      console.log('=== End Debug ===');
    },

    // === UTILITY METHODS ===
    formatNumberWithDots(num) {
      if (!num && num !== 0) return '';
      return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    },

    parseFormattedNumber(str) {
      if (!str) return 0;
      const cleanStr = str.toString().replace(/\./g, '');
      return parseInt(cleanStr) || 0;
    },

    formatVND(amount) {
      return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND',
        minimumFractionDigits: 0
      }).format(amount);
    },

    // === PRICE INPUT HANDLING ===
    onPriceOriginalInput(event) {
      const value = event.target.value;
      const numericValue = this.parseFormattedNumber(value);
      this.form.price_original = numericValue;
      this.displayPrices.price_original = this.formatNumberWithDots(numericValue);
      this.$nextTick(() => {
        event.target.value = this.displayPrices.price_original;
      });
    },

    onSalePriceInput(event) {
      const value = event.target.value;
      const numericValue = this.parseFormattedNumber(value);
      this.form.sale_price = numericValue;
      this.displayPrices.sale_price = this.formatNumberWithDots(numericValue);
      this.$nextTick(() => {
        event.target.value = this.displayPrices.sale_price;
      });
    },

    onPriceFocus(event, type) {
      const numericValue = type === 'original' ? this.form.price_original : this.form.sale_price;
      event.target.value = numericValue || '';
    },

    onPriceBlur(event, type) {
      const numericValue = type === 'original' ? this.form.price_original : this.form.sale_price;
      const formattedValue = this.formatNumberWithDots(numericValue);
      if (type === 'original') {
        this.displayPrices.price_original = formattedValue;
      } else {
        this.displayPrices.sale_price = formattedValue;
      }
      event.target.value = formattedValue;
    },

    // === DATA LOADING METHODS ===
    async loadInitialData() {
      this.pageLoading = true;
      try {
        console.log('Starting to load initial data...');
        await Promise.all([
          this.fetchProducts(),
          this.fetchCategories(),
          this.fetchBrands(),
          this.fetchStats()
        ]);
        console.log('Initial data loaded successfully');
        
        // Debug: Kiểm tra product đầu tiên
        if (this.products.length > 0) {
          this.debugProductImages(this.products[0]);
        }
      } catch (error) {
        console.error('Load initial data error:', error);
        this.showNotification('error', 'Lỗi khi tải dữ liệu: ' + error.message);
      } finally {
        this.pageLoading = false;
      }
    },

    async fetchProducts() {
      this.dataLoading = true;
      try {
        console.log('Fetching products...');
        const response = await api.get('/admin/products', {
          params: {
            per_page: 100
          }
        });
        
        if (response.data.success) {
          this.products = response.data.data.data || response.data.data;
          console.log('Products loaded:', this.products.length);
          
          if (this.products.length > 0) {
            console.log('Sample product:', this.products[0]);
            // Debug first product images
            this.debugProductImages(this.products[0]);
          }
        }
      } catch (error) {
        console.error('Error fetching products:', error);
        this.showNotification('error', 'Lỗi khi tải sản phẩm: ' + error.message);
        throw error;
      } finally {
        this.dataLoading = false;
      }
    },

    async fetchCategories() {
      try {
        const response = await api.get('/admin/categories');
        if (response.data.success) {
          this.categories = response.data.data.data || response.data.data;
        }
      } catch (error) {
        console.error('Error fetching categories:', error);
      }
    },

    async fetchBrands() {
      try {
        const response = await api.get('/admin/brands');
        if (response.data.success) {
          this.brands = response.data.data.data || response.data.data;
        }
      } catch (error) {
        console.error('Error fetching brands:', error);
      }
    },

    async fetchStats() {
      this.statsLoading = true;
      console.log('Fetching stats...');
      try {
        const response = await api.get('/admin/products/stats');
        console.log('Stats API response:', response);
        if (response.data.success) {
          this.stats = response.data.data;
          console.log('Stats loaded successfully:', this.stats);
        } else {
          console.error('Stats API returned error:', response.data.message);
          this.showNotification('error', 'Lỗi khi tải thống kê: ' + response.data.message);
        }
      } catch (error) {
        console.error('Error fetching stats:', error);
        console.error('Error response:', error.response);
        this.showNotification('error', 'Lỗi khi tải thống kê: ' + (error.response?.data?.message || error.message));
        this.stats = {
          total_products: 0,
          visible_products: 0,
          hidden_products: 0,
          out_of_stock_products: 0
        };
      } finally {
        this.statsLoading = false;
        console.log('Stats loading finished');
      }
    },

    // === PAGINATION ===
    changePage(page) {
      if (page >= 1 && page <= this.totalPages) {
        this.currentPage = page;
      }
    },

    // === PRODUCT DETAIL MODAL ===
    viewProductDetail(product) {
      console.log('Viewing product detail:', product);
      this.debugProductImages(product);
      this.selectedProduct = product;
      this.showDetailModal = true;
    },

    closeDetailModal() {
      this.showDetailModal = false;
      this.selectedProduct = null;
    },

    editProductFromDetail() {
      this.closeDetailModal();
      this.editProduct(this.selectedProduct);
    },

    getTotalStock() {
      if (!this.selectedProduct?.variants) return 0;
      return this.selectedProduct.variants.reduce((total, variant) => total + variant.stock_quantity, 0);
    },

    getAvailableVariants() {
      if (!this.selectedProduct?.variants) return 0;
      return this.selectedProduct.variants.filter(variant => variant.stock_quantity > 0).length;
    },

    getOutOfStockVariants() {
      if (!this.selectedProduct?.variants) return 0;
      return this.selectedProduct.variants.filter(variant => variant.stock_quantity === 0).length;
    },

    // === ADD/EDIT PRODUCT MODAL ===
    openAddModal() {
      this.editingProduct = null;
      this.resetForm();
      this.showModal = true;
    },

    editProduct(product) {
      console.log('Editing product:', product);
      this.debugProductImages(product);
      
      this.editingProduct = product;
      this.form = {
        product_name: product.product_name,
        price_original: product.price_original,
        sale_price: product.sale_price,
        status: product.status,
        description: product.description,
        category_id: product.category_id,
        brand_id: product.brand_id,
        variants: product.variants && product.variants.length > 0
          ? product.variants.map(v => ({
            id: v.id,
            size: v.size,
            stock_quantity: v.stock_quantity
          }))
          : [{ size: '', stock_quantity: 0 }]
      };

      this.displayPrices.price_original = this.formatNumberWithDots(product.price_original);
      this.displayPrices.sale_price = this.formatNumberWithDots(product.sale_price);

      this.existingImages = product.images || [];
      this.newImages = [];
      this.deleteImageIds = [];
      this.showModal = true;
    },

    closeModal() {
      this.showModal = false;
      this.editingProduct = null;
      this.resetForm();
    },

    resetForm() {
      this.form = {
        product_name: '',
        price_original: 0,
        sale_price: 0,
        status: '',
        description: '',
        category_id: null,
        brand_id: null,
        variants: [{ size: '', stock_quantity: 0 }]
      };

      this.displayPrices = {
        price_original: '',
        sale_price: ''
      };

      this.formErrors = {};
      this.existingImages = [];
      this.newImages = [];
      this.deleteImageIds = [];
      if (this.$refs.imageInput) {
        this.$refs.imageInput.value = '';
      }
    },

    // === VARIANT MANAGEMENT ===
    addVariant() {
      this.form.variants.push({ size: '', stock_quantity: 0 });
    },

    removeVariant(index) {
      if (this.form.variants.length > 1) {
        this.form.variants.splice(index, 1);
      }
    },

    // === SAVE PRODUCT ===
    async saveProduct() {
      this.formErrors = {};
      this.isLoading = true;

      try {
        const productData = {
          product_name: this.form.product_name,
          price_original: this.form.price_original,
          sale_price: this.form.sale_price,
          status: this.form.status,
          description: this.form.description,
          category_id: this.form.category_id,
          brand_id: this.form.brand_id,
          variants: this.form.variants.filter(v => v.size && v.stock_quantity >= 0)
        };

        if (this.newImages.length > 0) {
          productData.image_names = this.newImages.map(img => img.name || img.file.name);
        }

        if (this.deleteImageIds.length > 0) {
          productData.delete_images = this.deleteImageIds;
        }

        let response;
        if (this.editingProduct) {
          response = await api.put(`/admin/products/${this.editingProduct.id}`, productData);
        } else {
          response = await api.post('/admin/products', productData);
        }

        if (response.data.success) {
          this.showNotification('success', response.data.message);
          await this.fetchProducts();
          await this.fetchStats();
          this.closeModal();
        }
      } catch (error) {
        if (error.response?.data?.errors) {
          this.formErrors = error.response.data.errors;
        } else {
          this.showNotification('error', error.response?.data?.message || 'Có lỗi xảy ra');
        }
      } finally {
        this.isLoading = false;
      }
    },

    // === IMAGE UPLOAD ===
    handleImageUpload(event) {
      const files = Array.from(event.target.files);
      files.forEach(file => {
        if (file.type.startsWith('image/')) {
          const reader = new FileReader();
          reader.onload = (e) => {
            this.newImages.push({
              file: file,
              name: file.name,
              preview: e.target.result
            });
          };
          reader.readAsDataURL(file);
        } else {
          this.showNotification('warning', `File ${file.name} không phải là hình ảnh`);
        }
      });
    },

    removeExistingImage(imageId) {
      this.existingImages = this.existingImages.filter(img => img.id !== imageId);
      this.deleteImageIds.push(imageId);
    },

    removeNewImage(index) {
      this.newImages.splice(index, 1);
    },

    // === PRODUCT ACTIONS ===
    async toggleVisibility(product) {
      try {
        const response = await api.patch(`/admin/products/${product.id}/toggle-status`);
        if (response.data.success) {
          this.showNotification('success', response.data.message);
          await this.fetchProducts();
          await this.fetchStats();
        }
      } catch (error) {
        this.showNotification('error', error.response?.data?.message || 'Có lỗi xảy ra');
      }
    },

    deleteProduct(productId) {
      this.deleteProductId = productId;
      this.showDeleteModal = true;
    },

    closeDeleteModal() {
      this.showDeleteModal = false;
      this.deleteProductId = null;
    },

    async confirmDelete() {
      this.isLoading = true;
      try {
        const response = await api.delete(`/admin/products/${this.deleteProductId}`);
        if (response.data.success) {
          this.showNotification('success', response.data.message);
          await this.fetchProducts();
          await this.fetchStats();
          this.closeDeleteModal();
        }
      } catch (error) {
        this.showNotification('error', error.response?.data?.message || 'Có lỗi xảy ra');
      } finally {
        this.isLoading = false;
      }
    },

    // === NOTIFICATIONS ===
    showNotification(type, message) {
      this.notification = {
        show: true,
        type,
        message
      };
      setTimeout(() => {
        this.closeNotification();
      }, 3000);
    },

    closeNotification() {
      this.notification.show = false;
    },

    getNotificationIcon(type) {
      const icons = {
        success: 'bi-check-circle',
        error: 'bi-x-circle',
        warning: 'bi-exclamation-triangle',
        info: 'bi-info-circle'
      };
      return icons[type] || icons.info;
    }
}
}
</script>

<style scoped>
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css');

.products-page {
  position: relative;
  min-height: 100vh;
  background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
  padding: 16px;
  font-family: 'Roboto', 'Noto Sans', sans-serif;
  font-size: 14px;
}

.content-loading-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(248, 250, 252, 0.95);
  backdrop-filter: blur(4px);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 999;
  border-radius: 16px;
  min-height: 400px;
}

.content-loading {
  text-align: center;
  padding: 40px;
  background: white;
  border-radius: 16px;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
  border: 1px solid rgba(255, 121, 0, 0.1);
}

.content-loading .loading-spinner {
  width: 40px;
  height: 40px;
  border: 3px solid #f3f4f6;
  border-top: 3px solid #ff7900;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin: 0 auto 16px;
}

.loading-blur {
  pointer-events: none;
  opacity: 0.6;
  filter: blur(1px);
  transition: all 0.3s ease;
}

.loading-spinner {
  width: 50px;
  height: 50px;
  border: 4px solid #f3f4f6;
  border-top: 4px solid #ff7900;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin: 0 auto 16px;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

.skeleton-loader {
  background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
  background-size: 200% 100%;
  animation: loading 1.5s infinite;
  border-radius: 4px;
}

@keyframes loading {
  0% { background-position: 200% 0; }
  100% { background-position: -200% 0; }
}

.skeleton-row {
  display: flex;
  align-items: center;
  padding: 12px 10px;
  border-bottom: 1px solid #f3f4f6;
}

.skeleton-cell {
  margin-right: 10px;
}

.skeleton-avatar {
  width: 32px;
  height: 32px;
  border-radius: 8px;
}

.skeleton-text {
  height: 14px;
  margin-bottom: 4px;
}

.skeleton-text-sm {
  height: 10px;
  width: 60%;
}

.skeleton-badge {
  height: 20px;
  width: 80px;
  border-radius: 6px;
}

.skeleton-price {
  height: 14px;
  width: 100px;
}

.skeleton-rating {
  height: 12px;
  width: 60px;
}

.skeleton-buttons {
  display: flex;
  gap: 4px;
}

.skeleton-btn {
  width: 28px;
  height: 28px;
  border-radius: 6px;
}

.stat-card.loading {
  background: linear-gradient(90deg, #fff7f0 25%, #ffede0 50%, #fff7f0 75%);
  background-size: 200% 100%;
  animation: loading 1.5s infinite;
}

.stat-card.loading .stat-number,
.stat-card.loading .stat-label {
  color: transparent;
}

.content-fade-in {
  animation: contentFadeIn 0.6s ease-out;
}

@keyframes contentFadeIn {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.table-row {
  transition: all 0.3s ease;
  border-bottom: 1px solid #f3f4f6;
  animation: slideInFromLeft 0.5s ease-out;
  animation-fill-mode: both;
}

@keyframes slideInFromLeft {
  from {
    opacity: 0;
    transform: translateX(-20px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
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

.table-row:hover {
  background: rgba(255, 121, 0, 0.05);
}

.btn.loading {
  position: relative;
  color: transparent !important;
  pointer-events: none;
}

.btn.loading::after {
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

.mini-spinner {
  display: inline-block;
  width: 12px;
  height: 12px;
  border: 2px solid #f3f4f6;
  border-top: 2px solid #ff7900;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin-right: 8px;
}

.header {
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(20px);
  border-radius: 20px;
  padding: 24px;
  margin-bottom: 20px;
  border: 1px solid rgba(255, 121, 0, 0.15);
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 20px;
  box-shadow: 0 8px 32px rgba(255, 121, 0, 0.08);
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.header::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: linear-gradient(90deg, #ff7900, #e66b00, #ff7900);
  background-size: 200% 100%;
  animation: headerShine 3s ease-in-out infinite;
}

@keyframes headerShine {
  0%, 100% {
    background-position: 0% 50%;
  }
  50% {
    background-position: 100% 50%;
  }
}

.header-content h2 {
  margin: 0 0 8px 0;
  color: #ff7900;
  font-size: 32px;
  font-weight: 800;
  display: flex;
  align-items: center;
  gap: 12px;
  text-shadow: 0 2px 4px rgba(255, 121, 0, 0.1);
  letter-spacing: -0.5px;
  line-height: 1.2;
}

.header-subtitle {
  margin: 0;
  color: #6b7280;
  font-size: 16px;
  font-weight: 500;
  opacity: 0.8;
  transition: all 0.3s ease;
  position: relative;
  padding-left: 20px;
}

.header-subtitle::before {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 12px;
  height: 2px;
  background: linear-gradient(90deg, #ff7900, #e66b00);
  border-radius: 1px;
}

.header-stats {
  display: flex;
  gap: 16px;
}

.stat-card {
  background: linear-gradient(135deg, #fff7f0, #ffede0);
  padding: 16px;
  border-radius: 12px;
  text-align: center;
  min-width: 100px;
  border: 1px solid rgba(255, 121, 0, 0.1);
  transition: all 0.3s ease;
}

.stat-card:hover {
  transform: translateY(-2px);
}

.stat-number {
  font-size: 20px;
  font-weight: 700;
  color: #ff7900;
  margin-bottom: 2px;
}

.stat-label {
  font-size: 12px;
  color: #6b7280;
  font-weight: 500;
}

.toolbar {
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(20px);
  border-radius: 16px;
  padding: 16px;
  margin-bottom: 16px;
  border: 1px solid rgba(255, 121, 0, 0.1);
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 16px;
}

.search-section {
  flex: 1;
  min-width: 220px;
}

.search-box {
  position: relative;
}

.search-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #ff7900;
  font-size: 14px;
}

.search-input {
  width: 100%;
  padding: 10px 12px 10px 36px;
  border: 2px solid #e5e7eb;
  border-radius: 10px;
  font-size: 14px;
  background: white;
  transition: all 0.3s ease;
}

.search-input:focus {
  outline: none;
  border-color: #ff7900;
}

.filters-section {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.filter-group label {
  font-size: 12px;
  font-weight: 600;
  color: #374151;
  display: flex;
  align-items: center;
  gap: 4px;
}

.filter-group label i {
  color: #ff7900;
}

.filter-group select {
  padding: 8px 12px;
  border: 2px solid #e5e7eb;
  border-radius: 8px;
  background: white;
  font-size: 13px;
  min-width: 120px;
  transition: all 0.3s ease;
}

.filter-group select:focus {
  outline: none;
  border-color: #ff7900;
}

.table-container {
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(20px);
  border-radius: 16px;
  padding: 0;
  margin-bottom: 16px;
  border: 1px solid rgba(255, 121, 0, 0.1);
  overflow: hidden;
}

.image-column {
  width: 60px;
  text-align: center;
}

.image-cell {
  padding: 8px 6px;
  text-align: center;
}

.product-image {
  width: 40px;
  height: 40px;
  border-radius: 6px;
  overflow: hidden;
  display: inline-block;
  border: 2px solid #e5e7eb;
  background-color: #f9fafb;
}

.product-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.no-image {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #9ca3af;
  font-size: 14px;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.data-table th {
  background: linear-gradient(135deg, #fff7f0, #ffede0);
  padding: 12px 10px;
  text-align: left;
  font-weight: 600;
  color: #ff7900;
  font-size: 12px;
  border-bottom: 1px solid rgba(255, 121, 0, 0.1);
  white-space: nowrap;
}

.data-table th i {
  margin-right: 6px;
  color: #ff7900;
}

.data-table td {
  padding: 12px 10px;
  vertical-align: middle;
  font-size: 13px;
}

.product-info {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 180px;
}

.product-avatar {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: linear-gradient(135deg, #ff7900, #e66b00);
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 14px;
  flex-shrink: 0;
}

.product-info .name {
  font-weight: 600;
  color: #1f2937;
  margin-bottom: 2px;
  font-size: 13px;
  word-break: break-word;
  line-height: 1.3;
}

.product-info .id {
  font-size: 11px;
  color: #9ca3af;
}

.category-badge {
  background: linear-gradient(135deg, #dbeafe, #bfdbfe);
  color: #1d4ed8;
  padding: 6px 12px;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  border: 1px solid #bfdbfe;
}

.category-badge::before {
  content: '👟';
  font-size: 14px;
}

.brand-tag {
  background: linear-gradient(135deg, #fef3c7, #fde68a);
  color: #b45309;
  padding: 6px 12px;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  border: 1px solid #fde68a;
}

.brand-tag::before {
  content: '🏷️';
  font-size: 14px;
}

.price {
  font-weight: 700;
  color: #059669;
  font-size: 13px;
  white-space: nowrap;
}

.rating {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
}

.rating-score {
  font-weight: 600;
  color: #ff7900;
  font-size: 12px;
}

.stars {
  display: flex;
  gap: 1px;
}

.stars i {
  font-size: 10px;
  color: #fbbf24;
}

.visibility-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 600;
  white-space: nowrap;
  max-width: 100px;
  overflow: hidden;
  text-overflow: ellipsis;
}

.visibility-visible {
  background: linear-gradient(135deg, #d1fae5, #a7f3d0);
  color: #065f46;
}

.visibility-hidden {
  background: linear-gradient(135deg, #fee2e2, #fecaca);
  color: #991b1b;
}

.row-hidden {
  opacity: 0.4;
  background-color: rgba(239, 68, 68, 0.03);
}

.row-faded {
  opacity: 0.4;
  filter: grayscale(0.3);
  background-color: rgba(156, 163, 175, 0.1);
  transition: all 0.3s ease;
}

.row-faded:hover {
  opacity: 0.6;
  filter: grayscale(0.1);
}

.action-buttons {
  display: flex;
  gap: 4px;
  flex-wrap: wrap;
}

.actions-cell {
  min-width: 140px;
}

.btn {
  padding: 8px 12px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  font-size: 13px;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  text-decoration: none;
}

.btn-sm {
  padding: 6px 8px;
  font-size: 11px;
}

.btn-primary {
  background: linear-gradient(135deg, #ff7900, #e66b00);
  color: white;
}

.btn-primary:hover {
  transform: translateY(-1px);
}

.btn-info {
  background: linear-gradient(135deg, #0ea5e9, #0284c7);
  color: white;
}

.btn-info:hover {
  transform: translateY(-1px);
}

.btn-success {
  background: linear-gradient(135deg, #22c55e, #16a34a);
  color: white;
}

.btn-success:hover {
  transform: translateY(-1px);
}

.btn-warning {
  background: linear-gradient(135deg, #f59e0b, #d97706);
  color: white;
}

.btn-warning:hover {
  transform: translateY(-1px);
}

.btn-danger {
  background: linear-gradient(135deg, #ef4444, #dc2626);
  color: white;
}

.btn-danger:hover {
  transform: translateY(-1px);
}

.btn-secondary {
  background: linear-gradient(135deg, #6b7280, #4b5563);
  color: white;
}

.btn-secondary:hover {
  transform: translateY(-1px);
}

.btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  transform: none !important;
}

.empty-state {
  text-align: center;
  padding: 40px 20px;
}

.empty-content {
  color: #9ca3af;
}

.empty-content i {
  font-size: 36px;
  margin-bottom: 12px;
  display: block;
  color: #ff7900;
}

.empty-content h4 {
  margin: 0 0 6px 0;
  font-size: 16px;
  color: #6b7280;
}

.empty-content p {
  margin: 0;
  font-size: 13px;
}

.pagination {
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(20px);
  border-radius: 12px;
  padding: 16px;
  border: 1px solid rgba(255, 121, 0, 0.1);
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 16px;
}

.pagination-btn {
  width: 36px;
  height: 36px;
  border: none;
  border-radius: 8px;
  background: linear-gradient(135deg, #f8fafc, #e2e8f0);
  color: #374151;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s ease;
  font-size: 12px;
}

.pagination-btn:hover:not(:disabled) {
  background: linear-gradient(135deg, #ff7900, #e66b00);
  color: white;
  transform: translateY(-1px);
}

.pagination-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.pagination-info {
  text-align: center;
}

.pagination-info span {
  display: block;
  font-weight: 600;
  color: #374151;
  margin-bottom: 2px;
  font-size: 13px;
}

.pagination-info small {
  color: #9ca3af;
  font-size: 11px;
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
}

.modal-content {
  background: white;
  border-radius: 16px;
  width: 100%;
  max-width: 700px;
  max-height: 90vh;
  overflow-y: auto;
  animation: modalSlideIn 0.3s ease-out;
}

.modal-detail {
  max-width: 900px;
}

@keyframes modalSlideIn {
  from {
    opacity: 0;
    transform: translateY(-30px) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.modal-header {
  padding: 24px 24px 0 24px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-bottom: 1px solid #f3f4f6;
  margin-bottom: 24px;
  padding-bottom: 16px;
}

.modal-header h3 {
  margin: 0;
  font-size: 20px;
  font-weight: 700;
  color: #ff7900;
  display: flex;
  align-items: center;
  gap: 10px;
}

.modal-close {
  width: 32px;
  height: 32px;
  border: none;
  border-radius: 8px;
  background: #f3f4f6;
  color: #6b7280;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s ease;
}

.modal-close:hover {
  background: #ef4444;
  color: white;
  transform: rotate(90deg);
}

.modal-body {
  padding: 0 24px;
}

.product-detail-container {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.detail-section {
  background: #f8fafc;
  border-radius: 12px;
  padding: 20px;
  border: 1px solid #e2e8f0;
}

.detail-section h4 {
  margin: 0 0 16px 0;
  color: #ff7900;
  font-size: 16px;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 8px;
  border-bottom: 2px solid #ff7900;
  padding-bottom: 8px;
}

.detail-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 20px;
}

.detail-item {
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  transition: all 0.3s ease;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
}

.detail-item:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 121, 0, 0.1);
  border-color: #ff7900;
}

.detail-item label {
  font-weight: 600;
  font-size: 11px;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.8px;
  margin-bottom: 4px;
  display: flex;
  align-items: center;
  gap: 6px;
}

.detail-item label::before {
  content: '';
  width: 3px;
  height: 12px;
  background: linear-gradient(135deg, #ff7900, #e66b00);
  border-radius: 2px;
}

.detail-item span {
  font-size: 15px;
  color: #1f2937;
  font-weight: 600;
  line-height: 1.4;
  word-break: break-word;
}

.price-highlight {
  color: #059669 !important;
  font-weight: 700 !important;
  font-size: 18px !important;
  display: flex;
  align-items: center;
  gap: 4px;
}

.price-highlight::before {
  content: '₫';
  font-size: 14px;
  color: #6b7280;
}

.description-content {
  background: white;
  padding: 16px;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  line-height: 1.6;
  color: #374151;
  font-size: 14px;
  min-height: 60px;
}

.images-gallery {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
  gap: 12px;
}

.gallery-item {
  border-radius: 8px;
  overflow: hidden;
  border: 2px solid #e2e8f0;
  aspect-ratio: 1;
}

.gallery-item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.3s ease;
}

.gallery-item:hover img {
  transform: scale(1.05);
}

.variants-table {
  background: white;
  border-radius: 8px;
  overflow: hidden;
  border: 1px solid #e2e8f0;
}

.variants-grid {
  width: 100%;
  border-collapse: collapse;
}

.variants-grid th {
  background: #f8fafc;
  padding: 12px;
  text-align: left;
  font-weight: 600;
  color: #374151;
  font-size: 13px;
  border-bottom: 1px solid #e2e8f0;
}

.variants-grid td {
  padding: 12px;
  border-bottom: 1px solid #f3f4f6;
  font-size: 14px;
}

.variants-grid tr:last-child td {
  border-bottom: none;
}

.variants-grid tr.out-of-stock {
  background: #fef2f2;
}

.variant-size {
  font-weight: 600;
  color: #374151;
}

.stock-badge {
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 600;
}

.stock-available {
  background: #d1fae5;
  color: #065f46;
}

.stock-out {
  background: #fee2e2;
  color: #991b1b;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 600;
}

.status-available {
  background: #d1fae5;
  color: #065f46;
}

.status-out {
  background: #fee2e2;
  color: #991b1b;
}

.no-variants {
  text-align: center;
  color: #9ca3af;
  font-style: italic;
  padding: 20px;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
  gap: 16px;
}

.stat-box {
  background: white;
  padding: 16px;
  border-radius: 8px;
  text-align: center;
  border: 1px solid #e2e8f0;
}

.stat-value {
  font-size: 24px;
  font-weight: 700;
  color: #ff7900;
  margin-bottom: 4px;
}

.stat-title {
  font-size: 12px;
  color: #6b7280;
  font-weight: 500;
}

.form-group {
  margin-bottom: 20px;
}

.form-row {
  display: flex;
  gap: 16px;
}

.form-row .form-group {
  flex: 1;
}

.form-group label {
  display: block;
  margin-bottom: 6px;
  font-weight: 600;
  color: #374151;
  font-size: 13px;
  display: flex;
  align-items: center;
  gap: 6px;
}

.form-group label i {
  color: #ff7900;
}

.form-group input,
.form-group select,
.form-group textarea {
  width: 100%;
  padding: 10px 12px;
  border: 2px solid #e5e7eb;
  border-radius: 10px;
  font-size: 14px;
  background: white;
  transition: all 0.3s ease;
  box-sizing: border-box;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
  outline: none;
  border-color: #ff7900;
}

.form-group textarea {
  resize: vertical;
  min-height: 80px;
}

.file-input {
  padding: 10px !important;
  background: #f9fafb !important;
  border: 2px dashed #d1d5db !important;
  cursor: pointer;
}

.file-input:hover {
  background: #f3f4f6 !important;
  border-color: #ff7900 !important;
}

.image-upload-container {
  border: 2px dashed #e5e7eb;
  border-radius: 10px;
  padding: 16px;
  background: #f9fafb;
}

.image-preview-container {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 16px;
}

.image-preview-item {
  position: relative;
  width: 80px;
  height: 80px;
  border-radius: 8px;
  overflow: hidden;
  border: 2px solid #e5e7eb;
}

.image-preview-item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.remove-image-btn {
  position: absolute;
  top: 4px;
  right: 4px;
  width: 20px;
  height: 20px;
  border: none;
  border-radius: 50%;
  background: rgba(239, 68, 68, 0.9);
  color: white;
  font-size: 10px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s ease;
}

.remove-image-btn:hover {
  background: #ef4444;
  transform: scale(1.1);
}

.variants-container {
  border: 2px dashed #e5e7eb;
  border-radius: 10px;
  padding: 16px;
  background: #f9fafb;
}

.variant-row {
  display: flex;
  gap: 8px;
  margin-bottom: 12px;
  align-items: center;
}

.variant-size {
  flex: 1;
  margin: 0 !important;
}

.variant-stock {
  flex: 1;
  margin: 0 !important;
}

.modal-footer {
  padding: 24px;
  border-top: 1px solid #f3f4f6;
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  margin-top: 24px;
}

.modal-delete {
  width: 400px;
  max-width: 90%;
}

.modal-body p {
  margin: 0;
  font-size: 14px;
  color: #333;
}

.error {
  color: #ef4444;
  font-size: 11px;
  margin-top: 4px;
  display: block;
}

.toast-notification {
  position: fixed;
  top: 20px;
  right: 20px;
  z-index: 9999;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  border-radius: 10px;
  backdrop-filter: blur(8px);
  border: 1px solid rgba(255, 255, 255, 0.2);
  color: white;
  font-weight: 500;
  min-width: 280px;
  max-width: 380px;
  font-size: 13px;
}

.toast-success {
  background: linear-gradient(135deg, #10b981, #065f46);
}

.toast-error {
  background: linear-gradient(135deg, #ef4444, #991b1b);
}

.toast-warning {
  background: linear-gradient(135deg, #f59e0b, #92400e);
}

.toast-info {
  background: linear-gradient(135deg, #3b82f6, #1e40af);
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

.toast-enter-active,
.toast-leave-active {
  transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

.toast-enter-from {
  opacity: 0;
  transform: translateX(100%) scale(0.8);
}

.toast-leave-to {
  opacity: 0;
  transform: translateX(100%) scale(0.8);
}

@media (max-width: 1024px) {
  .header {
    flex-direction: column;
    text-align: center;
  }

  .header-stats {
    width: 100%;
    justify-content: center;
  }

  .toolbar {
    flex-direction: column;
    align-items: stretch;
  }

  .search-section,
  .filters-section,
  .actions-section {
    width: 100%;
  }

  .filters-section {
    justify-content: center;
  }

  .detail-grid {
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 16px;
  }

  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .products-page {
    padding: 12px;
  }

  .header,
  .toolbar,
  .table-container,
  .pagination {
    border-radius: 12px;
    padding: 16px;
  }

  .header-content h2 {
    font-size: 22px;
  }

  .stat-card {
    min-width: 90px;
    padding: 12px;
  }

  .data-table {
    font-size: 12px;
  }

  .data-table th,
  .data-table td {
    padding: 8px 6px;
  }

  .form-row {
    flex-direction: column;
  }

  .modal-content {
    margin: 10px;
    border-radius: 12px;
  }

  .modal-header,
  .modal-body,
  .modal-footer {
    padding-left: 16px;
    padding-right: 16px;
  }

  .product-info {
    flex-direction: column;
    text-align: center;
    gap: 6px;
  }

  .action-buttons {
    flex-direction: column;
    gap: 3px;
  }

  .actions-cell {
    min-width: 100px;
  }

  .data-table .image-column,
  .data-table .image-cell {
    display: none;
  }

  .images-gallery {
    grid-template-columns: repeat(2, 1fr);
  }

  .stats-grid {
    grid-template-columns: 1fr;
  }

  .detail-grid {
    grid-template-columns: 1fr;
    gap: 12px;
  }

  .detail-item {
    padding: 12px;
  }
}

@media (max-width: 480px) {
  .header-stats {
    flex-direction: column;
    gap: 10px;
  }

  .stat-card {
    width: 100%;
  }

  .filters-section {
    flex-direction: column;
  }

  .filter-group select {
    min-width: 100%;
  }

  .table-container {
    overflow-x: auto;
  }

  .data-table {
    min-width: 700px;
  }

  .data-table th:nth-child(4),
  .data-table td:nth-child(4),
  .data-table th:nth-child(6),
  .data-table td:nth-child(6) {
    display: none;
  }

  .variants-grid {
    font-size: 12px;
  }

  .images-gallery {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  * {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
  }
}

::-webkit-scrollbar {
  width: 6px;
}

::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 3px;
}

::-webkit-scrollbar-thumb {
  background: linear-gradient(135deg, #ff7900, #e66b00);
  border-radius: 3px;
}

::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(135deg, #e66b00, #cc5500);
}

::selection {
  background: rgba(255, 121, 0, 0.2);
  color: #cc5500;
}

.btn:focus-visible,
input:focus-visible,
select:focus-visible,
button:focus-visible {
  outline: 2px solid #ff7900;
  outline-offset: 2px;
}

* {
  transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out,
    border-color 0.15s ease-in-out;
}

@media print {
  .toolbar,
  .pagination,
  .actions-cell,
  .toast-notification,
  .modal-overlay,
  .page-loading-overlay {
    display: none !important;
  }

  .products-page {
    background: white !important;
  }

  .header,
  .table-container {
    background: white !important;
    border: 1px solid #ddd !important;
  }
}
</style>