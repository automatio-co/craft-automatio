<?php

namespace automatio\craft;

use automatio\craft\models\Settings;
use Craft;
use craft\base\Model;
use craft\events\RegisterUrlRulesEvent;
use craft\events\RegisterUserPermissionsEvent;
use craft\services\UserPermissions;
use craft\web\UrlManager;
use yii\base\Event;

/**
 * Adds the section "Research" to the control panel.
 *
 * @method static Plugin getInstance()
 * @method Settings getSettings()
 */
class Plugin extends \craft\base\Plugin
{
    public const PERMISSION = 'automatio-research:use';

    public string $schemaVersion = '1.0.0';
    public bool $hasCpSettings = true;
    public bool $hasCpSection = true;

    public function init(): void
    {
        parent::init();

        if (Craft::$app->getRequest()->getIsCpRequest()) {
            $this->controllerNamespace = 'automatio\\craft\\controllers';
        }

        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_CP_URL_RULES,
            function(RegisterUrlRulesEvent $event) {
                $event->rules['automatio-research'] = 'automatio-research/desk/index';
            }
        );
        Event::on(
            UserPermissions::class,
            UserPermissions::EVENT_REGISTER_PERMISSIONS,
            function(RegisterUserPermissionsEvent $event) {
                $event->permissions[] = [
                    'heading' => $this->name,
                    'permissions' => [self::PERMISSION => ['label' => 'Research with the Automatio agent']],
                ];
            }
        );
    }

    public function getCpNavItem(): ?array
    {
        if (!Craft::$app->getUser()->checkPermission(self::PERMISSION)) {
            return null;
        }
        $item = parent::getCpNavItem();
        $item['label'] = 'Research';
        $item['url'] = 'automatio-research';
        return $item;
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('automatio-research/_settings', [
            'settings' => $this->getSettings(),
            'sections' => array_filter(Craft::$app->getEntries()->getAllSections(), fn($section) => $section->type !== 'single'),
        ]);
    }

}
