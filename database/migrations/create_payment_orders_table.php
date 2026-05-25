<?php
use think\migration\Migrator;
use think\migration\db\Column;

class CreatePaymentOrdersTable extends Migrator
{
    public function change()
    {
        $table = $this->table('payment_orders', ['id' => 'id', 'engine' => 'InnoDB', 'comment' => 'Antom payment orders']);

        $table->addColumn('payment_request_id', 'string', ['limit' => 64, 'null' => false, 'comment' => 'Payment request ID (idempotency key)'])
            ->addColumn('reference_order_id', 'string', ['limit' => 64, 'null' => false, 'comment' => 'Business order reference'])
            ->addColumn('payment_id', 'string', ['limit' => 64, 'null' => true, 'default' => null, 'comment' => 'Antom payment ID'])
            ->addColumn('amount', 'integer', ['null' => false, 'comment' => 'Amount in HKD cents'])
            ->addColumn('currency', 'string', ['limit' => 3, 'null' => false, 'default' => 'HKD', 'comment' => 'Currency code'])
            ->addColumn('status', 'string', ['limit' => 16, 'null' => false, 'default' => 'PENDING', 'comment' => 'PENDING/SUCCESS/FAILED/CLOSED'])
            ->addColumn('notify_data', 'text', ['null' => true, 'comment' => 'Raw notifyPayment payload'])
            ->addColumn('created_at', 'datetime', ['null' => false])
            ->addColumn('updated_at', 'datetime', ['null' => false])
            ->addColumn('paid_at', 'datetime', ['null' => true, 'default' => null, 'comment' => 'Payment success time'])
            ->addIndex('payment_request_id', ['unique' => true])
            ->addIndex('reference_order_id')
            ->addIndex('status')
            ->addIndex('created_at')
            ->create();
    }
}
