<?php
/**
 * File containing the expCodeStrings class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_code
 */

/**
 * The texts of the workbench's script, translated (context extension/exp_code), handed to the browser as JSON.
 * The keys are what workbench.js asks for; %name marks a value the script fills in.
 */
class expCodeStrings
{
    const CONTEXT = 'extension/exp_code';

    /** @return array key => English source */
    public static function sources()
    {
        return array(
            'explorer' => 'Explorer',
            'overrides' => 'Overrides',
            'drafts' => 'Drafts',
            'settings' => 'Settings',
            'openEditors' => 'Open editors',
            'noFile' => 'Open a file from the explorer, or press %key to go to a file.',
            'loading' => 'Loading...',
            'saveDraft' => 'Save draft',
            'discardDraft' => 'Discard draft',
            'publish' => 'Publish',
            'publishTitle' => 'Publish %file',
            'commitPrefix' => 'Prefix',
            'commitMessage' => 'Commit message',
            'commitAuthor' => 'Author',
            'authorUser' => 'Me',
            'authorInstallation' => 'The installation',
            'suggested' => 'Use the suggested message',
            'cancel' => 'Cancel',
            'close' => 'Close',
            'compare' => 'Compare with the published file',
            'compareTitle' => '%file: published (left) and your draft (right)',
            'published' => 'Published %file',
            'draftSaved' => 'Draft saved',
            'draftDiscarded' => 'Draft discarded',
            'draftOutdated' => 'The file changed since this draft was started. Compare before you publish.',
            'publishAnyway' => 'Publish over the current file',
            'readOnly' => 'Read-only',
            'readOnlyPolicy' => 'Read-only: you may not edit this file.',
            'readOnlyManaged' => 'Read-only: the web server cannot write this file (a managed file).',
            'readOnlyLarge' => 'Read-only: a large file, opened without highlighting.',
            'readOnlyBinary' => 'This file is not text and cannot be shown.',
            'secretMasked' => '%count secret values are masked. They stay as they are when you publish.',
            'reveal' => 'Reveal the value on this line',
            'revealed' => 'The value of %key: %value',
            'reauthNeeded' => "Verify it's you first. Open the confirmation, then try again.",
            'reauthOpen' => "Verify it's you",
            'errors' => 'Problems',
            'output' => 'Output',
            'commandPalette' => 'Command palette',
            'goToFile' => 'Go to file',
            'goToUrl' => 'Go to the template of a page (URL or node id)',
            'typeCommand' => 'Type a command',
            'typeFile' => 'Type a file name',
            'typeUrl' => 'Type an address or a node id and press Enter',
            'noMatches' => 'Nothing matches.',
            'focusMode' => 'Focus mode',
            'toggleSidebar' => 'Show or hide the side bar',
            'togglePanel' => 'Show or hide the panel',
            'closeEditor' => 'Close the editor',
            'openSettings' => 'Open settings (JSON)',
            'openKeybindings' => 'Open keyboard shortcuts (JSON)',
            'theme' => 'Color theme',
            'themeAuto' => 'Follow the administration (light or dark)',
            'themeLight' => 'Light+',
            'themeDark' => 'Dark+',
            'themeHc' => 'High Contrast',
            'themeHcLight' => 'High Contrast Light',
            'siteAccess' => 'Siteaccess',
            'line' => 'Ln %line, Col %col',
            'modified' => 'Modified',
            'unsaved' => 'Unsaved changes',
            'hasDraft' => 'Draft',
            'saved' => 'Saved',
            'filter' => 'Filter',
            'rulesOf' => 'Override rules of %file',
            'noRules' => 'No override rule points at this file.',
            'base' => 'Base template',
            'rule' => 'Rule',
            'conditions' => 'Conditions',
            'missing' => 'missing',
            'winner' => 'Renders %name: %file',
            'winnerRule' => 'through the rule %rule',
            'noDrafts' => 'You have no drafts.',
            'outdated' => 'outdated',
            'refresh' => 'Refresh',
            'collapseAll' => 'Collapse all',
            'saveSettingsHint' => 'Saving this file (%key) stores your settings.',
            'settingsSaved' => 'Settings stored',
            'unsavedClose' => 'This editor has unsaved changes. Close it and keep them as a draft?',
            'manageRules' => 'Manage the rules of %source',
            'noAccess' => 'You do not have access to this.',
            'error' => 'Error: %message',
            'designOnly' => 'Design files only',
            'workspace' => 'Workspace',
            'dirtyMark' => 'changed',
            'drafted' => 'draft',
            'language' => 'Language',
            'outline' => 'Outline',
            'noSymbols' => 'This file has no outline.',
            'whereUsed' => 'Where used',
            'findUses' => 'Find the templates that include it',
            'usesOf' => '%count includes of %needle',
            'incomplete' => '(the search stopped early)',
            'conditionKey' => 'Condition %n: key',
            'conditionValue' => 'Condition %n: value',
            'copyOf' => 'a copy of %file',
            'newOverride' => 'New override',
            'sourceTemplate' => 'Source template',
            'ruleName' => 'Rule name',
            'ruleTarget' => 'Where the rule is written',
            'preview' => 'Preview',
            'createOverride' => 'Create the override',
            'overrideCreated' => 'The override %name was created',
            'checkFile' => 'Check the file (strict)',
            'formatDocument' => 'Format the document',
            'goToDefinition' => 'Go to definition',
            'monacoMissing' => 'The editor library (exponential_editor_assets) is not installed; files open as plain text.',
        );
    }

    /** @return array key => translated text */
    public static function all()
    {
        $out = array();
        foreach ( self::sources() as $key => $text )
            $out[$key] = ezpI18n::tr( self::CONTEXT, $text );
        return $out;
    }
}
