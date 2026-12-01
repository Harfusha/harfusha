# Harfusha Lab — rychlý start

V tomto repozitáři je osobní GitHub profil i aplikace pro [adam-halfar.cz](https://adam-halfar.cz). Kořenový [README](README.md) patří profilu. Vývoj webu popisuje [technický průvodce](docs/PROJECT-README.md); všechny návody najdeš v [přehledu dokumentace](docs/README.md).

Web používá CakePHP 5.4, PHP 8.5 a MySQL. Obsahuje české a anglické případové studie, vývojový deník, příspěvky do open source, mapu domácí infrastruktury a ukázky vložené přímo do příslušných stránek. Ukázky pracují s připravenými daty, ne se skutečným provozem domácí sítě nebo připojenou aplikací. Na hostingu neběží Node.js.

## Nejrychleji přes Docker

Z kořene repozitáře spusť:

```sh
docker compose -f compose.dev.yml up --build
```

Compose spustí MySQL, nainstaluje Composer závislosti do připojeného checkoutu, provede migrace a zapne vývojový server. Otevři [českou](http://localhost:8765/cs/) nebo [anglickou](http://localhost:8765/en/) verzi.

Konfigurace používá vývojovou databázi `harfusha_lab_dev` a lokální ukázková hesla. Data zůstávají v Docker volume `dev_mysql`. Příkaz `docker compose -f compose.dev.yml down` služby zastaví a data zachová. PHPUnit potřebuje vlastní oddělenou testovací databázi; vývojová databáze z Compose ji nenahrazuje.

## Nativně s PHP a MySQL

Použij PHP **8.5.12+ v řadě 8.5**, Composer 2 a rozšíření `intl`, `mbstring`, PDO s `pdo_mysql`, `simplexml`, `json`, `openssl` a `iconv`. Vývojové nástroje navíc potřebují DOM a XMLWriter; úplné požadavky nainstalovaných závislostí ověří `composer check-platform-reqs`. PHP 8.5.12 je minimem produkční kontroly aplikace. Compose a CI používají MySQL 8.4.

Následující příklady jsou pro Bash. V PowerShellu nastav stejné proměnné odpovídající syntaxí, nebo použij Compose.

1. V lokálním MySQL založ databázi `harfusha_lab_dev` a účet `lab_dev` s právy pouze k ní.
2. Zkopíruj konfiguraci:

   ```sh
   cp .env.example .env
   ```

3. V `.env` změň produkční výchozí hodnoty na vývojové a doplň své databázové heslo:

   ```dotenv
   APP_ENV=development
   DEBUG=true
   APP_URL=http://localhost:8765
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=harfusha_lab_dev
   DB_USER=lab_dev
   DB_PASS=tvoje-lokalni-databazove-heslo
   ```

   Příkaz `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'` vygeneruje hodnotu pro `SECURITY_SALT`. Soubor `.env` necommituj. Nastavení hesla editoru (`ADMIN_PASSWORD_HASH`) najdeš v [konfiguraci prostředí](docs/DEPLOYMENT.md#configure-the-private-environment); pro lokální vývoj ponech `APP_ENV=development`.
4. Nainstaluj závislosti, připrav schéma a spusť aplikaci:

   ```sh
   composer install --no-interaction --prefer-dist
   php bin/cake.php migrations migrate
   php bin/cake.php server -p 8765
   ```

5. Otevři `http://localhost:8765/cs/` nebo `/en/`.

Pro pouhý náhled statického obsahu můžeš nastavit `DB_NAME=` a vynechat migrace. Trvalé redakční úpravy a import GitHubu vyžadují připojenou databázi. `db/schema.sql` nepoužívej místo verzovaných migrací.

## Kde upravovat obsah

| Co upravuješ | Kde |
| --- | --- |
| Popisy projektů a jejich stav | `data/projects.json` |
| Podklady ke konkrétním tvrzením | `data/evidence.json` |
| Vývojový deník | `data/journal.json`, případně přihlášený editor `/admin` |
| Kurátorovaný výběr příspěvků | `data/contributions.json` |
| Viditelné tematické skupiny projektů | `templates/Pages/connections.php` a projektové záznamy z `data/projects.json` |
| Vazby souvisejících projektů a technická rozhodnutí | `data/connections.json` (nyní prázdný), `data/decisions.json` |
| Viditelné karty a texty Maker přehledu | `templates/Pages/maker.php`; zachovaný dataset `data/maker.json` je prázdný a tuto stránku nyní neplní |
| Model sítě a cesty požadavků | `data/topology.json`, `data/flows.json` |
| Strukturu stránek a vzhled | `templates/`, `webroot/assets/` |

České a anglické texty upravuj společně. Redakční obsah v MySQL se spravuje přes `/admin`; editor umí koncepty, publikování i stažení zápisků a úpravy textů projektů. Vstup se zobrazuje jako escapovaný text.

GitHub aktivitu obnovíš příkazem `php bin/cake.php github_sync`. Existuje také chráněný `POST /cron/github` a Windows helper `scripts/run-github-sync.ps1`; repozitář žádný plánovač sám nenastavuje. Pro diagnostiku slouží `php bin/cake.php lab_health`, zatímco veřejná `/healthz` kontroluje pouze běh aplikace. Podrobnosti jsou v [provozním návodu](docs/OPERATIONS.md).

## Ověření změn

Základní kontrola zdrojů a obsahu:

```sh
composer syntax
composer standalone
python3 scripts/audit-public.py
python3 scripts/audit-rendered.py
node --test tests/Client/*.test.cjs
```

Úplný postup je v [TESTING.md](docs/TESTING.md). Pro PHPUnit potřebuješ samostatnou zahoditelnou databázi, účet omezený na tuto databázi a explicitně exportované proměnné `APP_ENV=testing`, `DB_HOST`, `DB_NAME`, `DB_USER` a `LAB_TEST_DB_CONFIRM`. Bootstrap je kontroluje ještě před načtením `.env`. `composer quality` zahrnuje i tyto databázové testy; není to kontrola bez MySQL.

PHPStan zůstává na `max` s pravidly CakeDC, strict rules, ShipMonk, PHPUnit a deprecation rules. Aktuální výsledek hledej v [GitHub Actions](https://github.com/Harfusha/harfusha/actions) u konkrétního commitu. Starší ověřovací protokoly jsou historií svého běhu.

## Příprava vydání

Postupuj podle [RELEASE.md](docs/RELEASE.md) a [DEPLOYMENT.md](docs/DEPLOYMENT.md). Zdrojový archiv neobsahuje `vendor/`; produkční archiv vzniká přes `scripts/build-release.py` po testech a kontrole veřejného obsahu. Produkční závislosti se instalují v odděleném staging adresáři.

Na hostingu má být veřejně dostupný pouze obsah `webroot/`. Návod k nasazení popisuje i variantu s pevným `public_html`, konfiguraci HTTPS, obsluhu souborů CSS/JS a kontrolu po nahrání. Tento rychlý start neslouží jako potvrzení stavu nasazené verze.
