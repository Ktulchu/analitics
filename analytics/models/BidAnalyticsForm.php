<?php

namespace app\modules\analytics\models;

use app\modules\analytics\data\bids\CategoryDataSource;
use app\modules\analytics\data\bids\GroupDataSource;
use app\modules\analytics\data\bids\PaymentDataSource;
use app\modules\analytics\data\bids\SourceDataSource;
use app\modules\analytics\data\bids\StepDataSource;

class BidAnalyticsForm extends AbstractAnalyticsForm
{
    public const DATA_CATEGORY = 'category';
    public const DATA_GROUP = 'group';
    public const DATA_PAYMENT = 'payment';
    public const DATA_SOURCE = 'source';
    public const DATA_STEP = 'step';


    public static function getDataOptions()
    {
        return [
            self::DATA_CATEGORY => 'Категории',
            self::DATA_GROUP => 'Группы',
            self::DATA_PAYMENT => 'Типы расчета',
            self::DATA_SOURCE => 'Источники',
            self::DATA_STEP => 'Этапы',
        ];
    }

    public function getClassMap()
    {
        return [
            self::DATA_CATEGORY => CategoryDataSource::class,
            self::DATA_GROUP => GroupDataSource::class,
            self::DATA_PAYMENT => PaymentDataSource::class,
            self::DATA_SOURCE => SourceDataSource::class,
            self::DATA_STEP => StepDataSource::class,
        ];
    }
}