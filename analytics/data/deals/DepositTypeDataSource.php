<?php

namespace app\modules\analytics\data\deals;

use app\models\db\Deals;
use app\modules\analytics\data\common\AbstractDataSource;
use yii\db\Expression;
use yii\db\Query;

class DepositTypeDataSource extends AbstractDataSource
{

    public function getLines()
    {
        return Deals::DEPOSIT_TYPES;
    }

    protected function getHistoryQuery()
    {
        $historyQuery = (new Query())
            ->select([
                'd.id as "itemId"',
                'd."depositTypeId" as "lineId"',
                new Expression('to_timestamp(d."createdAt")::date as date_start'),
                new Expression('coalesce(to_timestamp(d."archivedAt")::date, current_date) as date_end')
            ])
            ->from('deals d');

        if ($this->getAnalyticsForm()->needFilter()) {
            $historyQuery->leftJoin('objects t', 't.id = d."objectId"');
        }

        return $historyQuery;
    }
}
