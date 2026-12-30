<?php

namespace automatio\craft\web;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

class DeskAsset extends AssetBundle
{
    public $sourcePath = __DIR__ . '/dist';
    public $depends = [CpAsset::class];
    public $js = ['desk.js'];
    public $css = ['desk.css'];
}
