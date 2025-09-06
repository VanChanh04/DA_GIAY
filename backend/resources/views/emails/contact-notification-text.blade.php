
Tin nhắn liên hệ mới từ F3 Sneaker

Họ và tên: {{ $contactMessage->name }}
Email: {{ $contactMessage->email }}
@if($contactMessage->phone)
Số điện thoại: {{ $contactMessage->phone }}
@endif
Chủ đề: {{ $contactMessage->subject }}

Tin nhắn:
{{ $contactMessage->message }}

Thời gian: {{ $contactMessage->created_at->format('H:i:s d/m/Y') }}
IP Address: {{ $contactMessage->ip_address }}
ID: #{{ $contactMessage->id }}


---
Để phản hồi khách hàng, vui lòng reply email này hoặc liên hệ trực tiếp.