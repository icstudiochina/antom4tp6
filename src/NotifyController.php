<?php
namespace Youweito\AntomPay;

use think\Response;

class NotifyController
{
    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function handle(): Response
    {
        $body = file_get_contents('php://input');
        $result = $this->paymentService->handleNotify($body);
        return json($result);
    }
}
