<template>
  <main class="order-detail-page">
    <h1 class="page-title">Chi tiết đơn hàng</h1>

    <!-- Thông tin đơn hàng -->
    <section class="order-info">
      <div><strong>Mã đơn:</strong> DH0111</div>
      <div><strong>Ngày đặt:</strong> 21/02/2025</div>
      <div><strong>Trạng thái:</strong> <span class="status pending">Chưa xác nhận</span></div>
      <div><strong>Phương thức thanh toán:</strong> VNPay</div>
      <div><strong>Ghi chú:</strong> Giao buổi sáng</div>
    </section>

    <!-- Danh sách sản phẩm -->
    <section class="order-products">
      <h2>Sản phẩm</h2>
      <table>
        <thead>
          <tr>
            <th>Hình ảnh</th>
            <th>Tên sản phẩm</th>
            <th>Giá</th>
            <th>Số lượng</th>
            <th>Thành tiền</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><img src="" alt=""></td>
            <td>Giày Nike Air</td>
            <td>1.500.000đ</td>
            <td>2</td>
            <td>3.000.000đ</td>
          </tr>
          <tr>
            <td><img src="" alt=""></td>
            <td>Giày Adidas UltraBoost</td>
            <td>2.500.000đ</td>
            <td>1</td>
            <td>2.500.000đ</td>
          </tr>
        </tbody>
      </table>
    </section>

    <!-- Tổng cộng -->
    <section class="order-total">
      <p><strong>Tạm tính:</strong> 5.500.000đ</p>
      <p><strong>Giảm giá:</strong> 500.000đ</p>
      <p class="final"><strong>Tổng tiền:</strong> 5.000.000đ</p>
    </section>

    <!-- Nút quay lại -->
    <button class="back-btn">← Quay lại</button>
  </main>
</template>

<style scoped>
.order-detail-page {
  max-width: 900px;
  margin: auto;
  padding: 20px;
  background: #fff;
  border-radius: 10px;
  box-shadow: 0 4px 10px rgba(0,0,0,0.1);
  font-family: Arial, sans-serif;
}
.page-title {
  text-align: center;
  margin-bottom: 20px;
}
.order-info {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
  margin-bottom: 20px;
}
.status {
  padding: 3px 8px;
  border-radius: 5px;
  color: white;
  font-size: 14px;
}
.status.pending { background: orange; }
.status.confirmed { background: green; }
.status.canceled { background: red; }

.order-products table {
  width: 100%;
  border-collapse: collapse;
}
.order-products th, .order-products td {
  padding: 10px;
  border: 1px solid #ddd;
  text-align: center;
}
.order-products img {
  width: 60px;
  height: 60px;
  object-fit: cover;
}

.order-total {
  margin-top: 20px;
}
.order-total p {
  margin: 5px 0;
}
.order-total .final {
  font-size: 18px;
  font-weight: bold;
  color: red;
}

.back-btn {
  margin-top: 20px;
  padding: 8px 15px;
  background: #3498db;
  border: none;
  color: white;
  border-radius: 5px;
  cursor: pointer;
}
.back-btn:hover {
  background: #2980b9;
}
</style>
