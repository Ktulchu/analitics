<?php

namespace app\modules\analytics\data\common;

use app\models\step\Step;
use yii\db\Expression;
use yii\db\Query;
use yii\helpers\ArrayHelper;

abstract class AbstractStepDataSource extends AbstractDataSource
{
    /**
     * @var array
     */
    private $steps;

    /**
     * @return mixed
     */
    abstract protected function getSection();

    public function getLines()
    {
        if (!is_null($this->steps)) {
            return $this->steps;
        }

        $steps = Step::findAll(['section' => $this->getSection()]);
        $this->steps = ArrayHelper::map($steps, 'id', 'title');
        return $this->steps;
    }

    /**
     * @return Query
     */
    protected function getHistoryQuery(): Query
    {
        $rankingQuery = (new Query())
            ->select([
                '"stepId" as "lineId"',
                'modelId',
                new Expression('to_timestamp("createdAt")::date as d'),
                new Expression('dense_rank() over (partition by "modelId" order by id) as n')
            ])
            ->from('step_history')
            ->andWhere('"createdAt" is not null')
            ->andWhere(['stepId' => array_keys($this->getLines())]);

        $historyQuery = (new Query())
            ->withQuery($rankingQuery, 'r1')
            ->select([
                'r1."lineId"',
                'r1."modelId" as "itemId"',
                'r1.d as date_start',
                new Expression('coalesce(r2.d, current_date) as date_end')
            ])
            ->from('r1')
            ->leftJoin('r1 as r2', 'r1.n + 1 = r2.n and r1."modelId" = r2."modelId"');

        $analyticsForm = $this->getAnalyticsForm();
        if ($analyticsForm->needFilter()) {
            $tableName = $this->getSection() == Step::SECTION_OBJECT ? 'objects' : 'bids';
            $historyQuery->leftJoin("$tableName t", 't.id = r1."modelId"');
        }

        return $historyQuery;
    }
}