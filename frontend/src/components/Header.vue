<template>
  <header class="header" data-header v-if="!isAdminRoute">
    <div class="container">
      <div class="overlay" data-overlay></div>
      <a href="#" class="logo">
        <img src="../assets/images/logo_ngang.png" width="160" height="50" alt="Footcap logo">
      </a>
      <button class="nav-open-btn" data-nav-open-btn aria-label="Open Menu">
        <ion-icon name="menu-outline"></ion-icon>
      </button>
      <nav class="navbar" data-navbar>
        <button class="nav-close-btn" data-nav-close-btn aria-label="Close Menu">
          <ion-icon name="close-outline"></ion-icon>
        </button>
        <a href="#" class="logo">
          <img src="../assets/images/logo_ngang.png" width="190" height="50" alt="Footcap logo">
        </a>
        <ul class="navbar-list">
          <li class="navbar-item"><router-link to="/" class="navbar-link">Trang Chủ</router-link></li>
          <li class="navbar-item"><router-link to="/about" class="navbar-link">Giới Thiệu</router-link></li>
          <li class="navbar-item"><router-link to="/product" class="navbar-link">Sản Phẩm</router-link></li>
          <li class="navbar-item"><router-link to="/blog" class="navbar-link">Bài Viết</router-link></li>
          <li class="navbar-item"><router-link to="/contact" class="navbar-link">Liên Hệ</router-link></li>
        </ul>
        <ul class="nav-action-list">
          <li>
            <button class="nav-action-btn" @click="toggleSearchPopup">
              <ion-icon name="search-outline" aria-hidden="true"></ion-icon>
              <span class="nav-action-text">Search</span>
            </button>
          </li>
          <li v-if="user && user.id">
            <button @click="handlePersonal" class="nav-action-btn">
              <ion-icon name="person-outline" aria-hidden="true"></ion-icon>
              <span class="nav-action-text">Personal</span>
            </button>
          </li>

          <li v-else>
            <router-link to="/login" class="nav-action-btn">
              <ion-icon name="person-outline" aria-hidden="true"></ion-icon>
              <span class="nav-action-text">Login / Register</span>
            </router-link>
          </li>
          <li>
            <router-link to="/favourite" class="nav-action-btn">
              <ion-icon name="heart-outline" aria-hidden="true"></ion-icon>
              <span class="nav-action-text">Wishlist</span>
              <data class="nav-action-badge" value="5" aria-hidden="true">{{ quantityWishlist }}</data>
            </router-link>
          </li>
          <li>
            <router-link to="/cart" class="nav-action-btn">
              <ion-icon name="cart-outline" aria-hidden="true"></ion-icon>
              <data class="nav-action-text" value="318.00">Basket: <strong>$318.00</strong></data>
              <data class="nav-action-badge" value="4" aria-hidden="true">{{ totalQuantityCart }}</data>
            </router-link>
          </li>
        </ul>
      </nav>

      <!-- Search Popup -->
      <div class="search-popup" :class="{ active: showSearchPopup }" @click.self="toggleSearchPopup">
        <div class="search-content">
          <button class="close-btn" @click="toggleSearchPopup">
            <ion-icon name="close-outline"></ion-icon>
          </button>
          <form class="search-form" @submit.prevent="handleSearchSubmit">
            <input type="text" v-model="keywordForm.keyword" placeholder="Tìm kiếm sản phẩm..." class="search-input">
            <button type="submit" class="search-submit">
              <ion-icon name="search-outline"></ion-icon>
            </button>
          </form>
        </div>
      </div>
    </div>
  </header>
  <div id="toast" v-if="toastMessage" v-html="toastContent"></div>
</template>

<script setup>
import { ref, onMounted, reactive, watch, computed, onBeforeUnmount } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import axios from 'axios';

const showSearchPopup = ref(false)
const user = ref(null);
const toastMessage = ref(false);
const toastContent = ref("");
const router = useRouter()
const route = useRoute()
const isAdminRoute = computed(() => route.path.startsWith('/admin'))
const keywordForm = reactive({
  keyword: ''
});

const totalQuantityCart = ref(0);
const quantityWishlist = ref(0);
let cartInterval = null;
let wishlistInterval = null;

const toggleSearchPopup = () => {
  showSearchPopup.value = !showSearchPopup.value
  document.body.classList.toggle('popup-open', showSearchPopup.value)
}

window.addEventListener('user-login', () => {
  const storedUser = localStorage.getItem('user');
  if (storedUser) {
    user.value = JSON.parse(storedUser);
    startPolling();
  } else {
    user.value = null;
    stopPolling();
  }
});

const handlePersonal = () => {
  setTimeout(() => {
    router.push('/personal-info');
  }, 3000).then(() => {
    window.scrollTo(0, 0);
  });
};

const handleSearchSubmit = () => {
  if (!keywordForm.keyword.trim()) return

  router.push({
    path: '/product',
    query: { keyword: keywordForm.keyword }
  })

  showSearchPopup.value = false
}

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

const dataCart = async () => {
  if (!user.value || !user.value.id) return;
  
  try {
    const response = await axios.get('http://localhost:8000/api/getCarts', {
      params: {
        user_id: user.value.id,
      }
    });
    totalQuantityCart.value = response.data.data.length;
  } catch (error) {
    console.error('Error fetching cart data:', error);
  }
}

const getAllWishlist = async () => {
  if (!user.value || !user.value.id) return;
  
  try {
    const response = await axios.get('http://localhost:8000/api/get-all-wishlist', {
      params: {
        user_id: user.value.id
      }
    });
    quantityWishlist.value = response.data.wishlist.length;
  } catch (error) {
    console.error('Error fetching wishlist data:', error);
  }
}

const startPolling = () => {
  if (user.value && user.value.id) {
    cartInterval = setInterval(dataCart, 2000);
    wishlistInterval = setInterval(getAllWishlist, 3000);
  }
}

const stopPolling = () => {
  if (cartInterval) {
    clearInterval(cartInterval);
    cartInterval = null;
  }
  if (wishlistInterval) {
    clearInterval(wishlistInterval);
    wishlistInterval = null;
  }
  totalQuantityCart.value = 0;
  quantityWishlist.value = 0;
}

window.addEventListener('cart-updated', () => {
  dataCart();
});

window.addEventListener('wishlist-updated', () => {
  getAllWishlist();
});

onMounted(() => {
  const overlay = document.querySelector("[data-overlay]")
  const navOpenBtn = document.querySelector("[data-nav-open-btn]")
  const navbar = document.querySelector("[data-navbar]")
  const navCloseBtn = document.querySelector("[data-nav-close-btn]")

  const navElems = [overlay, navOpenBtn, navCloseBtn]

  navElems.forEach((elem) => {
    if (elem) {
      elem.addEventListener("click", () => {
        navbar.classList.toggle("active")
        overlay.classList.toggle("active")
      })
    }
  });
  
  const storedUser = localStorage.getItem('user');
  if (storedUser) {
    user.value = JSON.parse(storedUser);
    dataCart();
    getAllWishlist();
    startPolling();
  }
});

onBeforeUnmount(() => {
  stopPolling();
});

watch(user, (newUser) => {
  if (newUser && newUser.id) {
    dataCart();
    getAllWishlist();
    startPolling();
  } else {
    stopPolling();
  }
});

</script>

<style scoped>
.search-popup {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 1000;
  opacity: 0;
  visibility: hidden;
  transition: opacity 0.3s ease, visibility 0.3s ease;
}

.search-popup.active {
  opacity: 1;
  visibility: visible;
}

.search-content {
  background: white;
  padding: 30px;
  border-radius: 8px;
  width: 90%;
  max-width: 600px;
  position: relative;
  transform: scale(0.8);
  transition: transform 0.3s ease;
}

.search-popup.active .search-content {
  transform: scale(1);
}

.close-btn {
  position: absolute;
  top: 5px;
  right: 5px;
  background: none;
  border: none;
  font-size: 28px;
  cursor: pointer;
}

.search-form {
  display: flex;
  gap: 15px;
}

.search-input {
  flex: 1;
  padding: 12px;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 18px;
}

.search-submit {
  background: #333;
  color: white;
  border: none;
  padding: 12px 24px;
  border-radius: 4px;
  cursor: pointer;
  display: flex;
  align-items: center;
}

.search-submit ion-icon {
  font-size: 22px;
}

.popup-open {
  overflow: hidden;
}

body.popup-open>*:not(.search-popup) {
  filter: blur(4px);
}
</style>