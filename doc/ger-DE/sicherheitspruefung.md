# Exponential Code: Sicherheitsprüfung von gemeinsamem Bearbeiten und Terminal (C5)

Stand 2026-11-29. Die vollständige Prüfung mit Bedrohungsmodell und allen 20 Befunden steht auf Englisch in
[../eng-US/security-review.md](../eng-US/security-review.md). Zusammenfassung:

- Das Terminal ist **ausgeschaltet** (`code.ini [ShellSettings] Shell=disabled`). Eingeschaltet ist es eine Shell als
  Benutzer der Website, nur für Administratoren (Richtlinie `visual/shell` ohne Einschränkung und Rolle
  Administrator), mit "Identität bestätigen" bei jedem neuen Terminal, nie als root.
- **CSRF**: die JSON-Schnittstelle verlangt `X-Requested-With`, `Content-Type: application/json` und das
  Formular-Token und lehnt `Sec-Fetch-Site: cross-site` ab (behoben: ohne ezformtoken war ein einfacher POST möglich).
- **WebSocket**: Einmal-Tickets (60 s, nur ihr Hash gespeichert), gebunden an Origin und Sitzungs-Cookie; ein Terminal
  muss sich alle 10 Minuten mit einem neuen Ticket der noch gültigen Sitzung erneuern, sonst wird es geschlossen
  (behoben: ein offenes Terminal überlebte das Abmelden).
- **Kein Einschleusen**: aus der Anfrage gelangt nichts in eine Befehlszeile; Shell-Pfad aus code.ini geprüft,
  Größe als begrenzte Zahlen, Eingaben nur auf die Standardeingabe.
- **Grenzen**: nicht blockierende Handshakes (behoben: wenige stumme Verbindungen legten den Server lahm),
  Schreibpuffer je Client, Rahmen bis 1 MB, Leerlauf 900 s, Höchstdauer 4 h, Sitzungen je Benutzer 2, insgesamt 8.
- **Audit**: Ticket, Start und Ende im Audit; jede Eingabezeile im Protokoll `var/<site>/exp_code/shell/` (0600),
  Passwörter und Tokens geschwärzt; die Ausgabe wird nicht aufgezeichnet.
- **Vorschau-Token (C3)**: jetzt an den Browser gebunden (User-Agent); nicht an die Sitzung, weil der Siteaccess der
  Website ein anderes Sitzungs-Cookie haben kann (akzeptiert).
- Nicht abgedeckt: Windows (ConPTY nicht umgesetzt), Velocitys WebSocket, ein externer Penetrationstest.
