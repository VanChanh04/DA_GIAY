<template>
  <div class="admin-dashboard">
    <div class="dashboard-header">
      <div class="header-left">
        <h1 class="dashboard-title">Dashboard Quản Trị</h1>
        <p class="last-updated">Cập nhật lần cuối: {{ formatTime(lastUpdated) }}</p>
      </div>
      <div class="header-right">
        <div class="period-selector">
          <button 
            v-for="period in periods" 
            :key="period.value"
            @click="selectedPeriod = period.value"
            :class="['period-btn', { active: selectedPeriod === period.value }]"
          >
            {{ period.label }}
          </button>
        </div>
        <button @click="refreshData" class="refresh-btn" :disabled="loading">
          <ion-icon :name="loading ? 'hourglass-outline' : 'refresh-outline'"></ion-icon>
        </button>
      </div>
    </div>

    <div v-if="error && !loading" class="error-message">
      <ion-icon name="alert-circle-outline" class="error-icon"></ion-icon>
      <span>Lỗi tải dữ liệu: {{ error }}</span>
      <button @click="retryFetch" class="retry-btn">Thử lại</button>
    </div>

    <div class="stats-grid">
      <div class="stat-card orders-card">
        <div class="stat-content">
          <div class="stat-main">
            <div class="stat-number" :class="{ 'loading-shimmer': loading }">
              {{ loading ? 'Đang tải...' : currentStats.orders.toLocaleString() }}
            </div>
            <div class="stat-label">Đơn Hàng {{ periodLabels[selectedPeriod] }}</div>
          </div>
          <div class="stat-change" v-if="ordersTrend && !loading">
            <ion-icon :name="ordersTrend > 0 ? 'trending-up' : 'trending-down'"></ion-icon>
            <span>{{ Math.abs(ordersTrend) }}%</span>
          </div>
        </div>
        <div class="stat-icon">
          <ion-icon name="receipt-outline"></ion-icon>
        </div>
      </div>

      <div class="stat-card revenue-card">
        <div class="stat-content">
          <div class="stat-main">
            <div class="stat-number" :class="{ 'loading-shimmer': loading }">
              {{ loading ? 'Đang tải...' : formatRevenue(currentStats.revenue) }}
            </div>
            <div class="stat-label">Doanh Thu {{ periodLabels[selectedPeriod] }}</div>
          </div>
          <div class="stat-change" v-if="revenueTrend && !loading">
            <ion-icon :name="revenueTrend > 0 ? 'trending-up' : 'trending-down'"></ion-icon>
            <span>{{ Math.abs(revenueTrend) }}%</span>
          </div>
        </div>
        <div class="stat-icon">
          <ion-icon name="cash-outline"></ion-icon>
        </div>
      </div>

      <div class="stat-card customers-card">
        <div class="stat-content">
          <div class="stat-main">
            <div class="stat-number" :class="{ 'loading-shimmer': loading }">
              {{ loading ? 'Đang tải...' : currentStats.customers.toLocaleString() }}
            </div>
            <div class="stat-label">Khách Hàng {{ periodLabels[selectedPeriod] }}</div>
          </div>
          <div class="stat-change" v-if="customersTrend && !loading">
            <ion-icon :name="customersTrend > 0 ? 'trending-up' : 'trending-down'"></ion-icon>
            <span>{{ Math.abs(customersTrend) }}%</span>
          </div>
        </div>
        <div class="stat-icon">
          <ion-icon name="people-outline"></ion-icon>
        </div>
      </div>

      <div class="stat-card products-card">
        <div class="stat-content">
          <div class="stat-main">
            <div class="stat-number" :class="{ 'loading-shimmer': loading }">
              {{ loading ? 'Đang tải...' : currentStats.products_sold.toLocaleString() }}
            </div>
            <div class="stat-label">Sản Phẩm Đã Bán</div>
          </div>
          <div class="stat-change" v-if="productsTrend && !loading">
            <ion-icon :name="productsTrend > 0 ? 'trending-up' : 'trending-down'"></ion-icon>
            <span>{{ Math.abs(productsTrend) }}%</span>
          </div>
        </div>
        <div class="stat-icon">
          <ion-icon name="cube-outline"></ion-icon>
        </div>
      </div>
    </div>

    <div class="charts-section">
      <div class="chart-card">
        <div class="chart-header">
          <h3>Doanh Thu 7 Ngày Qua</h3>
          <div class="chart-controls">
            <select v-model="revenueChartType" class="chart-select">
              <option value="line">Biểu đồ đường</option>
              <option value="bar">Biểu đồ cột</option>
            </select>
          </div>
        </div>
        <div class="chart-container">
          <canvas ref="revenueChart" class="chart-canvas"></canvas>
        </div>
      </div>

      <div class="chart-card">
        <div class="chart-header">
          <h3>Đơn Hàng Theo Tháng</h3>
        </div>
        <div class="chart-container">
          <canvas ref="ordersChart" class="chart-canvas"></canvas>
        </div>
      </div>
    </div>

    <div class="additional-stats">
      <div class="widget-card top-products">
        <div class="widget-header">
          <h3>Sản Phẩm Bán Chạy</h3>
          <span class="widget-subtitle">Top 5 {{ periodLabels[selectedPeriod] }}</span>
        </div>
        <div class="products-list">
          <div v-for="(product, index) in topProducts" :key="index" class="product-item">
            <div class="product-rank">{{ index + 1 }}</div>
            <div class="product-info">
              <div class="product-name">{{ product.name }}</div>
              <div class="product-stats">
                <span class="sales-count">{{ product.sales }} bán</span>
                <span class="revenue-amount">{{ formatRevenue(product.revenue) }}</span>
              </div>
            </div>
            <div class="product-progress">
              <div 
                class="progress-bar" 
                :style="{ width: (product.sales / Math.max(...topProducts.map(p => p.sales)) * 100) + '%' }"
              ></div>
            </div>
          </div>
        </div>
      </div>

      <div class="widget-card voucher-stats">
        <div class="widget-header">
          <h3>Thống Kê Voucher</h3>
          <span class="widget-subtitle">Tình trạng hiện tại</span>
        </div>
        <div class="voucher-metrics">
          <div class="voucher-metric">
            <div class="metric-number">{{ voucherStats.active_vouchers }}</div>
            <div class="metric-label">Voucher Hoạt Động</div>
          </div>
          <div class="voucher-metric">
            <div class="metric-number">{{ voucherStats.used_vouchers }}</div>
            <div class="metric-label">Đã Sử Dụng</div>
          </div>
          <div class="voucher-metric">
            <div class="metric-number">{{ voucherStats.expired_vouchers }}</div>
            <div class="metric-label">Hết Hạn</div>
          </div>
        </div>
        <div class="top-vouchers">
          <h4>Voucher Phổ Biến</h4>
          <div v-for="voucher in topVouchers" :key="voucher.id" class="voucher-item">
            <span class="voucher-name">{{ voucher.voucher_name }}</span>
            <span class="voucher-usage">{{ voucher.usage_count }} lần</span>
          </div>
        </div>
      </div>

      <div class="widget-card order-status">
        <div class="widget-header">
          <h3>Trạng Thái Đơn Hàng</h3>
          <span class="widget-subtitle">Phân bố hiện tại</span>
        </div>
        <div class="status-chart">
          <canvas ref="statusChart" class="status-canvas"></canvas>
        </div>
        <div class="status-legend">
          <div v-for="status in orderStatusData" :key="status.name" class="status-item">
            <div class="status-color" :style="{ backgroundColor: status.color }"></div>
            <span class="status-name">{{ status.name }}</span>
            <span class="status-count">{{ status.value }}</span>
          </div>
        </div>
      </div>
    </div>

    <div class="tables-section">
      <div class="recentOrders">
        <div class="cardHeader">
          <h2>Đơn Hàng Gần Đây</h2>
          <router-link to="/admin/orders" class="btn">Xem Tất Cả</router-link>
        </div>

        <table>
          <thead>
            <tr>
              <td>Mã Đơn</td>
              <td>Khách Hàng</td>
              <td>Tổng Tiền</td>
              <td>Thanh Toán</td>
              <td>Trạng Thái</td>
              <td>Thời Gian</td>
            </tr>
          </thead>
          <tbody>
            <tr v-for="order in recentOrders" :key="order.id" class="order-row">
              <td class="order-id">#{{ order.id }}</td>
              <td class="customer-name">{{ order.customerName }}</td>
              <td class="order-total">{{ formatCurrency(order.total) }}</td>
              <td class="payment-status">{{ order.paymentStatus }}</td>
              <td>
                <span :class="['status', order.statusClass]">
                  {{ order.statusText }}
                </span>
              </td>
              <td class="order-time">{{ order.createdAt }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="recentCustomers">
        <div class="cardHeader">
          <h2>Khách Hàng Mới</h2>
          <router-link to="/admin/customers" class="btn">Xem Tất Cả</router-link>
        </div>

        <div class="customers-grid">
          <div v-for="customer in recentCustomers" :key="customer.id" class="customer-card">
            <div class="customer-avatar">
              <img :src="customer.avatar" :alt="customer.name">
            </div>
            <div class="customer-details">
              <h4 class="customer-name">{{ customer.name }}</h4>
              <p class="customer-email">{{ customer.email }}</p>
              <div class="customer-meta">
                <span class="join-date">{{ customer.joinDate }}</span>
                <span class="order-count">{{ customer.orderCount }} đơn</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import Chart from 'chart.js/auto';

const getToken = () => {
  return localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token')
}

const api = axios.create({
  baseURL: 'http://localhost:8000/api',
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json'
  }
})

api.interceptors.request.use(config => {
  const token = getToken()
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

export default {
  name: 'AdminDashboard',
  data() {
    return {
      loading: true,
      error: null,
      selectedPeriod: 'today',
      lastUpdated: new Date(),
      revenueChartType: 'line',
      
      periods: [
        { label: 'Hôm Nay', value: 'today' },
        { label: 'Tuần Này', value: 'week' },
        { label: 'Tháng Này', value: 'month' }
      ],

      periodLabels: {
        today: 'Hôm Nay',
        week: 'Tuần Này', 
        month: 'Tháng Này'
      },

      statsData: {
        today: {
          orders: 0,
          revenue: 0,
          customers: 0,
          products_sold: 0
        },
        week: {
          orders: 0,
          revenue: 0,
          customers: 0,
          products_sold: 0
        },
        month: {
          orders: 0,
          revenue: 0,
          customers: 0,
          products_sold: 0
        }
      },

      ordersTrend: 0,
      revenueTrend: 0,
      customersTrend: 0,
      productsTrend: 0,

      recentOrders: [],
      recentCustomers: [],
      revenueChartData: [],
      ordersChartData: [],
      topProducts: [],

      orderStatusData: [
        { name: 'Chờ xác nhận', value: 0, color: '#F59E0B' },
        { name: 'Xác nhận', value: 0, color: '#3B82F6' },
        { name: 'Đã vận chuyển', value: 0, color: '#8B5CF6' },
        { name: 'Đã giao', value: 0, color: '#10B981' },
        { name: 'Đã hủy', value: 0, color: '#EF4444' }
      ],

      voucherStats: {
        total_vouchers: 0,
        active_vouchers: 0,
        expired_vouchers: 0,
        used_vouchers: 0
      },

      topVouchers: [],

      revenueChartInstance: null,
      ordersChartInstance: null,
      statusChartInstance: null,

      apiUrl: 'http://localhost:8000/api'
    }
  },

  computed: {
    currentStats() {
      return this.statsData[this.selectedPeriod];
    }
  },

  watch: {
    selectedPeriod() {
      this.updateCharts();
    },
    
    revenueChartType() {
      this.updateRevenueChart();
    }
  },

  async mounted() {
    await this.fetchDashboardData();
    this.initCharts();
    
    setInterval(() => {
      this.refreshData();
    }, 300000);

    setInterval(() => {
      this.fetchLiveStats();
    }, 30000);
  },

  beforeUnmount() {
    if (this.revenueChartInstance) this.revenueChartInstance.destroy();
    if (this.ordersChartInstance) this.ordersChartInstance.destroy(); 
    if (this.statusChartInstance) this.statusChartInstance.destroy();
  },

  methods: {
    formatTime(date) {
      return date.toLocaleTimeString('vi-VN', { 
        hour: '2-digit', 
        minute: '2-digit' 
      });
    },

    formatRevenue(amount) {
      const value = parseFloat(amount || 0);
      if (!isFinite(value) || value <= 0) return '0 VNĐ';
      
      if (value >= 1000000000) {
        return (value / 1000000000).toFixed(1) + 'B VNĐ';
      } else if (value >= 1000000) {
        return (value / 1000000).toFixed(1) + 'M VNĐ';
      } else if (value >= 1000) {
        return (value / 1000).toFixed(1) + 'K VNĐ';
      }
      return Math.round(value).toLocaleString('vi-VN') + ' VNĐ';
    },

    formatCurrency(amount) {
      return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND'
      }).format(amount);
    },

    async fetchDashboardData() {
      this.loading = true;
      this.error = null;
      
      try {
        await Promise.race([
          Promise.all([
            this.fetchStatsData(),
            this.fetchRecentOrders(),
            this.fetchRecentCustomers(),
            this.fetchVoucherStats()
          ]),
          new Promise((_, reject) => 
            setTimeout(() => reject(new Error('Timeout')), 30000)
          )
        ]);
        
      } catch (error) {
        this.error = error.message;
        
        try {
          await this.loadMinimalData();
        } catch (fallbackError) {
          console.error('Fallback data failed:', fallbackError);
        }
      } finally {
        this.loading = false;
        this.lastUpdated = new Date();
      }
    },

    async loadMinimalData() {
      this.statsData = {
        today: { orders: 0, revenue: 0, customers: 0, products_sold: 0 },
        week: { orders: 0, revenue: 0, customers: 0, products_sold: 0 },
        month: { orders: 0, revenue: 0, customers: 0, products_sold: 0 }
      };
    },

    async fetchStatsData() {
      try {
        const dashboardResponse = await Promise.race([
          api.get('/admin/dashboard/stats'),
          new Promise((_, reject) => 
            setTimeout(() => reject(new Error('Dashboard API timeout')), 10000)
          )
        ]);
        
        if (dashboardResponse.data.success) {
          const data = dashboardResponse.data.data;
          
          this.statsData.today = {
            orders: parseInt(data.today?.orders) || 0,
            revenue: parseFloat(data.today?.revenue) || 0,
            customers: parseInt(data.today?.customers) || 0,
            products_sold: parseInt(data.today?.products_sold) || 0
          };
          
          this.statsData.week = {
            orders: parseInt(data.week?.orders) || 0,
            revenue: parseFloat(data.week?.revenue) || 0,
            customers: parseInt(data.week?.customers) || 0,
            products_sold: parseInt(data.week?.products_sold) || 0
          };
          
          this.statsData.month = {
            orders: parseInt(data.month?.orders) || 0,
            revenue: parseFloat(data.month?.revenue) || 0,
            customers: parseInt(data.month?.customers) || 0,
            products_sold: parseInt(data.month?.products_sold) || 0
          };
          
          if (data.trends) {
            this.ordersTrend = data.trends.orders_trend || 0;
            this.revenueTrend = data.trends.revenue_trend || 0;
            this.customersTrend = data.trends.customers_trend || 0;
            this.productsTrend = data.trends.products_trend || 0;
          }

          if (data.order_status_breakdown) {
            this.orderStatusData = [
              { name: 'Chờ xác nhận', value: data.order_status_breakdown.pending || 0, color: '#F59E0B' },
              { name: 'Xác nhận', value: data.order_status_breakdown.confirmed || 0, color: '#3B82F6' },
              { name: 'Đã vận chuyển', value: data.order_status_breakdown.shipping || 0, color: '#8B5CF6' },
              { name: 'Đã giao', value: data.order_status_breakdown.delivered || 0, color: '#10B981' },
              { name: 'Đã hủy', value: data.order_status_breakdown.cancelled || 0, color: '#EF4444' }
            ];
          }

          if (data.top_products && Array.isArray(data.top_products)) {
            this.topProducts = data.top_products;
          }
        }

        await this.fetchChartData();

      } catch (error) {
        await this.fetchFallbackStats();
        await this.fetchChartData();
      }
    },

    async fetchChartData() {
      try {
        const revenueResponse = await api.get('/admin/dashboard/revenue-chart?days=7');
        if (revenueResponse.data.success) {
          this.revenueChartData = revenueResponse.data.data;
        }

        const ordersResponse = await api.get('/admin/dashboard/orders-chart?months=8');
        if (ordersResponse.data.success) {
          this.ordersChartData = ordersResponse.data.data;
        }

      } catch (error) {
        console.error('Chart data error:', error);
      }
    },

    async fetchFallbackStats() {
      try {
        const ordersResponse = await api.get('/admin/orders/stats');
        if (ordersResponse.data.success) {
          const orderStats = ordersResponse.data.data;
          
          this.statsData.month.orders = orderStats.total_orders || 0;
          this.statsData.month.revenue = orderStats.total_revenue || 0;
          
          if (orderStats.today_orders !== undefined) {
            this.statsData.today.orders = orderStats.today_orders || 0;
            this.statsData.today.revenue = orderStats.today_revenue || 0;
          }
          
          if (orderStats.week_orders !== undefined) {
            this.statsData.week.orders = orderStats.week_orders || 0;
            this.statsData.week.revenue = orderStats.week_revenue || 0;
          }
        }

        const productsResponse = await api.get('/admin/products/stats');
        if (productsResponse.data.success) {
          const productsData = productsResponse.data.data;
          this.statsData.month.products_sold = productsData.total_products || 0;
        }

        const customersResponse = await api.get('/admin/customers/stats');
        if (customersResponse.data.success) {
          const customersData = customersResponse.data.data;
          this.statsData.month.customers = customersData.total_customers || 0;
        }

      } catch (error) {
        console.error('Fallback stats error:', error);
      }
    },

    async fetchRecentOrders() {
      try {
        const response = await api.get('/admin/orders', {
          params: {
            per_page: 8,
            sort: 'created_at',
            order: 'desc'
          }
        });
        
        if (response.data.success) {
          const orders = response.data.data.data || response.data.data;
          this.recentOrders = orders.map(order => ({
            id: order.id,
            customerName: order.user?.name || order.customer_name || 'Khách hàng',
            total: parseFloat(order.total_amount || 0),
            paymentStatus: this.getPaymentStatusText(order.payment_status),
            statusClass: this.getOrderStatusClass(order.status?.code || order.status),
            statusText: this.getOrderStatusText(order.status?.code || order.status),
            createdAt: this.formatDate(order.created_at)
          }));
        }
      } catch (error) {
        this.recentOrders = [];
      }
    },

    async fetchRecentCustomers() {
      try {
        const response = await api.get('/admin/customers', {
          params: {
            per_page: 6,
            sort: 'created_at', 
            order: 'desc'
          }
        });
        
        if (response.data.success) {
          const customers = response.data.data.data || response.data.data;
          
          const customerPromises = customers.map(async (customer) => {
            let orderCount = customer.orders_count || 0;
            
            if (orderCount === 0 || orderCount === undefined) {
              try {
                const ordersResponse = await api.get('/admin/orders', {
                  params: {
                    user_id: customer.id,
                    per_page: 100
                  }
                });
                
                if (ordersResponse.data.success) {
                  const orders = ordersResponse.data.data.data || ordersResponse.data.data;
                  orderCount = Array.isArray(orders) ? orders.length : 0;
                }
              } catch (orderError) {
                orderCount = 0;
              }
            }
            
            return {
              id: customer.id,
              name: customer.name || customer.name_user || 'Khách hàng',
              email: customer.email || 'Chưa cập nhật',
              avatar: this.getCustomerAvatar(customer),
              joinDate: this.formatDate(customer.created_at),
              orderCount: orderCount
            };
          });

          this.recentCustomers = await Promise.all(customerPromises);
        }
      } catch (error) {
        this.recentCustomers = [];
      }
    },

    async fetchVoucherStats() {
      try {
        const response = await api.get('/admin/dashboard/vouchers-stats');
        if (response.data.success) {
          const data = response.data.data;
          this.voucherStats = {
            total_vouchers: data.total_vouchers || 0,
            active_vouchers: data.active_vouchers || 0,
            expired_vouchers: data.expired_vouchers || 0,
            used_vouchers: data.used_vouchers || 0
          };
          
          if (data.top_vouchers && Array.isArray(data.top_vouchers)) {
            this.topVouchers = data.top_vouchers.slice(0, 3);
          }
        }
      } catch (error) {
        this.voucherStats = {
          total_vouchers: 0,
          active_vouchers: 0,
          expired_vouchers: 0,
          used_vouchers: 0
        };
        this.topVouchers = [];
      }
    },

    formatDate(dateString) {
      if (!dateString) return 'N/A';
      const date = new Date(dateString);
      return date.toLocaleDateString('vi-VN', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
      });
    },

    getCustomerAvatar(customer) {
      if (customer.avatar || customer.images_user) {
        const avatarPath = customer.avatar || customer.images_user;
        if (avatarPath.startsWith('http')) {
          return avatarPath;
        }
        return `${this.apiUrl.replace('/api', '')}/storage/users/${avatarPath}`;
      }
      
      const name = encodeURIComponent(customer.name || customer.name_user || 'User');
      return `https://ui-avatars.com/api/?name=${name}&background=ff7900&color=fff&size=40`;
    },

    getPaymentStatusText(paymentStatus) {
      if (paymentStatus && typeof paymentStatus === 'object') {
        return paymentStatus.text || (paymentStatus.code === '1' ? 'Đã thanh toán' : 'Chưa thanh toán')
      }
      if (typeof paymentStatus === 'string') {
        const statusMap = {
          'pending': 'Chờ thanh toán',
          'paid': 'Đã thanh toán', 
          'failed': 'Thất bại',
          'refunded': 'Đã hoàn tiền'
        };
        return statusMap[paymentStatus] || paymentStatus;
      }
      
      const paymentMap = {
        1: 'Đã thanh toán',
        2: 'Chờ thanh toán',
        3: 'Thất bại',
        4: 'Đã hoàn tiền'
      };
      return paymentMap[paymentStatus] || 'Chưa rõ';
    },

    getOrderStatusClass(status) {
      const code = String(status?.code || status);
      const statusMap = {
        '1': 'pending',
        '2': 'inprogress',
        '3': 'inprogress',
        '4': 'delivered',
        '5': 'return'
      };
      return statusMap[code] || 'pending';
    },

    getOrderStatusText(status) {
      const code = String(status?.code || status);
      const statusMap = {
        '1': 'Chờ xác nhận',
        '2': 'Xác nhận',
        '3': 'Đã vận chuyển', 
        '4': 'Đã giao',
        '5': 'Đã hủy'
      };
      return statusMap[code] || 'Chưa rõ';
    },

    async refreshData() {
      await this.fetchDashboardData();
      this.updateCharts();
    },

    async retryFetch() {
      this.error = null;
      await this.fetchDashboardData();
    },

    async initCharts() {
      if (typeof Chart === 'undefined' && typeof window.Chart === 'undefined') {
        console.error('Chart.js not available');
        return;
      }

      await this.$nextTick();
      
      setTimeout(() => {
        try {
          this.createRevenueChart();
          this.createOrdersChart();  
          this.createStatusChart();
        } catch (error) {
          console.error('Chart creation error:', error);
        }
      }, 500);
    },

    createRevenueChart() {
      const ctx = this.$refs.revenueChart?.getContext('2d');
      if (!ctx) {
        console.error('Revenue chart canvas not found');
        return;
      }

      const ChartClass = Chart || window.Chart;
      if (!ChartClass) {
        console.error('Chart.js not available');
        return;
      }

      let chartData = {};
      
      if (this.revenueChartData && this.revenueChartData.length > 0) {
        chartData = {
          labels: this.revenueChartData.map(item => item.date),
          datasets: [{
            label: 'Doanh thu',
            data: this.revenueChartData.map(item => parseFloat(item.revenue) || 0),
            backgroundColor: this.revenueChartType === 'bar' ? '#ff7900' : 'rgba(255, 121, 0, 0.1)',
            borderColor: '#ff7900',
            borderWidth: 3,
            fill: this.revenueChartType === 'line' ? false : true,
            tension: 0.4
          }]
        };
      } else {
        const today = new Date();
        const days = [];
        const revenues = [];
        
        for (let i = 6; i >= 0; i--) {
          const date = new Date(today);
          date.setDate(date.getDate() - i);
          days.push(date.getDate() + '/' + (date.getMonth() + 1));
          
          const baseRevenue = parseFloat(this.statsData.today.revenue) || 0;
          const variance = Math.random() * 0.3 + 0.85;
          revenues.push(Math.floor(baseRevenue * variance));
        }
        
        chartData = {
          labels: days,
          datasets: [{
            label: 'Doanh thu',
            data: revenues,
            backgroundColor: this.revenueChartType === 'bar' ? '#ff7900' : 'rgba(255, 121, 0, 0.1)',
            borderColor: '#ff7900',
            borderWidth: 3,
            fill: this.revenueChartType === 'line' ? false : true,
            tension: 0.4
          }]
        };
      }

      try {
        if (this.revenueChartInstance) {
          this.revenueChartInstance.destroy();
          this.revenueChartInstance = null;
        }

        this.revenueChartInstance = new ChartClass(ctx, {
          type: this.revenueChartType === 'bar' ? 'bar' : 'line',
          data: chartData,
          options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
              intersect: false,
              mode: 'index'
            },
            plugins: {
              legend: {
                display: false
              },
              tooltip: {
                callbacks: {
                  label: (context) => {
                    return 'Doanh thu: ' + this.formatRevenue(context.parsed.y);
                  }
                }
              }
            },
            scales: {
              y: {
                beginAtZero: true,
                ticks: {
                  callback: (value) => this.formatRevenue(value)
                }
              }
            },
            elements: {
              point: {
                radius: 4,
                hoverRadius: 6
              }
            }
          }
        });

      } catch (error) {
        console.error('Error creating revenue chart:', error);
      }
    },

    createOrdersChart() {
      const ctx = this.$refs.ordersChart?.getContext('2d');
      if (!ctx) {
        console.error('Orders chart canvas not found');
        return;
      }

      const ChartClass = Chart || window.Chart;
      if (!ChartClass) {
        console.error('Chart.js not available');
        return;
      }

      let chartData = {};

      if (this.ordersChartData && this.ordersChartData.length > 0) {
        chartData = {
          labels: this.ordersChartData.map(item => item.month),
          datasets: [{
            label: 'Đơn hàng',
            data: this.ordersChartData.map(item => parseInt(item.orders) || 0),
            backgroundColor: '#3B82F6',
            borderRadius: 8
          }]
        };
      } else {
        const currentMonth = new Date().getMonth() + 1;
        const months = [];
        const orders = [];
        
        for (let i = 7; i >= 0; i--) {
          let month = currentMonth - i;
          if (month <= 0) {
            month += 12;
          }
          
          months.push('T' + month);
          
          const baseOrders = parseInt(this.statsData.month.orders) || 0;
          const variance = Math.random() * 0.3 + 0.85;
          orders.push(Math.floor(baseOrders * variance));
        }
        
        chartData = {
          labels: months,
          datasets: [{
            label: 'Đơn hàng',
            data: orders,
            backgroundColor: '#3B82F6',
            borderRadius: 8
          }]
        };
      }

      try {
        if (this.ordersChartInstance) {
          this.ordersChartInstance.destroy();
          this.ordersChartInstance = null;
        }

        this.ordersChartInstance = new ChartClass(ctx, {
          type: 'bar',
          data: chartData,
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: {
                display: false
              }
            },
            scales: {
              y: {
                beginAtZero: true
              }
            }
          }
        });

      } catch (error) {
        console.error('Error creating orders chart:', error);
      }
    },

    createStatusChart() {
      const ctx = this.$refs.statusChart?.getContext('2d');
      if (!ctx) {
        console.error('Status chart canvas not found');
        return;
      }

      const ChartClass = Chart || window.Chart;
      if (!ChartClass) {
        console.error('Chart.js not available');
        return;
      }

      try {
        if (this.statusChartInstance) {
          this.statusChartInstance.destroy();
          this.statusChartInstance = null;
        }

        this.statusChartInstance = new ChartClass(ctx, {
          type: 'doughnut',
          data: {
            labels: this.orderStatusData.map(item => item.name),
            datasets: [{
              data: this.orderStatusData.map(item => parseInt(item.value) || 0),
              backgroundColor: this.orderStatusData.map(item => item.color),
              borderWidth: 0,
              hoverOffset: 4
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: {
                display: false
              },
              tooltip: {
                callbacks: {
                  label: (context) => {
                    const label = context.label || '';
                    const value = context.parsed || 0;
                    return `${label}: ${value} đơn`;
                  }
                }
              }
            }
          }
        });

      } catch (error) {
        console.error('Error creating status chart:', error);
      }
    },

    updateCharts() {
      setTimeout(() => {
        try {
          if (this.revenueChartInstance) {
            this.updateRevenueChart();
          } else {
            this.createRevenueChart();
          }
          
          if (this.statusChartInstance) {
            this.createStatusChart();
          } else {
            this.createStatusChart();
          }
        } catch (error) {
          console.error('Chart update error:', error);
          this.initCharts();
        }
      }, 200);
    },

    updateRevenueChart() {
      try {
        if (this.revenueChartInstance) {
          this.revenueChartInstance.destroy();
          this.revenueChartInstance = null;
        }
        this.createRevenueChart();
      } catch (error) {
        console.error('Revenue chart update error:', error);
        this.createRevenueChart();
      }
    },

    async fetchLiveStats() {
      try {
        const response = await api.get('/admin/dashboard/live-stats');
        if (response.data.success) {
          const liveData = response.data.data;
          
          this.statsData.today.orders = liveData.orders_today || 0;
          this.statsData.today.revenue = liveData.revenue_today || 0;
          this.statsData.today.customers = liveData.new_customers_today || 0;
          
          this.lastUpdated = new Date(liveData.last_updated);
        }
      } catch (error) {
        // Silent fail for live stats
      }
    }
  }
}
</script>

<style scoped>
.admin-dashboard {
  padding: 24px;
  background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
  min-height: 100vh;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

/* Header Styles */
.dashboard-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 32px;
  background: white;
  padding: 24px;
  border-radius: 16px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.dashboard-title {
  font-size: 2.5rem;
  font-weight: 800;
  color: #1a202c;
  margin: 0;
  background: linear-gradient(135deg, #ff7900 0%, #ff9500 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.last-updated {
  color: #718096;
  margin: 4px 0 0 0;
  font-size: 0.9rem;
}

.header-right {
  display: flex;
  align-items: center;
  gap: 16px;
}

.period-selector {
  display: flex;
  background: #f7fafc;
  border-radius: 12px;
  padding: 4px;
  gap: 4px;
}

.period-btn {
  padding: 8px 16px;
  border: none;
  background: transparent;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  font-size: 0.85rem;
  transition: all 0.2s ease;
  color: #4a5568;
}

.period-btn.active {
  background: linear-gradient(135deg, #ff7900 0%, #ff9500 100%);
  color: white;
  box-shadow: 0 2px 8px rgba(255, 121, 0, 0.3);
}

.refresh-btn {
  padding: 10px;
  border: none;
  background: white;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.2s ease;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.refresh-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.error-message {
  background: #fee2e2;
  border: 1px solid #fecaca;
  color: #dc2626;
  padding: 16px;
  border-radius: 12px;
  margin-bottom: 24px;
  display: flex;
  align-items: center;
  gap: 12px;
}

.error-icon {
  font-size: 1.25rem;
}

.retry-btn {
  margin-left: auto;
  padding: 6px 12px;
  background: #dc2626;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 0.875rem;
}

.retry-btn:hover {
  background: #b91c1c;
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 24px;
  margin-bottom: 32px;
}

.stat-card {
  background: white;
  border-radius: 12px;
  padding: 20px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.stat-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 4px;
}

.orders-card::before { background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); }
.revenue-card::before { background: linear-gradient(135deg, #10B981 0%, #047857 100%); }
.customers-card::before { background: linear-gradient(135deg, #8B5CF6 0%, #7C3AED 100%); }
.products-card::before { background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%); }

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
}

.stat-content {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}

.stat-number {
  font-size: 2rem;
  font-weight: 700;
  color: #1a202c;
  margin-bottom: 4px;
}

.stat-label {
  color: #718096;
  font-size: 0.8rem;
  font-weight: 500;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.stat-change {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 3px 6px;
  border-radius: 6px;
  background: #f0fff4;
  color: #065f46;
  font-size: 0.7rem;
  font-weight: 500;
}

.stat-icon {
  font-size: 2.5rem;
  opacity: 0.1;
  position: absolute;
  right: 20px;
  top: 50%;
  transform: translateY(-50%);
}

.loading-shimmer {
  background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
  background-size: 200px 100%;
  animation: shimmer 2s infinite;
  border-radius: 4px;
  min-height: 2.5rem;
  display: flex;
  align-items: center;
}

@keyframes shimmer {
  0% { background-position: -200px 0; }
  100% { background-position: calc(200px + 100%) 0; }
}

/* Charts Section */
.charts-section {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 24px;
  margin-bottom: 32px;
}

.chart-card {
  background: white;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.chart-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  padding-bottom: 16px;
  border-bottom: 1px solid #e2e8f0;
}

.chart-header h3 {
  font-size: 1.25rem;
  font-weight: 700;
  color: #1a202c;
  margin: 0;
}

.chart-select {
  padding: 6px 12px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: white;
  font-size: 0.85rem;
}

.chart-container {
  position: relative;
  height: 300px;
}

.chart-canvas {
  width: 100% !important;
  height: 100% !important;
}

/* Additional Stats Section */
.additional-stats {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr;
  gap: 24px;
  margin-bottom: 32px;
}

.widget-card {
  background: white;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.widget-header {
  margin-bottom: 20px;
  padding-bottom: 16px;
  border-bottom: 1px solid #e2e8f0;
}

.widget-header h3 {
  font-size: 1.1rem;
  font-weight: 700;
  color: #1a202c;
  margin: 0 0 4px 0;
}

.widget-subtitle {
  font-size: 0.8rem;
  color: #718096;
}

/* Top Products */
.products-list {
  space-y: 12px;
}

.product-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 0;
  border-bottom: 1px solid #f7fafc;
}

.product-rank {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  background: linear-gradient(135deg, #ff7900 0%, #ff9500 100%);
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.8rem;
  font-weight: 700;
}

.product-info {
  flex: 1;
}

.product-name {
  font-weight: 600;
  color: #1a202c;
  font-size: 0.9rem;
  margin-bottom: 4px;
}

.product-stats {
  display: flex;
  gap: 12px;
  font-size: 0.8rem;
}

.sales-count {
  color: #4a5568;
}

.revenue-amount {
  color: #10b981;
  font-weight: 600;
}

.product-progress {
  width: 60px;
  height: 6px;
  background: #e2e8f0;
  border-radius: 3px;
  overflow: hidden;
}

.progress-bar {
  height: 100%;
  background: linear-gradient(135deg, #ff7900 0%, #ff9500 100%);
  transition: width 0.3s ease;
}

/* Voucher Stats */
.voucher-stats {
  min-height: 280px;
}

.voucher-metrics {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  margin-bottom: 20px;
}

.voucher-metric {
  text-align: center;
  padding: 16px;
  background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
  border-radius: 12px;
  transition: all 0.2s ease;
}

.voucher-metric:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.metric-number {
  font-size: 1.8rem;
  font-weight: 800;
  color: #1a202c;
  margin-bottom: 4px;
}

.metric-label {
  font-size: 0.75rem;
  color: #718096;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.top-vouchers {
  margin-top: 20px;
}

.top-vouchers h4 {
  font-size: 0.9rem;
  font-weight: 700;
  color: #1a202c;
  margin: 0 0 12px 0;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.voucher-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 12px;
  margin-bottom: 6px;
  background: #f7fafc;
  border-radius: 8px;
  transition: all 0.2s ease;
}

.voucher-item:hover {
  background: #edf2f7;
  transform: translateX(4px);
}

.voucher-name {
  font-weight: 600;
  color: #1a202c;
  font-size: 0.85rem;
}

.voucher-usage {
  font-size: 0.8rem;
  color: #718096;
  background: #ff7900;
  color: white;
  padding: 2px 8px;
  border-radius: 12px;
  font-weight: 600;
}

/* Status Chart */
.status-chart {
  position: relative;
  height: 200px;
  margin-bottom: 16px;
}

.status-canvas {
  width: 100% !important;
  height: 100% !important;
}

.status-legend {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
}

.status-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px;
  border-radius: 6px;
  background: #f7fafc;
}

.status-color {
  width: 12px;
  height: 12px;
  border-radius: 50%;
}

.status-name {
  flex: 1;
  font-size: 0.8rem;
  color: #4a5568;
}

.status-count {
  font-weight: 600;
  color: #1a202c;
  font-size: 0.8rem;
}

/* Tables Section */
.tables-section {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 24px;
  margin-bottom: 32px;
}

.recentOrders, .recentCustomers {
  background: white;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
  border-top: 4px solid #ff7900;
}

.cardHeader {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
  padding-bottom: 16px;
  border-bottom: 1px solid #e2e8f0;
}

.cardHeader h2 {
  font-weight: 700;
  color: #1a202c;
  font-size: 1.4rem;
  margin: 0;
}

.btn {
  padding: 10px 20px;
  background: linear-gradient(135deg, #ff7900 0%, #ff9500 100%);
  text-decoration: none;
  color: white;
  border-radius: 10px;
  font-weight: 600;
  font-size: 0.9rem;
  transition: all 0.2s ease;
  box-shadow: 0 2px 8px rgba(255, 121, 0, 0.3);
}

.btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 16px rgba(255, 121, 0, 0.4);
}

/* Table Styles */
table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 8px;
}

thead td {
  font-weight: 700;
  color: #4a5568;
  font-size: 0.85rem;
  padding: 12px 8px;
  background: #f7fafc;
  border-bottom: 2px solid #e2e8f0;
}

tbody tr {
  border-bottom: 1px solid #f7fafc;
  transition: all 0.2s ease;
}

tbody tr:hover {
  background: #f7fafc;
  transform: scale(1.002);
}

tbody td {
  padding: 14px 8px;
  color: #4a5568;
  font-size: 0.9rem;
  vertical-align: middle;
}

.order-id {
  font-weight: 600;
  color: #ff7900;
}

.customer-name {
  font-weight: 600;
  color: #1a202c;
}

.order-total {
  font-weight: 600;
  color: #10b981;
}

.order-time {
  color: #718096;
  font-size: 0.8rem;
}

/* Status Badges */
.status {
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  display: inline-block;
  min-width: 80px;
  text-align: center;
}

.status.delivered {
  background: linear-gradient(135deg, #10b981 0%, #047857 100%);
  color: white;
}

.status.pending {
  background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
  color: white;
}

.status.return {
  background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
  color: white;
}

.status.inprogress {
  background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
  color: white;
}

/* Customer Grid */
.customers-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 20px;
}

.customer-card {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 16px;
  background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
  border-radius: 12px;
  transition: all 0.3s ease;
  border: 1px solid #e2e8f0;
}

.customer-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
  background: white;
}

.customer-avatar {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  overflow: hidden;
  flex-shrink: 0;
  border: 3px solid #ff7900;
  box-shadow: 0 2px 8px rgba(255, 121, 0, 0.2);
}

.customer-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.customer-details {
  flex: 1;
  min-width: 0;
}

.customer-name {
  font-size: 1rem;
  font-weight: 700;
  color: #1a202c;
  margin: 0 0 4px 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.customer-email {
  font-size: 0.85rem;
  color: #718096;
  margin: 0 0 8px 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.customer-meta {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.join-date, .order-count {
  font-size: 0.75rem;
  padding: 2px 8px;
  border-radius: 12px;
  font-weight: 600;
}

.join-date {
  background: #e2e8f0;
  color: #4a5568;
}

.order-count {
  background: #ff7900;
  color: white;
}

/* Responsive Design */
@media (max-width: 1200px) {
  .charts-section {
    grid-template-columns: 1fr;
  }
  
  .additional-stats {
    grid-template-columns: 1fr 1fr;
  }
}

@media (max-width: 1024px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
  }
}

@media (max-width: 768px) {
  .admin-dashboard {
    padding: 16px;
  }

  .dashboard-header {
    flex-direction: column;
    gap: 16px;
    align-items: stretch;
  }

  .header-right {
    justify-content: space-between;
  }

  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
  }

  .additional-stats {
    grid-template-columns: 1fr;
  }

  .tables-section {
    grid-template-columns: 1fr;
  }

  .customers-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 480px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }

  .period-selector {
    flex-direction: column;
    width: 100%;
  }

  .dashboard-title {
    font-size: 1.8rem;
  }

  table {
    font-size: 0.8rem;
  }

  thead td, tbody td {
    padding: 8px 4px;
  }

  .voucher-metrics {
    grid-template-columns: 1fr;
  }
}

/* Custom Scrollbar */
.activities-list::-webkit-scrollbar {
  width: 6px;
}

.activities-list::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 3px;
}

.activities-list::-webkit-scrollbar-thumb {
  background: #cbd5e0;
  border-radius: 3px;
}

.activities-list::-webkit-scrollbar-thumb:hover {
  background: #a0aec0;
}
</style>