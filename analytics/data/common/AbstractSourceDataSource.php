<?php

namespace app\modules\analytics\data\common;

use app\components\helpers\ArrayHelper;
use app\models\db\Sources;
use yii\db\Expression;
use yii\db\Query;

abstract class AbstractSourceDataSource extends AbstractDataSource
{
    /**
     * @var array
     */
    private $sources;

    /**
     * @return string
     */
    abstract protected function getTableName(): string;

    /**
     * @return array|mixed
     */
    public function getLines()
    {
        if (!is_null($this->sources)) {
            return $this->sources;
        }

        $sources = Sources::find()->andWhere(['isDeleted' => false])->all();
        $this->sources = ArrayHelper::map($sources, 'id', 'title');
        return $this->sources;
    }

    /**
     * @return mixed|Query
     */
    protected function getHistoryQuery()
    {
        return (new Query())
            ->select([
                't.id as "itemId"',
                't."sourceId" as "lineId"',
                new Expression('to_timestamp(t."createdAt")::date as date_start'),
                new Expression('coalesce(to_timestamp(t."archivedAt")::date, current_date) as date_end')
            ])
            ->from($this->getTableName() . ' t');
    }
}