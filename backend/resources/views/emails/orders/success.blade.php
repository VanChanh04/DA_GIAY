@component('mail::message')
<div style="text-align: center; margin-bottom: 20px;">
    <img src="https://i.postimg.cc/HsL2MFjq/logo-doc.png" alt="F3 Sneaker Logo" style="max-width: 120px;">
</div>

<h1 style="color: #ff9500; text-align: center;">Đặt hàng thành công!</h1>

Xin chào **{{ $orderSuccess->customer_name ?? 'Khách hàng' }}**,

Cảm ơn bạn đã mua hàng tại **F4 Shoe Store**. Đơn hàng của bạn đã được tiếp nhận và đang được xử lý.

---

## Chi tiết sản phẩm

<div style="background-color: #ffffff; margin: 20px 0; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden;">
    <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
        <thead>
            <tr style="background-color: #f3f4f6;">
                <th style="padding: 15px 12px; text-align: left; color: #374151; font-weight: 600; border-bottom: 2px solid #e5e7eb;">
                    Sản phẩm
                </th>
                <th style="padding: 15px 12px; text-align: center; color: #374151; font-weight: 600; border-bottom: 2px solid #e5e7eb;">
                    Size
                </th>
                <th style="padding: 15px 12px; text-align: center; color: #374151; font-weight: 600; border-bottom: 2px solid #e5e7eb;">
                    SL
                </th>
                <th style="padding: 15px 12px; text-align: right; color: #374151; font-weight: 600; border-bottom: 2px solid #e5e7eb;">
                    Giá
                </th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orderSuccess->orderItems as $index => $item)
                <tr>
                    <td style="padding: 12px; color: #374151; font-weight: 500; border-bottom: 1px solid #f3f4f6;">
                        {{ $item->product->product_name ?? 'N/A' }}
                    </td>
                    <td style="padding: 12px; text-align: center; border-bottom: 1px solid #f3f4f6;">
                        <span style="background-color: #f3f4f6; color: #374151; padding: 4px 8px; border-radius: 6px; font-weight: 600; font-size: 12px;">
                            {{ $item->variant->size ?? 'N/A' }}
                        </span>
                    </td>
                    <td style="padding: 12px; text-align: center; color: #6b7280; font-weight: 600; border-bottom: 1px solid #f3f4f6;">
                        {{ $item->quantity }}
                    </td>
                    <td style="padding: 12px; text-align: right; color: #ff9500; font-weight: 700; border-bottom: 1px solid #f3f4f6;">
                        {{ number_format($item->price, 0, ',', '.') }}₫
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f3f4f6;">
                <td colspan="3" style="padding: 15px 12px; text-align: right; color: #374151; font-weight: 700; font-size: 16px; border-top: 2px solid #e5e7eb;">
                    Tổng cộng:
                </td>
                <td style="padding: 15px 12px; text-align: right; color: #ff9500; font-weight: 800; font-size: 18px; border-top: 2px solid #e5e7eb;">
                    {{ number_format($orderSuccess->total_amount, 0, ',', '.') }}₫
                </td>
            </tr>
        </tfoot>
    </table>
</div>

---

## Thông tin đơn hàng

<div style="background-color: #f3f4f6; padding: 20px; color: #374151; margin: 15px 0; border-radius: 8px;">
    <table style="width: 100%; color: #374151;">
        <tr>
            <td style="width: 50%; vertical-align: middle;">
                <strong style="font-size: 18px;">Mã đơn hàng:</strong>
                <span style="padding: 5px 10px; margin-left: 10px; font-family: monospace; background-color: #ffffff; border-radius: 4px;">#DH{{ $orderSuccess->id }}</span>
            </td>
            <td style="width: 50%; text-align: right; vertical-align: middle;">
                <strong style="font-size: 16px;">Tổng tiền:</strong>
                <span style="font-size: 20px; margin-left: 10px; font-weight: bold;">{{ number_format($orderSuccess->total_amount, 0, ',', '.') }}₫</span>
            </td>
        </tr>
    </table>
</div>

<!-- Thông tin chi tiết đơn hàng dạng dọc để tránh xuống dòng -->
<div style="margin: 20px 0;">
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="background-color: #ffffff; padding: 15px; border-left: 4px solid #ff9500;">
                <div style="color: #6b7280; font-size: 12px; text-transform: uppercase; font-weight: bold; margin-bottom: 5px;">Phương thức thanh toán</div>
                <div style="color: #374151; font-weight: 600;">
                    @switch($orderSuccess->payment_method)
                        @case('1')
                            Thanh toán khi nhận hàng
                            @break
                        @case('2')
                            Thanh toán VNPay
                            @break
                        @default
                            {{ $orderSuccess->payment_method }}
                    @endswitch
                </div>
            </td>
        </tr>
        <tr>
            <td style="background-color: #ffffff; padding: 15px; border-left: 4px solid #ff9500;">
                <div style="color: #6b7280; font-size: 12px; text-transform: uppercase; font-weight: bold; margin-bottom: 5px;">Trạng thái đơn hàng</div>
                <div style="color: #374151; font-weight: 600;">
                    @switch($orderSuccess->status)
                        @case('1')
                            Đang xử lý
                            @break
                        @default
                            {{ $orderSuccess->status }}
                    @endswitch
                </div>
            </td>
        </tr>
        <tr>
            <td style="background-color: #ffffff; padding: 15px; border-left: 4px solid #ff9500;">
                <div style="color: #6b7280; font-size: 12px; text-transform: uppercase; font-weight: bold; margin-bottom: 5px;">Trạng thái thanh toán</div>
                <div style="color: #374151; font-weight: 600;">
                    @switch($orderSuccess->payment_status)
                        @case('1')
                            Đã thanh toán
                            @break
                        @case('2')
                            Chưa thanh toán
                            @break
                        @default
                            {{ $orderSuccess->payment_status }}
                    @endswitch
                </div>
            </td>
        </tr>
    </table>
</div>

---

<div style="background-color: #f3f4f6; padding: 20px; text-align: center; margin: 25px 0; border-radius: 8px;">
    <div style="color: #374151; font-size: 16px; font-weight: 600; margin-bottom: 8px;">
        Cảm ơn bạn đã tin tưởng và ủng hộ!
    </div>
    <div style="color: #6b7280; font-size: 14px;">
        Chúng tôi sẽ liên hệ với bạn sớm nhất để xác nhận và giao hàng.
    </div>
</div>

<div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 2px solid #e5e7eb;">
    <div style="color: #6b7280; font-size: 14px;">
        Đội ngũ <strong style="color: #ff9500;">{{ config('app.name') }}</strong>
    </div>
    <div style="color: #9ca3af; font-size: 12px; margin-top: 5px;">
        Nếu có thắc mắc, vui lòng liên hệ với chúng tôi
    </div>
</div>

@endcomponent