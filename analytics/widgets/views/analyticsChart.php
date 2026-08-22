<?php
/** @var $id string */
/** @var $title string */

use yii\helpers\Html;

?>
<h3><?= Html::encode($title) ?></h3>
<div class="mb-3">
    <canvas style="height: 240px" id="<?= $id  ?>"></canvas>
</div>
