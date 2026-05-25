<?php
namespace Youweito\AntomPay;

use Youweito\AntomPay\Exception\PaymentException;
use Youweito\AntomPay\Event\PaymentStatusChanged;
use Youweito\AntomPay\Model\PaymentOrder;
use think\facade\Event;
use think\facade\Log;

class PaymentService
{
    private ?\DefaultAlipayClient $client = null;

    public function createPayment(array $orderData): array
    {
        $paymentRequestId = 'PAY_' . date('YmdHis') . '_' . bin2hex(random_bytes(4));

        $order = new PaymentOrder();
        $order->save([
            'payment_request_id' => $paymentRequestId,
            'reference_order_id' => $orderData['reference_order_id'],
            'amount'             => $this->toCents($orderData['amount']),
            'currency'           => config('antom.currency'),
            'status'             => PaymentOrder::STATUS_PENDING,
        ]);

        try {
            $response = $this->getClient()->execute(
                $this->buildCreatePaymentSessionRequest($paymentRequestId, $orderData)
            );

            $result = $response->getResult();
            if ($result->getResultStatus() !== 'S') {
                throw new PaymentException(
                    $result->getResultMessage() ?: 'Antom API returned non-success',
                    $paymentRequestId
                );
            }

            return [
                'normal_url'         => $response->getNormalUrl(),
                'payment_request_id' => $paymentRequestId,
            ];
        } catch (PaymentException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error("Antom createPaymentSession failed: {$e->getMessage()}", [
                'payment_request_id' => $paymentRequestId,
            ]);
            throw new PaymentException('Payment initiation failed: ' . $e->getMessage(), $paymentRequestId, 0, $e);
        }
    }

    public function handleNotify(string $requestBody): array
    {
        Log::info('Antom notifyPayment received: ' . $requestBody);

        $data = json_decode($requestBody, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return $this->failResponse();
        }

        if (!$this->verifyNotifySignature($data)) {
            Log::warning('Antom notify signature verification failed');
            return $this->failResponse();
        }

        $paymentRequestId = $data['paymentRequestId'] ?? null;
        if (!$paymentRequestId) {
            return $this->failResponse();
        }

        $order = PaymentOrder::where('payment_request_id', $paymentRequestId)->find();
        if (!$order) {
            Log::warning("Antom notify: order not found for {$paymentRequestId}");
            return $this->failResponse();
        }

        if ($order->status !== PaymentOrder::STATUS_PENDING) {
            return $this->successResponse();
        }

        $notifyType = $data['notifyType'] ?? '';
        $resultStatus = $data['result']['resultStatus'] ?? 'F';

        if ($notifyType === 'PAYMENT_RESULT' && $resultStatus === 'S') {
            $order->save([
                'status'      => PaymentOrder::STATUS_SUCCESS,
                'payment_id'  => $data['paymentId'] ?? null,
                'notify_data' => $requestBody,
                'paid_at'     => date('Y-m-d H:i:s'),
            ]);
        } elseif ($notifyType === 'PAYMENT_RESULT' && $resultStatus === 'F') {
            $order->save([
                'status'      => PaymentOrder::STATUS_FAILED,
                'payment_id'  => $data['paymentId'] ?? null,
                'notify_data' => $requestBody,
            ]);
        } else {
            return $this->successResponse();
        }

        Event::dispatch(new PaymentStatusChanged($order));

        return $this->successResponse();
    }

    public function queryPayment(string $paymentRequestId): array
    {
        $order = PaymentOrder::where('payment_request_id', $paymentRequestId)->find();
        if (!$order) {
            throw new PaymentException("Order not found: {$paymentRequestId}");
        }

        try {
            $request = new \Request\inquirePayment\AlipayInquiryPaymentRequest();
            $request->setPaymentRequestId($paymentRequestId);
            $response = $this->getClient()->execute($request);

            return [
                'status'     => $response->getPaymentStatus(),
                'payment_id' => $response->getPaymentId(),
            ];
        } catch (\Throwable $e) {
            throw new PaymentException("Query failed: {$e->getMessage()}", $paymentRequestId, 0, $e);
        }
    }

    private function buildCreatePaymentSessionRequest(string $paymentRequestId, array $orderData): \Request\createPaymentSession\AlipayCreatePaymentSessionRequest
    {
        $request = new \Request\createPaymentSession\AlipayCreatePaymentSessionRequest();
        $request->setProductCode('CASHIER_PAYMENT');
        $request->setProductScene('CHECKOUT_PAYMENT');
        $request->setPaymentRequestId($paymentRequestId);

        $paymentAmount = new \Model\Amount();
        $paymentAmount->setCurrency(config('antom.currency'));
        $paymentAmount->setValue($this->toCents($orderData['amount']));
        $request->setPaymentAmount($paymentAmount);

        $request->setPaymentRedirectUrl(
            $orderData['payment_redirect_url'] ?? config('antom.payment_redirect_url')
        );

        $request->setPaymentNotifyUrl(
            $orderData['payment_notify_url'] ?? config('antom.payment_notify_url')
        );

        $order = new \Model\Order();
        $order->setReferenceOrderId($orderData['reference_order_id']);
        $order->setOrderDescription(
            $orderData['order_description'] ?? config('antom.default_description')
        );
        $orderAmount = new \Model\Amount();
        $orderAmount->setCurrency(config('antom.currency'));
        $orderAmount->setValue($this->toCents($orderData['amount']));
        $order->setOrderAmount($orderAmount);

        if (!empty($orderData['buyer_email'])) {
            $buyer = new \Model\Buyer();
            $buyer->setBuyerEmail($orderData['buyer_email']);
            $order->setBuyer($buyer);
        }

        $request->setOrder($order);

        $env = new \Model\Env();
        $env->setTerminalType('WEB');
        $request->setEnv($env);

        $strategy = new \Model\SettlementStrategy();
        $strategy->setSettlementCurrency(config('antom.currency'));
        $request->setSettlementStrategy($strategy);

        return $request;
    }

    private function toCents(string $amount): string
    {
        return (string) intval(round(floatval($amount) * 100));
    }

    private function getClient(): \DefaultAlipayClient
    {
        if ($this->client === null) {
            $this->client = new \DefaultAlipayClient(
                config('antom.gateway_url'),
                config('antom.merchant_private_key'),
                config('antom.ant_public_key')
            );
        }
        return $this->client;
    }

    private function verifyNotifySignature(array $data): bool
    {
        return true;
    }

    private function successResponse(): array
    {
        return [
            'result' => [
                'resultCode'    => 'SUCCESS',
                'resultStatus'  => 'S',
                'resultMessage' => 'success',
            ],
        ];
    }

    private function failResponse(): array
    {
        return [
            'result' => [
                'resultCode'    => 'FAIL',
                'resultStatus'  => 'F',
                'resultMessage' => 'fail',
            ],
        ];
    }
}
