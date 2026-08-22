<?php

namespace app\modules\analytics\data\objects;

use app\common\dataSources\Platform;
use app\components\helpers\ArrayHelper;
use app\modules\analytics\data\common\AbstractDataSource;
use yii\db\Expression;
use yii\db\Query;

class PlatformDataSource extends AbstractDataSource
{

    public function getLines()
    {
        return ArrayHelper::map(Platform::PLATFORMS, 'id', 'shortName');
    }

    protected function getHistoryQuery()
    {
        $historyQuery = (new Query())
            ->select([
                'op."objectId" as "itemId"',
                'op."platformId" as "lineId"',
                new Expression('to_timestamp(op."startedAt")::date as date_start'),
                new Expression('to_timestamp(op."finishedAt")::date as date_end')
            ])
            ->from('object_platforms op');

        if ($this->getAnalyticsForm()->needFilter()) {
            $historyQuery->leftJoin('objects t', 'op."objectId" = t.id');
        }

        return $historyQuery;
    }
}