<?php
namespace Youweito\AntomPay;

use think\Service;

class AntomService extends Service
{
    public function register()
    {
        $this->app->config->load(__DIR__ . '/../config/antom.php', 'antom');
        $this->loadRoutesFrom(__DIR__ . '/../route/payment.php');
    }

    public function boot()
    {
        //
    }
}
