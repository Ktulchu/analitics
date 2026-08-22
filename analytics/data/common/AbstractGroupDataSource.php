<?php

namespace app\modules\analytics\data\common;

use app\modules\analytics\models\AbstractAnalyticsForm;
use yii\db\Expression;
use yii\db\Query;

abstract class AbstractGroupDataSource extends AbstractDataSource
{
    /**
     * @var array
     */
    private $groupLeaders;

    abstract protected function getTableName();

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
                't.id as "itemId"',
                new Expression('case when u.id in (' . $leaderIds . ') then u.id else u."parentId" end as "lineId"'),
                new Expression('to_timestamp(t."createdAt")::date as date_start'),
                new Expression('coalesce(to_timestamp(t."archivedAt")::date, current_date) as date_end')
            ])
            ->from($this->getTableName() . ' t')
            ->innerJoin('users u', 'u.id = t."realtorId"');
    }
}
