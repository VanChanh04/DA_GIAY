<template>
  <section class="products-section">
    <div class="container">
      <div class="products-container">
        <!-- Sidebar -->
        <aside class="sidebar">
          <!-- Price Filter -->
          <div class="filter-section">
            <h3 class="filter-title">Khoảng giá</h3>
            <div class="price-range">
              <div class="price-inputs">
                <input type="number" class="price-input" v-model="filterPrice.filterMinPrice" placeholder="Từ" min="0">
                <input type="number" class="price-input" v-model="filterPrice.filterMaxPrice" placeholder="Đến" min="0">
              </div>
              <!-- <input type="range" class="price-slider" v-model="filterPrice.avgFilterPrice" min="0" :max="filterPrice.filterMinPrice"> -->
            </div>
          </div>

          <!-- Category Filter -->
          <div class="filter-section">
            <h3 class="filter-title">Danh mục</h3>
            <ul class="category-list">
              <li class="category-item" v-for="(item_category, index) in dataCategories" :key="index">
                <input type="checkbox" :value="item_category.id" :id="'category_' + item_category.id"
                  v-model="selectedCategory" class="category-checkbox">
                <label :for="'category_' + item_category.id" class="category-label">{{ item_category.category_name
                }}</label>
              </li>
            </ul>
          </div>

          <!-- Brand Filter -->
          <div class="filter-section">
            <h3 class="filter-title">Thương hiệu</h3>
            <ul class="category-list">
              <li class="category-item" v-for="(item_brand, index) in dataBrands" :key="index">
                <input type="checkbox" :value="item_brand.id" v-model="selectedBrand" :id="'brand_' + item_brand.id"
                  class="category-checkbox">
                <label :for="'brand_' + item_brand.id" class="category-label">{{ item_brand.brand_name }}</label>
              </li>
            </ul>
          </div>
        </aside>

        <!-- Products Content -->
        <div class="products-content">
          <div class="products-header">
            <h2 class="products-title">Tất cả sản phẩm</h2>
            <select v-model="filterPrice.arrange" class="sort-select">
              <option value="">Sắp xếp theo</option>
              <option value="1">Giá thấp đến cao</option>
              <option value="2">Giá cao đến thấp</option>
            </select>
          </div>

          <div class="products-grid">
            <p v-if="filterProducts.length === 0" class="no-products-message">
              <i class="fas fa-box-open"></i>
              Không tìm thấy sản phẩm nào phù hợp
            </p>
            <!-- Product 1 -->
            <article class="product-card" v-for="(item_product, index) in filterProducts" :key="index">
              <div class="card-banner">
                <span class="card-badge">-20%</span>
                <img :src="'../src/assets/images/' + item_product.images[0].url" alt="Nike Air Max" class="product-img">
                <div class="card-actions">
                  <button class="action-btn" :class="{wishlist: isInWishlist(item_product.id)}" @click="addWishlist(item_product.id)">♡</button>
                  <button class="action-btn" @click="goToDetail(item_product.id)">👁</button>
                  <button class="action-btn">⚖</button>
                </div>
              </div>
              <div class="card-content">
                <p class="card-category">{{ item_product.category.category_name }}</p>
                <h3 class="card-title" @click="goToDetail(item_product.id)">{{ item_product.product_name }}</h3>
                <div class="card-price">
                  <span class="current-price">{{ item_product.sale_price }}₫</span>
                  <span class="old-price">{{ item_product.price_original }}₫</span>
                </div>
                <button class="add-to-cart">Mua Ngay</button>
              </div>
            </article>
          </div>
        </div>
      </div>
    </div>
  </section>
  <div id="toast" v-if="toastMessage" v-html="toastContent"></div>
</template>

<script setup>
import { ref, onMounted, reactive } from 'vue';
import axios from 'axios';
import { useRoute, useRouter } from 'vue-router';
import { watch } from 'vue';

const dataCategories = ref({});
const dataBrands = ref({});
const dataProducts = ref({});
const route = useRoute();
const router = useRouter();
const filterProducts = ref([]);
const toastContent = ref("");
const toastMessage = ref(false);
const dataWishlist = ref([]);
const filterPrice = reactive({
  filterMinPrice: '',
  filterMaxPrice: '',
  arrange: '',
});
const userLogin = JSON.parse(localStorage.getItem('user'));
const keyword = ref(route.query.keyword || '');
const selectedCategory = ref(
  Array.isArray(route.query.category)
    ? route.query.category.map(Number)
    : route.query.category
      ? [Number(route.query.category)]
      : []
);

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

const selectedBrand = ref([]);
console.log('đay là id cate', selectedCategory.value);

const getAllCategories = async () => {
  try {
    const response = await axios.get('http://127.0.0.1:8000/api/getAllCategories');
    dataCategories.value = response.data;
  } catch (error) {
    console.log(error);
  }
}

const getAllBrands = async () => {
  try {
    const response = await axios.get('http://127.0.0.1:8000/api/getAllBrands');
    dataBrands.value = response.data;
  } catch (error) {
    console.log(error);
  }
}

const getAllOrSearchPro = async () => {
  try {
    const response = await axios.get('http://127.0.0.1:8000/api/getAllOrSearchPro', {
      params: { keyword: keyword.value }
    });
    filterProducts.value = response.data;
  } catch (error) {
    console.log(error);
  }
}


const filteredPros = async () => {
  try {
    const response = await axios.get('http://localhost:8000/api/filteredProduct', {
      params: {
        categories: selectedCategory.value,
        brands: selectedBrand.value
      }

    });
    console.log('Gửi categories:', selectedCategory.value);
    console.log('Gửi brands:', selectedBrand.value);
    console.log('Gửi categories:', selectedCategory.value);
    console.log('Gửi brands:', selectedBrand.value);

    dataProducts.value = response.data;

    const min = filterPrice.filterMinPrice;
    const max = filterPrice.filterMaxPrice;
    const arrPrice = filterPrice.arrange;

    if (min > 0 || max > 0) {
      dataProducts.value = products.filter(p => {
        return p.sale_price >= min && p.sale_price <= max;
      });
    }

    if (arrPrice === '1') {
      dataProducts.value.sort((a, b) => a.sale_price - b.sale_price);
    } else if (arrPrice === '2') {
      dataProducts.value.sort((a, b) => b.sale_price - a.sale_price);
    }


    filterProducts.value = dataProducts.value;
  } catch (error) {
    console.log(error)
  }
}

function goToDetail(id) {
  router.push('/detail/' + id).then(() => {
    window.scrollTo(0, 0);
  });
}

const addWishlist = async (productId) => {
  try {
    if (userLogin) {
      const response = await axios.post('http://localhost:8000/api/add-wishlist', {
        user_id: userLogin.id,
        product_id: productId
      });

      if (response.data.success === true) {
        showToast('success', 'fa-solid fa-check-circle', 'Thành công', response.data.message);
      } else {
        showToast('success', 'fa-solid fa-check-circle', 'Thành công', response.data.message);
      }
      setTimeout(() => {
        toastMessage.value = false;
      }, 3000);
    } else {
      showToast('error', 'fas fa-exclamation-circle', 'Thất bại', 'Cần phải đăng nhập');
      setTimeout(() => {
        toastMessage.value = false;
      }, 3000);
    }
  } catch (error) {
    console.log(error);
  }
}

const btnWishlist = async () => {
  try {
    const response = await axios.get('http://localhost:8000/api/btn-wishlist', {
      params: {
        user_id: userLogin.id
      }
    });
    dataWishlist.value = response.data;
    console.log('đây là dữ liệu wishlist', dataWishlist.value);
    
  }catch (error) {
    console.log(error);
  }
}
const isInWishlist = (productId) => {
    return dataWishlist.value.some(item => item.product_id === productId);
  };
onMounted(() => {
  keyword.value = route.query.keyword || '';
  getAllCategories();
  getAllBrands();
  getAllOrSearchPro();
  filteredPros();
  btnWishlist();
});

watch(() => route.query.keyword, (newVal) => {
  keyword.value = newVal || '';
  getAllOrSearchPro();
});

watch([selectedCategory, selectedBrand, () => filterPrice.filterMaxPrice, () => filterPrice.filterMinPrice, () => filterPrice.arrange], () => {
  filteredPros();
});
</script>


<style scoped>
.container {
  max-width: 1280px;
  margin-inline: auto;
}

.logo {
  font-size: var(--fs-3);
  font-weight: var(--fw-700);
  color: var(--bittersweet);
  font-family: var(--ff-josefin-sans);
}

.nav-menu {
  display: none;
}

.products-section {
  padding-block: 40px;
}

.products-container {
  display: grid;
  grid-template-columns: 1fr;
  gap: 30px;
}

.sidebar {
  background: var(--cultured);
  padding: 30px 20px;
  border-radius: 10px;
  height: fit-content;
}

.filter-section {
  margin-bottom: 30px;
}

.filter-title {
  font-size: var(--fs-5);
  font-weight: var(--fw-600);
  color: var(--rich-black-fogra-29);
  margin-bottom: 15px;
  font-family: var(--ff-josefin-sans);
}

.price-range {
  margin-bottom: 20px;
}

.price-inputs {
  display: flex;
  gap: 10px;
  margin-bottom: 15px;
}

.price-input {
  flex: 1;
  padding: 10px;
  border: 1px solid var(--gainsboro);
  border-radius: 5px;
  font-size: var(--fs-7);
}

.price-slider {
  width: 100%;
  height: 5px;
  background: var(--gainsboro);
  border-radius: 5px;
  outline: none;
}

.price-slider::-webkit-slider-thumb {
  -webkit-appearance: none;
  width: 20px;
  height: 20px;
  background: var(--bittersweet);
  border-radius: 50%;
  cursor: pointer;
}

.category-list {
  list-style: none;
}

.category-item {
  margin-bottom: 10px;
}

.category-checkbox {
  display: none;
}

.category-label {
  display: flex;
  align-items: center;
  cursor: pointer;
  font-size: var(--fs-7);
  color: var(--onyx);
  transition: var(--transition-1);
}

.category-label::before {
  content: '';
  width: 18px;
  height: 18px;
  border: 2px solid var(--gainsboro);
  border-radius: 3px;
  margin-right: 10px;
  transition: var(--transition-1);
}

.category-checkbox:checked+.category-label::before {
  background: var(--bittersweet);
  border-color: var(--bittersweet);
}

.category-label:hover {
  color: var(--bittersweet);
}

.products-content {
  display: flex;
  flex-direction: column;
}

.products-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
  flex-wrap: wrap;
  gap: 15px;
}

.products-title {
  font-size: var(--fs-2);
  font-weight: var(--fw-600);
  color: var(--rich-black-fogra-29);
}

.sort-select {
  padding: 10px 15px;
  border: 1px solid var(--gainsboro);
  border-radius: 5px;
  font-size: var(--fs-7);
  background: var(--white);
}

.products-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 30px;
}

.product-card {
  background: var(--white);
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 5px 15px hsla(0, 0%, 0%, 0.1);
  transition: var(--transition-2);
}

.product-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px hsla(0, 0%, 0%, 0.15);
}

.card-banner {
  height: 280px;
}

.product-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: var(--transition-2);
}

.product-card:hover .product-img {
  transform: scale(1.1);
}

.card-badge {
  top: 15px;
  left: 15px;
  padding: 5px 12px;
  border-radius: 20px;
  font-size: var(--fs-8);
  font-weight: var(--fw-500);
}

.card-actions {
  position: absolute;
  top: 15px;
  right: -50px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  opacity: 0;
  transition: var(--transition-1);
}

.product-card:hover .card-actions {
  right: 15px;
  opacity: 1;
}

.action-btn {
  width: 40px;
  height: 40px;
  background: var(--white);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--rich-black-fogra-29);
  font-size: 18px;
  transition: var(--transition-1);
}

.action-btn:hover {
  background: var(--bittersweet);
  color: var(--white);
}
.action-btn.wishlist {
  background: var(--bittersweet);
  color: var(--white);
}

.card-content {
  padding: 20px;
}

.card-category {
  font-size: var(--fs-8);
  color: var(--onyx);
  text-transform: uppercase;
  margin-bottom: 8px;
  font-family: var(--ff-roboto);
}

.card-title {
  font-size: var(--fs-6);
  font-weight: var(--fw-600);
  color: var(--rich-black-fogra-29);
  margin-bottom: 12px;
  line-height: 1.3;

  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.card-price {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 15px;
  justify-content: center;
}

.current-price {
  font-size: var(--fs-5);
  font-weight: var(--fw-700);
  color: var(--bittersweet);
}

.old-price {
  font-size: var(--fs-7);
  color: var(--gray-x-11-gray);
  text-decoration: line-through;
}

.add-to-cart {
  width: 100%;
  background: var(--bittersweet);
  color: var(--white);
  padding: 12px;
  border-radius: 5px;
  font-size: var(--fs-7);
  font-weight: var(--fw-500);
  transition: var(--transition-1);
}

.add-to-cart:hover {
  background: var(--salmon);
}

.menu-toggle {
  display: block;
  background: var(--bittersweet);
  color: var(--white);
  padding: 8px 12px;
  border-radius: 5px;
  font-size: 20px;
}

@media (min-width: 768px) {
  .products-container {
    grid-template-columns: 1fr 2fr;
  }

  .products-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .sidebar {
    position: sticky;
    top: 120px;
  }
}

@media (min-width: 992px) {
  .products-container {
    grid-template-columns: 1fr 3fr;
  }

  .products-grid {
    grid-template-columns: repeat(3, 1fr);
  }

  .menu-toggle {
    display: none;
  }

  .nav-menu {
    display: flex;
    gap: 30px;
  }

  .nav-link {
    color: var(--rich-black-fogra-29);
    font-weight: var(--fw-500);
    transition: var(--transition-1);
  }

  .nav-link:hover {
    color: var(--bittersweet);
  }
}

@media (min-width: 1200px) {
  .card-banner {
    height: 320px;
  }
}

.no-products-message {
  text-align: center;
  padding: 50px 20px;
  font-size: 20px;
  color: #999;
  background-color: #f9f9f9;
  border-radius: 10px;
  border: 1px dashed #ccc;
  margin-top: 40px;
}

.no-products-message i {
  font-size: 40px;
  display: block;
  margin-bottom: 10px;
  color: #ccc;
}
</style>