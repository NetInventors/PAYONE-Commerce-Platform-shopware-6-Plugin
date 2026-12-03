# Creating a release

Step-by-step guide for a release of the plugin. Development happens in GitLab (`shopware6/plugins/PayoneCommercePlatform`, branch `7.0`); the release itself is created **only by the PAYONE repository** on GitHub with its *Release* workflow ([release.yml](../../.github/workflows/release.yml)). In a fork a push to `release/X.Y.Z` only runs the tests; checking, committing, tagging and releasing happen only in the PAYONE repository.

| Remote (example name) | Repository                                                           | Role                                     |
| --------------------- | -------------------------------------------------------------------- | ---------------------------------------- |
| `netinventors-gitlab` | `gitlab.netinventors.de/shopware6/plugins/PayoneCommercePlatform`    | Development, merge requests              |
| `netinventors-github` | `github.com/NetInventors/PAYONE-Commerce-Platform-shopware-6-Plugin` | Only for pull requests to PAYONE (once)  |
| `upstream`            | `github.com/PAYONE-GmbH/PAYONE-Commerce-Platform-shopware-6-Plugin`  | Release branches, `main`, tags, releases |

`X.Y.Z` stands for the new version, e.g. `7.0.1`; a pre-release is e.g. `7.0.1-rc1`. All click paths refer to the PAYONE repository on github.com.

## What happens automatically and what does not

| What                                                                  | Who                                            |
| --------------------------------------------------------------------- | ---------------------------------------------- |
| Changelog entries in `changelog/en/X.Y.Z.md`, `changelog/de/X.Y.Z.md` | **You**, through a merge request in GitLab     |
| `INTEGRATION.md` when the setup changed                               | **You**, through a merge request in GitLab     |
| Pushing the release branch, approving the release                     | **You**                                        |
| `"version"` in `composer.json`                                        | Workflow, from the branch name `release/X.Y.Z` |
| Storefront and administration assets                                  | Workflow, with `shopware-cli`                  |
| Root `CHANGELOG.md` and `CHANGELOG_de-DE.md`                          | Workflow, from the files in `changelog/`       |
| Release commit, `main`, tag, ZIP, GitHub release                      | Workflow                                       |

**Never change by hand:** the version in `composer.json`, the built assets and the two root changelogs. **Never create by hand:** tags.

## One-time setup

Only needed before the first release.

### A. Merge the pull request (shared history)

1. *Pull requests* → open the pull request `NetInventors:7.0` → `main`.
2. At the merge button click the **arrow ▾** and choose **Create a merge commit** (not *Squash and merge*, not *Rebase and merge*).
3. **Merge pull request** → **Confirm merge**.
4. GitHub adds a merge commit of its own. Fast-forward `7.0` once:

   ```bash
   git fetch upstream
   git checkout 7.0
   git merge --ff-only upstream/main
   git push netinventors-gitlab 7.0
   ```

### B. Create the environment `release` (approval)

1. *Settings* → left *Environments* → **New environment**.
2. Name `release` → **Configure environment**.
3. Tick **Required reviewers** and add the people or teams who may approve releases. Optionally tick *Prevent self-review*.
4. **Save protection rules**.
5. Under *Deployment branches and tags* choose **Selected branches and tags** → **Add deployment branch or tag rule** → type *Branch*, pattern `release/*` → **Add rule**.

**Without required reviewers there is no approval step**: GitHub then publishes right after the tests.

### C. Check Actions and protection rules

1. *Settings* → *Actions* → *General*: Actions must be allowed (*Allow all actions and reusable workflows*, or at least actions created by GitHub).
2. *Settings* → *Rules* → *Rulesets* (or *Branches* for classic branch protection): if `main` or tags are protected, the workflow must still be able to push. In the ruleset under *Bypass list* → **Add bypass** → add **GitHub Actions** and save. The workflow fast-forwards `main` and creates the tag.
3. Whoever starts releases needs write access to the repository (push to `release/*`).

## Per release

### Step 1: Choose the version

SemVer `X.Y.Z`, pre-releases with a suffix, e.g. `X.Y.Z-rc1`. Versions with a hyphen appear as a pre-release on GitHub. A version that was released once cannot be released again.

### Step 2: Changelog and docs in GitLab

In a feature branch with a merge request into `7.0`:

- Add `changelog/en/X.Y.Z.md` and `changelog/de/X.Y.Z.md`, one entry per change with the ticket ID:

  ```markdown
  # X.Y.Z

  - [#<ticket-id>] Short description of the change
  ```

  A pre-release `X.Y.Z-rc1` uses the files of `X.Y.Z`; do not create separate files for it.
- Update `INTEGRATION.md` if setup, configuration or behaviour changed.
- Merge the merge request once the GitLab pipeline is green.

### Step 3: Check the state

```bash
git fetch --multiple netinventors-gitlab upstream
git merge-base --is-ancestor upstream/main netinventors-gitlab/7.0 && echo "ok: main is contained"
git ls-remote --tags upstream "X.Y.Z"    # must print nothing
```

If `main` is missing in `7.0`, first catch up on step 8 of the last release.

### Step 4: Push the release branch

```bash
git push upstream netinventors-gitlab/7.0:refs/heads/release/X.Y.Z
```

This starts the *Release* workflow. Without approval only these two jobs run, in parallel; they change nothing in the repository:

1. **Check release:** the version from the branch name is SemVer, the tag is free, `main` is contained in the branch, `changelog/en/X.Y.Z.md` and `changelog/de/X.Y.Z.md` have content.
2. **Test / …:** the CI ([ci.yml](../../.github/workflows/ci.yml)): ECS, Psalm and PHPUnit for PHP 8.2 to 8.5.

### Step 5: Watch the run

1. Click **Actions** at the top → choose the workflow **Release** on the left.
2. Open the top run with the branch `release/X.Y.Z`. The summary shows the jobs as a graph: *Check release* and *Test* side by side, then *Commit, tag and push* → *Build plugin ZIP* → *Create release*.
3. Clicking a job shows its log.

Or in the terminal:

```bash
gh run list --repo PAYONE-GmbH/PAYONE-Commerce-Platform-shopware-6-Plugin --workflow release.yml --branch release/X.Y.Z
gh run watch --repo PAYONE-GmbH/PAYONE-Commerce-Platform-shopware-6-Plugin <run-id>
```

If *Check release* or a test fails, fix it in GitLab (step 2) and push the branch again: `git push -f upstream netinventors-gitlab/7.0:refs/heads/release/X.Y.Z`. Nothing has been tagged or released before the approval.

### Step 6: Approve

When check and tests are green, the run shows *This workflow is waiting for review* and the job *Commit, tag and push* waits.

1. Click **Review deployments**.
2. Tick the environment **release**, optionally enter a comment.
3. Click **Approve and deploy**. (**Reject** cancels the release; a run that is not approved can also just be left waiting.)

After the approval the rest runs automatically:

**Commit, tag and push**

1. Checks that `release/X.Y.Z` still points to the tested commit and the tag is still free.
2. **Builds the assets:** `shopware-cli extension build` (image `ghcr.io/shopware/shopware-cli:0.22.1`) against the lowest allowed Shopware version 6.7.0.0. Result: the storefront bundle in `src/Resources/app/storefront/dist/` (webpack, including the PAYONE client SDK) and the administration build in `src/Resources/public/administration/` (Vite). Source maps and the by-product `src/Storefront/` are deleted. The build is reproducible; unchanged sources produce identical files.
3. **Sets the version:** `"version": "X.Y.Z"` in `composer.json`; nothing else in the file changes.
4. **Generates the changelogs:** `CHANGELOG.md` and `CHANGELOG_de-DE.md` from all files in `changelog/`, newest version first; the new version gets today's date.
5. **Commits** everything as `Release X.Y.Z` (author *github-actions[bot]*; only if something changed) and creates the annotated tag `X.Y.Z`.
6. **Pushes in one step** `main` (fast-forward only), `release/X.Y.Z` and the tag. If one of them fails, none of them is taken over.

**Build plugin ZIP:** `PayoneCommercePlatform-X.Y.Z.zip` from the tagged commit with `src` (including the assets), `composer.json`, `LICENSE`, `INTEGRATION.md`, `CHANGELOG.md` and `CHANGELOG_de-DE.md`.

**Create release:** GitHub release `X.Y.Z` with the ZIP; the release notes are the version's section of `CHANGELOG.md`.

Version, assets and changelogs are part of the tagged commit because Packagist installs a version from the archive of its tag and skips tags whose `composer.json` version differs.

### Step 7: Check the result

1. *Code* → **Releases** on the right → open `X.Y.Z`: under *Assets* there is `PayoneCommercePlatform-X.Y.Z.zip`, above it the release notes.
2. *Code* → branch selector **main**: the latest commit is `Release X.Y.Z`.
3. In the terminal:

   ```bash
   git fetch upstream --tags
   git show X.Y.Z:composer.json | grep '"version"'
   git show X.Y.Z --stat --format='%s'
   ```

Packagist picks the version up automatically once the package `payone-gmbh/pcp-shopware-6` is registered there with the PAYONE repository (not registered yet).

### Step 8: Take the release commit back to GitLab

```bash
git fetch upstream
git checkout 7.0
git merge --ff-only upstream/main   # or a normal merge if 7.0 has moved on
git push netinventors-gitlab 7.0    # or through a merge request if 7.0 is protected
```

This keeps version, assets and changelogs in `7.0`, and the next release branch contains `main` again. Delete the release branch afterwards: *Code* → branch selector → *View all branches* → trash icon at `release/X.Y.Z`, or `git push upstream --delete release/X.Y.Z`.

## Troubleshooting

| Problem                                          | Fix                                                                                                                          |
| ------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------- |
| Only the tests run, the rest is skipped          | The branch was pushed to a fork; releases are only created in the PAYONE repository                                          |
| No run starts after the push                     | The branch is not named `release/X.Y.Z`                                                                                      |
| "does not end in a SemVer version"               | Name the branch `release/X.Y.Z` or `release/X.Y.Z-<suffix>`                                                                  |
| "The tag X.Y.Z already exists"                   | The version is already released; use a new version (e.g. the next RC)                                                        |
| "main is not contained in release/X.Y.Z"         | Fast-forward `7.0` to `upstream/main` (step 8) and push the release branch again                                             |
| "No section for X.Y.Z in CHANGELOG…"             | `changelog/en/X.Y.Z.md` or `changelog/de/X.Y.Z.md` is missing or empty                                                       |
| Test fails                                       | Fix it in GitLab, push the release branch again with `git push -f`                                                           |
| Run waits at "Commit, tag and push"              | Approval pending: **Review deployments** in the run (step 6)                                                                 |
| "release/X.Y.Z has moved since this run started" | The branch was pushed again after this run; approve the newer run                                                            |
| Push of `main` or the tag rejected               | Protection rules block the workflow; allow GitHub Actions to bypass (setup C), then **Re-run jobs** → **Re-run failed jobs** |
| ZIP or release fails after the tag               | Tag and `main` are already pushed; **Re-run jobs** → **Re-run failed jobs** in the run, do not push again                    |

[Index](index.md) · [Deutsch](../de/release.md)
