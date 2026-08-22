<?php

namespace app\modules\analytics\data\objects;

use app\modules\analytics\data\common\AbstractCategoryDataSource;

class CategoryDataSource extends AbstractCategoryDataSource
{

    protected function getTableName()
    {
        return 'objects';
    }
}