<?php

namespace app\modules\analytics\data\objects;

use app\modules\analytics\data\common\AbstractGroupDataSource;

class GroupDataSource extends AbstractGroupDataSource
{

    protected function getTableName()
    {
        return 'objects';
    }
}