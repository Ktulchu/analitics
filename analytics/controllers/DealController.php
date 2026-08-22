<?php

namespace app\modules\analytics\controllers;

use app\components\base\BaseController;
use app\modules\analytics\actions\BaseAction;
use app\modules\analytics\models\DealAnalyticsForm;

class DealController extends BaseController
{
    public function actions()
    {
        return [
            'index' => [
                'class' => BaseAction::class,
                'modelClass' => DealAnalyticsForm::class
            ]
        ];
    }
}