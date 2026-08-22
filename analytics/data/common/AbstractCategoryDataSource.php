<?php

namespace app\modules\analytics\data\common;

use app\common\dataSources\Category;
use yii\db\Expression;
use yii\db\Query;

abstract class AbstractCategoryDataSource extends AbstractDataSource
{
    abstract protected function getTableName();

    public function getLines()
    {
        $values = array_map(function ($value) {return $value['label'];},Category::CATEGORIES);
        $keys = array_keys(Category::CATEGORIES);
        return array_combine($keys, $values);
    }

    protected function getHistoryQuery()
    {
        return (new Query())
            ->select([
                't.id as "itemId"',
                't."categoryId" as "lineId"',
                new Expression('to_timestamp(t."createdAt")::date as date_start'),
                new Expression('coalesce(to_timestamp(t."archivedAt")::date, current_date) as date_end')
            ])
            ->from($this->getTableName() . ' t');
    }
}