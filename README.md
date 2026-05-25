# Antom Pay for ThinkPHP 6.x

Antom payment gateway integration for ThinkPHP 6.x — Hong Kong Hosted Checkout.

Supports: AlipayHK, Octopus, PayMe, UnionPay, Credit Cards. Currency: HKD.

## Installation

```bash
composer require antom4tp6
```

## Setup

1. Add to your `.env`:

```
antom.client_id=YOUR_CLIENT_ID
antom.merchant_private_key=YOUR_PRIVATE_KEY
antom.ant_public_key=ANTOM_PUBLIC_KEY
antom.payment_notify_url=https://yourdomain.com/payment/notify
antom.payment_redirect_url=https://yourdomain.com/payment/return
```

2. Run migration: `php think migrate:run`

3. Exclude CSRF in `app/middleware.php`:

```php
return [
    'think\middleware\SessionInit',
];
```

## Usage

```php
use Youweito\AntomPay\PaymentService;

$result = $payment->createPayment([
    'reference_order_id' => $regId,
    'amount'             => '100.00',
    'order_description'  => 'Registration Fee',
    'buyer_email'        => $email,
]);

return redirect($result['normal_url']);
```

Listen for status changes:

```php
use Youweito\AntomPay\Event\PaymentStatusChanged;

class MyListener
{
    public function handle(PaymentStatusChanged $event)
    {
        if ($event->paymentOrder->isPaid()) {
            // Update your business record
        }
    }
}
```
