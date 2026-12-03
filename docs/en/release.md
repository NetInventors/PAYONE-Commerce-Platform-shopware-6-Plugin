# Creating a release

Quick guide for a release of the plugin. Development happens in GitLab (`shopware6/plugins/PayoneCommercePlatform`, branch `7.0`); releases are created **only in the PAYONE repository** on GitHub, by its *Release* workflow. Nothing of the release process runs in a fork.

| Remote (example name) | Repository                                                          | Role                                     |
| --------------------- | ------------------------------------------------------------------- | ---------------------------------------- |
| `netinventors-gitlab` | `gitlab.netinventors.de/shopware6/plugins/PayoneCommercePlatform`   | Development, merge requests              |
| `upstream`            | `github.com/PAYONE-GmbH/PAYONE-Commerce-Platform-shopware-6-Plugin` | Release branches, `main`, tags, releases |

`X.Y.Z` below stands for the new version, e.g. `7.0.1`; a pre-release is e.g. `7.0.1-rc1`.

## 1. Prepare (GitLab merge request into `7.0`)

- Changelog: add `changelog/en/X.Y.Z.md` and `changelog/de/X.Y.Z.md` (title `# X.Y.Z`, one entry per change with the ticket ID). `CHANGELOG.md` and `CHANGELOG_de-DE.md` are generated from these files and are not committed; the date comes from the tag. Pre-releases use the section of `X.Y.Z`.
- `INTEGRATION.md`: update it if setup, configuration or behaviour changed.
- `composer.json` and the built assets: nothing to do, the release workflow sets the version and builds the assets.
- Merge the merge request once the GitLab pipeline is green.

## 2. Push the release branch to the PAYONE repository

```bash
git fetch --multiple netinventors-gitlab upstream
git push upstream netinventors-gitlab/7.0:refs/heads/release/X.Y.Z
```

The branch must contain the current `main` of the PAYONE repository, because `main` is only fast-forwarded. The push starts the **Release** workflow ([release.yml](../../.github/workflows/release.yml)):

1. **Check:** version from the branch name (SemVer), the tag `X.Y.Z` does not exist yet, `main` can be fast-forwarded, the English and the German changelog have a section for the version.
2. **Test:** the CI ([ci.yml](../../.github/workflows/ci.yml)): ECS, Psalm, PHPUnit for PHP 8.2 to 8.5.
3. **Publish** (after approval, see below): checks that the release branch still points to the tested commit and the tag is still free, builds the storefront and administration assets with `shopware-cli` (against Shopware 6.7.0.0), sets `"version": "X.Y.Z"` in `composer.json`, commits both as `Release X.Y.Z` (only if something changed) and pushes in one atomic step: `main` (fast-forward), `release/X.Y.Z` and the annotated tag `X.Y.Z`.
4. **Package:** builds `PayoneCommercePlatform-X.Y.Z.zip` from the tag (`src` with the assets, `composer.json`, `LICENSE`, `INTEGRATION.md`, changelogs).
5. **Release:** creates the GitHub release with the ZIP and the changelog section as release notes; versions with a hyphen become a pre-release.

**Approval:** check and test run on every push. The publish job waits until a reviewer of the environment `release` approves it (*Actions* → the run → *Review deployments*). Until then nothing is committed, tagged or released; a run can be rejected or left waiting. If the branch is pushed again in the meantime, the older run stops at its check and the newer run is the one to approve.

Assets and version are part of the tagged commit because Packagist installs a version from the archive of its tag and skips tags whose `composer.json` version differs. The tag is created by the workflow; **do not create tags by hand**.

## 3. Take the release commit back to GitLab

```bash
git fetch upstream
git checkout 7.0
git merge --ff-only upstream/main   # or a normal merge if 7.0 has moved on
git push netinventors-gitlab 7.0   # or through a merge request if 7.0 is protected
```

This keeps version and assets in `7.0` and the next release branch fast-forwardable.

## 4. Check

- The release page shows the ZIP and the release notes; `main` and the tag point to the `Release X.Y.Z` commit.
- Packagist: the version appears automatically once the package `payone-gmbh/pcp-shopware-6` is registered on packagist.org with the PAYONE repository (not registered yet). The update notice of the plugin reads this data.

## Prerequisites in the PAYONE repository

- Push rights for `release/*` branches.
- Environment `release` (*Settings* → *Environments*) with **required reviewers** and, under deployment branches, only `release/*`. **Without required reviewers there is no approval step**: GitHub then runs the publish job right after the tests.
- Actions enabled. The workflow token must be allowed to push to `main` and to create tags: if `main` or tags are protected by a ruleset, GitHub Actions needs a bypass there.

## Troubleshooting

| Problem                                          | Fix                                                                                                                            |
| ------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------ |
| "does not end in a SemVer version"               | Name the branch `release/X.Y.Z` or `release/X.Y.Z-<suffix>`                                                                    |
| "The tag X.Y.Z already exists"                   | A released version cannot be released again; use a new version (e.g. the next RC)                                              |
| "main is not contained in release/X.Y.Z"         | Take `main` back to GitLab (step 3), then create the release branch again                                                      |
| Changelog check fails                            | `changelog/en/X.Y.Z.md` or `changelog/de/X.Y.Z.md` is missing or empty                                                         |
| CI fails                                         | Fix it in GitLab and push the release branch again (`git push -f upstream …:refs/heads/release/X.Y.Z`); nothing was tagged yet |
| Push of `main` or the tag rejected               | Branch or tag protection blocks the workflow token; allow GitHub Actions to bypass                                             |
| ZIP or release fails after the tag               | Tag and `main` are already pushed; use *Re-run failed jobs* in the run, do not push again                                      |
| Run waits at "Commit, tag and push"              | Approval pending: *Review deployments* in the run                                                                              |
| "release/X.Y.Z has moved since this run started" | The branch was pushed again after this run; approve the newer run instead                                                      |
| Nothing happens after the push                   | The branch was pushed to a fork; the workflow only runs in the PAYONE repository                                               |

[Index](index.md) · [Deutsch](../de/release.md)
