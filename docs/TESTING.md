# Optional checks

Harfusha is maintained by one owner for personal use. Tests, audits and GitHub Actions are optional tools for investigating a change; they are not required to build or upload the staging package.

Run only the check that helps with the change at hand. Useful entry points:

```sh
composer test
python scripts/audit-public.py
python scripts/audit-rendered.py
```

The PHP test suite may need local MySQL and development dependencies. Do not point it at the hosted database. A skipped check is simply unrun, not a failure or a passing result.

The manual GitHub workflow is optional. The staging package command is in [RELEASE.md](RELEASE.md); it installs locked production dependencies and checks that the ZIP can be read. It does not run this test suite.
