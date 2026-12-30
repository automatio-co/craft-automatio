<?php

// A section with a rich text field, the settings of the plugin and a second account: php test/setup.php <folder of the site>
use craft\elements\User;
use craft\enums\CmsEdition;
use craft\fieldlayoutelements\CustomField;
use craft\fieldlayoutelements\entries\EntryTitleField;
use craft\models\EntryType;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use craft\models\Section;
use craft\models\Section_SiteSettings;

chdir($argv[1]);
require $argv[1] . '/bootstrap.php';
$app = require CRAFT_VENDOR_PATH . '/craftcms/cms/bootstrap/console.php';

$save = function(bool $saved, $model) {
    $saved || exit(json_encode($model->getErrors()) . "\n");
};
$app->setEdition(CmsEdition::Pro);

$field = $app->getFields()->createField(['type' => craft\ckeditor\Field::class, 'name' => 'Body', 'handle' => 'body', 'toolbar' => ['heading', 'bold', 'italic', 'link', 'bulletedList', 'numberedList']]);
$save($app->getFields()->saveField($field), $field);

$type = new EntryType(['name' => 'Article', 'handle' => 'article']);
$layout = new FieldLayout(['type' => craft\elements\Entry::class]);
$layout->setTabs([new FieldLayoutTab(['layout' => $layout, 'name' => 'Content', 'elements' => [new EntryTitleField(), new CustomField($field)]])]);
$type->setFieldLayout($layout);
$save($app->getEntries()->saveEntryType($type), $type);

$section = new Section(['name' => 'Articles', 'handle' => 'articles', 'type' => Section::TYPE_CHANNEL]);
$section->setEntryTypes([$type]);
$section->setSiteSettings([new Section_SiteSettings(['siteId' => $app->getSites()->getPrimarySite()->id, 'hasUrls' => true, 'uriFormat' => 'articles/{slug}', 'template' => '_article'])]);
$save($app->getEntries()->saveSection($section), $section);

$plugin = $app->getPlugins()->getPlugin('automatio-research');
$save($app->getPlugins()->savePluginSettings($plugin, ['section' => 'articles', 'field' => 'body']), $plugin->getSettings());

$user = new User(['username' => 'reader', 'email' => 'reader@example.com', 'active' => true, 'newPassword' => 'Test-password-1']);
$user->setScenario(User::SCENARIO_REGISTRATION);
$save($app->getElements()->saveElement($user), $user);
$app->getUserPermissions()->saveUserPermissions($user->id, ['accesscp', "viewentries:$section->uid"]);
$app->getProjectConfig()->saveModifiedConfigData(true);
echo "ready\n";
