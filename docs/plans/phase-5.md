# Fase 5: taakplan

Status: goedgekeurd op 18 november 2026, met de wekelijkse controle (beslissing 12) in plaats van Renovate en de
nieuwe afhankelijkheden uit de tabel. Op dezelfde dag ingeperkt tot de loper op een telefoon; andere rollen worden
fase 5b, tablet en desktop fase 5c (`plan.md`). De lijst van schermen met hun status staat in
`docs/design/walker/mobile/README.md`.

Bron: `docs/plans/plan.md` (Architectuur, Frontend: PWA, responsive en toegankelijk, Branding en configuratie, Privacy
en AVG, Domeinmodel en API-ontwerp, Fase 5, Risico's en review-focus), de Open punten van `docs/plans/phase-3.md` en
`docs/plans/phase-4.md`, `docs/architecture.md`, ADR 0004 en 0006, `AGENTS.md`, de templates en routes van
`../buurtpreventie-legacy`, de code op `develop` (`d3f4b8c`), het ontwerp-canvas "Buurtpreventie v4 — schermen"
(versie `1795010071-b82c`), de npm-registry en de repository `lit/dist` op 18 november 2026. Gecontroleerd tegen
`develop` (`778f15a`) en de npm-registry op 19 december 2026. Bijgewerkt met de beslissingen en de code van `develop`
(`2258031`) op 25 december 2026, en die dag vergeleken met het canvas (versie `1798192265-1e18`): vastgesteld 20 tot
en met 26 en de voorstellen 51 tot en met 58, die op akkoord wachten.

## Doel en klaar-criterium

Een loper gebruikt de app op de eigen telefoon, ook een iPhone met iOS 15 (daar alleen online, beslissing 32):
inloggen, een ronde vinden die een loopmaatje zoekt, aan- en afmelden, een ronde plannen, terugmelden, en de eigen
gegevens beheren. De frontend is een
losse, buildless map `frontend/` met een gevendorde Lit-bundel, die alleen `/api/v1` aanroept. Eerst worden de schermen
goedgekeurd en volgt een proef met Lit; de overige schermen pas na akkoord op de evaluatie.

Klaar als:

- elk scherm uit `docs/design/walker/mobile/README.md` behalve die met status "later" goedgekeurd is, als afbeelding
  in die map staat en gebouwd is, en elk scherm van de oude app dat een loper gebruikt een tegenhanger heeft;
- een loper op een telefoon in drie tikken aanmeldt (browsertest);
- de eigen code niets gebruikt wat Safari 15.0 mist (beslissing 27, test);
- axe-core op elk scherm en elke toestand in CI geen enkele overtreding vindt (WCAG 2.2 A en AA), in Chromium, WebKit
  en Firefox, licht en donker, op 320, 360 en 390 px breed;
- de hoofdtaken met alleen het toetsenbord lukken (test);
- geen enkel scherm een CSP-overtreding geeft (test), en `frontend/.htaccess` de headers van beslissing 31 zet;
- zoekmachines de app niet crawlen of indexeren (beslissing 35, test);
- de app-shell inclusief Lit onder 100 KB gecomprimeerd blijft (test);
- de evaluatie van Lit in een ADR staat;
- `symfony composer check` groen is, `composer test` zonder database ook, en de pull request naar `develop` groen en
  gemergd is.

Niet in deze fase: schermen voor coördinator, analist en beheerder (fase 5b, met het beheerscherm voor de instellingen,
de MCP-schakelaar en de contrastmelding uit de open punten van fase 3 en 4, en de beheerschermen voor MCP en tokens
uit `docs/plans/phase-4-misuse-guards.md`), en brede schermen (fase 5c, met het maandraster).

## Schermen

De schermen worden ontworpen in het canvas "Buurtpreventie v4 — schermen" (claude.ai, privé, pagina "Mobile",
390 × 844). Een goedgekeurd scherm komt als afbeelding in de repo, onder `docs/design/<rol>/<apparaat>/` (beslissing 1);
alleen zo'n scherm wordt gebouwd. Alle schermen van deze fase zijn voor de loper op een telefoon, dus
`docs/design/walker/mobile/`.

De lijst van schermen staat alleen in `docs/design/walker/mobile/README.md`: per scherm de bestandsnaam, de titel in
het canvas, de status (beslissing 2) en, als het goedgekeurd is, de hoogte. Een nieuw scherm of een nieuwe toestand
krijgt daar eerst een regel met status "draft" en zonder hoogte, in hetzelfde werk dat het aan het canvas toevoegt.
Dit plan noemt schermen bij hun bestandsnaam (`start`, `login-code-error`). Endpoints en ontbrekende velden per scherm staan bij
vastgesteld 19.

`calendar-desktop` (pagina "Desktop", in het canvas "· later (fase 5c)") hoort bij fase 5c en staat niet in die
README; `flow` is een overzicht, geen scherm.

## Vastgesteld

### In de code

1. **`frontend/` bestaat nog niet**; `public/` heeft alleen `index.php` en `bundles/`. De release-workflow van fase 6b
   kopieert `frontend/` naar `public/app/` (plan, Architectuur).
2. **De e-mails linken al naar hash-routes**: `app/#/rounds/<id>`, `app/#/account` en `app/#/welcome/<geheim>`
   (`RoundFacts`, `BuddyNeededMail`, `WalkerWithdrawnMail`, `InvitationMail`). De router moet die drie dus kennen;
   `#/account` opent het scherm Mijn account (beslissing 41). De mails over een nieuw token en over de daggrens van een token
   hebben bewust geen link.
3. **Het manifest staat op `GET /api/v1/manifest.webmanifest`** met `start_url` en `scope` op `<pad>/app/` (fase 3,
   beslissing 13). De frontend linkt er relatief naar (`../api/v1/manifest.webmanifest`).
4. **CSRF**: `SameOriginGuard` weigert een schrijvend verzoek van de browserfirewall zonder `Sec-Fetch-Site`, `Origin`
   of `Referer`, tenzij een `csrf-token`-header van minstens 24 tekens meekomt. Safari op iOS 15 stuurt geen van de
   drie; zonder die header is een lid daar overal buitengesloten (ADR 0006).
5. **`GET /config`** geeft vier kleuren, logo, iconen, taal, welkomst- en spoedtekst, privacy- en
   toegankelijkheids-URL, minimum en maximum lopers; `contact` en `group` alleen voor een ingelogd lid.
6. **Geen instelling voor de hint bij een notitie**: de catalogus (`SettingName`) heeft welkomst- en spoedtekst, niets
   voor het terugmeldformulier.
7. **Iedereen ziet de uitkomst van een terugmelding**: `GetRound` geeft `report.outcomeKind` aan elk lid, alleen de
   notitie is beperkt (`ReportReadingPolicy`).
8. **`GetRound` geeft telefoonnummers** van lopers aan lopers van dezelfde ronde (met toestemming). Die mag een service
   worker nooit bewaren.
9. **Een loper mag een eigen ronde wijzigen en verwijderen zolang hij er alleen op staat** (`RoundPolicy::mayChange`);
   annuleren mag elke loper van een begonnen ronde. "Ronde wijzigen" en "Ronde ging niet door" vragen dus geen nieuwe
   rechten.
10. **Regel 6 van `docs/architecture.md`** (de frontend roept alleen endpoints uit de OpenAPI-spec aan) wacht op deze
    fase; `OpenApiCoverageTest` houdt spec, router en Hurl al gelijk.
11. **Dependabot heeft geen npm-ecosysteem** in `.github/dependabot.yml`; `dependabot-automerge.yml` werkt per
    update-soort, niet per ecosysteem, en past dus ook op npm. Node 26 staat lokaal, niet op de server.
12. **De Opengrep-regels** in `.opengrep/rules/` gaan over PHP en YAML; JavaScript scant niemand.

### In het ontwerp

13. **Lettertype Inter via Google Fonts** in elk scherm. De app gebruikt het systeemlettertype (plan, Frontend): een
    lettertype van Google stuurt het IP-adres van elke loper naar Google, en de CSP (`style-src 'self'`) blokkeert het.
    In het canvas blijft Inter (beslissing 4).
14. **De kalender is een week met drie dagdelen per dag**, ook op een telefoon; het plan noemde een lijst met alleen
    de dagen waarop iets gepland staat. Op 320 px is een dagdeel 65 px breed.
15. **"Start, offline" toont open rondes met namen** ("Avond · Joost"); het plan bewaart offline alleen de eigen
    rondegegevens, nooit een ledenlijst. Zie beslissing 32.

### Lit 3.3.3

16. **De nieuwste release is 3.3.3** (npm `lit`, 14 mei 2026; ook op 19 december 2026); er is geen Lit 4. Releases kwamen de
    afgelopen anderhalf jaar ongeveer twee keer per jaar (3.3.1 juli 2025, 3.3.2 december 2025, 3.3.3 mei 2026).
17. **De gebundelde versie staat niet op npm** maar in de repository `lit/dist`: tag `v3.3.3`, commit `bd7a6bc`
    ("Bundles for lit@3.3.3", 14 mei 2026), bestanden `core/lit-core.min.js` en `all/lit-all.min.js`. De commits zijn
    van "Lit Robot" en niet ondertekend. jsDelivr (`cdn.jsdelivr.net/gh/lit/dist@3.3.3`) levert hetzelfde bestand,
    byte voor byte. `lit-core.min.js`: 15.734 bytes, 6.087 gecomprimeerd (gzip -9), SHA-256
    `f607f470475d8ab790754cb70f72cdbe2390c4a57ab59df6cdb360eeb72bd87c`, licentie BSD-3-Clause in de kop, met
    `@lit/reactive-element` 2.1.2, `lit-html` 3.3.3 en `lit-element` 4.2.2, zonder `eval` of `new Function`.
    `lit-all.min.js` (met alle directives) is 29.370 bytes, 10.240 gecomprimeerd.
18. **Zonder `adoptedStyleSheets` zet Lit stijlen als `<style>`-element** in de shadow root (de controle staat aan het
    begin van de bundel). Safari kent `adoptedStyleSheets` pas vanaf 16.4. Op iOS 15 is dat een inline stijl, en de
    CSP uit Fase 5 (`style-src 'self'`, zonder `'unsafe-inline'`) blokkeert die.

### Endpoints per scherm

19. Wat de schermen gebruiken, en wat ontbreekt (beslissingen 20 tot en met 23):

    | Scherm | Endpoints | Ontbreekt |
    | --- | --- | --- |
    | Inloggen, Code invullen | `GET /config`, `POST /auth/login`, `POST /auth/login-code`, `POST /auth/login-code/verify`, `GET /me` (ingelogd of niet) | niets |
    | Welkom, Wachtwoord instellen | `POST /auth/invitation`, `PUT /me/password` | niets |
    | Browser te oud | geen | niets |
    | Start, Start offline, Start tijdens een ronde | `GET /me` (naam), `GET /me/rounds?view=upcoming&limit=1`, `GET /me/rounds?view=all&from=&to=` (een ronde die nu loopt, beslissing 46), `GET /staffing-gaps?days=7`, `PUT` en `DELETE /rounds/{id}/walkers/me` | **wie al loopt** (beslissing 20), ook in `/me/rounds` (voorstel 51) |
    | Kalender (Week en Lijst) | `GET /rounds?from=&to=` | **wie al loopt (Lijst) en de uitkomst van een afgelopen ronde** (beslissing 21) |
    | Ronde plannen | `POST /rounds`, `GET /meeting-points`, `GET /config` | niets |
    | Afgelopen ronde | `GET /rounds/{id}` (`report.outcomeKind`, vastgesteld 7) | het kanaal (beslissing 38) |
    | Ronde (loopmaatje nodig, genoeg lopers, net vol, met anderen, alleen, vol) | `GET /rounds/{id}`, `PUT`/`DELETE /rounds/{id}/walkers/me` | **wat het lid hier mag** (beslissing 22), het kanaal bij terugmelding en opmerking (beslissing 38) |
    | Ronde wijzigen | `PATCH`/`DELETE /rounds/{id}`, `GET /meeting-points` | idem |
    | Opmerking toevoegen | `POST /rounds/{id}/comments`, `DELETE /comments/{id}` | **de hint** (beslissing 23) |
    | Afmelden bevestigen | `DELETE /rounds/{id}/walkers/me` | niets |
    | Resultaat melden | `GET /outcomes`, `POST /rounds/{id}/reports`, `DELETE /reports/{id}` (ongedaan maken) | de hint |
    | Ronde ging niet door | `POST /rounds/{id}/cancellation` | niets |
    | Mijn rondes | `GET /me/rounds?view=upcoming\|to_report\|all` | de uitkomst (beslissing 21), wie meeloopt (voorstel 51) |
    | Mijn account | `GET /config` (privacy-URL, toegankelijkheids-URL, versie), `POST /auth/logout` | **de versie** (beslissing 42) |
    | Mijn gegevens | `GET`/`PATCH /me`, `GET /me/export` | niets |
    | Mijn gegevens downloaden | `GET /me/export` | niets |
    | Bevestig dat jij het bent | `POST /auth/confirm`, of `POST /auth/login-code` en `/verify` | niets |
    | Mijn activiteit | `GET /me/activity` | niets |
    | Koppelingen | `GET`/`POST`/`DELETE /me/tokens` | **het scherm voor een nieuwe koppeling** (voorstel 55) |
    | Meldingen | `GET`/`PATCH /me` (`notifyOpenRounds`) | niets |
    | Hulp en spoed | `GET /config` (spoedtekst, contact, groep, meldadres) | **het meldadres van de gemeente** (beslissing 47) |
    | Privacyverklaring | `GET /config` (`privacyUrl`, de link naar buiten; zonder dat het scherm in aanbouw, beslissing 34) | de tekst in de app, later |
    | Toegankelijkheidsverklaring | `GET /config` (`accessibilityUrl`, de link naar buiten; zonder dat het scherm in aanbouw, beslissing 34) | niets |
    | Handleiding voor lopers | geen in deze fase (beslissing 34) | de tekst: geen endpoint, `docs/user-guide/` heeft alleen `mcp.md` |

### In code en canvas, op 25 december 2026

20. **`GET /me/rounds` geeft geen namen**, alleen `walkerCount`. Start ("jij en Daan"), de kaart tijdens een ronde en
    Mijn rondes tonen ze wel. Zie voorstel 51.
21. **De Voters kennen alleen rol en deelname, niet de toestand van een ronde.** Of een ronde begonnen, vol of al
    gemeld is, bewaakt `Round` zelf: afmelden, aanmelden, wijzigen en verwijderen kan alleen vóór de start, melden
    alleen na de start van een ronde met genoeg lopers en zonder terugmelding, "ging niet door" alleen na de start
    en zonder terugmelding. Het canvas toont Afmelden bij een ronde die "Nu bezig" is; de API weigert dat. Zie
    voorstel 52.
22. **De herinnering is instelbaar van 1 tot en met 7 dagen vooraf** (`reminderDaysAhead`), en `GET /config` geeft het
    aantal niet. "Je krijgt de dag ervoor een herinnering" klopt dus niet bij elke vereniging. Zie voorstel 53.
23. **De uitkomsten zijn een lijst van de beheerder** (`GET /outcomes`: `name` en `kind`), zonder uitlegregel, en een
    toelichting bij `nothing_to_report` bewaart de API niet (`OutcomeKind::keepsNote`). Het canvas heeft drie vaste
    keuzes met uitleg en altijd een veld Toelichting. Zie voorstel 54.
24. **`GET /me/rounds?view=all` beslaat hooguit 93 dagen** (`ListingPeriod`), dus "Dit jaar 14 keer gelopen" op Mijn
    rondes heeft geen bron. Zie voorstel 57.
25. **Start heet in het canvas `Main.dc.html`**: het canvas noemt het eerste scherm altijd zo. De afbeelding blijft
    `start.png`.
26. **In het canvas zijn de prompts tot en met N verwerkt.** De eerdere prompts O en P (modale schermen, melden bij de
    gemeente, het label "Vandaag", de tekst op Meldingen) zijn niet gegeven; de nieuwe prompt O vervangt ze.

## Voorgestelde beslissingen

### Ontwerp en goedkeuring

1. **Het goedgekeurde ontwerp staat als afbeelding in de repo**, in `docs/design/<rol>/<apparaat>/<scherm>.png`:
   rol `walker`, `coordinator`, `analyst` of `admin`, apparaat `mobile`, `tablet` of `desktop`, zodat een map zegt
   voor wie en op welk toestel een scherm is. Deze fase vult alleen `docs/design/walker/mobile/`. De afbeelding is een
   PNG-export uit het canvas op 2x (een scherm van 390 px breed wordt 780 px), in de toestand van de goedkeuring:
   scherp genoeg om randen en iconen te vergelijken, dus een maat uit de afbeelding gedeeld door twee is de maat in
   CSS-pixels. Een later gewijzigd scherm krijgt een nieuwe export en een nieuwe datum. Het canvas blijft de werkplaats, de repo de vastgelegde versie, zodat de
   frontend ook te controleren is zonder toegang tot het canvas. De schetsen van het eerste plan (statische HTML in
   `docs/design/sketches/`) vervallen.
2. **De status staat in de titel in het canvas**: "· concept" (nog niet goedgekeurd, wordt niet gebouwd),
   "· goedgekeurd 20 nov" (staat als afbeelding in de repo en wordt gebouwd) of "· later (fase 5c)". Een blauwe
   notitie op de pagina "Mobile" legt het uit. Een goedgekeurd scherm dat daarna verandert, gaat terug naar
   "· concept". De README in `docs/design/walker/mobile/` volgt de titel: "draft" of "approved <datum>".
3. **Geen sessies met testlopers in deze fase** (besloten op 18 november 2026). De ontwikkelaar keurt de schermen
   goed. Lopers testen op hun eigen telefoon na de eerste release, op een staging-installatie (besloten op 25
   december 2026; plan, Testsessie na de eerste release). Geen taak in dit plan wacht daarop.
4. **Het systeemlettertype, op elk toestel** (besloten op 18 november 2026; vastgesteld 13; ADR 0009):
   `system-ui, -apple-system, "Segoe UI", Roboto, sans-serif`, dus San Francisco op een iPhone, Roboto op Android en
   Segoe UI op Windows. Op iOS zet `font: -apple-system-body` op `<html>` de basismaat volgens de tekstgrootte
   die de loper instelde; de 18 px uit het ontwerp wordt een `rem`-waarde daarop, zodat alles meeschaalt. Geen download, geen verzoek naar Google, en het
   lettertype is gemaakt voor dat scherm. Inter zelf hosten viel af: tientallen KB per gewicht en een wisseling van
   lettertype op een trage verbinding.
   Het canvas gebruikt Inter via Google Fonts, met dezelfde systeemlettertypes als terugval (prompt C): zo ziet een
   scherm en zijn export er op elke computer hetzelfde uit, en Inter ligt dicht bij San Francisco. Google Fonts raakt
   dan alleen wie aan het ontwerp werkt, nooit een loper. De afbeeldingen in `docs/design/` zijn dus in Inter. In de
   app mag een regel anders afbreken, het minst op Apple-toestellen; maten, kleuren en volgorde niet. De browsertests
   vergelijken daarom geen schermafbeeldingen met het ontwerp.
   Alleen het lettertype wisselen maakt een goedgekeurd scherm niet weer concept: het krijgt een nieuwe export met de
   datum in de titel ongewijzigd.
5. **De kalender heeft een wissel Week en Lijst** (vastgesteld 14). Week: de week met dagdelen uit het ontwerp. Lijst:
   per dag alleen de dagen met een ronde, elke ronde op een regel ("Avond 20:00 · Joost · Maatje nodig"), zoals het
   plan een telefoonkalender beschreef. Beide uit `GET /rounds`; de keuze onthoudt de telefoon (`localStorage`, alleen
   gemak). Standaard Week, zoals het ontwerp. Het plan krijgt die afwijking in T15.

### Lit-proef

6. **Lit 3.3.3, de bundel `lit-core.min.js`** (vastgesteld 16 en 17). De nieuwste release (14 mei 2026), dus ruim
   buiten de cooldown van ADR 0004 (7 dagen voor patch en minor, 14 voor een major); geen nieuwere versie om op te
   wachten. `lit-core` en niet `lit-all`: de directives in `lit-all` (onder meer `repeat`, `live`, `classMap`) kosten
   4 KB gecomprimeerd extra, en de proef laat zien of er een nodig is. Blijkt dat zo, dan wisselen we in de evaluatie,
   met dezelfde controle.
7. **Het bestand komt gecontroleerd binnen met `php tools/vendor-lit.php <versie>`** (PHP, zonder nieuwe
   afhankelijkheden, zoals `tools/opengrep-release.php`). Het script:
   - weigert een versie buiten major 3 en een release jonger dan 7 dagen (de tijd van `lit@<versie>` op npm);
   - leest de commit van tag `v<versie>` in `lit/dist` via de GitHub-API en haalt het bestand op bij die commit-SHA,
     niet bij de tag;
   - haalt hetzelfde bestand bij jsDelivr en eist dezelfde bytes;
   - eist dat de `lit-html`-versie in het bestand de gevraagde versie is;
   - schrijft `frontend/vendor/lit-core.min.js` en `frontend/vendor/vendor.json` (versie, commit, bron-URL, SHA-256,
     releasedatum).
   `VendoredLibraryTest` (PHPUnit, in `composer check`) eist dat het bestand de SHA-256 uit `vendor.json` heeft.
   Grens: de commits van `lit/dist` zijn niet ondertekend en er is geen provenance; twee bronnen vangen geknoei
   onderweg of bij het CDN, niet een gekaapte Lit-repository. Daartegen werkt de cooldown, zoals bij Composer.
8. **Alle componenten in de light DOM** (`createRenderRoot()` geeft het element zelf) met één stylesheet `app.css`
   via `<link>`. Drie redenen: de CSP op iOS 15 (vastgesteld 18), `<label for>` en `aria-describedby` werken niet over
   een shadow-grens (plan, Valkuil bij Lit), en de kleuren van de vereniging gelden overal. Kosten: geen ingekapselde
   stijlen, dus elke component krijgt een eigen klassevoorvoegsel. Alternatief: shadow DOM met `static styles`; dan
   vraagt iOS 15 `'unsafe-inline'` of een nonce per antwoord, en een statische `.htaccess` kan geen nonce maken.
9. **Geen decorators** (die vragen een buildstap): `static properties`. Eigen code blijft binnen ES2021 en de
   grenzen van beslissing 27.
10. **Omvang van de proef**: de app-shell (kop met naam of logo uit `/config`, de kleuren, de navigatie onderaan,
    taal), de router, de API-client met CSRF-header en problem+json, de vertalingen, Inloggen en Code invullen
    (wachtwoord en code per mail, ingelogd blijven) en Start met "Ik loop mee" en ongedaan maken. Alleen schermen die
    goedgekeurd zijn. Niet in de proef: service worker en de andere schermen. De proef draait onder de CSP van
    beslissing 31 en met de browsertests van beslissing 29, zodat die niet achteraf knellen.
11. **Evaluatie**, in dit plan onder T7, daarna wacht ik op je akkoord:
    - axe-core, toetsenbordtest en CSP schoon in Chromium, WebKit en Firefox;
    - de controle op Safari 15.0 (beslissing 27) schoon, en wat die controle aan eigen code tegenhield;
    - grootte van de app-shell, en regels eigen code per scherm;
    - wat lastig was: toestand tussen schermen, formulieren, focus na een routewissel, meldingen voor schermlezers,
      foutafhandeling;
    - hoe dicht het gebouwde scherm bij het goedgekeurde ontwerp ligt;
    - het oordeel: verder met Lit, of nu nog overstappen naar het alternatief uit het plan (Preact met htm).
    Na fase 5 legt ADR 0010 het vast.

### Gevendorde bibliotheken bijwerken

12. **Een wekelijkse controle die een issue opent** (gekozen boven Renovate), zoals bij een nieuwe Opengrep-major
    (ADR 0004). Een job `vendored` in `weekly.yml` leest `frontend/vendor/vendor.json`, vraagt de tags van `lit/dist`
    op, en opent of werkt een issue bij (met `.github/scripts/report-issue.sh`, alleen `issues: write`) zodra er een
    nieuwere release is die 7 dagen oud is; een nieuwe major krijgt een eigen issue. Bijwerken is
    `php tools/vendor-lit.php <versie>` en een pull request, waarop CI gewoon draait. Wekelijks, niet maandelijks: de
    job draait mee in de bestaande run van `weekly.yml` en kost één API-aanroep, en een beveiligingsfix in Lit wacht
    zo hooguit een week na de cooldown in plaats van een maand. Renovate viel af: met `GITHUB_TOKEN` start zijn pull
    request geen CI (regel van GitHub), en daarvoor zou een token met schrijfrechten als geheim in de repo moeten,
    het risico waarom ADR 0004 de app van Mend uitsluit. Leaflet (U9) krijgt later een tweede regel in `vendor.json`.
13. **De Node-pakketten voor de browsertests** (beslissing 29) volgt Dependabot wel: een npm-ecosysteem op
    `/tests/browser` met dezelfde cooldown als Composer (7, 7 en 14 dagen); `dependabot-automerge.yml` behandelt ze
    zoals Composer-pakketten.

### Opbouw van de frontend

14. **Indeling**:

    ```text
    frontend/
      index.html          geen inline script of stijl
      .htaccess           beveiligingsheaders (beslissing 31)
      app.css
      unsupported.js      ES5, alleen voor te oude browsers (beslissing 28)
      sw.js               service worker (na de proef)
      js/main.js, js/api.js, js/router.js, js/i18n.js, js/session.js
      js/screens/<scherm>.js, js/components/<component>.js
      i18n/nl.json, i18n/en.json
      vendor/lit-core.min.js, vendor/vendor.json
    ```
    Lit wordt relatief geïmporteerd (`../vendor/lit-core.min.js`), zonder import map.
15. **Lokaal**: een symlink `public/app` naar `../frontend`, in de repo, zodat de Symfony-server de app op `/app/`
    serveert. Of de Symfony CLI `index.html` voor `/app/` geeft en `.htaccess` negeert, controleer ik in T5; zo niet,
    dan draait lokaal dezelfde PHP-router als in CI (beslissing 29). De release (fase 6b) kopieert in plaats van te
    linken.
16. **Hash-router** met de routes uit de mails (vastgesteld 2): `#/`, `#/login`, `#/welcome/<geheim>`,
    `#/rounds/<id>`, `#/rounds/new`, `#/my-rounds`, `#/report/<id>`, `#/calendar`, `#/account` en de onderdelen
    daarvan (beslissing 41), `#/help`,
    en wat de goedgekeurde schermen verder vragen. Na elke routewissel gaat de focus naar de kop van het scherm en
    verandert de `<title>`; foutschermen, tabbalk en wat de router bij een fout toont staan in beslissing 44.
17. **Eén API-client** (`js/api.js`) met alle paden als sjablonen in één tabel, relatief (`../api/v1/…`), zodat de app
    ook in een pad werkt. Bij elk schrijvend verzoek een `csrf-token`-header zoals Symfony's eigen
    `csrf_protection_controller.js` dat doet (vastgesteld 4). Een problem+json wordt een fout met `code` en
    veldfouten; een 401 gaat naar inloggen en wist de cache van de service worker, en na het inloggen komt de loper
    op de route waar die was (beslissing 44).
18. **Vertalingen** in `frontend/i18n/nl.json` en `en.json`; de taal komt uit `/config` en staat in `lang` op `<html>`.
    `TranslationKeysTest` controleert ook deze twee bestanden.
19. **Kleuren via CSSOM** (`document.documentElement.style.setProperty`), wat de CSP toestaat; donkere modus kiest de
    donkere varianten met `prefers-color-scheme`. Systeemlettertype, 18 px basis, `rem` overal.

### Ontbrekende velden

Elke wijziging gaat test eerst, met OpenAPI (afspraak 8), Hurl en de pariteitstest van de MCP-tool die dezelfde handler
gebruikt.

20. **`/staffing-gaps` krijgt `walkers`**: de `displayName` van elke actieve loper ("Avond · Joost"). Ook in
    `staffing_gaps` via MCP; een weergavenaam is geen contactgegeven. Het ontwerp toont soms alleen een voornaam
    ("Joost", "jij en Daan"); de API geeft de unieke weergavenaam ("Joost K."), en de frontend toont die zoals hij is.
    Alternatief: per open ronde `GET /rounds/{id}`; dat zijn N verzoeken op het startscherm, met telefoonnummers die
    het scherm niet nodig heeft.
21. **`/rounds` en `/me/rounds` krijgen `outcomeKind`** (`nothing_to_report`, `remarks`, `incident` of `null` zonder
    terugmelding), zodat kalender en Mijn rondes "Gelopen, geen bijzonderheden", "Incident gemeld" of "Nog geen
    terugmelding" tonen. Elk lid ziet de uitkomst al in `GetRound` (vastgesteld 7). `reported` blijft in `/me/rounds`.
    `/rounds` krijgt ook `walkers` (beslissing 20), voor de Lijst van de kalender; ook in `list_rounds` via MCP.
22. **`GET /rounds/{id}` krijgt `actions`**: de lijst van wat het vragende lid met deze ronde mag (`sign_up`,
    `withdraw`, `change`, `delete`, `cancel`, `report`, `comment`), uitgerekend met dezelfde Voters. Zo toont de
    frontend alleen knoppen die werken, zonder de regels te kopiëren (vastgesteld 9). Alternatief: de frontend rekent
    het zelf uit rollen en status; dan staat elke regel twee keer en loopt hij uit elkaar.
23. **De hint bij een notitie of opmerking is een vaste tekst** in de vertalingen, onder het veld en gekoppeld met
    `aria-describedby`: "Schrijf geen namen, kentekens of signalementen. Zag je iets strafbaars? Geef het direct door
    aan de politie.", gevolgd door de spoedtekst uit `/config`. Geen nieuwe instelling. Alternatief: een instelbare
    hint per taal (plan: "instelbare tekst"); de spoedtekst is al instelbaar en noemt de nummers.
24. **Tegenhangers in de oude app**, voor de loper:

    | Oude app (`templates/`) | Nieuw scherm |
    | --- | --- |
    | `security/login*`, `security/reset`, `security/token` | Inloggen, Code invullen, Welkom |
    | `security/account`, `password-change`, `permitted-change` | Mijn gegevens, Wachtwoord instellen, Bevestig dat jij het bent |
    | `page/home` | Start |
    | `walk/calendar`, `calendar-day`, `calender-new-round` | Kalender, Ronde plannen |
    | `walk/detail`, `round/detail` | Ronde (zes toestanden), Afgelopen ronde, Ronde wijzigen |
    | `walk/walked`, `walk/result-form`, `result/modal*`, `result/inline` | Mijn rondes, Resultaat melden, Opmerking |
    | nieuw | Meldingen, Koppelingen, Mijn activiteit, Hulp en spoed, Ronde ging niet door |

    `member/list` vervalt voor de loper (beslissing 43). De rest (`round/list`, `round/change-form` voor elke ronde,
    `member/form`, `user/*`, `result/list`, `config/*`) hoort bij fase 5b.

### Toegankelijkheid en oudere toestellen

25. **Tikdoelen en tekst volgen het ontwerp**: 18 px basis, knoppen voor hoofdacties 52 px hoog, andere tikdoelen
    minstens 44 px (WCAG vraagt 24).
26. **Op 320 px breed** moet elk scherm zonder horizontaal scrollen werken, ook al is het ontwerp op 390 getekend; de
    browsertests controleren beide.
27. **Ondergrens Safari 15.0.** Safari 15.0 mist wat 15.4 en later brachten: `<dialog>`, `Array.prototype.at()`,
    `findLast()`, `structuredClone()`, `Object.hasOwn()`, `:has()`, `:focus-visible`, `dvh`/`svh`, `inert` (15.5),
    container queries (16.0), import maps, `adoptedStyleSheets`, `ElementInternals` (`attachInternals()`, eigen
    formuliervelden) en `static {}`-blokken in een klasse (alle vier 16.4), en CSS nesting. Eigen code gebruikt dat
    niet: de onderbladen in het ontwerp ("Afmelden bevestigen", "Ronde ging niet door") worden een eigen
    bevestigingsblok, geen `<dialog>`; `:focus` in plaats van `:focus-visible`; `vh` met een terugval; een
    formuliercomponent rendert een gewoon `<input>` in de light DOM (beslissing 8) in plaats van zelf een veld te zijn.
    Lit zelf vraagt alleen custom elements, shadow DOM en `<template>`, die Safari al sinds 10.1 kent, en valt zonder
    `adoptedStyleSheets` terug op een `<style>`-element (vastgesteld 18).
    Zo wordt iOS 15 bewaakt zonder toestel: `FrontendSourceTest` (PHPUnit) zoekt de namen hierboven in `frontend/` en
    faalt erop, en `acorn` controleert de syntax in CI tegen ES2021 (dat vangt ook `static {}`, ES2022). Er is geen test
    met de hand op een iPhone met iOS 15 (besloten op 18 november 2026): CI heeft geen Safari 15 (WebKit in Playwright
    is de nieuwste), en een dienst als BrowserStack valt af (account, externe dienst). Wat dit niet vangt, is een fout
    in Safari 15 zelf bij iets wat het wel kent; dat risico blijft, en het wordt klein gehouden door op iOS 15 geen
    service worker te draaien (beslissing 32). Alternatief: ondergrens 15.4, met de melding "Werk je iPhone bij"; elke iPhone
    met iOS 15 kan gratis naar 15.8, maar niet elke loper werkt bij.
28. **Te oude browser**: `<script nomodule src="unsupported.js">` (ES5) zet de tekst van het scherm "Browser te oud" in
    de pagina. Ook een `<noscript>`-tekst.
29. **Browsertests in CI**, een nieuwe job "Browser" naast Checks en Database:
    - MariaDB-container, migraties, `app:fixtures:load test`, en de PHP-server met een router
      (`tests/browser/server.php`) die `frontend/` op `/app/` serveert met de headers uit `frontend/.htaccess`, en
      `/api/` doorgeeft aan `public/index.php`;
    - Playwright in Chromium, WebKit en Firefox, op 320 × 568, 360 × 740 en 390 × 844, licht en donker. Dat zijn de
      drie onafhankelijke browser-engines: Chromium (Chrome, Edge, Samsung Internet), WebKit (Safari en elke browser
      op iOS) en Gecko (Firefox, ook op Android). Firefox kost geen nieuw pakket, alleen een browser meer in CI en
      een langere job; zonder die browser vangt niets een fout die alleen in Gecko optreedt, terwijl het plan Firefox
      op de computer belooft. 320 is de breedte van de iPhone SE (1e generatie, iOS 15) en wat WCAG voor reflow vraagt
      (1280 px op 400 % zoom); 360 is de gangbare Android-breedte; 390 de breedte van het ontwerp. Tablet en desktop
      (768 en 1280) komen in fase 5c;
    - `@axe-core/playwright` op elk scherm en elke toestand (fout in een veld, bevestiging open, melding na een
      actie), tags `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa`, contrastregel aan; elke overtreding faalt;
    - wat axe niet ziet, als eigen test: de drie opdrachten uit het plan met alleen Tab, Enter en spatie; focus
      zichtbaar en niet onder de kop of de navigatie onderaan (2.4.11); tikdoelen uit beslissing 25; geen horizontaal
      scrollen op 320 px en met tekst op 200 %; een `aria-live`-melding na elke actie; `lang` op `<html>`;
    - een iOS-15-verzoek nagespeeld: zonder `Origin` en `Sec-Fetch-Site`, en toch aangemeld (vastgesteld 4);
    - elke CSP-overtreding (`securitypolicyviolation`) en elke consolefout faalt de test;
    - `acorn` controleert elk JavaScript-bestand tegen ES2021, `unsupported.js` tegen ES5.
    Geen geheimen, draait op elke pull request. Lokaal optioneel (`npm ci` in `tests/browser`), niet op de server.
30. **Met de hand alleen als de ontwikkelaar dat wil** (besloten op 18 november 2026): een checklist in
    `docs/testing.md` (alleen toetsenbord, VoiceOver op een iPhone, NVDA op Windows, het hoge contrast van Windows
    met `forced-colors`, 400 % zoom) als hulpmiddel, geen
    voorwaarde voor een merge of release. Wat telt, zijn de standaarden en de tests in CI (plan, Werkwijze). Geen
    iPhone met iOS 15 (beslissing 27).

### Beveiligingsheaders voor `frontend/`

31. **`frontend/.htaccess`** met `Header always set`:
    - `Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:;
      connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'` zoals het plan, aangevuld met
      `object-src 'none'`, `manifest-src 'self'` en `worker-src 'self'` (alle drie vallen nu terug op `default-src`;
      expliciet zegt wat de bedoeling is);
    - `Permissions-Policy: camera=(), microphone=(), geolocation=()` zoals het plan; U7 en U9 zetten er later `self`
      neer;
    - daarnaast, als bij de API: `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`,
      `Cross-Origin-Opener-Policy: same-origin`;
    - compressie met `mod_deflate` voor HTML, CSS, JavaScript, JSON en het manifest; dat haalt CSS en JavaScript
      ongeveer 70 tot 80 % kleiner, zonder buildstap. Geen minificatie van eigen code: na compressie scheelt die nog
      een paar KB, en hij vraagt een buildstap of een tweede, gegenereerde kopie die kan afwijken. Lit komt al
      geminificeerd. `AppShellSizeTest` meet de grootte na gzip, dus een te zware shell valt op;
    - `Cache-Control: no-cache` op alles (zonder buildstap hebben bestanden geen hash in de naam, dus de browser vraagt
      met een ETag na; offline helpt de service worker);
    - `X-Robots-Tag: noindex, nofollow` (beslissing 35).
    HSTS zet de API al voor de hele host (`HSTS_MAX_AGE`), dus niet nog eens hier. `FrontendHeadersTest` leest
    `.htaccess` en eist precies deze headers, zonder `'unsafe-inline'` of `'unsafe-eval'`; de browsertests draaien
    achter dezelfde headers. Of Apache ze op een echte host zet, controleert de installer in fase 6b.

### PWA (na de proef)

32. **Service worker `sw.js` in `app/`**, scope `app/` (fase 3, beslissing 13).
    - **Niet op iOS 15** (besloten op 18 november 2026): installeren en offline worden daar niet ondersteund. De app
      registreert de service worker alleen als `HTMLScriptElement.supports?.('importmap')` waar is (Safari 16.4,
      Chrome 89, Firefox 108); dat sluit precies Safari 15.x uit, zonder te kijken naar de user agent. Op iOS 15 werkt
      de app dus als gewone website: zonder bereik toont hij `error-offline` (beslissing 44), niet `start-offline`.
      Waarom: offline op iOS 15 is niet te testen zonder toestel (beslissing 27), Safari wist de opslag van een website
      na 7 dagen zonder gebruik (behalve van een app op het beginscherm), en een kapotte service worker op iOS 15 kan
      een oude versie van de app vasthouden. Een browsertest haalt `HTMLScriptElement.supports` weg en controleert dat
      de app zonder service worker werkt en zonder bereik `error-offline` toont. Wat iOS 15 wel heeft: alles online, en
      "Zet op beginscherm" opent de site zonder browserbalk.
    - **App-shell**: HTML, CSS, JavaScript, vertalingen en Lit staan in de cache, zodat de app direct opent, ook
      zonder bereik. Bij elke start vraagt de browser `sw.js` opnieuw op. `sw.js` draagt een versie: de SHA-256 over
      alle bestanden van de shell. Is iets veranderd, dan is `sw.js` anders, haalt de nieuwe service worker de
      veranderde bestanden één keer op en toont de app "Nieuwe versie beschikbaar, vernieuwen", nooit midden in een
      formulier. Zonder verandering gaat er alleen `sw.js` over de lijn. `ServiceWorkerVersionTest` rekent de versie
      na en faalt als iemand een bestand wijzigt zonder `composer frontend:version`.
    - **Gegevens** (de API) altijd eerst van het netwerk; alleen zonder bereik uit de cache, met de melding uit het
      ontwerp en de tijd van de laatste keer ophalen. In de cache: `GET /me/rounds`, `GET /rounds` en
      `GET /staffing-gaps`.
    - **Namen offline, besloten op 18 november 2026: wel bewaren**: `/rounds` en `/staffing-gaps` bevatten de weergavenamen van wie meeloopt
      (beslissing 20), en "Start, offline" toont ze (vastgesteld 15). Het plan zegt "alleen de eigen rondegegevens;
      nooit ledenlijsten". Een naam als "Joost K." bij een ronde is geen ledenlijst en geen
      contactgegeven, en de cache gaat weg bij uitloggen en bij elke 401. Wat er overblijft op een verloren telefoon
      die nog ingelogd is: voor een paar weken welke weergavenamen wanneer lopen; dat ziet de vinder ook in de app
      zelf.
    - **Nooit in de cache**: `/rounds/{id}` (telefoon), `/members`, `/me`, `/config`, `/me/tokens`, `/admin/`,
      `/auth/`.
    - **De initialen** voor het rondje rechtsboven (beslissing 41) bewaart de app na het inloggen in `localStorage`:
      alleen de twee letters, gewist met de cache bij uitloggen en bij elke 401 (besloten op 19 december 2026). Zo
      staat het rondje er ook zonder bereik, op `start-offline` en op `error-offline`, ook op iOS 15 zonder service
      worker. `/me` zelf, met e-mailadres, telefoon en toestemming, blijft buiten de cache. Alternatief: geen rondje
      zonder bereik; dan verandert de bovenbalk van een scherm met het bereik, en is de weg naar Mijn account weg.

### Overige tests

33. PHPUnit, in `composer check`, zonder Node:
    - `VendoredLibraryTest` (beslissing 7);
    - `FrontendSourceTest`: geen `<script>` zonder `src`, geen `style=`-attribuut, geen `on…=`-attribuut in HTML,
      geen namen uit beslissing 27, geen `console.` in `frontend/js/` (een vergeten `console.log` zet het id of de
      gegevens van een lid in de console van elk toestel; de browsertests vangen alleen consolefouten);
    - `FrontendHeadersTest` (beslissing 31);
    - `AppShellSizeTest`: de shell (HTML, CSS, JS en Lit) samen onder 100 KB met gzip;
    - `ServiceWorkerVersionTest` (beslissing 32), vanaf T12;
    - `FrontendApiContractTest` (regel 6): elk pad uit de tabel in `js/api.js` staat in de OpenAPI-spec met dezelfde
      methode;
    - `TranslationKeysTest` ook over `frontend/i18n/`.

### Schermen in aanbouw

34. **Privacyverklaring, Toegankelijkheidsverklaring en Handleiding voor lopers zijn in deze fase een scherm "in
    aanbouw"** (besloten op 18 november 2026; de toegankelijkheidsverklaring en de schermen zonder inloggen op 19
    december 2026), want hun tekst heeft nog geen bron. Het ontwerp in het canvas (`privacy`, `handbook`) is de maat
    voor de fase die de tekst levert. De routes `#/privacy`, `#/accessibility` en `#/handbook` bestaan en tonen het
    goedgekeurde scherm `under-construction`: de titel van het scherm, een korte uitleg in B1 uit de vertalingen (nl
    en en) en een weg terug, zodat elke link op een werkend scherm uitkomt. Geen kapotte link: de browsertests volgen
    elke link naar `#/…` op elk scherm en falen als een link op Pagina niet gevonden uitkomt (beslissing 44).
    - **Waar de links staan**: Privacyverklaring op Inloggen (alleen met `privacyUrl`, zie hieronder) en in Mijn
      account, Toegankelijkheidsverklaring in Mijn account (beslissing 41), de Handleiding op Hulp en spoed.
    - **Naar de verklaring van de vereniging**: "Privacyverklaring" opent `privacyUrl` en "Toegankelijkheidsverklaring"
      `accessibilityUrl` uit `/config` als de beheerder die instelde (alleen `https`, door `ChangeSettings`
      gecontroleerd), in een nieuw tabblad met `rel="noopener"`, zodat de app open blijft; alleen zonder die URL gaat
      de link naar `#/privacy` of `#/accessibility`. Wie in Mijn gegevens persoonsgegevens invult, moet de
      privacyverklaring kunnen lezen (AVG, artikel 13); een scherm in aanbouw volstaat daarvoor alleen zolang er geen
      verklaring is ingesteld.
    - **Zonder inloggen geen link naar een scherm in aanbouw**: In aanbouw heeft een link naar Hulp en spoed, en die
      werkt pas na inloggen (beslissing 44). Op de schermen zonder inloggen staat "Privacyverklaring" er dus alleen
      als `privacyUrl` is ingesteld, en de Handleiding in deze fase niet. Staat zo'n link in een goedgekeurd scherm
      zonder inloggen, dan laat de app hem weg; het canvas zegt dat in een notitie (prompt O). Alternatief: een eigen
      versie van In aanbouw zonder inloggen, met de twee regels onderaan uit beslissing 44; dat is een scherm meer
      om goed te keuren voor een link die verdwijnt zodra de tekst er is.
    - **Tests**: met `privacyUrl` en `accessibilityUrl` wijzen de links daarheen, zonder naar `#/privacy` en
      `#/accessibility`; zonder inloggen en zonder `privacyUrl` staat er geen link Privacyverklaring, en zonder
      inloggen nergens een link naar `#/handbook`. Wie zonder inloggen `#/privacy`, `#/accessibility` of
      `#/handbook` opent, komt op Inloggen en daarna op die route (beslissing 44); ook daarvoor een browsertest.

### Zoekmachines

35. **Geen toegang voor zoekmachines** (besloten op 18 november 2026). De app is alleen voor leden: zonder inloggen is
    er niets te vinden, en een vindbare inlogpagina laat alleen zien welke vereniging de app gebruikt.
    - `public/robots.txt` met `User-agent: *` en `Disallow: /`, zodat een crawler niets opvraagt. Dat werkt alleen
      als de app op de root van de host staat: in een submap leest een crawler `/robots.txt` van de host, en dat
      bestand is van de hoster.
    - Daarom ook `X-Robots-Tag: noindex, nofollow` op elk antwoord, ook in een submap: in `frontend/.htaccess`
      (beslissing 31) en in `ApiSecurityHeaders` voor `/api/`.
    - Grens: een crawler die `Disallow` volgt, ziet de header niet, en een adres waar ergens openbaar naar gelinkt
      wordt, kan dan als kale link zonder inhoud in de zoekresultaten komen. Een link uit een mail is niet openbaar.
      `robots.txt` is een verzoek, geen slot: de toegang zelf regelt het inloggen.
    `FrontendHeadersTest` en `ApiSecurityHeadersTest` eisen de header; `RobotsTxtTest` eist `Disallow: /`.

### Actuele gegevens en beweging

36. **Terug in de app haalt het scherm zijn gegevens opnieuw op** (besloten op 21 november 2026). Een app op het
    beginscherm blijft uren in het geheugen staan; zonder nieuwe gegevens toont Start nog "Maatje nodig" bij een ronde
    die al vol is. Bij `visibilitychange` naar zichtbaar en bij `pageshow` met `persisted` (terug uit de cache van de
    browser, ook op iOS 15) vraagt het huidige scherm zijn gegevens opnieuw op als de laatste keer ophalen langer dan
    een minuut geleden is. Nooit midden in een formulier: wat de loper invulde, blijft staan. Zonder bereik blijft het
    scherm staan met de melding en de tijd van de laatste keer ophalen (beslissing 32). Een browsertest wijzigt een
    ronde via de API, zet de klok een minuut vooruit, stuurt `visibilitychange` en eist het nieuwe scherm; een tweede
    test eist dat een half ingevuld formulier blijft staan.
37. **Geen vaste wachttijd bepaalt wat een scherm toont, en beweging volgt `prefers-reduced-motion`** (besloten op 21
    november 2026). De toestand van een scherm volgt uit het antwoord van de API of uit een handeling van de loper,
    nooit uit `setTimeout`: op een trage telefoon lopen een vaste wachttijd en de echte toestand uit elkaar. Een timer
    mag twee dingen (besloten op 19 december 2026):
    - een melding zonder knop laten verdwijnen ("Aangemeld voor ronde 21:00"). Wat die zegt, staat ook op het scherm
      zelf ("Je loopt mee"), en `role="status"` leest hem voor (WCAG 4.1.3);
    - een venster opnieuw uitrekenen dat aan de klok hangt (beslissing 46). De toestand volgt dan uit de gegevens van
      de API en de klok, niet uit een wachttijd na een handeling.
    Een melding met een knop ("Afgemeld. Ongedaan maken", "Nieuwe versie beschikbaar, vernieuwen") verdwijnt nooit
    vanzelf: hij blijft staan tot de loper iets anders doet of naar een ander scherm gaat. Verdwijnt hij na een paar
    seconden, dan is dat in onze lezing een tijdslimiet op een handeling, waarvoor WCAG 2.2.1 (niveau A) een manier
    vraagt om die uit te zetten of te verlengen; zonder limiet speelt die vraag niet. Een browsertest met een vaste klok eist dat een
    melding met een knop na een minuut nog staat.
    Overgangen en animaties staan in `app.css` binnen `@media (prefers-reduced-motion: no-preference)`, zodat ze bij
    `reduce` niet bestaan. WCAG vraagt dit pas op AAA (2.3.3), axe-core controleert het niet, en het kost één
    mediaquery. Een browsertest met `emulateMedia({ reducedMotion: 'reduce' })` eist op elk scherm een
    `transition-duration` en `animation-duration` van 0 op elk element.

### Gemaakt via een AI-app

38. **Een terugmelding of opmerking die via MCP is gemaakt, toont "via een AI-app"** (besloten op 25 november 2026).
    Het kanaal staat nu alleen in het auditlog; wie in Ronde een terugmelding leest, ziet niet dat een AI-app de
    tekst schreef, ook al bevestigde de loper hem. Dat telt als een terugmelding vreemd klinkt. `RoundReport` en
    `RoundComment` krijgen een eigen veld `channel` (de `Channel` uit `ExecutionContext`, gevuld door de handler),
    met een migratie die een kolom toevoegt; bestaande regels krijgen `null` en tonen geen label. `GET /rounds/{id}`
    geeft `channel` bij de terugmelding en bij elke opmerking, ook voor `web` en `api`; de frontend toont alleen bij
    `mcp` een label, met de tekst uit de vertalingen ("via een AI-app", "via an AI app"), naast auteur en tijd, in
    de stijl van de bestaande labels. Alternatief: het kanaal per regel uit het auditlog opzoeken; dan leest Patrol
    uit Audit voor elke ronde, en bestaande lijsten worden een extra zoekvraag per terugmelding.

### Koppelingen

39. **Een nieuwe koppeling verloopt standaard na 90 dagen** (besloten op 25 november 2026). Het veld voor de
    vervaldatum staat bij openen op vandaag plus 90 dagen; de loper kan een andere datum kiezen tot het maximum van
    365 dagen dat de API afdwingt (`ApiToken::MAXIMUM_LIFETIME_IN_DAYS`). Een token dat een AI-client of script
    bewaart, is na een kwartaal vanzelf onbruikbaar als het lid het vergeet in te trekken. De API verandert niet:
    `expiresAt` blijft verplicht. Alternatief: het maximum als standaard; dan blijft een vergeten token een jaar
    geldig. Achtergrond: `docs/plans/phase-4-misuse-guards.md` (beslissing 6).
40. **Koppeling gemaakt zegt dat er een mail komt** (besloten op 26 november 2026). Bij elke nieuwe koppeling mailt de
    app het lid naam, rechten en vervaldatum, zonder code en zonder link (`docs/plans/phase-4-misuse-guards.md`,
    beslissing 4). Het scherm `integration-created` zegt dat erbij, onder de code: "Je krijgt hierover ook een mail." Zo
    schrikt een lid niet van een mail over een koppeling die het zelf maakte. De mail noemt de koppeling een token
    ("Trek het token in bij Mijn account → Koppelingen"): in teksten over een AI-app via MCP is "token" de uitzondering
    uit `docs/writing.md`, en de mail noemt het pad dat het lid ziet (Mijn account → Koppelingen, beslissing 41).
    Alternatief:
    geen zin op het scherm; dan leest het lid de mail pas als het al twijfelt.

### Account

41. **Mijn account zit achter het rondje met initialen rechtsboven, en `#/account` opent het** (besloten op 26
    november 2026, rechtsboven op 28 november 2026). Rechtsboven in de bovenbalk van elk scherm waar de loper is
    ingelogd staat een rondje met de initialen van de loper, als link naar `#/account`, met "Mijn account" als naam
    voor schermlezers en een tikvlak van minstens 44 × 44 px. Het scherm heet "Mijn account": een lijst met
    Mijn gegevens, Meldingen, Koppelingen, Mijn activiteit, Hulp en spoed, Privacyverklaring,
    Toegankelijkheidsverklaring (beslissing 34) en Uitloggen (geen Lopers, beslissing 43), met onderaan de versie van
    de app (beslissing 42). De navigatie onderaan heeft geen
    tabblad voor Mijn account (beslissing 44). De onderdelen staan onder `#/account/…`: `#/account/details`,
    `#/account/notifications`, `#/account/integrations`, `#/account/activity`. Zo opent de link `app/#/account` in een
    mail die al verstuurd is het scherm dat de mail noemt, zonder doorverwijzing. De mails en schermen wijzen het pad
    met de naam van het scherm: de mail over een ronde die een loopmaatje zoekt (`BuddyNeededMail`) zegt "Zet het dan
    uit bij Mijn account → Meldingen" ("under My account → Notifications") en linkt naar
    `app/#/account/notifications`; de mails over een token zeggen "Trek het token in bij Mijn account → Koppelingen"
    ("under My account → Integrations"), zonder link; `set-password` zegt "Later instellen kan via Mijn account →
    Mijn gegevens.". De bestandsnaam `more` in het canvas blijft.
    Alternatieven: een tabblad Account onderaan, en een bel voor Meldingen rechtsboven. Een tabblad Account maakt
    het rondje dubbel en de tabbalk voller voor een scherm dat de loper zelden opent. Een bel leest als een inbox met
    ongelezen berichten, met een teller; Meldingen is een schakelaar voor mails, en de app heeft geen berichten om te
    lezen tot pushmeldingen (U4). Een pad als "rechtsboven bij je initialen → Meldingen" is concreter, maar te lang
    voor een mail en klopt niet meer zodra de bovenbalk verandert; de naam "Mijn account" staat als kop op het scherm.
42. **De versie onderaan Mijn account komt uit de git-tag** (besloten op 26 november 2026). Een getagde commit op
    `main` heet naar zijn tag (`v4.0.0`); elke andere build naar de nieuwste releasetag met de korte hash van de
    commit als build-metadata (`v4.0.0+74466b0`), en vóór de eerste tag `v0.0.0+<hash>`. De nieuwste tag in de hele
    repo (`git tag --list 'v*' --sort=-v:refname`), niet de dichtstbijzijnde: een releasetag staat op de merge commit
    in `main`, die niet terugkomt in `develop`, dus `git describe` zou op `develop` een oude tag noemen.
    - **Bij het bouwen, nooit tijdens het draaien**: shared hosting heeft geen `.git` en geen `exec`. Het script
      `tools/write-version.php` (zonder afhankelijkheden) schrijft de versie in `VERSION` in de root, dat git
      negeert. De release-workflow van fase 6b draait het vóór het zippen; lokaal draait het als Composer-hook op
      `post-autoload-dump`, dus daar kan de versie een paar commits achterlopen tot de volgende `composer install`.
    - **`AppVersion`** leest `VERSION`; zonder bestand is de versie `unknown`, nooit een fout.
    - **Alleen voor een ingelogd lid**: `GET /config` geeft `version` in het deel dat alleen een ingelogd lid krijgt,
      naast `contact` en `group`. Een openbaar versienummer zegt een aanvaller precies welke bekende kwetsbaarheid
      een installatie die nog niet bijwerkte heeft.
43. **De loper heeft geen scherm Lopers** (besloten op 26 november 2026). Mijn account toont Mijn gegevens, Meldingen,
    Koppelingen, Mijn activiteit, Hulp en spoed, Privacyverklaring, Toegankelijkheidsverklaring en Uitloggen, met
    de versie onderaan (beslissing 42). Wie met je meeloopt staat met naam en telefoon (bij toestemming) bij de
    ronde (vastgesteld 8), en de coördinator staat bij Hulp en spoed; voor die twee momenten heeft een loper de lijst
    niet nodig. Zo ziet een loper alleen de telefoonnummers van wie met hem loopt, niet die van de hele groep. De oude app had wel een ledenlijst
    voor lopers (`member/list`); dat vervalt.
    - **`GET /members` blijft** zoals fase 2 hem bouwde: de API verandert niet, en de coördinator kan hem in fase 5b
      gebruiken. De frontend roept hem in deze fase niet aan.
    - **Canvas**: de link naar Lopers gaat uit `more`, en het scherm `walkers` gaat van de pagina Mobile. Mee in de
      prompt die het canvas naar Account omzet (beslissing 41).
    - **Alternatieven**: Lopers onder Account in een eigen groep, een vijfde tabblad, of een link bij Hulp en spoed.
      Onder Account gaat het niet over je eigen account, een tabblad maakt de navigatie drukker voor iets wat zelden
      nodig is, en Hulp en spoed moet kort blijven.

### Navigatie en foutschermen

44. **De tabbalk blijft staan, ook op een foutscherm, en elk foutscherm heeft dezelfde opbouw** (besloten op 28
    november 2026).
    - **Tabbalk** (Start, Kalender, Mijn rondes): op de drie hoofdschermen, op Mijn account, op de schermen
      daaronder (een ronde, de onderdelen van Mijn account) en op elk doodlopend scherm, zolang de loper is ingelogd.
      Actief is het tabblad van de route. Een ronde (`#/rounds/<id>`) opent vanuit Start, Kalender en Mijn rondes;
      daar is het tabblad actief waar de loper vandaan kwam. Op een doodlopend scherm geldt hetzelfde. Mijn account
      en alles daaronder (In aanbouw vanuit Mijn account ook) hebben geen tabblad; daar is geen tabblad actief. Is de
      herkomst onbekend (een link uit een mail, de app net geopend), dan is geen tabblad actief en draagt geen
      tabblad `aria-current`; een gok zou de loper een plek tonen waar die niet was.
    - **Geen tabbalk** op een modaal scherm: Ronde plannen, Ronde wijzigen, Resultaat melden, Afmelden bevestigen,
      Ronde ging niet door, Opmerking toevoegen en Bevestig dat jij het bent. Die sluiten met één "Annuleren",
      bovenaan op de plek van "Terug"; onderaan staat alleen de hoofdknop. Ronde ging niet door is net als Afmelden
      bevestigen een bevestiging (beslissing 27), en Bevestig dat jij het bent is een stap vóór een gevoelige actie,
      waarna de loper terugkomt waar die was (besloten op 19 december 2026). Ook geen tabbalk zolang de loper niet is
      ingelogd: Inloggen, Code invullen, Welkom, Wachtwoord instellen en Browser te oud.
    - **Bovenbalk**: rechtsboven het rondje met initialen naar Mijn account (beslissing 41), op elk scherm waar de
      loper is ingelogd. Hulp en spoed staat in de bovenbalk alleen tijdens een ronde (beslissing 46), en verder in
      de lijst van Mijn account en op de doodlopende schermen.
    - **Zonder inloggen** is er geen bovenbalk en geen Hulp en spoed: contact en groep krijgt alleen een ingelogd lid
      (beslissing 42). Elk scherm zonder inloggen heeft onderaan, op dezelfde plek en in deze volgorde, "Lukt het
      niet? Vraag het je coördinator." en "Spoed of gevaar? Bel direct 112.", als gewone tekst: zonder inloggen staat
      er geen belknop op het scherm, ook niet voor 112. Een belknop is snel per ongeluk aangetikt, en wie een scherm
      zonder inloggen opent, is nog geen lid van wie we weten wie het is; de belknop is er voor een ingelogde loper.
    - **Knoppen van een ronde** (onder meer Resultaat melden en Afmelden) staan in een vaste balk direct boven de
      tabbalk; de inhoud scrolt erachter. Met de tabbalk erbij is een ronde langer dan 844 px, en anders staat de
      belangrijkste actie onder de vouw. `scroll-padding-bottom` houdt een element met focus boven de twee balken
      (WCAG 2.4.11).
    - **Doodlopende schermen**: Pagina niet gevonden, Ronde niet gevonden, Geen toegang, Er ging iets mis (ook zonder
      bereik) en In aanbouw. Elk heeft dezelfde opbouw: de kop (`h1`), een illustratie als versiering
      (`aria-hidden`), een korte uitleg in B1 (wat er aan de hand is, dan wat de loper kan doen), één hoofdknop, een
      link naar Hulp en spoed en de regel "Spoed of gevaar? Bel direct 112.". Een woordgrap mag hier, en alleen
      hier (`docs/writing.md`). De hoofdknop:

      | Scherm | Hoofdknop |
      | --- | --- |
      | Pagina niet gevonden, Ronde niet gevonden, Geen toegang | "Naar Start" |
      | Er ging iets mis | "Opnieuw proberen" |
      | In aanbouw | "Terug"; zonder vorige pagina in de app naar Start |

      Eén component met de gedeelde opbouw en per toestand een eigen scherm; In aanbouw krijgt de naam van de pagina
      mee als eigenschap en toont die in de kop en in `<title>`.
    - **Router**:

      | Wat gebeurt er | Wat de loper ziet |
      | --- | --- |
      | Route die de router niet kent | Pagina niet gevonden, binnen de app met bovenbalk en tabbalk |
      | Route die nog niet gebouwd is | In aanbouw, met de naam van de pagina |
      | 401 van de API | Opnieuw inloggen (beslissing 17); na het inloggen de route waar de loper was |
      | 403 van de API | Geen toegang |
      | 404 van de API bij laden | Ronde niet gevonden |
      | 5xx van de API bij laden | Er ging iets mis |
      | Geen bereik, met gegevens in de cache | Het scherm met de melding Geen verbinding (beslissingen 32 en 36) |
      | Geen bereik, zonder gegevens in de cache | Er ging iets mis, met een tekst die zegt dat er geen bereik is |
      | 5xx bij opslaan | Het formulier blijft staan met wat de loper invulde, met de fout bovenaan |
      | Geen bereik bij opslaan | Het formulier blijft staan met wat de loper invulde, met de melding Geen verbinding |

      De route na het inloggen komt alleen uit de hash van de app (`#/…`); een andere waarde wordt Start, zodat een
      link niet naar een andere site kan sturen.
    - **Focus en titel**: na elke routewissel, en als een scherm na het laden een foutscherm wordt, gaat de focus naar
      de `h1` (met `tabindex="-1"`); bij de eerste keer laden niet. `<title>` begint met de naam van het scherm, op een
      foutscherm met de fout ("Ronde niet gevonden"). De meldingen Geen verbinding en Nieuwe versie beschikbaar pakken
      geen focus en staan in een element met `role="status"`.
    - **Bronnen**: [Apple HIG, Tab bars](https://developer.apple.com/design/human-interface-guidelines/tab-bars),
      [USWDS, 404 page](https://designsystem.digital.gov/templates/404-page),
      [CMS, 404 page guidance](https://design.cms.gov/patterns/404-page-guidance/),
      [GOV.UK, Page not found pages](https://design-system.service.gov.uk/patterns/page-not-found-pages) en
      [GOV.UK, WCAG 2.2](https://design-system.service.gov.uk/accessibility/WCAG-2.2).
    - **Tests**: een browsertest per regel uit de tabel van de router, met de focus op de `h1` en de juiste
      `<title>`; een ronde vanuit Kalender heeft Kalender actief, Mijn account en In aanbouw vanuit Mijn account
      geen tabblad, een ronde of doodlopend scherm uit een mail geen tabblad; een modaal scherm en een scherm zonder inloggen hebben
      geen tabbalk; een scherm zonder inloggen heeft de twee regels onderaan; de knoppen van een ronde staan op
      844 px hoog in beeld; een route na het inloggen buiten `#/` opent Start.
    - **Canvas**: tabbalk zonder actief tabblad op Pagina niet gevonden, Ronde niet gevonden, Geen toegang en Er ging
      iets mis, en tabbalk op de schermen van een ronde; "Annuleren" op de modale schermen; de hoofdknoppen uit de
      tabel (prompt I); de schermen zonder inloggen en de vaste balk van een ronde (prompt J); de bovenbalk, de
      tabbalk met drie tabbladen en Hulp en spoed tijdens een ronde (prompt M); de modale schermen Ronde ging niet door
      en Bevestig dat jij het bent (prompt O). Een scherm dat daardoor verandert, gaat in het canvas naar
      "· concept" en in `docs/design/walker/mobile/README.md` naar "draft".
    - **Alternatieven**: geen tabbalk op een scherm met "Terug", en "Terug" als hoofdknop op elk foutscherm. Zonder
      tabbalk ziet de loper niet in welk deel van de app die is, en een ronde uit een mail heeft geen vorige pagina in
      de app, zodat "Terug" de app verlaat. Geen bereik zonder cache als eigen scherm `no-connection` geeft één naam
      aan twee dingen: dat is al de melding onder de bovenbalk. Ronde niet gevonden voor elke onbekende route noemt
      een ronde waar het om een pagina gaat. Een eigen scherm voor een onbekende route geeft niets prijs: de routes
      staan in de JavaScript van de app, die iedereen kan ophalen.

45. **In de spoedtekst worden alleen 112, 0900-nummers en 14 met een netnummer een belknop** (besloten op 28
    november 2026). De spoedtekst is platte tekst die de beheerder kan aanpassen (vastgesteld 5); Hulp en spoed maakt
    daarin alleen deze nummers belbaar:

    | Patroon | Voorbeeld | Link |
    | --- | --- | --- |
    | `112` als los woord | "Bel 112." | `tel:112` |
    | `0900` met het nummer erachter, met of zonder streepje of spatie | "0900-8844" | `tel:09008844` |
    | `14` met een netnummer erachter, met of zonder spatie | "14 020" | `tel:14020` |

    `14` zonder netnummer is geen nummer om te bellen ("bel 14 en het netnummer van je gemeente" in de
    standaardtekst) en blijft tekst. Elk ander getal ook: een datum, een huisnummer of een privénummer in de tekst
    wordt geen knop die je per ongeluk aantikt. De knop wordt in de DOM opgebouwd (geen `innerHTML`), met een
    `href` van alleen `tel:` en cijfers. Alleen op schermen waar de loper is ingelogd (beslissing 44). Een browsertest
    op de herkenning met de standaardtekst in `nl` en `en` en met getallen die tekst moeten blijven.

46. **Hulp en spoed staat in de bovenbalk alleen tijdens een ronde** (besloten op 28 november 2026). Snel hulp
    nodig heeft een loper als er onderweg iets gebeurt; de rest van de tijd is een knop rechtsboven op elk scherm
    ruis, en Hulp en spoed staat dan in de lijst van Mijn account.
    - **Tijdens een ronde** betekent: de loper staat op de ronde, de ronde is niet afgelast (`status` is niet
      `cancelled`), er is nog geen terugmelding (`report` is leeg), en het is tussen 15 minuten vóór `startsAt` en
      4 uur erna. Een ronde heeft geen eindtijd; 15 minuten ervoor is als de lopers bij het startpunt verzamelen, en
      4 uur erna is ruim langer dan een ronde duurt, zodat een vergeten terugmelding de knop niet blijft tonen.
    - **Op het scherm van die ronde** staat "Hulp en spoed" (icoon en tekst) in de bovenbalk, links van het rondje
      met initialen, als link naar `#/help`; op elk scherm van een ronde op dezelfde plek (WCAG 3.2.6). Onder
      360 px breed toont de knop alleen het icoon, met "Hulp en spoed" als naam voor schermlezers; anders past de
      bovenbalk niet naast de naam van de groep. Buiten het venster, of voor een loper die niet op de ronde staat,
      is er geen knop. Niet in de vaste balk van de ronde: daar staat Afmelden, en een spoedknop ernaast is snel
      per ongeluk aangetikt.
    - **Op Start** staat tijdens een ronde bovenaan een kaart "Je loopt nu een ronde" met tijd en startpunt, als
      link naar die ronde; bij twee rondes in het venster de vroegste. Start zelf krijgt geen knop Hulp en spoed.
    - **Gegevens**: geen nieuw veld. Het scherm Ronde rekent het venster uit met `startsAt`, `status`, `walkers` en
      `report` uit `GET /rounds/{id}` en de eigen `id` uit `GET /me`; Start met `startsAt`, `status` en `reported`
      uit `GET /me/rounds` (`view=all` met `from` 4 uur vóór en `to` 15 minuten na nu; een ronde die over 15 minuten
      begint staat nog in `upcoming`, een begonnen ronde in `to_report`). Het venster volgt de klok van de telefoon
      en wordt opnieuw berekend als de app weer zichtbaar wordt (`visibilitychange`) en elke minuut zolang het scherm open is.
    - **Tests**: browsertests met een vaste klok: 16 minuten vóór de start geen knop en geen kaart, 15 minuten
      ervoor wel, 4 uur na de start niet meer; niet na een terugmelding, niet bij een afgelaste ronde en niet voor
      een loper die niet op de ronde staat; onder 360 px alleen het icoon met de naam voor schermlezers.
    - **Alternatieven**: Hulp en spoed op elk scherm rechtsboven, een tabblad Hulp onderaan, of een duur per ronde.
      Een knop of tabblad op elk scherm staat er ook als hij niet nodig is, en een tabblad is een deel van de app,
      geen noodknop. Een duur per ronde is preciezer, maar vraagt een schemawijziging, een extra veld in Ronde
      plannen, API en MCP, en de rondes uit v3 hebben geen duur.

### Melden bij de gemeente

47. **Hulp en spoed linkt naar de plek waar de gemeente meldingen over de openbare ruimte aanneemt, als de vereniging
    een adres instelt** (besloten op 19 december 2026; in de plaats van de link naar BuitenBeter uit
    `docs/plans/plan.md`, Branding en configuratie, besloten op 26 november 2026).
    - **Waarom geen vaste dienst**: elke gemeente kiest haar eigen manier van melden: BuitenBeter, Fixi, een eigen
      app of een formulier op haar site. Een vaste link naar één dienst klopt alleen waar de gemeente daarop is
      aangesloten, en noemt een dienst in de code, waar het plan alles wat per vereniging verschilt in de
      instellingen zet.
    - **Instelling**: een nieuwe case in `SettingName`, `community.public_space_report_url`: een adres met `https`,
      door `ChangeSettings` gecontroleerd zoals `privacyUrl`; leeg betekent geen link, en leeg is de standaard. Zonder
      migratie. `GET` en `PATCH /admin/settings` krijgen `publicSpaceReportUrl`, met de auditregel van
      `ChangeSettings`; `GET /config` geeft `publicSpaceReportUrl` alleen aan een ingelogd lid, naast `contact` en
      `group`, en anders `null`. De voorbeelddata `demo` vullen een verzonnen adres op `example.org`. Het
      beheerscherm volgt in fase 5b.
    - **Scherm**: op Hulp en spoed, onder de spoedtekst, de link "Iets kapot of vies op straat? Meld het bij de
      gemeente." ("Something broken or dirty in the street? Report it to the municipality."), met een icoon voor een
      link naar buiten, in een nieuw tabblad met `rel="noopener"`. De tekst noemt geen dienst: die kiest de
      vereniging met het adres.
    - **Privacy**: de link draagt geen gegevens (geen plek, ronde of tekst) en de app stuurt zelf niets naar de
      gemeente; `Referrer-Policy: no-referrer` (beslissing 31) houdt ook het adres van de app buiten het verzoek.
    - **Waarom in deze fase**: Hulp en spoed is concept, dus de link gaat mee in dezelfde goedkeuring.
    - **Tests**: `GET /config` geeft het veld alleen aan een ingelogd lid (functioneel, met OpenAPI en Hurl);
      `ChangeSettings` weigert een adres zonder `https`; een browsertest toont de link alleen met een adres.
    - **Alternatieven**: een vaste link naar BuitenBeter (zie boven), of geen link en alleen de spoedtekst, die al
      zegt "bel 14 en het netnummer van je gemeente, of gebruik de app van je gemeente"; die tekst kan de app van
      de gemeente noemen, maar wordt geen link (beslissing 45).

### Rondes van vandaag en de mail over open rondes

48. **Een open ronde van vandaag staat op Start vooraan met het label "Vandaag"** (besloten op 25 december 2026; plan,
    Frontend). De mail over open rondes gaat hooguit één keer per dag uit, op een vast uur; een ronde die daarna voor
    dezelfde dag gepland wordt, staat alleen in de app. Geen nieuw veld: `GET /staffing-gaps` geeft de rondes op
    volgorde van `startsAt`, dus een ronde van vandaag staat al vooraan, en de frontend zet het label als de dag van
    `startsAt` in `Europe/Amsterdam` vandaag is, ook op een telefoon die op een andere tijdzone staat. De dag volgt de
    klok, dus het label wordt opnieuw bepaald als het scherm zijn gegevens ophaalt (beslissing 36).
49. **Meldingen zegt wat de schakelaar doet: hooguit één mail per dag** (besloten op 25 december 2026, met de
    Nederlandse tekst; plan, Domeinmodel en API-ontwerp). Bij `notifyOpenRounds` staat: "Mail mij over rondes die een
    loopmaatje zoeken. Je krijgt hooguit één mail per dag." ("Email me about rounds that need a buddy. You get at most
    one email a day."). Het scherm belooft geen mail bij elke nieuwe ronde en noemt geen uur: dat stelt de beheerder
    in, en `GET /config` geeft het niet. Tot de scheduler van fase 6b er is, gaat er geen mail over open rondes uit; de
    tekst klopt vanaf de eerste release.

### Verklaring over de software

50. **`ACCESSIBILITY.md` beschrijft de toegankelijkheid van de software** (besloten op 25 december 2026; plan, Fase 5),
    los van de verklaring van de vereniging waar Mijn account naar linkt (beslissing 34). Het noemt alleen wat echt
    getest is: de browsertests en axe-core uit beslissing 29 met hun browsers en breedtes, en een controle met de hand
    (beslissing 30) alleen als die gedaan is. iOS 15 staat er als niet op een toestel getest (beslissing 27). Een
    probleem melden gaat met een eigen issueformulier, `.github/ISSUE_TEMPLATE/accessibility.yml`.

### Voorstellen van 25 december 2026, wachten op akkoord

Uit de vergelijking van plan, code en canvas. Zonder akkoord bouwt geen taak ze en gaat prompt P niet naar het
canvas. Na akkoord krijgt een voorstel hier zijn datum, en een nieuw scherm een rij in `docs/design/walker/mobile/README.md`.

51. **`/me/rounds` krijgt ook `walkers`** (vastgesteld 20): dezelfde weergavenamen als in beslissing 20, ook in de
    MCP-tool op dezelfde handler. De proef heeft het veld nodig voor "Je volgende ronde" op Start, dus het hoort in T4.
    De namen komen dan ook in de cache, zoals beslissing 32 voor `/rounds` al toestaat. Alternatief: `GET /rounds/{id}`
    per ronde; dat zijn extra verzoeken, met telefoonnummers die het scherm niet nodig heeft en die niet in de cache
    mogen.
52. **`actions` combineert de Voters met de toestand van de ronde** (vastgesteld 21; scherpt beslissing 22 aan). De
    regels voor de toestand staan in `Round`, en `GetRound` vraagt ze daar op:

    | Actie | Alleen als |
    | --- | --- |
    | `sign_up` | niet begonnen, niet vol, het lid staat er niet op |
    | `withdraw`, `change`, `delete` | niet begonnen (`withdraw`: het lid staat erop) |
    | `report` | begonnen, genoeg lopers, niet afgelast, geen terugmelding |
    | `cancel` | begonnen, niet afgelast, geen terugmelding |
    | `comment` | altijd |

    Op het scherm: vóór de start Afmelden, vanaf de start Resultaat melden in plaats van Afmelden. Een loper die na de
    start alleen op een ronde staat, ziet "Ronde ging niet door" als enige knop, want melden kan dan niet. In het
    canvas wordt `round-with-others` de ronde vóór de start, en komt er een scherm `round-in-progress` ("Ronde — nu
    bezig") bij.
53. **De app noemt geen aantal dagen bij de herinnering** (vastgesteld 22): "Je krijgt vooraf een herinnering per
    mail." op `round-buddy-needed` en `round-open-spots`, en "Een herinnering vóór je ronde." op Meldingen.
    Alternatief: `reminderDaysAhead` in `GET /config`; dat is een veld meer voor een zin die ook zonder klopt.
54. **Resultaat melden toont de uitkomsten van de vereniging** (vastgesteld 23): de naam uit `GET /outcomes`, met een
    uitlegregel per `kind` uit de vertalingen. Toelichting verschijnt alleen bij `remarks` en `incident`; anders typt een
    loper tekst die de API weggooit. Kalender, Mijn rondes en Afgelopen ronde tonen bij `remarks` "Gelopen, met
    opmerkingen"; beslissing 21 noemt daarvoor geen tekst.
55. **Een scherm Nieuwe koppeling** (`new-integration`, route `#/account/integrations/new`), want alleen een
    goedgekeurd scherm wordt gebouwd en het formulier uit beslissing 39 staat niet in het canvas. Velden: naam, rechten
    ("Alleen lezen" of "Lezen en aanmelden", dus `read` of `read` en `write`; geen `admin` voor een loper) en
    vervaldatum, standaard 90 dagen vooruit. De weg is Koppelingen, zo nodig Bevestig dat jij het bent, Nieuwe
    koppeling, Koppeling gemaakt.
56. **Start toont een kaart "Nog resultaat melden"** als er een gelopen ronde zonder terugmelding is, uit
    `GET /me/rounds?view=to_report&limit=1`. `plan.md` noemt Terugmelden als een van de drie dingen op Start; het
    canvas heeft het alleen op Mijn rondes. Alternatief: het zo laten en `plan.md` aanpassen; dan vindt een loper het
    melden pas via het derde tabblad.
57. **Weg uit het ontwerp**: "Dit jaar 14 keer gelopen" op Mijn rondes (vastgesteld 24), en de links naar Mijn activiteit
    en Koppelingen in Mijn gegevens, die al in Mijn account staan (beslissing 41).
58. **Onder een notitieveld staat alleen de hint, niet ook de hele spoedtekst** (wijzigt beslissing 23). De
    standaardtekst is vier alinea's en gaat ook over de gemeente en de groepsapp; onder een klein veld leest niemand
    hem, en de hint verdwijnt erin. Hulp en spoed blijft de plek van de spoedtekst. Prompt O zet alleen de hint in het
    canvas; zonder akkoord komt de spoedtekst er in prompt P onder.

## Nieuwe afhankelijkheden (goedgekeurd op 18 november 2026)

Alleen voor tests in CI, in `tests/browser/package.json` met `package-lock.json`, geïnstalleerd met
`npm ci --ignore-scripts`; niets daarvan gaat mee in de release. Versies en datums van npm op 18 november 2026;
cooldown 7 dagen voor patch en minor. T5 kiest opnieuw: de nieuwste versie die op die dag buiten de cooldown is. Op 19
december 2026 waren dat `@playwright/test` 1.66.0 (10 december; 1.66.1 van 17 december nog niet),
`@axe-core/playwright` en `axe-core` 4.14.1 en `acorn` 8.19.2.

| Pakket | Waarvoor | Licentie | Versie (datum, leeftijd) | Buiten de cooldown |
| --- | --- | --- | --- | --- |
| `@playwright/test` (met `playwright`, `playwright-core`) | Browsertests in Chromium, WebKit en Firefox | Apache-2.0 | 1.65.0 (5 nov 2026, 13 dagen) | ja; 1.65.1 (13 nov, 5 dagen) nog niet |
| `@axe-core/playwright` | axe-core in Playwright | MPL-2.0 | 4.14.0 (15 okt 2026, 34 dagen) | ja |
| `axe-core` (indirect, `~4.14.0`) | De regels van axe | MPL-2.0 | 4.14.0 (5 okt 2026), vastgezet in de lockfile | ja; 4.14.1 (16 nov, 2 dagen) nog niet |
| `acorn` | ES2021- en ES5-controle | MIT | 8.19.0 (5 okt 2026, 44 dagen) | ja |

- De browsers haalt `npx playwright install --with-deps chromium webkit firefox` in CI; niet lokaal nodig.
- MPL-2.0 geldt per bestand en alleen bij verspreiden; axe-core draait in CI en wordt niet verspreid.
- Lit 3.3.3 (BSD-3-Clause) is geen pakket maar een gevendord bestand (beslissingen 6 en 7); de licentie staat in de
  kop van het bestand en in `vendor.json`.

## Taken

Elke taak is één of enkele kleine commits; tests komen vóór de code. Een scherm wordt pas gebouwd als het in
`docs/design/walker/mobile/README.md` goedgekeurd is.

### T1. Branch en taakplan

`feature/phase-5` vanaf `develop`; dit plan.

### T2. Ontwerp goedkeuren

- De status in de titels van het canvas (beslissing 2): gedaan op 18 november 2026, alle schermen "· concept".
- Jij geeft prompt A in de chat van het canvas: Engelse bestandsnamen en de toestanden en foutschermen.
- Jij geeft prompt E in de chat van het canvas: het scherm "In aanbouw" (beslissing 34).
- Jij geeft prompt F in de chat van het canvas: geen vinkje "Ingelogd blijven" op een telefoon (fase 2, beslissing 9);
  `login` en `session-expired` gaan terug naar concept.
- Jij geeft prompt C in de chat van het canvas: Inter in elk scherm (beslissing 4), vóór de eerste export.
- Jij geeft prompt G in de chat van het canvas: de hulptekst van `set-password` volgt fase 2, beslissing 34 (minstens
  15 tekens), en de regel onderaan noemt Account (beslissing 41). De tekst is al vastgesteld, dus het scherm krijgt
  meteen een nieuwe goedkeuringsdatum; daarna export en prompt D.
- Jij geeft prompt H in de chat van het canvas: Meer wordt Account (beslissing 41) en Lopers gaat eruit (beslissing
  43).
- Jij geeft prompt I in de chat van het canvas: tabbalk, foutschermen en modale schermen (beslissing 44). Daarna
  krijgen `page-not-found` en `error-offline` een rij in `docs/design/walker/mobile/README.md`, onder General.
- Jij geeft prompt J in de chat van het canvas: Hulp en spoed rechtsboven, de schermen zonder inloggen, de vaste
  balk van een ronde, één Annuleren en de tekst van Er ging iets mis (beslissing 44). Elk goedgekeurd scherm dat
  daardoor verandert, gaat in `docs/design/walker/mobile/README.md` naar "draft", zonder hoogte.
- Jij geeft prompt K in de chat van het canvas: geen belknop zonder inloggen (beslissing 44).
- Jij geeft prompt L in de chat van het canvas: wat prompt J openliet (woordgrap op een ronde, Start — offline,
  Geen verbinding, het scherm Lopers, het nummer van de politie op Hulp en spoed).
- Jij geeft prompt M in de chat van het canvas: het rondje met initialen rechtsboven, drie tabbladen, Hulp en spoed
  alleen tijdens een ronde en de kaart op Start (beslissingen 41, 44 en 46). Elk goedgekeurd scherm dat daardoor
  verandert (in elk geval `set-password` en, als de regel er staat, `set-password-error`), gaat in
  `docs/design/walker/mobile/README.md` naar "draft", zonder hoogte, en het nieuwe scherm `start-during-round` krijgt
  een rij onder Rounds.
- Jij geeft prompt N in de chat van het canvas: Lopers weg, de tabbalk op de schermen onder Mijn account en Mijn
  account in de flow bij het rondje (beslissingen 43 en 44).
- Jij geeft prompt O in de chat van het canvas: alles wat al besloten is en nog niet in het canvas staat (beslissingen
  23, 34, 37, 38, 39, 41, 42, 44 en 47 tot en met 49).
- Jij beslist over de voorstellen 51 tot en met 58. Daarna geef je prompt P in de chat van het canvas, zonder de punten
  die je afwijst.
- Jij geeft prompt Q in de chat van het canvas: de controle van elk scherm tegen dit plan, zonder iets te veranderen.
  Een afwijking los je op vóór de goedkeuring; na een grotere wijziging geef je Q opnieuw.
- `docs/design/walker/mobile/README.md`: de afspraken (2x, een maat uit de afbeelding gedeeld door twee is de maat in
  CSS-pixels) en de lijst van schermen met per scherm de status en, na goedkeuring, de hoogte in CSS-pixels.
- Jij keurt de schermen goed (beslissing 3).
- Per goedgekeurd scherm: prompt B in de chat van het canvas (titels en een tabel), dan export via het menu van het
  canvas, dan prompt D in Claude Code met die tabel: de PNG's en de status in `docs/design/walker/mobile/`
  (beslissingen 1 en 2).

Een latere prompt gaat voor een eerdere. Wat H, I en J zeggen over het tabblad Account en over Hulp en spoed
rechtsboven op elk scherm, en de regel "Later instellen kan via Account → Mijn gegevens." uit G, vervangen M en N
(beslissingen 41, 44 en 46). De laatste alinea van de spoedtekst in L volgt in O de standaardtekst van de app. Prompts
A, C en E tot en met P zijn eenmalig; B en D horen bij elke goedkeuring, Q gaat eraan vooraf.

**Prompt A** (eenmalig):

```text
Werk in dit canvas, verander niets aan het uiterlijk van bestaande schermen.

1. Hernoem de bestanden naar Engelse namen en pas elke link tussen schermen (href) en project/canvas.json mee aan.
   Titels blijven Nederlands, met de status erachter zoals nu ("· concept").
Inloggen.dc.html → login.dc.html
InloglinkVerstuurd.dc.html → login-code.dc.html
Welkom.dc.html → welcome.dc.html
WachtwoordKiezen.dc.html → set-password.dc.html
BrowserOud.dc.html → browser-unsupported.dc.html
Main.dc.html → start.dc.html
Offline.dc.html → start-offline.dc.html
Kalender.dc.html → calendar.dc.html
RondePlannen.dc.html → plan-round.dc.html
RondeOpen.dc.html → round-buddy-needed.dc.html
Ronde.dc.html → round-with-others.dc.html
RondeAlleen.dc.html → round-alone.dc.html
RondeWijzigen.dc.html → change-round.dc.html
RondeVol.dc.html → round-full.dc.html
Opmerking.dc.html → add-comment.dc.html
Afmelden.dc.html → confirm-withdrawal.dc.html
Terugmelden.dc.html → report-result.dc.html
RondeNietDoor.dc.html → round-not-walked.dc.html
MijnRondes.dc.html → my-rounds.dc.html
Meer.dc.html → more.dc.html
Account.dc.html → my-details.dc.html
Bevestigen.dc.html → confirm-identity.dc.html
Activiteit.dc.html → my-activity.dc.html
Koppelingen.dc.html → integrations.dc.html
Meldingen.dc.html → notifications.dc.html
Lopers.dc.html → walkers.dc.html
Hulp.dc.html → help.dc.html
KalenderDesktop.dc.html → calendar-desktop.dc.html
Flow.dc.html → flow.dc.html

2. Voeg deze schermen toe op de pagina Mobile (390 × 844), in dezelfde stijl en met dezelfde voorbeelddata, elk met
   titel "<titel> · concept", naast de schermen waar ze bij horen:
   - login-code-error: "Code invullen" met de melding bij een verkeerde code (met het aantal pogingen dat over is),
     een verlopen code en te veel pogingen (nieuwe code vragen, of wachten);
   - session-expired: terug naar inloggen met "Je bent een tijd niet actief geweest. Log opnieuw in.";
   - start-empty: Start zonder ronde die een loopmaatje nodig heeft;
   - calendar-list: de kalender als lijst, met bovenaan een wissel "Week | Lijst" (ook toevoegen aan calendar);
     per dag alleen de dagen met een ronde, elke ronde op één regel met tijd, dagdeel, namen en status;
   - calendar-past: de week met twee rondes in één dagdeel en afgelopen dagen: "Gelopen, geen bijzonderheden",
     "Incident gemeld", "Nog geen terugmelding", "Niet gelopen";
   - round-just-full: "Ik loop mee" mislukt omdat een ander net eerder aanmeldde;
   - confirm-withdrawal-last: afmelden als enige loper: de ronde vervalt, zonder "Ongedaan maken";
   - my-rounds-empty: Mijn rondes zonder rondes;
   - integration-created: de nieuwe koppeling met de code, één keer getoond, met kopiëren, en eronder "Je krijgt
     hierover ook een mail.";
   - error: "Er ging iets mis" met opnieuw proberen en de weg naar Hulp en spoed;
   - not-found: een ronde die niet meer bestaat (bijvoorbeeld uit een oude mail);
   - no-access: iets wat deze loper niet mag openen;
   - no-connection: een actie mislukt zonder bereik, buiten Start;
   - form-error: Ronde plannen met een fout bij een veld, de tekst onder het veld;
   - update-available: de melding "Nieuwe versie beschikbaar" met de knop "Vernieuwen".
   Alle tekst in B1-Nederlands, status met tekst en icoon, contrast minstens 4,5 : 1, tikdoelen minstens 44 px.
```

**Prompt B** (bij elke goedkeuring; vul de namen en de datum in):

```text
Deze schermen zijn goedgekeurd op <datum>: <bestand>, <bestand>, ...
1. Zet in project/canvas.json de titel van elk van deze schermen van "· concept" op "· goedgekeurd <datum>".
2. Verander verder niets.
3. Geef me een Markdown-tabel met één rij per scherm, in de volgorde van de pagina Mobile, precies zo:
   | Bestand | Titel in het canvas | Hoogte (CSS px) |
   | ------- | ------------------- | --------------- |
   | login   | Inloggen            | 844             |
   Bestand is de bestandsnaam zonder .dc.html (Main heet in de tabel start), titel is de titel zonder de status na de "·", hoogte is de volle
   hoogte van het scherm (844, of meer als het scrolt).
4. Noem elk scherm uit de lijst dat je niet vindt, en elk ander scherm dat al "· goedgekeurd" heeft.
```

De chat kan geen PNG maken. Jij exporteert de schermen daarna via het menu van het canvas (Share, Export) als PNG op
2x, over de volle hoogte; de export krijgt de titel als naam ("Inloggen · goedgekeurd 19 nov@2x.png").

**Prompt C** (eenmalig):

```text
Werk in dit canvas. Zet in elk scherm het lettertype Inter, geladen via Google Fonts:
1. Laad Inter via Google Fonts (fonts.googleapis.com, met preconnect naar fonts.gstatic.com), alleen in de gewichten
   die de schermen gebruiken, met display=swap.
2. Zet overal waar nu het systeemlettertype staat:
   font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
3. Laat maten, gewichten, regelhoogte, kleuren, tekst en titels gelijk, ook "· concept" en "· goedgekeurd <datum>".
4. Controleer op 320 en 390 px breed of tekst nergens over een rand loopt of afgekapt wordt, en noem de schermen waar
   een regel anders afbreekt dan eerst, zonder ze aan te passen.
```

**Prompt D** (in Claude Code, na elke export na prompt B of C; plak de tabel uit prompt B en vul de datum in). Jij zet
de PNG's eerst in `shared/` (genegeerd door git): `~/Downloads` is voor Claude Code niet leesbaar (macOS, Privacy en
beveiliging).

```text
Ik heb goedgekeurde schermen uit het canvas geëxporteerd (PNG, 2x) en in shared/ gezet. Ze zijn goedgekeurd op
<JJJJ-MM-DD>. De tabel komt uit de chat van het canvas:

<tabel uit prompt B>

Werk op feature/phase-5.

1. Verplaats elk scherm uit shared/ naar docs/design/walker/mobile/: "<titel> · goedgekeurd <datum>*.png" wordt
   <bestand>.png. Ontbreekt een bestand of zijn er meer kandidaten, stop en meld het.
2. Controleer elke afbeelding: 780 px breed en precies 2 × de hoogte uit de tabel hierboven, niet uit de README. Een
   scherm dat scrolt is hoger dan 844 (844 wordt 1688, 920 wordt 1840). Wijkt iets af: niet committen, melden.
3. Werk docs/design/walker/mobile/README.md bij: per scherm de status "approved <JJJJ-MM-DD>" en de hoogte uit de
   tabel; is die hoger dan 844, dan komt "(scrolls)" erachter (`920 (scrolls)`). Een
   scherm zonder rij krijgt er een in zijn groep; noem het.
4. Commit: "Add the approved <bestand> and <bestand> screens".
```

**Prompt E** (eenmalig):

```text
Werk in dit canvas, verander niets aan bestaande schermen behalve de links hieronder.
1. Voeg op de pagina Mobile (390 × 844) het scherm under-construction.dc.html toe, titel "In aanbouw · concept", in
   dezelfde stijl: de kop zoals bij de andere schermen onder Meer, met als titel de naam van het scherm waar de loper
   heen wilde (toon het met "Privacyverklaring"), een korte uitleg in B1 ("Deze pagina komt binnenkort. Heb je een
   vraag? Kijk bij Hulp en spoed.") met een link naar help.dc.html, en een knop "Terug".
2. Laat elke link naar privacy.dc.html of handbook.dc.html (onder meer op login, more en help) naar
   under-construction.dc.html gaan. De schermen privacy en handbook blijven staan als ontwerp voor later, met "· later" in de titel.
3. Noem elke link in het canvas die naar een niet-bestaand scherm gaat.
```

**Prompt F** (eenmalig; ingelogd blijven, fase 2 beslissing 9):

```text
Werk in dit canvas, verander niets anders dan hieronder staat.
1. Haal op de pagina Mobile het vinkje "Ingelogd blijven op dit apparaat" weg uit elk scherm waar het staat (onder
   meer login, session-expired, login-code, welcome). Op een telefoon blijft de loper altijd ingelogd; er is geen
   keuze. Laat de ruimte niet leeg: de knop eronder schuift op.
2. Zet de titel van login en session-expired van "· goedgekeurd <datum>" terug naar "· concept".
3. Controleer dat more een duidelijke knop "Uitloggen" heeft; noem het als die ontbreekt, zonder hem toe te voegen.
4. Noem elk scherm dat je hebt aangepast.
```

**Prompt G** (eenmalig; wachtwoordregels, fase 2 beslissing 34):

```text
Werk in dit canvas, verander niets anders dan hieronder staat.
1. Zet in set-password de hulptekst onder "Nieuw wachtwoord" precies op:
   Minstens 15 tekens. Kies een paar woorden die niet bij elkaar horen, bijvoorbeeld “fiets lamp regen”. Geen bekende zin, en niet je naam.
2. Zet in set-password de regel onderaan op: "Later instellen kan via Account → Mijn gegevens."
3. Zet de titel van set-password op "Wachtwoord instellen (mag) · goedgekeurd <datum>".
4. Controleer op 320 en 390 px breed of tekst nergens over een rand loopt of afgekapt wordt.
5. Geef me de tabel uit prompt B voor set-password, met de volle hoogte van het scherm (844, of meer als het scrolt).
```

**Prompt H** (eenmalig; Account en geen Lopers, beslissingen 41 en 43):

```text
Werk in dit canvas, verander niets anders dan hieronder staat.
1. Hernoem in de navigatie onderaan, in elk scherm waar die staat, het tabblad "Meer" naar "Account", met het icoon
   van een persoon. De link blijft naar more.dc.html gaan; de bestandsnaam more blijft.
2. Zet in more de kop op "Mijn account" en de titel op "Mijn account · concept". De lijst wordt, in deze volgorde:
   Mijn gegevens, Meldingen, Koppelingen, Mijn activiteit, Hulp en spoed, Privacyverklaring, Uitloggen. Lopers gaat
   eruit. Onderaan, klein en rustig: "Versie v4.0.0".
3. Haal het scherm walkers.dc.html van de pagina Mobile, met elke link ernaartoe.
4. Vervang elke tekst die Meer als plek noemt ("via Meer → …") door Account ("via Account → …").
5. Zet een scherm met "· goedgekeurd <datum>" dat hierdoor verandert terug op "· concept".
6. Noem elk scherm dat je hebt aangepast, elk scherm dat terug is op "· concept", en elke link die naar een
   niet-bestaand scherm gaat.
```

**Prompt I** (eenmalig; tabbalk en foutschermen, beslissing 44):

```text
Werk in dit canvas op de pagina Mobile (390 × 844), verander niets anders dan hieronder staat.
1. Voeg het scherm page-not-found.dc.html toe, titel "Pagina niet gevonden · concept". Geef dan de foutschermen
   page-not-found, not-found, no-access, error en under-construction allemaal dezelfde opbouw, van boven naar
   beneden:
   - de bovenbalk met "Hulp en spoed" rechtsboven, zoals op Start;
   - een kop (de titel van het scherm);
   - een kleine illustratie als versiering, niet hoger dan 120 px;
   - een korte uitleg in B1: eerst wat er aan de hand is, dan wat de loper kan doen;
   - één hoofdknop;
   - een link "Hulp en spoed" naar help.dc.html;
   - de regel "Spoed of gevaar? Bel direct 112.", met 112 als link om te bellen;
   - de tabbalk onderaan (Start, Kalender, Mijn rondes, Account). Op page-not-found, not-found, no-access en error
     is geen tabblad gemarkeerd (de loper kwam via een link uit een mail); op under-construction is Account
     gemarkeerd (de loper kwam van more).
   De hoofdknop moet zonder scrollen zichtbaar zijn op 844 px hoog.
2. De tekst per scherm:
   - page-not-found: kop "Pagina niet gevonden". "Deze pagina bestaat niet. Misschien klopt de link niet." Knop
     "Naar Start".
   - not-found: kop "Ronde niet gevonden". "Deze ronde bestaat niet meer, of de link klopt niet. In de kalender zie
     je welke rondes er zijn." Knop "Naar Start".
   - no-access: kop "Geen toegang". "Je mag deze pagina niet openen. Klopt dat niet? Vraag het de coördinator via
     Hulp en spoed." Knop "Naar Start".
   - error: kop "Er ging iets mis". "Deze pagina laadt niet. Dat ligt niet aan jou. Probeer het over een paar minuten
     opnieuw." Knop "Opnieuw proberen".
   - under-construction: kop "Privacyverklaring" (de naam van de pagina waar de loper heen wilde), de tekst die er
     staat. Knop "Terug".
3. Voeg het scherm error-offline.dc.html toe, titel "Er ging iets mis — geen bereik · concept": de opbouw van error,
   met de tekst "Je telefoon heeft geen internet. Probeer het opnieuw als je weer bereik hebt." en de knop "Opnieuw
   proberen".
4. Zet de tabbalk onderaan op de schermen van een ronde (round-buddy-needed, round-open-spots, round-just-full,
   round-with-others, round-alone, round-full, round-past), met Kalender actief. "Terug" in de kop blijft.
5. Haal de tabbalk weg uit de modale schermen plan-round, form-error, change-round, report-result,
   confirm-withdrawal, confirm-withdrawal-last en add-comment, en vervang daar "Terug" door "Annuleren" op dezelfde
   plek. Een knop die al "Annuleren" heet, blijft.
6. Controleer de schermen zonder inloggen (login, login-error, session-expired, login-code, login-code-error,
   welcome, set-password, set-password-error, browser-unsupported): staat daar geen tabbalk, en staat "Hulp en spoed"
   rechtsboven? Verander ze niet; noem alleen wat afwijkt.
7. Zet een scherm met "· goedgekeurd <datum>" dat hierdoor verandert terug op "· concept".
8. Controleer op 320 en 390 px breed of tekst nergens over een rand loopt of afgekapt wordt.
9. Noem elk scherm dat je hebt aangepast, elk scherm dat terug is op "· concept", en elke link die naar een
   niet-bestaand scherm gaat.
```

**Prompt J** (eenmalig; bovenbalk, schermen zonder inloggen en ronde, beslissing 44):

```text
Werk in dit canvas op de pagina Mobile (390 × 844), verander niets anders dan hieronder staat.
1. Rechtsboven in de bovenbalk staat op elk scherm met een bovenbalk alleen "Hulp en spoed" (icoon en tekst), als
   link naar help.dc.html. Haal het rondje met de initialen (naar Mijn gegevens) weg, ook op Start; Mijn gegevens
   blijft bereikbaar via Account.
2. Zet bij Start een notitie: "Onder 360 px breed toont Hulp en spoed alleen het icoon; de tekst blijft voor
   schermlezers."
3. Schermen zonder inloggen (login, login-error, session-expired, login-code, login-code-error, welcome,
   set-password, set-password-error, browser-unsupported): geen bovenbalk. Zet onderaan elk scherm, op dezelfde
   plek en in deze volgorde, twee regels: "Lukt het niet? Vraag het je coördinator." en "Spoed of gevaar? Bel direct
   112.", als gewone tekst: geen belknop en geen link om te bellen. Een spoedregel die er al staat, gaat naar die
   plek, ook zonder belknop.
4. Op elk scherm van een ronde met knoppen onder de inhoud (onder meer Ronde — jij en andere loper(s) en Ronde —
   alleen jij): zet de knoppen van de ronde (zoals Resultaat melden en Afmelden) in een vaste balk direct boven de
   tabbalk; de inhoud scrolt erachter. Toon het scherm op 844 px hoog met beide balken onderaan in beeld.
5. Ronde plannen, Ronde plannen — fout, Ronde wijzigen en Resultaat melden: één "Annuleren", bovenaan. Haal een
   tweede "Annuleren" onderaan weg; onderaan blijft alleen de hoofdknop.
6. Er ging iets mis: zet de tekst terug zoals vóór prompt I, met "Hier liep iets mis", zonder de zin "Dat ligt niet
   aan jou.". Haal die zin ook weg uit elk ander scherm waar hij staat. Een woordgrap mag alleen op een foutscherm
   met een tekening (Pagina niet gevonden, Ronde niet gevonden, Geen toegang, Er ging iets mis, In aanbouw); noem
   elke woordgrap op een ander scherm, zonder hem te veranderen.
7. Zet een scherm met "· goedgekeurd <datum>" dat hierdoor verandert terug op "· concept".
8. Noem elk scherm dat je hebt aangepast, elk scherm dat terug is op "· concept", de tekst die op Er ging iets mis
   staat, en elke link die naar een niet-bestaand scherm gaat.
```

**Prompt K** (eenmalig; geen belknop zonder inloggen, beslissing 44):

```text
Werk in dit canvas op de pagina Mobile (390 × 844), verander niets anders dan hieronder staat.
1. Schermen zonder inloggen (login, login-error, session-expired, login-code, login-code-error, welcome,
   set-password, set-password-error, browser-unsupported): "Spoed of gevaar? Bel direct 112." is gewone tekst,
   zonder belknop en zonder link om te bellen. Zet er ook niets anders voor in de plaats: zonder inloggen staat er
   geen belknop op het scherm.
2. Laat 112 als belknop staan op de schermen waar de loper is ingelogd.
3. Noem elk scherm dat je hebt aangepast.
```

**Prompt L** (eenmalig; wat prompt J openliet, beslissingen 43 en 44):

```text
Werk in dit canvas op de pagina Mobile (390 × 844), verander niets anders dan hieronder staat.
1. Ronde — alleen jij: vervang "Je loopt nooit alleen." door een gewone zin in B1 die zegt hoe het met de ronde
   staat. Een woordgrap mag alleen op een foutscherm met een tekening.
2. Start — offline: geef het de bovenbalk van Start, met "Hulp en spoed" rechtsboven, en de tabbalk met Start
   actief.
3. Geen verbinding: toon de melding over een gewoon scherm, Start, met bovenbalk, "Hulp en spoed" rechtsboven en
   de tabbalk: de melding schuift onder de bovenbalk naar beneden en dekt de rest niet af.
4. Haal het scherm walkers.dc.html (Lopers) van de pagina Mobile, met elke link ernaartoe; de loper heeft geen
   scherm Lopers.
5. Hulp en spoed: het blok met spoednummers is de spoedtekst, die de beheerder kan aanpassen. Toon daar de
   standaardtekst, met 112 en 0900-8844 als belknop:
   Is er gevaar of gebeurt er nu iets ernstigs? Bel 112.
   Geen spoed, wel de politie nodig? Bel 0900-8844.
   Iets kapot of vies op straat? Meld het bij de gemeente: bel 14 en het netnummer van je gemeente, of gebruik de
   app van je gemeente.
   Wat je in de buurt ziet, deel je in de groepsapp van de buurt. De app van de buurtpreventie is daar niet voor.
6. Noem elk scherm dat je hebt aangepast, de nieuwe zin op Ronde — alleen jij, en elke link die naar een
   niet-bestaand scherm gaat.
```

**Prompt M** (eenmalig; rondje met initialen, drie tabbladen en Hulp en spoed tijdens een ronde, beslissingen 41, 44
en 46):

```text
Werk in dit canvas op de pagina Mobile (390 × 844), verander niets anders dan hieronder staat.
1. Rechtsboven in de bovenbalk staat op elk scherm met een bovenbalk een rondje met de initialen van de loper uit de
   voorbeelddata, als link naar more.dc.html. Haal "Hulp en spoed" daar weg, behalve op de schermen uit punt 4.
2. De navigatie onderaan heeft drie tabbladen: Start, Kalender, Mijn rondes. Haal het tabblad Account weg, in elk
   scherm waar het staat. Op more en de schermen daaronder (my-details, download-data, confirm-identity,
   my-activity, integrations, integration-created, notifications, en under-construction vanuit Mijn account) is
   geen tabblad gemarkeerd.
3. Vervang elke tekst die Account als plek noemt ("via Account → …", "bij Account") door Mijn account ("via Mijn
   account → …", "bij Mijn account"), ook in set-password: "Later instellen kan via Mijn account → Mijn gegevens."
4. Ronde — jij en andere loper(s) en Ronde — alleen jij: toon de ronde zoals hij is terwijl hij gelopen wordt, met
   in de bovenbalk "Hulp en spoed" (icoon en tekst) links van het rondje, als link naar help.dc.html. Zet erbij een
   notitie: "Hulp en spoed staat hier alleen tijdens de ronde: van 15 minuten vóór de start tot 4 uur erna, zolang
   er geen terugmelding is. Onder 360 px breed alleen het icoon; de tekst blijft voor schermlezers."
5. Voeg een scherm toe naast Start: start-during-round.dc.html, titel "Start — tijdens een ronde · concept". Gelijk
   aan Start, met bovenaan een kaart "Je loopt nu een ronde" met tijd en startpunt uit de voorbeelddata, als link
   naar round-with-others.dc.html. Geen "Hulp en spoed" in de bovenbalk.
6. Haal de notitie bij Start over Hulp en spoed onder 360 px weg.
7. Zet een scherm met "· goedgekeurd <datum>" dat hierdoor verandert terug op "· concept".
8. Noem elk scherm dat je hebt aangepast, elk scherm dat terug is op "· concept", elke tekst die nog Account als
   plek noemt, en elke link die naar een niet-bestaand scherm gaat.
```

**Prompt N** (eenmalig; wat prompt M openliet, beslissingen 43 en 44):

```text
Werk in dit canvas op de pagina Mobile (390 × 844), verander niets anders dan hieronder staat.
1. Haal het scherm walkers.dc.html (Lopers) van de pagina Mobile, met elke link ernaartoe; de loper heeft geen
   scherm Lopers.
2. Geef de schermen onder Mijn account de tabbalk onderaan (Start, Kalender, Mijn rondes), zonder gemarkeerd
   tabblad: my-details, download-data, my-activity, integrations, integration-created, notifications, help,
   privacy en handbook. confirm-identity blijft zoals het is.
3. In de flow: haal Mijn account uit de band "Tabbalk" en zet het bij het rondje rechtsboven.
4. Zet een scherm met "· goedgekeurd <datum>" dat hierdoor verandert terug op "· concept".
5. Noem elk scherm dat je hebt aangepast, elk scherm dat terug is op "· concept", en elke link die naar een
   niet-bestaand scherm gaat.
```

**Prompt O** (eenmalig; alles wat besloten is en nog niet in het canvas staat):

```text
Werk in dit canvas op de pagina Mobile (390 × 844), verander niets anders dan hieronder staat. Start is Main.dc.html.
1. Modale schermen: round-not-walked, confirm-withdrawal, confirm-withdrawal-last, add-comment en confirm-identity
   krijgen de opbouw van Ronde plannen: een bovenbalk met links "Annuleren" en rechts het rondje met initialen, dan de
   kop, de inhoud en onderaan alleen de hoofdknop. Geen tabbalk, geen tweede knop om te sluiten ("Terug", "Annuleren",
   "Nee, ik loop mee", "Nee, ik blijf aangemeld"). Op confirm-identity blijft "Stuur me een code" onder de hoofdknop.
2. Mijn account (more): de lijst is, in deze volgorde: Mijn gegevens, Meldingen, Koppelingen, Mijn activiteit, Hulp en
   spoed, Privacyverklaring, Toegankelijkheidsverklaring, Uitloggen. Toegankelijkheidsverklaring linkt naar
   under-construction.dc.html. Handleiding voor lopers gaat eruit. Onderaan staat "Versie v4.0.0".
3. my-activity en integrations: de link terug linksboven heet "Mijn account" en gaat naar more.dc.html.
4. Hulp en spoed (help):
   - haal het blok over BuitenBeter weg, in beide varianten, met de tweak die ertussen wisselt;
   - zet onder de spoedtekst de link "Iets kapot of vies op straat? Meld het bij de gemeente.", met een icoon voor een
     link naar buiten, en een notitie: "Alleen als de vereniging een adres instelt waar de gemeente meldingen aanneemt.
     Opent in een nieuw tabblad.";
   - de laatste alinea van de spoedtekst wordt: "Deel wat je in de buurt ziet in de groepsapp van de buurt. De app van de
     buurtpreventie is daar niet voor.";
   - bij de coördinator staan de naam, een knop om te bellen en een knop om te mailen, en daaronder een link naar de
     groepsapp. Notitie: "Elk van deze staat er alleen als de vereniging het heeft ingevuld.";
   - zet onderaan een link "Handleiding voor lopers" naar under-construction.dc.html.
5. Wachtwoord instellen (set-password en set-password-error): de hulptekst onder "Nieuw wachtwoord" is precies:
   Minstens 15 tekens. Kies een paar woorden die niet bij elkaar horen, bijvoorbeeld “fiets lamp regen”. Geen bekende zin, niet je naam en niet je e-mailadres.
   De fout op set-password-error blijft: "Dit wachtwoord is te makkelijk te raden. Kies andere woorden."
6. De hint bij een notitie: zet op report-result (onder Toelichting), add-comment, plan-round en form-error (onder
   Opmerking) precies: "Schrijf geen namen, kentekens of signalementen. Zag je iets strafbaars? Geef het direct door aan
   de politie." Op report-result vervangt die de zin die er staat.
7. Start (Main): de ronde van maandag 16 november is vandaag en krijgt het label "Vandaag", in de stijl van de bestaande
   labels. Doe hetzelfde op start-offline, no-connection en update-available. Op start-during-round is het donderdag 19
   november: zet daar de open rondes op ma 23 november, 20:00 en di 24 november, 19:30, zonder label.
8. Meldingen (notifications): bij de schakelaar voor open rondes staat precies: "Mail mij over rondes die een loopmaatje
   zoeken. Je krijgt hooguit één mail per dag." De zin "Dan kun je meteen meelopen." gaat weg.
9. round-alone: vervang "Lopers die meldingen aan hebben, krijgen bericht dat deze ronde een loopmaatje zoekt." door
   "Andere lopers zien in de app dat deze ronde een loopmaatje zoekt."
10. Koppeling gemaakt (integration-created): "werkt tot 14 februari 2027", 90 dagen na 16 november 2026.
11. Afgelopen ronde (round-past):
   - bij "Gelopen, geen bijzonderheden" staat alleen "Niets bijzonders.", zonder toelichting;
   - bij "Incident gemeld" staat onder de tekst "Gemeld door jou op 9 november, 21:12 · via een AI-app", met de laatste
     woorden als label in de stijl van de bestaande labels. Notitie: "Het label staat er alleen als een AI-app de
     terugmelding of opmerking maakte.";
   - de zin onderaan wordt: "Alleen de lopers van deze ronde, de coördinator en de analist zien de toelichting."
12. Inloggen (login), alleen een notitie: "De link Privacyverklaring staat er alleen als de vereniging een
   privacyverklaring heeft ingesteld. Zonder inloggen staat er geen link naar een scherm in aanbouw." Verander het
   scherm zelf niet.
13. Start (Main), een notitie: "Een melding met een knop (Ongedaan maken, Vernieuwen) blijft staan tot de loper iets
   anders doet of naar een ander scherm gaat. Alleen een melding zonder knop verdwijnt vanzelf."
14. Zet in de titel van privacy en handbook "· later" in plaats van "· concept".
15. Zet een scherm met "· goedgekeurd <datum>" dat door dit alles verandert terug op "· concept"; een notitie erbij
   verandert het scherm niet.
16. Noem per punt welke schermen je hebt aangepast, elk scherm dat terug is op "· concept", en elk punt dat niet lukte.
```

**Prompt P** (eenmalig, pas na akkoord op de voorstellen 51 tot en met 58; laat weg wat is afgewezen):

```text
Werk in dit canvas op de pagina Mobile (390 × 844), verander niets anders dan hieronder staat. Start is Main.dc.html.
1. [voorstel 52] round-with-others wordt de ronde vóór de start: zonder "Nu bezig", zonder "Hulp en spoed" in de
   bovenbalk en zonder "Resultaat melden"; Afmelden blijft. Verplaats de notitie over Hulp en spoed naar het nieuwe
   scherm hieronder.
2. [voorstel 52] Voeg ernaast toe: round-in-progress.dc.html, titel "Ronde — nu bezig · concept". Gelijk aan
   round-with-others zoals het was: "Nu bezig, gestart om 20:00" en "Hulp en spoed" in de bovenbalk, met in de vaste balk
   alleen "Resultaat melden", zonder Afmelden en zonder de zin erover. De kaart op start-during-round linkt hiernaartoe.
   Zet er een notitie bij: "Loopt de loper alleen, dan staat hier 'Ronde ging niet door' in plaats van Resultaat melden."
3. [voorstel 53] round-buddy-needed en round-open-spots: "Je krijgt vooraf een herinnering per mail." Meldingen:
   "Een herinnering vóór je ronde."
4. [voorstel 54] Resultaat melden (report-result): toon Toelichting, met de hint en de tip over inspreken, alleen als
   Opmerkingen of Incident gekozen is. Zet een notitie: "De namen van de keuzes stelt de vereniging in."
5. [voorstel 54] Gebruik voor een ronde met opmerkingen overal "Gelopen, met opmerkingen": in my-rounds, als regel in de
   uitleg van calendar-past, en als vierde uitkomst in de tweak van round-past.
6. [voorstel 55] Voeg toe tussen integrations en integration-created: new-integration.dc.html, titel "Nieuwe koppeling ·
   concept". Links boven terug naar Koppelingen, tabbalk zonder gemarkeerd tabblad. Velden: Naam ("Bijvoorbeeld: Claude
   op laptop"), Wat mag de koppeling? (keuze: "Alleen lezen" of "Lezen en aanmelden") en Werkt tot (datum, ingevuld met
   14 februari 2027, met de hulptekst "Hooguit een jaar vooruit."). Hoofdknop "Koppeling maken", naar
   integration-created. De knop op integrations gaat naar confirm-identity, met een notitie dat Nieuwe koppeling daarna
   komt.
7. [voorstel 56] Start (Main): zet onder "Je volgende ronde" een kaart "Nog resultaat melden" met "Do 12 november, 20:00 ·
   jij en Joost", als link naar report-result.dc.html. Zet een notitie: "Alleen als er een gelopen ronde zonder
   terugmelding is."
8. [voorstel 57] my-rounds: haal "Dit jaar 14 keer gelopen" weg. my-details: haal de links naar Mijn activiteit en
   Koppelingen weg.
9. Zet een scherm met "· goedgekeurd <datum>" dat hierdoor verandert terug op "· concept".
10. Noem per punt welke schermen je hebt aangepast en elk scherm waarvan de inhoud nu hoger is dan 844 px.
```

**Prompt Q** (controle, na O en P en vóór een goedkeuring; verandert niets):

```text
Controleer elk scherm op de pagina Mobile tegen de regels hieronder. Verander niets: geen scherm, geen titel, geen
notitie. Lees de bron van elk scherm opnieuw en ga niet af op wat je eerder deed.

A. Welke schermen er zijn. Verwacht, op bestandsnaam:
   Inloggen: login, login-error, session-expired, login-code, login-code-error, welcome, set-password,
   set-password-error, browser-unsupported.
   Rondes: Main (Start), start-empty, start-offline, start-during-round, calendar, calendar-list, calendar-past,
   round-past, plan-round, form-error, round-buddy-needed, round-open-spots, round-just-full, round-with-others,
   round-alone, change-round, round-full, add-comment, confirm-withdrawal, confirm-withdrawal-last, report-result,
   round-not-walked, my-rounds, my-rounds-empty.
   Mijn account: more, my-details, download-data, confirm-identity, my-activity, integrations, integration-created,
   notifications.
   Algemeen: no-connection, update-available, error, error-offline, page-not-found, not-found, no-access,
   under-construction, help. Met "· later" in de titel: privacy, handbook.
   Alleen als prompt P is gegeven: round-in-progress, new-integration.

B. Navigatie
   1. Zonder inloggen (de negen schermen onder Inloggen): geen bovenbalk, geen tabbalk, geen belknop en geen link om te
      bellen. Onderaan, in deze volgorde: "Lukt het niet? Vraag het je coördinator." en "Spoed of gevaar? Bel direct
      112.".
   2. Ingelogd: rechtsboven een rondje met initialen naar more, met "Mijn account" als naam voor schermlezers.
   3. Tabbalk met precies Start, Kalender, Mijn rondes op elk ingelogd scherm, behalve de modale. Geen gemarkeerd tabblad
      op more en de schermen daaronder, help, page-not-found, not-found, no-access, error, error-offline en
      under-construction.
   4. Modaal: plan-round, form-error, change-round, report-result, add-comment, confirm-withdrawal,
      confirm-withdrawal-last, round-not-walked, confirm-identity. Geen tabbalk, precies één "Annuleren" en die staat
      bovenaan. Onderaan de hoofdknop; alleen change-round (Ronde verwijderen), report-result (De ronde ging niet door)
      en confirm-identity (Stuur me een code) hebben daaronder een tweede actie.
   5. "Hulp en spoed" staat in de bovenbalk alleen op een ronde van de loper zelf, van 15 minuten vóór de start tot 4 uur
      erna.
   6. De knoppen van een ronde staan in een vaste balk direct boven de tabbalk.
   7. Afmelden staat alleen bij een ronde die nog niet begonnen is, Resultaat melden alleen bij een ronde die begonnen is.

C. Doodlopende schermen (page-not-found, not-found, no-access, error, error-offline, under-construction)
   8. Van boven naar beneden: kop, illustratie, korte uitleg, één hoofdknop, link Hulp en spoed, "Spoed of gevaar? Bel
      direct 112.". Hoofdknop: "Naar Start", bij error en error-offline "Opnieuw proberen", bij under-construction
      "Terug". Een woordgrap staat alleen op deze schermen.

D. Vaste teksten, letterlijk
   9. more, in deze volgorde: Mijn gegevens, Meldingen, Koppelingen, Mijn activiteit, Hulp en spoed, Privacyverklaring,
      Toegankelijkheidsverklaring, Uitloggen, en onderaan de versie. Geen Lopers, geen Handleiding.
   10. notifications: "Mail mij over rondes die een loopmaatje zoeken. Je krijgt hooguit één mail per dag."
   11. set-password en set-password-error: "Minstens 15 tekens. Kies een paar woorden die niet bij elkaar horen,
       bijvoorbeeld “fiets lamp regen”. Geen bekende zin, niet je naam en niet je e-mailadres."
   12. report-result, add-comment, plan-round en form-error: "Schrijf geen namen, kentekens of signalementen. Zag je iets
       strafbaars? Geef het direct door aan de politie."
   13. help: de spoedtekst met 112 en 0900-8844 als belknop, "Iets kapot of vies op straat? Meld het bij de gemeente." als
       link naar buiten, de coördinator, de groepsapp en de Handleiding voor lopers. Nergens BuitenBeter.
   14. integration-created: "Je krijgt hierover ook een mail."
   15. Het label "Vandaag" staat alleen bij een open ronde van vandaag, en die ronde staat vooraan.
   16. Nergens "Meer" of "Account" als naam van een plek; het heet Mijn account.

E. Toegankelijk en leesbaar
   17. Op 390 en op 320 px breed: geen tekst over een rand, niets afgekapt, niets over elkaar, geen horizontaal scrollen.
   18. Tekst minstens 4,5 : 1 contrast, randen van velden en knoppen 3 : 1. Hoofdknoppen 52 px hoog, andere tikvlakken
       minstens 44 × 44 px. Status altijd met tekst en icoon.
   19. Elk veld heeft een zichtbaar label, en een fout staat als tekst bij het veld.
   20. Tekst op B1: zinnen van hooguit 20 woorden, geen vaktaal.
   21. De voorbeelddata klopt binnen een scherm en tussen gelinkte schermen: dag en datum, namen, status, en geen open
       ronde die al voorbij is.
   22. Elke link gaat naar een scherm dat bestaat.

Geef als antwoord:
1. Een tabel met alleen de afwijkingen: | Bestand | Regel | Wat er staat | Wat het moet zijn |.
2. Elk verwacht scherm dat ontbreekt en elk scherm dat niet in de lijst staat.
3. Per scherm de volle hoogte in CSS-pixels als die meer is dan 844.
4. De schermen zonder afwijking, op één regel: die kan ik goedkeuren.
5. Wat je niet kon controleren, met de reden.
```

### T3. Lit vendoren (test eerst)

- `VendoredLibraryTest`, dan `tools/vendor-lit.php` en `php tools/vendor-lit.php 3.3.3`.
- De job `vendored` in `weekly.yml` (beslissing 12).

### T4. Ontbrekend veld voor de proef (test eerst)

- `walkers` in `/staffing-gaps` en `staffing_gaps` (beslissing 20), met OpenAPI, Hurl en pariteit.
- Na akkoord op voorstel 51: `walkers` ook in `/me/rounds` en de MCP-tool op dezelfde handler.

### T5. Basis van de frontend (test eerst)

- `FrontendSourceTest`, `FrontendHeadersTest`, `AppShellSizeTest`, `FrontendApiContractTest`, de uitbreiding van
  `TranslationKeysTest`.
- `frontend/` volgens beslissing 14, `.htaccess` (beslissing 31), `public/app` (beslissing 15), `unsupported.js`
  (beslissing 28).
- `RobotsTxtTest` en de uitbreiding van `ApiSecurityHeadersTest`, dan `public/robots.txt` en `X-Robots-Tag` in
  `ApiSecurityHeaders` (beslissing 35).
- `tests/browser/` met de pakketten uit de tabel, de router, de job "Browser" in `ci.yml` en Dependabot voor npm
  (beslissing 13).

### T6. Lit-proef (test eerst)

- Browsertests eerst: inloggen met wachtwoord, met een code, een verkeerde code, uitloggen; ingelogd blijven (fase 2,
  beslissing 9): op 320, 360 en 390 px geen vinkje en altijd `rememberMe: true` (het vinkje vanaf 768 px volgt in fase
  5c); aanmelden vanaf Start in één tik met ongedaan maken, waarbij de melding met Ongedaan maken blijft staan en een
  melding zonder knop verdwijnt (beslissing 37); de iOS-15-variant zonder `Origin`; axe en toetsenbord op elke
  toestand; Start opnieuw ophalen na terugkomen (beslissing 36); geen beweging bij `prefers-reduced-motion: reduce`
  (beslissing 37); het label "Vandaag" bij een vaste klok, ook met de telefoon op een andere tijdzone, en geen label bij
  een ronde van morgen (beslissing 48).
- App-shell, router, API-client, vertalingen, Inloggen, Code invullen en Start (beslissing 10), alleen als die drie
  goedgekeurd zijn.
- `docs/frontend.md`: de patronen uit de proef (light DOM, eigenschappen, gebeurtenissen, formulieren, focus en
  `aria-live`, fouten, vertalingen).

### T7. Evaluatie

- De punten van beslissing 11 hier in het plan. Daarna stop ik tot je akkoord.

### T8. Overige ontbrekende velden (test eerst)

- `walkers` en `outcomeKind` in `/rounds` (beslissing 21), `outcomeKind` in `/me/rounds`, en `actions` (beslissing
  22), met OpenAPI, Hurl, pariteit en de matrixtests waar de Voters meedoen. Na akkoord op voorstel 52 volgt `actions`
  ook de toestand van de ronde, met een test per rij van die tabel.
- `channel` op terugmelding en opmerking (beslissing 38): domeintest dat de handler het kanaal uit `ExecutionContext`
  opslaat, migratie op MariaDB 10.11 en MySQL 8.4, OpenAPI en Hurl voor `GET /rounds/{id}`, en de voorbeelddata
  `demo` met één terugmelding via `mcp`. `get_round` via MCP geeft het veld ook, zoals elk veld van de handler.
- `publicSpaceReportUrl` (beslissing 47): de case in `SettingName`, `ChangeSettings` (alleen `https`), `GetSettings`
  en `GetPublicConfig`, met OpenAPI, Hurl, de test dat een anoniem verzoek `null` krijgt, en `demo` met een
  verzonnen adres op `example.org`.

### T9. Ronde, afmelden, opmerking en terugmelden (test eerst)

- De zes toestanden van Ronde (`round-buddy-needed`, `round-open-spots`, `round-just-full`, `round-with-others`,
  `round-alone`, `round-full`), Afgelopen ronde (`round-past`), Afmelden bevestigen (met de waarschuwing als de
  ronde daardoor een loopmaatje zoekt, en zonder ongedaan maken als de laatste loper zich afmeldt), Opmerking
  toevoegen met de hint (beslissing 23).
- Het label "via een AI-app" bij terugmelding en opmerking in Ronde (beslissing 38), met een browsertest op de
  terugmelding via `mcp` uit `demo`; het ontwerp staat op `round-past` (prompt O).
- Resultaat melden met ongedaan maken, Ronde ging niet door (modaal, beslissing 44), Mijn rondes.
- Hulp en spoed in de bovenbalk van een ronde en de kaart "Je loopt nu een ronde" op Start, tijdens een ronde
  (beslissing 46), met de tests daaruit.

### T10. Kalender en ronde plannen (test eerst)

- De wissel Week en Lijst (beslissing 5), de week met dagdelen, de lijst per dag, vorige en volgende week, `calendar-list` en `calendar-past`; Ronde plannen vanuit de
  kalender en vanuit een leeg dagdeel; Ronde wijzigen en verwijderen.

### T11. Welkom en Account (test eerst)

- Welkom en Wachtwoord instellen via de uitnodigingslink, met de melding bij 422 `password_too_weak`
  (`docs/plans/phase-2-guessable-passwords.md`) op `set-password-error`.
- Account (beslissing 41), Mijn gegevens, Bevestig dat jij het bent (modaal, beslissing 44), Mijn activiteit,
  Koppelingen (het geheim één keer getoond), Meldingen, Hulp en spoed met belknoppen in de spoedtekst (beslissing 45)
  en de link om te melden bij de gemeente (beslissing 47), uitloggen; geen Lopers (beslissing 43).
- Koppelingen met een vervaldatum die standaard 90 dagen vooruit staat (beslissing 39), met een browsertest op de
  standaard bij een vaste klok en op een 422 bij een datum na 365 dagen; Koppeling gemaakt met de zin over de mail
  (beslissing 40).
- Meldingen met de tekst uit beslissing 49.
- Account op `#/account` met de onderdelen onder `#/account/…` (beslissing 41), met een browsertest dat `#/account`
  en elk onderdeel een scherm openen. Test eerst: `BuddyNeededMail` zegt "bij Mijn account → Meldingen" en linkt
  naar `app/#/account/notifications`, de tokenmails zeggen "bij Mijn account → Koppelingen", in `nl` en `en`.
- De versie onderaan Mijn account (beslissing 42): `tools/write-version.php` met een test op de drie vormen (tag,
  tag met hash, geen tag), de Composer-hook, `VERSION` in `.gitignore`, `AppVersion` en `version` in `GET /config`
  alleen voor een ingelogd lid, met OpenAPI, Hurl en een test dat een anoniem verzoek het veld niet krijgt.
- Privacyverklaring en Toegankelijkheidsverklaring (naar `privacyUrl` en `accessibilityUrl`, anders in aanbouw) en
  Handleiding voor lopers (in aanbouw); zonder inloggen geen link naar een scherm in aanbouw (beslissing 34).

### T12. PWA (test eerst)

- Manifest-link, service worker en Start, offline (beslissing 32), met tests voor wat wel en niet in de cache komt en
  het wissen bij uitloggen; "Nieuwe versie beschikbaar"; zonder `HTMLScriptElement.supports` (iOS 15) geen service
  worker en zonder bereik `error-offline`.
- De initialen in `localStorage` (beslissing 32): het rondje staat er zonder bereik, en na uitloggen en na een 401
  staan ze er niet meer.

### T13. Geen kapotte links en foutschermen

- De browsertests uit beslissing 34: elke link naar `#/…` op elk scherm komt uit op een route van de router, en
  "Privacyverklaring" en "Toegankelijkheidsverklaring" gaan naar hun URL als die is ingesteld en anders naar
  `#/privacy` en `#/accessibility`; zonder inloggen staat er geen link naar een scherm in aanbouw.
- Tabbalk, doodlopende schermen en de router bij een fout (beslissing 44), met de tests daaruit; alleen de schermen
  die goedgekeurd zijn.

### T14. Documentatie

- `docs/adr/0010-lit-frontend.md` (de evaluatie), `docs/frontend.md`, `docs/architecture.md` (regel 6, de frontend,
  `actions`), `docs/testing.md` (browsertests en de optionele checklist met de hand), `docs/configuration.md`,
  `docs/glossary.md`, `docs/gotchas.md`; `CHANGELOG.md`; `AGENTS.md` (Commands: browsertests).
- `ACCESSIBILITY.md` in het Engels met een korte Nederlandse samenvatting, een link in de README, en
  `.github/ISSUE_TEMPLATE/accessibility.yml` (beslissing 50), zonder belofte van een antwoord of oplossing.

### T15. Plan bijwerken

- `plan.md`: Fase 5 afvinken, de afwijkingen (kalender als week, systeemlettertype, `walkers`, `outcomeKind`,
  `actions`), de endpointtabel, Fasen en stand.

### T16. Verifiëren en opleveren

- `composer test` zonder database, `symfony composer check`, de browsertests; uitvoer in het verslag, met elke check die
  niet draaide.
- Push, titel en beschrijving van de pull request, die als draft opent; CI volgen. Na jouw akkoord gaat hij van draft af
  en voegt auto-merge hem als squash samen zodra de verplichte checks groen zijn.

## Afspraken

1. Claude commit op `feature/phase-5` in kleine commits en pusht de branch. De pull request opent als draft; pas na jouw
   akkoord gaat hij van draft af, en dan volgt de merge als squash zodra CI op de laatste commit groen is (`AGENTS.md`).
   - Geen `cd`, `pushd`, `-C`, `--git-dir`, `--work-tree` of `GIT_DIR=` in dezelfde aanroep als `git add` of
     `git commit`.
   - Alleen de bestanden van die commit stagen, met letterlijke paden; daarna `git show --stat HEAD`.
2. Eerst de goedkeuring van de schermen (T2) en de proef (T3 tot en met T7); de overige schermen pas na akkoord op de
   evaluatie, en elk alleen als het goedgekeurd is.
3. Het canvas verandert alleen na akkoord op die wijziging.
4. `.env`, `.env.dev` en `.env.test` alleen lezen met `git show HEAD:<bestand>`; `.env.local`, `.env.*.local` en
   `shared/.env.local` nooit lezen of committen.
5. PHPUnit, `symfony console`, Mago, Rector, PHPStan, Composer, npm, `git push` en `gh` draaien buiten de sandbox; logs
   in de scratchpad.
6. Database, server en Mailpit start de ontwikkelaar. Draait er één niet, dan meldt Claude welke en draait de tests
   die hem nodig hebben niet. Voorbeelddata in de dev-database alleen na vragen.
7. Na elke taak wordt de tabel "Fasen en stand" in `docs/plans/plan.md` bijgewerkt.
8. Na elke wijziging aan een route, invoer of uitvoer van de API draait Claude `symfony composer openapi`. De app
   serveert het gebouwde `src/Maintenance/Infrastructure/ApiDescription/openapi.json`; dat gaat mee in dezelfde commit.
   Zonder nieuwe build faalt `CommittedDescriptionTest`.

## Open punten

Gemeld, niet in deze fase opgelost:

- **Fase 5b** bouwt het beheerscherm voor de instellingen met de contrastmelding in gewone taal (open punt van fase 3)
  en de schakelaars voor API-tokens en MCP (open punt van fase 4) en het meldadres van de gemeente (beslissing 47),
  het uur van de mail over open rondes (`openRoundsMailHour`), en de schermen voor coördinator en analist. Uit
  `docs/plans/phase-4-misuse-guards.md` (open punten) komen daar bij: bij de MCP-schakelaar de rollen die MCP gebruiken
  (`mcpRoles`, ook een lege lijst); in het ledenbeheer MCP per lid (`mcpAllowed`) en de knop die alle gekozen leden in
  één keer terugzet (`POST /admin/members/mcp-allowed/reset`); en het overzicht van alle actieve tokens
  (`GET /admin/api-tokens`) met intrekken van alle tokens van één lid
  (`POST /admin/members/{id}/api-tokens/revoke`).
- **Fase 5c** maakt de schermen responsive voor tablet en desktop, met het maandraster (`KalenderDesktop`) en het
  vinkje "Ingelogd blijven" vanaf 768 px (fase 2, beslissing 9).
- **De welkomsttekst staat op geen enkel scherm** (beslissing nodig vóór T11). De beheerder kan hem instellen en
  `GET /config` geeft hem, maar het goedgekeurde scherm Welkom heeft een vaste tekst. Tonen op Welkom maakt dat scherm
  weer concept; niet tonen maakt de instelling zinloos.
- **`GET /me` geeft `mcpAllowed`**: of MCP voor dit lid open staat. Of Koppelingen dat toont, is niet besloten.
- **De testsessie met lopers** komt na de eerste release (beslissing 3).
- **Opengrep scant geen JavaScript** (vastgesteld 12). Regels voor `frontend/` (bijvoorbeeld `innerHTML`,
  `unsafeHTML`, `eval`) kunnen erbij als de frontend groeit.
- **Privacyverklaring en Handleiding voor lopers** (beslissing 34): de tekst en zijn bron, het A4 voor lopers in
  `docs/user-guide/` met schermafbeeldingen uit de browsertests, de schermen volgens het canvas, en met de tekst de
  link naar de Handleiding op de schermen zonder inloggen.
- **Het statistiekscherm** op `/stats` blijft U5; offline terugmelden U6; pushmeldingen U4.
- **De release kopieert `frontend/` naar `public/app/`** en de installer controleert de headers op een echte host:
  fase 6b.
- **Leaflet** (U9) komt als tweede regel in `frontend/vendor/vendor.json`, met hetzelfde script.
