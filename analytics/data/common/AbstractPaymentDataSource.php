<?php

namespace app\modules\analytics\data\common;

use app\models\db\DealPayments;
use yii\db\Expression;
use yii\db\Query;
use yii\helpers\ArrayHelper;

abstract class AbstractPaymentDataSource extends AbstractDataSource
{
    /**
     * @var array
     */
    private $payments;

    abstract protected function getTableName();

    public function getLines()
    {
        if (!is_null($this->payments)) {
            return $this->payments;
        }

        $payments = DealPayments::find()->andWhere(['isDeleted' => false])->all();
        $this->payments = ArrayHelper::map($payments, 'id', 'title');
        return $this->payments;
    }

    /**
     * @return mixed|Query
     */
    protected function getHistoryQuery()
    {
        return (new Query())
            ->select([
                't.id as "itemId"',
                't."dealPaymentId" as "lineId"',
                new Expression('to_timestamp(t."createdAt")::date as date_start'),
                new Expression('coalesce(to_timestamp(t."archivedAt")::date, current_date) as date_end')
            ])
            ->from($this->getTableName() . ' t');
    }
}