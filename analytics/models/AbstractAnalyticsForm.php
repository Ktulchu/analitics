<?php

namespace app\modules\analytics\models;

use app\components\helpers\ArrayHelper;
use app\models\agencies\Agency;
use app\models\users\User;
use app\modules\analytics\data\common\AbstractDataSource;
use yii\base\Model;

abstract class AbstractAnalyticsForm extends Model
{
    public const PERIOD_WEEK = 'week';
    public const PERIOD_MONTH = 'month';
    public const PERIOD_QUARTER = 'quarter';
    public const PERIOD_YEAR = 'year';
    public const PERIOD_CUSTOM = 'custom';

    /**
     * @var string
     */
    public $period;

    /**
     * @var string
     */
    public $dateFrom;

    /**
     * @var string
     */
    public $dateTo;

    /**
     * @var int
     */
    public $agencyId;

    /**
     * @var int
     */
    public $groupLeaderId;

    /**
     * @var int
     */
    public $realtorId;

    /**
     * @var array
     */
    public $data;

    /**
     * @return array
     */
    public static function getAgencyOptions()
    {
        $agencies = Agency::find()->where(['isDeleted' => false])->orderBy('title')->all();
        return ArrayHelper::map($agencies, 'id', 'title');
    }

    /**
     * @return array
     */
    public static function getGroupLeaderOptions($agencyId = null)
    {
        $leaders = User::find()
            ->where([
                'isActive' => true,
                'isDeleted' => false,
                'archivedAt' => null,
            ])
            ->andWhere("roles ?? 'roleGroupLeader'")
            ->andFilterWhere(['agencyId' => $agencyId])
            ->orderBy('lastName')->all();
        return ArrayHelper::map($leaders, 'id', 'nameAndInitials');
    }

    /**
     * @return array
     */
    public static function getRealtorOptions($groupLeaderId = null)
    {
        $realtors = User::find()->where([
                'isActive' => true,
                'isDeleted' => false,
                'archivedAt' => null
            ])
            ->andFilterWhere(['parentId' => $groupLeaderId])
            ->orderBy('lastName')
            ->all();

        return ArrayHelper::map($realtors, 'id', 'nameAndInitials');
    }

    /**
     * @return array
     */
    public static function getPeriodAdditionalData()
    {
        $today = new \DateTime();
        $format = 'Y-m-d';

        return [
            self::PERIOD_WEEK => [
                'data-from' => (clone $today)->modify('-1 week')->format($format),
                'data-to' => $today->format($format),
                'data-disabled' => 'true'
            ],
            self::PERIOD_MONTH => [
                'data-from' => (clone $today)->modify('-1 month')->format($format),
                'data-to' => $today->format($format),
                'data-disabled' => 'true'
            ],
            self::PERIOD_QUARTER => [
                'data-from' => (clone $today)->modify('-3 month')->format($format),
                'data-to' => $today->format($format),
                'data-disabled' => 'true'
            ],
            self::PERIOD_YEAR => [
                'data-from' => (clone $today)->modify('-1 year')->format($format),
                'data-to' => $today->format($format),
                'data-disabled' => 'true'
            ],
            self::PERIOD_CUSTOM => [
                'data-disabled' => 'false'
            ],
        ];
    }

    /**
     * @return string[]
     */
    public function attributeLabels()
    {
        return [
            'period' => 'Период',
            'dateFrom' => 'Дата с',
            'dateTo' => 'Дата по',
            'agencyId' => 'Филиал',
            'groupLeaderId' => 'Группа',
            'realtorId' => 'Риелтор',
            'data' => 'Показать графики'
        ];
    }

    public function rules()
    {
        return [
            ['period', 'default', 'value' => self::PERIOD_WEEK],
            [['period', 'data'], 'required'],
            ['period', 'in', 'range' => array_keys(self::getPeriodOptions())],
            [['dateFrom', 'dateTo'], 'date'],
            ['dateTo', 'compare', 'compareAttribute' => 'dateFrom', 'operator' => '>=', 'type' => 'string'],
            ['agencyId', 'exist', 'targetClass' => Agency::class, 'targetAttribute' => 'id'],
            [['groupLeaderId', 'realtorId'], 'exist', 'targetClass' => User::class, 'targetAttribute' => 'id'],
            ['data', 'each', 'rule' => ['in', 'range' => array_keys(static::getDataOptions())]]
        ];
    }

    /**
     * @return string[]
     */
    public static function getPeriodOptions(): array
    {
        return [
            self::PERIOD_WEEK => 'Неделя',
            self::PERIOD_MONTH => 'Месяц',
            self::PERIOD_QUARTER => 'Квартал',
            self::PERIOD_YEAR => 'Год',
            self::PERIOD_CUSTOM => 'Выбрать даты',
        ];
    }

    public function formName()
    {
        return '';
    }

    /**
     * @param string $dataItem
     * @return array
     */
    public function getChartJsData(string $dataItem): array
    {
        $classMap = $this->getClassMap();
        $class = $classMap[$dataItem];

        /** @var AbstractDataSource $dataSource */
        $dataSource = new $class($this);
        return $dataSource->getData();
    }

    /**
     * Требуется фильтрация по Агентству/Группе/Риелтору
     * @return bool
     */
    public function needFilter()
    {
        return $this->agencyId || $this->groupLeaderId || $this->realtorId;
    }

    /**
     * @return array
     */
    abstract public static function getDataOptions();

    /**
     * @return string[]
     */
    abstract public function getClassMap();
}