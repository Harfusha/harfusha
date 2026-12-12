"""Pure transport-mocked tests for the non-mutating site gate."""
from __future__ import annotations

import importlib.util
from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[2]
SPEC = importlib.util.spec_from_file_location('harfusha_site_smoke', ROOT / 'scripts/site-smoke.py')
assert SPEC is not None and SPEC.loader is not None
SITE = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(SITE)

COMMON = {
    'x-content-type-options': 'nosniff',
    'content-security-policy': "default-src 'self'; frame-ancestors 'none'",
    'strict-transport-security': 'max-age=31536000',
}
MUTABLE = {**COMMON, 'cache-control': 'no-store'}


def good_response(base: str, path: str):
    assert base == 'https://site.example.test'
    if path in SITE.SENSITIVE_PATHS:
        return 404, b'Not found', COMMON
    if path == '/healthz':
        return 200, b'ok', {**COMMON, 'cache-control': 'no-store'}
    if path == '/admin':
        return 200, b'Admin Login', {
            **COMMON, 'cache-control': 'no-store, private',
            'x-robots-tag': 'noindex, nofollow',
        }
    if path == '/sitemap.xml':
        return 200, b'<?xml version="1.0"?><urlset></urlset>', COMMON
    if path == '/api/v1/projects?lang=en':
        return 200, b'{"projects":[{"slug":"local-ai-hub"}],"count":1}', {
            **MUTABLE, 'content-type': 'application/json', 'etag': '"etag"',
        }
    if path in ('/cs/journal', '/en/journal'):
        return 200, b'<article id="entry-sample123">Workshop note</article>', MUTABLE
    if path in ('/cs/journal/entry-sample123', '/en/journal/entry-sample123'):
        return 200, b'<article id="entry-sample123">Workshop note</article>', MUTABLE
    if path in ('/cs/feed.xml', '/en/feed.xml'):
        lang = path.split('/')[1]
        link = f'https://site.example.test/{lang}/journal/entry-sample123'
        xml = ('<rss><channel><item><link>' + link + '</link>'
               '<guid isPermaLink="true">' + link + '</guid></item></channel></rss>')
        return 200, xml.encode(), MUTABLE
    if path in ('/cs/', '/en/'):
        return 200, b'Harfusha', MUTABLE
    if path in ('/cs/projects', '/en/projects'):
        return 200, b'Local AI Hub', MUTABLE
    raise AssertionError('Unexpected request ' + path)


class SiteSmokeTests(unittest.TestCase):
    def test_only_plain_https_origins_are_allowed(self) -> None:
        for url in ('http://site.example.test', 'https://user:secret@site.example.test',
                    'https://site.example.test/admin', 'https://site.example.test/?token=x',
                    'https://site.example.test:99999'):
            with self.subTest(url=url), self.assertRaises(ValueError):
                SITE.validate_origin(url)
        self.assertEqual('https://site.example.test', SITE.validate_origin('https://site.example.test/'))

    def test_non_mutating_checks_pass_with_appropriate_responses(self) -> None:
        self.assertEqual([], SITE.verify('https://site.example.test', good_response))

    def test_live_rss_links_must_target_visible_same_origin_entries(self) -> None:
        def broken(base: str, path: str):
            if path == '/cs/feed.xml':
                return (200, b'<rss><channel><item><link>https://evil.example/feed</link>'
                        b'<guid isPermaLink="true">https://evil.example/feed</guid>'
                        b'</item></channel></rss>', COMMON)
            if path == '/en/journal/entry-sample123':
                return 200, b'<article id="entry-unrelated">Workshop</article>', COMMON
            return good_response(base, path)

        failures = SITE.verify('https://site.example.test', broken)
        self.assertTrue(any('same-origin' in message for message in failures))
        self.assertTrue(any('article page' in message for message in failures))

    def test_short_database_entry_ids_are_valid_rss_permalinks(self) -> None:
        def short_database_entry(base: str, path: str):
            if path == '/cs/feed.xml':
                link = base + '/cs/journal/entry-db-1'
                xml = ('<rss><channel><item><link>' + link + '</link>'
                       '<guid isPermaLink="true">' + link + '</guid></item></channel></rss>')
                return 200, xml.encode(), MUTABLE
            if path == '/cs/journal/entry-db-1':
                return 200, b'<article id="entry-db-1">Workshop</article>', MUTABLE
            return good_response(base, path)

        self.assertEqual([], SITE.verify('https://site.example.test', short_database_entry))

    def test_incorrect_document_root_exposes_application_files(self) -> None:
        def exposed(base: str, path: str):
            if path == '/config/app.php':
                return 200, b'<?php private config', COMMON
            return good_response(base, path)

        self.assertTrue(any('/config/app.php' in message
                            for message in SITE.verify('https://site.example.test', exposed)))

    def test_exposed_private_file_is_a_hard_failure(self) -> None:
        def exposed(base: str, path: str):
            if path == '/.env':
                return 200, b'should-never-be-public', COMMON
            return good_response(base, path)

        self.assertTrue(any('/.env' in error for error in SITE.verify('https://site.example.test', exposed)))

    def test_mutable_public_cache_headers_are_required(self) -> None:
        def cached(base: str, path: str):
            code, body, headers = good_response(base, path)
            if path in ('/en/', '/cs/feed.xml', '/api/v1/projects?lang=en'):
                return code, body, {**headers, 'cache-control': 'public, max-age=120'}
            return code, body, headers

        failures = SITE.verify('https://site.example.test', cached)
        self.assertTrue(any('/en/' in error and 'cached' in error for error in failures))
        self.assertTrue(any('/cs/feed.xml' in error and 'cached' in error for error in failures))
        self.assertTrue(any('/api/v1/projects' in error and 'cached' in error for error in failures))

    def test_missing_security_headers_and_api_shape_are_detected(self) -> None:
        def invalid(base: str, path: str):
            status, body, headers = good_response(base, path)
            if path == '/api/v1/projects?lang=en':
                return status, b'{"projects":[],"count":1}', {**headers, 'strict-transport-security': ''}
            return status, body, headers

        failures = SITE.verify('https://site.example.test', invalid)
        self.assertTrue(any('HSTS' in error for error in failures))
        self.assertTrue(any('project catalog' in error for error in failures))


if __name__ == '__main__':
    unittest.main()
