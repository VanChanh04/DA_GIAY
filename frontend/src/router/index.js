import { createRouter, createWebHistory } from 'vue-router'

// Import user pages
import HomePage from '../pages/HomePage.vue'
import AboutPage from '../pages/AboutPage.vue'
import BlogPage from '../pages/BlogPage.vue'
import ContactPage from '../pages/ContactPage.vue'
import CartPage from '../pages/CartPage.vue'
import DetailPage from '../pages/DetailPage.vue'
import FavouritePage from '../pages/FavouritePage.vue'
import LoginPage from '../pages/LoginPage.vue'
import ProductPage from '../pages/ProductPage.vue'
import PayPage from '../pages/PayPage.vue'
import ForgotPassPage from '../pages/ForgotPassPage.vue'
import ResetPass from '../pages/ResetPass.vue'
import PersonalInfo from '../pages/PersonalInfo.vue'
import ChangePassword from '../pages/ChangePassword.vue'
import OrderSuccess from '../pages/OrderSuccessPage.vue'
import HistoryOrder from '../pages/HistoryOrderPage.vue'
import PayByNow from '../pages/PayByNowPage.vue'

// Import admin pages
import AdminLayout from '../layouts/AdminLayout.vue'
import AdminDashboard from '../pages/admin/AdminDashboard.vue'
import AdminCustomers from '../pages/admin/AdminCustomers.vue'
import AdminCategories from '../pages/admin/AdminCategories.vue'
import AdminBrands from '../pages/admin/AdminBrands.vue'
import AdminProducts from '../pages/admin/AdminProducts.vue'
import AdminVouchers from '../pages/admin/AdminVouchers.vue'
import AdminComments from '../pages/admin/AdminComments.vue'
import AdminOrders from '../pages/admin/AdminOrders.vue'
import AdminLogin from '../pages/admin/AdminLogin.vue'

const routes = [
  // User routes
  {
    path: '/',
    name: 'home',
    component: HomePage
  },
  {
    path: '/about',
    name: 'about',
    component: AboutPage
  },
  {
    path: '/blog',
    name: 'blog',
    component: BlogPage
  },
  {
    path: '/contact',
    name: 'contact',
    component: ContactPage
  },
  {
    path: '/cart',
    name: 'cart',
    component: CartPage
  },
  {
    path: '/detail/:id',
    name: 'detail',
    component: DetailPage
  },
  {
    path: '/favourite',
    name: 'favourite',
    component: FavouritePage
  },
  {
    path: '/login',
    name: 'login',
    component: LoginPage
  },
  {
    path: '/product',
    name: 'product',
    component: ProductPage
  },
  {
    path: '/pay',
    name: 'pay',
    component: PayPage
  },
  {
    path: '/forgot',
    name: 'forgotpass',
    component: ForgotPassPage
  },
  {
    path: '/reset-pass',
    name: 'resetpass',
    component: ResetPass
  },
  {
    path: '/personal-info',
    name: 'personalinfo',
    component: PersonalInfo
  },
  {
    path: '/change-password',
    name: 'changepassword',
    component: ChangePassword
  },
  {
    path: '/order-succes/:orderId',
    name: 'ordersuccess',
    component: OrderSuccess
  },
  {
    path: '/history-order',
    name: 'historyorder',
    component: HistoryOrder
  },
  {
    path: '/pay-by-now',
    name: 'paybynow',
    component: PayByNow
  },

  // Admin routes
  {
    path: '/admin/login',
    name: 'admin-login',
    component: AdminLogin,
    meta: {
      title: 'Admin Login',
      requiresGuest: true
    }
  },
  {
    path: '/admin',
    component: AdminLayout,
    meta: { requiresAuth: true, requiresAdmin: true },
    children: [
      {
        path: '',
        name: 'admin-dashboard',
        component: AdminDashboard,
        meta: { title: 'Dashboard' }
      },
      {
        path: 'dashboard',
        redirect: { name: 'admin-dashboard' }
      },
      {
        path: 'customers',
        name: 'admin-customers',
        component: AdminCustomers,
        meta: { title: 'Customers Management' }
      },
      {
        path: 'categories',
        name: 'admin-categories',
        component: AdminCategories,
        meta: { title: 'Categories Management' }
      },
      {
        path: 'brands',
        name: 'admin-brands',
        component: AdminBrands,
        meta: { title: 'Brands Management' }
      },
      {
        path: 'products',
        name: 'admin-products',
        component: AdminProducts,
        meta: { title: 'Products Management' }
      },
      {
        path: 'vouchers',
        name: 'admin-vouchers',
        component: AdminVouchers,
        meta: { title: 'Vouchers Management' }
      },
      {
        path: 'comments',
        name: 'admin-comments',
        component: AdminComments,
        meta: { title: 'Comments Management' }
      },
      {
        path: 'orders',
        name: 'admin-orders',
        component: AdminOrders,
        meta: { title: 'Orders Management' }
      }
    ]
  },

  // Catch all route - must be last
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    redirect: '/'
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

// Navigation guard - Import auth store directly since Pinia is now available
router.beforeEach(async (to, from, next) => {
  try {
    // Import auth store - this will now work since Pinia is installed
    const { useAuthStore } = await import('../stores/auth')
    const authStore = useAuthStore()
    
    // Initialize auth store if not already done
    if (!authStore.isInitialized) {
      await authStore.init()
    }
    
    const requiresAuth = to.matched.some(r => r.meta?.requiresAuth)
    const requiresAdmin = to.matched.some(r => r.meta?.requiresAdmin)
    const requiresGuest = to.matched.some(r => r.meta?.requiresGuest)
    const isAuthenticated = authStore.isAuthenticated
    const isAdmin = authStore.isAdmin
    
    // Handle guest-only routes (like login page)
    if (requiresGuest && isAuthenticated && isAdmin) {
      return next({ name: 'admin-dashboard' })
    }
    
    // Handle authentication requirement
    if (requiresAuth && !isAuthenticated) {
      return next({ 
        name: 'admin-login', 
        query: { redirect: to.fullPath } 
      })
    }
    
    // Handle admin requirement
    if (requiresAdmin && (!isAuthenticated || !isAdmin)) {
      if (!isAuthenticated) {
        return next({ 
          name: 'admin-login', 
          query: { redirect: to.fullPath } 
        })
      } else {
        // User is authenticated but not admin
        console.warn('User is not admin, redirecting to home')
        return next({ name: 'home' })
      }
    }
    
    // Toggle body class for admin
    if (to.path.startsWith('/admin')) {
      document.body.classList.add('admin-mode')
    } else {
      document.body.classList.remove('admin-mode')
    }

    // Set page title (prefer deepest matched with title)
    const lastWithTitle = [...to.matched].reverse().find(r => r.meta && r.meta.title)
    if (lastWithTitle) {
      document.title = `${lastWithTitle.meta.title} - Admin Panel`
    } else if (to.path.startsWith('/admin')) {
      document.title = 'Admin Panel'
    } else {
      document.title = 'F4 Shop'
    }
    
    next()
    
  } catch (error) {
    console.error('Router navigation error:', error)
    
    // If there's an error with auth store and user is trying to access admin routes
    if (to.path.startsWith('/admin') && to.name !== 'admin-login') {
      return next({ name: 'admin-login' })
    }
    
    // For non-admin routes, allow navigation
    next()
  }
})

export default router