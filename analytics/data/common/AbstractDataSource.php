<?php

namespace app\modules\analytics\data\common;

use app\models\objects\EstateObject;
use app\models\step\Step;
use app\models\users\User;
use app\modules\analytics\models\AbstractAnalyticsForm;
use yii\db\ActiveQuery;
use yii\db\Expression;
use yii\db\Query;

abstract class AbstractDataSource
{
    /**
     * @var AbstractAnalyticsForm
     */
    private $analyticsForm;

    /**
     * @var int
     */
    private $colorIndex = 0;

    /**
     * @param AbstractAnalyticsForm $analyticsForm
     */
    public function __construct(AbstractAnalyticsForm $analyticsForm)
    {
        $this->analyticsForm = $analyticsForm;
    }

    /**
     * @return AbstractAnalyticsForm
     */
    public function getAnalyticsForm(): AbstractAnalyticsForm
    {
        return $this->analyticsForm;
    }

    /**
     * @param $groupLeaderId
     * @return User[]
     */
    public function getGroupUserIds($groupLeaderId)
    {
        $ids = User::find()
            ->select('id')
            ->andWhere(['parentId' => $groupLeaderId])
            ->column();

        $ids[] = $groupLeaderId;
        return $ids;
    }

    /**
     * @return Query
     */
    protected function getDateRangeQuery(): Query
    {
        $period = $this->analyticsForm->period ?? AbstractAnalyticsForm::PERIOD_WEEK;
        if ($period === AbstractAnalyticsForm::PERIOD_CUSTOM) {
            $dateFrom = $this->analyticsForm->dateFrom;
            $dateTo = $this->analyticsForm->dateTo;
        } else {
            $additionalData = AbstractAnalyticsForm::getPeriodAdditionalData()[$period];
            $dateFrom = $additionalData['data-from'];
            $dateTo = $additionalData['data-to'];
       }

        return (new Query())
            ->select(new Expression("dd::date d"))
            ->from(new Expression("generate_series(to_timestamp(:dateFrom, 'YYYY-MM-DD') , to_timestamp(:dateTo, 'YYYY-MM-DD'), '1 day'::interval) dd"))
            ->addParams([
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo
            ]);
    }

    /**
     * @return Query
     */
    protected function getCrossQuery(): Query
    {
        $lineIds = implode(',', array_map('intval', array_keys($this->getLines())));
        $linesQuery = (new Query())
            ->select(new Expression('unnest(ARRAY[' . $lineIds . ']) as "lineId"'));

        return (new Query())
            ->withQuery($this->getDateRangeQuery(), 'dr')
            ->withQuery($linesQuery, 'lq')
            ->select([
                'dr.d',
                'lq."lineId"'
            ])
            ->from('dr')
            ->join('CROSS JOIN', 'lq');
    }

    /**
     * @return string
     */
    protected function getNextColor()
    {
        ++$this->colorIndex;
        $colors = [
            '#FF0000', //Red
            '#008000', //Green
            '#0000FF', //Blue
            '#00FFFF', //Cyan
            '#FF00FF', //Magenta
            '#800080', //Purple
            '#FFA500', //Orange
            '#808000', //Olive
            '#FFC0CB', //Pink
            '#C0C0C0', //Silver
            '#808080', //Gray or Grey
            '#00008B', //DarkBlue
            '#000000', //Black
            '#ADD8E6', //LightBlue
            '#A52A2A', //Brown
            '#800000', //Maroon
            '#00FF00', //Lime
            '#7FFFD4', //Aquamarine
            '#FFFF00', //Yellow
        ];

        $colorIndex = $this->colorIndex % count($colors);
        return $colors[$colorIndex];
    }

    /**
     * Линии на графике
     * @return mixed
     */
    abstract public function getLines();

    /**
     * @return mixed
     */
    abstract protected function getHistoryQuery();

    /**
     * @param Query $historyQuery
     * @return mixed
     */
    protected function applyFilterConditions(Query $historyQuery)
    {
        $analyticsForm = $this->getAnalyticsForm();
        if ($analyticsForm->agencyId) {
            $historyQuery->andWhere(['t.agencyId' => $analyticsForm->agencyId]);
        }

        if ($analyticsForm->groupLeaderId) {
            $historyQuery->andWhere(['t.realtorId' => $this->getGroupUserIds($analyticsForm->groupLeaderId)]);
        }

        if ($analyticsForm->realtorId) {
            $historyQuery->andWhere(['t.realtorId' => $analyticsForm->realtorId]);
        }
    }

    /**
     * Сырые данные из БД
     * @return mixed
     */
    protected function getRows()
    {
        $historyQuery = $this->getHistoryQuery();
        $this->applyFilterConditions($historyQuery);

        $mainQuery = (new Query())
            ->withQuery($this->getCrossQuery(), 'cq')
            ->withQuery($historyQuery, 'hq')
            ->select([
                'cq.d',
                'cq."lineId"',
                new Expression('count(distinct hq."itemId") as ct')
            ])
            ->from('cq')
            ->groupBy('cq.d, cq."lineId"')
            ->leftJoin('hq', 'cq.d between hq.date_start and hq.date_end and cq."lineId" = hq."lineId"');

        return $mainQuery->all();
    }

    /**
     * Данные, адаптированные для Chart.js
     * @return array
     */
    public function getData()
    {
        $labels = [];
        $data = [];
        $rows = $this->getRows();
        foreach ($rows as $row) {
            $labels[$row['d']] = 1;
            $lineId = $row['lineId'];
            if (!isset($data[$lineId])) {
                $data[$lineId] = [];
            }
            $data[$lineId][] = $row['ct'];
        }

        $datasets = [];
        foreach ($this->getLines() as $lineId => $lineTitle) {
            $datasets[] =  [
                'data' => $data[$lineId],
                'label' => $lineTitle,
                'borderColor' => $this->getNextColor(),
                'fill' => false
            ];
        }
        return [
            'datasets' => $datasets,
            'labels' => array_keys($labels)
        ];
    }
}
