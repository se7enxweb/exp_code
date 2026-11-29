# Exponential Code

Exponential Code ist die Code- und Template-Arbeitsfläche der Exponential-Administration. Sie ersetzt das einfache
Textfeld des alten Template-Editors durch eine Arbeitsfläche, die Nutzern von Visual Studio Code vertraut ist: ein
Explorer über mehrere Arbeitsbereichs-Wurzeln, Tabs, der Monaco-Editor, eine Befehlspalette, eine Statusleiste,
Entwürfe pro Benutzer und ein Veröffentlichungsschritt mit Sicherung und Git-Commit.

Ausgeliefert als Erweiterung `exp_code`; die Browser-Bibliotheken liegen in `exponential_editor_assets`
(Paket `se7enxweb/exponential-editor-assets`).

## Adressen

| Adresse | Was sich öffnet |
|---|---|
| `visual/code` | Die Arbeitsfläche |
| `visual/code/<Pfad>` | Die Arbeitsfläche mit dieser Datei (Pfad relativ zur Installation) |
| `visual/templatelist` | Die Arbeitsfläche mit der Ansicht Overrides |
| `visual/templateedit/<Pfad>` | Die Arbeitsfläche mit dieser Datei (die alte Adresse funktioniert weiter) |
| `visual/templateview/<Template>` | Die klassische Override-Seite eines Templates (Regeln bearbeiten; später der Override-Assistent) |
| `visual/templatecreate/...` | Die klassische Seite "Neues Override" (später der Override-Assistent) |
| `visual/toolbar*`, `visual/menuconfig` | Unveränderte Kernel-Seiten |

Das Modul `visual` der Erweiterung tritt an die Stelle des Kernel-Moduls (Modul-Verzeichnisse von Erweiterungen werden
zuerst durchsucht); jede Kernel-Ansicht von `visual` läuft unverändert über `kernel_view.php`.

## Installation

1. Beide Pakete installieren (oder nach `extension/exp_code` und `extension/exponential_editor_assets` klonen).
2. Aktivieren: `ActiveExtensions[]=exponential_editor_assets` und `ActiveExtensions[]=exp_code`.
3. Autoloads erzeugen: `php bin/php/ezpgenerateautoloads.php -e`.
4. Entwurfstabelle anlegen: `./console exp:upgrade` (Probelauf), dann `./console exp:upgrade --apply`
   (Schritt `6.0.15-exp-code-draft-table`, alle unterstützten Datenbanken).
5. Optional die Rolle Designer: `./console exp:addcodepolicies` (Probelauf), dann `--apply`; die Rolle der
   Benutzergruppe der Designer zuweisen.
6. Caches leeren (`ini`, `template`, `template-override`, `template-block`, Packer) und mit
   `./console exp:code:status` prüfen.

## Die Arbeitsfläche

- **Aktivitätsleiste** (links): Explorer, Overrides, Entwürfe, Befehlspalette und Einstellungen.
- **Explorer**: die Wurzeln aus `code.ini` (Kernel-Designs, Einstellungen, Installation) und je eine Wurzel pro
  aktiver Erweiterung mit Design-Ordner. Filter: ganzer Arbeitsbereich, nur Design-Dateien, Dateien mit Entwurf.
  `vendor/`, `var/`, `.git` und `node_modules` werden nie gezeigt. Pfeiltasten bewegen, Enter öffnet.
- **Tabs**: einer pro Datei; ein Punkt markiert ungespeicherte Änderungen, ein "D" einen Entwurf. Mittelklick oder
  Strg+W schließt.
- **Editor**: Monaco, mit Hervorhebung für Exponential-Templates (`.tpl`), PHP, INI, CSS, JavaScript, JSON, HTML,
  XML, Markdown, YAML, Twig. Dateien über 2 MB öffnen schreibgeschützt ohne Hervorhebung, über 20 MB gar nicht.
- **Bereich** (unten): Ausgabe (jeder Schritt einer Veröffentlichung) und Probleme (Compiler-Fehler, im Editor
  markiert).
- **Statusleiste**: Pfad, Entwurfsstand, Zeile und Spalte, Sprache, der Siteaccess für die Override-Kette,
  Veröffentlichen und Fokusmodus.
- **Fokusmodus** (Strg+K Z): die Arbeitsfläche füllt das Fenster; Esc oder die Schaltfläche beendet ihn.

## Entwürfe und Veröffentlichen

Jede Änderung ist ein Entwurf des angemeldeten Benutzers (Tabelle `exp_code_draft`), gespeichert mit Strg+S und
automatisch 1,5 Sekunden nach dem Tippen. Entwürfe bleiben, bis sie veröffentlicht oder verworfen werden. Ein Entwurf,
dessen Datei sich seit seinem Beginn geändert hat, ist **veraltet**: er öffnet mit einem Hinweis und der Schaltfläche
Vergleichen; eine Veröffentlichung wird abgelehnt und die aktuelle Datei neben dem Entwurf gezeigt. "Über die aktuelle
Datei veröffentlichen" veröffentlicht nach dieser Prüfung.

**Veröffentlichen** (Statusleiste oder Strg+Alt+P):

1. "Identität bestätigen", wenn die Bestätigung nicht frisch ist (`code.ini` `PublishReauth`, Gruppe `ReauthGroup`).
2. Prüfung: `php -l` für PHP, der Template-Compiler für `.tpl`, eine JSON-Prüfung für `.json`. Fehler verhindern
   die Veröffentlichung und füllen Probleme; Warnungen werden nur angezeigt.
3. Eine Sicherung der vorigen Fassung unter `var/<site>/code/backup/<Zeit>-<Benutzer>/<Pfad>`.
4. Die Datei wird über eine temporäre Datei und ein Umbenennen geschrieben, ihre Rechte bleiben.
5. Ein Git-Commit genau dieser Datei in ihrem eigenen Repository (das nächste `.git` zwischen Datei und Installation
   oder im symbolisch verlinkten Erweiterungs-Klon), nie oberhalb der Installation, nie ein Push. Die Nachricht ist
   ein Präfix (`Updated:`, `Added:`, `Removed:`, `Renamed:`) plus Text; Autor ist der angemeldete Benutzer oder die
   Identität der Installation (`GitAuthor`). Die Auswahl erfordert die Richtlinie `git`.
6. Die betroffenen Caches: Templates leeren Template-, Template-Block- und Inhalts-Cache; INI-Dateien die
   INI-Caches; Stylesheets und Skripte den Packer.
7. Ein Audit-Eintrag (`system.template.change`, mit SHA-256 vorher und nachher, nie der Text).

## Overrides in beide Richtungen

- **Von der Datei zu ihren Regeln**: Für eine Design-Datei zeigt die Ansicht Overrides, wo sie steht: als
  Basis-Template einer Quelle (zum Beispiel `/node/view/full.tpl`) oder als Datei einer Override-Regel, mit der ganzen
  Kette dieser Quelle in der Reihenfolge der Prüfung und ihren Bedingungen.
- **Von der Seite zur Datei**: In "Gehe zum Template einer Seite" (auch Strg+Alt+G) eine Adresse, einen URL-Alias
  oder eine Knoten-ID eingeben; die Schlüssel des Knotens werden gegen die Regeln von `/node/view/full.tpl`
  geprüft, und die gewinnende Datei öffnet sich.
- Die Siteaccess-Auswahl in der Statusleiste bestimmt, wessen Regeln gelesen werden.

## Richtlinien und die Rolle Designer

| Richtlinie | Erlaubt | Einschränkung |
|---|---|---|
| `visual/read` | Arbeitsfläche, Dateien öffnen, Override-Ketten | Scope: Design-Dateien oder ganze Installation |
| `visual/edit` | Entwürfe | Scope |
| `visual/publish` | Veröffentlichen | Scope |
| `visual/git` | Commit-Nachricht und Autor wählen | |
| `visual/secrets` | Geheime Dateien öffnen, geheime Werte anzeigen | |
| `visual/shell` | Das Terminal (spätere Version) | |

Administratoren (`*/*`) haben alles. Die Rolle **Designer** (`./console exp:addcodepolicies --apply`) hat Lesen,
Bearbeiten und Veröffentlichen, beschränkt auf Design-Dateien: Templates, Override-Templates, Stylesheets, Skripte,
Bilder und Schriften der Designs von Kernel und Erweiterungen (`code.ini [DesignScope] Patterns[]`). Redakteure
erhalten nichts. Die klassischen Kernel-Ansichten von `visual` erfordern weiterhin `visual/*`.

## Geheimnisse

Dateien aus `[SecretSettings] SecretFiles[]` (`settings/override`, Siteaccess-Einstellungen, `config.php`, `.env`)
erfordern die Richtlinie `secrets` und eine frische Identitätsbestätigung; jedes Öffnen wird im Audit festgehalten
(`system.code.secret.read`). In jeder INI-, PHP-, YAML- oder Umgebungsdatei erreicht der Wert einer Einstellung, eines
`define()` oder Array-Schlüssels, dessen Name zu `SecretKeyPattern` passt (Passwörter, Tokens, Schlüssel, Salts), den
Browser nur maskiert als `••••••••` - im Editor, in Entwürfen und im Vergleich. Beim Veröffentlichen werden für jeden
noch maskierten Wert die echten Werte wieder eingesetzt; ein über die Maske getippter Wert ersetzt ihn. "Den Wert in
dieser Zeile anzeigen" zeigt jeweils einen Wert (Richtlinie secrets, frische Bestätigung, Audit
`system.code.secret.reveal`).

## Einstellungen und Tastenkürzel

`settings.json` und `keybindings.json` öffnen als Editoren (Zahnrad in der Aktivitätsleiste, Strg+, und
Strg+K Strg+S) und werden beim Speichern mit Strg+S pro Benutzer abgelegt. Kommentare und abschließende Kommas sind
erlaubt. Vorgaben der Installation kommen aus `code.ini`.

| Einstellung | Werte |
|---|---|
| `workbench.colorTheme` | `auto` (folgt hellem oder dunklem Modus der Administration), `light`, `dark`, `hc`, `hc-light` |
| `editor.fontSize`, `editor.tabSize`, `editor.insertSpaces` | Zahlen, true/false |
| `editor.wordWrap` | `on`, `off` |
| `editor.minimap.enabled` | true/false |
| `files.autoSaveDraft` | `afterDelay`, `off` |

Standardtasten: Strg+Umschalt+P oder F1 Befehlspalette, Strg+P Gehe zu Datei, Strg+S Entwurf speichern,
Strg+Alt+P Veröffentlichen, Strg+W Schließen, Strg+B Seitenleiste, Strg+J Bereich, Strg+K Z Fokusmodus,
Strg+Alt+G Template einer Seite, Strg+Umschalt+E Explorer. In `keybindings.json` fügt
`{ "key": "ctrl+alt+s", "command": "code.publish" }` eine Taste hinzu, `{ "key": "ctrl+w", "command": "-workbench.closeEditor" }`
entfernt eine.

## Konsole

| Befehl | Wirkung |
|---|---|
| `./console exp:code:status` | Entwurfstabelle, Editor-Bibliotheken, Git, Wurzeln, Rolle Designer |
| `./console exp:addcodepolicies [--apply] [--role=<Name>]` | Die Rolle Designer (Probelauf ohne `--apply`) |
| `./console exp:upgrade --apply` | Legt `exp_code_draft` an (Schritt `6.0.15-exp-code-draft-table`) |

## Barrierefreiheit

Die Arbeitsfläche wird mit axe-core (WCAG 2.2 A und AA) im hellen und dunklen Modus bei 1440 px und bei 960 px mit
200 % Zoom geprüft. Alles ist per Tastatur erreichbar; der Explorer ist ein Baum mit Pfeiltasten, Dialoge halten den
Fokus und schließen mit Esc, Statusmeldungen werden über eine Live-Region angesagt.

## Software Dritter

Monaco Editor (MIT) und codicons (Icons CC-BY-4.0, Code MIT), fest versioniert und mit Prüfsummen in
`exponential_editor_assets` (`build/fetch.sh`, `MANIFEST.sha256`, `THIRD_PARTY_LICENSES.txt`).
