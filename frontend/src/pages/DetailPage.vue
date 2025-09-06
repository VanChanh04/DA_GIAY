<template>
  <section class="product-detail-section">
    <div class="container">
      <div class="product-detail-container">
        <div class="product-images">
          <div class="main-image">
            <img v-if="selectedImage" :src="'../src/assets/images/' + selectedImage" alt="Ảnh sản phẩm"
              class="product-img">
          </div>
          <div class="variant-images">
            <div class="variant" :class="{ active: selectedImage === img.url }"
              v-for="(img, index) in product.images" :key="index" @click="selectedImage = img.url">
              <img :src="'../src/assets/images/' + img.url" :alt="'Variant ' + index">
            </div>
          </div>
        </div>

        <div class="product-info">
          <p class="product-category" v-if="product.category">{{ product.category.category_name }}</p>
          <h2 class="product-title">{{ product.product_name }}</h2>
          
          <div class="product-rating">
            <div class="rating-stars">
              <span v-for="star in 5" :key="star" class="star"
                :class="{ filled: star <= Math.round(product.average_rating) }">★</span>
              <span class="avg-rating">({{ product.average_rating }} / 5)</span>
            </div>
          </div>

          <div class="product-price">
            <span class="current-price">{{ formatPrice(product.sale_price) }}₫</span>
            <span class="old-price" v-if="product.price_original > product.sale_price">
              {{ formatPrice(product.price_original) }}₫
            </span>
            <div class="discount-badge" v-if="product.price_original > product.sale_price">
              -{{ Math.round(((product.price_original - product.sale_price) / product.price_original) * 100) }}%
            </div>
          </div>

          <div class="product-description">
            <h3>Mô tả sản phẩm</h3>
            <p>{{ product.description }}</p>
          </div>
          
          <div class="product-options">
            <div class="totalStock-selection">
              <div class="option-label">
                <i class="fas fa-box"></i>
                <span>Tồn kho: <strong>{{ currentStock }}</strong></span>
              </div>
            </div>

            <div class="size-selection">
              <h3 class="option-title">
                <i class="fas fa-ruler"></i>
                Chọn kích thước
              </h3>
              <div class="size-options">
                <button 
                  class="size-option" 
                  v-for="variant in product.variants"
                  @click="selectVariant(variant)" 
                  :key="variant.id" 
                  :disabled="variant.stock_quantity === 0"
                  :class="{ active: selectedVariant?.id === variant.id }">
                  {{ variant.size }}
                </button>
              </div>
            </div>

            <div class="quantity-selection">
              <h3 class="option-title">
                <i class="fas fa-calculator"></i>
                Số lượng
              </h3>
              <div class="quantity-input">
                <button @click="decreaseQuantity" class="quantity-btn" :disabled="quantity <= 1">
                  <i class="fas fa-minus"></i>
                </button>
                <input type="number" v-model="quantity" min="1" :max="currentStock" readonly>
                <button @click="increaseQuantity" class="quantity-btn" :disabled="quantity >= currentStock">
                  <i class="fas fa-plus"></i>
                </button>
              </div>
            </div>
          </div>

          <div class="action-buttons">
            <button class="add-to-cart" @click="addToCart" :disabled="!selectedVariant || isAddingToCart">
              <i class="fas fa-shopping-cart"></i>
              <span>{{ isAddingToCart ? 'Đang thêm...' : 'Thêm vào giỏ' }}</span>
            </button>
            <button class="buy-now" @click="buyNow" :disabled="!selectedVariant">
              <i class="fas fa-bolt"></i>
              <span>Mua ngay</span>
            </button>
          </div>
        </div>
      </div>

      <div class="comments-section">
        <h2 class="comments-title">Bình Luận ({{ totalCommentsCount }})</h2>

        <div class="comment-form" v-if="userLogin">
          <div class="form-group">
            <label for="comment-text">Viết bình luận</label>
            <textarea 
              id="comment-text" 
              v-model="newComment"
              placeholder="Chia sẻ cảm nhận của bạn về sản phẩm này..." 
              :disabled="isSubmittingComment"
              rows="3">
            </textarea>
          </div>
          <div class="comment-form-actions">
            <button 
              class="btn btn-primary" 
              @click="submitComment"
              :disabled="!newComment.trim() || isSubmittingComment">
              <i v-if="isSubmittingComment" class="fas fa-spinner fa-spin"></i>
              <span>{{ isSubmittingComment ? 'Đang gửi...' : 'Gửi Bình Luận' }}</span>
            </button>
          </div>
        </div>

        <div class="login-prompt" v-else>
          <p>Vui lòng <a href="#" @click="redirectToLogin">đăng nhập</a> để bình luận</p>
        </div>

        <div class="loading-comments" v-if="isLoadingComments">
          <i class="fas fa-spinner fa-spin"></i>
          <span>Đang tải bình luận...</span>
        </div>

        <div class="comment-list" v-else-if="comments.length > 0">
          <div class="comment-item" v-for="comment in comments" :key="comment.id">
            <div class="comment-content">
              <div class="comment-header">
                <div class="comment-author-info">
                  <span class="comment-author">{{ comment.name_user }}</span>
                  <span class="comment-date">{{ formatDate(comment.created_at) }}</span>
                </div>
              </div>
              <p class="comment-text">{{ comment.comment_content }}</p>
              
              <div class="comment-actions" v-if="userLogin">
                <button 
                  class="reply-btn" 
                  @click="toggleReplyForm(comment.id)"
                  :class="{ active: activeReplyId === comment.id }">
                  <i class="fas fa-reply"></i>
                  Trả lời
                </button>
              </div>
            </div>

            <div class="replies-container" v-if="comment.replies && comment.replies.length > 0">
              <div class="reply-item" v-for="reply in comment.replies" :key="reply.id">
                <div class="comment-header">
                  <div class="comment-author-info">
                    <span class="comment-author">{{ reply.current_user_name }}</span>
                    <span class="comment-date">{{ formatDate(reply.created_at) }}</span>
                  </div>
                </div>
                <p class="comment-text">
                  <span class="reply-to">@{{ reply.parent_user_name }}</span>
                  {{ reply.comment_content }}
                </p>
              </div>
            </div>

            <div class="admin-replies-container" v-if="comment.adminReplies && comment.adminReplies.length > 0">
              <div class="admin-reply-item" v-for="adminReply in comment.adminReplies" :key="adminReply.id">
                <div class="comment-header">
                  <div class="comment-author-info">
                    <span class="comment-author admin-author">
                      <i class="fas fa-shield-alt"></i>
                      {{ adminReply.admin_name }}
                    </span>
                    <span class="comment-date">{{ formatDate(adminReply.created_at) }}</span>
                  </div>
                </div>
                <p class="comment-text admin-reply-text">
                  {{ adminReply.comment_content }}
                </p>
              </div>
            </div>

            <div class="reply-form" v-if="activeReplyId === comment.id && userLogin">
              <textarea 
                v-model="replyText" 
                :placeholder="`Trả lời @${comment.name_user}...`"
                class="reply-input"
                rows="2">
              </textarea>
              <div class="reply-form-actions">
                <button 
                  @click="submitReply(comment.id)" 
                  class="btn btn-reply"
                  :disabled="!replyText.trim() || isSubmittingReply">
                  <i v-if="isSubmittingReply" class="fas fa-spinner fa-spin"></i>
                  <span>{{ isSubmittingReply ? 'Đang gửi...' : 'Gửi Trả Lời' }}</span>
                </button>
                <button 
                  @click="cancelReply" 
                  class="btn btn-cancel">
                  Hủy
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Empty Comments State - Compact Version -->
<div class="empty-comments compact" v-else-if="!isLoadingComments">
  <div class="empty-comments-icon">
    <i class="fas fa-comments"></i>
  </div>
  <p>Chưa có bình luận nào. Hãy là người đầu tiên chia sẻ cảm nhận!</p>
</div>
      </div>

      <div class="related-products">
        <h2 class="related-products-title">Sản phẩm liên quan</h2>
        <div class="related-products-grid">
          <article class="product-card" v-for="relatedProduct in relatedProducts" :key="relatedProduct.id">
            <div class="card-banner">
              <div class="card-badges">
                <span class="card-badge sale-badge">Sale</span>
                <div class="discount-percent" v-if="relatedProduct.price_original > relatedProduct.sale_price">
                  -{{ Math.round(((relatedProduct.price_original - relatedProduct.sale_price) / relatedProduct.price_original) * 100) }}%
                </div>
              </div>
              <img :src="'../src/assets/images/' + relatedProduct.images[0].url" alt="Product image"
                class="product-img">
              <div class="card-overlay">
                <ul class="card-action-list">
                  <li class="card-action-item">
                    <button class="card-action-btn" @click="addToCartQuick(relatedProduct)" 
                      aria-label="Thêm vào giỏ hàng">
                      <i class="fas fa-shopping-cart"></i>
                    </button>
                    <div class="card-action-tooltip">Thêm vào giỏ hàng</div>
                  </li>
                  <li class="card-action-item">
                    <button class="card-action-btn" @click="toggleWishlist(relatedProduct)" 
                      aria-label="Thêm vào yêu thích"
                      :class="{ 'in-wishlist': isInWishlist(relatedProduct.id) }">
                      <i class="fas fa-heart"></i>
                    </button>
                    <div class="card-action-tooltip">
                      {{ isInWishlist(relatedProduct.id) ? 'Bỏ yêu thích' : 'Thêm vào yêu thích' }}
                    </div>
                  </li>
                  <li class="card-action-item">
                    <button class="card-action-btn" @click="viewProduct(relatedProduct)" 
                      aria-label="Xem chi tiết">
                      <i class="fas fa-eye"></i>
                    </button>
                    <div class="card-action-tooltip">Xem chi tiết</div>
                  </li>
                </ul>
              </div>
            </div>
            <div class="card-content">
              <p class="card-category">{{ relatedProduct.category.category_name }}</p>
              <h3 class="card-title" @click="viewProduct(relatedProduct)">{{ relatedProduct.product_name }}</h3>
              <div class="card-rating">
                <div class="rating-stars">
                  <span v-for="star in 5" :key="star" class="star-small"
                    :class="{ filled: star <= Math.round(relatedProduct.average_rating || 0) }">★</span>
                </div>
              </div>
              <div class="card-price">
                <div class="price-row">
                  <span class="current-price">{{ formatPrice(relatedProduct.sale_price) }}₫</span>
                  <span class="old-price" v-if="relatedProduct.price_original > relatedProduct.sale_price">
                    {{ formatPrice(relatedProduct.price_original) }}₫
                  </span>
                </div>
              </div>
              <button class="quick-buy-btn" @click="quickBuy(relatedProduct)">
                <i class="fas fa-bolt"></i>
                Mua ngay
              </button>
            </div>
          </article>
        </div>
      </div>
    </div>

    <div class="toast-container" v-if="toast.show">
      <div class="toast" :class="`toast--${toast.type}`">
        <div class="toast__icon">
          <i :class="toast.icon"></i>
        </div>
        <div class="toast__body">
          <h3 class="toast__title">{{ toast.title }}</h3>
          <p class="toast__msg">{{ toast.message }}</p>
        </div>
        <div class="toast__close" @click="hideToast">
          <i class="fa-solid fa-circle-xmark"></i>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import axios from 'axios';
import { ref, onMounted, computed, watch, nextTick } from 'vue';
import { useRoute, useRouter } from 'vue-router';

const route = useRoute();
const router = useRouter();
const productId = route.params.id;

const product = ref({});
const selectedImage = ref('');
const selectedVariant = ref(null);
const quantity = ref(1);
const relatedProducts = ref([]);
const userWishlists = ref([]);

const comments = ref([]);
const newComment = ref('');
const replyText = ref('');
const activeReplyId = ref(null);

const isLoadingProduct = ref(false);
const isLoadingComments = ref(false);
const isSubmittingComment = ref(false);
const isSubmittingReply = ref(false);
const isAddingToCart = ref(false);

const userLogin = JSON.parse(localStorage.getItem('user'));

const toast = ref({
  show: false,
  type: '',
  icon: '',
  title: '',
  message: ''
});

const currentStock = computed(() => {
  if (!selectedVariant.value) {
    return product.value.variants?.reduce((sum, variant) => sum + variant.stock_quantity, 0) || 0;
  }
  return selectedVariant.value.stock_quantity || 0;
});

const totalCommentsCount = computed(() => {
  return comments.value.reduce((total, comment) => {
    let count = 1;
    if (comment.replies) count += comment.replies.length;
    if (comment.adminReplies) count += comment.adminReplies.length;
    return total + count;
  }, 0);
});

const formatPrice = (price) => {
  return new Intl.NumberFormat('vi-VN').format(price || 0);
};

const formatDate = (dateString) => {
  const date = new Date(dateString);
  const now = new Date();
  const diffTime = Math.abs(now - date);
  const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24));
  
  if (diffDays === 0) {
    const diffHours = Math.floor(diffTime / (1000 * 60 * 60));
    if (diffHours === 0) {
      const diffMinutes = Math.floor(diffTime / (1000 * 60));
      return `${diffMinutes} phút trước`;
    }
    return `${diffHours} giờ trước`;
  } else if (diffDays === 1) {
    return 'Hôm qua';
  } else if (diffDays < 7) {
    return `${diffDays} ngày trước`;
  } else {
    return date.toLocaleDateString('vi-VN');
  }
};

const showToast = (type, icon, title, message) => {
  toast.value = { show: true, type, icon, title, message };
  setTimeout(hideToast, 4000);
};

const hideToast = () => {
  toast.value.show = false;
};

const fetchProduct = async () => {
  try {
    isLoadingProduct.value = true;
    const response = await axios.get(`http://127.0.0.1:8000/api/getDetailProduct/${productId}`);
    product.value = response.data;
    
    if (product.value.images?.length) {
      selectedImage.value = product.value.images[0].url;
    }
    
    await fetchRelatedProducts();
  } catch (error) {
    console.error('Error fetching product:', error);
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Không thể tải thông tin sản phẩm');
  } finally {
    isLoadingProduct.value = false;
  }
};

const fetchRelatedProducts = async () => {
  if (!product.value.category_id) return;
  
  try {
    const response = await axios.get(`http://127.0.0.1:8000/api/getRelatedProduct/${product.value.category_id}`);
    relatedProducts.value = response.data;
  } catch (error) {
    console.error('Error fetching related products:', error);
  }
};

const fetchComments = async () => {
  try {
    isLoadingComments.value = true;
    
    const response = await axios.get(`http://127.0.0.1:8000/api/getCommentByIdProduct/${productId}`);
    const mainComments = response.data || [];
    
    const commentsWithReplies = await Promise.all(
      mainComments.map(async (comment) => {
        const enrichedComment = { ...comment, replies: [], adminReplies: [] };
        
        try {
          const [userRepliesResponse, adminRepliesResponse] = await Promise.all([
            axios.get(`http://localhost:8000/api/getRepliesByProduct`, {
              params: { parent_id: comment.id }
            }).catch(() => ({ data: [] })),
            axios.get(`http://localhost:8000/api/getAdminRepliesForComment/${comment.id}`)
              .catch(() => ({ data: [] }))
          ]);
          
          enrichedComment.replies = userRepliesResponse.data || [];
          enrichedComment.adminReplies = adminRepliesResponse.data || [];
        } catch (error) {
          console.error(`Error fetching replies for comment ${comment.id}:`, error);
        }
        
        return enrichedComment;
      })
    );
    
    comments.value = commentsWithReplies;
  } catch (error) {
    console.error('Error fetching comments:', error);
    comments.value = [];
  } finally {
    isLoadingComments.value = false;
  }
};

const fetchUserWishlists = async () => {
  if (!userLogin?.id) return;
  
  try {
    const response = await axios.get('http://localhost:8000/api/get-all-wishlist', {
      params: { user_id: userLogin.id }
    });
    userWishlists.value = response.data.wishlist?.map(item => item.product_id) || [];
  } catch (error) {
    console.error('Error fetching wishlists:', error);
    userWishlists.value = [];
  }
};

const selectVariant = (variant) => {
  selectedVariant.value = variant;
  quantity.value = 1;
};

const increaseQuantity = () => {
  if (quantity.value < currentStock.value) {
    quantity.value++;
  }
};

const decreaseQuantity = () => {
  if (quantity.value > 1) {
    quantity.value--;
  }
};

const addToCart = async () => {
  if (!userLogin) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Bạn chưa đăng nhập');
    return;
  }

  if (!selectedVariant.value) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Vui lòng chọn kích thước');
    return;
  }

  try {
    isAddingToCart.value = true;
    
    const response = await axios.post('http://localhost:8000/api/addToCart', {
      user_id: userLogin.id,
      product_id: product.value.id,
      variant_id: selectedVariant.value.id,
      price: product.value.sale_price,
      quantity: quantity.value,
    });
    
    showToast('success', 'fa-solid fa-check-circle', 'Thành công', response.data.message || 'Đã thêm vào giỏ hàng');
  } catch (error) {
    console.error('Error adding to cart:', error);
    const errorMessage = error.response?.data?.message || 'Thêm vào giỏ hàng thất bại';
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', errorMessage);
  } finally {
    isAddingToCart.value = false;
  }
};

const buyNow = () => {
  if (!selectedVariant.value) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Vui lòng chọn kích thước');
    return;
  }

  const productData = {
    productId: product.value.id,
    productName: product.value.product_name,
    productSize: selectedVariant.value.id,
    price: product.value.sale_price,
    quantity: quantity.value,
  };
  
  localStorage.setItem('productByNow', JSON.stringify(productData));
  router.push('/pay-by-now').then(() => {
    window.scrollTo(0, 0);
  });
};

const submitComment = async () => {
  if (!userLogin) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Vui lòng đăng nhập để bình luận');
    return;
  }

  if (!newComment.value.trim()) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Vui lòng nhập nội dung bình luận');
    return;
  }

  try {
    isSubmittingComment.value = true;
    
    const response = await axios.post(`http://127.0.0.1:8000/api/sendcomment/${productId}/${userLogin.id}`, {
      comment_content: newComment.value.trim()
    });
    
    if (response.data.success) {
      showToast('success', 'fa-solid fa-check-circle', 'Thành công', 'Đã gửi bình luận thành công');
      newComment.value = '';
      
      await nextTick();
      setTimeout(async () => {
        await fetchComments();
      }, 500);
    } else {
      showToast('error', 'fas fa-exclamation-circle', 'Lỗi', response.data.message || 'Gửi bình luận thất bại');
    }
    
  } catch (error) {
    console.error('Error submitting comment:', error);
    
    if (error.response?.status === 422) {
      const errors = error.response.data.errors;
      const firstError = Object.values(errors)[0]?.[0] || 'Dữ liệu không hợp lệ';
      showToast('error', 'fas fa-exclamation-circle', 'Thất bại', firstError);
    } else {
      showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Gửi bình luận thất bại');
    }
  } finally {
    isSubmittingComment.value = false;
  }
};

const submitReply = async (parentId) => {
  if (!userLogin) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Vui lòng đăng nhập để trả lời');
    return;
  }

  if (!replyText.value.trim()) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Vui lòng nhập nội dung trả lời');
    return;
  }

  try {
    isSubmittingReply.value = true;
    
    const response = await axios.post('http://localhost:8000/api/sendReply', {
      user_id: userLogin.id,
      product_id: productId,
      parent_id: parentId,
      comment_content: replyText.value.trim()
    });
    
    if (response.data.success) {
      showToast('success', 'fa-solid fa-check-circle', 'Thành công', response.data.message || 'Đã gửi trả lời');
      replyText.value = '';
      activeReplyId.value = null;
      
      await nextTick();
      setTimeout(async () => {
        await fetchComments();
      }, 500);
    } else {
      showToast('error', 'fas fa-exclamation-circle', 'Lỗi', response.data.message || 'Gửi trả lời thất bại');
    }
    
  } catch (error) {
    console.error('Error submitting reply:', error);
    
    if (error.response?.status === 422) {
      const errors = error.response.data.errors;
      const firstError = Object.values(errors)[0]?.[0] || 'Dữ liệu không hợp lệ';
      showToast('error', 'fas fa-exclamation-circle', 'Thất bại', firstError);
    } else {
      showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Gửi trả lời thất bại');
    }
  } finally {
    isSubmittingReply.value = false;
  }
};

const toggleReplyForm = (commentId) => {
  if (activeReplyId.value === commentId) {
    activeReplyId.value = null;
    replyText.value = '';
  } else {
    activeReplyId.value = commentId;
    replyText.value = '';
    
    nextTick(() => {
      const textarea = document.querySelector('.reply-input');
      if (textarea) textarea.focus();
    });
  }
};

const cancelReply = () => {
  activeReplyId.value = null;
  replyText.value = '';
};

const redirectToLogin = () => {
  router.push('/login');
};

const addToCartQuick = async (productItem) => {
  if (!userLogin) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Vui lòng đăng nhập để mua hàng');
    return;
  }

  if (!productItem.variants || productItem.variants.length === 0) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Sản phẩm không có biến thể');
    return;
  }

  const availableVariant = productItem.variants.find(v => v.stock_quantity > 0);
  if (!availableVariant) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Sản phẩm đã hết hàng');
    return;
  }

  try {
    const response = await axios.post('http://localhost:8000/api/addToCart', {
      user_id: userLogin.id,
      product_id: productItem.id,
      variant_id: availableVariant.id,
      price: productItem.sale_price,
      quantity: 1,
    });
    
    showToast('success', 'fa-solid fa-check-circle', 'Thành công', `Đã thêm ${productItem.product_name} vào giỏ hàng`);
  } catch (error) {
    console.error('Error adding to cart:', error);
    const errorMessage = error.response?.data?.message || 'Thêm vào giỏ hàng thất bại';
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', errorMessage);
  }
};

const isInWishlist = (productId) => {
  return userWishlists.value.includes(productId);
};

const toggleWishlist = async (productItem) => {
  if (!userLogin) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Vui lòng đăng nhập để thêm vào yêu thích');
    return;
  }

  try {
    if (isInWishlist(productItem.id)) {
      await axios.delete('http://localhost:8000/api/remove-from-wishlist', {
        params: {
          user_id: userLogin.id,
          product_id: productItem.id
        }
      });
      
      userWishlists.value = userWishlists.value.filter(id => id !== productItem.id);
      showToast('success', 'fa-solid fa-check-circle', 'Thành công', 'Đã xóa khỏi danh sách yêu thích');
    } else {
      await axios.post('http://localhost:8000/api/add-to-wishlist', {
        user_id: userLogin.id,
        product_id: productItem.id
      });
      
      userWishlists.value.push(productItem.id);
      showToast('success', 'fa-solid fa-check-circle', 'Thành công', 'Đã thêm vào danh sách yêu thích');
    }
    
    window.dispatchEvent(new Event('wishlist-updated'));
  } catch (error) {
    console.error('Error toggling wishlist:', error);
    const errorMessage = error.response?.data?.message || 'Có lỗi xảy ra, vui lòng thử lại';
    showToast('error', 'fa-solid fa-times-circle', 'Lỗi', errorMessage);
  }
};

const viewProduct = (productItem) => {
  router.push(`/product/${productItem.id}`).then(() => {
    window.scrollTo(0, 0);
  });
};

const quickBuy = (productItem) => {
  if (!productItem.variants || productItem.variants.length === 0) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Sản phẩm không có biến thể');
    return;
  }

  const availableVariant = productItem.variants.find(v => v.stock_quantity > 0);
  if (!availableVariant) {
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Sản phẩm đã hết hàng');
    return;
  }

  const productData = {
    productId: productItem.id,
    productName: productItem.product_name,
    productSize: availableVariant.id,
    price: productItem.sale_price,
    quantity: 1,
  };
  
  localStorage.setItem('productByNow', JSON.stringify(productData));
  router.push('/pay-by-now').then(() => {
    window.scrollTo(0, 0);
  });
};

const initializeData = async () => {
  await Promise.all([
    fetchProduct(),
    fetchComments(),
    fetchUserWishlists()
  ]);
};

watch(() => route.params.id, (newId, oldId) => {
  if (newId && newId !== oldId) {
    selectedVariant.value = null;
    quantity.value = 1;
    selectedImage.value = '';
    comments.value = [];
    newComment.value = '';
    replyText.value = '';
    activeReplyId.value = null;
    
    initializeData();
  }
});

onMounted(() => {
  initializeData();
});
</script>


<style scoped>
/* Enhanced Product Detail & Comment System Styles */

/* Base styles */
.container {
  padding-inline: 15px;
  max-width: 1280px;
  margin-inline: auto;
}

.product-detail-section {
  padding-block: var(--section-padding, 60px);
}

.product-detail-container {
  display: grid;
  grid-template-columns: 1fr;
  gap: 30px;
}

/* Product Images Styles */
.product-images {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.main-image {
  position: relative;
  height: 400px;
  border-radius: 12px;
  overflow: hidden;
  background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.main-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: all 0.3s ease;
}

.main-image:hover img {
  transform: scale(1.05);
}

.variant-images {
  display: flex;
  gap: 10px;
  overflow-x: auto;
  padding-bottom: 10px;
}

.variant {
  width: 80px;
  height: 80px;
  border-radius: 8px;
  overflow: hidden;
  cursor: pointer;
  border: 3px solid transparent;
  transition: all 0.2s ease;
  flex-shrink: 0;
}

.variant.active {
  border-color: #ff7900;
  box-shadow: 0 0 0 2px rgba(255, 121, 0, 0.2);
}

.variant img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

/* Enhanced Product Info Styles */
.product-info {
  padding: 20px;
  background: linear-gradient(135deg, #fafbfc 0%, #f8fafc 100%);
  border-radius: 10px;
  box-shadow: 0 2px 15px rgba(0, 0, 0, 0.08);
  border: 1px solid #e2e8f0;
}

.product-category {
  font-size: 12px;
  color: #ff7900;
  text-transform: uppercase;
  margin-bottom: 10px;
  font-weight: 600;
  letter-spacing: 0.5px;
  background: rgba(255, 121, 0, 0.1);
  padding: 4px 12px;
  border-radius: 20px;
  display: inline-block;
}

.product-title {
  font-size: 28px;
  font-weight: 700;
  margin-bottom: 20px;
  color: #1e293b;
  line-height: 1.3;
}

.product-rating {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 20px;
  padding: 12px 0;
  border-bottom: 1px solid #e2e8f0;
}

.rating-stars {
  display: flex;
  align-items: center;
  gap: 8px;
}

.star {
  font-size: 18px;
  color: #d1d5db;
  transition: all 0.2s ease;
}

.star.filled {
  color: #fbbf24;
  text-shadow: 0 0 8px rgba(251, 191, 36, 0.3);
}

.avg-rating {
  font-size: 14px;
  color: #64748b;
  margin-left: 8px;
  background: #f1f5f9;
  padding: 4px 8px;
  border-radius: 6px;
}

.product-stock {
  font-size: 14px;
  font-weight: 600;
  padding: 6px 12px;
  border-radius: 20px;
  display: flex;
  align-items: center;
  gap: 4px;
}

.product-stock:not(.out-of-stock) {
  color: #059669;
  background: #d1fae5;
}

.product-stock.out-of-stock {
  color: #dc2626;
  background: #fee2e2;
}

.product-price {
  display: flex;
  align-items: center;
  gap: 15px;
  margin-bottom: 25px;
  padding: 15px 20px;
  background: #fff;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  flex-wrap: wrap;
}

.current-price {
  font-size: 32px;
  font-weight: 800;
  color: #dc2626;
  text-shadow: 0 2px 4px rgba(220, 38, 38, 0.1);
}

.old-price {
  font-size: 20px;
  color: #9ca3af;
  text-decoration: line-through;
  text-decoration-color: #ef4444;
  text-decoration-thickness: 2px;
}

.discount-badge {
  background: linear-gradient(135deg, #ef4444, #dc2626);
  color: white;
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 14px;
  font-weight: 600;
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.05); }
}

.product-description {
  margin-bottom: 25px;
  padding: 20px;
  background: #fff;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
}

.product-description h3 {
  font-size: 18px;
  font-weight: 600;
  color: #1e293b;
  margin-bottom: 12px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.product-description h3::before {
  content: '📝';
  font-size: 16px;
}

.product-description p {
  font-size: 14px;
  color: #64748b;
  line-height: 1.7;
  margin: 0;
}

.product-options {
  margin-bottom: 25px;
}

.totalStock-selection {
  margin-bottom: 20px;
  padding: 12px;
  background: #f8fafc;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
}

.option-label {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  color: #374151;
}

.option-label i {
  color: #ff7900;
  width: 16px;
}

.option-title {
  font-size: 16px;
  font-weight: 600;
  margin-bottom: 12px;
  color: #1e293b;
  display: flex;
  align-items: center;
  gap: 8px;
}

.option-title i {
  color: #ff7900;
  width: 18px;
}

.size-selection,
.quantity-selection {
  margin-bottom: 20px;
  padding: 16px;
  background: #fff;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
}

.size-options {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.size-option {
  padding: 10px 14px;
  border: 2px solid #e2e8f0;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s ease;
  background: white;
  display: flex;
  align-items: center;
  justify-content: center;
  min-width: 50px;
}

.size-option:hover:not(:disabled) {
  border-color: #ff7900;
  background: rgba(255, 121, 0, 0.1);
  transform: translateY(-1px);
}

.size-option.active {
  background: #ff7900;
  color: white;
  border-color: #ff7900;
  box-shadow: 0 4px 12px rgba(255, 121, 0, 0.3);
}

.size-option:disabled {
  background: #f3f4f6;
  color: #9ca3af;
  cursor: not-allowed;
  border-color: #e5e7eb;
}

.quantity-input {
  display: flex;
  align-items: center;
  gap: 12px;
  width: fit-content;
}

.quantity-btn {
  width: 40px;
  height: 40px;
  background: #f8fafc;
  border: 2px solid #e2e8f0;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 16px;
  cursor: pointer;
  transition: all 0.2s ease;
  color: #374151;
}

.quantity-btn:hover:not(:disabled) {
  background: #ff7900;
  color: white;
  border-color: #ff7900;
  transform: scale(1.1);
}

.quantity-btn:disabled {
  background: #f1f5f9;
  color: #9ca3af;
  cursor: not-allowed;
  border-color: #e5e7eb;
}

.quantity-input input {
  width: 80px;
  padding: 10px 12px;
  border: 2px solid #e2e8f0;
  border-radius: 8px;
  text-align: center;
  font-size: 16px;
  font-weight: 600;
  color: #1e293b;
  background: white;
}

.action-buttons {
  display: flex;
  gap: 15px;
}

.add-to-cart,
.buy-now {
  flex: 1;
  padding: 14px 20px;
  border: none;
  border-radius: 10px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  position: relative;
  overflow: hidden;
}

.add-to-cart {
  background: linear-gradient(135deg, #f59e0b, #d97706);
  color: white;
  box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);
}

.add-to-cart:hover:not(:disabled) {
  background: linear-gradient(135deg, #d97706, #b45309);
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(245, 158, 11, 0.4);
}

.buy-now {
  background: linear-gradient(135deg, #ef4444, #dc2626);
  color: white;
  box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
}

.buy-now:hover:not(:disabled) {
  background: linear-gradient(135deg, #dc2626, #b91c1c);
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(239, 68, 68, 0.4);
}

.add-to-cart:disabled,
.buy-now:disabled {
  background: #e5e7eb;
  color: #9ca3af;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

/* Enhanced Comments Section */
.comments-section {
  margin-top: 30px;
  padding: 20px;
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
  border: 1px solid #f1f5f9;
}

.comments-title {
  font-size: 20px;
  font-weight: 600;
  margin-bottom: 20px;
  color: #1e293b;
  display: flex;
  align-items: center;
  gap: 8px;
}

.comments-title::before {
  content: '';
  width: 3px;
  height: 20px;
  background: linear-gradient(135deg, #ff7900, #e66800);
  border-radius: 2px;
}

/* Login Prompt */
.login-prompt {
  text-align: center;
  padding: 20px;
  background: #f8fafc;
  border-radius: 8px;
  border: 2px dashed #cbd5e1;
  margin-bottom: 20px;
}

.login-prompt p {
  font-size: 14px;
  color: #64748b;
  margin: 0;
}

.login-prompt a {
  color: #ff7900;
  text-decoration: none;
  font-weight: 600;
  transition: all 0.2s ease;
}

.login-prompt a:hover {
  color: #e66800;
  text-decoration: underline;
}

/* Enhanced Comment Form */
.comment-form {
  background: #f8fafc;
  padding: 20px;
  border-radius: 12px;
  border: 1px solid #e2e8f0;
  margin-bottom: 25px;
  transition: all 0.3s ease;
}

.comment-form:focus-within {
  border-color: #ff7900;
  box-shadow: 0 0 0 3px rgba(255, 121, 0, 0.1);
}

.comment-form .form-group {
  margin-bottom: 15px;
}

.comment-form label {
  font-size: 14px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 8px;
  display: block;
}

.comment-form textarea {
  width: 100%;
  padding: 12px 16px;
  border: 2px solid #e2e8f0;
  border-radius: 8px;
  font-size: 14px;
  color: #374151;
  transition: all 0.2s ease;
  resize: vertical;
  min-height: 80px;
  font-family: inherit;
  box-sizing: border-box;
}

.comment-form textarea:focus {
  border-color: #ff7900;
  outline: none;
  box-shadow: 0 0 0 3px rgba(255, 121, 0, 0.1);
}

.comment-form textarea:disabled {
  background-color: #f9fafb;
  cursor: not-allowed;
  opacity: 0.7;
}

.comment-form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}

.comment-form .btn {
  padding: 10px 20px;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
  border: none;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.btn-primary {
  background: linear-gradient(135deg, #ff7900, #e66800);
  color: white;
}

.btn-primary:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(255, 121, 0, 0.3);
}

.btn-primary:disabled {
  background: #9ca3af;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

/* Enhanced Comment List */
.comment-list {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.comment-item {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  overflow: hidden;
  transition: all 0.2s ease;
}

.comment-item:hover {
  border-color: #cbd5e1;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.comment-content {
  padding: 20px;
}

.comment-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
}

.comment-author-info {
  display: flex;
  align-items: center;
  gap: 12px;
}

.comment-author {
  font-size: 14px;
  font-weight: 600;
  color: #1e293b;
  display: flex;
  align-items: center;
  gap: 8px;
}

.comment-author::before {
  content: '👤';
  font-size: 16px;
}

.comment-date {
  font-size: 12px;
  color: #64748b;
  background: #f1f5f9;
  padding: 4px 8px;
  border-radius: 4px;
}

.comment-text {
  font-size: 14px;
  color: #374151;
  line-height: 1.6;
  margin-bottom: 15px;
  word-wrap: break-word;
}

/* Comment Actions */
.comment-actions {
  display: flex;
  gap: 12px;
  padding-top: 12px;
  border-top: 1px solid #f1f5f9;
}

.reply-btn {
  background: none;
  border: none;
  color: #6b7280;
  font-size: 13px;
  cursor: pointer;
  padding: 6px 12px;
  border-radius: 6px;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  gap: 6px;
}

.reply-btn:hover {
  background: #f3f4f6;
  color: #374151;
}

.reply-btn.active {
  background: rgba(255, 121, 0, 0.1);
  color: #e66800;
}

/* Enhanced Replies Section */
.replies-container {
  background: #f8fafc;
  border-top: 1px solid #e2e8f0;
}

.reply-item {
  padding: 16px 20px;
  border-bottom: 1px solid #e2e8f0;
  position: relative;
}

.reply-item:last-child {
  border-bottom: none;
}

.reply-item::before {
  content: '';
  position: absolute;
  left: 20px;
  top: 0;
  bottom: 0;
  width: 2px;
  background: #e2e8f0;
}

.reply-to {
  font-weight: 600;
  color: #ff7900;
  margin-right: 8px;
}

/* Admin Replies Section - Enhanced & Modern */
.admin-replies-container {
  background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
  border: 2px solid #f59e0b;
  border-radius: 12px;
  margin: 12px 0;
  position: relative;
  overflow: hidden;
  box-shadow: 0 4px 20px rgba(245, 158, 11, 0.15);
}

.admin-replies-container::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: linear-gradient(90deg, #f59e0b, #d97706, #b45309);
  animation: shimmer 2s infinite;
}

@keyframes shimmer {
  0% { background-position: -200px 0; }
  100% { background-position: calc(200px + 100%) 0; }
}

.admin-reply-item {
  padding: 20px 24px;
  border-bottom: 1px solid rgba(245, 158, 11, 0.2);
  position: relative;
  background: rgba(255, 255, 255, 0.7);
  backdrop-filter: blur(10px);
  transition: all 0.3s ease;
}

.admin-reply-item:hover {
  background: rgba(255, 255, 255, 0.9);
  transform: translateX(4px);
}

.admin-reply-item:last-child {
  border-bottom: none;
}

.admin-reply-item::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 4px;
  background: linear-gradient(180deg, #f59e0b, #d97706);
  border-radius: 0 2px 2px 0;
}

.admin-reply-item::after {
  content: '👑';
  position: absolute;
  top: 16px;
  right: 20px;
  font-size: 16px;
  opacity: 0.6;
  animation: crownGlow 3s ease-in-out infinite;
}

@keyframes crownGlow {
  0%, 100% { opacity: 0.6; transform: scale(1); }
  50% { opacity: 1; transform: scale(1.1); }
}

.admin-author {
  color: #d97706 !important;
  font-weight: 800 !important;
  font-size: 15px !important;
  display: flex !important;
  align-items: center !important;
  gap: 8px !important;
  text-shadow: 0 1px 2px rgba(217, 119, 6, 0.1);
  background: linear-gradient(135deg, #fef3c7, #fde68a);
  padding: 6px 12px;
  border-radius: 20px;
  border: 1px solid rgba(245, 158, 11, 0.3);
  box-shadow: 0 2px 8px rgba(245, 158, 11, 0.2);
  position: relative;
  transition: all 0.3s ease;
}

.admin-author i {
  color: #d97706 !important;
  font-size: 14px !important;
  animation: pulse 2s infinite;
}

.admin-author::before {
  /* content: '🛡️' !important; */
  font-size: 14px !important;
}

.admin-reply-text {
  background: white !important;
  border: 2px solid #f59e0b !important;
  border-radius: 8px !important;
  color: #1e293b !important;
  font-weight: 500 !important;
  padding: 12px 16px !important;
  margin-top: 8px !important;
  position: relative !important;
  box-shadow: 0 2px 8px rgba(245, 158, 11, 0.1) !important;
  line-height: 1.6 !important;
}

.admin-reply-text::before {
  content: '"';
  position: absolute;
  top: -8px;
  left: 12px;
  font-size: 24px;
  color: #f59e0b;
  background: white;
  padding: 0 4px;
  font-weight: bold;
}



/* Additional Admin Reply Enhancements */
.admin-replies-container .comment-date {
  background: linear-gradient(135deg, #fef3c7, #fde68a) !important;
  color: #d97706 !important;
  font-weight: 600 !important;
  border: 1px solid rgba(245, 158, 11, 0.3) !important;
  padding: 6px 10px !important;
  border-radius: 12px !important;
  font-size: 11px !important;
}

/* Admin Badge Animation */
.admin-author::after {
  content: 'ADMIN';
  position: absolute;
  top: -8px;
  right: -8px;
  background: linear-gradient(135deg, #dc2626, #b91c1c);
  color: white;
  font-size: 8px;
  font-weight: 900;
  padding: 2px 6px;
  border-radius: 8px;
  letter-spacing: 0.5px;
  animation: adminBadgePulse 2s ease-in-out infinite;
  box-shadow: 0 2px 4px rgba(220, 38, 38, 0.3);
}

@keyframes adminBadgePulse {
  0%, 100% { 
    transform: scale(1); 
    opacity: 1;
  }
  50% { 
    transform: scale(1.1); 
    opacity: 0.8;
  }
}

/* Enhanced hover effects for admin replies */
.admin-reply-item:hover .admin-author {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
}

.admin-reply-item:hover .admin-reply-text {
  border-color: #d97706 !important;
  box-shadow: 0 4px 16px rgba(245, 158, 11, 0.2) !important;
  transform: translateY(-1px);
}

/* Responsive adjustments for admin replies */
@media (max-width: 768px) {
  .admin-replies-container {
    margin: 8px 0;
    border-radius: 8px;
  }
  
  .admin-reply-item {
    padding: 16px 18px;
  }
  
  .admin-author {
    font-size: 14px !important;
    padding: 4px 10px;
  }
  
  .admin-reply-text {
    padding: 10px 12px !important;
    font-size: 13px !important;
  }
  
  .admin-author::after {
    font-size: 7px;
    padding: 1px 4px;
  }
}

/* Special effects for admin replies */
.admin-replies-container {
  animation: adminContainerGlow 4s ease-in-out infinite;
}

@keyframes adminContainerGlow {
  0%, 100% { 
    box-shadow: 0 4px 20px rgba(245, 158, 11, 0.15);
  }
  50% { 
    box-shadow: 0 8px 30px rgba(245, 158, 11, 0.25);
  }
}

/* Admin reply entrance animation */
.admin-reply-item {
  animation: adminReplyEntrance 0.6s ease-out;
}

@keyframes adminReplyEntrance {
  from {
    opacity: 0;
    transform: translateX(-20px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

/* Enhanced admin text styling */
.admin-reply-text {
  position: relative;
  overflow: hidden;
}

.admin-reply-text::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 2px;
  background: linear-gradient(90deg, #f59e0b, #d97706, #b45309);
  animation: textShimmer 3s ease-in-out infinite;
  z-index: 1;
}

.admin-reply-text::after {
  content: '"';
  position: absolute;
  bottom: -8px;
  right: 12px;
  font-size: 24px;
  color: #f59e0b;
  background: white;
  padding: 0 4px;
  font-weight: bold;
  z-index: 2;
}

@keyframes textShimmer {
  0%, 100% { transform: translateX(-100%); }
  50% { transform: translateX(100%); }
}

/* Final admin reply enhancements */
.admin-replies-container {
  position: relative;
}

.admin-replies-container::after {
  content: '💬';
  position: absolute;
  bottom: 8px;
  right: 12px;
  font-size: 14px;
  opacity: 0.3;
  animation: adminIconFloat 4s ease-in-out infinite;
}

@keyframes adminIconFloat {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-5px); }
}

/* Admin reply loading state */
.admin-reply-item.loading {
  opacity: 0.7;
  pointer-events: none;
}

.admin-reply-item.loading::before {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  width: 20px;
  height: 20px;
  margin: -10px 0 0 -10px;
  border: 2px solid #f59e0b;
  border-top: 2px solid transparent;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* Enhanced Reply Form */
.reply-form {
  padding: 16px 20px;
  background: #f8fafc;
  border-top: 1px solid #e2e8f0;
}

.reply-input {
  width: 100%;
  padding: 10px 14px;
  border: 2px solid #e2e8f0;
  border-radius: 8px;
  font-size: 13px;
  color: #374151;
  resize: vertical;
  min-height: 60px;
  font-family: inherit;
  box-sizing: border-box;
  transition: all 0.2s ease;
}

.reply-input:focus {
  border-color: #ff7900;
  outline: none;
  box-shadow: 0 0 0 3px rgba(255, 121, 0, 0.1);
}

.reply-form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 12px;
}

.btn-reply {
  background: #10b981;
  color: white;
  border: none;
  padding: 8px 16px;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-reply:hover:not(:disabled) {
  background: #059669;
  transform: translateY(-1px);
}

.btn-reply:disabled {
  background: #9ca3af;
  cursor: not-allowed;
  transform: none;
}

.btn-cancel {
  background: #6b7280;
  color: white;
  border: none;
  padding: 8px 16px;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-cancel:hover {
  background: #4b5563;
  transform: translateY(-1px);
}

/* Empty Comments State */
.empty-comments {
  text-align: center;
  padding: 2rem 1rem;
  background: #f8f9fa;
  border-radius: 8px;
  margin: 1rem 0;
}

.empty-comments-icon {
  margin-bottom: 0.75rem;
}

.empty-comments-icon i {
  font-size: 2rem;
  color: #dee2e6;
}

.empty-comments p {
  color: #6c757d;
  font-size: 0.9rem;
  margin: 0;
  font-weight: 400;
}

/* Compact version */
.empty-comments.compact {
  padding: 1rem;
  background: transparent;
  border: 1px dashed #dee2e6;
  border-radius: 6px;
}

.empty-comments.compact .empty-comments-icon {
  margin-bottom: 0.5rem;
}

.empty-comments.compact .empty-comments-icon i {
  font-size: 1.5rem;
}

.empty-comments.compact p {
  font-size: 0.85rem;
}

/* Enhanced Toast Notification */
.toast-container {
  position: fixed;
  top: 20px;
  right: 20px;
  z-index: 1000;
  animation: slideInRight 0.3s ease;
}

@keyframes slideInRight {
  from {
    transform: translateX(100%);
    opacity: 0;
  }
  to {
    transform: translateX(0);
    opacity: 1;
  }
}

.toast {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px 20px;
  background: white;
  border-radius: 8px;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
  border-left: 4px solid;
  min-width: 320px;
  max-width: 400px;
}

.toast--success {
  border-left-color: #10b981;
}

.toast--error {
  border-left-color: #ef4444;
}

.toast__icon {
  font-size: 20px;
  flex-shrink: 0;
}

.toast--success .toast__icon {
  color: #10b981;
}

.toast--error .toast__icon {
  color: #ef4444;
}

.toast__body {
  flex: 1;
}

.toast__title {
  font-size: 14px;
  font-weight: 600;
  margin: 0 0 4px 0;
  color: #1f2937;
}

.toast__msg {
  font-size: 13px;
  color: #6b7280;
  margin: 0;
}

.toast__close {
  cursor: pointer;
  color: #9ca3af;
  font-size: 16px;
  padding: 4px;
  border-radius: 4px;
  transition: all 0.2s ease;
}

.toast__close:hover {
  background: #f3f4f6;
  color: #6b7280;
}

/* Related Products Section - Enhanced */
.related-products {
  margin-top: 30px;
}

.related-products-title {
  font-size: 22px;
  font-weight: 700;
  margin-bottom: 25px;
  color: #1e293b;
  display: flex;
  align-items: center;
  gap: 10px;
}

.related-products-title::before {
  content: '🔗';
  font-size: 20px;
}

.related-products-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 18px;
  overflow-x: auto;
  padding-bottom: 10px;
}

.product-card {
  background: #fff;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
  transition: all 0.3s ease;
  min-width: 0;
  border: 1px solid #f1f5f9;
  position: relative;
}

.product-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
  border-color: #e2e8f0;
}

.card-banner {
  position: relative;
  height: 200px;
  overflow: hidden;
  background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
}

.product-card .product-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: all 0.4s ease;
}

.product-card:hover .product-img {
  transform: scale(1.1);
}

.card-badges {
  position: absolute;
  top: 10px;
  left: 10px;
  display: flex;
  flex-direction: column;
  gap: 6px;
  z-index: 3;
}

.card-badge {
  padding: 4px 10px;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.sale-badge {
  background: linear-gradient(135deg, #ef4444, #dc2626);
  color: white;
  box-shadow: 0 2px 8px rgba(239, 68, 68, 0.3);
}

.discount-percent {
  background: linear-gradient(135deg, #f59e0b, #d97706);
  color: white;
  padding: 4px 8px;
  border-radius: 10px;
  font-size: 10px;
  font-weight: 700;
  animation: pulse 2s infinite;
}

.card-overlay {
  position: absolute;
  top: 0;
  right: 0;
  bottom: 0;
  left: 0;
  background: rgba(0, 0, 0, 0.1);
  opacity: 0;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.product-card:hover .card-overlay {
  opacity: 1;
}

.card-action-list {
  position: absolute;
  top: 10px;
  right: 10px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  opacity: 0;
  transition: all 0.3s ease;
  z-index: 4;
}

.product-card:hover .card-action-list {
  opacity: 1;
  transform: translateX(-5px);
}

.card-action-item {
  position: relative;
}

.card-action-btn {
  width: 36px;
  height: 36px;
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(10px);
  border: none;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #374151;
  font-size: 14px;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.card-action-btn:hover {
  background: #ff7900;
  color: white;
  transform: scale(1.15);
  box-shadow: 0 4px 15px rgba(255, 121, 0, 0.4);
}

.card-action-btn.in-wishlist {
  background: #ff7900;
  color: white;
}

.card-action-btn.in-wishlist:hover {
  background: #e66800;
}

.card-action-tooltip {
  position: absolute;
  top: 50%;
  right: calc(100% + 10px);
  transform: translateY(-50%);
  background: rgba(0, 0, 0, 0.9);
  color: white;
  padding: 6px 10px;
  border-radius: 6px;
  font-size: 11px;
  white-space: nowrap;
  opacity: 0;
  transition: all 0.3s ease;
  pointer-events: none;
  z-index: 10;
  font-weight: 500;
}

.card-action-btn:hover + .card-action-tooltip {
  opacity: 1;
  transform: translateY(-50%) translateX(-5px);
}

.card-content {
  padding: 16px;
  background: #fff;
}

.card-category {
  font-size: 10px;
  color: #ff7900;
  text-transform: uppercase;
  margin-bottom: 8px;
  font-weight: 600;
  letter-spacing: 0.8px;
  background: rgba(255, 121, 0, 0.1);
  padding: 3px 8px;
  border-radius: 10px;
  display: inline-block;
}

.card-title {
  font-size: 14px;
  font-weight: 600;
  color: #1e293b;
  margin-bottom: 10px;
  line-height: 1.4;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  min-height: 38px;
  cursor: pointer;
  transition: color 0.2s ease;
}

.card-title:hover {
  color: #ff7900;
}

.card-rating {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}

.rating-stars {
  display: flex;
  gap: 2px;
}

.star-small {
  font-size: 12px;
  color: #d1d5db;
}

.star-small.filled {
  color: #fbbf24;
}

.rating-count {
  font-size: 10px;
  color: #64748b;
  background: #f1f5f9;
  padding: 2px 6px;
  border-radius: 8px;
}

.card-price {
  margin-bottom: 12px;
}

.price-row {
  display: flex;
  align-items: center;
  gap: 8px;
  justify-content: flex-start;
  flex-wrap: wrap;
}

.card-price .current-price {
  font-size: 16px;
  font-weight: 700;
  color: #dc2626;
}

.card-price .old-price {
  font-size: 12px;
  color: #9ca3af;
  text-decoration: line-through;
  text-decoration-color: #ef4444;
  text-decoration-thickness: 1px;
}

.quick-buy-btn {
  width: 100%;
  background: linear-gradient(135deg, #10b981, #059669);
  color: white;
  border: none;
  padding: 8px 12px;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
}

.quick-buy-btn:hover {
  background: linear-gradient(135deg, #059669, #047857);
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

/* Responsive Design */
@media (max-width: 767px) {
  .related-products-grid {
    grid-template-columns: repeat(4, minmax(220px, 1fr));
    gap: 12px;
  }

  .card-banner {
    height: 160px;
  }

  .card-content {
    padding: 12px;
  }
  
  .card-title {
    font-size: 13px;
    min-height: 34px;
  }
  
  .card-price .current-price {
    font-size: 14px;
  }
  
  .card-price .old-price {
    font-size: 11px;
  }
  
  .quick-buy-btn {
    font-size: 11px;
    padding: 6px 10px;
  }

  .main-image {
    height: 300px;
  }

  .product-title {
    font-size: 24px;
  }

  .current-price {
    font-size: 28px;
  }
}

@media (min-width: 768px) {
  .product-detail-container {
    grid-template-columns: 1fr 1fr;
  }

  .comment-form-actions,
  .reply-form-actions {
    justify-content: flex-start;
  }

  .toast-container {
    top: 24px;
    right: 24px;
  }

  .comments-section {
    padding: 25px;
  }
  
  .card-banner {
    height: 200px;
  }
  
  .card-content {
    padding: 14px;
  }
  
  .card-title {
    font-size: 14px;
  }
  
  .card-price .current-price {
    font-size: 15px;
  }
}

@media (min-width: 992px) {
  .comments-section {
    padding: 30px;
  }
  
  .card-banner {
    height: 220px;
  }
  
  .card-content {
    padding: 16px;
  }
  
  .card-title {
    font-size: 15px;
  }
  
  .card-price .current-price {
    font-size: 16px;
  }
}

@media (min-width: 1200px) {
  .container {
    max-width: 1280px;
  }

  .main-image {
    height: 500px;
  }

  .variant {
    width: 100px;
    height: 100px;
  }

  .card-banner {
    height: 250px;
  }
}
</style>