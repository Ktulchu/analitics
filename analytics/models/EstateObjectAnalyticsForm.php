<?php

namespace app\modules\analytics\models;

use app\modules\analytics\data\objects\CategoryDataSource;
use app\modules\analytics\data\objects\ExDataSource;
use app\modules\analytics\data\objects\GroupDataSource;
use app\modules\analytics\data\objects\PlatformDataSource;
use app\modules\analytics\data\objects\SourceDataSource;
use app\modules\analytics\data\objects\StepDataSource;

class EstateObjectAnalyticsForm extends AbstractAnalyticsForm
{
    public const DATA_STEP = 'step';
    public const DATA_SOURCE = 'source';
    public const DATA_PLATFORM = 'platform';
    public const DATA_GROUP = 'group';
    public const DATA_EX = 'ex';
    public const DATA_CATEGORY = 'category';

    /**
     * @return string[]
     */
    public static function getDataOptions()
    {
        return [
            self::DATA_STEP => 'Этапы',
            self::DATA_SOURCE => 'Источник',
            self::DATA_PLATFORM => 'Рекламные площадки',
            self::DATA_GROUP => 'Группы',
            self::DATA_EX => 'Эксклюзивы',
            self::DATA_CATEGORY => 'Категория',
        ];
    }

    /**
     * @return string[]
     */
    public function getClassMap()
    {
        return [
            self::DATA_STEP => StepDataSource::class,
            self::DATA_SOURCE => SourceDataSource::class,
            self::DATA_PLATFORM => PlatformDataSource::class,
            self::DATA_GROUP => GroupDataSource::class,
            self::DATA_EX => ExDataSource::class,
            self::DATA_CATEGORY => CategoryDataSource::class,
        ];
    }
}