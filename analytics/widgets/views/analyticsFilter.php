<?php
/**
 * @var $model AbstractAnalyticsForm
 */

use app\modules\analytics\models\AbstractAnalyticsForm;
use yii\bootstrap4\ActiveForm;

$fieldOptions = ['options' => ['class' => 'mr-3']];
$formOptions = ['id' => 'analytics_form', 'class' => 'd-flex flex-row ml-3 mt-3 mb-3'];

?>
<?php $form = ActiveForm::begin(['method' => 'post', 'options' => $formOptions]);?>
<?= $form->field($model, 'data', $fieldOptions)->checkboxList($model::getDataOptions()) ?>
<div>
    <div class="d-flex flex-row">
        <?= $form->field($model, 'period', $fieldOptions)->dropDownList(
            $model::getPeriodOptions(), ['options' => $model::getPeriodAdditionalData()]) ?>
        <?= $form->field($model, 'dateFrom', $fieldOptions)->textInput(['type' => 'date']) ?>
        <?= $form->field($model, 'dateTo', $fieldOptions)->textInput(['type' => 'date']) ?>
    </div>
    <div class="d-flex flex-row mt-3">
        <?= $form->field($model, 'agencyId', $fieldOptions)->dropdownList(['' => ''] + $model::getAgencyOptions()) ?>
        <?= $form->field($model, 'groupLeaderId', $fieldOptions)->dropdownList(['' => ''] + $model::getGroupLeaderOptions($model->agencyId)) ?>
        <?= $form->field($model, 'realtorId', $fieldOptions)->dropdownList(['' => ''] + $model::getRealtorOptions($model->groupLeaderId)) ?>
    </div>
</div>
<div class="align-self-center">
    <button type="submit" class="btn btn-primary mr-1">Обновить</button>
</div>
<?php ActiveForm::end() ?>
