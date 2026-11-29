# exp_code - Exponential Code

The code and template workbench of the Exponential administration, at `visual/code`, `visual/templatelist` and
`visual/templateedit/<path>`: explorer over several workspace roots, tabs, the Monaco editor, command palette,
drafts per user, publish with lint gate, backup and git commit, override chains both ways, policies with a Designer
role, masked secrets; language services for templates and INI files, outline, where used and the override wizard;
a draft preview with inspect-to-source, compare with the overridden template, asset viewer and token panel; Source
Control (changes, blame, timeline, commit), named changesets published all or nothing and reverted as a whole,
search and replace across files as drafts, exp:code:rollback.

- Documentation: [doc/eng-US/exponential-code.md](doc/eng-US/exponential-code.md),
  German: [doc/ger-DE/exponential-code.md](doc/ger-DE/exponential-code.md)
- Requires the extension `exponential_editor_assets` (se7enxweb/exponential-editor-assets).
- Tests: `EXP_ROOT=<installation> vendor/bin/phpunit -c extension/exp_code/tests/phpunit/phpunit.xml`
- License: GNU General Public License v2.0 (or any later version); third-party notes in THIRD_PARTY_LICENSES.txt.
