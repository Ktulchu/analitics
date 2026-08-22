<?php

namespace app\modules\analytics\data\deals;

use app\models\db\DealPayments;
use app\modules\analytics\data\common\AbstractDataSource;
use yii\db\Expression;
use yii\db\Query;
use yii\helpers\ArrayHelper;

class PaymentDataSource extends AbstractDataSource
{
    /**
     * @var array
     */
    private $payments;

    public function getLines()
    {
        if (!is_null($this->payments)) {
            return $this->payments;
        }

        $payments = DealPayments::find()->andWhere(['isDeleted' => false])->all();
        $this->payments = ArrayHelper::map($payments, 'id', 'title');
        return $this->payments;
    }

    protected function getHistoryQuery()
    {
        $historyQuery = (new Query())
            ->select([
                'd.id as "itemId"',
                'b."dealPaymentId" as "lineId"',
                new Expression('to_timestamp(d."createdAt")::date as date_start'),
                new Expression('coalesce(to_timestamp(d."archivedAt")::date, current_date) as date_end')
            ])
            ->from('deals d')
            ->innerJoin('bids b', 'b.id = d."bidId"');

        if ($this->getAnalyticsForm()->needFilter()) {
            $historyQuery->leftJoin('objects t', 't.id = d."objectId"');
        }

        return $historyQuery;
    }
}