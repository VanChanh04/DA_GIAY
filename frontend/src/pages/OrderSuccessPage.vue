<template>
  <div class="success-page">
    <div v-if="isLoading" class="loading">
      <p>Đang tải thông tin đơn hàng...</p>
    </div>
    
    <div v-else-if="orderData" class="success-content">
      <div class="success-icon">
        ✔️
      </div>
      <h1></h1>
      <p>Cảm ơn bạn đã mua hàng. Đơn hàng của bạn đang được xử lý và sẽ sớm được giao đến bạn.</p>

      <div class="order-info">
        <p><strong>Mã đơn hàng:</strong> DH{{ orderData.id }}</p>
        <p v-if="orderData.user"><strong>Người đặt hàng:</strong> {{ orderData.user.name_user }}</p>
        <p v-if="orderData.shipping"><strong>Người nhận:</strong> {{ orderData.shipping.consignee }}</p>
        <p v-if="orderData.shipping"><strong>Số điện thoại:</strong> {{ orderData.shipping.phone }}</p>
        <p v-if="orderData.shipping"><strong>Địa chỉ:</strong> {{ orderData.shipping.address }}</p>
        
        <p><strong>Trạng thái đơn hàng:</strong> 
          <span :class="'status-' + orderData.status">{{ orderStatusText }}</span>
        </p>
        
        <p><strong>Phương thức thanh toán:</strong> 
          {{ paymentMethodText }}
        </p>
        
        <p><strong>Thanh toán:</strong> 
          {{ paymentStatusText }}
        </p>
        
        <p v-if="orderData.voucher" class="voucher-info">
          <strong>Voucher áp dụng:</strong> {{ orderData.voucher.code }} - {{ orderData.voucher.voucher_name }}
        </p>
        
        <p><strong>Tổng tiền:</strong> {{ formatPrice(orderData.total_amount) }}</p>
        <p><strong>Ngày đặt:</strong> {{ formatDate(orderData.created_at) }}</p>

        <div class="order-items" v-if="orderData.order_items && orderData.order_items.length">
  <h3>Chi tiết sản phẩm</h3>
  <div class="order-header">
    <div class="header-product">Sản phẩm</div>
    <div class="header-details">
      <span>Số lượng</span>
      <span>Đơn giá</span>
      <span>Thành tiền</span>
    </div>
  </div>
          <ul>
            <li v-for="item in orderData.order_items" :key="item.id" class="order-item">
              <div class="item-info">
                <span class="item-name">{{ item.product?.product_name || 'Tên sản phẩm' }}</span>
                <span class="item-size">Size: {{ item.variant?.size || 'N/A' }}</span>
              </div>
              <div class="item-details">
                <span class="item-qty">x{{ item.quantity }}</span>
                <span class="item-price">{{ formatPrice(item.price) }}</span>
                <span class="item-total">{{ formatPrice(item.price * item.quantity) }}</span>
              </div>
            </li>
          </ul>
        </div>
      </div>

      <div class="home-btn-container">
        <router-link to="/" class="btn-home">Về trang chủ</router-link>
        <router-link to="/personal-info" class="btn-orders">Xem đơn hàng</router-link>
      </div>
    </div>
    
    <div v-else class="error-state">
      <p>Không thể tải thông tin đơn hàng. Vui lòng thử lại.</p>
      <button @click="getOrderSuccess" class="btn-retry">Thử lại</button>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue';
import { useRoute } from 'vue-router';
import axios from 'axios';

const isLoading = ref(true);
const orderData = ref(null);
const errorMessage = ref('');
const userLogin = JSON.parse(localStorage.getItem('user'));
const route = useRoute();
const orderId = route.params.orderId;

// Computed properties cho các trạng thái
const orderStatusText = computed(() => {
  if (!orderData.value?.status) return 'Không xác định';
  
  const statuses = {
    1: 'Chờ xử lý',
    2: 'Đã xác nhận',
    3: 'Đang chuẩn bị',
    4: 'Đang vận chuyển',
    5: 'Đã giao hàng',
    6: 'Đã hủy',
    7: 'Trả hàng'
  };
  return statuses[orderData.value.status] || 'Không xác định';
});

const paymentMethodText = computed(() => {
  if (!orderData.value?.payment_method) return 'Không xác định';
  return getPaymentMethodText(orderData.value.payment_method);
});

const paymentStatusText = computed(() => {
  if (!orderData.value?.payment_status) return 'Không xác định';
  return getPaymentStatusText(orderData.value.payment_status);
});

const getPaymentMethodText = (method) => {
  const methods = {
    1: 'Thanh toán khi nhận hàng',
    2: 'Thanh toán qua VNPay',
    3: 'Thanh toán qua Momo',
    4: 'Chuyển khoản ngân hàng'
  };
  return methods[method] || 'Không xác định';
};

const getPaymentStatusText = (status) => {
  const statuses = {
    1: 'Chưa thanh toán',
    2: 'Đã thanh toán',
    3: 'Thanh toán thất bại',
    4: 'Đã hoàn tiền'
  };
  return statuses[status] || 'Không xác định';
};

const formatPrice = (price) => {
  if (!price || isNaN(price)) return '0₫';
  return new Intl.NumberFormat('vi-VN').format(price) + '₫';
};

const formatDate = (dateString) => {
  if (!dateString) return 'Không xác định';
  try {
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return 'Không xác định';
    return date.toLocaleDateString('vi-VN', {
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
      hour: '2-digit',
      minute: '2-digit'
    });
  } catch (error) {
    return 'Không xác định';
  }
};

const getOrderSuccess = async () => {
  if (!orderId) {
    errorMessage.value = 'Không tìm thấy mã đơn hàng';
    isLoading.value = false;
    return;
  }

  try {
    isLoading.value = true;
    errorMessage.value = '';
    
    const response = await axios.get('http://localhost:8000/api/orderSuccess', {
      params: {
        user_id: userLogin.id,
        orderId: orderId
      }
    });

    if (response.data.success) {
      orderData.value = response.data.data;
    } else {
      orderData.value = response.data;
    }
    
    console.log("Dữ liệu đặt hàng thành công:", orderData.value);
    
    if (!orderData.value) {
      errorMessage.value = 'Không tìm thấy thông tin đơn hàng';
    }
    
  } catch (error) {
    console.error('Lỗi lấy thông tin đơn hàng:', error);
    errorMessage.value = error.response?.data?.message || 'Có lỗi xảy ra khi tải thông tin đơn hàng';
    orderData.value = null;
  } finally {
    isLoading.value = false;
  }
};

onMounted(() => {
  getOrderSuccess();
});
</script>

<style scoped>
.success-page {
  max-width: 1080px;
  margin: 40px auto;
  padding: 30px 20px;
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 6px 18px rgba(40, 167, 69, 0.2);
  text-align: center;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.loading {
  padding: 40px 0;
  color: #666;
  font-size: 16px;
}

.success-icon {
  font-size: 72px;
  color: #28a745;
  margin-bottom: 20px;
  background: #d4edda;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 96px;
  height: 96px;
  border-radius: 50%;
  box-shadow: 0 4px 10px rgba(40, 167, 69, 0.3);
}

h1 {
  color: #28a745;
  margin-bottom: 12px;
  font-weight: 700;
  font-size: 28px;
}

p {
  color: #444;
  font-size: 16px;
  line-height: 1.5;
  margin-bottom: 12px;
}
.order-header {
  display: flex;
  justify-content: space-between;
  padding: 10px 0;
  border-bottom: 2px solid #e0e0e0;
  font-weight: 600;
  color: #555;
  margin-bottom: 10px;
}

.header-product {
  flex: 2;
  padding-left: 10px;
}

.header-details {
  display: flex;
  gap: 20px;
  align-items: center;
}

.header-details span {
  min-width: 80px;
  text-align: right;
}

.header-details span:last-child {
  min-width: 100px;
}

.order-info {
  background: #f9fdfa;
  padding: 20px 25px;
  margin-top: 25px;
  border-radius: 10px;
  text-align: left;
  box-shadow: inset 0 0 10px #e6f4ea;
}

.order-info p {
  margin: 8px 0;
   display: flex;
  font-size: 15px;
  gap: 8px; 
  color: #333;
}

.order-info strong {
  color: #2c662d;
}

/* Styles cho các trạng thái */
.status-1 { color: #ffa500; font-weight: 600; } /* Chờ xử lý */
.status-2 { color: #007bff; font-weight: 600; } /* Đã xác nhận */
.status-3 { color: #6f42c1; font-weight: 600; } /* Đang chuẩn bị */
.status-4 { color: #fd7e14; font-weight: 600; } /* Đang vận chuyển */
.status-5 { color: #28a745; font-weight: 600; } /* Đã giao hàng */
.status-6 { color: #dc3545; font-weight: 600; } /* Đã hủy */
.status-7 { color: #6c757d; font-weight: 600; } /* Trả hàng */

.voucher-info {
  background: #fff3cd;
  padding: 8px 12px;
  border-radius: 6px;
  border-left: 4px solid #ffc107;
}

.order-items {
  margin-top: 25px;
}

.order-items h3 {
  color: #28a745;
  margin-bottom: 14px;
  font-size: 18px;
  font-weight: 600;
  border-bottom: 2px solid #28a745;
  padding-bottom: 6px;
}

.order-items ul {
  list-style: none;
  padding: 0;
  margin: 0;
}

.order-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 15px 0;
  border-bottom: 1px solid #ddd;
  font-size: 15px;
  color: #222;
}

.item-info {
  flex: 2;
}

.item-name {
  display: block;
  font-weight: 600;
  margin-bottom: 4px;
}

.item-size {
  font-size: 13px;
  color: #666;
}

.item-details {
  display: flex;
  gap: 20px;
  align-items: center;
}

.item-qty {
  color: #555;
  font-weight: 500;
  min-width: 40px;
}

.item-price {
  font-weight: 600;
  color: #666;
  min-width: 80px;
  text-align: right;
}

.item-total {
  font-weight: 700;
  color: #28a745;
  min-width: 100px;
  text-align: right;
}

.home-btn-container {
  margin-top: 40px;
  display: flex;
  gap: 15px;
  justify-content: center;
}

.btn-home, .btn-orders {
  background: #28a745;
  color: white;
  padding: 12px 24px;
  border-radius: 8px;
  text-decoration: none;
  font-size: 16px;
  font-weight: 600;
  display: inline-block;
  min-width: 140px;
  transition: background 0.3s ease, box-shadow 0.3s ease;
  box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
}

.btn-orders {
  background: #007bff;
  box-shadow: 0 4px 12px rgba(0, 123, 255, 0.4);
}

.btn-home:hover {
  background: #218838;
  box-shadow: 0 6px 18px rgba(33, 136, 56, 0.6);
  transform: translateY(-2px);
}

.btn-orders:hover {
  background: #0056b3;
  box-shadow: 0 6px 18px rgba(0, 86, 179, 0.6);
  transform: translateY(-2px);
}

.error-state {
  padding: 40px 0;
  color: #dc3545;
}

.btn-retry {
  background: #dc3545;
  color: white;
  border: none;
  padding: 10px 20px;
  border-radius: 6px;
  cursor: pointer;
  margin-top: 15px;
}

.btn-retry:hover {
  background: #c82333;
}
</style>