# Update

## Notice about new versions

The plugin is not distributed through the Shopware Store, so Shopware does not report its updates. Instead, the plugin checks once a day whether a newer version is available that supports the installed Shopware version.

If there is one, the administration shows:

- a notification with a link to the release page, once per user and version,
- a card on the dashboard with the changelog of every version since the installed one.

Only users who may manage extensions see the notice.

For the check, the shop requests the version list from Packagist (`repo.packagist.org`) and the changelogs from GitHub (`raw.githubusercontent.com`). No shop data is sent. The check can be switched off with the option "Check for updates" in the plugin configuration.

## Installing an update

- **Installed as ZIP:** download the ZIP from the release page, upload it under *Extensions > My extensions* and run the update.
- **Installed with Composer:** run `composer update payone-gmbh/pcp-shopware-6`, then `bin/console plugin:update PayoneCommercePlatform`.
