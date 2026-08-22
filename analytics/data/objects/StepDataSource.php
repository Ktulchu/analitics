<?php

namespace app\modules\analytics\data\objects;

use app\models\step\Step;
use app\modules\analytics\data\common\AbstractStepDataSource;

class StepDataSource extends AbstractStepDataSource
{
    protected function getSection()
    {
        return Step::SECTION_OBJECT;
    }
}