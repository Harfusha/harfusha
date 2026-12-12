# Building a staging release

Harfusha has one hosted target: Adam's staging site. There is no separate production host. Build the runnable package from the current `master` checkout:

```sh
python scripts/build-release.py --output ../harfusha-release.zip
```

The builder uses the committed `composer.lock` and installs production Composer dependencies (`--no-dev`) into the package. Building this package does not require the test suite, exact-content approval, or a database backup. Tests and backup-restore checks remain available when Adam asks for them; skipped checks are not passing results.

The ZIP is a generated output outside the source tree. Do not commit it. The package excludes private environment files and credentials. Configure the staging host separately; see [deployment](DEPLOYMENT.md).

Upload and extract the package through the host's existing file-manager/FTP interface. No host CLI is available. If useful, run the optional read-only HTTPS/PHP-FPM smoke described in [deployment](DEPLOYMENT.md). A package build does not itself upload or deploy anything.

Release history and actual results belong in [`RELEASE-NOTES.md`](../RELEASE-NOTES.md). Record only steps actually performed; no approval receipt, archive hash, CI result, backup or rollback record is a prerequisite for the normal staging release.
