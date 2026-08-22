<?php

namespace app\modules\analytics\actions;

use app\modules\analytics\models\AbstractAnalyticsForm;
use yii\base\Action;

class BaseAction extends Action
{
    public $modelClass;

    public function run()
    {
        $charts = [];

        /** @var AbstractAnalyticsForm $model */
        $model = new $this->modelClass();
        if ($model->load(\Yii::$app->request->post()) && $model->validate()) {
            $dataOptions = $model::getDataOptions();
            foreach ($model->data as $dataItem) {
                $title = $dataOptions[$dataItem];
                $charts[$title] = $model->getChartJsData($dataItem);
            }
        }

        return $this->controller->render('@app/modules/analytics/views/common/index', [
            'model' => $model,
            'charts' => $charts
        ]);
    }
}
