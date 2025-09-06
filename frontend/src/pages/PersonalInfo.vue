<template>
    <div class="container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="profile">
                <img src="../assets/images/product-6.jpg" class="avatar" alt="Avatar" />
                <h2 class="username">{{ personalInfo.name }}</h2>
                <p class="email">{{ personalInfo.email }}</p>
            </div>
            <nav class="menu">
                <div class="menu-title">Tài khoản</div>
                <ul class="menu-list">
                    <li class="menu-item" :class="{ active: miniPage == 1 }" @click="miniPage = 1">Thông tin cá nhân
                    </li>
                    <li class="menu-item" :class="{ active: miniPage == 2 }" @click="miniPage = 2">Đổi mật khẩu</li>
                    <li class="menu-item" @click="handleLogout">Đăng xuất</li>
                </ul>
                <div class="menu-title">Đơn hàng</div>
                <ul class="menu-list">
                    <li class="menu-item" :class="{ active: miniPage == 3 }" @click="miniPage = 3">Lịch sử đơn hàng</li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main v-if="miniPage == 1" class="main">
            <h1 class="title">THÔNG TIN CÁ NHÂN</h1>
            <form class="form" @submit.prevent="updatePersonal">
                <div class="form-group">
                    <input type="text" v-model="personalInfo.name" placeholder="Triệu Quân Sự" class="form-input" />
                    <div v-if="errors.name" class="error-text">{{ errors.name[0] }}</div>
                </div>
                <div class="form-group">
                    <input type="text" v-model="personalInfo.phone" placeholder="Nhập số điện thoại"
                        class="form-input" />
                    <div v-if="errors.phone" class="error-text">{{ errors.phone[0] }}</div>
                </div>
                <div class="form-group">
                    <input type="email" v-model="personalInfo.email" disabled placeholder="Gmail" class="form-input" />
                </div>


                <div class="location-container">
                    <div class="input-group">
                        <input v-model="selectedProvince" placeholder="Tỉnh / Thành phố" />
                        <ul v-if="filteredProvinces.length" class="dropdown">
                            <li v-for="p in filteredProvinces"
                                @click="() => { selectedProvince = p.name; filteredProvinces = [] }">{{ p.name }}</li>
                        </ul>
                    </div>

                    <div class="input-group">
                        <input v-model="selectedDistrict" placeholder="Quận / Huyện" :disabled="!selectedProvince" />
                        <ul v-if="filteredDistricts.length" class="dropdown">
                            <li v-for="d in filteredDistricts"
                                @click="() => { selectedDistrict = d.name; filteredDistricts = [] }">{{ d.name }}</li>
                        </ul>
                    </div>

                    <div class="input-group">
                        <input v-model="selectedWard" placeholder="Phường / Xã" :disabled="!selectedDistrict" />
                        <ul v-if="filteredWards.length" class="dropdown">
                            <li v-for="w in filteredWards" @click="() => { selectedWard = w.name; filteredWards = [] }">
                                {{
                                    w.name }}</li>
                        </ul>
                    </div>
                    <div class="input-group"><input type="text" v-model="specific" placeholder="Địa chỉ chi tiết" />
                    </div>
                </div>


                <div class="form-group">
                    <input type="text" v-model="personalInfo.address" placeholder="Nhập địa chỉ: 1113/Q.12/TP. HCM"
                        class="form-input" />
                    <div v-if="errors.address" class="error-text">{{ errors.address[0] }}</div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="submit-btn">Cập nhật</button>
                </div>
            </form>
        </main>

        <!-- Main Content -->
        <main v-if="miniPage == 2" class="main">
            <h1 class="title">ĐỔI MẬT KHẨU</h1>
            <form class="form" @submit.prevent="updateChangePassword">
                <div class="form-group">
                    <input type="password" v-model="changePassword.currentPassword" placeholder="Mật khẩu hiện tại"
                        class="form-input" />
                    <div v-if="errors.currentPassword" class="error-text">{{ errors.currentPassword }}</div>
                </div>
                <div class="form-group">
                    <input type="password" v-model="changePassword.newPassword" placeholder="Mật khẩu mới"
                        class="form-input" />
                    <div v-if="errors.newPassword" class="error-text">{{ errors.newPassword }}</div>
                </div>
                <div class="form-group">
                    <input type="password" v-model="changePassword.newPassword_confirmation"
                        placeholder="Xác nhận mật khẩu mới" class="form-input" />
                    <div v-if="errors.newPassword_confirmation" class="error-text">{{ errors.newPassword_confirmation }}
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="submit-btn">Xác nhận</button>
                </div>
            </form>
        </main>

        <main v-if="miniPage == 3" class="main">
            <h1 class="title">LỊCH SỬ ĐƠN HÀNG</h1>

            <div class="orders-list">
                <!-- Hiển thị thông báo khi không có đơn hàng -->
                <div v-if="userOrders.length === 0" class="no-orders">
                    <p>Bạn chưa có đơn hàng nào.</p>
                </div>

                <!-- Card đơn hàng -->
                <div class="order-card" v-for="(userOrder, index) in userOrders" :key="index">
                    <div class="order-header">
                        <div>Mã đơn: <strong>DH{{ userOrder.id }}</strong></div>
                        <div>Ngày đặt hàng: {{ new Date(userOrder.created_at).toLocaleDateString('vi-VN') }}</div>
                        <div style="display: flex; gap: 5px;">Trạng thái:
                            <span :class="getOrderStatus(userOrder.status).class">
                                {{ getOrderStatus(userOrder.status).text }}
                            </span>
                        </div>
                    </div>
                    <div class="order-body">
                        <div>
                            <div class="order-total">Tổng tiền: <strong>{{ new
                                Intl.NumberFormat().format(userOrder.total_amount) }}đ</strong></div>
                            <div v-if="userOrder.payment_method == 1">Phương thức: <strong>Thanh toán khi nhận
                                    hàng</strong></div>
                            <div v-if="userOrder.payment_method == 2">Phương thức: <strong>Thanh toán qua VnPay</strong>
                            </div>
                        </div>
                        <div class="btn-group">
                            <button @click="showDetails(userOrder)" class="detail-btn">Xem chi tiết</button>
                            <button v-if="userOrder.payment_status == 1" @click="payOrder(userOrder)"
                                class="pay-btn">Thanh toán</button>
                            <button v-if="userOrder.status == 1" @click="cancelOrder(userOrder)" class="cancel-btn">Hủy
                                đơn</button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="openDetail" class="order-detail-overlay">
                <div class="order-detail-card">
                    <div class="order-detail-header">
                        <h2>Chi tiết đơn hàng</h2>
                        <button @click="closeDetails" class="close-btn">×</button>
                    </div>

                    <!-- Thông tin đơn hàng -->
                    <div class="order-info">
                        <p><strong>Mã đơn:</strong> DH{{ detailOrder?.id || 'N/A' }}</p>
                        <p><strong>Ngày đặt:</strong> {{ detailOrder?.created_at ? new Date(detailOrder.created_at).toLocaleDateString('vi-VN') : 'N/A' }}</p>
                        <p style="display: flex; gap: 5px;">
                            <strong>Trạng thái:</strong>
                            <span :class="getOrderStatus(detailOrder?.status).class">{{ getOrderStatus(detailOrder?.status).text }}</span>
                        </p>
                        <p><strong>Phương thức thanh toán:</strong> {{ getPaymentMethod(detailOrder?.payment_method) }}</p>
                        <p style="display: flex; gap: 5px;"><strong>Thanh toán:</strong> <span
                                :class="getPaymentStatus(detailOrder?.payment_status).class">{{
                                    getPaymentStatus(detailOrder?.payment_status).text }}</span></p>
                        <p><strong>Ghi chú:</strong> {{ detailOrder?.note || 'Không có ghi chú' }}</p>
                    </div>

                    <!-- Danh sách sản phẩm -->
                    <div class="product-list">
                        <div class="product-item" v-for="(orderItem, index) in detailOrder?.order_items || []" :key="index">
                            <img :src="orderItem?.product?.images?.[0]?.url ? '/src/assets/images/' + orderItem.product.images[0].url : '/src/assets/images/default.jpg'" alt="Sản phẩm">
                            <div class="product-info">
                                <h4>{{ orderItem?.product?.product_name || 'Sản phẩm không xác định' }}</h4>
                                <p>Size: {{ orderItem?.variant?.size || 'N/A' }}</p>
                                <p>Số lượng: {{ orderItem?.quantity || 0 }}</p>
                                <p>Giá: {{ orderItem?.price ? new Intl.NumberFormat().format(orderItem.price) : 0 }}đ</p>
                            </div>
                            <div class="product-action">
                                <button @click="openReview(orderItem)" :disabled="detailOrder?.status != 4" class="review-btn" :class="{ disabled: detailOrder?.status != 4 }">Đánh giá</button>
                            </div>
                        </div>
                    </div>

                    <!-- Thanh toán -->
                    <div class="payment-summary">
                        <div class="summary-row">
                            <span>Tạm tính</span>
                            <span>{{ detailOrder?.order_items ? detailOrder.order_items.reduce((sum, item) => sum + (Number(item.price) * Number(item.quantity)), 0).toLocaleString('vi-VN') : '0' }}đ</span>
                        </div>
                        <div class="summary-row">
                            <span>Phí vận chuyển</span>
                            <span>{{ Number(shipping).toLocaleString('vi-VN') }}đ</span>
                        </div>
                        <div class="summary-row total">
                            <strong>Tổng thanh toán</strong>
                            <strong>{{ detailOrder?.total_amount ? Number(detailOrder.total_amount).toLocaleString('vi-VN') : '0' }}đ</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Popup đánh giá sản phẩm -->
            <div v-if="openFormReview" class="review-overlay">
                <div class="review-card">
                    <div class="review-header">
                        <h3>Đánh giá sản phẩm</h3>
                        <button @click="closeReview" class="close-btn">×</button>
                    </div>

                    <!-- Chọn số sao -->
                    <div class="rating-stars">
                        <span v-for="n in 5" :key="n" class="star" :class="{ selected: n <= rating }"
                            @click="setRating(n)">
                            ★
                        </span>
                    </div>
                    <p>Giá trị đánh giá: {{ rating }} sao</p>

                    <!-- Nhập nội dung -->
                    <textarea v-model="reviewText" class="review-text" placeholder="Chia sẻ cảm nhận của bạn về sản phẩm..."></textarea>

                    <!-- Nút gửi -->
                    <button @click="complateReview" class="send-review-btn">Gửi đánh giá</button>
                </div>
            </div>

        </main>
    </div>
    <div id="toast" v-if="toastMessage" v-html="toastContent"></div>
</template>

<script setup>
import { ref, reactive, onMounted, watch, computed } from 'vue';
import axios from 'axios';
import { useAuthStore } from '../stores/auth.js';
import { useRouter } from 'vue-router';

const personalInfo = ref({
    name: '',
    phone: '',
    email: '',
    address: ''
});

const errors = reactive({
    name: '',
    phone: '',
    address: '',
    currentPassword: '',
    newPassword: '',
    newPassword_confirmation: ''
});

const changePassword = ref({
    currentPassword: '',
    newPassword: '',
    newPassword_confirmation: ''
});

const toastMessage = ref(false);
const toastContent = ref("");

const miniPage = ref(1);

const provinces = ref([])
const filteredProvinces = ref([])
const filteredDistricts = ref([])
const filteredWards = ref([])

const selectedProvince = ref('');
const selectedDistrict = ref('');
const selectedWard = ref('');
const specific = ref('');

const openDetail = ref(false);
const openFormReview = ref(false);

const userOrders = ref([]);

const shipping = ref(20000);

const userLogin = JSON.parse(localStorage.getItem('user'));

// Auth store và router
const authStore = useAuthStore();
const router = useRouter();

const statusOrder = {
    1: { text: 'Chờ xác nhận', class: 'status-pending' },
    2: { text: 'Đang xử lý', class: 'status-pending' },
    3: { text: 'Đang giao hàng', class: 'status-shipping' },
    4: { text: 'Đã giao hàng', class: 'status-delivered' },
    5: { text: 'Đã hủy', class: 'status-cancelled' }
};

const payment_method = {
    1: 'Thanh toán khi nhận hàng',
    2: 'Thanh toán qua Vnpay'
};

const paymentStatus = {
    1: { text: 'Chưa thanh toán', class: 'status-cancel' },
    2: { text: 'Đã thanh toán', class: 'status-complete' }
};

// Helper functions để tránh lỗi undefined
const getOrderStatus = (status) => {
    return statusOrder[status] || { text: 'Không xác định', class: 'status-pending' };
};

const getPaymentMethod = (method) => {
    return payment_method[method] || 'Không xác định';
};

const getPaymentStatus = (status) => {
    return paymentStatus[status] || { text: 'Không xác định', class: 'status-pending' };
};

const showToast = (type, icon, title, message) => {
    toastContent.value =
        `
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
}

const getPersonalInfo = async () => {
    try {
        const response = await axios.get('http://localhost:8000/api/getPersonal/' + userLogin.id);
        const personal = response.data.Personal;
        personalInfo.value.name = personal.name_user;
        personalInfo.value.phone = personal.phone;
        personalInfo.value.email = personal.email;
        personalInfo.value.address = personal.address;
    } catch (error) {
        console.log(error);
    }
}

const updatePersonal = async () => {
    try {
        const response = await axios.post('http://localhost:8000/api/updatePersonal', {
            id: userLogin.id,
            name: personalInfo.value.name,
            phone: personalInfo.value.phone,
            address: personalInfo.value.address,
        });
        console.log('thành công', response.data.data);
    } catch (error) {
        if (error.response && error.response.status === 422) {
            const serverErrorsPersonal = error.response.data.errors;
            errors.name = serverErrorsPersonal.name;
            errors.phone = serverErrorsPersonal.phone;
            errors.address = serverErrorsPersonal.address;
        } else {
            console.log('Lỗi khác:', error);
        }
    }
}

const updateChangePassword = async () => {
    try {
        const response = await axios.post('http://localhost:8000/api/changePassword', {
            id: userLogin.id,
            currentPassword: changePassword.value.currentPassword,
            newPassword: changePassword.value.newPassword,
            newPassword_confirmation: changePassword.value.newPassword_confirmation,
        });
        showToast('success', 'fa-solid fa-check-circle', 'Thành công', response.data.message);
        setTimeout(() => {
            toastMessage.value = false;
            errors.currentPassword = '';
            errors.newPassword = '';
            errors.newPassword_confirmation = '';
        }, 3000)
        console.log('thành công:', response.data);
    } catch (error) {
        console.log(error);
        const serverErrors = error.response.data.errors;

        errors.currentPassword = error.response.data.message;
        errors.newPassword = serverErrors.newPassword[0];
        errors.newPassword_confirmation = serverErrors.newPassword[0];
    }
}

const detailOrder = ref([]);

const showDetails = async (order) => {
    openDetail.value = true;
    try {
        // Sử dụng URL parameter thay vì query parameter
        const response = await axios.get(`http://127.0.0.1:8000/api/getDetailOrder/${order.id}`);
        
        console.log('Full response:', response.data);
        
        if (response.data.success) {
            detailOrder.value = response.data.data;
            console.log('Detail order set to:', detailOrder.value);
            console.log('Order items:', detailOrder.value?.order_items);
            console.log('First order item variant:', detailOrder.value?.order_items?.[0]?.variant);
        } else {
            console.error('API returned error:', response.data.message);
            detailOrder.value = {};
        }
        
    } catch (error) {
        console.error('Lỗi khi lấy chi tiết đơn hàng:', error);
        if (error.response) {
            console.error('Response data:', error.response.data);
            console.error('Response status:', error.response.status);
        }
        detailOrder.value = {};
    }
}

const closeDetails = () => {
    openDetail.value = false;
}

const rating = ref(0);

const setRating = (value) => {
  rating.value = value;
};

const productId = ref(0);

const reviewText = ref('');

const openReview = (product) => {
    console.log('Opening review for product:', product);
    console.log('Current order status:', detailOrder.value?.status);
    
    if (detailOrder.value?.status != 4) {
        showToast('warning', 'fa-solid fa-exclamation-triangle', 'Thông báo', 'Chỉ có thể đánh giá khi đơn hàng đã giao thành công');
        return;
    }
    
    productId.value = product.product_id;
    openFormReview.value = true;
}

const complateReview = async () => {
    try {
        const response = await axios.post('http://127.0.0.1:8000/api/product-review', {
            user_id: userLogin.id,
            product_id: productId.value,
            rating: rating.value,
            reviewText: reviewText.value
        });
         showToast('success', 'fa-solid fa-check-circle', 'Thành công', response.data.message);
         setTimeout(() => {
            toastMessage.value = false;
            openFormReview.value =false;
            rating.value = 0;
         }, 3000)
    }catch (error) {
        console.log(error);
    }
}

const closeReview = () => {
    openFormReview.value = false;
}

const getOrderUser = async () => {
    try {
        const response = await axios.get('http://127.0.0.1:8000/api/getOrderUser', {
            params: {
                user_id: userLogin.id,
            }
        });

        // Lấy data từ response.data.data vì API trả về {success: true, data: [...]}
        userOrders.value = response.data.data || [];
        console.log('Tất cả đơn hàng của user:', userOrders.value);

    } catch (error) {
        console.error('Lỗi khi lấy đơn hàng:', error);
        if (error.response) {
            console.error('Response data:', error.response.data);
            console.error('Response status:', error.response.status);
        }
        userOrders.value = []; // Set empty array if error
    }
}

const cancelOrder = async (order) => {
    try {
        const response = await axios.put('http://127.0.0.1:8000/api/cancel-order', {
            order_id: order.id
        });
        showToast('success', 'fa-solid fa-check-circle', 'Thành công', response.data.message);
        getOrderUser();
        setTimeout(() => {
            toastMessage.value = false;
        }, 3000);
    } catch (error) {
        console.log(error)
    }
}

const payOrder = async (order) => {
    try {
        const response = await axios.put('http://127.0.0.1:8000/api/pay-order-vnpay', {
            order_id: order.id
        });

        console.log('link thanh toán: ', response.data);
        window.location.href = response.data
    } catch (error) {
        console.log(error);
    }
}

onMounted(async () => {
    getPersonalInfo();
    getOrderUser();
    const res = await fetch('https://provinces.open-api.vn/api/?depth=3');
    provinces.value = await res.json();
});

watch([selectedProvince, selectedDistrict, selectedWard, specific], () => {
    personalInfo.value.address = `${specific.value}, ${selectedWard.value} ${selectedDistrict.value} ${selectedProvince.value} `;
});

watch(selectedProvince, (val) => {
    if (!val) return filteredProvinces.value = []
    filteredProvinces.value = provinces.value.filter(p =>
        p.name.toLowerCase().includes(val.toLowerCase())
    )
})

watch(selectedDistrict, (val) => {
    const prov = provinces.value.find(p =>
        p.name === selectedProvince.value
    )
    if (!prov) return filteredDistricts.value = []
    filteredDistricts.value = prov.districts.filter(d =>
        d.name.toLowerCase().includes(val.toLowerCase())
    )
})

watch(selectedWard, (val) => {
    const prov = provinces.value.find(p => p.name === selectedProvince.value)
    const dist = prov?.districts.find(d => d.name === selectedDistrict.value)
    if (!dist) return filteredWards.value = []
    filteredWards.value = dist.wards.filter(w =>
        w.name.toLowerCase().includes(val.toLowerCase())
    )
})

const handleLogout = async () => {
    try {
        showToast('success', 'fa-solid fa-sign-out-alt', 'Thành công', 'Đang đăng xuất...');
        
        await authStore.logout();
        
        localStorage.removeItem('user');
        localStorage.removeItem('auth_token');
        localStorage.removeItem('user_info');
        sessionStorage.removeItem('auth_token');
        sessionStorage.removeItem('user_info');
        
        showToast('success', 'fa-solid fa-check-circle', 'Thành công', 'Đăng xuất thành công!');
        
        setTimeout(() => {
            router.push('/');
        }, 2000);
        
    } catch (error) {
        console.error('Logout error:', error);
        showToast('error', 'fa-solid fa-exclamation-triangle', 'Lỗi', 'Có lỗi xảy ra khi đăng xuất');
    }
};
</script>

<style scoped>
.container {
    max-width: 1400px;
    margin: 0 auto;
    display: flex;
    font-family: 'Segoe UI', sans-serif;
    gap: 20px;
}

/* Sidebar */
.sidebar {
    width: 320px;
    background-color: #ffffff;
    padding: 30px 20px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    flex-shrink: 0;
}

.profile {
    text-align: center;
    margin-bottom: 40px;
}

.avatar {
    width: 90px;
    height: 90px;
    border-radius: 50%;
    object-fit: cover;
    margin: 0 auto;
    border: 2px solid #2563eb;
}

.username {
    margin-top: 12px;
    font-weight: 700;
    font-size: 2rem;
    color: #111827;
}

.email {
    font-size: 1.4rem;
    color: #6b7280;
    margin-top: 4px;
}

.menu-title {
    font-size: 1.6rem;
    font-weight: 600;
    margin-top: 25px;
    color: #374151;
}

.menu-list {
    list-style: none;
    padding-left: 0;
    margin-top: 10px;
}

.menu-item {
    margin: 8px 0;
    font-size: 1.5rem;
    color: #4b5563;
    cursor: pointer;
    padding: 6px 10px;
    border-radius: 6px;
    transition: 0.2s;
}

.menu-item:hover {
    color: #2563eb;
}

.menu-item.active {
    color: #ef4444;
    font-weight: 600;
}

/* Main */
.main {
    flex: 1;
    padding: 60px 40px;
}

.title {
    font-size: 2.2rem;
    font-weight: 700;
    margin-bottom: 35px;
    color: #1e3a8a;
    border-bottom: 2px solid #e5e7eb;
    padding-bottom: 10px;
}

/* Form */
.form {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

/* Nhóm input */
.form-group {
    display: flex;
    flex-direction: column;
}

.form-input {
    padding: 10px 12px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 14px;
    outline: none;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.form-input:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.1);
}

/* Lỗi */
.error-text {
    margin-top: 5px;
    font-size: 13px;
    color: red;
}

/* Location container */
.location-container {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.input-group {
    position: relative;
    flex: 1;
    min-width: 200px;
}

.input-group input {
    width: 100%;
    padding: 10px 12px;
    font-size: 14px;
    border: 1px solid #ccc;
    border-radius: 6px;
    outline: none;
    transition: border-color 0.2s ease;
}

.input-group input:focus {
    border-color: #007bff;
}

/* Dropdown */
.dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    max-height: 180px;
    overflow-y: auto;
    background: #fff;
    border: 1px solid #ddd;
    border-top: none;
    border-radius: 0 0 6px 6px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    z-index: 999;
}

.dropdown li {
    padding: 8px 12px;
    font-size: 14px;
    cursor: pointer;
    transition: background 0.15s ease;
}

.dropdown li:hover {
    background: #f1f1f1;
}

/* Nút submit */
.form-actions {
    display: flex;
    justify-content: flex-end;
}

.submit-btn {
    background: #f87171;
    color: white;
    padding: 10px 18px;
    font-size: 14px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.15s ease;
}

.submit-btn:hover {
    background: #ef4444;
}

/* Orders card */
.orders-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.order-card {
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
}

.order-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: px;
    font-size: 1.5rem;
    flex-wrap: wrap;
    gap: 10px;
}

.order-body {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.order-total {
    font-weight: 600;
    font-size: 1.5rem;
}

.btn-group {
    display: flex;
    gap: 10px;
}

.detail-btn {
    background-color: #2563eb;
    color: white;
    border: none;
    padding: 8px 16px;
    font-size: 1.4rem;
    border-radius: 4px;
    cursor: pointer;
}

.detail-btn:hover {
    background-color: #1e40af;
}

.pay-btn {
    background-color: #10b981;
    color: white;
    border: none;
    padding: 8px 16px;
    font-size: 1.4rem;
    border-radius: 4px;
    cursor: pointer;
}

.pay-btn:hover {
    background-color: #059669;
}

.cancel-btn {
    background-color: #ef4444;
    color: white;
    border: none;
    padding: 8px 16px;
    font-size: 1.4rem;
    border-radius: 4px;
    cursor: pointer;
    transition: background 0.2s;
}

.cancel-btn:hover {
    background-color: #dc2626;
}

/* Status colors */
.status-pending {
    color: #f59e0b;
}

.status-delivering {
    color: #3b82f6;
}

.status-complete {
    color: #10b981;
}

.status-cancel {
    color: #ef4444;
}

/* No orders message */
.no-orders {
    text-align: center;
    padding: 40px 20px;
    color: #6b7280;
    font-size: 1.6rem;
}

.no-orders p {
    margin: 0;
}

/* Responsive */
@media (max-width: 768px) {
    .container {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        margin-bottom: 20px;
        padding: 20px;
    }

    .main {
        padding: 20px;
    }

    .form {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
    }

    .form-actions {
        justify-content: center;
    }

    .submit-btn {
        width: 100%;
        text-align: center;
    }
}

.order-detail-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 999;
}

.order-detail-card {
    background: white;
    border-radius: 16px;
    padding: 20px;
    width: 580px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 6px 25px rgba(0, 0, 0, 0.15);
    animation: fadeInUp 0.3s ease;
}

@keyframes fadeInUp {
    from {
        transform: translateY(20px);
        opacity: 0;
    }

    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.order-detail-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.order-detail-header h2 {
    font-size: 20px;
    font-weight: 700;
    color: #333;
}

.close-btn {
    background: none;
    border: none;
    font-size: 20px;
    cursor: pointer;
    color: #888;
    transition: 0.2s;
}

.close-btn:hover {
    color: #ff4b4b;
}

.order-info {
    background: #fdfdfd;
    border: 1px solid #eee;
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 14px;
}

.order-info p {
    margin: 6px 0;
}

.status-pending {
    background: #fff3cd;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 500;
    color: #856404;
}

.product-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.product-item {
    display: flex;
    align-items: center;
    background: #fff;
    padding: 10px 12px;
    border: 1px solid #eee;
    border-radius: 12px;
    gap: 12px;
    transition: 0.2s;
}

.product-item:hover {
    border-color: #ff6b6b;
    box-shadow: 0 4px 12px rgba(255, 107, 107, 0.1);
}

.product-item img {
    width: 70px;
    height: 70px;
    object-fit: cover;
    border-radius: 8px;
    border: 1px solid #eee;
}

.product-info {
    flex: 1;
}

.product-info h4 {
    margin: 0;
    font-size: 15px;
    font-weight: 600;
    color: #333;
}

.product-info p {
    margin: 2px 0;
    font-size: 13px;
    color: #555;
}

.product-action {
    display: flex;
    align-items: center;
}

.review-btn {
    padding: 6px 12px;
    background: linear-gradient(135deg, #ff6b6b, #ff4b4b);
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    transition: 0.2s;
}

.review-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(255, 107, 107, 0.3);
}

.review-btn:disabled,
.review-btn.disabled {
    background: #ccc !important;
    cursor: not-allowed !important;
    opacity: 0.6;
}

.review-btn:disabled:hover,
.review-btn.disabled:hover {
    transform: none !important;
    box-shadow: none !important;
}

.payment-summary {
    margin-top: 20px;
    background: #fdfdfd;
    border-top: 1px solid #eee;
    padding: 15px;
    border-radius: 10px;
    font-size: 14px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}

.summary-row.total {
    font-size: 16px;
    color: #e63946;
}

.review-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.review-card {
    background: white;
    width: 400px;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: scale(0.95);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }
}

.review-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.review-header h3 {
    margin: 0;
    font-size: 18px;
}

.rating-stars {
    margin: 15px 0;
    font-size: 28px;
    color: #ddd;
    cursor: pointer;
    user-select: none;
    display: flex;
}

.rating-stars .star:hover,
.rating-stars .star.active {
    color: #ffcc00;
}

.review-text {
    width: 100%;
    height: 90px;
    resize: none;
    padding: 10px;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-size: 14px;
    outline: none;
}

.review-text:focus {
    border-color: #ff6b6b;
}

.send-review-btn {
    margin-top: 15px;
    width: 100%;
    padding: 10px;
    background: linear-gradient(135deg, #ff6b6b, #ff4b4b);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 15px;
    cursor: pointer;
    transition: 0.2s;
}

.send-review-btn:hover {
    box-shadow: 0 4px 12px rgba(255, 107, 107, 0.3);
}

.status-shipping {
    background: #cce5ff;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 500;
    color: #004085;
}

.status-delivered {
    background: #d4edda;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 500;
    color: #155724;
}

.status-cancelled {
    background: #f8d7da;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 500;
    color: #721c24;
}

.rating-stars .star {
  font-size: 24px;
  color: #ccc;
  cursor: pointer;
  transition: color 0.2s;
}

.rating-stars .star.selected {
  color: #f59e0b;
}
</style>