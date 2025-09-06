<template>
  <div class="container">
    <!-- Sidebar -->
    <aside class="sidebar">
      <div class="profile">
        <img src="../assets/images/avatar-1.jpg" class="avatar" alt="Avatar" />
        <h2 class="username">Nguyen Van A</h2>
        <p class="email">example@gmail.com</p>
      </div>
      <nav class="menu">
        <div class="menu-title">Tài khoản</div>
        <ul class="menu-list">
          <li class="menu-item">Thông tin cá nhân</li>
          <li class="menu-item">Đổi mật khẩu</li>
          <li class="menu-item">Đăng xuất</li>
        </ul>
        <div class="menu-title">Đơn hàng</div>
        <ul class="menu-list">
          <li class="menu-item active">Lịch sử</li>
        </ul>
      </nav>
    </aside>

    <!-- Main Content -->
    <main class="main">
      <h1 class="title">LỊCH SỬ ĐƠN HÀNG</h1>

      <div class="orders-list">
        <!-- Card đơn hàng -->
        <div class="order-card">
          <div class="order-header">
            <div>Mã đơn: <strong>DH0111</strong></div>
            <div>Ngày: 21/2/2025</div>
            <div>Trạng thái: <span class="status-pending">Chưa xác nhận</span></div>
          </div>
          <div class="order-body">
            <div>
              <div class="order-total">Tổng tiền: <strong>3.000.000đ</strong></div>
              <div>Phương thức: <strong>VNPay</strong></div>
            </div>
            <div class="btn-group">
              <button class="detail-btn">Xem chi tiết</button>
              <button class="pay-btn">Thanh toán</button>
            </div>
          </div>
        </div>

        <div class="order-card">
          <div class="order-header">
            <div>Mã đơn: <strong>DH0112</strong></div>
            <div>Ngày: 25/2/2025</div>
            <div>Trạng thái: <span class="status-delivering">Đang giao</span></div>
          </div>
          <div class="order-body">
            <div>
              <div class="order-total">Tổng tiền: <strong>1.500.000đ</strong></div>
              <div>Phương thức: <strong>Tiền mặt</strong></div>
            </div>
            <div class="btn-group">
              <button class="detail-btn">Xem chi tiết</button>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<style scoped>
.container {
  max-width: 1400px;
  margin: 0 auto;
  display: flex;
  font-family: 'Segoe UI', sans-serif;
}

/* Sidebar */
.sidebar {
  width: 350px;
  background-color: #ffffff;
  padding: 32px;
  box-shadow: 2px 0 6px rgba(0,0,0,0.05);
}

.profile {
  text-align: center;
  margin-bottom: 32px;
}

.avatar {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  margin: 0 auto;
}

.username {
  margin-top: 12px;
  font-weight: 600;
  font-size: 1.8rem;
}

.email {
  font-size: 1.4rem;
  color: #6b7280;
}

.menu-title {
  font-size: 1.6rem;
  font-weight: 600;
  margin-top: 20px;
  color: #374151;
}

.menu-list {
  list-style: none;
  padding-left: 0;
  margin-top: 8px;
}

.menu-item {
  margin: 6px 0;
  font-size: 1.5rem;
  color: #4b5563;
  cursor: pointer;
}

.menu-item:hover {
  color: #2563eb;
}

.menu-item.active {
  color: #ef4444;
  font-weight: 500;
}

/* Main */
.main {
  flex: 1;
  padding: 60px 40px;
}

.title {
  font-size: 2rem;
  font-weight: 600;
  margin-bottom: 32px;
  color: #1e3a8a;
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
  box-shadow: 0 2px 6px rgba(0,0,0,0.05);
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

/* Status colors */
.status-pending { color: #f59e0b; }
.status-delivering { color: #3b82f6; }
.status-complete { color: #10b981; }
.status-cancel { color: #ef4444; }

/* Responsive */
@media (max-width: 768px) {
  .container { flex-direction: column; }
  .sidebar { width: 100%; padding: 20px; }
  .main { padding: 20px; }
  .order-header, .order-body { flex-direction: column; align-items: flex-start; }
  .btn-group { width: 100%; gap: 5px; }
  .detail-btn, .pay-btn { width: 100%; text-align: center; }
}
</style>
