# Ein Release erstellen

Kurzanleitung für ein Release des Plugins. Entwickelt wird in GitLab (`shopware6/plugins/PayoneCommercePlatform`, Branch `7.0`); Releases entstehen **ausschließlich im PAYONE-Repository** auf GitHub, durch dessen Workflow *Release*. Kein Teil des Release-Prozesses läuft in einem Fork.

| Remote (Beispielname) | Repository                                                          | Rolle                                    |
| --------------------- | ------------------------------------------------------------------- | ---------------------------------------- |
| `netinventors-gitlab` | `gitlab.netinventors.de/shopware6/plugins/PayoneCommercePlatform`   | Entwicklung, Merge Requests              |
| `upstream`            | `github.com/PAYONE-GmbH/PAYONE-Commerce-Platform-shopware-6-Plugin` | Release-Branches, `main`, Tags, Releases |

`X.Y.Z` steht im Folgenden für die neue Version, z. B. `7.0.1`; ein Pre-Release ist z. B. `7.0.1-rc1`.

## 1. Vorbereiten (GitLab-Merge-Request nach `7.0`)

- Changelog: `changelog/en/X.Y.Z.md` und `changelog/de/X.Y.Z.md` anlegen (Titel `# X.Y.Z`, je Änderung ein Eintrag mit Ticket-ID). `CHANGELOG.md` und `CHANGELOG_de-DE.md` werden daraus erzeugt und nicht committet; das Datum kommt vom Tag. Pre-Releases verwenden den Abschnitt von `X.Y.Z`.
- `INTEGRATION.md`: anpassen, wenn sich Einrichtung, Konfiguration oder Verhalten geändert haben.
- `composer.json` und die gebauten Assets: nichts zu tun, der Release-Workflow setzt die Version und baut die Assets.
- Den Merge Request mergen, sobald die GitLab-Pipeline grün ist.

## 2. Release-Branch ins PAYONE-Repository pushen

```bash
git fetch --multiple netinventors-gitlab upstream
git push upstream netinventors-gitlab/7.0:refs/heads/release/X.Y.Z
```

Der Branch muss das aktuelle `main` des PAYONE-Repositorys enthalten, weil `main` nur vorgespult (Fast-Forward) wird. Der Push startet den Workflow **Release** ([release.yml](../../.github/workflows/release.yml)):

1. **Prüfen:** Version aus dem Branchnamen (SemVer), der Tag `X.Y.Z` existiert noch nicht, `main` lässt sich vorspulen, der englische und der deutsche Changelog haben einen Abschnitt für die Version.
2. **Testen:** die CI ([ci.yml](../../.github/workflows/ci.yml)): ECS, Psalm, PHPUnit für PHP 8.2 bis 8.5.
3. **Veröffentlichen** (nach Freigabe, siehe unten): prüft, ob der Release-Branch noch auf den getesteten Commit zeigt und der Tag noch frei ist, baut die Storefront- und Administration-Assets mit `shopware-cli` (gegen Shopware 6.7.0.0), setzt `"version": "X.Y.Z"` in der `composer.json`, committet beides als `Release X.Y.Z` (nur wenn sich etwas geändert hat) und pusht in einem atomaren Schritt: `main` (Fast-Forward), `release/X.Y.Z` und den annotierten Tag `X.Y.Z`.
4. **Paketieren:** baut `PayoneCommercePlatform-X.Y.Z.zip` aus dem Tag (`src` mit den Assets, `composer.json`, `LICENSE`, `INTEGRATION.md`, Changelogs).
5. **Release:** legt das GitHub-Release mit dem ZIP und dem Changelog-Abschnitt als Release Notes an; Versionen mit Bindestrich werden ein Pre-Release.

**Freigabe:** Prüfen und Testen laufen bei jedem Push. Der Job zum Veröffentlichen wartet, bis eine prüfende Person des Environments `release` ihn freigibt (*Actions* → der Lauf → *Review deployments*). Bis dahin wird nichts committet, getaggt oder veröffentlicht; ein Lauf kann abgelehnt oder liegen gelassen werden. Wird der Branch zwischendurch erneut gepusht, bricht der ältere Lauf bei seiner Prüfung ab, und der neuere Lauf ist freizugeben.

Assets und Version gehören in den getaggten Commit, weil Packagist eine Version aus dem Archiv ihres Tags installiert und Tags überspringt, deren Version in der `composer.json` abweicht. Den Tag legt der Workflow an; **Tags nicht von Hand anlegen**.

## 3. Release-Commit nach GitLab zurückholen

```bash
git fetch upstream
git checkout 7.0
git merge --ff-only upstream/main   # oder ein normaler Merge, wenn 7.0 inzwischen weiter ist
git push netinventors-gitlab 7.0   # oder per Merge Request, wenn 7.0 geschützt ist
```

So stehen Version und Assets auch in `7.0`, und der nächste Release-Branch lässt sich wieder vorspulen.

## 4. Kontrolle

- Die Release-Seite zeigt das ZIP und die Release Notes; `main` und der Tag zeigen auf den Commit `Release X.Y.Z`.
- Packagist: Die Version erscheint automatisch, sobald das Paket `payone-gmbh/pcp-shopware-6` auf packagist.org mit dem PAYONE-Repository registriert ist (bisher nicht registriert). Der Update-Hinweis des Plugins liest diese Daten.

## Voraussetzungen im PAYONE-Repository

- Push-Rechte für Branches `release/*`.
- Environment `release` (*Settings* → *Environments*) mit **Required reviewers** und unter den Deployment-Branches nur `release/*`. **Ohne Required reviewers gibt es keinen Freigabeschritt**: GitHub führt den Job zum Veröffentlichen dann direkt nach den Tests aus.
- Actions sind aktiviert. Das Workflow-Token muss auf `main` pushen und Tags anlegen dürfen: Sind `main` oder Tags durch ein Ruleset geschützt, braucht GitHub Actions dort eine Ausnahme (Bypass).

## Fehlerbehebung

| Problem                                          | Lösung                                                                                                                                    |
| ------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------- |
| „does not end in a SemVer version“               | Den Branch `release/X.Y.Z` oder `release/X.Y.Z-<Zusatz>` nennen                                                                           |
| „The tag X.Y.Z already exists“                   | Eine veröffentlichte Version lässt sich nicht erneut veröffentlichen; eine neue Version verwenden (z. B. den nächsten RC)                 |
| „main is not contained in release/X.Y.Z“         | `main` nach GitLab zurückholen (Schritt 3), dann den Release-Branch neu anlegen                                                           |
| Changelog-Prüfung schlägt fehl                   | `changelog/en/X.Y.Z.md` oder `changelog/de/X.Y.Z.md` fehlt oder ist leer                                                                  |
| CI schlägt fehl                                  | In GitLab korrigieren und den Release-Branch erneut pushen (`git push -f upstream …:refs/heads/release/X.Y.Z`); getaggt wurde noch nichts |
| Push von `main` oder des Tags abgewiesen         | Branch- oder Tag-Schutz blockiert das Workflow-Token; GitHub Actions eine Ausnahme erlauben                                               |
| ZIP oder Release scheitern nach dem Tag          | Tag und `main` stehen schon; im Lauf *Re-run failed jobs* verwenden, nicht neu pushen                                                     |
| Lauf wartet bei „Commit, tag and push“           | Freigabe steht aus: im Lauf *Review deployments*                                                                                          |
| „release/X.Y.Z has moved since this run started“ | Der Branch wurde nach diesem Lauf erneut gepusht; stattdessen den neueren Lauf freigeben                                                  |
| Nach dem Push passiert nichts                    | Der Branch wurde in einen Fork gepusht; der Workflow läuft nur im PAYONE-Repository                                                       |

[Index](index.md) · [English](../en/release.md)
