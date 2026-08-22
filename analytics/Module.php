<?php

namespace app\modules\analytics;

use app\components\rbac\permissions\analytics\AnalyticsMenuItem;
use yii\web\UnauthorizedHttpException;

/**
 * analytics module definition class
 */
class Module extends \yii\base\Module
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\analytics\controllers';

    public $defaultRoute = 'estate-object';

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        if (!\Yii::$app->user->can(AnalyticsMenuItem::ID)) {
            throw new UnauthorizedHttpException('Доступ запрещен');
        }
    }
}