#!/usr/bin/env python3
"""Read-only browser checks that navigate real server-rendered portfolio URLs."""
from __future__ import annotations

import argparse
import hashlib
import os
import re
from urllib.parse import parse_qs, urlparse

from playwright.sync_api import sync_playwright


FILTERED_JOURNAL = '/cs/journal?q=Chronos&project=open-source&year=2024'


def assert_journal_filters(page, locale: str) -> None:
    page.locator('.header-actions .lang-toggle').click()
    page.wait_for_url(re.compile(rf'/{locale}/journal\?'))
    query = parse_qs(urlparse(page.url).query)
    assert query == {'q': ['Chronos'], 'project': ['open-source'], 'year': ['2024']}, query
    count = page.locator('[data-journal-count]').inner_text()
    assert count.startswith('1 '), count


def assert_home_infrastructure_fragment(page, base_url: str) -> None:
    page.goto(base_url + '/cs/homelab#node-pi')
    page.locator('[data-lab-view="dependencies"]').click()
    page.locator('.inline-dep-btn').filter(has_text='MikroTik').click()
    assert urlparse(page.url).fragment == 'node-router', page.url
    language_link = page.locator('.header-actions .lang-toggle').get_attribute('href') or ''
    assert urlparse(language_link).fragment == 'node-router', language_link
    page.locator('.header-actions .lang-toggle').click()
    page.wait_for_url(re.compile(r'/en/homelab#node-router$'))
    assert page.locator('[data-lab-node-id="router"]').get_attribute('aria-pressed') == 'true'


def assert_initial_playgrounds(page, base_url: str) -> None:
    page.goto(base_url + '/cs/projects/local-ai-hub#ai-context-playground')
    initial = page.locator('[data-context-lab]').evaluate("root => ({query: root.querySelector('[data-context-query]').textContent, result: root.querySelector('[data-context-result]').textContent, path: root.querySelector('.provenance-path').textContent, code: root.querySelector('[data-provenance-code]').textContent})")
    page.locator('[data-context-scenario="multi-ref"]').click()
    labels_ok = page.locator('[data-context-results] pre[role="region"]').evaluate_all(
        "nodes => nodes.every(node => node.getAttribute('aria-label') === node.closest('article').querySelector('.provenance-path').textContent)"
    )
    assert labels_ok, 'dynamic code regions need the visible source path as an accessible name'
    page.locator('[data-context-scenario="symbol-def"]').click()
    labels_ok = page.locator('[data-context-results] pre[role="region"]').evaluate_all(
        "nodes => nodes.every(node => node.getAttribute('aria-label') === node.closest('article').querySelector('.provenance-path').textContent)"
    )
    assert labels_ok, 'source-path names must remain after returning to the first scenario'
    after = page.locator('[data-context-lab]').evaluate("root => ({query: root.querySelector('[data-context-query]').textContent, result: root.querySelector('[data-context-result]').textContent, path: root.querySelector('.provenance-path').textContent, code: root.querySelector('[data-provenance-code]').textContent})")
    assert after == initial, (initial, after)

    page.goto(base_url + '/cs/projects/scan2cad#mesh-to-cad-explorer')
    initial_cad = [value.strip() for value in page.locator('[data-cad-format], [data-cad-entities], [data-cad-accuracy], [data-cad-editability], [data-cad-desc]').all_text_contents()]
    page.locator('[data-cad-stage="raw-scan"]').click()
    after_cad = [value.strip() for value in page.locator('[data-cad-format], [data-cad-entities], [data-cad-accuracy], [data-cad-editability], [data-cad-desc]').all_text_contents()]
    assert after_cad == initial_cad, (initial_cad, after_cad)


def assert_rendered_assets(page) -> None:
    urls = page.locator('link[rel="stylesheet"], script[src]').evaluate_all(
        "items => items.map(item => item.href || item.src)"
    )
    assert urls, 'page rendered no CSS or JavaScript assets'
    for url in urls:
        response = page.request.get(url)
        assert response.status == 200, (url, response.status)
        kind = url.rsplit('.', 1)[-1].split('?', 1)[0]
        content_type = response.headers.get('content-type', '').lower()
        expected_type = 'text/css' if kind == 'css' else ('text/javascript', 'application/javascript')
        assert (content_type.startswith(expected_type) if isinstance(expected_type, str)
                else any(content_type.startswith(value) for value in expected_type)), (url, content_type)
        match = re.search(r'\.([0-9a-f]{12})\.' + re.escape(kind) + r'(?:\?|$)', url)
        assert match, f'asset URL lacks its content fingerprint: {url}'
        digest = hashlib.sha256(response.body()).hexdigest()
        assert digest.startswith(match.group(1)), (url, digest)


def assert_progressive_enhancement(browser, base_url: str) -> None:
    context = browser.new_context(java_script_enabled=False, viewport={'width': 390, 'height': 844})
    try:
        page = context.new_page()
        page.goto(base_url + FILTERED_JOURNAL)
        assert page.locator('[data-journal-count]').inner_text().startswith('1 ')
        assert page.locator('article').count() > 0
        page.goto(base_url + '/cs/projects')
        assert page.locator('h1').is_visible()
        assert page.locator('[data-js-filter-controls]:visible').count() == 0
        assert page.locator('a[href="/cs/projects/local-ai-hub"]:visible').count() > 0
    finally:
        context.close()


def assert_theme_preference(page, base_url: str) -> None:
    page.goto(base_url + '/en/')
    page.emulate_media(color_scheme='dark')
    page.locator('[data-theme-reset]').click()
    assert page.locator('html').get_attribute('data-theme') == 'dark'
    page.locator('.header-actions [data-theme-toggle]').click()
    assert page.locator('html').get_attribute('data-theme') == 'light'
    page.reload()
    assert page.locator('html').get_attribute('data-theme') == 'light'
    page.locator('[data-theme-reset]').click()
    assert page.locator('html').get_attribute('data-theme') == 'dark'
    page.emulate_media(color_scheme='light')
    page.wait_for_function("document.documentElement.dataset.theme === 'light'")


def assert_rejected_editor_save(page, base_url: str) -> None:
    # Explicitly opt into a local-only, invalid write. Never submit to hosting.
    origin = urlparse(base_url)
    password = os.environ.get('LAB_SMOKE_ADMIN_PASSWORD', '')
    if origin.scheme != 'http' or origin.hostname not in ('localhost', '127.0.0.1') or os.environ.get('APP_ENV') != 'testing' or len(password) < 20:
        raise RuntimeError('Editor browser smoke requires a local test server and ephemeral credentials')
    page.goto(base_url + '/admin')
    page.locator('input[name=password]').fill(password)
    page.locator('form[action="/admin/login"] button[type=submit]').click()
    page.wait_for_url(re.compile(r'/admin
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--base-url', required=True, help='Portfolio origin, for example https://adam-halfar.cz')
    parser.add_argument('--browser', choices=('chromium', 'firefox', 'webkit'), default='chromium')
    parser.add_argument('--check-editor-errors', action='store_true', help='Exercise rejected form submission on a disposable local test server')
    args = parser.parse_args()
    base_url = args.base_url.rstrip('/')

    with sync_playwright() as playwright:
        engine = {'chromium': playwright.chromium, 'firefox': playwright.firefox, 'webkit': playwright.webkit}[args.browser]
        browser = engine.launch(headless=True)
        page = browser.new_page(viewport={'width': 1365, 'height': 900})
        page_errors: list[str] = []
        page.on('pageerror', lambda error: page_errors.append(str(error)))
        response = page.goto(base_url + FILTERED_JOURNAL)
        assert response is not None and response.status == 200, (
            page.url, None if response is None else response.status
        )
        has_language_toggle = page.locator('.header-actions .lang-toggle').count() == 1
        assert has_language_toggle, (page.url, page.title(), page.locator('body').inner_text()[:400])
        assert_journal_filters(page, 'en')
        assert_journal_filters(page, 'cs')
        assert_home_infrastructure_fragment(page, base_url)
        assert_initial_playgrounds(page, base_url)
        assert_rendered_assets(page)
        assert_theme_preference(page, base_url)
        assert_progressive_enhancement(browser, base_url)
        if args.check_editor_errors:
            assert_rejected_editor_save(page, base_url)
        assert not page_errors, page_errors
        browser.close()

    pattern = re.compile(r'^entry-(?:[a-z0-9-]{6,64}|db-[1-9][0-9]{0,18})$')
    for entry_id in ('entry-db-1', 'entry-db-42', 'entry-db-99', 'entry-db-100', 'entry-a1b2c3'):
        assert pattern.fullmatch(entry_id), entry_id
    print(f'{args.browser} server browser smoke passed: assets, filters, Homelab, labs, theme, progressive enhancement, RSS ids' + (', rejected editor write' if args.check_editor_errors else ''))


if __name__ == '__main__':
    main()
))
    form = page.locator('form[action="/admin/project"]')
    field = form.locator('textarea[name=summary_en]')
    original = field.input_value()
    token = form.locator('input[name=revision_token]')
    original_token = token.input_value()
    field.fill('Temporary browser regression text; must never be published')
    # A missing revision is rejected before persistence.
    token.evaluate("(element) => { element.value = ''; }")
    with page.expect_response(lambda response: response.url.endswith('/admin/project') and response.request.method == 'POST') as pending:
        form.locator('button[type=submit]').click()
    assert pending.value.status == 422
    form.locator('[data-editor-error]').wait_for()
    assert field.input_value() == 'Temporary browser regression text; must never be published'
    assert page.url.endswith('/admin')
    token.evaluate('(element, value) => { element.value = value; }', original_token)
    field.fill(original)
    page.reload()
    assert page.locator('form[action="/admin/project"] textarea[name=summary_en]').input_value() == original
    page.locator('form[action="/admin/logout"] button[type=submit]').click()
    page.locator('input[name=password]').wait_for()


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--base-url', required=True, help='Portfolio origin, for example https://adam-halfar.cz')
    args = parser.parse_args()
    base_url = args.base_url.rstrip('/')

    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(headless=True)
        page = browser.new_page()
        response = page.goto(base_url + FILTERED_JOURNAL)
        assert response is not None and response.status == 200, (
            page.url, None if response is None else response.status
        )
        has_language_toggle = page.locator('.header-actions .lang-toggle').count() == 1
        assert has_language_toggle, (page.url, page.title(), page.locator('body').inner_text()[:400])
        assert_journal_filters(page, 'en')
        assert_journal_filters(page, 'cs')
        assert_home_infrastructure_fragment(page, base_url)
        assert_initial_playgrounds(page, base_url)
        assert_rendered_assets(page)
        browser.close()

    pattern = re.compile(r'^entry-(?:[a-z0-9-]{6,64}|db-[1-9][0-9]{0,18})$')
    for entry_id in ('entry-db-1', 'entry-db-42', 'entry-db-99', 'entry-db-100', 'entry-a1b2c3'):
        assert pattern.fullmatch(entry_id), entry_id
    print('Server browser smoke: rendered assets, journal locale filters, Homelab fragment, Context/CAD state, RSS ids passed')


if __name__ == '__main__':
    main()
