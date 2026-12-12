# Security basics

Harfusha is a personal-use app. Keep the few safeguards that protect its login, private configuration and hosted files; routine development does not require security reviews, approval receipts or release checklists.

## Public content

Everything rendered by the site is public, including project descriptions, journal entries, evidence and screenshots. `publication.state` controls dynamic claims; `PublicContentValidator` checks their shape and bounds, not whether Adam wants them published. Keep credentials, private source links, personal records and internal network details out of public data. There is no separate content-approval receipt.

## Hosting and database

Keep `.env`, salts, passwords, private keys, logs and writable runtime directories outside the public document root and Git. Set `DEBUG=false` and use HTTPS. The app supports MySQL TCP with CA and hostname verification, or an explicit local Unix socket when PHP and MySQL share a trusted host. The current host has no MySQL CA and uses its local socket; do not silently switch to unverified TCP.

## Login and edits

The admin password is stored as a password hash in private configuration. Sessions use secure, HTTP-only cookies on HTTPS and expire after inactivity or the absolute session limit. Login attempts are throttled. Admin edits accept plain text, escape it on output and write a compact audit record with the change metadata; the audit is not a signed immutable log.

## Public GitHub data

`GithubSyncService` uses GitHub's public API without an access token. It validates complete results before replacing the cached snapshot. Imported data may remain visible until the next successful refresh or configured expiry; this is not live revocation.

## Optional diagnostics

The source includes privacy and security checks, but they are optional troubleshooting tools. They do not gate the normal release package. See [deployment](DEPLOYMENT.md), [operations](OPERATIONS.md) and [optional checks](TESTING.md).
