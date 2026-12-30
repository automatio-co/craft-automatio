# Automatio Research for Craft CMS

Research in the control panel. The plugin adds a "Research" section where the [Automatio](https://automatio.ai) agent can:

- **Research a question**: it searches the web, opens pages and answers with the sources.
- **Write a draft**: an article about your topic. One click saves it as a draft entry.
- **Check a text**: which statements do public sources confirm or contradict?
- **Read a page**: the text of one public page.

It is for editors who research on the web before they write. It needs an API key of an Automatio account; each use spends credits of that account.

![The research section](docs/panel.png)

## Requirements

Craft CMS 5 and PHP 8.2 or newer. Tested in a browser on PHP 8.2 and 8.4.

## Install

```bash
composer require automatio/craft-automatio
php craft plugin/install automatio-research
```

## Set up

1. Make an API key at [automatio.ai/integrations](https://automatio.ai/integrations?tab=api-keys). Switch on agent runs for it and give it a credit limit. New accounts start with 1,000 free credits, without a card.
2. Add it to `.env`:

```
AUTOMATIO_API_KEY=aut_...
```

3. In **Settings > Automatio Research**, choose the section for drafts and the handle of the field that takes the article: a rich text field such as CKEditor, or a plain text field, which gets Markdown. The settings hold the name of the environment variable and never the key itself, because Craft keeps settings in project files.
4. Give the user groups that may use it the permission "Research with the Automatio agent". Admins have it already. Saving a draft also needs the permission to make entries in the section.

A person can read only the tasks they started.

## Good to know

- A task takes from ten seconds to several minutes. The browser asks for the result every few seconds, and you can leave the page and come back.
- What you type in the section is sent to automatio.ai, nothing else from your site. See the [privacy policy](https://automatio.ai/privacy). Prices are in the [API documentation](https://automatio.ai/api-docs).
- An AI writes the answers. Check the sources before you publish. HTML in an answer is saved as text.

MIT licence. Questions: support@automatio.ai
