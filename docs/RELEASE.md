# Build a production release

The hosted target is [adam-halfar.cz](https://adam-halfar.cz/). Build a ZIP from `master`:

```sh
python scripts/build-release.py --output ../harfusha-release.zip
```

The command installs production dependencies from `composer.lock` and packages the app files selected by an allowlist. It excludes private configuration and development files. It does not run application tests or require CI, content approval, a hash manifest, backup or rollback copy.

Upload and extract the ZIP through the existing FTPS route. Keep the host's private `.env`; the package does not contain it. The ZIP is generated output outside Git. See [deployment](DEPLOYMENT.md) for the host setup.

Release results and external project evidence belong in [release notes](../RELEASE-NOTES.md). Record only a useful result or limitation; no approval packet or checklist is needed.
