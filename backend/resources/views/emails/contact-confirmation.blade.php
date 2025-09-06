{{-- resources/views/emails/contact-confirmation.blade.php --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác nhận tin nhắn - F4 Shoe Store</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.5;
            color: #333;
            background-color: #f5f5f5;
            padding: 20px 0;
        }
        
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
        }
        
        /* Header - Chỉ giữ logo */
        .header {
            background: transparent;
            padding: 16px 24px;
            display: flex;
            justify-content: center; 
            
        }
        
        .header img {
            background: transparent;
            padding: 0; /* Tăng padding để logo trông cân đối hơn */
            border-radius: 0; /* Bo góc nhẹ nhàng hơn */
            max-width: 80px; /* Tăng kích thước logo một chút */
            height: auto;
            display: inline-block; /* Cho phép căn giữa bằng text-align */
            align-items: center;
            text-align: center; 
        }
        
        /* Content */
        .content {
            padding: 24px;
        }
        
        .success-banner {
            background: #f0f9f0;
            border: 1px solid #4caf50;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 24px;
            text-align: center;
            color: #2e7d2e;
            font-weight: 500;
            font-size: 14px;
        }
        
        .greeting {
            font-size: 15px;
            color: #333;
            margin-bottom: 16px;
            font-weight: 500;
        }
        
        .greeting strong {
            color: #ff7900;
            font-weight: 600;
        }
        
        .message-text {
            font-size: 14px;
            color: #555;
            margin-bottom: 24px;
            line-height: 1.6;
        }
        
        .section {
            margin-bottom: 24px;
        }
        
        .section-title {
            font-size: 15px;
            font-weight: 600;
            color: #333;
            margin-bottom: 12px;
            padding-bottom: 6px;
            border-bottom: 2px solid #ff7900;
            display: inline-block;
        }
        
        /* Info Box */
        .info-box {
            background: #fafafa;
            border: 1px solid #e5e5e5;
            border-radius: 6px;
            padding: 16px;
            margin-bottom: 24px;
        }
        
        .info-item {
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-size: 13px;
            color: #666;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        
        .info-value {
            font-size: 14px;
            color: #333;
            font-weight: 500;
        }
        
        /* Contact List */
        .contact-list {
            background: #fafafa;
            border-radius: 6px;
            padding: 16px;
            border: 1px solid #e5e5e5;
        }
        
        .contact-item {
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
        }
        
        .contact-item:last-child {
            border-bottom: none;
        }
        
        .contact-item a {
            color: #ff7900;
            text-decoration: none;
            font-weight: 500;
        }
        
        .contact-item a:hover {
            text-decoration: underline;
        }
        
        /* Thank You Section */
        .thank-you {
            background: linear-gradient(135deg, #ff7900 0%, #ff8f00 100%);
            color: white;
            padding: 12px;
            border-radius: 6px;
            text-align: center;
            margin: 24px 0;
        }
        
        .thank-you strong {
            font-size: 14px;
            display: block;
            margin-bottom: 4px;
        }
        
        .thank-you p {
            font-size: 12px;
            opacity: 0.95;
        }
        
        /* Footer */
        .footer {
            background: #f8f9fa;
            padding: 20px 24px;
            border-top: 1px solid #e5e5e5;
            text-align: center;
        }
        
        .footer-brand {
            font-size: 14px;
            font-weight: 600;
            color: #ff7900;
            margin-bottom: 8px;
        }
        
        .footer-text {
            font-size: 12px;
            color: #666;
            margin-bottom: 6px;
        }
        
        .footer-note {
            background: rgba(255, 121, 0, 0.08);
            border: 1px solid rgba(255, 121, 0, 0.2);
            border-radius: 4px;
            padding: 12px;
            margin-top: 16px;
            font-size: 11px;
            color: #666;
            text-align: center;
        }
        
        .footer-note strong {
            color: #ff7900;
        }
        
        /* Icon styles */
        .icon {
            display: inline-block;
            width: 16px;
            height: 16px;
            vertical-align: middle;
        }
        
        /* Responsive */
        @media (max-width: 600px) {
            .email-container {
                margin: 0 10px;
            }
            
            .header {
                padding: 12px 16px;
            }
            
            .header img {
                max-width: 70px; /* Giảm kích thước logo trên mobile */
            }
            
            .content {
                padding: 20px 16px;
            }
            
            .info-item {
                gap: 4px;
            }
            
            .contact-item {
                flex-wrap: wrap;
                gap: 4px;
            }
            
            .footer {
                padding: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="header">
            <img style="text-align: center;" src="https://i.postimg.cc/HsL2MFjq/logo-doc.png" alt="F3 Sneaker logo">
        </div>
        
        <!-- Content -->
        <div class="content">
            <!-- Success Banner -->
            <div class="success-banner">
                Tin nhắn của bạn đã được gửi thành công
            </div>
            
            <!-- Greeting -->
            <p class="greeting">
                Xin chào <strong>{{ $contactMessage->name }}</strong>,
            </p>
            
            <p class="message-text">
                Chúng tôi đã nhận được tin nhắn của bạn và rất trân trọng sự quan tâm. 
                Đội ngũ chăm sóc khách hàng sẽ phản hồi trong thời gian sớm nhất có thể 
                <strong style="color: #ff7900;">(thường trong vòng 24 giờ)</strong>.
            </p>
            
            <!-- Message Info -->
            <div class="section">
                <div class="section-title">Thông tin tin nhắn của bạn</div>
                <div class="info-box">
                    <div class="info-item">
                        <div class="info-label">Chủ đề</div>
                        <div class="info-value">{{ $contactMessage->subject }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Thời gian gửi</div>
                        <div class="info-value">{{ $contactMessage->created_at->format('H:i:s d/m/Y') }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Mã tham chiếu</div>
                        <div class="info-value">#{{ $contactMessage->id }}</div>
                    </div>
                </div>
            </div>
            
            <!-- Contact Info -->
            <div class="section">
                <div class="section-title">Thông tin liên hệ khác</div>
                <div class="contact-list">
                    <div class="contact-item">
                        Email: <a href="mailto:phath321@gmail.com">phath321@gmail.com</a>
                    </div>
                    <div class="contact-item">
                        Hotline: <a href="tel:+84987654321">+84 987 654 321</a>
                    </div>
                    <div class="contact-item">
                        Địa chỉ: Đ. Số 3, Tân Hưng Thuận, Quận 12, TP. Hồ Chí Minh
                    </div>
                    <div class="contact-item">
                        Website: <a href="#">www.f4sneaker.com</a>
                    </div>
                </div>
            </div>
            
            <!-- Thank You -->
            <div class="thank-you">
                <strong>Cảm ơn bạn đã tin tưởng F4 Shoe Store!</strong>
                <p>Chúng tôi sẽ liên hệ với bạn sớm nhất có thể.</p>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <div class="footer-brand">F4 Shoe Store</div>
            <div class="footer-text">Email tự động từ hệ thống</div>
            <div class="footer-text">© 2025 F4 Shoe Store. All rights reserved.</div>
            
            <div class="footer-note">
                <strong>Lưu ý:</strong> Đây là email tự động, vui lòng không reply trực tiếp. 
                Để liên hệ, sử dụng thông tin bên trên hoặc truy cập website của chúng tôi.
            </div>
        </div>
    </div>
</body>
</html>