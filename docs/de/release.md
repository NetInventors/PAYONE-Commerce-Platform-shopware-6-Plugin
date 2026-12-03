# Ein Release erstellen

Schritt-für-Schritt-Anleitung für ein Release des Plugins. Entwickelt wird in GitLab (`shopware6/plugins/PayoneCommercePlatform`, Branch `7.0`); das Release selbst erstellt **ausschließlich das PAYONE-Repository** auf GitHub mit seinem Workflow *Release* ([release.yml](../../.github/workflows/release.yml)). In einem Fork führt ein Push auf `release/X.Y.Z` nur die Tests aus; Prüfen, Committen, Taggen und Veröffentlichen passieren nur im PAYONE-Repository.

| Remote (Beispielname) | Repository                                                           | Rolle                                        |
| --------------------- | -------------------------------------------------------------------- | -------------------------------------------- |
| `netinventors-gitlab` | `gitlab.netinventors.de/shopware6/plugins/PayoneCommercePlatform`    | Entwicklung, Merge Requests                  |
| `netinventors-github` | `github.com/NetInventors/PAYONE-Commerce-Platform-shopware-6-Plugin` | Nur für Pull Requests nach PAYONE (einmalig) |
| `upstream`            | `github.com/PAYONE-GmbH/PAYONE-Commerce-Platform-shopware-6-Plugin`  | Release-Branches, `main`, Tags, Releases     |

`X.Y.Z` steht für die neue Version, z. B. `7.0.1`; ein Pre-Release ist z. B. `7.0.1-rc1`. Alle Klickpfade beziehen sich auf das PAYONE-Repository auf github.com.

## Was automatisch passiert und was nicht

| Was                                                                    | Wer                                           |
| ---------------------------------------------------------------------- | --------------------------------------------- |
| Changelog-Einträge in `changelog/en/X.Y.Z.md`, `changelog/de/X.Y.Z.md` | **Ihr**, per Merge Request in GitLab          |
| `INTEGRATION.md` bei geänderter Einrichtung                            | **Ihr**, per Merge Request in GitLab          |
| Release-Branch pushen, Release freigeben                               | **Ihr**                                       |
| `"version"` in der `composer.json`                                     | Workflow, aus dem Branchnamen `release/X.Y.Z` |
| Storefront- und Administration-Assets                                  | Workflow, mit `shopware-cli`                  |
| `CHANGELOG.md` und `CHANGELOG_de-DE.md` im Wurzelverzeichnis           | Workflow, aus den Dateien in `changelog/`     |
| Release-Commit, `main`, Tag, ZIP, GitHub-Release                       | Workflow                                      |

**Nie von Hand ändern:** die Version in der `composer.json`, die gebauten Assets und die beiden Root-Changelogs. **Nie von Hand anlegen:** Tags.

## Einmalige Einrichtung

Nur vor dem ersten Release nötig.

### A. Pull Request mergen (gemeinsame Historie)

1. *Pull requests* → den Pull Request `NetInventors:7.0` → `main` öffnen.
2. Unten beim Merge-Button auf den **Pfeil ▾** klicken und **Create a merge commit** wählen (nicht *Squash and merge*, nicht *Rebase and merge*).
3. **Merge pull request** → **Confirm merge**.
4. GitHub legt dabei einen eigenen Merge-Commit an. `7.0` deshalb einmal vorspulen:

   ```bash
   git fetch upstream
   git checkout 7.0
   git merge --ff-only upstream/main
   git push netinventors-gitlab 7.0
   ```

### B. Environment `release` anlegen (Freigabe)

1. *Settings* → links *Environments* → **New environment**.
2. Name `release` → **Configure environment**.
3. **Required reviewers** anhaken, die Personen oder Teams eintragen, die Releases freigeben dürfen. Optional *Prevent self-review* anhaken.
4. **Save protection rules**.
5. Unter *Deployment branches and tags* **Selected branches and tags** wählen → **Add deployment branch or tag rule** → Typ *Branch*, Muster `release/*` → **Add rule**.

**Ohne Required reviewers gibt es keinen Freigabeschritt**: GitHub führt das Veröffentlichen dann direkt nach den Tests aus.

### C. Actions und Schutzregeln prüfen

1. *Settings* → *Actions* → *General*: Actions müssen erlaubt sein (*Allow all actions and reusable workflows* oder mindestens GitHub-eigene Actions).
2. *Settings* → *Rules* → *Rulesets* (bzw. *Branches* bei klassischem Branch-Schutz): Sind `main` oder Tags geschützt, muss der Workflow trotzdem pushen dürfen. Im Ruleset unter *Bypass list* → **Add bypass** → **GitHub Actions** eintragen und speichern. Der Workflow spult `main` vor und legt den Tag an.
3. Wer Releases startet, braucht Schreibrechte auf das Repository (Push auf `release/*`).

## Pro Release

### Schritt 1: Version festlegen

SemVer `X.Y.Z`, für Vorabversionen mit Zusatz, z. B. `X.Y.Z-rc1`. Versionen mit Bindestrich erscheinen auf GitHub als Pre-Release. Eine einmal veröffentlichte Version lässt sich nicht erneut veröffentlichen.

### Schritt 2: Changelog und Doku in GitLab

In einem Feature-Branch mit Merge Request nach `7.0`:

- `changelog/en/X.Y.Z.md` und `changelog/de/X.Y.Z.md` anlegen, je Änderung ein Eintrag mit Ticket-ID:

  ```markdown
  # X.Y.Z

  - [#<ticket-id>] Kurze Beschreibung der Änderung
  ```

  Ein Pre-Release `X.Y.Z-rc1` nutzt die Dateien von `X.Y.Z`; dafür keine eigenen Dateien anlegen.
- `INTEGRATION.md` anpassen, wenn sich Einrichtung, Konfiguration oder Verhalten geändert haben.
- Merge Request mergen, sobald die GitLab-Pipeline grün ist.

### Schritt 3: Stand prüfen

```bash
git fetch --multiple netinventors-gitlab upstream
git merge-base --is-ancestor upstream/main netinventors-gitlab/7.0 && echo "ok: main ist enthalten"
git ls-remote --tags upstream "X.Y.Z"    # darf nichts ausgeben
```

Fehlt `main` in `7.0`, zuerst Schritt 8 des letzten Releases nachholen.

### Schritt 4: Release-Branch pushen

```bash
git push upstream netinventors-gitlab/7.0:refs/heads/release/X.Y.Z
```

Damit startet der Workflow *Release*. Ohne Freigabe laufen nur diese beiden Jobs, parallel; sie ändern nichts im Repository:

1. **Check release:** Version aus dem Branchnamen ist SemVer, der Tag ist noch frei, `main` ist im Branch enthalten, `changelog/en/X.Y.Z.md` und `changelog/de/X.Y.Z.md` haben Inhalt.
2. **Test / …:** die CI ([ci.yml](../../.github/workflows/ci.yml)): ECS, Psalm und PHPUnit für PHP 8.2 bis 8.5.

### Schritt 5: Lauf beobachten

1. Oben auf **Actions** klicken → links den Workflow **Release** wählen.
2. Den obersten Lauf mit dem Branch `release/X.Y.Z` öffnen. Die Übersicht zeigt die Jobs als Graph: *Check release* und *Test* nebeneinander, danach *Commit, tag and push* → *Build plugin ZIP* → *Create release*.
3. Ein Klick auf einen Job zeigt dessen Log.

Alternativ im Terminal:

```bash
gh run list --repo PAYONE-GmbH/PAYONE-Commerce-Platform-shopware-6-Plugin --workflow release.yml --branch release/X.Y.Z
gh run watch --repo PAYONE-GmbH/PAYONE-Commerce-Platform-shopware-6-Plugin <run-id>
```

Schlägt *Check release* oder ein Test fehl, in GitLab korrigieren (Schritt 2) und den Branch erneut pushen: `git push -f upstream netinventors-gitlab/7.0:refs/heads/release/X.Y.Z`. Bis zur Freigabe wurde nichts getaggt oder veröffentlicht.

### Schritt 6: Freigeben

Sind Check und Tests grün, steht im Lauf der Hinweis *This workflow is waiting for review* und der Job *Commit, tag and push* wartet.

1. **Review deployments** klicken.
2. Das Environment **release** anhaken, optional einen Kommentar eingeben.
3. **Approve and deploy** klicken. (Mit **Reject** wird das Release abgebrochen; ein nicht freigegebener Lauf kann auch einfach liegen bleiben.)

Nach der Freigabe läuft der Rest automatisch:

**Commit, tag and push**

1. Prüft, ob `release/X.Y.Z` noch auf dem getesteten Commit steht und der Tag weiter frei ist.
2. **Baut die Assets:** `shopware-cli extension build` (Image `ghcr.io/shopware/shopware-cli:0.22.1`) gegen die niedrigste erlaubte Shopware-Version 6.7.0.0. Ergebnis: das Storefront-Bundle unter `src/Resources/app/storefront/dist/` (webpack, inklusive PAYONE-Client-SDK) und der Administration-Build unter `src/Resources/public/administration/` (Vite). Sourcemaps und das Nebenprodukt `src/Storefront/` werden gelöscht. Der Build ist reproduzierbar; unveränderte Quellen ergeben identische Dateien.
3. **Setzt die Version:** `"version": "X.Y.Z"` in der `composer.json`, sonst bleibt die Datei unverändert.
4. **Erzeugt die Changelogs:** `CHANGELOG.md` und `CHANGELOG_de-DE.md` aus allen Dateien in `changelog/`, neueste Version zuerst; die neue Version bekommt das heutige Datum.
5. **Committet** alles als `Release X.Y.Z` (Autor *github-actions[bot]*; nur wenn sich etwas geändert hat) und legt den annotierten Tag `X.Y.Z` an.
6. **Pusht in einem Schritt** `main` (nur Fast-Forward), `release/X.Y.Z` und den Tag. Klappt einer davon nicht, wird nichts davon übernommen.

**Build plugin ZIP:** `PayoneCommercePlatform-X.Y.Z.zip` aus dem getaggten Commit mit `src` (inklusive Assets), `composer.json`, `LICENSE`, `INTEGRATION.md`, `CHANGELOG.md` und `CHANGELOG_de-DE.md`.

**Create release:** GitHub-Release `X.Y.Z` mit dem ZIP; die Release Notes sind der Abschnitt der Version aus `CHANGELOG.md`.

Version, Assets und Changelogs gehören in den getaggten Commit, weil Packagist eine Version aus dem Archiv ihres Tags installiert und Tags überspringt, deren Version in der `composer.json` abweicht.

### Schritt 7: Ergebnis prüfen

1. *Code* → rechts **Releases** → `X.Y.Z` öffnen: Unter *Assets* liegt `PayoneCommercePlatform-X.Y.Z.zip`, darüber die Release Notes.
2. *Code* → Branch-Auswahl **main**: Der letzte Commit ist `Release X.Y.Z`.
3. Im Terminal:

   ```bash
   git fetch upstream --tags
   git show X.Y.Z:composer.json | grep '"version"'
   git show X.Y.Z --stat --format='%s'
   ```

Packagist übernimmt die Version automatisch, sobald das Paket `payone-gmbh/pcp-shopware-6` dort mit dem PAYONE-Repository registriert ist (bisher nicht registriert).

### Schritt 8: Release-Commit nach GitLab zurückholen

```bash
git fetch upstream
git checkout 7.0
git merge --ff-only upstream/main   # oder ein normaler Merge, wenn 7.0 inzwischen weiter ist
git push netinventors-gitlab 7.0    # oder per Merge Request, wenn 7.0 geschützt ist
```

So stehen Version, Assets und Changelogs auch in `7.0`, und der nächste Release-Branch enthält wieder `main`. Den Release-Branch danach löschen: *Code* → Branch-Auswahl → *View all branches* → Papierkorb bei `release/X.Y.Z`, oder `git push upstream --delete release/X.Y.Z`.

## Fehlerbehebung

| Problem                                          | Lösung                                                                                                                                     |
| ------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------ |
| Nur die Tests laufen, der Rest wird übersprungen | Der Branch wurde in einen Fork gepusht; Releases entstehen nur im PAYONE-Repository                                                        |
| Nach dem Push startet kein Lauf                  | Der Branch heißt nicht `release/X.Y.Z`                                                                                                     |
| „does not end in a SemVer version“               | Den Branch `release/X.Y.Z` oder `release/X.Y.Z-<Zusatz>` nennen                                                                            |
| „The tag X.Y.Z already exists“                   | Die Version ist schon veröffentlicht; eine neue Version verwenden (z. B. den nächsten RC)                                                  |
| „main is not contained in release/X.Y.Z“         | `7.0` auf `upstream/main` vorspulen (Schritt 8) und den Release-Branch neu pushen                                                          |
| „No section for X.Y.Z in CHANGELOG…“             | `changelog/en/X.Y.Z.md` oder `changelog/de/X.Y.Z.md` fehlt oder ist leer                                                                   |
| Test schlägt fehl                                | In GitLab korrigieren, Release-Branch mit `git push -f` erneut pushen                                                                      |
| Lauf wartet bei „Commit, tag and push“           | Freigabe steht aus: im Lauf **Review deployments** (Schritt 6)                                                                             |
| „release/X.Y.Z has moved since this run started“ | Der Branch wurde nach diesem Lauf erneut gepusht; den neueren Lauf freigeben                                                               |
| Push von `main` oder des Tags abgewiesen         | Schutzregeln blockieren den Workflow; GitHub Actions eine Ausnahme erlauben (Einrichtung C), dann **Re-run jobs** → **Re-run failed jobs** |
| ZIP oder Release scheitern nach dem Tag          | Tag und `main` stehen schon; im Lauf **Re-run jobs** → **Re-run failed jobs**, nicht neu pushen                                            |

[Index](index.md) · [English](../en/release.md)
