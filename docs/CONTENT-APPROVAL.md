# Reviewing public content for a release

The production builder requires a recorded review of the exact public snapshot. Some case studies describe private projects; their text, diagrams and screenshots still become public when deployed. Schema/privacy checks help find mistakes but cannot make that editorial decision.

## What the receipt covers

[`scripts/review-public-content.py`](../scripts/review-public-content.py) hashes these nine JSON datasets:

`connections`, `contributions`, `decisions`, `evidence`, `flows`, `journal`, `maker`, `projects` and `topology` under `data/`.

It also hashes every file under `templates/`, `webroot/assets/`, `docs/screenshots/`, `src/Controller/`, `src/Domain/`, `src/Service/` and `src/Support/` when those directories exist, together with the public manifest, robots directives and route configuration. This binds source-derived public copy, projections and rendering rules, not just JSON and templates. Unexpected added/missing data files, symlinked data/assets, and hidden files in the reviewed asset/template trees are rejected. The receipt does not cover every PHP source file, private environment setting or server configuration; those have their own code and deployment checks.

## Review and approve

From the source checkout:

```sh
python3 scripts/review-public-content.py --review
```

This lists the hashes and private-derived case studies. Inspect the actual text, links, images, embedded examples and topology for accuracy, publication intent and rights to use the material. After the review, the human reviewer can run:

```sh
python3 scripts/review-public-content.py --approve --reviewer 'Your reviewer label'
```

The terminal prompt requires the exact phrase `APPROVE PUBLIC CONTENT`. For the manual GitHub Actions release workflow, the same phrase must be supplied in its `public_content_approval` input. The script accepts noninteractive approval only from that `workflow_dispatch` event; ordinary push/PR CI does not approve content.

Approval writes `.lab-content-approval.json`, with reviewer, UTC review time and per-file SHA-256 hashes. It is private, gitignored and excluded from both archive variants. This is an audit record rather than a digital signature: someone with full write access to the build environment could fabricate it. The release receipt is the integrity control; individual published claims do not contain decorative approval hashes. Public projections omit internal evidence, and claims with no public or redacted evidence are not displayed. Never commit actual confidential material to this public repository.

Check the saved receipt with:

```sh
python3 scripts/review-public-content.py --verify
```

Changes to any covered file, including a new or removed covered asset, invalidate the receipt. `build-release.py` verifies it after the initial application/privacy/Python checks and again after the client gates, before staging the archive. The builder never creates approval itself.

Local development, documentation editing and ordinary test runs do not require a production content receipt. A manually approved Actions run produces an archive; it does not upload that archive to the website or configure a deployment schedule. The packaging-only `build-candidate.py` helper does not enforce this gate and must not be mistaken for the approved release path.
