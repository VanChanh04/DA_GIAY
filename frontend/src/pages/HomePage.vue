<template>
      <main>
    <article>
      <section class="section hero" style="background-image: url('/src/assets/images/hero-banner.png')">
        <div class="container">
          <h2 class="h1 hero-title">Bộ Sưu Tập<strong style="color: hsl(5, 100%, 69%);">Mùa Hè Mới</strong></h2>
          <p class="hero-text">
            Hãy nhanh chóng tận dụng những lợi ích thay thế trong khi dẫn đầu các chất xúc tác cho sự thay đổi. 
            Tận dụng toàn cầu một loạt các khả năng lãnh đạo đã được mở rộng.
          </p>
          <button class="btn btn-primary">
            <span>Mua Ngay</span>
            <ion-icon name="arrow-forward-outline" aria-hidden="true"></ion-icon>
          </button>
        </div>
      </section>
      <section class="section collection">
        <div class="container">
          <ul class="collection-list has-scrollbar">
            <li>
              <div class="collection-card" style="background-image: url('/src/assets/images/collection-1.jpg')">
                <h3 class="h4 card-title" v-if="dataColllection.length > 0">{{ dataColllection[0].category_name }}</h3>
                  <div class="btn btn-secondary">
                    <router-link  v-if="dataColllection.length > 0"  :to="{ name: 'product', query: { category: dataColllection[0].id } }">Khám Phá Ngay</router-link>
                  <ion-icon name="arrow-forward-outline" aria-hidden="true"></ion-icon>
                  </div>
                  
           
              </div>
            </li>
            <li>
              <div class="collection-card" style="background-image: url('/src/assets/images/collection-2.jpg')">
                <h3 class="h4 card-title" v-if="dataColllection.length > 0">{{ dataColllection[1].category_name }}</h3>
                <a href="#" class="btn btn-secondary">
                  <router-link to="/product">Khám Phá Ngay</router-link>
                  <ion-icon name="arrow-forward-outline" aria-hidden="true"></ion-icon>
                </a>
              </div>
            </li>
            <li>
              <div class="collection-card" style="background-image: url('/src/assets/images/collection-3.jpg')">
                <h3 class="h4 card-title" v-if="dataColllection.length > 0">{{ dataColllection[2].category_name }}</h3>
                <a href="#" class="btn btn-secondary">
                  <router-link to="/product">Khám Phá Ngay</router-link>
                  <ion-icon name="arrow-forward-outline" aria-hidden="true"></ion-icon>
                </a>
              </div>
            </li>
          </ul>
        </div>
      </section>
      <section class="section product">
        <div class="container">
          <h2 class="h2 section-title">Sản phẩm Mới nhất</h2>
            <ul class="filter-list">
              <li><button class="filter-btn" :class="{ active: activeBrand === 'all' }"  @click="filterByBrand('all')">Tất cả</button></li>
              <li v-for="(brand, index) in dataBrands" :key="index"><button class="filter-btn" :class="{ active: activeBrand === brand.id }" @click="filterByBrand(brand.id)">{{ brand.brand_name }}</button></li>
            </ul>
          <ul class="product-list">
            <li class="product-item"  v-for="(filteredProduct, index) in filteredProducts" :key="index">
              <div class="product-card" tabindex="0">
                <figure class="card-banner">
                  <img v-if="filteredProduct.images && filteredProduct.images.length > 0" :src="'/src/assets/images/' + filteredProduct.images[0].url" width="312" height="350" loading="lazy" alt="Running Sneaker Shoes" class="image-contain">
                  <div class="card-badge">Mới</div>
                  <ul class="card-action-list">
                    <li class="card-action-item">
                      <button class="card-action-btn" aria-labelledby="card-label-1">
                        <ion-icon name="cart-outline"></ion-icon>
                      </button>
                      <div class="card-action-tooltip" id="card-label-1">Thêm vào giỏ hàng</div>
                    </li>
                    <li class="card-action-item">
                      <button class="card-action-btn" @click="toggleWishlist(filteredProduct.id)" aria-labelledby="card-label-2">
                        <ion-icon :name="isInWishlist(filteredProduct.id) ? 'heart' : 'heart-outline'" :style="{ color: isInWishlist(filteredProduct.id) ? '#e91e63' : '' }"></ion-icon>
                      </button>
                      <div class="card-action-tooltip" id="card-label-2">{{ isInWishlist(filteredProduct.id) ? 'Xóa khỏi yêu thích' : 'Thêm vào yêu thích' }}</div>
                    </li>
                    <li class="card-action-item" @click="goToDetail(filteredProduct.id)">
                      <button class="card-action-btn" aria-labelledby="card-label-3">
                        <ion-icon name="eye-outline">
                        </ion-icon>
                        
                      </button>
                     <router-link class="card-action-tooltip" id="card-label-3" to="/detail/1">Xem Nhanh</router-link>
                    </li>
                    <li class="card-action-item">
                      <button class="card-action-btn" aria-labelledby="card-label-4">
                        <ion-icon name="repeat-outline"></ion-icon>
                      </button>
                      <div class="card-action-tooltip" id="card-label-4">So sánh</div>
                    </li>
                  </ul>
                </figure>
                <div class="card-content">
                  <div class="card-cat">
                    <a href="#" class="card-cat-link">{{ filteredProduct.category.category_name }}</a>
                  </div>
                  <h3 class="h3 card-title" @click="goToDetail(filteredProduct.id)"><a href="#">{{ filteredProduct.product_name }}</a></h3>
                  <data class="card-price">{{ filteredProduct.sale_price }} đ</data>
                  <button class="add-to-cart">Mua ngay</button>
                </div>
              </div>
            </li>
          </ul>
        </div>
      </section>
      <section class="section cta">
        <div class="container">
          <ul class="cta-list">
            <li>
              <div class="cta-card" style="background-image: url('/src/assets/images/cta-1.jpg')">
                <p class="card-subtitle">Giày Adidas</p>
                <h3 class="h2 card-title">Khuyến mại mùa hè giảm giá 50%</h3>
                <a href="#" class="btn btn-link">
                  <span>Mua ngay</span>
                  <ion-icon name="arrow-forward-outline" aria-hidden="true"></ion-icon>
                </a>
              </div>
            </li>
            <li>
              <div class="cta-card" style="background-image: url('/src/assets/images/cta-2.jpg')">
                <p class="card-subtitle">Giày Nike</p>
                <h3 class="h2 card-title">Giúp bạn luôn thể thao</h3>
                <a href="#" class="btn btn-link">
                  <span>Mua ngay</span>
                  <ion-icon name="arrow-forward-outline" aria-hidden="true"></ion-icon>
                </a>
              </div>
            </li>
          </ul>
        </div>
      </section>
      <section class="section special">
        <div class="container">
          <div class="special-banner" style="background-image: url('/src/assets/images/special-banner.jpg')">
            <h2 class="h3 banner-title">Phiên bản xu hướng mới</h2>
            <a href="#" class="btn btn-link">
              <router-link style="color: white;" to="/product">Khám phá tất cả</router-link>
              <ion-icon name="arrow-forward-outline" aria-hidden="true"></ion-icon>
            </a>
          </div>
          <div class="special-product">
            <h2 class="h2 section-title">
              <span class="text"><div style="display: inline"></div> đặc biệt</span>
              <span class="line"></span>
            </h2>
            <ul class="has-scrollbar">
              <li class="product-item" v-for="(filteredProduct, index) in filteredProducts" :key="index">
                <div class="product-card" tabindex="0">
                  <figure class="card-banner">
                    <img v-if="filteredProduct.images && filteredProduct.images.length > 0" :src="'/src/assets/images/' + filteredProduct.images[0].url" width="312" height="350" loading="lazy" alt="Running Sneaker Shoes" class="image-contain">
                    <div class="card-badge">Mới</div>
                    <ul class="card-action-list">
                      <li class="card-action-item">
                        <button class="card-action-btn" aria-labelledby="card-label-1">
                          <ion-icon name="cart-outline"></ion-icon>
                        </button>
                        <div class="card-action-tooltip" id="card-label-1">Thêm vào giỏ hàng</div>
                      </li>
                      <li class="card-action-item">
                        <button class="card-action-btn" @click="toggleWishlist(filteredProduct.id)" aria-labelledby="card-label-2">
                          <ion-icon :name="isInWishlist(filteredProduct.id) ? 'heart' : 'heart-outline'" :style="{ color: isInWishlist(filteredProduct.id) ? '#e91e63' : '' }"></ion-icon>
                        </button>
                        <div class="card-action-tooltip" id="card-label-2">{{ isInWishlist(filteredProduct.id) ? 'Xóa khỏi yêu thích' : 'Thêm vào yêu thích' }}</div>
                      </li>
                      <li class="card-action-item" @click="goToDetail(filteredProduct.id)">
                        <button class="card-action-btn" aria-labelledby="card-label-3">
                          <ion-icon name="eye-outline"></ion-icon>
                        </button>
                        <div class="card-action-tooltip" id="card-label-3">Xem nhanh</div>
                      </li>
                      <li class="card-action-item">
                        <button class="card-action-btn" aria-labelledby="card-label-4">
                          <ion-icon name="repeat-outline"></ion-icon>
                        </button>
                        <div class="card-action-tooltip" id="card-label-4">So sánh</div>
                      </li>
                    </ul>
                  </figure>
                  <div class="card-content">
                    <div class="card-cat">
                      <a href="#" class="card-cat-link">{{ filteredProduct.category.category_name }}</a>
                    </div>
                    <h3 class="h3 card-title"><a href="#">{{ filteredProduct.product_name }}</a></h3>
                    <data class="card-price" value="">{{ filteredProduct.sale_price }} đ</data>
                    <button class="add-to-cart">Mua ngay</button>
                  </div>
                </div>
              </li>
            </ul>
          </div>
        </div>
      </section>
      <section class="section service">
        <div class="container">
          <ul class="service-list">
            <li class="service-item">
              <div class="service-card">
                <div class="card-icon">
                  <img src="../assets/images/service-1.png" width="53" height="28" loading="lazy" alt="Service icon">
                </div>
                <div>
                  <h3 class="h4 card-title">Miễn phí vận chuyển</h3>
                  <p class="card-text">Tất cả các đơn hàng trên <span>$150</span></p>
                </div>
              </div>
            </li>
            <li class="service-item">
              <div class="service-card">
                <div class="card-icon">
                  <img src="../assets/images/service-2.png" width="43" height="35" loading="lazy" alt="Service icon">
                </div>
                <div>
                  <h3 class="h4 card-title">Thanh toán nhanh</h3>
                  <p class="card-text">Thanh toán an toàn 100%</p>
                </div>
              </div>
            </li>
            <li class="service-item">
              <div class="service-card">
                <div class="card-icon">
                  <img src="../assets/images/service-3.png" width="40" height="40" loading="lazy" alt="Service icon">
                </div>
                <div>
                  <h3 class="h4 card-title">Trả hàng miễn phí</h3>
                  <p class="card-text">Hoàn tiền trong vòng 14 ngày</p>
                </div>
              </div>
            </li>
            <li class="service-item">
              <div class="service-card">
                <div class="card-icon">
                  <img src="../assets/images/service-4.png" width="40" height="40" loading="lazy" alt="Service icon">
                </div>
                <div>
                  <h3 class="h4 card-title">Hỗ trợ 24/7</h3>
                  <p class="card-text">Nhận hỗ trợ nhanh chóng</p>
                </div>
              </div>
            </li>
          </ul>
        </div>
      </section>
      <section class="section insta-post">
        <ul class="insta-post-list has-scrollbar">
          <li class="insta-post-item">
            <img src="../assets/images/insta-1.jpg" width="100" height="100" loading="lazy" alt="Instagram post" class="insta-post-banner image-contain">
            <a href="#" class="insta-post-link">
              <ion-icon name="logo-instagram"></ion-icon>
            </a>
          </li>
          <li class="insta-post-item">
            <img src="../assets/images/insta-2.jpg" width="100" height="100" loading="lazy" alt="Instagram post" class="insta-post-banner image-contain">
            <a href="#" class="insta-post-link">
              <ion-icon name="logo-instagram"></ion-icon>
            </a>
          </li>
          <li class="insta-post-item">
            <img src="../assets/images/insta-3.jpg" width="100" height="100" loading="lazy" alt="Instagram post" class="insta-post-banner image-contain">
            <a href="#" class="insta-post-link">
              <ion-icon name="logo-instagram"></ion-icon>
            </a>
          </li>
          <li class="insta-post-item">
            <img src="../assets/images/insta-4.jpg" width="100" height="100" loading="lazy" alt="Instagram post" class="insta-post-banner image-contain">
            <a href="#" class="insta-post-link">
              <ion-icon name="logo-instagram"></ion-icon>
            </a>
          </li>
          <li class="insta-post-item">
            <img src="../assets/images/insta-5.jpg" width="100" height="100" loading="lazy" alt="Instagram post" class="insta-post-banner image-contain">
            <a href="#" class="insta-post-link">
              <ion-icon name="logo-instagram"></ion-icon>
            </a>
          </li>
          <li class="insta-post-item">
            <img src="../assets/images/insta-6.jpg" width="100" height="100" loading="lazy" alt="Instagram post" class="insta-post-banner image-contain">
            <a href="#" class="insta-post-link">
              <ion-icon name="logo-instagram"></ion-icon>
            </a>
          </li>
          <li class="insta-post-item">
            <img src="../assets/images/insta-7.jpg" width="100" height="100" loading="lazy" alt="Instagram post" class="insta-post-banner image-contain">
            <a href="#" class="insta-post-link">
              <ion-icon name="logo-instagram"></ion-icon>
            </a>
          </li>
          <li class="insta-post-item">
            <img src="../assets/images/insta-8.jpg" width="100" height="100" loading="lazy" alt="Instagram post" class="insta-post-banner image-contain">
            <a href="#" class="insta-post-link">
              <ion-icon name="logo-instagram"></ion-icon>
            </a>
          </li>
        </ul>
      </section>
    </article>
  </main>
  <div id="toast" v-if="toastMessage" v-html="toastContent"></div>
</template>

<script setup>

import { ref, reactive, onMounted } from 'vue';
import axios from 'axios';
import { useRouter } from 'vue-router';
const router = useRouter();

const dataColllection = ref({});
const dataBrands = ref({});

const dataProducts = ref([]);
const filteredProducts = ref([]);
const activeBrand = ref('all');
const userWishlists = ref([]);
const userLogin = JSON.parse(localStorage.getItem('user'));
const toastContent = ref("");
const toastMessage = ref(false);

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

const collection = async () => {
  try {
    const response = await axios.get('http://localhost:8000/api/getCollection');
    
    dataColllection.value = response.data;
    console.log('dữ liệu bộ sưu tập', dataColllection.value);
  }catch (error) {
    console.log(error);
  }
}

const Brands = async () => {
  try {
    const response = await axios.get('http://localhost:8000/api/getBrands');
    dataBrands.value = response.data.slice(0, 5);
    console.log('dữ liệu Brand: ', dataBrands.value);
  } catch (error) {

  }
}
const getProduct = async () => {
  const response = await axios.get('http://localhost:8000/api/getProducts');
  dataProducts.value = response.data; 
  filteredProducts.value = dataProducts.value.slice(0, 8);
  console.log('product filter:', filteredProducts.value);
}

const getUserWishlists = async () => {
  if (!userLogin || !userLogin.id) return;
  
  try {
    const response = await axios.get('http://localhost:8000/api/get-all-wishlist', {
      params: {
        user_id: userLogin.id
      }
    });
    userWishlists.value = response.data.wishlist.map(item => item.product_id);
  } catch (error) {
    console.log('Error getting wishlists:', error);
  }
}

const isInWishlist = (productId) => {
  return userWishlists.value.includes(productId);
}

const toggleWishlist = async (productId) => {
  if (!userLogin || !userLogin.id) {
    showToast('warning', 'fa-solid fa-exclamation-triangle', 'Thông báo', 'Vui lòng đăng nhập để thêm sản phẩm vào yêu thích');
    return;
  }

  try {
    if (isInWishlist(productId)) {
      const response = await axios.delete('http://localhost:8000/api/remove-from-wishlist', {
        params: {
          user_id: userLogin.id,
          product_id: productId
        }
      });
      
      userWishlists.value = userWishlists.value.filter(id => id !== productId);
      showToast('success', 'fa-solid fa-check-circle', 'Thành công', 'Đã xóa khỏi danh sách yêu thích');
      
      window.dispatchEvent(new Event('wishlist-updated'));
    } else {
      const response = await axios.post('http://localhost:8000/api/add-to-wishlist', {
        user_id: userLogin.id,
        product_id: productId
      });
      
      userWishlists.value.push(productId);
      showToast('success', 'fa-solid fa-check-circle', 'Thành công', 'Đã thêm vào danh sách yêu thích');
      
      window.dispatchEvent(new Event('wishlist-updated'));
    }
  } catch (error) {
    console.log('Error toggling wishlist:', error);
    if (error.response && error.response.data && error.response.data.message) {
      showToast('error', 'fa-solid fa-times-circle', 'Lỗi', error.response.data.message);
    } else {
      showToast('error', 'fa-solid fa-times-circle', 'Lỗi', 'Có lỗi xảy ra, vui lòng thử lại');
    }
  }
}

function filterByBrand(brandId) {
  activeBrand.value = brandId

  if (brandId === 'all') {
    filteredProducts.value = dataProducts.value.slice(0, 8)
  } else {
    filteredProducts.value = dataProducts.value.filter(p => p.brand_id === brandId).slice(0, 8);
  }
}

function goToDetail(id) {
  router.push('/detail/' + id).then(() => {
    window.scrollTo(0, 0);
  });
}

onMounted(() => {
  collection();
  Brands();
  getProduct();
  getUserWishlists();
})

</script>

<style scoped>
.add-to-cart {
  width: 100%;
  background: var(--bittersweet);
  color: var(--white);
  margin-top: 10px;
  padding: 12px;
  border-radius: 5px;
  font-size: var(--fs-7);
  font-weight: var(--fw-500);
  transition: var(--transition-1);
}

.add-to-cart:hover {
  background: var(--salmon);

}
.card-title {
  white-space: nowrap;        
  overflow: hidden;           
  text-overflow: ellipsis;    
}
</style>