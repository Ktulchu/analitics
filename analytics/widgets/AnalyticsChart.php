<?php

namespace app\modules\analytics\widgets;

use app\modules\analytics\assets\ChartJsAsset;
use yii\base\Widget;
use yii\helpers\Json;

class AnalyticsChart extends Widget
{
    /**
     * @var array
     */
    public $data;

    /**
     * @var string
     */
    public $title;

    public function run()
    {
        $view = $this->getView();
        $view->registerAssetBundle(ChartJsAsset::class);
        $view->registerJs('window.app.main.analyticsChartInit("' . $this->id . '",' . Json::htmlEncode($this->data) . ');');
        return $this->render('analyticsChart', ['id' => $this->id, 'title' => $this->title]);
    }
}
