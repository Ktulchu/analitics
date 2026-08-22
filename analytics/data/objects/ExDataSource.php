<?php

namespace app\modules\analytics\data\objects;

use app\models\db\ContractTypes;
use app\modules\analytics\data\common\AbstractDataSource;
use yii\db\Expression;
use yii\db\Query;

class ExDataSource extends AbstractDataSource
{

    public function getLines()
    {
        return [
            1 => 'Эксклюзивные договоры'
        ];
    }

    protected function getHistoryQuery()
    {
        return (new Query())
            ->select([
                't.id as "itemId"',
                new Expression('1 as "lineId"'),
                new Expression('to_timestamp(t."createdAt")::date as date_start'),
                new Expression('coalesce(to_timestamp(t."archivedAt")::date, current_date) as date_end')
            ])
            ->from('objects t')
            ->andWhere(['t.contractTypeId' => ContractTypes::ID_EXCLUSIVE]);
    }
}