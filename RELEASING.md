# Releasing

This repository is a copy of a private repository at Astrada. Releases are made there and arrive
here as one pull request per version, titled `chore(release): X.Y.Z`:

1. The release pull request must pass the four required checks, `build (8.1)` to `build (8.4)`
   (`.github/workflows/build.yml`).
2. Squash merge it. `.github/workflows/release.yml` then tests main again, tags the commit
   `vX.Y.Z` and makes the GitHub release from the `CHANGELOG.md` entry.
3. Packagist reads the new tag through this repository's webhook (below):
   `composer require astrada/astrada` gets the version a minute or so later. Nothing is uploaded
   from this repository.

Versions before 1.0.0 follow the 0.x rule of semantic versioning: a minor version (0.1 to 0.2) can
include breaking changes, listed in `CHANGELOG.md`.

## Packagist setup (once, by an Astrada maintainer)

Packagist lists the package from this repository's tags. It needs the repository once, and a
webhook here that tells it about each push. This repository is public, so Packagist needs no GitHub
connection, and no publish job or token is stored here.

1. Sign in to [packagist.org](https://packagist.org) with Astrada's standalone Packagist account
   (made with **Sign up** and an email address, not with GitHub; its login is kept in Astrada's
   password manager).
2. Wait until the first release pull request is merged, so that `main` has `composer.json`.
3. Open [packagist.org/packages/submit](https://packagist.org/packages/submit), enter
   `https://github.com/FidelLimited/astrada-php`, choose **Check**, then **Submit**. The package
   name comes from `composer.json`: `astrada/astrada`.
4. In this repository (`FidelLimited/astrada-php` only), open **Settings, Webhooks, Add webhook**:
   - Payload URL: `https://packagist.org/api/github?username=<the Packagist username>`
   - Content type: `application/json`
   - Secret: the Packagist account's API token (Packagist **Profile, Show API Token**)
   - Which events: **Just the push event**

   Save it, then check that its **Recent Deliveries** show a green ping.
5. On the package page, add a second maintainer, so that the package does not depend on one login.
6. Check that the release appears: the package page lists the version of the newest `vX.Y.Z` tag.
   If a tag is missing, **Update** on the package page reads the repository again.
