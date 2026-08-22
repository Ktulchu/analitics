<?php

namespace app\modules\analytics\data\bids;

use app\models\step\Step;
use app\modules\analytics\data\common\AbstractStepDataSource;

class StepDataSource extends AbstractStepDataSource
{
    protected function getSection()
    {
        return Step::SECTION_BIDS;
    }
}