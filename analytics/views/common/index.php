<?php
/**
 * @var $charts array
 * @var $model EstateObjectAnalyticsForm
 */

use app\modules\analytics\models\EstateObjectAnalyticsForm;
use app\modules\analytics\widgets\AnalyticsChart;
use app\modules\analytics\widgets\AnalyticsFilter;
use app\modules\analytics\widgets\AnalyticsTabs;

$this->title = 'Аналитика';

?>
<div class="row">
    <div class="col-12">
        <div class="card p-3">
            <?= AnalyticsTabs::widget() ?>
            <?= AnalyticsFilter::widget([
                'model' => $model,
            ]) ?>
            <?php foreach ($charts as $title => $chart)
                echo AnalyticsChart::widget(['data' => $chart, 'title' => $title]);
            ?>
        </div>
    </div>
</div>
