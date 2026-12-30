<?php

namespace automatio\craft\controllers;

use Automatio\AutomatioException;
use Automatio\Client;
use automatio\craft\Plugin;
use automatio\craft\web\DeskAsset;
use Automatio\Desk;
use Automatio\Markdown;
use Craft;
use craft\elements\Entry;
use craft\fields\PlainText;
use craft\web\Controller;
use yii\web\Response;

/**
 * The research page and the address its panel talks to. Craft checks the CSRF token of a POST.
 */
class DeskController extends Controller
{
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        $this->requireCpRequest();
        $this->requirePermission(Plugin::PERMISSION);
        return true;
    }

    public function actionIndex(): Response
    {
        $this->getView()->registerAssetBundle(DeskAsset::class);
        $settings = Plugin::getInstance()->getSettings();
        return $this->renderTemplate('automatio-research/index', [
            'draft' => $settings->section !== '' && $settings->field !== '',
        ]);
    }

    public function actionRun(): Response
    {
        $this->requirePostRequest();
        $key = Plugin::getInstance()->getSettings()->getKey();
        if ($key === '') {
            return $this->asJson(['ok' => false, 'again' => false, 'message' => 'No API key is set. Add AUTOMATIO_API_KEY to the environment of the site.']);
        }
        $desk = new Desk(new Client($key, null, 'craft'), $key, (string)Craft::$app->getUser()->getId(), $this->saveDraft(...));
        $this->response->setNoCacheHeaders();
        return $this->asJson($desk->handle($this->request->getBodyParams()));
    }

    /** @return array{url: string, message: string} */
    private function saveDraft(string $title, string $html, string $markdown): array
    {
        $settings = Plugin::getInstance()->getSettings();
        $user = Craft::$app->getUser()->getIdentity();
        $section = Craft::$app->getEntries()->getSectionByHandle($settings->section);
        if (!$section) {
            throw new AutomatioException('Choose a section for drafts in the settings of the plugin.', 400);
        }

        // The first entry type of the section that has the field.
        foreach ($section->getEntryTypes() as $type) {
            $field = $type->getFieldLayout()->getFieldByHandle($settings->field);
            if (!$field) {
                continue;
            }
            $entry = new Entry([
                'sectionId' => $section->id,
                'typeId' => $type->id,
                'title' => mb_substr($title, 0, 255),
            ]);
            $entry->setAuthorIds([$user->id]);
            // Craft runs reference tags such as {user:1:email} in HTML fields. A zero width space
            // after the brace keeps those in an answer as text.
            $entry->setFieldValue($settings->field, $field instanceof PlainText
                ? Markdown::clean($markdown)
                : preg_replace('/\{(?=[\w\\\\])/', "{\u{200B}", $html));
            if (!Craft::$app->getElements()->canSave($entry, $user)) {
                throw new AutomatioException('You may not make entries in this section.', 403);
            }
            if (!Craft::$app->getDrafts()->saveElementAsDraft($entry, $user->id, null, 'Written by the Automatio agent')) {
                throw new AutomatioException('Craft did not save the draft: ' . implode(' ', $entry->getFirstErrors()), 400);
            }
            return ['url' => (string)$entry->getCpEditUrl(), 'message' => 'Saved as a draft.'];
        }

        throw new AutomatioException("No entry type of this section has the field \"$settings->field\".", 400);
    }
}
