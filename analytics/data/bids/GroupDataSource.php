<?php

namespace app\modules\analytics\data\bids;

use app\modules\analytics\data\common\AbstractGroupDataSource;

class GroupDataSource extends AbstractGroupDataSource
{

    protected function getTableName()
    {
        return 'bids';
    }
}