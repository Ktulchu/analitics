<?php

namespace app\modules\analytics\controllers;

use app\components\base\BaseController;
use app\modules\analytics\models\AbstractAnalyticsForm;
use yii\helpers\Html;

class FilterController extends BaseController
{
    /**
     * @param $agencyId
     * @return string
     */
    public function actionGetGroupLeaders($agencyId)
    {
        $options = '<option value=""></option>';
        foreach (AbstractAnalyticsForm::getGroupLeaderOptions($agencyId) as $id => $leader) {
            $options .= Html::tag('option', Html::encode($leader), ['value' => $id]);
        }
        return $options;
    }

    /**
     * @param $groupLeaderId
     * @return string
     */
    public function actionGetRealtors($groupLeaderId)
    {
        $options = '<option value=""></option>';
        foreach (AbstractAnalyticsForm::getRealtorOptions($groupLeaderId) as $id => $realtor) {
            $options .= Html::tag('option', Html::encode($realtor), ['value' => $id]);
        }
        return $options;
    }
}