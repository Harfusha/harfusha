# Authentication throttling

`POST /admin/login` reserves an attempt **before** checking the submitted password. A successful password check clears that counter before creating the admin session; a failed clear returns 503. Invalid credentials consume an attempt. Throttling or storage failure returns HTTP 429 with `Retry-After: 900`.

Source owners: [`LoginLimiter`](../src/Security/LoginLimiter.php), [`AdminController::login()`](../src/Controller/AdminController.php) and [`TrustedProxy`](../src/Security/TrustedProxy.php).

## Storage and limits

| Property | Current behavior |
| --- | --- |
| Window | At most five attempts per resolved client identity in a rolling 900-second window; success clears that identity |
| Directory | `tmp/auth/`; `tmp/auth-test/` when `APP_ENV=testing` |
| Stable files | Up to 32 `login-<n>.json` data shards and 32 separate `login-<n>.lock` files |
| Shard capacity | Up to 512 active identity digests and 256 KiB of JSON per shard |
| Identity | HMAC-SHA-256 using `SECURITY_SALT` when constructed by the controller; the class also supports unkeyed SHA-256 when no key is supplied |
| Permissions | Private directory/files; on POSIX, 0700 for the directory and 0600 for persistent files |

The persistent data bound is 8 MiB across 32 shards, excluding lock files and temporary-write overhead. A temporary `login-<n>.tmp.<random>` file is created while replacing a shard.

An exclusive lock covers reading, validation, pruning expired attempts, reserving/resetting the identity and writing. Writes go to a new private temporary file, are flushed, then renamed over the data file. Locking a separate stable file keeps concurrent writers serialized across that rename.

Missing data files represent initial empty state. Existing empty/corrupt files, invalid timestamp data, excessive size/identity counts, symlinks, unsafe permissions and I/O failures deny the attempt. The limiter does not evict active lockouts to free space: a full shard also denies unrelated new identities assigned to it.

These identifiers remain pseudonymous security state, not anonymous data. Keep them private. Rotating the HMAC key changes address digests and therefore the identity used for an existing counter.

## Reverse proxies

By default, `TrustedProxy` uses the direct transport peer and ignores `X-Forwarded-For`. Set `TRUSTED_PROXY_IPS` only for the exact IP addresses of proxies operated as part of the deployment. It is a comma-separated IP allowlist, with no CIDR or hostname support.

For a trusted direct peer, the resolver walks `X-Forwarded-For` from right to left, skips trusted proxy addresses and returns the first valid untrusted address. A malformed processed entry falls back to the direct peer. The same trust policy controls `X-Forwarded-Proto` for HTTPS handling. If the edge is not configured, users behind it may share one counter; accepting arbitrary forwarded headers would let callers choose their own counter.

## Maintenance

Keep both the JSON data and their `.lock` files intact while workers are active. Removing lock files during traffic can let processes lock different inodes. A normal failed write removes its temporary file; a process crash can leave an orphan. Inspect and remove orphan temporary files only after the relevant workers have stopped.

Older installations may contain `auth-<64-hex-digest>.json` files from the retired per-address layout. Current code does not read them. After old workers have stopped, they can be removed as a one-time cleanup without deleting current `login-*` files. Do not clear the active auth directory merely to dismiss a 429 response.

## Verification

[`tests/Unit/LoginLimiterTest.php`](../tests/Unit/LoginLimiterTest.php) and [`tests/standalone.php`](../tests/standalone.php) cover isolation, expiration, reset, malformed/corrupt storage, clock rollback and capacity limits. The standalone checks also use `pcntl_fork`, when available, to verify that 16 simultaneous attempts for one identity produce exactly five accepted reservations. Controller/security tests cover the HTTP boundary separately.

These are the available checks, not a claim that they ran for every revision. Follow [testing](TESTING.md) and record the revision/environment when reporting a result.
