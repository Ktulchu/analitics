<?php

namespace app\modules\analytics\data\bids;

use app\modules\analytics\data\common\AbstractSourceDataSource;

class SourceDataSource extends AbstractSourceDataSource
{
    protected function getTableName(): string
    {
        return 'bids';
    }
}