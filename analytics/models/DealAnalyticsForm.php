<?php

namespace app\modules\analytics\models;

use app\modules\analytics\data\deals\DepositTypeDataSource;
use app\modules\analytics\data\deals\GroupDataSource;
use app\modules\analytics\data\deals\LawyerDataSource;
use app\modules\analytics\data\deals\PaymentDataSource;
use app\modules\analytics\data\deals\RegisteredDataSource;

class DealAnalyticsForm extends AbstractAnalyticsForm
{
    public const DATA_DEPOSIT_TYPE = 'deposit_type';
    public const DATA_LAWYER = 'lawyer';
    public const DATA_PAYMENT = 'payment';
    public const DATA_REGISTERED = 'source';
    public const DATA_GROUP = 'group';

    public static function getDataOptions()
    {
        return [
            self::DATA_DEPOSIT_TYPE => 'Типы залога',
            self::DATA_LAWYER => 'Юристы',
            self::DATA_PAYMENT => 'Типы расчета',
            self::DATA_REGISTERED => 'Закрытая сделка',
            self::DATA_GROUP => 'Группы',
        ];
    }

    public function getClassMap()
    {
        return [
            self::DATA_DEPOSIT_TYPE => DepositTypeDataSource::class,
            self::DATA_LAWYER => LawyerDataSource::class,
            self::DATA_PAYMENT => PaymentDataSource::class,
            self::DATA_REGISTERED => RegisteredDataSource::class,
            self::DATA_GROUP => GroupDataSource::class,
        ];
    }
}