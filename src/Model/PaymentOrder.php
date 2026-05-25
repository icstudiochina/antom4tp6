<?php
namespace Youweito\AntomPay\Model;

use think\Model;

class PaymentOrder extends Model
{
    protected $name = 'payment_orders';
    protected $autoWriteTimestamp = true;

    const STATUS_PENDING = 'PENDING';
    const STATUS_SUCCESS = 'SUCCESS';
    const STATUS_FAILED  = 'FAILED';
    const STATUS_CLOSED  = 'CLOSED';

    protected $schema = [
        'id'                  => 'bigint',
        'payment_request_id'  => 'string',
        'reference_order_id'  => 'string',
        'payment_id'          => 'string',
        'amount'              => 'int',
        'currency'            => 'string',
        'status'              => 'string',
        'notify_data'         => 'string',
        'created_at'          => 'datetime',
        'updated_at'          => 'datetime',
        'paid_at'             => 'datetime',
    ];

    public function scopePending($query)
    {
        $query->where('status', self::STATUS_PENDING);
    }

    public function scopeSuccess($query)
    {
        $query->where('status', self::STATUS_SUCCESS);
    }

    public function isPaid(): bool
    {
        return $this->getAttr('status') === self::STATUS_SUCCESS;
    }
}
