<template>
  <section class="wishlist-section">
  <div class="container">
    <h2>Sản phẩm yêu thích</h2>
    <div class="wishlist-items">
      <div class="wishlist-item" v-for="(wishlist, index) in dataWishlist" :key="index">
        <img :src="'/src/assets/images/'+ wishlist.product.images[0].url" alt="Sản phẩm 1" />
        <div class="item-info">
          <h3>{{ wishlist.product.product_name }}</h3>
          <p class="price">{{ wishlist.product.sale_price }}₫</p>
          <div class="buttons">
            <button @click="goToDetailPage(wishlist.product_id)" class="btn-add">Mua sản phẩm</button>
            <button @click="deleteWishlist(wishlist.product_id)" class="btn-remove">Xóa</button>
          </div>
        </div>
      </div>
    </div>
    <div v-if="!userLogin" class="empty-box">
        <p>Bạn cần đăng nhập để xem sản phẩm yêu thích.</p>
      </div>

      <div v-else-if="dataWishlist.length === 0" class="empty-box">
        <p>Bạn chưa có sản phẩm yêu thích nào.</p>
      </div>
  </div>
</section>
<div id="toast" v-if="toastMessage" v-html="toastContent"></div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import axios from 'axios';
import { useRouter } from 'vue-router';

const dataWishlist = ref([]);
const userLogin = JSON.parse(localStorage.getItem('user'));
const toastContent = ref("");
const toastMessage = ref(false);
const router = useRouter();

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
    setTimeout(() => {
        toastMessage.value = false;
    }, 3000);
}

const getAllWishlist = async () => {
  if (!userLogin || !userLogin.id) return;
  
  try {
    const response = await axios.get('http://localhost:8000/api/get-all-wishlist', {
      params: {
        user_id: userLogin.id
      }
    });
    dataWishlist.value = response.data.wishlist;
    console.log('tất cả sp yêu thích: ', dataWishlist.value);
  }catch (error) {
    console.log(error);
  }
}

const deleteWishlist = async (productId)=> {
  try{
    const response = await axios.delete('http://localhost:8000/api/delete-wishlist', {
      params: {
        user_id: userLogin.id,
        product_id: productId
      }
    });
    
    getAllWishlist();
    showToast('success', 'fa-solid fa-check-circle', 'Thành công', response.data.message);
    
    window.dispatchEvent(new Event('wishlist-updated'));
  }catch(error) {
    console.log(error);
    showToast('error', 'fa-solid fa-times-circle', 'Lỗi', 'Có lỗi xảy ra khi xóa sản phẩm');
  }
}

const goToDetailPage = (productId) => {
  setTimeout(()=> {
    router.push('/detail/' + productId).then(()=> {
      window.scrollTo(0, 0);
    })
  });
}

onMounted(()=> {
  getAllWishlist();
});
</script>

<style scoped>
.wishlist-section {
  padding: 40px 20px;
  background: #f9f9f9;
}

.wishlist-section .container {
  max-width: 1200px;
  margin: 0 auto;
}

.wishlist-section h2 {
  font-size: 28px;
  margin-bottom: 20px;
  text-align: center;
}

.wishlist-items {
  display: flex;
  flex-wrap: wrap;
  gap: 20px;
  justify-content: center;
}

.wishlist-item {
  background: #fff;
  border: 1px solid #eee;
  border-radius: 8px;
  padding: 15px;
  width: 280px;
  box-shadow: 0 2px 5px rgba(0,0,0,0.05);
  display: flex;
  flex-direction: column;
  align-items: center;
  transition: all 0.3s ease;
}

.wishlist-item:hover {
  transform: translateY(-5px);
  box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.wishlist-item img {
  width: 100%;
  height: auto;
  border-radius: 6px;
}

.item-info {
  text-align: center;
  margin-top: 15px;
}

.item-info h3 {
  font-size: 18px;
  margin-bottom: 10px;
}

.item-info .price {
  color: #e91e63;
  font-weight: bold;
  margin-bottom: 10px;
}

.buttons {
  display: flex;
  gap: 10px;
  justify-content: center;
}

.buttons button {
  padding: 8px 12px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 14px;
}

.btn-add {
  background-color: #4caf50;
  color: white;
}

.btn-remove {
  background-color: #f44336;
  color: white;
}

.empty-box {
  text-align: center;
  padding: 40px;
  background: #fff;
  border: 1px dashed #ccc;
  border-radius: 8px;
  color: #555;
  font-size: 16px;
  margin-top: 20px;
}
</style>