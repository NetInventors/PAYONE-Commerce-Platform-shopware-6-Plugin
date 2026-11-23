# Update

## Hinweis auf neue Versionen

Das Plugin wird nicht über den Shopware Store vertrieben, daher zeigt Shopware verfügbare Updates nicht selbst an. Stattdessen prüft das Plugin einmal täglich, ob eine neuere Version verfügbar ist, die zur installierten Shopware-Version passt.

Ist das der Fall, erscheint in der Administration:

- einmalig pro Benutzer und Version eine Benachrichtigung mit Link zur Release-Seite,
- auf dem Dashboard eine Karte mit dem Changelog aller Versionen seit der installierten.

Den Hinweis sehen nur Benutzer, die Erweiterungen verwalten dürfen.

Für die Prüfung fragt der Shop die Versionsliste bei Packagist (`repo.packagist.org`) und die Changelogs bei GitHub (`raw.githubusercontent.com`) ab. Dabei werden keine Shopdaten übertragen. Die Prüfung lässt sich in der Plugin-Konfiguration mit der Option „Auf Updates prüfen“ abschalten.

## Update installieren

- **Installation per ZIP:** Das ZIP von der Release-Seite herunterladen und unter *Erweiterungen > Meine Erweiterungen* hochladen, anschließend das Update ausführen.
- **Installation per Composer:** `composer update payone-gmbh/pcp-shopware-6` ausführen und danach `bin/console plugin:update PayoneCommercePlatform`.
