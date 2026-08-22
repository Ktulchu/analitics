<?php

namespace app\modules\analytics\data\deals;

use app\modules\analytics\data\common\AbstractDataSource;
use app\modules\analytics\models\AbstractAnalyticsForm;
use yii\db\Expression;
use yii\db\Query;

class GroupDataSource extends AbstractDataSource
{
    /**
     * @var array
     */
    private $groupLeaders;

    public function getLines()
    {
        if (!is_null($this->groupLeaders)) {
            return $this->groupLeaders;
        }

        $this->groupLeaders = AbstractAnalyticsForm::getGroupLeaderOptions($this->getAnalyticsForm()->agencyId);
        return $this->groupLeaders;
    }

    protected function getHistoryQuery()
    {
        $leaderIds = implode(',', array_map('intval', array_keys($this->getLines())));
        return (new Query())
            ->select([
                'd.id as "itemId"',
                new Expression('case when u.id in (' . $leaderIds . ') then u.id else u."parentId" end as "lineId"'),
                new Expression('to_timestamp(d."createdAt")::date as date_start'),
                new Expression('coalesce(to_timestamp(d."archivedAt")::date, current_date) as date_end')
            ])
            ->from('deals d')
            // Выдаем объектам алиас "t", чтобы работали фильтры в AbstractDataSource
            ->innerJoin('objects t', 't.id = d."objectId"')
            ->innerJoin('users u', 'u.id = t."realtorId"');
    }
}
