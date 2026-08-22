<?php

namespace app\modules\analytics\widgets;

use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Url;

class BaseTabs extends Widget
{
    /**
     * @var array
     */
    public array $items = [];

    public function run()
    {
        $itemsHtml = '';
        foreach ($this->items as $item) {
            $item['active'] = strpos(Url::current(), $item['url']) !== false;
            $itemsHtml .= $this->renderItem($item);
        }

        return Html::tag('ul', $itemsHtml, ['class' => 'nav nav-tabs']);
    }

    /**
     * @param $item
     * @return string
     */
    protected function renderItem($item)
    {
        $active = $item['active'] ? 'active' : '';
        $label = Html::encode($item['label']);

        return <<<HTML
  <li class="nav-item">
    <a class="nav-link $active" data-pjax="0" href="{$item['url']}">$label</a>
  </li>
HTML;
    }
}