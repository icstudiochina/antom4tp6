<?php
namespace Youweito\AntomPay\Exception;

class PaymentException extends \RuntimeException
{
    private ?string $paymentRequestId;

    public function __construct(string $message = '', ?string $paymentRequestId = null, int $code = 0, \Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->paymentRequestId = $paymentRequestId;
    }

    public function getPaymentRequestId(): ?string
    {
        return $this->paymentRequestId;
    }
}
