<template>
    <div class="checkout-container">
        <div class="checkout-left">
            <h3>Thông tin thanh toán</h3>
            <input type="text" v-model="inputUser.fullName" placeholder="Họ và Tên" />
            <div class="error-message" v-if="errors.name">{{ errors.name }}</div>
            <input type="email" v-model="inputUser.email" placeholder="Email" />
            <div class="error-message" v-if="errors.email">{{ errors.email }}</div>
            <input type="phone" v-model="inputUser.phone" placeholder="SĐT" />
            <div class="error-message" v-if="errors.phone">{{ errors.phone }}</div>
            <div class="location-container">
                <div class="input-group">
                    <input v-model="selectedProvince" placeholder="Tỉnh / Thành phố" />
                    <ul v-if="filteredProvinces.length" class="dropdown">
                        <li v-for="p in filteredProvinces" :key="p.code"
                            @click="() => { selectedProvince = p.name; filteredProvinces = [] }">{{ p.name }}</li>
                    </ul>
                </div>

                <div class="input-group">
                    <input v-model="selectedDistrict" placeholder="Quận / Huyện" :disabled="!selectedProvince" />
                    <ul v-if="filteredDistricts.length" class="dropdown">
                        <li v-for="d in filteredDistricts" :key="d.code"
                            @click="() => { selectedDistrict = d.name; filteredDistricts = [] }">{{ d.name }}</li>
                    </ul>
                </div>

                <div class="input-group">
                    <input v-model="selectedWard" placeholder="Phường / Xã" :disabled="!selectedDistrict" />
                    <ul v-if="filteredWards.length" class="dropdown">
                        <li v-for="w in filteredWards" :key="w.code" @click="() => { selectedWard = w.name; filteredWards = [] }">{{
                            w.name }}</li>
                    </ul>
                </div>
            </div>
            <input type="text" v-model="specific" placeholder="Địa chỉ chi tiết" />
            <input type="text" v-model="inputUser.address" placeholder="Địa chỉ" />
            <div class="error-message" v-if="errors.address">{{ errors.address }}</div>
            <textarea v-model="inputUser.note" placeholder="Ghi chú"></textarea>
        </div>

        <div class="checkout-right">
            <h3>Chi tiết thanh toán</h3>

            <div class="product-list">
                <div class="product-item" v-for="(cartItem, index) in dataCartToPay" :key="cartItem.id || index">
                    <div class="name">{{ cartItem.name }}</div>
                    <div class="qty">{{ cartItem.size }}</div>
                    <div class="qty">{{ cartItem.quantity }}</div>
                    <div class="price">{{ new Intl.NumberFormat('vi-VN').format(cartItem.price * cartItem.quantity) }}₫</div>
                </div>
            </div>

            <div class="discount-section">
                <label for="coupon">MÃ GIẢM GIÁ</label>
                <div class="coupon-row" style="position: relative;">
                    <input type="text" 
                           id="coupon" 
                           placeholder="Nhập mã giảm giá" 
                           v-model="couponCode"
                           @focus="showDropdown = true" 
                           @blur="hideDropdown"
                           :disabled="appliedVoucher || isLoading" />
                    <button @click="appliedVoucher ? removeCoupon() : applyCoupon()" 
                            :disabled="isLoading">
                        {{ appliedVoucher ? 'Gỡ' : 'Áp dụng' }}
                    </button>

                    <ul v-if="showDropdown && availableVouchers.length" class="voucher-dropdown">
                        <li v-for="voucher in availableVouchers" 
                            :key="voucher.id"
                            @mousedown.prevent="selectVoucher(voucher)"
                            class="voucher-item">
                            <div class="voucher-code">{{ voucher.code }}</div>
                            <div class="voucher-info">
                                <span class="voucher-name">{{ voucher.voucher_name }}</span>
                                <span class="voucher-discount">{{ voucher.formatted_discount }}</span>
                            </div>
                        </li>
                    </ul>
                </div>
                
                <div v-if="appliedVoucher" class="applied-voucher">
                    <div class="voucher-details">
                        <strong>{{ appliedVoucher.voucher_name }}</strong>
                        <span>{{ appliedVoucher.code }} - {{ appliedVoucher.formatted_discount }}</span>
                    </div>
                </div>
            </div>

            <div class="radio-section">
                <p>Phương thức thanh toán</p>
                <label><input type="radio" v-model="paymentMethod" value="1" name="pay" /> Thanh toán khi nhận hàng</label>
                <label><input type="radio" v-model="paymentMethod" value="2" name="pay" /> Thanh toán VNPay</label>
            </div>

            <div class="totals">
                <p><strong>Tạm tính</strong></p>
                <div class="line-item">
                    <span>Tổng tiền hàng</span>
                    <span>{{ new Intl.NumberFormat('vi-VN').format(totalOrder) }}₫</span>
                </div>
                <div v-if="discountAmount > 0" class="line-item discount-line">
                    <span>Giảm giá</span>
                    <span class="discount">-{{ new Intl.NumberFormat('vi-VN').format(discountAmount) }}₫</span>
                </div>
                <div class="line-item">
                    <span>Phí vận chuyển</span>
                    <span>{{ new Intl.NumberFormat('vi-VN').format(shipping) }}₫</span>
                </div>
            </div>

            <div class="total-final">
                <p><strong>Tổng thanh toán</strong></p>
                <h3>{{ new Intl.NumberFormat('vi-VN').format(finalTotal) }}₫</h3>
            </div>

            <button class="checkout-btn" 
                    @click="handlePayment" 
                    :disabled="isLoading || !isFormValid">
                {{ isLoading ? 'Đang xử lý...' : 'Thanh Toán' }}
            </button>
        </div>
    </div>
    <div id="toast" v-if="toastMessage" v-html="toastContent"></div>
</template>

<script setup>
import { ref, onMounted, watch, computed } from 'vue';
import axios from 'axios';
import { useRouter } from 'vue-router';

const provinces = ref([])
const filteredProvinces = ref([])
const filteredDistricts = ref([])
const filteredWards = ref([])

const selectedProvince = ref('');
const selectedDistrict = ref('');
const selectedWard = ref('');
const specific = ref('');

const dataCartToPay = ref([]);
const userlogin = JSON.parse(localStorage.getItem('user'));
const dataVouchers = ref([]);
const showDropdown = ref(false);
const couponCode = ref('');
const appliedVoucher = ref(null);
const discountAmount = ref(0);
const totalOrder = ref(0);
const toastContent = ref("");
const toastMessage = ref(false);
const paymentMethod = ref('1');
const shipping = ref(20000);
const isLoading = ref(false);

const inputUser = ref({
    fullName: '',
    email: '',
    address: '',
    phone: '',
    note: ''
});

const router = useRouter();

const errors = ref({
    name: '',
    email: '',
    phone: '',
    address: '',
});

const availableVouchers = computed(() => {
    return dataVouchers.value.filter(voucher => 
        voucher.is_usable && 
        voucher.min_order_amount <= totalOrder.value &&
        voucher.code.toLowerCase().includes(couponCode.value.toLowerCase())
    );
});

const finalTotal = computed(() => {
    return Math.max(0, totalOrder.value - discountAmount.value + shipping.value);
});

const isFormValid = computed(() => {
    return inputUser.value.fullName && 
           inputUser.value.email && 
           inputUser.value.phone && 
           inputUser.value.address;
});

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
    
    setTimeout(() => {
        toastMessage.value = false;
    }, 3000);
}

const getDataCartToPay = async () => {
    try {
        const response = await axios.get('http://localhost:8000/api/getCartToPay', {
            params: {
                user_id: userlogin.id,
            }
        });
        
        if (response.data.success) {
            dataCartToPay.value = response.data.data;
        } else {
            dataCartToPay.value = response.data.data || [];
        }
        
        console.log('Dữ liệu giỏ hàng tới thanh toán:', dataCartToPay.value);
        
        totalOrder.value = dataCartToPay.value.reduce((total, item) => {
            return total + (item.quantity * item.price);
        }, 0);
        
    } catch (error) {
        console.error('Lỗi lấy cart to pay:', error);
        showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Không thể lấy thông tin giỏ hàng');
    }
}

const getVouchers = async () => {
    try {
        const response = await axios.get('http://localhost:8000/api/getVouchers');
        dataVouchers.value = response.data.datavouchers || response.data.data || [];
        console.log('Danh sách vouchers:', dataVouchers.value);
    } catch (error) {
        console.error('Lỗi lấy vouchers:', error);
        dataVouchers.value = [];
    }
}

const checkAppliedVoucher = async () => {
    try {
        const response = await axios.get('http://localhost:8000/api/getVoucherById', {
            params: {
                user_id: userlogin.id,
            }
        });
        
        if (response.data.success && response.data.data) {
            appliedVoucher.value = response.data.data;
            couponCode.value = appliedVoucher.value.code;
            calculateDiscountAmount();
        } else {
            appliedVoucher.value = null;
            discountAmount.value = 0;
        }
    } catch (error) {
        console.error('Lỗi check applied voucher:', error);
        appliedVoucher.value = null;
        discountAmount.value = 0;
    }
}

const calculateDiscountAmount = () => {
    if (!appliedVoucher.value) {
        discountAmount.value = 0;
        return;
    }

    const voucher = appliedVoucher.value;
    let discount = 0;

    if (totalOrder.value >= voucher.min_order_amount) {
        if (voucher.discount_type == 1) {
            discount = (totalOrder.value * voucher.discount_value) / 100;
            if (voucher.max_discount_amount) {
                discount = Math.min(discount, voucher.max_discount_amount);
            }
        } else if (voucher.discount_type == 2) {
            discount = voucher.discount_value;
            if (voucher.max_discount_amount) {
                discount = Math.min(discount, voucher.max_discount_amount);
            }
        } else if (voucher.discount_type == 3) {
            discount = Math.min(voucher.discount_value, shipping.value);
        }
    }

    discountAmount.value = discount;
}

const getDataUser = async () => {
    try {
        const response = await axios.get('http://localhost:8000/api/getUserLogin', {
            params: {
                user_id: userlogin.id,
            }
        });
        
        const userData = response.data.data;
        inputUser.value = {
            fullName: userData.name_user || '',
            phone: userData.phone || '',
            email: userData.email || '',
            address: userData.address || ''
        };
    } catch (error) {
        console.error('Lỗi lấy thông tin user:', error);
    }
}

const selectVoucher = (voucher) => {
    couponCode.value = voucher.code;
    showDropdown.value = false;
    applyCoupon();
}

const hideDropdown = () => {
    setTimeout(() => {
        showDropdown.value = false;
    }, 200);
}

const validateVoucher = async (voucherCode) => {
    try {
        const response = await axios.post('http://localhost:8000/api/validateVoucher', {
            code: voucherCode,
            order_amount: totalOrder.value
        });
        return response.data;
    } catch (error) {
        throw new Error(error.response?.data?.message || 'Lỗi validate voucher');
    }
}

const applyVoucherToCart = async (voucherCode) => {
    try {
        const response = await axios.post('http://localhost:8000/api/applyVoucher', {
            user_id: userlogin.id,
            code: voucherCode,
            order_amount: totalOrder.value
        });
        return response.data;
    } catch (error) {
        const response = await axios.post('http://localhost:8000/api/addVoucher', {
            user_id: userlogin.id,
            couponCode: voucherCode,
        });
        return response.data;
    }
}

const applyCoupon = async () => {
    if (!couponCode.value.trim()) {
        showToast('warning', 'fas fa-exclamation-triangle', 'Cảnh báo', 'Vui lòng nhập mã giảm giá');
        return;
    }

    if (appliedVoucher.value) {
        showToast('info', 'fas fa-info-circle', 'Thông báo', 'Đã có mã giảm giá được áp dụng');
        return;
    }

    isLoading.value = true;
    try {
        await validateVoucher(couponCode.value.trim());
        await applyVoucherToCart(couponCode.value.trim());
        await checkAppliedVoucher();
        
        showToast('success', 'fa-solid fa-check-circle', 'Thành công', 'Áp dụng mã giảm giá thành công!');
    } catch (error) {
        console.error('Lỗi áp dụng voucher:', error);
        showToast('error', 'fas fa-exclamation-circle', 'Lỗi', error.message || error.response?.data?.message);
        couponCode.value = '';
    } finally {
        isLoading.value = false;
    }
}

const removeCoupon = async () => {
    try {
        await axios.post('http://localhost:8000/api/removeVoucher', {
            user_id: userlogin.id
        });
        
        appliedVoucher.value = null;
        discountAmount.value = 0;
        couponCode.value = '';
        
        showToast('info', 'fas fa-info-circle', 'Thông báo', 'Đã gỡ mã giảm giá');
    } catch (error) {
        console.error('Lỗi gỡ voucher:', error);
        appliedVoucher.value = null;
        discountAmount.value = 0;
        couponCode.value = '';
    }
}

const handlePayment = async () => {
    if (!isFormValid.value) {
        showToast('warning', 'fas fa-exclamation-triangle', 'Cảnh báo', 'Vui lòng điền đầy đủ thông tin');
        return;
    }

    isLoading.value = true;
    
    try {
        const orderData = {
            user_id: userlogin.id,
            total_amount: finalTotal.value,
            payment_method: paymentMethod.value,
            note: inputUser.value.note,
            consignee: inputUser.value.fullName,
            email: inputUser.value.email,
            phone: inputUser.value.phone,
            address: inputUser.value.address
        };

        let response;
        if (paymentMethod.value === '1') {
            response = await axios.post('http://localhost:8000/api/addOder', orderData);
        } else {
            response = await axios.post('http://localhost:8000/api/addOder-VnPay', orderData);
        }

        const orderId = response.data.data.order.id;
        console.log('Đặt hàng thành công:', response.data.data);
        
        showToast('success', 'fa-solid fa-check-circle', 'Thành công', response.data.message);

        setTimeout(() => {
            toastMessage.value = false;
            if (paymentMethod.value === '2' && response.data.data.vnPayUrl) {
                window.location.href = response.data.data.vnPayUrl;
            } else {
                router.push({ name: 'ordersuccess', params: { orderId } });
            }
        }, 2000);

    } catch (error) {
        console.error('Lỗi thanh toán:', error);
        
        const responseErrors = error.response?.data?.errors || {};
        errors.value = {
            name: responseErrors.consignee?.[0] || '',
            email: responseErrors.email?.[0] || '',
            phone: responseErrors.phone?.[0] || '',
            address: responseErrors.address?.[0] || '',
        };

        showToast(
            'error',
            'fas fa-exclamation-circle',
            'Thất bại',
            error.response?.data?.message || 'Có lỗi xảy ra khi đặt hàng'
        );
    } finally {
        isLoading.value = false;
    }
}

watch(totalOrder, () => {
    if (appliedVoucher.value) {
        calculateDiscountAmount();
    }
});

onMounted(async () => {
    try {
        const res = await fetch('https://provinces.open-api.vn/api/?depth=3');
        provinces.value = await res.json();
        
        await Promise.all([
            getDataCartToPay(),
            getVouchers(),
            getDataUser()
        ]);
        
        await checkAppliedVoucher();
    } catch (error) {
        console.error('Lỗi khởi tạo:', error);
        showToast('error', 'fas fa-exclamation-circle', 'Lỗi', 'Không thể tải dữ liệu ban đầu');
    }
});

watch([selectedProvince, selectedDistrict, selectedWard, specific], () => {
    const addressParts = [specific.value, selectedWard.value, selectedDistrict.value, selectedProvince.value]
        .filter(part => part && part.trim())
        .join(', ');
    inputUser.value.address = addressParts;
});

watch(selectedProvince, (val) => {
    if (!val) return filteredProvinces.value = [];
    filteredProvinces.value = provinces.value.filter(p =>
        p.name.toLowerCase().includes(val.toLowerCase())
    );
});

watch(selectedDistrict, (val) => {
    if (!val) return filteredDistricts.value = [];
    const prov = provinces.value.find(p => p.name === selectedProvince.value);
    if (!prov) return filteredDistricts.value = [];
    
    filteredDistricts.value = prov.districts.filter(d =>
        d.name.toLowerCase().includes(val.toLowerCase())
    );
});

watch(selectedWard, (val) => {
    if (!val) return filteredWards.value = [];
    const prov = provinces.value.find(p => p.name === selectedProvince.value);
    const dist = prov?.districts.find(d => d.name === selectedDistrict.value);
    if (!dist) return filteredWards.value = [];
    
    filteredWards.value = dist.wards.filter(w =>
        w.name.toLowerCase().includes(val.toLowerCase())
    );
});
</script>

<style scoped>
* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #fff;
    margin: 0;
    padding: 40px;
    color: #333;
}

.checkout-container {
    display: flex;
    max-width: 1200px;
    margin: 0 auto;
    gap: 40px;
}

/* Form bên trái */
.checkout-left {
    width: 50%;
}

.checkout-left h3 {
    color: #f25454;
    margin-bottom: 20px;
}

.checkout-left input,
.checkout-left textarea {
    width: 100%;
    padding: 12px;
    margin-bottom: 15px;
    border: 1.5px solid #ccc;
    border-radius: 6px;
    font-size: 14px;
}

.checkout-left textarea {
    resize: vertical;
    height: 80px;
}

/* Chi tiết thanh toán bên phải */
.checkout-right {
    width: 50%;
    background: #fdfdfd;
    border: 1px solid #eee;
    padding: 20px;
    border-radius: 8px;
}

.checkout-right h3 {
    color: #ef3f3e;
    font-size: 18px;
    margin-bottom: 16px;
    font-weight: 600;
}

.product-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.product-item {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    font-size: 14px;
    border-bottom: 1px solid #eee;
    padding-bottom: 6px;
}

.product-item .name {
    width: 50%;
    font-weight: 500;
}

.product-item .qty {
    width: 15%;
    text-align: center;
}

.product-item .price {
    width: 35%;
    text-align: right;
}

.divider {
    height: 1px;
    background-color: #ddd;
    margin: 20px 0;
}

.discount-code h4 {
    color: #ef3f3e;
    font-size: 16px;
    font-weight: 600;
}

/* Mã giảm giá */
.discount-section {
    margin-top: 20px;
    margin-bottom: 20px;
}

.discount-section label {
    display: block;
    font-weight: bold;
    color: #f25454;
    margin-bottom: 5px;
}

.coupon-row {
    display: flex;
    gap: 10px;
}

.coupon-row input {
    flex: 1;
    padding: 8px;
    border-radius: 4px;
    border: 1px solid #ccc;
    font-size: 14px;
}

.coupon-row button {
    background-color: #f25454;
    color: #fff;
    border: none;
    padding: 8px 16px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
}

/* Radio chọn */
.radio-section {
    margin-bottom: 20px;
}

.radio-section p {
    font-weight: bold;
    color: #f25454;
    margin-bottom: 8px;
}

.radio-section label {
    display: block;
    margin-bottom: 6px;
    font-size: 14px;
}

/* Tổng kết */
.totals {
    font-size: 14px;
    margin-bottom: 20px;
}

.line-item {
    display: flex;
    justify-content: space-between;
    margin: 4px 0;
}

.discount {
    color: red;
    text-decoration: line-through;
}

/* Tổng cuối */
.total-final {
    margin-bottom: 20px;
}

.total-final h3 {
    font-size: 24px;
    color: #000;
    margin: 10px 0 0;
}

/* Nút thanh toán */
.checkout-btn {
    background-color: #f25454;
    color: white;
    padding: 14px 20px;
    width: 100%;
    border: none;
    border-radius: 6px;
    font-size: 16px;
    cursor: pointer;
}

.location-container {
    display: flex;
    gap: 10px;
}

.input-group {
    position: relative;
    width: 100%;
}

.input-group input {
    width: 100%;
    padding: 8px 10px;
    border: 1px solid #ccc;
    border-radius: 4px;
}

.dropdown {
    position: absolute;
    top: 105%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #ccc;
    border-top: none;
    max-height: 200px;
    overflow-y: auto;
    z-index: 1000;
    list-style: none;
    margin: 0;
    padding: 0;
}

.dropdown li {
    padding: 8px 10px;
    cursor: pointer;
}

.dropdown li:hover {
    background-color: #f2f2f2;
}

.voucher-dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    background: white;
    border: 1px solid #ddd;
    width: 100%;
    max-height: 200px;
    overflow-y: auto;
    z-index: 10;
    list-style: none;
    padding: 0;
    margin: 4px 0 0;
}

.voucher-dropdown li {
    padding: 8px;
    cursor: pointer;
}

.voucher-dropdown li:hover {
    background: #f0f0f0;
}

.error-message {
    color: red;
    font-size: 13px;
    margin-bottom: 6px;
}
</style>