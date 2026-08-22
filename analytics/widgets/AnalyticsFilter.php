<?php

namespace app\modules\analytics\widgets;

use app\modules\analytics\models\AbstractAnalyticsForm;
use yii\base\Widget;

class AnalyticsFilter extends Widget
{
    /**
     * @var AbstractAnalyticsForm
     */
    public $model;

    /**
     * @return string|void
     */
    public function run()
    {
        $this->view->registerJs('window.app.main.analyticsFilterInit();');
        return $this->render('analyticsFilter', [
            'model' => $this->model,
        ]);
    }
}