<?php

namespace app\modules\analytics\widgets;

use yii\base\Widget;
use yii\helpers\Url;

class AnalyticsTabs extends Widget
{
    public function run()
    {
        return BaseTabs::widget(['items' => [
            [
                'label' => 'Объекты',
                'url' => Url::to(['/analytics/estate-object/index']),
            ],
            [
                'label' => 'Заявки на покупку',
                'url' => Url::to(['/analytics/bid/index']),
            ],
            [
                'label' => 'Сделки',
                'url' => Url::to(['/analytics/deal/index']),
            ],
        ]]);
    }
}