{{-- resources/views/emails/contact-confirmation-text.blade.php --}}
Xác nhận tin nhắn - F3 Sneaker

Xin chào {{ $contactMessage->name }},

Chúng tôi đã nhận được tin nhắn của bạn và sẽ phản hồi trong thời gian sớm nhất có thể (thường trong vòng 24 giờ).

Thông tin tin nhắn của bạn:
- Chủ đề: {{ $contactMessage->subject }}
- Thời gian gửi: {{ $contactMessage->created_at->format('H:i:s d/m/Y') }}
- Mã tham chiếu: #{{ $contactMessage->id }}

Thông tin liên hệ khác:
- Email: phath321@gmail.com
- Hotline: +84 987654321
- Địa chỉ: Đ. Số 3, Tân Hưng Thuận, Quận 12, Hồ Chí Minh

Cảm ơn bạn đã tin tưởng F3 Sneaker!
Chúng tôi luôn nỗ lực mang đến trải nghiệm tốt nhất cho khách hàng.

---
Email này được gửi tự động từ hệ thống F3 Sneaker
Vui lòng không reply email này. Để liên hệ, sử dụng thông tin bên trên.
