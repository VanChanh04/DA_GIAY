<template>
  <section class="cart-section">
    <div class="container">
      <h2 class="cart-title">Giỏ Hàng</h2>
      
      <!-- Loading state -->
      <div v-if="isLoading" class="loading-state">
        <p>Đang tải giỏ hàng...</p>
      </div>

      <!-- Empty cart state -->
      <div v-else-if="dataCarts.length === 0" class="empty-cart">
        <p>Giỏ hàng của bạn đang trống</p>
        <router-link to="/products" class="continue-shopping">Tiếp tục mua sắm</router-link>
      </div>

      <!-- Cart content -->
      <div v-else class="cart-container">
        <div class="cart-table">
          <table>
            <thead>
              <tr>
                <th class="col-stt">STT</th>
                <th class="col-image">Hình ảnh</th>
                <th class="col-name">Tên SP</th>
                <th class="col-price">Giá tiền</th>
                <th class="col-quantity">Số lượng</th>
                <th class="col-total">Tổng</th>
                <th class="col-remove">Xóa</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(cart_item, index) in dataCarts" :key="`cart-${cart_item.id}-${cart_item.variant_id}`">
                <td class="col-stt">{{ index + 1 }}</td>
                <td class="col-image">
                  <div class="cart-item">
                    <div class="cart-item-img"
                      v-if="cart_item.product && cart_item.product.images && cart_item.product.images.length > 0">
                      <img :src="'/src/assets/images/' + cart_item.product.images[0].url" 
                           :alt="cart_item.product.product_name" />
                    </div>
                  </div>
                </td>
                <td class="col-name">
                  <div class="cart-item-info">
                    <span class="cart-item-title">
                      {{ cart_item.product.product_name }}
                    </span>
                    <span class="cart-item-size">Kích thước: {{ cart_item.size }}</span>
                    <span class="cart-item-stock">Còn lại: {{ cart_item.stock_quantity }}</span>
                  </div>
                </td>
                <td class="col-price cart-item-price">
                  {{ new Intl.NumberFormat('vi-VN').format(cart_item.price) }}₫
                </td>
                <td class="col-quantity">
                  <div class="quantity-input">
                    <button 
                      @click="decreaseQuantity(cart_item)" 
                      class="quantity-btn"
                      :disabled="cart_item.quantity <= 1 || isUpdatingQuantity"
                    >-</button>
                    <input  
                      v-model.number="cart_item.quantity" 
                      @input="handleQuantityInput(cart_item, $event)"
                      type="number" 
                      min="1" 
                      :max="cart_item.stock_quantity"
                      :disabled="isUpdatingQuantity"
                    >
                    <button 
                      @click="increaseQuantity(cart_item)" 
                      class="quantity-btn"
                      :disabled="cart_item.quantity >= cart_item.stock_quantity || isUpdatingQuantity"
                    >+</button>
                  </div>
                </td>
                <td class="col-total cart-item-price">
                  {{ new Intl.NumberFormat('vi-VN').format(cart_item.quantity * cart_item.price) }}₫
                </td>
                <td class="col-remove">
                  <button @click="deleteItemCart(cart_item)" class="remove-btn">Xóa</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        
        <div class="cart-summary">
          <h3 class="summary-title">Tóm tắt đơn hàng</h3>
          
          <div class="summary-item">
            <span>Tạm tính</span>
            <span>{{ new Intl.NumberFormat('vi-VN').format(totalPrice) }}₫</span>
          </div>

          <!-- Applied Voucher Info -->
          <div v-if="appliedVoucher" class="voucher-applied">
            <div class="summary-item voucher-info">
              <span>Voucher áp dụng: {{ appliedVoucher.code }}</span>
              <button @click="removeVoucher" class="remove-voucher-btn">Gỡ</button>
            </div>
            <div class="summary-item">
              <span>Giảm giá</span>
              <span class="discount-amount">-{{ new Intl.NumberFormat('vi-VN').format(discountAmount) }}₫</span>
            </div>
          </div>

          <!-- Best Discount Preview (when no voucher applied) -->
          <div v-else-if="bestDiscount > 0" class="summary-item">
            <span>Tiết kiệm tối đa với voucher</span>
            <span class="potential-discount">-{{ new Intl.NumberFormat('vi-VN').format(bestDiscount) }}₫</span>
          </div>

          <div class="summary-item">
            <span>Phí vận chuyển</span>
            <span>{{ new Intl.NumberFormat('vi-VN').format(shipping) }}₫</span>
          </div>

          <div class="summary-item summary-total">
            <span>Tổng cộng</span>
            <span>{{ new Intl.NumberFormat('vi-VN').format(finalTotal) }}₫</span>
          </div>

          <!-- Voucher section -->
          <!-- <div class="voucher-section">
            <router-link to="/vouchers" class="voucher-link">
              <i class="fas fa-ticket-alt"></i>
              {{ appliedVoucher ? 'Thay đổi voucher' : 'Chọn voucher' }}
            </router-link>
          </div> -->

          <div @click="toPay" class="checkout-btn" :disabled="isLoading">
            {{ isLoading ? 'Đang xử lý...' : 'Thanh toán' }}
          </div>
          
          <router-link to="/products" class="continue-shopping">Tiếp tục mua sắm</router-link>
        </div>
      </div>
    </div>
    
    <!-- Toast Messages -->
    <div id="toast" v-if="toastMessage" v-html="toastContent"></div>
  </section>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, nextTick } from 'vue';
import axios from 'axios';
import { useRoute, useRouter } from 'vue-router';

const dataCarts = ref([]);
const userLogin = JSON.parse(localStorage.getItem('user'));
const shipping = ref(20000);
const dataVouchers = ref([]);
const appliedVoucher = ref(null);
const discountAmount = ref(0);
const toastMessage = ref(false);
const toastContent = ref("");
const router = useRouter();
const isLoading = ref(false);
const isUpdatingQuantity = ref(false);

// Debounce function để tránh gọi API liên tục
const debounce = (func, wait) => {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
};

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
  
  // Auto hide toast after 3 seconds
  setTimeout(() => {
    toastMessage.value = false;
  }, 3000);
}

const getCarts = async () => {
  try {
    isLoading.value = true;
    const response = await axios.get('http://localhost:8000/api/getCarts', {
      params: {
        user_id: userLogin.id,
      }
    });

    dataCarts.value = response.data.data;
    console.log('Dữ liệu giỏ hàng:', dataCarts.value);
    
    // Kiểm tra voucher đã áp dụng
    await checkAppliedVoucher();
  } catch (error) {
    console.error('Lỗi khi lấy giỏ hàng:', error);
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Không thể lấy dữ liệu giỏ hàng');
  } finally {
    isLoading.value = false;
  }
}

const getVouchers = async () => {
  try {
    const response = await axios.get('http://localhost:8000/api/getVouchers');
    
    dataVouchers.value = response.data.datavouchers || [];
    console.log('Danh sách vouchers:', dataVouchers.value);
  } catch (error) {
    console.error('Lỗi khi lấy vouchers:', error);
    dataVouchers.value = [];
  }
}

const checkAppliedVoucher = async () => {
  try {
    const response = await axios.get('http://localhost:8000/api/getVoucherById', {
      params: {
        user_id: userLogin.id
      }
    });
    
    if (response.data.data) {
      appliedVoucher.value = response.data.data;
      calculateDiscountAmount();
    } else {
      appliedVoucher.value = null;
      discountAmount.value = 0;
    }
  } catch (error) {
    console.error('Lỗi khi kiểm tra voucher:', error);
    appliedVoucher.value = null;
    discountAmount.value = 0;
  }
}

const calculateDiscountAmount = () => {
  if (!appliedVoucher.value) {
    discountAmount.value = 0;
    return;
  }

  let discount = 0;
  const voucher = appliedVoucher.value;
  const orderAmount = totalPrice.value;

  if (orderAmount >= (voucher.min_order_amount || 0)) {
    if (voucher.discount_type === '1' || voucher.discount_type === 1) {
      // Giảm giá cố định
      discount = Math.min(voucher.discount_value, voucher.max_discount_amount || voucher.discount_value);
    } else if (voucher.discount_type === '2' || voucher.discount_type === 2) {
      // Giảm giá theo phần trăm
      discount = Math.min(
        (orderAmount * voucher.discount_value) / 100, 
        voucher.max_discount_amount || orderAmount
      );
    } else if (voucher.discount_type === '3' || voucher.discount_type === 3) {
      // Miễn phí ship
      discount = Math.min(voucher.discount_value || shipping.value, shipping.value);
    }
  }

  discountAmount.value = discount;
}

const totalPrice = computed(() => {
  return dataCarts.value.reduce((total, item) => {
    return total + (item.price * item.quantity);
  }, 0);
});

const finalTotal = computed(() => {
  return Math.max(0, totalPrice.value + shipping.value - discountAmount.value);
});

const updateQuantityAPI = async (item, newQuantity) => {
  try {
    const response = await axios.put('http://localhost:8000/api/updateQuantityInCart', {
      user_id: userLogin.id,
      cart_id: item.id,
      variant_id: item.variant_id,
      quantity: newQuantity,
    });

    console.log('Cập nhật số lượng thành công:', response.data);
    
    // Recalculate discount if voucher applied
    if (appliedVoucher.value) {
      calculateDiscountAmount();
    }
  } catch (error) {
    console.error('Lỗi cập nhật số lượng:', error);
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Không thể cập nhật số lượng');
    // Rollback quantity
    await getCarts();
  }
};

// Debounced version of updateQuantityAPI
const debouncedUpdateQuantity = debounce(updateQuantityAPI, 800);

const decreaseQuantity = async (item) => {
  if (item.quantity > 1 && !isUpdatingQuantity.value) {
    isUpdatingQuantity.value = true;
    const newQuantity = item.quantity - 1;
    item.quantity = newQuantity;
    
    await nextTick();
    debouncedUpdateQuantity(item, newQuantity);
    
    setTimeout(() => {
      isUpdatingQuantity.value = false;
    }, 500);
  }
}

const increaseQuantity = async (item) => {
  if (item.quantity < item.stock_quantity && !isUpdatingQuantity.value) {
    isUpdatingQuantity.value = true;
    const newQuantity = item.quantity + 1;
    item.quantity = newQuantity;
    
    await nextTick();
    debouncedUpdateQuantity(item, newQuantity);
    
    setTimeout(() => {
      isUpdatingQuantity.value = false;
    }, 500);
  }
}

// Handle manual input change
const handleQuantityInput = async (item, event) => {
  const newQuantity = parseInt(event.target.value) || 1;
  
  // Validate quantity
  if (newQuantity < 1) {
    item.quantity = 1;
    event.target.value = 1;
    return;
  }
  
  if (newQuantity > item.stock_quantity) {
    item.quantity = item.stock_quantity;
    event.target.value = item.stock_quantity;
    showToast('warning', 'fas fa-exclamation-triangle', 'Cảnh báo', 
             `Số lượng tối đa là ${item.stock_quantity}`);
    return;
  }
  
  if (newQuantity !== item.quantity) {
    item.quantity = newQuantity;
    debouncedUpdateQuantity(item, newQuantity);
  }
}

const deleteItemCart = async (cartItem) => {
  try {
    const response = await axios.delete(
      `http://localhost:8000/api/deleteItemCart/${cartItem.id}/${cartItem.variant_id}`
    );
    
    console.log('Xóa item giỏ hàng:', response.data);
    showToast('success', 'fa-solid fa-check-circle', 'Thành công', response.data.message);
    await getCarts(); // Reload cart data
  } catch (error) {
    console.error('Lỗi xóa item:', error);
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Không thể xóa sản phẩm');
  }
}

// Validate voucher (sử dụng logic local)
const validateVoucherLocal = (voucher, orderAmount) => {
  if (!voucher || !voucher.is_usable) {
    return { valid: false, message: 'Voucher không khả dụng' };
  }
  
  if (orderAmount < (voucher.min_order_amount || 0)) {
    return { 
      valid: false, 
      message: `Đơn hàng tối thiểu ${new Intl.NumberFormat('vi-VN').format(voucher.min_order_amount)}₫` 
    };
  }
  
  // Kiểm tra thời gian
  const now = new Date();
  const startDate = new Date(voucher.start_date);
  const endDate = new Date(voucher.end_date);
  
  if (now < startDate) {
    return { valid: false, message: 'Voucher chưa có hiệu lực' };
  }
  
  if (now > endDate) {
    return { valid: false, message: 'Voucher đã hết hạn' };
  }
  
  if (voucher.quantity <= 0) {
    return { valid: false, message: 'Voucher đã hết lượt sử dụng' };
  }
  
  return { valid: true, message: 'Voucher hợp lệ' };
}

// Apply voucher
const applyVoucherToCart = async (voucherCode) => {
  try {
    const voucher = dataVouchers.value.find(v => 
      v.code.toLowerCase() === voucherCode.toLowerCase()
    );
    
    if (!voucher) {
      showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Không tìm thấy voucher');
      return false;
    }
    
    const validation = validateVoucherLocal(voucher, totalPrice.value);
    
    if (!validation.valid) {
      showToast('error', 'fas fa-exclamation-circle', 'Lỗi', validation.message);
      return false;
    }
    
    // Sử dụng API hiện có để apply voucher
    const response = await axios.post('http://localhost:8000/api/addVoucher', {
      user_id: userLogin.id,
      couponCode: voucherCode
    });
    
    appliedVoucher.value = voucher;
    calculateDiscountAmount();
    showToast('success', 'fa-solid fa-check-circle', 'Thành công', 'Áp dụng voucher thành công!');
    return true;
    
  } catch (error) {
    console.error('Lỗi áp dụng voucher:', error);
    if (error.response?.data?.message) {
      showToast('error', 'fas fa-exclamation-circle', 'Lỗi', error.response.data.message);
    } else {
      showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Không thể áp dụng voucher');
    }
    return false;
  }
}

const removeVoucher = async () => {
  try {
    // Reset voucher trong UI
    appliedVoucher.value = null;
    discountAmount.value = 0;
    
    // TODO: Implement API call để remove voucher khỏi cart khi có endpoint
    showToast('success', 'fa-solid fa-check-circle', 'Thành công', 'Đã gỡ voucher');
  } catch (error) {
    console.error('Lỗi gỡ voucher:', error);
    showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Không thể gỡ voucher');
  }
}

const toPay = () => {
  console.log('Giỏ hàng:', dataCarts.value);
  if (dataCarts.value.length > 0) {
    router.push('/pay').then(() => {
      window.scrollTo(0, 0);
    });
  } else {
    showToast('error', 'fas fa-exclamation-circle', 'Thất bại', 'Giỏ hàng đang trống');
  }
};

// Tính toán voucher tốt nhất (logic cũ - giữ để tương thích)
const calBestVoucher = (dataVouchers, totalPrice) => {
  let bestDiscount = 0;

  dataVouchers.forEach(voucher => {
    const validation = validateVoucherLocal(voucher, totalPrice);
    if (!validation.valid) return;
    
    let discount = 0;
    if (voucher.discount_type === '1' || voucher.discount_type === 1) {
      discount = Math.min(voucher.discount_value, voucher.max_discount_amount || voucher.discount_value);
    } else if (voucher.discount_type === '2' || voucher.discount_type === 2) {
      discount = Math.min(
        (totalPrice * voucher.discount_value) / 100, 
        voucher.max_discount_amount || totalPrice
      );
    } else if (voucher.discount_type === '3' || voucher.discount_type === 3) {
      discount = Math.min(voucher.discount_value || shipping.value, shipping.value);
    }

    if (discount > bestDiscount) {
      bestDiscount = discount;
    }
  });

  return bestDiscount;
};

const bestDiscount = computed(() => {
  if (appliedVoucher.value) {
    return discountAmount.value;
  }
  return calBestVoucher(dataVouchers.value, totalPrice.value);
});

// Watch for changes in totalPrice to recalculate discount
watch(totalPrice, () => {
  if (appliedVoucher.value) {
    calculateDiscountAmount();
  }
});

// Expose methods for external use (như voucher modal)
defineExpose({
  applyVoucherToCart,
  removeVoucher,
  appliedVoucher,
  discountAmount,
  totalPrice
});

onMounted(async () => {
  await getCarts();
  await getVouchers();
});
</script>

<style scoped>
.container {
  max-width: 1280px;
  margin-inline: auto;
  padding-inline: 15px;
}

.cart-section {
  padding-block: var(--section-padding);
}

.cart-title {
  font-size: var(--fs-2);
  font-weight: var(--fw-600);
  margin-bottom: 30px;
  text-align: center;
}

.cart-container {
  display: grid;
  grid-template-columns: 1fr;
  gap: 30px;
}

.cart-table {
  background: var(--white);
  border-radius: 10px;
  box-shadow: 0 5px 15px hsla(0, 0%, 0%, 0.1);
  padding: 20px;
  overflow-x: auto;
}

.cart-table table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}

.cart-table th,
.cart-table td {
  padding: 12px 8px;
  font-size: var(--fs-7);
  color: var(--onyx);
  vertical-align: middle;
  border-bottom: 1px solid var(--gainsboro);
}

.cart-table th {
  font-weight: var(--fw-600);
  color: var(--rich-black-fogra-29);
  text-transform: uppercase;
  border-bottom: 2px solid var(--gainsboro);
}

/* Column widths and alignments */
.col-stt {
  width: 5%;
  text-align: center;
}

.col-image {
  width: 15%;
  text-align: center;
}

.col-name {
  width: 25%;
  text-align: left;
}

.col-price {
  width: 15%;
  text-align: right;
}

.col-quantity {
  width: 15%;
  text-align: right;
}

.col-total {
  width: 15%;
  text-align: right;
}

.col-remove {
  width: 10%;
  text-align: right;
}

.cart-item {
  display: flex;
  align-items: center;
  gap: 10px;
  justify-content: center;
}

.cart-item-img {
  width: 80px;
  height: 80px;
  border-radius: 5px;
  overflow: hidden;
  margin: 0 auto;
}

.cart-item-img img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.cart-item-info {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.cart-item-title {
  font-size: var(--fs-6);
  font-weight: var(--fw-500);
  color: var(--rich-black-fogra-29);
}

.cart-item-size {
  font-size: var(--fs-8);
  color: var(--onyx);
}

.quantity-input {
  display: flex;
  align-items: center;
  gap: 6px;
  width: 90px;
  margin-left: auto;
}

.quantity-btn {
  width: 32px;
  height: 32px;
  background: var(--cultured);
  border-radius: 5px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: var(--fs-7);
  transition: var(--transition-1);
  border: none;
  cursor: pointer;
}

.quantity-btn:hover {
  background: var(--bittersweet);
  color: var(--white);
}

.quantity-input input {
  padding: 6px;
  border: 1px solid var(--gainsboro);
  border-radius: 5px;
  text-align: center;
  font-size: var(--fs-7);
  width: 40px;
}

.cart-item-price {
  font-size: var(--fs-7);
  font-weight: var(--fw-600);
  color: var(--bittersweet);
  margin-left: auto;
}

.remove-btn {
  color: var(--bittersweet);
  font-size: var(--fs-7);
  background: var(--cultured);
  padding: 6px 10px;
  border-radius: 5px;
  transition: var(--transition-1);
  border: none;
  cursor: pointer;
  display: block;
  margin-left: auto;
}

.remove-btn:hover {
  background: var(--salmon);
  color: var(--white);
}

.cart-summary {
  background: var(--white);
  border-radius: 10px;
  box-shadow: 0 5px 15px hsla(0, 0%, 0%, 0.1);
  padding: 20px;
}

.summary-title {
  font-size: var(--fs-4);
  font-weight: var(--fw-600);
  margin-bottom: 20px;
  text-align: center;
}

.summary-item {
  display: flex;
  justify-content: space-between;
  margin-bottom: 15px;
  font-size: var(--fs-7);
  color: var(--onyx);
}

.summary-item span:last-child {
  font-weight: var(--fw-600);
  color: var(--rich-black-fogra-29);
}

.summary-total {
  border-top: 1px solid var(--gainsboro);
  padding-top: 15px;
  margin-top: 15px;
  font-size: var(--fs-6);
  font-weight: var(--fw-700);
  color: var(--bittersweet);
}

.checkout-btn {
  width: 100%;
  background: var(--bittersweet);
  color: var(--white);
  padding: 12px;
  border-radius: 5px;
  font-size: var(--fs-7);
  font-weight: var(--fw-500);
  transition: var(--transition-1);
  border: 1px solid transparent;
  cursor: pointer;
  display: flex;
  /* Thêm flexbox để căn giữa */
  justify-content: center;
  /* Căn giữa ngang */
  align-items: center;
  /* Căn giữa dọc */
}

.checkout-btn:hover {
  color: rgb(255, 110, 97);
  background: none;
  border: 1px solid rgb(255, 110, 97);
}

.continue-shopping {
  display: block;
  text-align: center;
  margin-top: 15px;
  font-size: var(--fs-7);
  color: var(--bittersweet);
  transition: var(--transition-1);
}

.continue-shopping:hover {
  color: var(--salmon);
}

.empty-cart {
  text-align: center;
  font-size: var(--fs-6);
  color: var(--onyx);
  padding: 40px;
  background: var(--cultured);
  border-radius: 10px;
}

@media (min-width: 768px) {
  .cart-container {
    grid-template-columns: 2fr 1fr;
  }

  .cart-table {
    overflow-x: visible;
  }

  .cart-table th,
  .cart-table td {
    padding: 15px 10px;
  }
}

@media (min-width: 1200px) {
  .cart-item-img {
    width: 100px;
    height: 100px;
  }
}
</style>