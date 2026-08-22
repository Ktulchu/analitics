<?php

namespace app\modules\analytics\data\bids;

use app\modules\analytics\data\common\AbstractCategoryDataSource;

class CategoryDataSource extends AbstractCategoryDataSource
{

    protected function getTableName()
    {
        return 'bids';
    }
}