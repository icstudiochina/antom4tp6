<?php
namespace Youweito\AntomPay;

use think\Controller;
use think\Request;
use think\Response;

class PaymentController extends Controller
{
    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function create(Request $request): Response
    {
        $result = $this->paymentService->createPayment([
            'reference_order_id' => $request->post('reference_order_id'),
            'amount'             => $request->post('amount'),
            'order_description'  => $request->post('order_description', ''),
            'buyer_email'        => $request->post('buyer_email'),
        ]);

        return json($result);
    }

    public function return(Request $request): string
    {
        return '<html><body><p>Payment processed. Redirecting...</p><script>setTimeout(function(){window.location.href="/";},3000);</script></body></html>';
    }
}
