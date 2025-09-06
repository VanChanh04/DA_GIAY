<template>
  <main class="about-main">
    <div class="about-hero">
      <div class="hero-content">
        <h1 class="hero-title">Về F3 Sneaker</h1>
        <p class="hero-subtitle">Nơi thời trang gặp gỡ công nghệ, mang đến trải nghiệm mua sắm tuyệt vời</p>
      </div>
    </div>

    <div class="about-container">
      <section class="section intro-section">
        <div class="section-header">
          <h2 class="section-title">
            <span class="title-icon">🏢</span>
            Giới thiệu
          </h2>
        </div>
        <div class="section-content">
          <p class="section-text">
            <strong>F3 Sneaker</strong> là công ty hoạt động trong lĩnh vực thương mại điện tử và dịch vụ,
            với sứ mệnh trở thành cầu nối đáng tin cậy giữa các đối tác và khách hàng trên toàn quốc. 
            Chúng tôi chuyên cung cấp các dòng giày thể thao, sneaker chính hãng với mẫu mã đa dạng, 
            phong cách hiện đại, phù hợp với nhiều đối tượng người dùng từ giới trẻ năng động đến 
            những người yêu thích thời trang đường phố.
          </p>
          <p class="section-text">
            F3 Sneaker định hướng phát triển thành một nền tảng mua sắm trực tuyến mang lại trải nghiệm
            chân thực nhất cho người dùng. Với những tính năng tương tác đặc biệt trong tương lai, 
            website không chỉ là nơi mua sắm mà còn là không gian trải nghiệm thời trang sống động, 
            giúp người dùng dễ dàng lựa chọn và cảm nhận sản phẩm một cách trực quan.
          </p>
          <div class="company-info">
            <div class="info-item">
              <span class="info-label">Mã số thuế:</span>
              <span class="info-value">11111</span>
            </div>
            <div class="info-item">
              <span class="info-label">Địa chỉ:</span>
              <span class="info-value">Số nhà 345, Hẻm 404, phường Tân Chánh Hiệp, Quận 12, TP. Hồ Chí Minh, Việt Nam</span>
            </div>
          </div>
        </div>
      </section>

      <section class="section mission-section">
        <div class="section-header">
          <h2 class="section-title">
            <span class="title-icon">🎯</span>
            Lý do F3 Sneaker ra đời
          </h2>
        </div>
        <div class="section-content">
          <p class="section-text">
            Chúng ta luôn cảm thấy khó chịu khi mua hàng online, đặc biệt là khi chọn mua các sản phẩm thời trang. 
            Vì sao lại như vậy? Đơn giản là vì yếu tố trải nghiệm – thứ quan trọng nhất khi lựa chọn một món đồ 
            thời trang – gần như không tồn tại trên các nền tảng mua sắm truyền thống.
          </p>
          <p class="section-text">
            Không thể chạm, không thể ướm thử, không cảm nhận được chất liệu hay sự vừa vặn – tất cả những điều đó 
            khiến quá trình mua sắm trở nên thiếu tin tưởng và dễ gây thất vọng.
          </p>
          <p class="section-text">
            Chính vì thế, <strong>F3 Sneaker</strong> ra đời với mục tiêu tạo nên một trải nghiệm mua sắm trực tuyến khác biệt. 
            Chúng tôi mong muốn mang đến cho người dùng cảm giác chân thực nhất khi lựa chọn sản phẩm thời trang – 
            không chỉ qua hình ảnh đẹp mắt mà còn thông qua các công nghệ hỗ trợ tương tác trực quan, mô phỏng thực tế, 
            từ đó giúp việc mua sắm online trở nên dễ dàng, thú vị và đáng tin cậy hơn.
          </p>
          <div class="image-container">
            <img src="/src/assets/images/bannerAbout.png" alt="Online Shopping Experience" class="feature-image" />
          </div>
        </div>
      </section>

      <section class="section commitment-section">
        <div class="section-header">
          <h2 class="section-title">
            <span class="title-icon">🤝</span>
            Cam kết của chúng tôi
          </h2>
        </div>
        <div class="section-content">
          <p class="section-text">
            Tại <strong>F3 Sneaker</strong>, chúng tôi luôn đặt sự hài lòng của khách hàng làm trung tâm cho mọi hoạt động.
          </p>
          <div class="commitments-grid">
            <div class="commitment-card">
              <div class="commitment-icon">✨</div>
              <h3 class="commitment-title">Sản phẩm chất lượng cao</h3>
              <p class="commitment-desc">Kiểm soát nguồn gốc, chất liệu bền bỉ, hợp xu hướng thời trang hiện đại</p>
            </div>
            <div class="commitment-card">
              <div class="commitment-icon">🚚</div>
              <h3 class="commitment-title">Dịch vụ tận tâm</h3>
              <p class="commitment-desc">Tư vấn chuyên nghiệp, giao hàng nhanh chóng và thân thiện</p>
            </div>
            <div class="commitment-card">
              <div class="commitment-icon">💰</div>
              <h3 class="commitment-title">Giá cả hợp lý</h3>
              <p class="commitment-desc">Minh bạch, phù hợp với chất lượng sản phẩm và dịch vụ</p>
            </div>
          </div>
        </div>
      </section>
    </div>
  </main>
</template>

<style scoped>
/* Import Google Fonts */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap');

.about-main {
  min-height: 100vh;
  background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
}

/* Hero Section */
.about-hero {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  padding: 80px 0;
  text-align: center;
  position: relative;
  overflow: hidden;
}

.about-hero::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/><circle cx="50" cy="10" r="0.5" fill="white" opacity="0.1"/><circle cx="10" cy="60" r="0.5" fill="white" opacity="0.1"/><circle cx="90" cy="40" r="0.5" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
  opacity: 0.3;
}

.hero-content {
  position: relative;
  z-index: 2;
  max-width: 800px;
  margin: 0 auto;
  padding: 0 20px;
}

.hero-title {
  font-family: 'Poppins', sans-serif;
  font-size: 3.5rem;
  font-weight: 700;
  margin-bottom: 20px;
  text-shadow: 0 2px 4px rgba(0,0,0,0.1);
  letter-spacing: -0.02em;
}

.hero-subtitle {
  font-family: 'Inter', sans-serif;
  font-size: 1.25rem;
  font-weight: 400;
  opacity: 0.9;
  line-height: 1.6;
  max-width: 600px;
  margin: 0 auto;
}

/* Main Container */
.about-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 60px 20px;
}

/* Section Styles */
.section {
  margin-bottom: 40px;
  background: white;
  border-radius: 16px;
  box-shadow: 0 4px 20px rgba(0,0,0,0.08);
  overflow: hidden;
  transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.section:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 30px rgba(0,0,0,0.12);
}

.section-header {
  background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
  padding: 40px 40px 20px;
  border-bottom: 1px solid #e2e8f0;
}

.section-title {
  font-family: 'Poppins', sans-serif;
  font-size: 2rem;
  font-weight: 600;
  color: #1e293b;
  margin: 0;
  display: flex;
  align-items: center;
  gap: 12px;
}

.title-icon {
  font-size: 1.8rem;
}

.section-content {
  padding: 40px;
}

.section-text {
  font-family: 'Inter', sans-serif;
  font-size: 1.3rem;
  line-height: 1.8;
  color: #475569;
  margin-bottom: 24px;
  text-align: justify;
}

.section-text strong {
  color: #1e293b;
  font-weight: 600;
}

/* Company Info */
.company-info {
  background: #f8fafc;
  border-radius: 12px;
  padding: 24px;
  margin-top: 32px;
  border-left: 2px solid #667eea;
}

.info-item {
  display: flex;
  margin-bottom: 16px;
  align-items: flex-start;
}

.info-item:last-child {
  margin-bottom: 0;
}

.info-label {
  font-family: 'Inter', sans-serif;
  font-weight: 600;
  font-size: 1.1rem;
  color: #1e293b;
  min-width: 120px;
  margin-right: 16px;
}

.info-value {
  font-family: 'Inter', sans-serif;
  font-size: 1.1rem;
  color: #475569;
  flex: 1;
}

/* Image Container */
.image-container {
  margin-top: 40px;
  text-align: center;
}

.feature-image {
  max-width: 100%;
  height: auto;
  border-radius: 12px;
  box-shadow: 0 8px 25px rgba(0,0,0,0.15);
  transition: transform 0.3s ease;
}

.feature-image:hover {
  transform: scale(1.02);
}

/* Commitments Grid */
.commitments-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 32px;
  margin-top: 40px;
}

.commitment-card {
  background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
  border-radius: 16px;
  padding: 32px;
  text-align: center;
  border: 1px solid #e2e8f0;
  transition: all 0.3s ease;
}

.commitment-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 12px 30px rgba(0,0,0,0.15);
  border-color: #667eea;
}

.commitment-icon {
  font-size: 3rem;
  margin-bottom: 20px;
  display: block;
}

.commitment-title {
  font-family: 'Poppins', sans-serif;
  font-size: 1.25rem;
  font-weight: 600;
  color: #1e293b;
  margin-bottom: 16px;
}

.commitment-desc {
  font-family: 'Inter', sans-serif;
  font-size: 1.1rem;
  line-height: 1.6;
  color: #64748b;
}

/* Responsive Design */
@media (max-width: 768px) {
  .hero-title {
    font-size: 2.5rem;
  }
  
  .hero-subtitle {
    font-size: 1.1rem;
  }
  
  .about-container {
    padding: 40px 16px;
  }
  
  .section-header,
  .section-content {
    padding: 24px;
  }
  
  .section-title {
    font-size: 1.5rem;
  }
  
  .commitments-grid {
    grid-template-columns: 1fr;
    gap: 24px;
  }
  
  .info-item {
    flex-direction: column;
    gap: 8px;
  }
  
  .info-label {
    min-width: auto;
  }
}

@media (max-width: 480px) {
  .hero-title {
    font-size: 2rem;
  }
  
  .section-title {
    font-size: 1.25rem;
  }
  
  .section-text {
    font-size: 1.1rem;
  }
}
</style>