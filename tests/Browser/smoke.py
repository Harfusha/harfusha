#!/usr/bin/env python3
"""Chromium checks for the current offline-rendered portfolio UI.

This checks responsive rendering and browser interactions without pretending to
verify CakePHP routing, database state or production telemetry.
"""
from __future__ import annotations

import argparse
import base64
import json
import mimetypes
import re
import subprocess
import sys
from pathlib import Path
from urllib.parse import urlparse

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / 'scripts'))
from preview_assets import script_contents, stylesheet_contents
from preview_pages import preview_root, require_preview_pages
HTML = preview_root(ROOT)
EVIDENCE = json.loads((ROOT / 'data/evidence.json').read_text(encoding='utf-8'))
SCRIPTS = re.compile(r'<script\b[^>]+src="[^"]+"[^>]*></script>', re.IGNORECASE)
STYLES = re.compile(r'<link\b[^>]+rel="stylesheet"[^>]*>', re.IGNORECASE)
SOURCES = re.compile(r'<source\b[^>]*>', re.IGNORECASE)
IMAGE_SRC = re.compile(r'(?P<prefix>\bsrc=")/assets/(?P<path>[^"]+)"', re.IGNORECASE)


def inline_local_images(markup: str) -> str:
    markup = SOURCES.sub('', markup)

    def inline(match: re.Match[str]) -> str:
        asset = ROOT / 'webroot' / 'assets' / match.group('path')
        if not asset.is_file():
            return match.group(0)
        mime = mimetypes.guess_type(asset.name)[0] or 'application/octet-stream'
        encoded = base64.b64encode(asset.read_bytes()).decode('ascii')
        return f'{match.group("prefix")}data:{mime};base64,{encoded}"'

    return IMAGE_SRC.sub(inline, markup)


def journal_detail_meta_checks(browser) -> int:
    entry_ids = (
        'entry-437f60d3afdfd6c822dd',
        'entry-harfusha-admin-db-read-failure-20261203',
        'entry-harfusha-journal-diacritic-search-20261202',
        'entry-mutaui-v940-20261128',
    )
    checked = 0
    for width, height in ((320, 780), (390, 844)):
        for locale in ('cs', 'en'):
            for entry_id in entry_ids:
                site = f'{locale}/journal/{entry_id}'
                markup = (HTML / site / 'index.html').read_text(encoding='utf-8')
                css = '\n'.join(stylesheet_contents(ROOT, markup)).replace('../fonts/', '/assets/fonts/')
                raw = inline_local_images(STYLES.sub('', SCRIPTS.sub('', markup)))
                for theme in ('light', 'dark'):
                    page = browser.new_page(viewport={'width': width, 'height': height}, device_scale_factor=1)
                    font_assets = set()

                    def serve_preview(route, request, body=raw, fonts=font_assets):
                        asset_path = urlparse(request.url).path.lstrip('/')
                        asset = ROOT / 'webroot' / asset_path
                        if asset.is_file():
                            if asset_path.startswith('assets/fonts/'):
                                fonts.add(asset_path)
                            route.fulfill(path=str(asset))
                        else:
                            route.fulfill(status=200, content_type='text/html; charset=utf-8', body=body)

                    page.route('http://portfolio.test/**', serve_preview)
                    page.goto(f'http://portfolio.test/{site}', wait_until='domcontentloaded')
                    page.add_style_tag(content=css)
                    page.locator('html').evaluate('(node, value) => { node.dataset.theme = value; }', theme)
                    page.evaluate('document.fonts.ready')
                    metrics = page.locator('.detail-kicker').evaluate("""node => {
                        const time = node.querySelector('time');
                        const range = document.createRange();
                        range.selectNodeContents(time);
                        const rects = [...range.getClientRects()];
                        return {
                            wrap: getComputedStyle(node).flexWrap,
                            dateRects: rects.length,
                            scrollWidth: node.scrollWidth,
                            clientWidth: node.clientWidth,
                            pageWidth: document.documentElement.scrollWidth,
                            viewportWidth: innerWidth,
                        };
                    }""")
                    assert 'assets/fonts/inter-latin.woff2' in font_assets, (width, site, theme, 'local Latin font was not served', font_assets)
                    assert page.evaluate("document.fonts.check('16px Inter')"), (width, site, theme, 'local Inter font did not load')
                    if locale == 'cs':
                        assert 'assets/fonts/inter-latin-ext.woff2' in font_assets, (width, site, theme, 'local Latin-ext font was not served', font_assets)
                    assert metrics['wrap'] == 'wrap', (width, site, theme, 'metadata items must wrap', metrics)
                    assert metrics['dateRects'] == 1, (width, site, theme, 'date must stay on one line', metrics)
                    assert metrics['scrollWidth'] <= metrics['clientWidth'] + 1, (width, site, theme, 'metadata overflow', metrics)
                    assert metrics['pageWidth'] <= metrics['viewportWidth'], (width, site, theme, 'page horizontal overflow', metrics)
                    page.close()
                    checked += 1
    return checked


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--screenshots', action='store_true')
    parser.add_argument('--screenshot-dir', default=str(ROOT / 'tmp' / 'browser-qa'))
    parser.add_argument('--chromium', default=None)
    args = parser.parse_args()
    try:
        from playwright.sync_api import sync_playwright
    except ImportError as exc:
        raise SystemExit('Playwright is required: pip install playwright && python -m playwright install chromium') from exc

    subprocess.run(['php', 'scripts/render-public-preview.php'], cwd=ROOT, check=True)
    try:
        pages = require_preview_pages(HTML)
    except RuntimeError as exc:
        raise SystemExit(str(exc)) from exc
    all_sites = ['cs', 'en'] + [page.parent.relative_to(HTML).as_posix() for page in pages]
    core_sites = ['cs/', 'en/', 'cs/connections', 'en/connections', 'cs/homelab', 'en/homelab',
                  'cs/projects', 'cs/maker', 'cs/open-source', 'en/open-source',
                  'cs/decisions', 'en/decisions', 'cs/projects/local-ai-hub']
    screenshots = Path(args.screenshot_dir)
    if args.screenshots:
        screenshots.mkdir(parents=True, exist_ok=True)

    checked = 0
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(headless=True, executable_path=args.chromium,
                                             args=['--no-sandbox', '--disable-dev-shm-usage'])
        try:
            for width, height in ((320, 780), (390, 844), (768, 1024), (1365, 900)):
                sites = all_sites if width in (390, 1365) else core_sites
                for site in sites:
                    path = HTML / site / 'index.html'
                    markup = path.read_text(encoding='utf-8')
                    stylesheet_urls = [
                        re.search(r'\bhref="([^"]+)"', tag).group(1)
                        for tag in STYLES.findall(markup)
                    ]
                    is_project_detail = re.fullmatch(r'(?:cs|en)/projects/[^/]+', site) is not None
                    evidence_stylesheets = [url for url in stylesheet_urls if '/project-evidence.' in url]
                    assert len(evidence_stylesheets) == int(is_project_detail), (site, 'project evidence CSS should load only on case-study pages')
                    is_journal_page = re.fullmatch(r'(?:cs|en)/journal(?:/[^/]+)?', site) is not None
                    journal_stylesheets = [url for url in stylesheet_urls if '/journal.' in url]
                    assert len(journal_stylesheets) == int(is_journal_page), (site, 'journal CSS should load only on journal pages')
                    if is_journal_page:
                        assert re.search(r'/journal\.[a-f0-9]{12}\.css$', journal_stylesheets[0]), (site, 'journal CSS must use its content fingerprint')
                        assert stylesheet_urls.index(journal_stylesheets[0]) > next(
                            index for index, url in enumerate(stylesheet_urls) if '/portfolio.' in url
                        ), (site, 'journal CSS must follow portfolio CSS')
                    if is_project_detail:
                        assert stylesheet_urls.index(evidence_stylesheets[0]) > next(
                            index for index, url in enumerate(stylesheet_urls) if '/portfolio.' in url
                        ), (site, 'project evidence CSS must follow shared portfolio CSS')
                    font_preloads = re.findall(r'<link\b[^>]*rel="preload"[^>]*>', markup, re.IGNORECASE)
                    latin_preloads = [tag for tag in font_preloads if '/assets/fonts/inter-latin.woff2' in tag]
                    latin_ext_preloads = [tag for tag in font_preloads if '/assets/fonts/inter-latin-ext.woff2' in tag]
                    assert len(latin_preloads) == 1, (site, 'expected one Latin font preload')
                    assert bool(latin_ext_preloads) == site.startswith('cs'), (site, 'Latin-ext preload should be Czech-only')
                    assert len(latin_ext_preloads) <= 1, (site, 'expected at most one Latin-ext preload')
                    for tag in latin_preloads + latin_ext_preloads:
                        assert 'as="font"' in tag and 'type="font/woff2"' in tag and re.search(r'\bcrossorigin(?:\s|=|>)', tag, re.IGNORECASE), (site, 'font preload must use the CSS font request mode')
                    scripts = script_contents(ROOT, markup)
                    css = '\n'.join(stylesheet_contents(ROOT, markup))
                    raw = inline_local_images(STYLES.sub('', SCRIPTS.sub('', markup)))
                    page = browser.new_page(viewport={'width': width, 'height': height}, device_scale_factor=1)
                    errors: list[str] = []
                    page.on('pageerror', lambda error: errors.append(str(error)))
                    page.route('http://portfolio.test/**', lambda route: route.fulfill(
                        status=200, content_type='text/html; charset=utf-8', body=raw))
                    page.goto(f'http://portfolio.test/{site}', wait_until='domcontentloaded')
                    page.add_style_tag(content=css)
                    for script in scripts:
                        page.add_script_tag(content=script)
                    images = page.locator('img')
                    images.evaluate_all('items => items.forEach(image => image.loading = "eager")')
                    assert images.evaluate_all('items => items.every(image => image.complete && image.naturalWidth > 0)'), (site, 'an image did not load')
                    if site.endswith(('/projects/mutaui', '/projects/woodbound')):
                        originals = page.locator('figure .snapshot-link')
                        assert originals.count() == (2 if site.endswith('/mutaui') else 1), site
                        for original in originals.all():
                            href = original.get_attribute('href') or ''
                            assert re.fullmatch(r'/assets/img/[a-z0-9-]+\.png', href) and (ROOT / 'webroot' / href.lstrip('/')).is_file(), (site, href)
                            width_px = original.locator('img').get_attribute('width')
                            assert width_px and width_px in original.locator('.snapshot-action').text_content(), (site, href, 'size must be visible')
                    assert page.locator('h1').count() == 1, (width, site, 'expected one H1')
                    if site in ('cs/journal', 'en/journal'):
                        timeline = page.locator('.journal-layout .journal-timeline')
                        assert timeline.count() == 1 and timeline.evaluate("node => getComputedStyle(node).display") == 'grid', (width, site, 'journal archive timeline should remain a grid')
                        project_filter_name = 'Filtrovat podle projektu' if site.startswith('cs/') else 'Filter by project'
                        assert page.get_by_role('combobox', name=project_filter_name).count() == 1, (width, site, 'journal project filter should have an accessible name')
                    if re.fullmatch(r'(?:cs|en)/journal/[^/]+', site):
                        article = page.locator('.journal-single-body > .timeline-item')
                        assert article.count() == 1, (width, site, 'expected one journal article')
                        copy_link_name = 'Kopírovat odkaz na zápisek' if site.startswith('cs/') else 'Copy link to entry'
                        assert page.get_by_role('button', name=copy_link_name).count() == 1, (width, site, 'journal permalink control should have an accessible name')
                        text_width = page.locator('.journal-single-body > .timeline-item > p').evaluate('node => node.getBoundingClientRect().width')
                        min_text_width = width * (.7 if width <= 640 else .4)
                        assert text_width >= min_text_width, (width, site, 'journal article text is too narrow', text_width, min_text_width)
                    if site.startswith('en/'):
                        text = page.locator('body').inner_text()
                        assert not re.search(r'[áčďéěíňóřšťúůýžÁČĎÉĚÍŇÓŘŠŤÚŮÝŽ]', text), (site, 'Czech text leaked into the English page')
                    if site in ('cs/about', 'en/about'):
                        about_copy = page.locator('.about-grid').inner_text()
                        assert 'CakePHP' in about_copy and '#18957' in about_copy and 'MutaUI' in about_copy and 'PHPStan' in about_copy, (site, 'about page should use concrete project examples', about_copy)
                    if site in ('cs/decisions', 'en/decisions'):
                        decision_copy = page.locator('main').text_content() or ''
                        expected = ('Přístup a kompromisy', 'STAV PROJEKTU', 'PODKLADY') if site.startswith('cs/') else ('Approach and trade-offs', 'CURRENT STATUS', 'SOURCES')
                        assert all(phrase in decision_copy for phrase in expected), (site, 'decision page uses public-facing project language', decision_copy)
                        for card in page.locator('.decision-card').all():
                            choice = card.locator('.decision-quick-choice').evaluate("node => [...node.childNodes].filter(child => child.nodeType === Node.TEXT_NODE).map(child => child.textContent).join('').trim()")
                            assert choice and choice not in card.locator('.decision-detail').text_content(), (site, 'selected approach repeated in expanded details')
                    contribution_cards = page.locator('.featured-contribution-card')
                    if contribution_cards.count():
                        spacing = contribution_cards.evaluate_all("items => items.map(card => ({minHeight: getComputedStyle(card).minHeight, justifyContent: getComputedStyle(card).justifyContent, codeMarginTop: card.querySelector('.code-block') ? getComputedStyle(card.querySelector('.code-block')).marginTop : null}))")
                        assert all(item['minHeight'] != '785px' and item['justifyContent'] != 'space-between' and item['codeMarginTop'] != 'auto' for item in spacing), (site, 'contribution cards stretch short content apart', spacing)
                    if site in ('cs', 'en'):
                        assert page.locator('.portfolio-home-hero img').count() == 0, (site, 'stale technical hero image remains')
                        activity = page.locator('.portfolio-activity')
                        selected_work = page.locator('#selected-work')
                        assert activity.evaluate('(node, next) => Boolean(node.compareDocumentPosition(next) & Node.DOCUMENT_POSITION_FOLLOWING)', selected_work.element_handle()), (site, 'upstream contributions must precede project cards')
                        locale = site.rstrip('/')
                        trail_routes = ['/homelab#network-model', '/projects/scan2cad#mesh-to-cad-explorer', '/decisions#mutaui-native']
                        contribution_routes = ['/open-source#cakephp-18957', '/open-source#cakephp-17827', '/open-source#debugkit-1022']
                        for selector, routes in (('.portfolio-trails a', trail_routes), ('.portfolio-activity .featured-contribution-card h3 a', contribution_routes)):
                            expected = [f'/{locale}{route}' for route in routes]
                            actual = page.locator(selector).evaluate_all("links => links.map(link => link.getAttribute('href'))")
                            assert actual == expected, (site, selector, actual)
                            for href in actual:
                                route, anchor = href.lstrip('/').split('#')
                                assert f'id="{anchor}"' in (HTML / route / 'index.html').read_text(encoding='utf-8'), (site, 'missing promised destination', href)
                        assert activity.locator('.featured-contribution-card a[href^="https://github.com/"]').count() == 3, (site, 'public merged PR links must remain directly available')
                        assert page.locator('.desktop-nav a').count() == 3, (site, 'primary navigation should contain three destinations')
                        assert page.locator('.contact-link').get_attribute('href') == 'mailto:portfolio@adam-halfar.cz'
                        notes = page.locator('.journal-preview').inner_text()
                        project_note = 'Project rules live alongside the code' if site == 'en' else 'Pravidla projektu přímo vedle kódu'
                        assert 'MutaUI' in notes and 'TableLocator' in notes and project_note in notes, (site, 'homepage does not feature the selected engineering notes', notes)
                        assert 'portfolio evidence' not in notes.lower(), (site, 'homepage still promotes an audit note as an engineering lesson')
                        if width >= 1365:
                            heading_before = page.locator('#workbench-title').evaluate("node => { const style = getComputedStyle(node); return [style.fontFamily, style.fontWeight, style.maxWidth, style.lineHeight]; }")
                            page.locator('.header-actions [data-theme-toggle]').click()
                            heading_after = page.locator('#workbench-title').evaluate("node => { const style = getComputedStyle(node); return [style.fontFamily, style.fontWeight, style.maxWidth, style.lineHeight]; }")
                            assert heading_after == heading_before, (site, 'home title typography changes with color theme', heading_before, heading_after)
                        if width == 1365:
                            figure = page.locator('.showcase-desktop')
                            image = figure.locator('img')
                            copy = page.locator('.showcase-copy').first
                            image_box, figure_box, copy_box = image.bounding_box(), figure.bounding_box(), copy.bounding_box()
                            assert image_box and figure_box and copy_box
                            image_bottom = image_box['y'] + image_box['height']
                            assert image_bottom <= figure_box['y'] + figure_box['height'] + 1 and image_bottom <= copy_box['y'] + 1, (site, 'MutaUI image overlaps card copy', image_box, figure_box, copy_box)
                        if width == 390:
                            menu = page.locator('details.mobile-menu')
                            summary = menu.locator('summary')
                            summary_label = 'Otevřít navigační nabídku' if site == 'cs' or site.startswith('cs/') else 'Open navigation menu'
                            assert summary.get_attribute('aria-label') == summary_label, (site, summary_label, summary.get_attribute('aria-label'))
                            hit_target = summary.bounding_box()
                            assert hit_target and hit_target['width'] >= 44 and hit_target['height'] >= 44, (site, 'mobile menu trigger is below 44px', hit_target)
                            summary.focus()
                            page.keyboard.press('Enter')
                            assert menu.get_attribute('open') is not None
                            assert summary.get_attribute('aria-label') == summary_label
                            mobile_github = menu.get_by_role('link', name='Profil na GitHubu' if site == 'cs' or site.startswith('cs/') else 'GitHub profile', exact=True)
                            assert mobile_github.is_visible()
                            assert mobile_github.get_attribute('href') == 'https://github.com/Harfusha'
                            assert mobile_github.get_attribute('target') == '_blank'
                            assert 'noopener' in (mobile_github.get_attribute('rel') or '').split()
                            page.keyboard.press('Escape')
                            assert menu.get_attribute('open') is None
                            assert summary.get_attribute('aria-label') == summary_label
                            assert page.evaluate('document.activeElement === document.querySelector("details.mobile-menu summary")')
                            summary.click()
                            menu.locator('.lang-toggle').focus()
                            assert menu.get_attribute('open') is not None, (site, 'internal menu focus should keep navigation open')
                            page.keyboard.press('Tab')
                            assert menu.get_attribute('open') is None, (site, 'mobile menu must close when keyboard focus leaves')
                            assert page.evaluate('document.activeElement !== document.body && !document.querySelector("details.mobile-menu").contains(document.activeElement)')
                            summary.click()
                            page.set_viewport_size({'width': 1000, 'height': height})
                            page.wait_for_function('document.querySelector("details.mobile-menu").open === false')
                            page.wait_for_function('document.activeElement.matches(".desktop-nav a")')
                            assert menu.get_attribute('open') is None
                            assert page.evaluate('document.activeElement.matches(".desktop-nav a")')
                            page.set_viewport_size({'width': width, 'height': height})
                            if site == 'cs/':
                                summary.click()
                                mobile_theme = menu.locator('[data-theme-toggle]')
                                mobile_language = menu.locator('.lang-toggle')
                                assert mobile_theme.is_visible() and mobile_language.is_visible()
                                theme = page.locator('html').get_attribute('data-theme')
                                mobile_theme.click()
                                expected_pressed = 'false' if theme == 'light' else 'true'
                                assert page.locator('[data-theme-toggle]').evaluate_all(
                                    "(items, expected) => items.every(item => item.getAttribute('aria-pressed') === expected)",
                                    expected_pressed,
                                )
                                assert mobile_language.get_attribute('href').startswith('/en/')
                    dimensions = page.evaluate('({width: innerWidth, scroll: document.documentElement.scrollWidth})')
                    assert dimensions['scroll'] <= dimensions['width'], (width, site, 'horizontal overflow', dimensions)
                    assert page.locator('img:not([alt])').count() == 0, (width, site, 'image without alt text')
                    assert '/playground' not in raw, (site, 'retired demo link remains')

                    if site.endswith('/connections'):
                        cards = page.locator('[data-map-project]')
                        assert cards.count() == 10, (site, 'expected ten project records')
                        assert {card.get_attribute('data-theme') for card in cards.all()} == {'operate', 'candidate', 'coordinate'}
                        detail = page.locator('.project-map-reason').first
                        detail.locator('summary').click()
                        assert detail.locator('.project-map-problem').is_visible()
                        assert detail.locator('.project-map-solution').is_visible()
                        page.locator('[data-map-search]').fill('tiskov')
                        assert page.locator('[data-map-project]:visible').count() == 1
                        query = 'materialovych Tiskov' if site.startswith('cs/') else 'printing Tiskov'
                        page.locator('[data-map-search]').fill(query)
                        assert page.locator('[data-map-project]:visible').count() == 1, (site, 'search terms in any order')
                        assert page.locator('#map-project-tiskov').is_visible()
                        page.locator('[data-map-search]').fill('')

                    if site.startswith(('cs/projects/', 'en/projects/')):
                        assert page.locator('.case-evidence').count() == 1, (site, 'missing evidence and limits')
                        assert page.locator('.case-followup').count() == 0, (site, 'obsolete generic follow-up remains')
                        evidence_record = page.locator('.evidence-record').first
                        assert evidence_record.evaluate("node => getComputedStyle(node).paddingTop") == '20px', (site, 'project evidence CSS should style ledger records')
                        page.locator('.case-evidence-details > summary').click()
                        slug = site.rsplit('/', 1)[-1]
                        for claim in (row for row in EVIDENCE if row['project_id'] == slug):
                            records = page.locator(f'.evidence-record[data-claim-id="{claim["id"]}"] .evidence-item')
                            assert records.count() == len(claim['evidence']), (site, claim['id'])
                            for index, item in enumerate(claim['evidence']):
                                row_text = records.nth(index).inner_text()
                                method = item.get('method_cs' if site.startswith('cs/') else 'method_en')
                                method = method or item['method']
                                limitations = item.get('limitations_cs' if site.startswith('cs/') else 'limitations_en')
                                limitations = limitations or item['limitations']
                                assert method in row_text, (site, item['id'], method)
                                assert all(limit in row_text for limit in limitations), (site, item['id'], limitations)

                    if site.endswith('/projects/harfusha-lab'):
                        if site.startswith('cs/'):
                            evidence_text = page.locator('.case-evidence').inner_text()
                            assert 'INTEGRATION_TEST' not in evidence_text
                            assert 'No immutable analysis receipt' not in evidence_text
                            assert 'Veřejné stránky portfolio jsou vykreslené v CakePHP 5' in evidence_text
                        labels = page.locator('[data-lifecycle-tab] .tab-slug').all_text_contents()
                        expected_labels = (['Successful request', 'Unknown address', 'Invalid CSRF', 'Unavailable data']
                                           if site.startswith('en/') else
                                           ['Úspěšný požadavek', 'Neznámá adresa', 'Neplatný CSRF', 'Nedostupná data'])
                        assert labels == expected_labels, (site, 'request scenarios are ambiguous or not localized', labels)
                        for button, code in zip(page.locator('[data-lifecycle-tab]').all(), ('200', '404', '403', '503')):
                            button.click()
                            assert page.locator('[data-lifecycle-panel]:visible .status-code').inner_text() == code

                        expected_actor = 'Client B:' if site.startswith('en/') else 'Klient B:'
                        page.locator('[data-concurrency-step-next]').click()
                        actual_actor = page.locator('[data-concurrency-panel]:visible [data-action-text] strong').inner_text().strip()
                        assert actual_actor == expected_actor, (site, expected_actor, actual_actor)
                        buttons = page.locator('[data-concurrency-tab]')
                        buttons.first.focus()
                        buttons.first.press('Tab')
                        assert page.evaluate('document.activeElement.dataset.concurrencyTab') == 'optimistic-locking'
                        buttons.nth(1).press('Shift+Tab')
                        assert page.evaluate('document.activeElement.dataset.concurrencyTab') == 'lost-update'
                        buttons.nth(1).press('Enter')
                        assert buttons.nth(1).get_attribute('aria-pressed') == 'true'
                        buttons.nth(2).press('Space')
                        assert buttons.nth(2).get_attribute('aria-pressed') == 'true'
                        page.locator('[data-concurrency-step-next]').click()
                        page.locator('[data-concurrency-reset]').click()
                        assert page.locator('[data-concurrency-panel="atomic-increment"] [data-current-step-num]').text_content() == '1'
                        assert not page.locator('[data-concurrency-panel="lost-update"]').is_visible()

                    if site.endswith('/projects/discord-bot'):
                        deployment_copy = page.locator('.project-case').inner_text()
                        expected = 'Ansible configuration defines' if site.startswith('en/') else 'Konfigurace Ansible definuje'
                        assert expected in deployment_copy, (site, 'Discord deployment copy must describe configuration, not imply verified runtime', deployment_copy)

                    if site.endswith('/projects/local-ai-hub'):
                        initial = page.locator('[data-context-lab]').evaluate("root => ({query: root.querySelector('[data-context-query]').textContent, result: root.querySelector('[data-context-result]').textContent, path: root.querySelector('.provenance-path').textContent, code: root.querySelector('[data-provenance-code]').textContent})")
                        page.locator('[data-context-scenario="symbol-def"]').click()
                        after_first = page.locator('[data-context-lab]').evaluate("root => ({query: root.querySelector('[data-context-query]').textContent, result: root.querySelector('[data-context-result]').textContent, path: root.querySelector('.provenance-path').textContent, code: root.querySelector('[data-provenance-code]').textContent})")
                        assert after_first == initial, (site, 'initial Context state differs from selecting its active scenario')
                        assert after_first['path'].endswith('LoginLimiter.php:6-12'), (site, 'Context fixture source range is stale', after_first['path'])
                        page.locator('[data-context-scenario="multi-ref"]').click()
                        labels_ok = page.locator('[data-context-results] pre[role="region"]').evaluate_all(
                            "nodes => nodes.every(node => node.getAttribute('aria-label') === node.closest('article').querySelector('.provenance-path').textContent)"
                        )
                        assert labels_ok, (site, 'dynamic code regions need source-path labels')
                        assert 'RateLimitMiddleware.php' in page.locator('[data-context-results]').inner_text()
                        assert 'LoginLimiterTest.php' in page.locator('[data-context-results]').inner_text()
                        assert page.locator('[data-context-result]').inner_text() == ('3 related locations' if site.startswith('en/') else '3 související místa')
                        page.locator('[data-context-scenario="ambiguous"]').click()
                        assert page.locator('[data-context-result]').inner_text() == ('No matches' if site.startswith('en/') else 'Žádná shoda')
                        assert 'RequestBudget' not in page.locator('[data-context-results]').inner_text()
                        assert page.locator('[data-context-results] .provenance-path').count() == 0
                        page.locator('[data-context-scenario="symbol-def"]').click()
                        labels_ok = page.locator('[data-context-results] pre[role="region"]').evaluate_all(
                            "nodes => nodes.every(node => node.getAttribute('aria-label') === node.closest('article').querySelector('.provenance-path').textContent)"
                        )
                        assert labels_ok, (site, 'source-path names must remain after returning to the first scenario')

                    if site.endswith('/projects/scan2cad'):
                        initial = [text.strip() for text in page.locator('[data-cad-format], [data-cad-entities], [data-cad-accuracy], [data-cad-editability], [data-cad-desc]').all_text_contents()]
                        page.locator('[data-cad-stage="raw-scan"]').click()
                        after_raw = [text.strip() for text in page.locator('[data-cad-format], [data-cad-entities], [data-cad-accuracy], [data-cad-editability], [data-cad-desc]').all_text_contents()]
                        assert after_raw == initial, (site, 'initial CAD state differs from selecting raw scan', initial, after_raw)
                        page.locator('[data-cad-stage="segmented"]').click()
                        expected = 'Segmented Mesh (RANSAC)' if site.startswith('en/') else 'Segmentovaná síť (RANSAC)'
                        assert page.locator('[data-cad-format]').inner_text() == expected
                        assert page.locator('[data-cad-accuracy]').inner_text() == ('Not measured' if site.startswith('en/') else 'Neměřeno')
                        page.locator('[data-cad-stage="analytical-cad"]').click()
                        expected = 'Conceptual illustration' if site.startswith('en/') else 'Koncepční ilustrace'
                        assert page.locator('[data-cad-editability]').inner_text() == expected

                    if site.endswith('/open-source'):
                        metadata_widths = page.locator('.fc-meta').evaluate_all(
                            'elements => elements.map(element => [element.clientWidth, element.scrollWidth])'
                        )
                        assert all(scroll <= client + 1 for client, scroll in metadata_widths), (
                            site, width, 'contribution metadata overflow', metadata_widths
                        )
                        debugkit_link = page.locator('a[href*="cakephp/debug_kit/blob/"]')
                        assert 'acfbc05db2b5ec3540f6a90d28452dd368754bb7' in debugkit_link.get_attribute('href')
                        assert 'Chronos 2.x' in page.locator('body').inner_text()
                        assert 'Chronos 3.x' not in page.locator('body').inner_text()
                        padding = page.locator('[data-type-safety-lab]').evaluate("element => parseFloat(getComputedStyle(element).paddingLeft)")
                        assert padding >= 16, (site, width, 'Type Safety panel lacks inner spacing', padding)
                        page.locator('[data-ts-tab="after"]').click()
                        assert page.locator('[data-ts-panel="after"]').is_visible()
                        copy = page.locator('[data-ts-panel="after"]').inner_text()
                        expected = 'class-string'
                        assert expected in copy.lower(), (site, 'type safety explanation did not switch')

                    if site.endswith('/homelab'):
                        nodes = page.locator('[data-lab-node-id]')
                        assert nodes.count() == 7
                        assert page.locator('.lab-topology-edges line').count() == 6
                        if width >= 1365:
                            unavailable = 'Unavailable' if site.startswith('en/') else 'Nedostupné'
                            available = 'Available' if site.startswith('en/') else 'Dostupné'
                            page.locator('[data-lab-view="dependencies"]').click()
                            page.locator('[data-lab-node-id="pi"]').click()
                            page.locator('.inline-dep-btn').filter(has_text='MikroTik').click()
                            assert page.url.endswith('#node-router'), (site, 'dependency selection did not update the URL fragment', page.url)
                            desktop_language = page.locator('.header-actions .lang-toggle')
                            assert desktop_language.get_attribute('href').endswith('#node-router'), (site, 'language switch does not follow the selected node', desktop_language.get_attribute('href'))
                            assert page.locator('[data-lab-node-id="router"]').get_attribute('aria-pressed') == 'true'
                            page.locator('[data-lab-node-id="nas"]').click()
                            nas_label = 'QNAP NAS' if site.startswith('en/') else 'NAS QNAP'
                            assert page.locator('[data-lab-name]').inner_text() == nas_label
                            page.locator('[data-failure-mode]').check()
                            page.locator('[data-lab-node-id="nas"]').click()
                            assert unavailable in page.locator('[data-lab-node-id="nas"]').inner_text()
                            page.locator('[data-lab-reset]').click()
                            assert available in page.locator('[data-lab-node-id="nas"]').inner_text()
                            assert desktop_language.get_attribute('href').endswith(page.evaluate('location.hash')), (site, 'language switch has a stale fragment after reset', desktop_language.get_attribute('href'), page.evaluate('location.hash'))
                            page.locator('[data-lab-view="flows"]').click()
                            page.locator('[data-flow-select]').select_option('media')
                            page.locator('[data-lab-scenario="media"]').first.click()
                            expected_failure = f'Path interrupted: {nas_label}' if site.startswith('en/') else f'Cesta přerušena: {nas_label}'
                            assert expected_failure in page.locator('[data-flow-result]').inner_text()
                        if width <= 390:
                            boxes = [node.bounding_box() for node in nodes.all()]
                            for i, left in enumerate(boxes):
                                for right in boxes[i + 1:]:
                                    if left and right:
                                        overlaps = (min(left['x'] + left['width'], right['x'] + right['width']) > max(left['x'], right['x'])
                                                    and min(left['y'] + left['height'], right['y'] + right['height']) > max(left['y'], right['y']))
                                        assert not overlaps, (width, site, 'overlapping map nodes')

                    if args.screenshots and site == 'cs' and width == 1365:
                        page.screenshot(path=str(screenshots / 'home-desktop.png'))
                    if args.screenshots and site == 'cs' and width == 390:
                        page.screenshot(path=str(screenshots / 'home-mobile.png'))
                    if args.screenshots and width == 1365 and site == 'cs/homelab':
                        page.locator('.site-header').evaluate("element => element.style.display = 'none'")
                        page.locator('.lab-shell').screenshot(path=str(screenshots / 'homelab-map.png'))
                    assert not errors, (width, site, errors)
                    checked += 1
                    page.close()
            for locale, slug in [('cs', 'local-ai-hub'), ('cs', 'mutaui')]:
                site = f'{locale}/projects/{slug}'
                path = HTML / site / 'index.html'
                markup = path.read_text(encoding='utf-8')
                css = '\n'.join(stylesheet_contents(ROOT, markup))
                raw = inline_local_images(STYLES.sub('', SCRIPTS.sub('', markup)))
                for theme in ('light', 'dark'):
                    page = browser.new_page(viewport={'width': 1707, 'height': 817}, device_scale_factor=1)
                    page.route('http://portfolio.test/**', lambda route, request, body=raw: route.fulfill(
                        status=200, content_type='text/html; charset=utf-8', body=body))
                    page.goto(f'http://portfolio.test/{site}', wait_until='domcontentloaded')
                    page.add_style_tag(content=css)
                    page.locator('html').evaluate('(node, value) => { node.dataset.theme = value; }', theme)
                    hero = page.locator('.project-detail-hero')
                    heading = hero.locator('h1').bounding_box()
                    summary = hero.locator('.case-intro > p').first.bounding_box()
                    action = hero.locator('.detail-links a').first.bounding_box()
                    overview = page.locator('.project-case').bounding_box()
                    sidebar = page.locator('.case-sidebar').bounding_box()
                    hero_box = hero.bounding_box()
                    assert all((heading, summary, action, overview, sidebar, hero_box)), (site, theme, 'missing project detail region')
                    for box in (heading, summary, action):
                        assert box['x'] >= 0 and box['x'] + box['width'] <= 1707
                        assert box['y'] >= 0 and box['y'] + box['height'] <= 817, (site, theme, box)
                    assert overview['y'] >= hero_box['y'] + hero_box['height']
                    assert sidebar['x'] + sidebar['width'] <= 1707 and sidebar['y'] >= overview['y']
                    page.close()
                    checked += 1
            checked += journal_detail_meta_checks(browser)
        finally:
            browser.close()
    print(f'Portfolio browser smoke passed: {checked} page/viewport checks, project filters and network interactions.')


if __name__ == '__main__':
    main()
