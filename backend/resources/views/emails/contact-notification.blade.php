<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tin nhắn liên hệ mới - F4 Shoe Store</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f4f4f4;
            padding: 20px 0;
        }
        
        .email-container {
            max-width: 640px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        /* Header */
        .header {
            background: transparent;
            padding: 20px;
            display: flex;
            
        }
        
        .header img {
            background: transparent;
            padding: 0;
            border-radius: 0;
            max-width: 90px;
            height: auto;
            display: inline-block; 
            justify-content: center;
            align-items: center;
            text-align: center; 
        }
        
        /* Content */
        .content {
            padding: 32px;
        }
        
        .alert-banner {
            background: #fff7f0;
            border: 1px solid #ff7900;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 24px;
            font-size: 14px;
            color: #d75f00;
            text-align: center;
            font-weight: 500;
        }
        
        .section {
            margin-bottom: 28px;
        }
        
        .section-title {
            font-size: 16px;
            font-weight: 600;
            color: #222;
            margin-bottom: 12px;
            padding-bottom: 6px;
            border-bottom: 2px solid #ff7900;
            display: inline-block;
        }
        
        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-bottom: 20px;
        }
        
        .info-item {
            background: #f9f9f9;
            padding: 14px;
            border-radius: 8px;
            border: 1px solid #e8e8e8;
        }
        
        .info-label {
            font-size: 12px;
            color: #555;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
        }
        
        .info-value {
            font-size: 14px;
            color: #333;
            font-weight: 500;
        }
        
        .info-value a {
            color: #ff7900;
            text-decoration: none;
        }
        
        .info-value a:hover {
            text-decoration: underline;
        }
        
        /* Message Box */
        .message-box {
            background: #f9f9f9;
            border: 1px solid #e5e5e5;
            border-radius: 8px;
            padding: 16px;
        }
        
        .message-header {
            font-size: 13px;
            color: #555;
            margin-bottom: 8px;
            text-transform: uppercase;
            font-weight: 600;
        }
        
        .message-content {
            background: #ffffff;
            padding: 16px;
            border-radius: 6px;
            font-size: 14px;
            line-height: 1.7;
            color: #333;
            white-space: pre-wrap;
            word-wrap: break-word;
            border: 1px solid #e9ecef;
        }
        
        /* Action Button */
        .action-section {
            text-align: center;
            padding: 24px 0;
            border-top: 1px solid #e5e5e5;
            margin-top: 28px;
        }
        
        .btn-reply {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ff7900;
            color: #ffffff;
            padding: 12px 28px;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            transition: background 0.2s ease;
        }
        
        .btn-reply:hover {
            background: #e66a00;
        }
        
        /* Footer */
        .footer {
            background: #f8f9fa;
            padding: 24px;
            border-top: 1px solid #e5e5e5;
            text-align: center;
        }
        
        .footer-brand {
            font-size: 15px;
            font-weight: 600;
            color: #ff7900;
            margin-bottom: 8px;
        }
        
        .footer-text {
            font-size: 12px;
            color: #666;
            margin-bottom: 8px;
        }
        
        .footer-links {
            margin: 12px 0;
        }
        
        .footer-link {
            color: #ff7900;
            text-decoration: none;
            font-size: 12px;
            margin: 0 10px;
        }
        
        .footer-link:hover {
            text-decoration: underline;
        }
        
        .footer-note {
            background: rgba(255, 121, 0, 0.1);
            border: 1px solid rgba(255, 121, 0, 0.15);
            border-radius: 6px;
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
                margin: 0 12px;
                border-radius: 8px;
            }
            
            .header {
                padding: 16px;
            }
            
            .header img {
                max-width: 80px;
            }
            
            .content {
                padding: 24px 16px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            .btn-reply {
                width: 100%;
                justify-content: center;
                padding: 12px;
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
            <!-- Alert -->
            <div class="alert-banner">
                📧 Bạn có một tin nhắn liên hệ mới cần được xử lý
            </div>
            
            <!-- Customer Info -->
            <div class="section">
                <div class="section-title">Thông tin khách hàng</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Họ và tên</div>
                        <div class="info-value">{{ $contactMessage->name }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value">
                            <a href="mailto:{{ $contactMessage->email }}">{{ $contactMessage->email }}</a>
                        </div>
                    </div>
                    @if($contactMessage->phone)
                    <div class="info-item">
                        <div class="info-label">Số điện thoại</div>
                        <div class="info-value">
                            <a href="tel:{{ $contactMessage->phone }}">{{ $contactMessage->phone }}</a>
                        </div>
                    </div>
                    @endif
                    <div class="info-item">
                        <div class="info-label">Chủ đề</div>
                        <div class="info-value">{{ $contactMessage->subject }}</div>
                    </div>
                </div>
            </div>
            
            <!-- Message -->
            <div class="section">
                <div class="section-title">Nội dung tin nhắn</div>
                <div class="message-box">
                    <div class="message-header">Tin nhắn từ khách hàng:</div>
                    <div class="message-content">{!! nl2br(e($contactMessage->message)) !!}</div>
                </div>
            </div>
            
            <!-- Action -->
            <div class="action-section">
                <a href="mailto:{{ $contactMessage->email }}?subject=Re: {{ $contactMessage->subject }}" class="btn-reply">
                    <span class="icon">↩</span>
                    Trả lời khách hàng
                </a>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <div class="footer-brand">F4 Shoe Store</div>
            <div class="footer-text">Email thông báo tự động từ hệ thống</div>
            <div class="footer-text">© 2025 F4 Shoe Store. All rights reserved.</div>
            <div class="footer-links">
                <a href="https://www.f4sneaker.com" class="footer-link">Website</a>
                <a href="mailto:support@f4sneaker.com" class="footer-link">Hỗ trợ</a>
                <a href="#" class="footer-link">Admin Panel</a>
            </div>
            <div class="footer-note">
                <strong>Lưu ý:</strong> Email này được gửi tự động. Để phản hồi khách hàng, vui lòng sử dụng nút "Trả lời khách hàng".
            </div>
        </div>
    </div>
</body>
</html>