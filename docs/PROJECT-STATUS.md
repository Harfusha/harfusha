# Aktuální plán Harfusha Lab

Jediný živý plán portfolia [adam-halfar.cz](https://adam-halfar.cz/). Aktualizováno 25. 12. 2026. Lokální ověření není důkaz nasazení.

## Aktuální stav

- Na detailu MutaUI se snímek široký 1380 px na telefonu při šířce okna 320 px zobrazoval jen jako 234px náhled. Oba snímky MutaUI i vývojový záběr Woodboundu teď vedou na místní originál s uvedenými rozměry. Otevření a návrat ověřeny v offline Chromium v CS i EN dotykem a klávesnicí, bez JavaScriptu. Nešlo o test fyzického telefonu.
- Úvodní tři ukázky teď odkazují přímo na simulaci výpadku, CAD Explorer a rozhodnutí o Mutagenu místo obecných stránek. Tři vybrané open-source příspěvky mají názvy popisující výsledek, odkazy na podrobnou ukázku a zachované původní PR. V CS/EN offline Chromium na mobilní a desktopové šířce ověřeno 24 přechodů a návratů, včetně otevření rozhodnutí a viditelného cíle pod záhlavím.
- Copy audit hlavních veřejných stránek: odstraněny opakované nadpisy, popis samozřejmého ovládání, duplicitní volby v technických rozhodnutích a texty opakující odkazy. CZ/EN, podklady, limity, stavy a přístupné názvy zachovány. Offline Chromium 40 průchodů na mobilní/desktopové šířce, včetně simulace výpadku a otevření evidence; bez produkčního ověření.
- Hotovo lokálně z předchozích průchodů: vyhledávání ve skupinách projektů, mobilní navigace a zpětná vazba při kopírování odkazu. Deník od `553fcdc` neztrácí vybraný projekt/rok při neúplných datech. Novější zdroj dosud nebyl ověřen na veřejném webu.

## Otevřená práce

1. Zjistit skutečně nasazenou revizi. Teprve po samostatně schváleném nasazení ověřit na veřejném webu průchod z úvodu do ukázek/příspěvků, katalog → detail → originál → zpět, mobilní navigaci, focus klávesnice a kopírování odkazu. Snímky z produkce z 20. 12. nedokládají nové změny.
2. Na fyzickém telefonu ověřit čitelnost detailů při zvětšení; na desktopu s klávesnicí projít výběr projektu a porozumění prázdným/chybovým stavům. Další zásah má řešit konkrétní problém návštěvníka.

Veřejné texty ponechat stručné a doložitelné v CS i EN. Interní testy nejsou veřejnými úspěchy; neměnit fakta o příspěvcích bez ověřitelného zdroje. Nasazení patří do [RELEASE-NOTES.md](../RELEASE-NOTES.md), ne do nového backlogu.
