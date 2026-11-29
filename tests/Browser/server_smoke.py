#!/usr/bin/env python3
"""Read-only browser checks that navigate real server-rendered portfolio URLs."""
from __future__ import annotations

import argparse
import re
from urllib.parse import parse_qs, urlparse

from playwright.sync_api import sync_playwright


FILTERED_JOURNAL = '/cs/journal?q=Chronos&project=open-source&year=2024'


def assert_journal_filters(page, locale: str) -> None:
    page.locator('.lang-toggle').click()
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
    language_link = page.locator('.lang-toggle').get_attribute('href') or ''
    assert urlparse(language_link).fragment == 'node-router', language_link
    page.locator('.lang-toggle').click()
    page.wait_for_url(re.compile(r'/en/homelab#node-router$'))
    assert page.locator('[data-lab-node-id="router"]').get_attribute('aria-pressed') == 'true'


def assert_initial_playgrounds(page, base_url: str) -> None:
    page.goto(base_url + '/cs/projects/local-ai-hub#ai-context-playground')
    initial = page.locator('[data-context-lab]').evaluate("root => ({query: root.querySelector('[data-context-query]').textContent, result: root.querySelector('[data-context-result]').textContent, path: root.querySelector('.provenance-path').textContent, code: root.querySelector('[data-provenance-code]').textContent})")
    page.locator('[data-context-scenario="symbol-def"]').click()
    after = page.locator('[data-context-lab]').evaluate("root => ({query: root.querySelector('[data-context-query]').textContent, result: root.querySelector('[data-context-result]').textContent, path: root.querySelector('.provenance-path').textContent, code: root.querySelector('[data-provenance-code]').textContent})")
    assert after == initial, (initial, after)

    page.goto(base_url + '/cs/projects/scan2cad#mesh-to-cad-explorer')
    initial_cad = [value.strip() for value in page.locator('[data-cad-format], [data-cad-entities], [data-cad-accuracy], [data-cad-editability], [data-cad-desc]').all_text_contents()]
    page.locator('[data-cad-stage="raw-scan"]').click()
    after_cad = [value.strip() for value in page.locator('[data-cad-format], [data-cad-entities], [data-cad-accuracy], [data-cad-editability], [data-cad-desc]').all_text_contents()]
    assert after_cad == initial_cad, (initial_cad, after_cad)


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--base-url', required=True, help='Portfolio origin, for example https://adam-halfar.cz')
    args = parser.parse_args()
    base_url = args.base_url.rstrip('/')

    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(headless=True)
        page = browser.new_page()
        page.goto(base_url + FILTERED_JOURNAL)
        assert_journal_filters(page, 'en')
        assert_journal_filters(page, 'cs')
        assert_home_infrastructure_fragment(page, base_url)
        assert_initial_playgrounds(page, base_url)
        browser.close()

    pattern = re.compile(r'^entry-(?:[a-z0-9-]{6,64}|db-[1-9][0-9]{0,18})$')
    for entry_id in ('entry-db-1', 'entry-db-42', 'entry-db-99', 'entry-db-100', 'entry-a1b2c3'):
        assert pattern.fullmatch(entry_id), entry_id
    print('Server browser smoke: journal locale filters, Homelab fragment, Context/CAD initial state, RSS ids passed')


if __name__ == '__main__':
    main()
