<?php

namespace automatio\craft\models;

use craft\base\Model;
use craft\helpers\App;

class Settings extends Model
{
    /** The API key, or the name of an environment variable such as $AUTOMATIO_API_KEY. */
    public string $apiKey = '$AUTOMATIO_API_KEY';

    /** The handle of the section in which drafts are saved. */
    public string $section = '';

    /** The handle of the field that takes the article: a rich text field or a plain text field. */
    public string $field = '';

    public function getKey(): string
    {
        $key = (string)App::parseEnv($this->apiKey);
        return str_starts_with($key, '$') ? '' : trim($key);
    }

    protected function defineRules(): array
    {
        return [
            [['apiKey', 'section', 'field'], 'string'],
            [
                'apiKey',
                'match',
                'pattern' => '/^(\$\w+)?$/',
                'message' => 'Write the name of an environment variable, for example $AUTOMATIO_API_KEY. Craft keeps its settings in files, and a key does not belong there.',
            ],
        ];
    }
}
