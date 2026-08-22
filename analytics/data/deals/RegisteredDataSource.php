<?php

namespace app\modules\analytics\data\deals;

use app\modules\analytics\data\common\AbstractDataSource;
use yii\db\Expression;
use yii\db\Query;

class RegisteredDataSource extends AbstractDataSource
{

    public function getLines()
    {
        return [
            1 => 'Закрытые сделки'
        ];
    }

    protected function getHistoryQuery()
    {
        $historyQuery = (new Query())
            ->select([
                'd.id as "itemId"',
                new Expression('1 as "lineId"'),
                new Expression('to_timestamp(d."stateRegistrationAt")::date as date_start'),
                new Expression('current_date as date_end')
            ])
            ->from('deals d')
            ->andWhere('d."stateRegistrationAt" IS NOT NULL');

        if ($this->getAnalyticsForm()->needFilter()) {
            $historyQuery->leftJoin('objects t', 't.id = d."objectId"');
        }

        return $historyQuery;
    }
}