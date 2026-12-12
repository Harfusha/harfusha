#!/usr/bin/env python3
"""Read-only browser checks that navigate real server-rendered portfolio URLs."""
from __future__ import annotations

import argparse
import hashlib
import os
import re
from urllib.parse import parse_qs, urlencode, urlparse

from playwright.sync_api import expect, sync_playwright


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
        for locale in ('cs', 'en'):
            page.goto(f'{base_url}/{locale}/journal')
            viewport_width, page_width = page.evaluate(
                '() => [window.innerWidth, document.documentElement.scrollWidth]'
            )
            assert page_width <= viewport_width, (locale, viewport_width, page_width)
            first_ids = page.locator('[data-journal-entry]').evaluate_all('nodes => nodes.map(node => node.id)')
            assert len(first_ids) == 20, (locale, len(first_ids))
            assert all(first_ids) and len(set(first_ids)) == 20, (locale, first_ids)
            page.locator('.journal-pagination a[href*="page=2"]').click()
            page.wait_for_url(re.compile(rf'/{locale}/journal\?page=2$'))
            second_ids = page.locator('[data-journal-entry]').evaluate_all('nodes => nodes.map(node => node.id)')
            assert len(second_ids) == 20, (locale, len(second_ids))
            assert all(second_ids) and len(set(second_ids)) == 20, (locale, second_ids)
            assert set(first_ids).isdisjoint(second_ids), locale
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
    expect(page.locator('html')).to_have_attribute('data-theme', 'light')


def assert_error_theme_preference(browser, base_url: str) -> None:
    for saved_theme, system_theme in (('dark', 'light'), ('light', 'dark')):
        context = browser.new_context(color_scheme=system_theme)
        context.add_init_script(f"localStorage.setItem('theme', '{saved_theme}')")
        page = context.new_page()
        response = page.goto(base_url + '/en/not-a-real-page')
        assert response is not None and response.status == 404
        expect(page.locator('html')).to_have_attribute('data-theme', saved_theme)
        expected_color = 'rgb(9, 10, 15)' if saved_theme == 'dark' else 'rgb(244, 240, 230)'
        expect(page.locator('body')).to_have_css('background-color', expected_color)
        context.close()

    for system_theme, expected_color in (('dark', 'rgb(9, 10, 15)'), ('light', 'rgb(248, 250, 252)')):
        context = browser.new_context(java_script_enabled=False, color_scheme=system_theme)
        page = context.new_page()
        response = page.goto(base_url + '/en/not-a-real-page')
        assert response is not None and response.status == 404
        assert page.locator('html').get_attribute('data-theme') is None
        expect(page.locator('body')).to_have_css('background-color', expected_color)
        context.close()


def assert_admin_theme(page, base_url: str) -> None:
    page.goto(base_url + '/admin')
    toggle = page.locator('[data-theme-toggle]')
    reset = page.locator('[data-theme-reset]')
    expect(toggle).to_have_count(1)
    page.emulate_media(color_scheme='light')
    expect(page.locator('html')).to_have_attribute('data-theme', 'light')
    toggle.click()
    expect(page.locator('html')).to_have_attribute('data-theme', 'dark')
    expect(reset).to_be_visible()
    page.emulate_media(color_scheme='dark')
    reset.click()
    expect(page.locator('html')).to_have_attribute('data-theme', 'dark')
    expect(page.locator('.admin-login-card')).to_have_css('background-color', 'rgb(17, 34, 43)')
    expect(page.locator('.admin-login input[type=password]')).to_have_css('background-color', 'rgb(16, 33, 43)')
    toggle.click()
    expect(page.locator('html')).to_have_attribute('data-theme', 'light')
    expect(page.locator('.admin-login-card')).to_have_css('background-color', 'rgb(255, 255, 255)')
    expect(page.locator('.admin-login input[type=password]')).to_have_css('background-color', 'rgb(255, 255, 255)')
    page.reload()
    expect(page.locator('html')).to_have_attribute('data-theme', 'light')
    expect(page.locator('.admin-login-card')).to_have_css('background-color', 'rgb(255, 255, 255)')
    page.goto(base_url + '/admin?error=1')
    expect(page.get_by_text('Sign in failed. Check the password and try again.')).to_have_attribute('role', 'alert')


def assert_admin_project_picker(page) -> None:
    picker = page.locator('form.admin-project-picker')
    hidden = picker.locator('input[type=hidden]')
    for viewport in ({'width': 1365, 'height': 900}, {'width': 390, 'height': 844}):
        page.set_viewport_size(viewport)
        expect(picker).to_have_css('flex-direction', 'row')
        expect(hidden).to_have_count(2)
        for index in range(2):
            expect(hidden.nth(index)).to_have_css('display', 'none')
        label = picker.locator('label').bounding_box()
        assert label is not None and label['height'] < 100, label
    page.set_viewport_size({'width': 1365, 'height': 900})


def assert_rejected_editor_save(page, base_url: str) -> None:
    # Explicitly opt into a local-only, invalid write. Never submit to hosting.
    origin = urlparse(base_url)
    password = os.environ.get('LAB_SMOKE_ADMIN_PASSWORD', '')
    if origin.scheme != 'http' or origin.hostname not in ('localhost', '127.0.0.1') or os.environ.get('APP_ENV') != 'testing' or len(password) < 20:
        raise RuntimeError('Editor browser smoke requires a local test server and ephemeral credentials')

    page.goto(base_url + '/admin')
    page.locator('input[name=password]').fill(password)
    page.locator('form[action="/admin/login"] button[type=submit]').click()
    page.wait_for_url(re.compile(r'/admin(?:\?.*)?$'))
    assert_admin_project_picker(page)
    expect(page.locator('.admin-panel').first).to_have_css('background-color', 'rgb(255, 255, 255)')
    expect(page.locator('.admin-panel input').first).to_have_css('background-color', 'rgb(255, 255, 255)')
    form = page.locator('form[action="/admin/project"][data-dirty-guard]')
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

    search = 'editor-save-search-preserved'
    page.goto(base_url + '/admin?' + urlencode({
        'project': 'local-ai-hub', 'journal_page': '2', 'journal_search': search,
    }))
    page.evaluate("window.fetch = async () => ({status: 303, type: 'basic'});")
    filtered_form = page.locator('form[action="/admin/project"][data-dirty-guard]')
    filtered_form.locator('textarea[name=summary_en]').fill(original + ' temporary browser check')
    filtered_form.locator('button[type=submit].btn-primary').click()
    page.wait_for_url(re.compile(r'/admin\?.*saved=1'))
    query = parse_qs(urlparse(page.url).query)
    assert query.get('journal_search') == [search], query
    assert query.get('journal_page') == ['2'], query
    assert query.get('saved') == ['1'], query

    editor_form = page.locator('form[action="/admin/project"][data-dirty-guard]')
    editor_field = editor_form.locator('textarea[name=summary_en]')
    editor_field.fill('Unsaved editor text must survive a rejected reset')
    page.evaluate("window.fetch = async () => ({status: 409, type: 'basic'});")
    reset_form = page.locator('form[action="/admin/project"]:has(input[name="operation"][value="reset"])')
    reset_checkbox = reset_form.locator('input[name=confirm_reset]')
    reset_label = reset_form.locator('.admin-reset-confirmation')
    expect(reset_checkbox).to_have_css('width', '16px')
    expect(reset_checkbox).to_have_css('height', '16px')
    expect(reset_label).to_have_css('flex-direction', 'row')
    expect(reset_label).to_have_css('align-items', 'center')
    reset_label.click()
    expect(reset_checkbox).to_be_checked()
    reset_form.locator('button[type=submit]').click()
    reset_form.locator('[data-editor-error]').wait_for()
    assert 'changed since you opened it' in reset_form.locator('[data-editor-error]').inner_text()
    assert editor_field.input_value() == 'Unsaved editor text must survive a rejected reset'
    page.locator('form[action="/admin/logout"] button[type=submit]').click()
    page.locator('input[name=password]').wait_for()


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--base-url', required=True, help='Portfolio origin, for example https://adam-halfar.cz')
    parser.add_argument('--browser', choices=('chromium', 'firefox', 'webkit'), default='chromium')
    parser.add_argument('--check-editor-errors', action='store_true', help='Exercise rejected editor saves on a disposable local test server')
    args = parser.parse_args()
    base_url = args.base_url.rstrip('/')

    with sync_playwright() as playwright:
        engine = {'chromium': playwright.chromium, 'firefox': playwright.firefox, 'webkit': playwright.webkit}[args.browser]
        browser = engine.launch(headless=True)
        try:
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
            assert_error_theme_preference(browser, base_url)
            assert_admin_theme(page, base_url)
            assert_progressive_enhancement(browser, base_url)
            if args.check_editor_errors:
                assert_rejected_editor_save(page, base_url)
            assert not page_errors, page_errors
        finally:
            browser.close()

    pattern = re.compile(r'^entry-(?:[a-z0-9-]{6,64}|db-[1-9][0-9]{0,18})$')
    for entry_id in ('entry-db-1', 'entry-db-42', 'entry-db-99', 'entry-db-100', 'entry-a1b2c3'):
        assert pattern.fullmatch(entry_id), entry_id
    print(f'{args.browser} server browser smoke passed: assets, filters, Homelab, labs, theme, progressive enhancement, RSS ids' + (', rejected editor save and search preservation' if args.check_editor_errors else ''))


if __name__ == '__main__':
    main()
