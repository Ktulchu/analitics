<?php

namespace app\modules\analytics\data\bids;

use app\modules\analytics\data\common\AbstractPaymentDataSource;

class PaymentDataSource extends AbstractPaymentDataSource
{

    protected function getTableName()
    {
        return 'bids';
    }
}