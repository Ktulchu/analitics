<?php

namespace app\modules\analytics\assets;

use yii\web\AssetBundle;

class ChartJsAsset extends AssetBundle
{
    public $sourcePath = '@vendor/almasaeed2010/adminlte/plugins/chart.js';
    public $css = [
        'Chart.min.css'
    ];

    public $js = [
        'Chart.min.js'
    ];
}