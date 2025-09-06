<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Kết quả thanh toán VNPay</title>
</head>
<body>
    <h1>Kết quả thanh toán VNPay</h1>
    @if(request()->vnp_ResponseCode == '00')
        <p>Thanh toán thành công!</p>
    @else
        <p>Thanh toán thất bại hoặc bị hủy.</p>
    @endif
</body>
</html>
