# Aktuální plán Harfusha Lab

Jediný živý plán portfolia [adam-halfar.cz](https://adam-halfar.cz/). Aktualizováno 27. 12. 2026, 23:33 SEČ. Lokální ověření není důkaz nasazení.

## Aktuální stav

### Příprava nativního ověření

- Testovací bootstrap nově ověřuje skutečnou konfiguraci MySQL po načtení lokálních nastavení proti původně potvrzenému testovacímu cíli, před aliasy a migracemi. 2 560 syntetických kontrol odvozených ze zdroje, bez připojení k DB; připravený postup v [TESTING.md](TESTING.md). Nativní PHP/MySQL a browser zatím neprovedeny.

### Zdrojový checkpoint 27. 12., 23:33 SEČ (`d3f7eef4`)

- `2f19ab80`: import GitHub rozdělené cache odmítá duplicitu identity napříč oddíly před výměnou dat; 100 platných syntetických porovnání zachovalo výsledek, 1 001 řádků s duplicitou bezpečně odmítnuto.
- `1247cf1c`: ukázky Context a CAD mají funkční statický obsah i při chybě načtení JS; přenosné kontroly 56/56.
- `b99ac171`: RSS a /now nemusí počítat celý archiv; syntetický výsledek zůstal shodný, čtyři dotazy nahrazeny dvěma.
- `d3f7eef4`: sitemap odvozuje existující projekty přímo z kurátorovaného katalogu; 40 CS/EN URL a pořadí zůstaly shodné, odpadly dva nepotřebné dotazy na ediční a release metadata. Připraven test nezávislosti na chybné ediční databázi.
- Všechny uvedené zdrojové změny jsou publikované na `master`, nikoliv nasazené na web. AdamPC je odpojený; běžná synchronizace a nativní PHP/MySQL + browser kontrola podle otevřené práce zůstávají. Žádné skutečné údaje ani produkční konfigurace nebyly změněny.


### Zdrojový checkpoint 27. 12., večer (`f5878728`)

- Na `master` je integrována oprava vlastnictví odpovědi při edičním AJAX uložení. Nejasný výsledek již nesmí vymazat rozpracovaný koncept ani způsobit opakované vytvoření; úspěch vyžaduje autoritativní potvrzení. Ověřeno 23/23 cílených syntetických Node scénářů.
- Skutečná lokální kopie byla před odpojením AdamPC čistá na `f4ccc7a`; novější zdroj čeká na běžnou synchronizaci. Neproběhlo ověření proti živému MySQL, PHP prohlížeči ani nové nasazení. Dřívější měření a otevřená produkční práce níže zůstávají platné.

### Nejnovější ověřený vývoj (27. 12.)

Publikovaný zdroj `18aef576` obsahuje generovanou mapu neměnných názvů CSS/JS souborů místo opakovaného hashování a omezení kurátorované části deníku na řádky, které skutečně mohou vstoupit do stránky. Produkční nasazení ani skutečná latence webu nejsou tímto potvrzené. V živém veřejném katalogu 27. 12. skutečný cloudový prohlížeč ověřil CS vyhledávání 10→1→0, reset 10 se zachováním fokusu a EN přepnutí na stejné stránce. Deník: rok2025 skutečně 2 zápisky, nulový dotaz správně 0, EN zachoval dotaz i rok. Při aktivním filtru však globální archivní počty zůstávaly u voleb a působily jako výsledky hledání. Připraven nový přesný 2-cestný/6-hunk kandidát skrývající globální počty pouze při aktivním filtru, defaultní počty a skutečný result count zůstávají, bez nového DB dotazu. Zdrojová kontrola pěti nezměněných ordinary fragmentů a 16 kombinací filtrů; PHP fixture pro CS/EN a partial/complete authored, native PHP neproveden. Živý web nebyl změněn.

Připravený souvislý kandidát nad touto revizí má 20 cest a 55 změnových bloků, přesné dopředné i zpětné ověření proti publikovanému zdroji. Osm klientských sad jsem znovu spustil v cloudu: 101/101 prošlo. Kandidát zahrnuje zejména:

- navigaci/fokus a kopírování bez duplicitních akcí, přímé odkazy na ukázky a mapu projektů;
- přístupný statický Homelab i bez JavaScriptu a pravdivé uvedení aktuálního pokrytí;
- správný rozsah edičních údajů pro detail projektu (26/26 syntetických SQL/SQLite kontrol, 1280 ekvivalentních případů);
- omezení zbytečného zpracování deníku/sitemap a bezpečnostní opravu kopírování zdrojů při balení release.

**Následuje:** porovnat přesnou pracovní kopii a její souběžné změny; zapracovat pouze dosud nepřítomné části. V reálném PHP 8.5/CakePHP a MySQL ověřit deník, detail projektu, sitemap a balení; následně praktický browser průchod CS/EN, mobilní i desktopová šířka, bez JS a klávesnicí. Změny na webu tvrdit až po ověření skutečného nasazení. Aktuálně jde o izolovaný zdrojový kandidát, nikoli nasazenou verzi. Historická ověření níže zůstávají zachována.


- Type Safety (CS/EN): obě skutečné signatury zůstávají čitelné bez JavaScriptu; přepínače se zobrazí teprve po ověřeném spárování panelů a připojení obsluhy, jinak zůstane statický obsah dostupný. Cloud Node24.24: 2/9 před, 9/9 po opravě nad původní TypeSafety změnou; následné přesné přenesení pouze jejího JS bloku zachovalo úpravy Lifecycle/Concurrency. Offline PHP 8.5.6 po opravě překlepu pouze v testu: 1/1 test, 22 tvrzení, vlastní PHP exit 0; vnější monitor v závěru odmítl neověřenou identitu potomka, tedy jeho kvalifikace není plně zelená. Bez skutečného browseru, čtečky či nasazení.

- CAD Explorer: tři ovladače fází nyní odkazují na jediný viditelný výsledek; stávající popis je atomický stav pro asistivní technologie a současně textový popis schématu. Přepnutí neztrácí fokus, skutečné vizuální vrstvy, hodnoty a výslovné upozornění na neověřenou editovatelnost/přesnost zůstávají stejné. Plná SHA-256 ověřená šablona, nezměněný labs.js a shodný test v paměti cloud Node24.24: 2/4 → 4/4 (CS/EN). Bez browseru, skutečné čtečky, modelu, webu nebo nasazení.

- V ukázce vyhledávání kontextu Local AI Hub je stávající viditelný výsledek nyní atomický stav pro asistivní technologie. Při změně scénáře zpřístupní počet shod nebo prázdný výsledek bez přesunu fokusu, duplicitního hlášení nebo změny textu. Stejný skutečný zdroj šablony, JS a testu ověřen SHA-256 a spuštěn synteticky v paměti Dot Cloud Node 24.24: 2/4 před opravou, 4/4 po ní (CS/EN, potvrzené zachování fokusu a tří výsledků). Bez skutečné čtečky, browseru, modelu nebo nasazení.

- Interaktivní mapa Homelab při změně adresní kotvy zachová fokus na nesouvisejícím ovladači, ale obnoví jej na zvoleném uzlu, pokud se původní zaměřený prvek překreslil. Scénář přesouvá fokus přímo na výsledek bez mezikroku. Stejná syntetická Node sada CS/EN spuštěná v paměti cloudového počítače nad čtyřmi SHA-256 ověřenými obrazy zdrojů a testu: 3/7 před opravou a 7/7 po ní. Bez skutečného browseru, fyzického zařízení nebo nasazení.

- V interaktivní ukázce souběhu se při posledním nebo prvním kroku deaktivuje současně ovládací tlačítko. Pokud mělo právě fokus, přesune se na aktivní opačný směr, nebo u jediného kroku na jeho viditelný ovladač. Ostatní akce a fokus zůstávají beze změny, původní nativní disabled stav i hlášení kroku jsou zachovány. Syntetické Node reprodukce CS/EN před opravou 0/2 a po ní 2/2; bez skutečného browseru a nasazení.

- Při změně šířky stránky mezi mobilní a desktopovou navigací se fokus přesune jen tehdy, když právě skrývané ovládání mělo fokus. Funguje i zavřená mobilní nabídka a desktopové tlačítko motivu/jazyka; obsah stránky fokus neztrácí a otevřená mobilní nabídka se nadále zavře. Čtyři nové klientské reprodukce CS/EN selhaly před opravou a po ní prošly, stávající dva scénáře s otevřenou nabídkou i 22/22 cílených Node kontrol (filtry, odkazy, motiv a navigace). Bez skutečného browseru, fyzického zařízení nebo nasazení.

- Kopírování odkazu v deníku, detailu zápisku a technických rozhodnutích už bez funkčního JavaScriptu nenabízí neúčinné tlačítko ani další prázdný krok klávesnicí. Tlačítko se objeví až po připojení obsluhy a zachová potvrzení i ruční kopírování při zamítnuté schránce. Skutečné jazykové odkazy, titulky zápisků a odkazy na projekty zůstávají dostupné. Offline PHP render reprodukoval problém ve všech šesti kombinacích CS/EN × 3 stránek; po opravě 5/5 testů (167 tvrzení), 16/16 klientských Node kontrol včetně dřívějších filtrů, motivu a navigace. Bez browseru, databáze nebo nasazení.

- Přímý odkaz na technické rozhodnutí nyní zobrazí skutečný cíl i tehdy, když jej v již otevřené stránce skrývá filtr. Jen při navigaci na skryté rozhodnutí se vymažou příslušné filtry bez přesunu fokusu do hledání, znovu se zobrazí kapitola a aktualizuje počet, otevře se a posune skutečný cíl. Viditelná rozhodnutí a jiné kotvy aktivní filtry zachovají. Dvě klientské reprodukce CS/EN RED → GREEN; 16/16 cílených Node kontrol včetně dřívějších filtrů, kopírování a motivu. Bez browseru, fyzického zařízení nebo nasazení.

- Přepínač světlého motivu se v CS i EN zobrazí až po skutečném připojení ovládání a zjištění stavu; bez JavaScriptu zůstává motiv podle systému a jazykové odkazy fungují. Mobilní nabídka má viditelný popisek, stabilní přístupný název se stavem `aria-pressed` a cílovou výšku nejméně 44 px v CSS. Opravena i nativní barevná schémata ovládacích prvků při světlé systémové preferenci bez JS. Offline render (1 test, 37 tvrzení) a 2 klientské reprodukce RED → GREEN; s předchozími filtry/kopírováním 13/13 Node. Fyzický telefon, browser a nasazená verze zatím neověřené.

- Deník v CS i EN zobrazuje v projektovém filtru a značkách skutečné názvy z kurátorovaného katalogu (např. Local AI Hub, Scan2CAD Studio), nikoli technické slugy. Historický projekt mimo katalog zůstává identifikovatelný bez odkazu na neexistující detail; hodnoty filtrů i stabilní adresy se nemění. Žádné nové ORM/release dotazy. Offline render nejprve problém reprodukoval, následně 9/9 cílených kontrol (82 tvrzení); nasazení a fyzické zařízení nejsou ověřeny.

- Na katalogu projektů, technických rozhodnutích, aktivitě a tematických skupinách se tlačítko Vymazat filtry zobrazí jen při aktivním vyhledávání nebo výběru filtru. Po vymazání se vrátí fokus do hledání a znovu se zobrazí všechny položky. Čtyři nové cílené Node scénáře (CS/EN, skupiny i obecné filtry) nejprve reprodukovaly problém a po opravě prošly spolu se zbývajícími sedmi klientskými kontrolami.

- Na detailu MutaUI se snímek široký 1380 px na telefonu při šířce okna 320 px zobrazoval jen jako 234px náhled. Oba snímky MutaUI i vývojový záběr Woodboundu teď vedou na místní originál s uvedenými rozměry. Otevření a návrat ověřeny v offline Chromium v CS i EN dotykem a klávesnicí, bez JavaScriptu. Nešlo o test fyzického telefonu.
- Úvodní tři ukázky teď odkazují přímo na simulaci výpadku, CAD Explorer a rozhodnutí o Mutagenu místo obecných stránek. Tři vybrané open-source příspěvky mají názvy popisující výsledek, odkazy na podrobnou ukázku a zachované původní PR. V CS/EN offline Chromium na mobilní a desktopové šířce ověřeno 24 přechodů a návratů, včetně otevření rozhodnutí a viditelného cíle pod záhlavím.
- Copy audit hlavních veřejných stránek: odstraněny opakované nadpisy, popis samozřejmého ovládání, duplicitní volby v technických rozhodnutích a texty opakující odkazy. CZ/EN, podklady, limity, stavy a přístupné názvy zachovány. Offline Chromium 40 průchodů na mobilní/desktopové šířce, včetně simulace výpadku a otevření evidence; bez produkčního ověření.
- Hotovo lokálně z předchozích průchodů: vyhledávání ve skupinách projektů, mobilní navigace a zpětná vazba při kopírování odkazu. Deník od `553fcdc` neztrácí vybraný projekt/rok při neúplných datech. Novější zdroj dosud nebyl ověřen na veřejném webu.

- Ukázky Lifecycle a Concurrency (CS/EN): úplný statický přehled zůstává čitelný a nefunkční ovládání skryté, dokud nejsou připravena skutečná data a obsluha. Chybějící panel, ovladač nebo neplatná data ponechají přehled dostupný. Cloud Node 24.24 nad úplnými SHA-256 ověřenými zdroji a testy: 4/14 před, 16/16 po opravě včetně dvou stávajících kontrol fokusu a hlášení kroku. PHP render, skutečný browser a nasazení neověřeny.

- Deník omezuje počet kurátorovaných SQL parametrů na požadovaný prefix (syntetický SQLite ekvivalent 7/7, 120 → 20 řádků a 240 → 40 vazeb). Produkční CSS/JS využívají privátní mapu URL z balíčku; vývoj a neúplná mapa zachovávají původní výpočet. Syntetické balení 7/7 a společná kontrola 3/3. Pět zdrojových souborů začleněno lokálně; PHP/MySQL, běžné sestavení a nasazení neověřeny.

## Otevřená práce

1. Zjistit skutečně nasazenou revizi. Teprve po samostatně schváleném nasazení ověřit na veřejném webu průchod z úvodu do ukázek/příspěvků, katalog → detail → originál → zpět, mobilní navigaci, focus klávesnice a kopírování odkazu. Snímky z produkce z 20. 12. nedokládají nové změny.
2. Na fyzickém telefonu ověřit čitelnost detailů při zvětšení; na desktopu s klávesnicí projít výběr projektu a porozumění prázdným/chybovým stavům. Další zásah má řešit konkrétní problém návštěvníka.
3. Ověřit stránkování deníku v PHP/MySQL a běžné sestavení balíčku s mapou statických URL před případným nasazením.

Veřejné texty ponechat stručné a doložitelné v CS i EN. Interní testy nejsou veřejnými úspěchy; neměnit fakta o příspěvcích bez ověřitelného zdroje. Nasazení patří do [RELEASE-NOTES.md](../RELEASE-NOTES.md), ne do nového backlogu.
