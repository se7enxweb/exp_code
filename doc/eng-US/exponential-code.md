# Exponential Code

Exponential Code is the code and template workbench of the Exponential administration. It replaces the plain text
field of the old template editor with a workbench that feels familiar to users of Visual Studio Code: an explorer
over several workspace roots, tabs, the Monaco editor, a command palette, a status bar, drafts per user and a publish
step with a backup and a git commit.

It ships as the extension `exp_code`, with its browser libraries in `exponential_editor_assets`
(package `se7enxweb/exponential-editor-assets`).

## Addresses

| Address | What opens |
|---|---|
| `visual/code` | The workbench |
| `visual/code/<path>` | The workbench with that file open (path relative to the installation) |
| `visual/templatelist` | The workbench with the Overrides view |
| `visual/templateedit/<path>` | The workbench with that file open (the old address keeps working) |
| `visual/templateview/<template>` | The classic override page of one template (rule editing; replaced by the override wizard in a later release) |
| `visual/templatecreate/...` | The classic "new override" page (later: the override wizard) |
| `visual/toolbar*`, `visual/menuconfig` | Unchanged kernel pages |

The extension's `visual` module stands in for the kernel's: extension module repositories are searched before the
kernel's, and every kernel view of `visual` still runs unchanged through `kernel_view.php`.

## Installation

1. Install both packages (or clone them into `extension/exp_code` and `extension/exponential_editor_assets`).
2. Activate them: `ActiveExtensions[]=exponential_editor_assets` and `ActiveExtensions[]=exp_code`.
3. Regenerate the autoloads: `php bin/php/ezpgenerateautoloads.php -e`.
4. Create the drafts table: `./console exp:upgrade` (dry run), then `./console exp:upgrade --apply`
   (step `6.0.15-exp-code-draft-table`, every supported engine).
5. Optional: the Designer role, `./console exp:addcodepolicies` (dry run), then `--apply`; assign the role to the
   designers' user group.
6. Clear the caches (`ini`, `template`, `template-override`, `template-block`, the packer) and check with
   `./console exp:code:status`.

## The workbench

- **Activity bar** (left): Explorer, Overrides, Drafts, the command palette and the settings.
- **Explorer**: the workspace roots of `code.ini` (kernel designs, settings, the installation) plus one root per
  active extension with a design folder. Filters: the whole workspace, design files only, files with a draft.
  `vendor/`, `var/`, `.git` and `node_modules` are never shown. Arrow keys move through the tree, Enter opens.
- **Tabs**: one per open file; a dot marks unsaved changes, a "D" a draft. Middle click or Ctrl+W closes.
- **Editor**: Monaco, with Exponential template (`.tpl`) highlighting, PHP, INI, CSS, JavaScript, JSON, HTML, XML,
  Markdown, YAML, Twig. Files above 2 MB open read-only without highlighting; above 20 MB they do not open.
- **Panel** (bottom): Output (every step of a publish) and Problems (compiler errors, with markers in the editor).
- **Status bar**: path, draft state, line and column, language, the siteaccess for the override chain, Publish and
  Focus mode.
- **Focus mode** (Ctrl+K Z): the workbench fills the window; Esc or the button leaves it.

## Drafts and publishing

Every change is a draft of the signed-in user (table `exp_code_draft`), saved by Ctrl+S and automatically 1.5 seconds
after typing. Drafts are kept until they are published or discarded. A draft whose file changed since it started is
**outdated**: it opens with a note and a Compare button, and a publish is refused with the file as it is now, shown
side by side with the draft; "Publish over the current file" publishes after that review.

**Publish** (status bar, or Ctrl+Alt+P):

1. "Verify it's you" when the confirmation is not fresh (`code.ini` `PublishReauth`, group `ReauthGroup`).
2. The lint gate: `php -l` for PHP, the template compiler for `.tpl`, a JSON check for `.json`. Errors refuse the
   publish and fill Problems; warnings only show.
3. A backup of the previous version below `var/<site>/code/backup/<time>-<user>/<path>`.
4. The file is written through a temporary file and one rename, keeping its mode.
5. A git commit of that one file in its own repository (the nearest `.git` between the file and the installation,
   or inside a symbolically linked extension clone), never above the installation, never pushed. The message is a
   house prefix (`Updated:`, `Added:`, `Removed:`, `Renamed:`) plus a text; the author is the signed-in user or the
   installation identity (`GitAuthor`). Choosing them needs the `git` policy.
6. The caches the file affects: templates clear the template, template-block and content caches; INI files the INI
   caches; stylesheets and scripts the packer.
7. An audit record (`system.template.change`, with the SHA-256 before and after, never the text).

## Overrides both ways

- **From a file to its rules**: for a design file the Overrides view lists where it stands: the base template of a
  source (for example `/node/view/full.tpl`) or the file of an override rule, with the whole chain of that source in
  the order the rules are tried, and their conditions.
- **From a page to its file**: type an address, a URL alias or a node id in "Go to the template of a page" (also
  Ctrl+Alt+G); the node's keys are matched against the rules of `/node/view/full.tpl` and the winning file opens.
- The siteaccess chooser in the status bar sets which siteaccess's rules are read.

## Policies and the Designer role

| Policy | Allows | Limitation |
|---|---|---|
| `visual/read` | The workbench, opening files, the override chains | Scope: design files or the whole installation |
| `visual/edit` | Drafts | Scope |
| `visual/publish` | Publishing | Scope |
| `visual/git` | Choosing the commit message and author | |
| `visual/secrets` | Opening secret files and revealing secret values | |
| `visual/shell` | The terminal (a later release) | |

Administrators (`*/*`) have everything. The **Designer** role (`./console exp:addcodepolicies --apply`) has read,
edit and publish limited to design files: templates, override templates, stylesheets, scripts, images and fonts of
the designs of the kernel and of extensions (`code.ini [DesignScope] Patterns[]`). Editors get nothing.
The classic kernel views of `visual` (toolbars, menus, override pages) still need `visual/*`.

## Secrets

Files listed in `[SecretSettings] SecretFiles[]` (`settings/override`, siteaccess settings, `config.php`, `.env`)
need the `secrets` policy and a fresh "Verify it's you", and every opening is recorded to the audit
(`system.code.secret.read`). In any INI, PHP, YAML or environment file the value of a setting, `define()` or array key
whose name matches `SecretKeyPattern` (passwords, tokens, keys, salts) reaches the browser masked as `••••••••` -
in the editor, the drafts and the compare. A publish puts the real values back for every value still masked, so a
masked file can be edited safely; a value typed over the mask replaces it. "Reveal the value on this line" shows one
value at a time (secrets policy, fresh confirmation, audit `system.code.secret.reveal`).

## Settings and keyboard shortcuts

`settings.json` and `keybindings.json` open as editors (gear in the activity bar, Ctrl+, and Ctrl+K Ctrl+S) and are
stored per user when saved with Ctrl+S. Comments and trailing commas are allowed. Installation defaults come from
`code.ini` (`DefaultTheme`, `DefaultFontSize`, `DefaultTabSize`, `DefaultWordWrap`, `DefaultMinimap`).

| Setting | Values |
|---|---|
| `workbench.colorTheme` | `auto` (follows the admin's light or dark mode), `light`, `dark`, `hc`, `hc-light` |
| `editor.fontSize`, `editor.tabSize`, `editor.insertSpaces` | numbers, true/false |
| `editor.wordWrap` | `on`, `off` |
| `editor.minimap.enabled` | true/false |
| `files.autoSaveDraft` | `afterDelay`, `off` |

Default keys: Ctrl+Shift+P or F1 command palette, Ctrl+P go to file, Ctrl+S save draft, Ctrl+Alt+P publish,
Ctrl+W close, Ctrl+B side bar, Ctrl+J panel, Ctrl+K Z focus mode, Ctrl+Alt+G go to the template of a page,
Ctrl+Shift+E explorer. In `keybindings.json`, `{ "key": "ctrl+alt+s", "command": "code.publish" }` adds a key and
`{ "key": "ctrl+w", "command": "-workbench.closeEditor" }` removes one.

## Console

| Command | What it does |
|---|---|
| `./console exp:code:status` | The drafts table, the editor assets, git, the roots, the Designer role |
| `./console exp:addcodepolicies [--apply] [--role=<name>]` | The Designer role (dry run unless `--apply`) |
| `./console exp:upgrade --apply` | Creates `exp_code_draft` (step `6.0.15-exp-code-draft-table`) |

## Accessibility

The workbench is checked with axe-core (WCAG 2.2 A and AA) in light and dark mode at 1440 px and at 960 px with 200 %
zoom. Everything is reachable by keyboard; the explorer is a tree with arrow keys, dialogs keep the focus and close
with Esc, status messages are announced through a live region.

## Third-party software

Monaco Editor (MIT) and codicons (CC-BY-4.0 icons, MIT code), pinned and checksummed in
`exponential_editor_assets` (`build/fetch.sh`, `MANIFEST.sha256`, `THIRD_PARTY_LICENSES.txt`).
