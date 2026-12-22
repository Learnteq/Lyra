# Contributing to Lyra

This repository holds four Moodle plugins that are released together:
theme_lyra (`theme/lyra`), local_lyra (`local/lyra`), block_lyra
(`blocks/lyra`) and tiny_lyra (`tiny/lyra`).

## Branches

| Branch | Purpose |
|---|---|
| `main` | Always releasable. Protected: changes only via pull request with green CI. |
| `feature/<topic>`, `fix/<topic>` | Short lived work branches, merged into `main` by pull request. |
| `MOODLE_<xyz>_STABLE` | Created only when a Moodle release needs its own maintenance line. |
| `MOODLE_500_STABLE` | Maintenance line for Moodle 5.0 and 5.1. Changes land in `main` first and are cherry-picked there by pull request against that branch. Releases are tagged `v<release>+moodle50` with target `MOODLE_500_STABLE`. |

## Commit messages

We use [Conventional Commits](https://www.conventionalcommits.org/):
`feat(local): add map section`, `fix(theme): contrast of badges in dark mode`,
`docs: admin guide for forms`. Scopes: `theme`, `local`, `block`, `tiny`,
`ci`, `docs`. A breaking change gets `!` (`feat(local)!: ...`) and a
`BREAKING CHANGE:` footer.

## Versioning

Every component carries two numbers in `version.php`:

* `$plugin->release` follows [Semantic Versioning](https://semver.org/):
  MAJOR for breaking changes (removed settings, renamed regions, dropped
  Moodle versions), MINOR for new features, PATCH for fixes. Pre-releases use
  `-alpha.N`, `-beta.N` or `-rc.N`.
* `$plugin->version` is the Moodle build number `YYYYMMDDXX`. It must grow
  with every change that Moodle has to notice: database schema, capabilities,
  web services, caches, events, settings defaults, scheduled tasks, or any
  change to `db/`. Moodle runs `db/upgrade.php` steps for it.

All four components always share the same `release` and `version`, and
block_lyra depends on exactly that local_lyra version. `$plugin->maturity`
is `MATURITY_ALPHA`, `MATURITY_BETA`, `MATURITY_RC` or `MATURITY_STABLE` to
match the release suffix.

`scripts/check-versions.sh [tag]` verifies all of this and runs in the
release workflow.

## Continuous integration

GitHub Actions minutes are paid for this private repository, so CI is kept lean:

| Trigger | Matrix |
|---|---|
| Pull request | lean: every component on the newest Moodle of the branch, one PHP, PostgreSQL, Behat with Chrome (4 jobs) |
| Merge into `main` or `MOODLE_500_STABLE`, push of a branch | none, the pull request already tested that state |
| Release tag | none; publishing the release runs one short build job (ZIPs, checksums, version check) |
| "Run workflow" | full matrix of the chosen branch; run it once before each release |
| Pull request with the label `test:full` | full matrix, for changes to login, rights, stored data or `db/` |

Every run also checks for secrets (Gitleaks) and runs a static analysis (Semgrep): on a pull request the
checked out files and the changed lines, with the full matrix the whole history and all files. A finding is
fixed; a false alarm gets `nosemgrep: <rule>` with a short reason on the same line. The job `gate` fails when
any job of the run failed, so it is the one check to require for merging. `.pre-commit-config.yaml` runs the
secret scan before every commit (`pip install pre-commit && pre-commit install`).

Work is tested locally first (PHPUnit, the QA scripts in `tests/qa`, local test sites).
Pull requests are opened in batches, when a release is planned.

Changes that touch only Markdown or `docs/` start no run. Start a full run before merging
changes to `db/`, SQL or platform specific code.

## Browser checks

`tests/qa` holds accessibility (axe), keyboard and load checks that run against any Moodle site with Lyra. See `tests/qa/README.md`. Run them before a release on a test site with realistic content.

## Release process

1. Bump `release`, `version` and `maturity` in all four `version.php` files
   and the block_lyra dependency.
2. Add a section `## <release> (<date>)` at the top of `CHANGES.md`. List
   upgrade notes in `UPGRADING.md` when admins must act.
3. Run `scripts/check-versions.sh`, the test suites, the QA scripts and `scripts/cleanroom-audit.sh` locally,
   and regenerate the guide screenshots.
4. Open one pull request per branch, start the full matrix once ("Run workflow"), then merge.
5. Publish the release in the web interface: new tag `v<release>` on publish, target the branch
   (`main` or `MOODLE_500_STABLE`), pre-release for alpha, beta and rc. The release workflow
   checks the versions and attaches the ZIPs and `SHA256SUMS.txt`; empty notes are filled from
   `CHANGES.md`. Repository settings: `docs/GITHUB-SETTINGS.de.md`.

## <release> (<date>)` at the top of `CHANGES.md`. List
   upgrade notes in `UPGRADING.md` when admins must act.
3. Run `scripts/check-versions.sh`, the test suites and `scripts/cleanroom-audit.sh`.
4. Merge to `main`, then tag and push:
   `git tag -a v1.1.0 -m "Lyra 1.1.0"` and `git push origin v1.1.0`.
   Without command line access: GitHub, Releases, "Draft a new release",
   enter the new tag (`v1.1.0`), target `main`, paste the CHANGES.md section
   and publish. Tick "Set as a pre-release" for tags with a suffix.
5. The release workflow builds the ZIPs and publishes a GitHub release.
   Tags with a suffix (`v1.1.0-rc.1`) become pre-releases.

## Rules that every change follows

* Clean room: no code, assets, names or texts taken from other themes.
* GPL v3 or later, header `@copyright 2026 Learnteq UG (haftungsbeschränkt)`.
* Code and comments in English, admin documentation in German, strings in EN and DE.
* User guides have guided steps with screenshots. Every change to the interface updates the guides and
  regenerates the screenshots with `tests/qa/docs-screenshots.js`.
* Do not use the en dash character in texts, strings or docs.
* No core hacks: hooks and overrides only, each override listed in `COMPATIBILITY.md`.
* Every new feature can be enabled, configured and disabled.
* No external requests by default, no tracking, Privacy API for stored data.
* Budget: at most 40 KB extra CSS (gzip) and 30 KB extra JS.
