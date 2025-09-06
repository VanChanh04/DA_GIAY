<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderSuccessMail extends Mailable
{
    use Queueable, SerializesModels;

    public $orderSuccess; // Dữ liệu đơn hàng truyền vào

    /**
     * Create a new message instance.
     */
    public function __construct($orderSuccess)
    {
        $this->orderSuccess = $orderSuccess;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject('Đặt hàng thành công - F4 Shoe Store')
                    ->markdown('emails.orders.success');
    }
}
