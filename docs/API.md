# Public API v1

The API exposes the portfolio's reviewed project catalog and published engineering claims. It is read-only and requires no access token. Routes are defined in [`config/routes.php`](../config/routes.php); bodies are built by [`ApiController`](../src/Controller/ApiController.php).

## Endpoints

All listed endpoints accept `GET` and `HEAD`. `HEAD` returns the same status and headers without a body. No mutation routes or cross-origin sharing headers are registered for this API.

| URL | Result |
| --- | --- |
| `/api/v1/projects` | Catalog list, with Czech descriptions by default. |
| `/api/v1/projects?lang=en` | Catalog list with English descriptions. |
| `/api/v1/projects/{slug}?lang=cs` | One project; unknown slugs return HTTP 404. |
| `/api/v1/evidence` | All published engineering claims, including both language texts. |
| `/api/v1/evidence?project={slug}` | Published claims for one project; no matches return an empty list with HTTP 200. Malformed or array-valued filters return HTTP 400. Internal evidence is excluded. |

For project endpoints, `lang` must be the string `cs` or `en`; unsupported values, including array-shaped query input, return HTTP 400. The evidence endpoint does not localize its response or validate `lang`. An omitted `project` filter returns all published public projections. Empty, malformed and non-string filters return HTTP 400.

Examples against the development server:

```sh
curl -i 'http://localhost:8765/api/v1/projects?lang=en'
curl -I 'http://localhost:8765/api/v1/projects/local-ai-hub?lang=cs'
curl -i 'http://localhost:8765/api/v1/evidence?project=local-ai-hub'
```

## Project response

The list envelope contains `version: "1"`, `language`, `count` and `projects`. `count` is the size of the returned array, not a fixed catalog total. The detail envelope contains `version: "1"`, `language` and `project`.

Each project is serialized by [`PublicProjectView::toArray()`](../src/Domain/PublicProjectView.php):

| Field | Type and meaning |
| --- | --- |
| `slug` | String; stable catalog identifier. |
| `name` | String; project name. |
| `category` | String; stored category key/name, not translated by this DTO. |
| `status` | One of `active`, `beta`, `prototype`, `proposal`, `record`, `maintenance`, `archived`. |
| `featured` | Boolean. |
| `summary`, `problem`, `solution` | Strings in the selected language, including saved editorial overrides. |
| `stack` | Array of strings. |
| `features` | Array of strings; Czech features when provided and requested, otherwise the default list. |
| `year` | String. |
| `repository` | Validated public URL, or `null` for a private project or an unsafe/missing URL. |
| `demo` | `/{lang}/homelab` when the catalog's demo ID is `homelab`; otherwise `null`. |
| `latest_release`, `latest_release_date`, `release_url` | Nullable public stable release metadata; reviewed historical metadata when fresh imported data is unavailable. |
| `release_source` | `github-public-api`, `reviewed-snapshot` or `null`. |
| `release_checked_at` | Nullable UTC date-time of the completed release lookup. A fresh 404 has no release tag but retains this date. |

The `demo` field only identifies the network model. It does not enumerate every illustrative block in the project's HTML page. A private repository flag hides the repository URL, not the public case study.

The DTO does not serialize private flags, ORM entities, editor state, journal drafts or server configuration. It omits evidence records; consumers can query evidence separately. Release metadata is never emitted for private repositories.

## Evidence response

The evidence envelope contains `version: "1"`, `count` and `evidence`. The array contains [`EngineeringClaim::toArray()`](../src/Domain/EngineeringClaim.php) records from [`data/evidence.json`](../data/evidence.json):

| Claim field | Meaning |
| --- | --- |
| `schema_version` | Integer `1`. |
| `id`, `project_id` | Claim identifier and related project identifier. |
| `claim` | Object containing `cs` and `en` strings. |
| `evidence` | Supporting record array. |
| `publication` | Object containing `state`. Only published claims with public supporting records are returned. |

Each supporting record has `id`, `kind`, `visibility`, `verification_status`, nullable `revision`, `source_url`, `artifact_sha256`, `verified_at`, plus `method` and `limitations`. Optional `method_cs`, `method_en`, `limitations_cs` and `limitations_en` are emitted when present. Accepted values are defined in [`EngineeringEvidence`](../src/Domain/EngineeringEvidence.php).

Publication and verification are separate: a published claim can include an unverified supporting record or a stated limitation. `EvidenceRegistry` filters claim publication state and removes internal records, omitting claims that have no public supporting records. Verification status is preserved rather than misrepresented as approval. Review every remaining public field before publishing. The release-content receipt is a separate mechanism described in [CONTENT-APPROVAL.md](SECURITY.md#reviewing-public-content-for-a-release).

## Headers and conditional requests

Successful JSON responses have:

- `Content-Type: application/json; charset=UTF-8`.
- `Cache-Control: no-store`, because public descriptions and claims can be corrected or withdrawn.
- `ETag`, containing the SHA-256 hash of the serialized body in quotes.
- `Vary: Accept-Encoding`.

[`HttpConditionalResponder`](../src/Support/HttpConditionalResponder.php) accepts a matching strong or weak `If-None-Match` validator, a comma-separated list containing a match, or `*`. It also recognizes the current tag with Apache's `-gzip` suffix. A match returns HTTP 304 and an empty body. An editorial change that changes the returned bytes changes the ETag. `no-store` still applies; the validator is not permission to reuse a response from a shared cache.

Global security middleware applies the site's response headers. API reads need no admin session or CSRF cookie. Error responses use CakePHP's exception handling; check the HTTP status and content type rather than assume a JSON error envelope.

## Verification references

| Check | Coverage |
| --- | --- |
| [`tests/Unit/PublicProjectViewTest.php`](../tests/Unit/PublicProjectViewTest.php) | Field allowlist, repository redaction and language behavior. |
| [`tests/Unit/EngineeringEvidenceTest.php`](../tests/Unit/EngineeringEvidenceTest.php) | Evidence records and publication-state behavior. |
| [`tests/TestCase/Controller/ApiControllerTest.php`](../tests/TestCase/Controller/ApiControllerTest.php) | Project routing, language errors, unknown slugs, caching headers and absent write route. |
| [`scripts/http-smoke.py`](../scripts/http-smoke.py) | JSON, HEAD and conditional-request checks against a running CakePHP server. |
| [`tests/standalone.php`](../tests/standalone.php) | Domain/serializer checks without installed CakePHP dependencies. |

These are locations of checks, not a claim that they have passed on the current deployment. See [TESTING.md](TESTING.md) for environment and commands.
