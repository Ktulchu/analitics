<?php

namespace app\modules\analytics\data\objects;

use app\modules\analytics\data\common\AbstractSourceDataSource;

class SourceDataSource extends AbstractSourceDataSource
{
    /**
     * @return string
     */
    protected function getTableName(): string
    {
        return 'objects';
    }
}