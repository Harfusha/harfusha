<?php
declare(strict_types=1);

namespace App\Domain;

/**
 * Prepared, bilingual HTTP examples; none describes this application's runtime.
 *
 * @phpstan-type LocalizedText array{cs:string,en:string}
 * @phpstan-type RequestStep array{title:array{cs:string,en:string},detail:array{cs:string,en:string},layer:array{cs:string,en:string},outcome:array{cs:string,en:string}}
 */
final class RequestLifecycleLab
{
    /** @return list<array{id:string,is_illustrative:bool,title:LocalizedText,description:LocalizedText,method:string,url:string,status:int,status_text:LocalizedText,headers:array<string,string>,pipeline:list<RequestStep>}> */
    public static function scenarios(): array
    {
        return [
            [
                'id' => 'public-project-get',
                'is_illustrative' => true,
                'title' => ['cs' => 'Úspěšná stránka', 'en' => 'Successful page'],
                'description' => ['cs' => 'Příklad požadavku GET, pro který aplikace najde stránku a vrátí HTML.', 'en' => 'An example GET request where the application finds a page and returns HTML.'],
                'method' => 'GET',
                'url' => '/pages/example',
                'status' => 200,
                'status_text' => ['cs' => 'V pořádku', 'en' => 'OK'],
                'headers' => ['Content-Type' => 'text/html; charset=UTF-8'],
                'pipeline' => [
                    self::step('Požadavek', 'Request', 'Prohlížeč odešle požadavek na příkladovou stránku.', 'The browser requests an example page.', 'Webový server', 'Web server', 'Server požadavek přijme.', 'The server receives the request.'),
                    self::step('Směrování', 'Routing', 'Aplikace najde odpovídající cestu.', 'The application finds a matching route.', 'Vyhledání cesty', 'Route matching', 'Požadavek předá obsluze stránky.', 'The request is passed to a page handler.'),
                    self::step('Odpověď', 'Response', 'Obsluha připraví obsah stránky.', 'The handler prepares page content.', 'Vykreslení HTML', 'HTML rendering', 'Server vrátí HTML se stavem 200.', 'The server returns HTML with status 200.'),
                ],
            ],
            [
                'id' => 'invalid-lang-slug-404',
                'is_illustrative' => true,
                'title' => ['cs' => 'Neznámá adresa', 'en' => 'Unknown address'],
                'description' => ['cs' => 'Příklad požadavku na cestu, kterou aplikace nezná.', 'en' => 'An example request for a path the application does not recognize.'],
                'method' => 'GET',
                'url' => '/pages/missing',
                'status' => 404,
                'status_text' => ['cs' => 'Nenalezeno', 'en' => 'Not Found'],
                'headers' => ['Content-Type' => 'text/html; charset=UTF-8'],
                'pipeline' => [
                    self::step('Požadavek', 'Request', 'Prohlížeč požádá o neznámou cestu.', 'The browser requests an unknown path.', 'Webový server', 'Web server', 'Server požadavek přijme.', 'The server receives the request.'),
                    self::step('Směrování', 'Routing', 'Aplikace nenajde odpovídající cestu.', 'The application finds no matching route.', 'Vyhledání cesty', 'Route matching', 'Zpracování stránky nepokračuje.', 'Page handling does not continue.'),
                    self::step('Odpověď', 'Response', 'Aplikace připraví stránku nenalezené adresy.', 'The application prepares a not-found page.', 'Stránka chyby', 'Error page', 'Server vrátí stav 404.', 'The server returns status 404.'),
                ],
            ],
            [
                'id' => 'admin-csrf-violation-403',
                'is_illustrative' => true,
                'title' => ['cs' => 'Neplatný CSRF token', 'en' => 'Invalid CSRF token'],
                'description' => ['cs' => 'Příklad odeslaného formuláře, jehož token neprojde kontrolou.', 'en' => 'An example form submission whose token does not pass validation.'],
                'method' => 'POST',
                'url' => '/forms/example',
                'status' => 403,
                'status_text' => ['cs' => 'Zakázáno', 'en' => 'Forbidden'],
                'headers' => ['Content-Type' => 'text/html; charset=UTF-8'],
                'pipeline' => [
                    self::step('Požadavek', 'Request', 'Prohlížeč odešle formulář.', 'The browser submits a form.', 'Příjem formuláře', 'Form submission', 'Server převezme data požadavku.', 'The server receives the request data.'),
                    self::step('Kontrola tokenu', 'Token check', 'Ochranná kontrola token odmítne.', 'The security check rejects the token.', 'Ověření požadavku', 'Request validation', 'Změna dat se neprovede.', 'The data change is not performed.'),
                    self::step('Odpověď', 'Response', 'Aplikace připraví odpověď o zamítnutí.', 'The application prepares a rejection response.', 'Stránka chyby', 'Error page', 'Server vrátí stav 403.', 'The server returns status 403.'),
                ],
            ],
            [
                'id' => 'database-fallback-resilience',
                'is_illustrative' => true,
                'title' => ['cs' => 'Nedostupný zdroj dat', 'en' => 'Unavailable data source'],
                'description' => ['cs' => 'Příklad požadavku, při kterém není dostupný potřebný zdroj dat.', 'en' => 'An example request where a required data source is unavailable.'],
                'method' => 'GET',
                'url' => '/reports/example',
                'status' => 503,
                'status_text' => ['cs' => 'Služba nedostupná', 'en' => 'Service Unavailable'],
                'headers' => ['Content-Type' => 'text/html; charset=UTF-8'],
                'pipeline' => [
                    self::step('Požadavek', 'Request', 'Prohlížeč požádá o stránku s daty.', 'The browser requests a data-backed page.', 'Webový server', 'Web server', 'Server požadavek přijme.', 'The server receives the request.'),
                    self::step('Zdroj dat', 'Data source', 'Požadovaný zdroj dat neodpovídá.', 'The required data source does not respond.', 'Načtení dat', 'Data lookup', 'Aplikace nemůže připravit požadovaný obsah.', 'The application cannot prepare the requested content.'),
                    self::step('Odpověď', 'Response', 'Aplikace oznámí dočasnou nedostupnost.', 'The application reports temporary unavailability.', 'Stránka chyby', 'Error page', 'Server vrátí stav 503.', 'The server returns status 503.'),
                ],
            ],
        ];
    }

    /** @return RequestStep */
    private static function step(string $titleCs, string $titleEn, string $detailCs, string $detailEn, string $layerCs, string $layerEn, string $outcomeCs, string $outcomeEn): array
    {
        return [
            'title' => ['cs' => $titleCs, 'en' => $titleEn],
            'detail' => ['cs' => $detailCs, 'en' => $detailEn],
            'layer' => ['cs' => $layerCs, 'en' => $layerEn],
            'outcome' => ['cs' => $outcomeCs, 'en' => $outcomeEn],
        ];
    }
}
