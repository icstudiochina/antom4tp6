<?php
namespace Youweito\AntomPay\Event;

use Youweito\AntomPay\Model\PaymentOrder;

class PaymentStatusChanged
{
    public PaymentOrder $paymentOrder;

    public function __construct(PaymentOrder $paymentOrder)
    {
        $this->paymentOrder = $paymentOrder;
    }
}
