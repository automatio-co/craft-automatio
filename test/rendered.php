<?php

// Prints the text field of the newest draft as a template would show it: php test/rendered.php <folder of the site>
use craft\elements\Entry;

chdir($argv[1]);
require $argv[1] . '/bootstrap.php';
$app = require CRAFT_VENDOR_PATH . '/craftcms/cms/bootstrap/console.php';

echo (string)Entry::find()->drafts()->status(null)->orderBy(['elements.id' => SORT_DESC])->one()->getFieldValue('body');
