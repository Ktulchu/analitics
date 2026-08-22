<?php

namespace app\modules\analytics\data\deals;

use app\components\helpers\ArrayHelper;
use app\models\db\Deals;
use app\models\users\User;
use app\modules\analytics\data\common\AbstractDataSource;
use yii\db\Expression;
use yii\db\Query;

class LawyerDataSource extends AbstractDataSource
{
    /**
     * @var array
     */
    private $lawyers;

    public function getLines()
    {
        if (!is_null($this->lawyers)) {
            return $this->lawyers;
        }

        $lawyers = User::find()
            ->where([
                'isActive' => true,
                'isDeleted' => false,
                'archivedAt' => null,
            ])
            ->andWhere("roles ?? 'roleLawer'")
            ->orderBy('lastName')->all();

        $this->lawyers = ArrayHelper::map($lawyers, 'id', 'nameAndInitials');
        return $this->lawyers;
    }

    protected function getHistoryQuery()
    {
        $historyQuery = (new Query())
            ->select([
                'd.id as "itemId"',
                'd."lawerId" as "lineId"',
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