# Fase 5: taakplan, deel 1: basis en proef

Status: goedgekeurd op 18 november 2026, met de wekelijkse controle (beslissing 12) in plaats van Renovate en de
nieuwe afhankelijkheden uit de tabel. Op dezelfde dag ingeperkt tot de loper op een telefoon; andere rollen worden
fase 5b, tablet en desktop fase 5c (`plan.md`). De lijst van schermen met hun status staat in
`docs/design/walker/mobile/README.md`.

Gesplitst in vijf delen, elk met een eigen branch en pull request:

| Deel | Plan | Inhoud | Stand |
| --- | --- | --- | --- |
| 1 | dit plan (T1 tot en met T8, het begin van T9, T14 tot en met T16) | de basis, de proef met Lit, inloggen, Start, de doodlopende schermen, de velden in de API en de kleurthema's | klaar, in `develop` (pull request #100) |
| 2 | [phase-5-account.md](phase-5-account.md) (T11, in elf fasen) | welkom, wachtwoord instellen, Mijn account, Koppelingen, Spoed en contact | klaar, in `develop` (pull request #105) |
| 3a | [phase-5-rounds.md](phase-5-rounds.md) (T9 en T10, bekijken en meelopen) | ronde, afgelopen ronde, Mijn rondes, kalender | plan in concept; Mijn rondes is goedgekeurd, de ronde en de kalender wachten op goedkeuring |
| 3b | [phase-5-round-actions.md](phase-5-round-actions.md) (T9 en T10, wijzigen) | afmelden, opmerking, resultaat, ging niet door, ronde plannen, wijzigen en verwijderen | plan in concept; de schermen wachten op goedkeuring |
| 4 | [phase-5-offline.md](phase-5-offline.md) (T12 en T13) | offline, nieuwe versie, geen kapotte links, `ACCESSIBILITY.md` | plan in concept; vier schermen zijn goedgekeurd, `calendar-offline` wacht op goedkeuring |

Deel 3 is op 27 december 2026 verder gesplitst in 3a en 3b (beslissing 77).

Vastgesteld, de beslissingen en de afspraken staan alleen in dit plan en gelden voor alle delen. T2, de schermen
goedkeuren, loopt naast alle delen door. "Deze fase" betekent in de beslissingen alle delen samen.

Bron: `docs/plans/plan.md` (Architectuur, Frontend: PWA, responsive en toegankelijk, Branding en configuratie, Privacy
en AVG, Domeinmodel en API-ontwerp, Fase 5, Risico's en review-focus), de Open punten van `docs/plans/phase-3.md` en
`docs/plans/phase-4.md`, `docs/architecture.md`, ADR 0004 en 0006, `AGENTS.md`, de templates en routes van
`../buurtpreventie-legacy`, de code op `develop` (`d3f4b8c`), het ontwerp-canvas "Buurtpreventie v4 — schermen"
(versie `1795010071-b82c`), de npm-registry en de repository `lit/dist` op 18 november 2026. Gecontroleerd tegen
`develop` (`778f15a`) en de npm-registry op 19 december 2026. Bijgewerkt met de beslissingen en de code van `develop`
(`2258031`) op 25 december 2026, en die dag vergeleken met het canvas (versie `1798236651-1e46`): vastgesteld 20 tot
en met 29 en de beslissingen 51 tot en met 69. Op 26 december 2026 vergeleken met de versies
`1798245713-9904`, `1798311003-6a35`, `1798312551-d990` en `1798313240-274b` (vastgesteld 26).

## Doel en klaar-criterium

Een loper gebruikt de app op de eigen telefoon, ook een iPhone met iOS 15 (daar alleen online, beslissing 32):
inloggen, een ronde vinden die een loopmaatje zoekt, aan- en afmelden, een ronde plannen, terugmelden, en de eigen
gegevens beheren. De frontend is een
losse, buildless map `frontend/` met een gevendorde Lit-bundel, die alleen `/api/v1` aanroept. Eerst worden de schermen
goedgekeurd en volgt een proef met Lit; de overige schermen pas na akkoord op de evaluatie.

Klaar is deel 1 als:

- de schermen met "ja" in de tabel onder Schermen gebouwd zijn volgens hun goedgekeurde afbeelding, en elke link naar een
  scherm van een later deel In aanbouw opent;
- een loper zich op Start in één tik aanmeldt en dat ongedaan maakt (browsertest); `plan.md` vraagt hooguit drie tikken;
- de eigen code niets gebruikt wat Safari 15.0 mist (beslissing 27, test);
- axe-core op elk gebouwd scherm en elke toestand in CI geen enkele overtreding vindt (WCAG 2.2 A en AA), in Chromium,
  WebKit en Firefox, licht en donker, op 320, 360 en 390 px breed, en met de telefoon op zijn kant (568 bij 320 px, licht);
- inloggen en aanmelden met alleen het toetsenbord lukken (test);
- geen enkel scherm een CSP-overtreding geeft (test), en `frontend/.htaccess` de headers van beslissing 31 zet;
- zoekmachines de app niet crawlen of indexeren (beslissing 35, test);
- de app-shell inclusief Lit onder 100 KB gecomprimeerd blijft (test), en vanaf deel 3a onder 130 KB (beslissing 79);
- de evaluatie van Lit in een ADR staat;
- `symfony composer check` groen is, `composer test` zonder database ook, en pull request #100 groen en gemergd is.

De hele fase is klaar met deel 4.

Niet in deze fase: schermen voor coördinator, analist en beheerder (fase 5b, met het beheerscherm voor de instellingen,
de MCP-schakelaar en de contrastmelding uit de open punten van fase 3 en 4, en de beheerschermen voor MCP en tokens
uit `docs/plans/phase-4-misuse-guards.md`), en brede schermen (fase 5c, met de week in kolommen en de maandkalender op
Start).

## Schermen

De schermen worden ontworpen in het canvas "Buurtpreventie v4 — schermen" (claude.ai, privé, pagina "Mobile",
390 × 844). Een goedgekeurd scherm komt als afbeelding in de repo, onder `docs/design/<rol>/<apparaat>/` (beslissing 1);
alleen zo'n scherm wordt gebouwd. Alle schermen van deze fase zijn voor de loper op een telefoon, dus
`docs/design/walker/mobile/`.

De lijst van schermen staat alleen in `docs/design/walker/mobile/README.md`: per scherm de bestandsnaam, de titel in
het canvas, de status (beslissing 2) en de hoogte. Een nieuw scherm of een nieuwe toestand krijgt daar eerst een regel
met status "draft", in hetzelfde werk dat het aan het canvas toevoegt.
Dit plan noemt schermen bij hun bestandsnaam (`start`, `login-code-error`). Endpoints en ontbrekende velden per scherm
staan bij vastgesteld 19.

De README zegt wat goedgekeurd is, deze tabel wat gebouwd is:

| Deel | Taak | Schermen | Gebouwd |
| --- | --- | --- | --- |
| 1 | T5 | `browser-unsupported` | ja |
| 1 | T6 | `login`, `login-error`, `session-expired`, `login-code`, `login-code-error`, `start`, `start-empty`, `no-connection`, `error`, `error-offline`, `page-not-found`, `under-construction` | ja |
| 1 | T9 | `start-during-round` | ja |
| 2 | T11 | `welcome`, `welcome-logged-in`, `login-code-member`, `set-password`, `set-password-error`, `help`, `error-no-member`, de schermen onder Account (behalve `handbook`, dat later komt) en Integrations | ja |
| 3a | T9 | `buddy-needed-list`, `round-past`, `round-past-unreported`, en de schermen onder Round, My rounds (behalve `my-rounds-offline` en `my-rounds-offline-past`) en Errors with a round | nee |
| 3a | T10 | de schermen onder Calendar (behalve `calendar-offline`) | nee |
| 3b | T9 | de schermen onder Comment and withdrawal, en `report-result` en `round-not-walked` | nee |
| 3b | T10 | de schermen onder Planning a round | nee |
| 4 | T12 | `start-offline`, `calendar-offline`, `my-rounds-offline`, `my-rounds-offline-past`, `update-available` | nee |

`start`, `start-during-round`, `start-empty` en `no-connection` zijn gebouwd naar het ontwerp van 25 en 26 december
2026. Het ontwerp van 28 december 2026, met een link naar `buddy-needed-list` en een grijze rand om de
kaarten, bouwt deel 3a (`docs/plans/phase-5-rounds.md`, fase 2).

Drie schermen van 1 januari 2027 wijken in de app af van hun afbeelding. `welcome-logged-in` toont in de app ook de tip
over het beginscherm, en zegt "dan log je daar uit" in plaats van "dan log je als Mila uit". Op `login-code-member` heet
de knop in de app "Inloggen" in plaats van "Bevestigen". `confirm-identity-no-code` toont in de app ook "Geen code
gekregen? Kijk ook in je spam."

De schermen op de pagina "Desktop" (in het canvas "🟡 … · later (fase 5c)") horen bij fase 5c en hebben in die README de
status "later"; `flow` en `kleuren` zijn overzichten, geen schermen.

## Vastgesteld

### In de code

1. **`frontend/` staat naast `public/`**, en `public/app` is een symlink ernaartoe (beslissing 15). De release-workflow
   van fase 6b kopieert `frontend/` naar `public/app/` (plan, Architectuur).
2. **De e-mails linken naar hash-routes**: `app/#/rounds/<id>`, `app/#/account/notifications` en
   `app/#/welcome/<geheim>` (`RoundFacts`, `BuddyNeededMail`, `InvitationMail`). De router moet die drie dus kennen;
   `#/account/notifications` opent Meldingen, waar een lid de mail over open rondes uitzet. De mails over een nieuw
   token en over de daggrens van een token hebben bewust geen link.
3. **Het manifest staat op `GET /api/v1/manifest.webmanifest`** met `start_url` en `scope` op `<pad>/app/` (fase 3,
   beslissing 13). De frontend linkt er relatief naar (`../api/v1/manifest.webmanifest`).
4. **CSRF**: `SameOriginGuard` weigert een schrijvend verzoek van de browserfirewall zonder `Sec-Fetch-Site`, `Origin`
   of `Referer`, tenzij een `csrf-token`-header van minstens 24 tekens meekomt. Safari op iOS 15 stuurt geen van de
   drie; zonder die header is een lid daar overal buitengesloten (ADR 0006).
5. **`GET /config`** geeft de naam en korte naam, vier kleuren, logo, iconen, de taal van de vereniging, welkomst- en
   spoedtekst elk in delen met hun taal, privacy- en toegankelijkheids-URL en het minimum en maximum aantal lopers;
   `loggedIn` zegt of er iemand is ingelogd. `contact`, `contactLinks` en `version` alleen voor een ingelogd lid.
6. **Geen instelling voor de hint bij een notitie**: de catalogus (`SettingName`) heeft welkomst- en spoedtekst, niets
   voor het terugmeldformulier.
7. **Iedereen ziet de uitkomst van een terugmelding**: `GetRound` geeft `report.outcomeKind` aan elk lid, alleen de
   notitie is beperkt (`ReportReadingPolicy`).
8. **`GetRound` geeft telefoonnummers** van lopers aan lopers van dezelfde ronde (met toestemming). Die mag een service
   worker nooit bewaren.
9. **Een loper mag een eigen ronde wijzigen en verwijderen zolang er niemand anders op staat** (`RoundPolicy::mayChange`);
   annuleren mag elke loper van een begonnen ronde. "Ronde wijzigen" en "Ronde ging niet door" vragen dus geen nieuwe
   rechten.
10. **Regel 6 van `docs/architecture.md`** (de frontend roept alleen endpoints uit de OpenAPI-spec aan) bewaakt
    `FrontendApiContractTest`; `OpenApiCoverageTest` houdt spec, router en Hurl gelijk.
11. **Dependabot volgt npm in `/tests/browser`** (beslissing 13); `dependabot-automerge.yml` werkt per update-soort, niet
    per ecosysteem, en past dus ook op npm. Node 26 staat lokaal, niet op de server.
12. **De Opengrep-regels** in `.opengrep/rules/` gaan over PHP, Twig en YAML; JavaScript scant niemand.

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
    | Welkom, Wachtwoord instellen | `GET /config` (welkomsttekst, beslissing 59), `POST /auth/invitation`, `PUT /me/password` | niets |
    | Browser te oud | geen | niets |
    | Start, Start offline, Start tijdens een ronde | `GET /me` (naam), `GET /me/rounds?view=upcoming` (de eerste ronde, en het aantal voor "Daarna nog … rondes"), `GET /me/rounds?view=all&from=&to=` (een ronde die nu loopt, beslissing 46), `GET /staffing-gaps?days=7`, `PUT` en `DELETE /rounds/{id}/walkers/me` | niets, sinds T4 (beslissingen 20 en 51) |
    | Kalender (Week en Lijst) | `GET /rounds?from=&to=` | niets, sinds T8 (beslissing 21) |
    | Ronde plannen | `POST /rounds`, `GET /meeting-points`, `GET /config` | niets |
    | Afgelopen ronde | `GET /rounds/{id}` (`report.outcomeKind`, vastgesteld 7) | niets, sinds T8 (beslissing 38) |
    | Ronde (loopmaatje nodig, genoeg lopers, net vol, met anderen, alleen, vol) | `GET /rounds/{id}`, `PUT`/`DELETE /rounds/{id}/walkers/me` | niets, sinds T8 (beslissingen 22 en 38) |
    | Ronde wijzigen | `PATCH`/`DELETE /rounds/{id}`, `GET /meeting-points` | idem |
    | Opmerking toevoegen | `POST /rounds/{id}/comments`, `DELETE /comments/{id}` | niets; de hint is een vaste tekst (beslissing 23) |
    | Afmelden bevestigen | `DELETE /rounds/{id}/walkers/me` | niets |
    | Resultaat melden | `GET /outcomes`, `POST /rounds/{id}/reports`, `DELETE /reports/{id}` (ongedaan maken) | niets; de hint is een vaste tekst (beslissing 23) |
    | Ronde ging niet door | `POST /rounds/{id}/cancellation` | niets |
    | Mijn rondes | `GET /me/rounds?view=upcoming\|to_report\|all` | niets, sinds T8 (beslissingen 21 en 51) |
    | Mijn account | `GET /config` (privacy-URL, toegankelijkheids-URL, versie), `POST /auth/logout` | niets, sinds T11 |
    | Mijn gegevens | `GET`/`PATCH /me`, `GET /me/export` | niets |
    | Mijn gegevens downloaden | `GET /me/export` | niets, sinds T11 |
    | Wachtwoord instellen (via Mijn gegevens) en Nieuwe koppeling — bevestigen | `POST /auth/login-code`, `POST /auth/confirm`, bij Wachtwoord instellen daarna `PUT /me/password`; `GET /me` | niets, sinds T8 (beslissing 68) |
    | Mijn activiteit | `GET /me/activity` | niets, sinds T11 |
    | Koppelingen | `GET`/`POST`/`DELETE /me/tokens` | niets |
    | Meldingen | `GET`/`PATCH /me` (`notifyOpenRounds`) | niets |
    | Taal | `GET`/`PATCH /me` | niets, sinds T11 |
    | App op de telefoon | geen | niets |
    | Spoed en contact | `GET /config` (spoedtekst, contact, rijen van Contact en melden) | niets, sinds T11 |
    | Privacyverklaring | `GET /config` (`privacyUrl`, de link naar buiten; zonder dat geen link, beslissing 34) | de tekst in de app, later |
    | Toegankelijkheidsverklaring | `GET /config` (`accessibilityUrl`, de link naar buiten; zonder dat geen link, beslissing 34) | niets |
    | Handleiding voor lopers | geen in deze fase (beslissing 34) | de tekst: geen endpoint, `docs/user-guide/` heeft alleen `mcp.md` |

### In code en canvas, op 25 december 2026

20. **`GET /me/rounds` geeft geen namen**, alleen `walkerCount`. Start ("jij en Daan"), de kaart tijdens een ronde en
    Mijn rondes tonen ze wel. Zie beslissing 51.
21. **De Voters kennen alleen rol en deelname, niet de toestand van een ronde.** Of een ronde begonnen, vol of al
    gemeld is, bewaakt `Round` zelf: afmelden, aanmelden, wijzigen en verwijderen kan alleen vóór de start, melden
    alleen na de start van een ronde met genoeg lopers en zonder terugmelding, "ging niet door" alleen na de start
    en zonder terugmelding. Zie beslissing 52.
22. **De herinnering is instelbaar van 1 tot en met 7 dagen vooraf** (`reminderDaysAhead`), en `GET /config` geeft het
    aantal niet. "Je krijgt de dag ervoor een herinnering" klopt dus niet bij elke vereniging. Zie beslissing 53.
23. **De uitkomsten zijn een lijst van de beheerder** (`GET /outcomes`: `name` en `kind`), zonder uitlegregel, en een
    toelichting bij `nothing_to_report` bewaart de API niet (`OutcomeKind::keepsNote`). Zie beslissing 54.
24. **`GET /me/rounds?view=all` beslaat hooguit 93 dagen** (`ListingPeriod`), dus "Dit jaar 14 keer gelopen" op Mijn
    rondes heeft geen bron. Zie beslissing 57.
25. **Start heet in het canvas `Main.dc.html`**: het canvas noemt het eerste scherm altijd zo. De afbeelding blijft
    `start.png`.
26. **Het canvas heeft alle besluiten tot en met 65, 68 en 69**; 66 en 67 laten het canvas zoals het is. In versie
    `1798236651-1e46` voldoet elk scherm aan de regels van prompt Q, op 390 en 320 px breed. De 24 schermen die in die
    versie goedgekeurd zijn, zijn op 390 px gelijk aan de afbeeldingen in de repo, en titel, status en hoogte van elk
    scherm kloppen met `docs/design/walker/mobile/README.md`. `my-account`, `my-details` en `download-data` zijn
    vergeleken met versie `1798237606-7246`: tekst, titel en hoogte kloppen. Hulp en spoed (beslissing 69) veranderde na
    de goedkeuring en is weer concept, zonder afbeelding in de repo. Op Mijn account openen de twee verklaringen het
    adres van de vereniging (beslissing 34), en `flow` volgt de lijst van Mijn account (beslissing 41). Op 26 december
    2026 zijn alle 27 goedgekeurde schermen vergeleken met versie `1798245713-9904`: de afbeeldingen zijn gelijk aan het
    canvas, en titel, status en hoogte van elk scherm kloppen met de README. Daarna kregen `set-password`,
    `set-password-error` en `confirm-identity` de hulptekst met "vier" en een nieuwe export, en Mijn activiteit nieuwe
    regels (beslissing 70). In versie `1798311003-6a35` zijn 31 schermen goedgekeurd. Hun afbeeldingen in de repo, licht
    en donker, zijn gelijk aan het canvas, en titel, status en hoogte van elk scherm kloppen met de README. Daarna
    kreeg `notifications` een kader van 866 px, zo hoog als zijn inhoud, en een nieuwe export; die is vergeleken met
    versie `1798312551-d990`. Ook `not-found` en `no-access` zijn die dag goedgekeurd, samen 33 schermen; hun
    afbeeldingen zijn gelijk aan versie `1798313240-274b`. In versie `1798318669-2809` heet Hulp en spoed "Spoed en
    contact" en was `my-account` weer concept (beslissing 75). Daarna zijn `my-account`, `install-app` en de zes
    doodlopende schermen opnieuw goedgekeurd, elk met een nieuwe export, samen 33 schermen. Die 16 afbeeldingen zijn in
    tekst en maat gelijk aan versie `1798320220-e080`, en titel, status en hoogte van elk scherm kloppen met de README.
    In versie `1798321255-f28c` kwam `language` erbij en werd `my-account` weer concept, door de rij Taal
    (beslissing 76). In versie `1798321967-03b2` zijn `my-account`, `language` en `help` goedgekeurd, samen 35 schermen.
    Hun zes afbeeldingen zijn in tekst en maat gelijk aan het canvas, en titel, status en hoogte van elk scherm kloppen
    met de README. In versie `1798323193-982e` heeft `language` een andere laatste zin (beslissing 76), opnieuw
    goedgekeurd met een nieuwe export, en toont `my-rounds`, nog concept, ook een ronde die niet gelopen en een die niet
    doorgegaan is (beslissing 62).
27. **Op Welkom kent de app de naam van het nieuwe lid niet.** Het geheim uit de link gaat pas met de knop Inloggen naar
    `POST /auth/invitation` (fase 2, beslissing 12), en tot dan is er geen lid bekend. `GET /config`
    geeft de welkomsttekst wel zonder inloggen. Zie beslissing 59.
28. **Een ronde die niet gelopen is, heeft twee toestanden**: `not_walked` (geen loopmaatje) en `cancelled` (begonnen en
    afgelast, met een reden die elk lid ziet). Zie beslissing 62.
29. **Zes soorten mail gaan altijd**, naast de uitnodiging en wat een lid ook instelt: de herinnering, een loper die
    zich afmeldt waardoor er te weinig lopers zijn, een ronde die uit de planning is, de inlogcode, een nieuwe koppeling
    en een koppeling boven de daggrens. Meldingen noemt ze onder "Deze krijg je altijd".

## Voorgestelde beslissingen

### Ontwerp en goedkeuring

1. **Het goedgekeurde ontwerp staat als afbeelding in de repo**, in `docs/design/<rol>/<apparaat>/<scherm>.png`:
   rol `walker`, `coordinator`, `analyst` of `admin`, apparaat `mobile`, `tablet` of `desktop`, zodat een map zegt
   voor wie en op welk toestel een scherm is. Deze fase vult alleen `docs/design/walker/mobile/`. De afbeelding is een
   PNG-export uit het canvas op 2x (een scherm van 390 px breed wordt 780 px), in de toestand van de goedkeuring:
   scherp genoeg om randen en iconen te vergelijken, dus een maat uit de afbeelding gedeeld door twee is de maat in
   CSS-pixels. De lichte versie staat in de map zelf, de donkere onder dezelfde naam in `dark/`. Een later gewijzigd
   scherm krijgt twee nieuwe exports en een nieuwe datum. Het canvas blijft de werkplaats, de repo de vastgelegde
   versie, zodat de frontend ook te controleren is zonder toegang tot het canvas. De schetsen van het eerste plan
   (statische HTML in `docs/design/sketches/`) vervallen.
2. **De status staat in de titel in het canvas**: "· concept" (nog niet goedgekeurd, wordt niet gebouwd),
   "· goedgekeurd 20 nov" (staat als afbeelding in de repo en wordt gebouwd) of "· later (fase 5c)". Vóór de naam staat
   sinds 26 december 2026 een teken: 🔴 concept, ✅ goedgekeurd of 🟡 later. Zo blijft de status zichtbaar als een lange
   naam wordt afgekapt; het woord staat er ook, voor wie de kleuren niet ziet. Een blauwe
   notitie op de pagina "Mobile" legt de woorden uit. Een goedgekeurd scherm dat daarna verandert, gaat terug naar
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
   Het canvas gebruikt Inter via Google Fonts, met dezelfde systeemlettertypes als terugval: zo ziet een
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
    ADR 0010 legt het vast.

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
      syntax-check.js     de nieuwste syntaxis van de app (beslissing 28)
      unsupported.js      ES5, meldt een te oude browser (beslissing 28)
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
18. **Vertalingen** in `frontend/i18n/nl.json` en `en.json`; de taal is die van de loper (beslissing 76) en staat in
    `lang` op `<html>`.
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
    terugmelding), zodat kalender en Mijn rondes "Gelopen, geen bijzonderheden", "Gelopen, met opmerkingen" (beslissing
    54), "Incident gemeld" of "Nog niet gemeld" tonen. Elk lid ziet de uitkomst al in `GetRound` (vastgesteld 7).
    `reported` blijft in `/me/rounds`. `/rounds` krijgt ook `walkers` (beslissing 20), voor de Lijst van de kalender;
    ook in `list_rounds` via MCP. `/me/rounds` krijgt ze ook (beslissing 51).
22. **`GET /rounds/{id}` krijgt `actions`**: de lijst van wat het vragende lid met deze ronde mag (`sign_up`,
    `withdraw`, `change`, `delete`, `cancel`, `report`, `comment`), uitgerekend met dezelfde Voters en de toestand van
    de ronde (beslissing 52). Zo toont de frontend alleen knoppen die werken, zonder de regels te kopiëren (vastgesteld
    9). Alternatief: de frontend rekent het zelf uit rollen en status; dan staat elke regel twee keer en loopt hij uit
    elkaar.
23. **De hint bij een notitie of opmerking is een vaste tekst** in de vertalingen, onder het veld en gekoppeld met
    `aria-describedby`: "Schrijf geen namen, kentekens of signalementen. Zag je iets strafbaars? Geef het direct door
    aan de politie.", zonder de spoedtekst eronder (beslissing 58). Geen nieuwe instelling. Alternatief: een instelbare
    hint per taal (plan: "instelbare tekst"); de spoedtekst is al instelbaar en noemt de nummers, op Spoed en contact.
24. **Tegenhangers in de oude app**, voor de loper:

    | Oude app (`templates/`) | Nieuw scherm |
    | --- | --- |
    | `security/login*`, `security/reset`, `security/token` | Inloggen, Code invullen, Welkom |
    | `security/account`, `password-change`, `permitted-change` | Mijn gegevens, Wachtwoord instellen, Wachtwoord instellen (via Mijn gegevens) |
    | `page/home` | Start |
    | `walk/calendar`, `calendar-day`, `calender-new-round` | Kalender, Ronde plannen |
    | `walk/detail`, `round/detail` | Ronde (negen schermen), Afgelopen ronde, Ronde wijzigen |
    | `walk/walked`, `walk/result-form`, `result/modal*`, `result/inline` | Mijn rondes, Resultaat melden, Opmerking |
    | nieuw | Meldingen, Koppelingen, Mijn activiteit, Spoed en contact, Ronde ging niet door |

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
28. **Te oude browser**: `unsupported.js` (ES5) zet de tekst van het scherm "Browser te oud" in de pagina als de browser
    `syntax-check.js` niet kan lezen, een klein script met de nieuwste syntaxis die de app gebruikt (besloten op 26
    december 2026, T7; `nomodule` alleen mist Safari 11 tot en met 13). Ook een `<noscript>`-tekst.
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
    - `acorn` controleert elk JavaScript-bestand tegen ES2021, `unsupported.js` en `load-failure.js` tegen ES5.
    Geen geheimen, draait op elke pull request. Lokaal optioneel (`npm ci` in `tests/browser`), niet op de server.
30. **Met de hand alleen als de ontwikkelaar dat wil** (besloten op 18 november 2026): een checklist in
    `docs/testing.md` (alleen toetsenbord, VoiceOver op een iPhone, TalkBack op Android, NVDA op Windows, het hoge contrast van Windows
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

32. **Service worker `sw.js` in `app/`**, scope `app/` (fase 3, beslissing 13). Beslissing 84 gaat vóór op drie punten:
    wie de rondes bewaart, de initialen en de taal.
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
    - **Eigen naam en huisstijl, besloten op 25 december 2026: wel bewaren**: naast de initialen bewaart de app in
      `localStorage` de eigen weergavenaam, de naam in de begroeting, en uit `/config` de naam van de vereniging, de
      kleuren en de taal. Een telefoon is een persoonlijk apparaat (fase 2, beslissing 6), en de huisstijl is openbaar.
      Zonder deze velden heeft `start-offline` geen begroeting, geen kleuren en geen "jij en Daan", en mist
      `error-offline` de bovenbalk van de vereniging.
      - De app kiest de velden bij naam en bewaart nooit het hele antwoord, zodat een nieuw veld in `/me` of `/config`
        er niet vanzelf bij komt. E-mailadres, telefoon, adres, toestemming, `contact` en `contactLinks` blijven eruit.
      - Het logo staat in de cache van de service worker; zonder service worker (iOS 15) toont de bovenbalk alleen de
        naam.
      - Elk geslaagd antwoord van `/me` en `/config` ververst de velden. Uitloggen en elke 401 wissen ze, met het logo
        en de initialen.
      - Alternatief: een offline scherm zonder naam en huisstijl; dan verliest de app zijn kleuren zodra het bereik
        wegvalt, en zegt een ronde "Mila V. en Daan".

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

34. **Privacyverklaring en Toegankelijkheidsverklaring staan er alleen als de beheerder het adres invulde; Handleiding
    voor lopers is in deze fase een scherm "in aanbouw"** (besloten op 18 november 2026, zonder inloggen op 19 december
    2026, de link weg zonder adres op 25 december 2026).
    - **De twee verklaringen**: "Privacyverklaring" opent `privacyUrl` en "Toegankelijkheidsverklaring"
      `accessibilityUrl` uit `/config` (alleen `https`, door `ChangeSettings` gecontroleerd), in een nieuw tabblad met
      `rel="noopener"`, zodat de app open blijft. Is het adres leeg, dan staat de link er niet: de app heeft geen eigen
      tekst, dus "in aanbouw" zou iets beloven wat niet komt zolang de beheerder niets invult. De routes `#/privacy` en
      `#/accessibility` bestaan niet.
    - **Waar ze staan**: Privacyverklaring op Inloggen, op Code invullen en in Mijn account, Toegankelijkheidsverklaring
      in Mijn account (beslissing 41). Een notitie in het canvas zegt wanneer de link er staat.
    - **AVG**: de vereniging informeert haar lopers over hun privacy (artikel 13). Hoe ze dat doet, is aan haar;
      `privacyUrl` is één manier, dus de app waarschuwt niet als die leeg is.
    - **Handleiding voor lopers**: de link staat in Mijn account (beslissing 75) en gaat naar `#/handbook`, het scherm
      `under-construction`, want de tekst heeft nog geen bron. Dat scherm toont de naam van de pagina, een korte uitleg
      in B1 uit de vertalingen (nl en en) en een weg terug. "Privacyverklaring" in de afbeelding is een voorbeeld van
      zo'n naam. Het ontwerp in het canvas (`handbook`) is de maat voor de fase die de tekst levert. Voor de
      privacyverklaring is er geen scherm: de app linkt alleen naar de pagina van de vereniging (26 december 2026).
    - **Zonder inloggen geen link naar een scherm in aanbouw**: In aanbouw heeft een link naar Spoed en contact, en die
      werkt pas na inloggen (beslissing 44).
    - **Geen kapotte link**: de browsertests volgen elke link naar `#/…` op elk scherm en falen als een link op Pagina
      niet gevonden uitkomt (beslissing 44).
    - **Alternatief**: de link laten staan en zonder adres In aanbouw tonen; dan leest de loper dat er iets komt,
      terwijl alleen een instelling leeg is.
    - **Tests**: met `privacyUrl` en `accessibilityUrl` wijzen de links daarheen; is één van de twee leeg, dan ontbreekt
      alleen die link, in Mijn account, op Inloggen en op Code invullen. Zonder inloggen staat er nergens een link naar
      `#/handbook`; wie die route dan opent, komt op Inloggen en daarna op die route (beslissing 44).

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

36. **Terug in de app haalt een scherm met een lijst zijn gegevens opnieuw op** (besloten op 21 november 2026): Start,
    Koppelingen en Mijn activiteit, en vanaf deel 3a Ronde, Mijn rondes en Kalender. Een app op het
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
    mag vier dingen (de eerste twee besloten op 19 december 2026):
    - een melding zonder knop laten verdwijnen ("Aangemeld voor ronde 21:00"). Wat die zegt, staat ook op het scherm
      zelf ("Je loopt mee"), en `role="status"` leest hem voor (WCAG 4.1.3);
    - een venster opnieuw uitrekenen dat aan de klok hangt (beslissing 46). De toestand volgt dan uit de gegevens van
      de API en de klok, niet uit een wachttijd na een handeling;
    - een verzoek stoppen dat na 10 seconden geen antwoord heeft (`ANSWER_WITHIN` in `api.js`). Het scherm toont dan
      hetzelfde als zonder bereik;
    - een wachttijd aftellen die de API oplegt: wachten na te veel pogingen, en de knop "Stuur een nieuwe code".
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
    beslissing 4). Het scherm `integration-created` zegt dat in de melding bovenaan: "Je krijgt hierover ook een
    mail." Zo schrikt een lid niet van een mail over een koppeling die het zelf maakte. De mail noemt de koppeling een
    token ("Trek het token in bij Mijn account → Koppelingen"): in teksten over een AI-app via MCP is "token" de
    uitzondering uit `docs/writing.md`, en de mail noemt het pad dat het lid ziet (Mijn account → Koppelingen,
    beslissing 41). Alternatief: geen zin op het scherm; dan leest het lid de mail pas als het al twijfelt.

### Account

41. **Mijn account zit achter het rondje met initialen rechtsboven, en `#/account` opent het** (besloten op 26 november
    2026, rechtsboven op 28 november 2026). Rechtsboven in de bovenbalk van elk scherm waar de loper is ingelogd staat
    een rondje met de initialen van de loper, als link naar `#/account`, met "Mijn account" en de initialen als naam
    voor schermlezers ("Mijn account, MV"), en een tikvlak van minstens 44 × 44 px. Het scherm heet "Mijn account" en
    heeft twee groepen met een kop (besloten op 26 december 2026): INSTELLINGEN met Mijn gegevens, Meldingen, Weergave
    (beslissing 72), Taal (beslissing 76) en Koppelingen, en INFORMATIE met Spoed en contact, Handleiding voor lopers
    (beslissing 75), App op de telefoon (beslissing 73), Mijn activiteit, Privacyverklaring en
    Toegankelijkheidsverklaring (beslissing 34). Uitloggen staat los daaronder, met onderaan de versie van de app
    (beslissing 42); geen Lopers (beslissing 43). De navigatie onderaan heeft geen tabblad voor Mijn account (beslissing
    44). De onderdelen staan onder `#/account/…`: `#/account/details`, `#/account/notifications`, `#/account/display`,
    `#/account/language`, `#/account/install-app`, `#/account/integrations`, `#/account/activity`. Zo opent de link
    `app/#/account` in een mail die al verstuurd is het scherm dat de mail noemt, zonder doorverwijzing. De mails en
    schermen wijzen het pad met de naam van het scherm: de mail over een ronde die een loopmaatje zoekt
    (`BuddyNeededMail`) zegt "Zet het dan uit bij Mijn account → Meldingen" ("under My account → Notifications") en
    linkt naar `app/#/account/notifications`; de mails over een token zeggen "Trek het token in bij Mijn account →
    Koppelingen" ("under My account → Integrations"), zonder link; `set-password` zegt "Later instellen kan via Mijn
    account → Mijn gegevens.". In het canvas heet het bestand `my-account`. Alternatieven: een tabblad Account onderaan,
    en een bel voor Meldingen rechtsboven. Een tabblad Account maakt het rondje dubbel en de tabbalk voller voor een
    scherm dat de loper zelden opent. Een bel leest als een inbox met ongelezen berichten, met een teller; Meldingen is
    een schakelaar voor mails, en de app heeft geen berichten om te lezen tot pushmeldingen (U4). Een apart scherm
    Instellingen zet dezelfde rijen een tik dieper en laat Mijn account bijna leeg achter. Een pad als "rechtsboven bij
    je initialen → Meldingen" is concreter, maar te lang voor een mail en klopt niet meer zodra de bovenbalk verandert;
    de naam "Mijn account" staat als kop op het scherm.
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
      naast `contact` en `contactLinks`. Een openbaar versienummer zegt een aanvaller precies welke bekende
      kwetsbaarheid een installatie die nog niet bijwerkte heeft.
43. **De loper heeft geen scherm Lopers** (besloten op 26 november 2026): Mijn account heeft er geen rij voor
    (beslissing 41). Wie met je meeloopt staat met naam en telefoon (bij toestemming) bij de ronde (vastgesteld 8), en
    de coördinator staat bij Spoed en contact; voor die twee momenten heeft een loper de lijst niet nodig. Zo ziet een
    loper alleen de telefoonnummers van de lopers op dezelfde ronde, niet die van de hele groep. De oude app had wel een
    ledenlijst voor lopers (`member/list`); dat vervalt.
    - **`GET /members` blijft** zoals fase 2 hem bouwde: de API verandert niet, en de coördinator kan hem in fase 5b
      gebruiken. De frontend roept hem in deze fase niet aan.
    - **Canvas**: de link naar Lopers gaat uit `my-account`, en het scherm `walkers` gaat van de pagina Mobile.
    - **Alternatieven**: Lopers onder Account in een eigen groep, een vijfde tabblad, of een link bij Spoed en contact.
      Onder Account gaat het niet over je eigen account, een tabblad maakt de navigatie drukker voor iets wat zelden
      nodig is, en Spoed en contact moet kort blijven.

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
      Ronde ging niet door, Opmerking toevoegen, Opmerking verwijderen, Ronde verwijderen, Koppeling intrekken en de
      twee schermen die om een code vragen. Die sluiten met één "Annuleren", bovenaan op de plek van "Terug"; onderaan
      staat alleen de hoofdknop. Ronde ging niet door is net als Afmelden bevestigen een bevestiging (beslissing 27), en
      een code vragen is een stap bij een gevoelige actie, waarna de loper terugkomt waar die was (besloten op 19
      december 2026). De kop en `<title>` noemen de actie waarvoor de loper bevestigt, zodat de loper ziet dat die bij
      dezelfde actie is (besloten op 25 december 2026). De twee acties:
      - **Wachtwoord instellen**, vanuit Mijn gegevens (`confirm-identity`): de code en het nieuwe wachtwoord op één
        scherm, met één knop "Wachtwoord opslaan", en daarna terug naar Mijn gegevens. De app stuurt eerst de code en
        alleen als die klopt `PUT /me/password`. Een fout staat bij het veld waar die over gaat; is alleen het
        wachtwoord te zwak, dan blijft de bevestiging staan en vraagt de app niet om een nieuwe code. Wat het scherm
        verder doet, staat in `docs/design/walker/mobile/confirm-identity.md`.
      - **Nieuwe koppeling**, vanuit Koppelingen (`confirm-identity-integration`): alleen de code, en daarna het
        formulier van beslissing 55.

      Ook geen tabbalk zolang de loper niet is ingelogd: Inloggen, Code invullen, Welkom, Wachtwoord instellen (via
      de uitnodiging) en Browser te oud.
    - **Bovenbalk**: rechtsboven het rondje met initialen naar Mijn account (beslissing 41), op elk scherm waar de
      loper is ingelogd. Spoed en contact staat in de bovenbalk alleen tijdens een ronde (beslissing 46), en verder in
      de lijst van Mijn account en op de doodlopende schermen.
    - **Zonder inloggen** is er geen bovenbalk en geen Spoed en contact: `contact` en `contactLinks` krijgt alleen een
      ingelogd lid (beslissingen 42 en 74). Elk scherm zonder inloggen heeft onderaan, op dezelfde plek en in deze
      volgorde, "Lukt het niet? Vraag het je coördinator." en "Spoed of gevaar? Bel direct 112.", als gewone tekst:
      zonder inloggen staat er geen belknop op het scherm, ook niet voor 112. Een belknop is snel per ongeluk aangetikt,
      en wie een scherm zonder inloggen opent, is nog geen lid van wie we weten wie het is; de belknop is er voor een
      ingelogde loper. De uitzondering staat in beslissing 86: zonder verbinding weet de app niet of er iemand is
      ingelogd, en dan opent Spoed en contact met de knop "Bel 112".
    - **Knoppen van een ronde** (onder meer Resultaat melden en Afmelden) staan in een vaste balk direct boven de
      tabbalk; de inhoud scrolt erachter. Met de tabbalk erbij is een ronde langer dan 844 px, en anders staat de
      belangrijkste actie onder de vouw. `scroll-padding-bottom` houdt een element met focus boven de twee balken
      (WCAG 2.4.11).
    - **Doodlopende schermen**: Pagina niet gevonden, Ronde niet gevonden, Geen toegang, Hier liep iets mis, Er ging
      iets mis (zonder bereik) en In aanbouw. Elk heeft dezelfde opbouw: de kop (`h1`), een illustratie als versiering
      (`aria-hidden`), een korte uitleg in B1 (wat er aan de hand is, dan wat de loper kan doen), één hoofdknop en een
      link naar Spoed en contact, zonder regel of link voor 112 (beslissing 61). Weet de app door een fout niet wie er
      is, dan is die link er niet, en staat de regel over 112 er als tekst (`error-no-member`, beslissing 86). Een
      woordgrap mag hier, en alleen hier (`docs/writing.md`). De illustraties staan als SVG in
      `docs/design/walker/mobile/illustrations/`; de README daarboven zegt welke bij welk scherm hoort en hoe je ze
      gebruikt. De bestanden hebben geen commentaar, want dat gaat bij inline gebruik mee in de app. De accentkleur is
      `#1D4ED8` en mag in de app de variabele van de accentkleur worden; `under-construction.svg` heeft geen
      accentkleur. De hoofdknop:

      | Scherm | Hoofdknop |
      | --- | --- |
      | Pagina niet gevonden, Ronde niet gevonden, Geen toegang | "Naar Start" |
      | Hier liep iets mis, Er ging iets mis | "Opnieuw proberen" |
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
      | 5xx van de API bij laden | Hier liep iets mis |
      | Geen bereik, met gegevens in de cache | Het scherm met de melding Geen verbinding (beslissingen 32 en 36) |
      | Geen bereik, zonder gegevens in de cache | Er ging iets mis, met een tekst die zegt dat er geen bereik is |
      | 5xx bij opslaan | Het formulier blijft staan met wat de loper invulde, met de fout bovenaan |
      | Geen bereik bij opslaan | Het formulier blijft staan met wat de loper invulde, met de melding Geen verbinding |

      De route na het inloggen komt alleen uit de hash van de app (`#/…`); een andere waarde wordt Start, zodat een
      link niet naar een andere site kan sturen.
    - **Focus en titel**: na elke routewissel, en als een scherm na het laden een foutscherm wordt, gaat de focus naar
      de `h1` (met `tabindex="-1"`); bij de eerste keer laden niet. `<title>` begint met de naam van het scherm, op een
      foutscherm met de fout ("Ronde niet gevonden"). De meldingen Geen verbinding en Nieuwe versie beschikbaar pakken
      geen focus en staan in een element met `role="status"`. Is Geen verbinding het antwoord op een tik van de loper,
      dan is het `role="alert"` (besloten op 26 december 2026, T7).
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
      tabel; de schermen zonder inloggen en de vaste balk van een ronde; de bovenbalk, de tabbalk met drie
      tabbladen en Spoed en contact tijdens een ronde; de modale schermen Ronde ging niet door en de twee
      die om een code vragen. Een scherm dat daardoor verandert, gaat in het canvas naar "· concept" en in
      `docs/design/walker/mobile/README.md` naar "draft".
    - **Alternatieven**: geen tabbalk op een scherm met "Terug", en "Terug" als hoofdknop op elk foutscherm. Zonder
      tabbalk ziet de loper niet in welk deel van de app die is, en een ronde uit een mail heeft geen vorige pagina in
      de app, zodat "Terug" de app verlaat. Geen bereik zonder cache als eigen scherm `no-connection` geeft één naam
      aan twee dingen: dat is al de melding onder de bovenbalk. Ronde niet gevonden voor elke onbekende route noemt
      een ronde waar het om een pagina gaat. Een eigen scherm voor een onbekende route geeft niets prijs: de routes
      staan in de JavaScript van de app, die iedereen kan ophalen.

45. **In de spoedtekst worden alleen 0900-nummers en 14 met een netnummer een belknop** (besloten op 28 november 2026,
    112 eruit op 25 december 2026). De spoedtekst is platte tekst die de beheerder kan aanpassen (vastgesteld 5);
    Spoed en contact maakt daarin alleen deze nummers belbaar:

    | Patroon | Voorbeeld | Link |
    | --- | --- | --- |
    | `0900` met het nummer erachter, met of zonder streepje of spatie | "0900-8844" | `tel:09008844` |
    | `14` met een netnummer erachter, met of zonder spatie | "14 099" | `tel:14099` |

    `112` in de spoedtekst blijft tekst, hoe vaak het er ook staat: bellen gaat alleen met de ene knop "Bel 112" van
    beslissing 66.

    `14` zonder netnummer is geen nummer om te bellen ("bel 14 en het netnummer van je gemeente") en blijft tekst. Elk
    ander getal ook: een datum, een huisnummer of een privénummer in de tekst wordt geen knop die je per ongeluk
    aantikt. De knop wordt in de DOM opgebouwd (geen `innerHTML`), met een `href` van alleen `tel:` en cijfers. Alleen
    op schermen waar de loper is ingelogd (beslissing 44). Een browsertest op de herkenning met de standaardtekst in
    `nl` en `en` en met getallen die tekst moeten blijven, ook 112.

46. **Spoed en contact staat in de bovenbalk alleen tijdens een ronde** (besloten op 28 november 2026). Snel hulp
    nodig heeft een loper als er onderweg iets gebeurt; de rest van de tijd is een knop rechtsboven op elk scherm
    ruis, en Spoed en contact staat dan in de lijst van Mijn account.
    - **Tijdens een ronde** betekent: de loper staat op de ronde, de ronde is niet afgelast (`status` is niet
      `cancelled`), er is nog geen terugmelding (`report` is leeg), en het is tussen 15 minuten vóór `startsAt` en
      4 uur erna. Een ronde heeft geen eindtijd; 15 minuten ervoor is als de lopers bij het startpunt verzamelen, en
      4 uur erna is ruim langer dan een ronde duurt, zodat een vergeten terugmelding de knop niet blijft tonen.
    - **Op het scherm van die ronde** staat "Spoed en contact" (icoon en tekst) in de bovenbalk, links van het rondje
      met initialen, als link naar `#/help`; op elk scherm van een ronde op dezelfde plek (WCAG 3.2.6). Op
      een smal scherm houdt de knop zijn tekst en wordt "Terug" alleen de pijl (beslissing 64). Buiten het venster, of
      voor een loper die niet op de ronde staat, is er geen knop. Niet in de vaste balk van de ronde: daar staat
      Afmelden, en een spoedknop ernaast is snel per ongeluk aangetikt.
    - **Op Start** staat tijdens een ronde bovenaan een kaart "Je loopt nu een ronde" met tijd en startpunt, als
      link naar die ronde; bij twee rondes in het venster de vroegste. Start zelf krijgt geen knop Spoed en contact.
      Vóór `startsAt` heet de kaart "Je ronde begint zo" ("Your round starts soon"), met "Start om 20:00" ("Starts at
      20:00"); vanaf `startsAt` "Je loopt nu een ronde", met "Gestart om 20:00", zoals op de afbeelding.
    - **Gegevens**: geen nieuw veld. Het scherm Ronde rekent het venster uit met `startsAt`, `status`, `walkers` en
      `report` uit `GET /rounds/{id}` en de eigen `id` uit `GET /me`; Start met `startsAt`, `status` en `reported`
      uit `GET /me/rounds` (`view=all` met `from` 4 uur vóór en `to` 15 minuten na nu; een ronde die over 15 minuten
      begint staat nog in `upcoming`, een begonnen ronde in `to_report`; Start haalt de ronde van de kaart uit die twee
      lijsten, zodat hij er één keer staat). Het venster volgt de klok van de telefoon
      en wordt opnieuw berekend als de app weer zichtbaar wordt (`visibilitychange`) en elke minuut zolang het scherm open is.
    - **Tests**: browsertests met een vaste klok: 16 minuten vóór de start geen knop en geen kaart, 15 minuten
      ervoor wel, 4 uur na de start niet meer; niet na een terugmelding, niet bij een afgelaste ronde en niet voor
      een loper die niet op de ronde staat; op 320 px breed staat de tekst "Spoed en contact" er
      (beslissing 64); de kaart zegt één minuut vóór de start "Je ronde begint zo" en op de start "Je loopt nu een
      ronde".
    - **Alternatieven**: Spoed en contact op elk scherm rechtsboven, een tabblad Hulp onderaan, of een duur per ronde.
      Een knop of tabblad op elk scherm staat er ook als hij niet nodig is, en een tabblad is een deel van de app,
      geen noodknop. Een duur per ronde is preciezer, maar vraagt een schemawijziging, een extra veld in Ronde
      plannen, API en MCP, en de rondes uit v3 hebben geen duur.

### Melden bij de gemeente

47. **Hulp en spoed linkt naar de plek waar de gemeente meldingen over de openbare ruimte aanneemt, als de vereniging
    een adres instelt** (vervangen door beslissing 74; besloten op 19 december 2026, in de plaats van de link naar
    BuitenBeter uit `docs/plans/plan.md`, Branding en configuratie, besloten op 26 november 2026).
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
    - **Scherm**: op Hulp en spoed, onder de spoedtekst, de link "Online melden bij de gemeente" ("Report it to the
      municipality online", beslissing 60), met een icoon voor een link naar buiten, in een nieuw tabblad met
      `rel="noopener"`. De tekst noemt geen dienst: die kiest de vereniging met het adres.
    - **Privacy**: de link draagt geen gegevens (geen plek, ronde of tekst) en de app stuurt zelf niets naar de
      gemeente; `Referrer-Policy: no-referrer` (beslissing 31) houdt ook het adres van de app buiten het verzoek.
    - **Waarom in deze fase**: Hulp en spoed hoort bij deze fase, en de link staat op het scherm in het canvas.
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
    Nederlandse tekst; plan, Domeinmodel en API-ontwerp). Bij `notifyOpenRounds` staat "Mail over rondes die een
    loopmaatje zoeken" ("Email about rounds that need a buddy"), met daaronder "Je krijgt een mail als een ronde een
    loopmaatje zoekt. Hooguit één mail per dag." ("You get an email when a round needs a buddy. At most one email a
    day."; tekst van het scherm dat op 26 december 2026 is goedgekeurd). Het scherm belooft geen mail bij elke nieuwe
    ronde en noemt geen uur: dat stelt de beheerder in, en `GET /config` geeft het niet. Tot de scheduler van fase 6b er
    is, gaat er geen mail over open rondes uit; de tekst klopt vanaf de eerste release.

### Verklaring over de software

50. **`ACCESSIBILITY.md` beschrijft de toegankelijkheid van de software** (besloten op 25 december 2026; plan, Fase 5),
    los van de verklaring van de vereniging waar Mijn account naar linkt (beslissing 34). Het noemt alleen wat echt
    getest is: de browsertests en axe-core uit beslissing 29 met hun browsers en breedtes, en een controle met de hand
    (beslissing 30) alleen als die gedaan is. iOS 15 staat er als niet op een toestel getest (beslissing 27). Een
    probleem melden gaat met een eigen issueformulier, `.github/ISSUE_TEMPLATE/accessibility.yml`.

### Uit de vergelijking van plan, code en canvas

De beslissingen 51 tot en met 59 zijn besloten op 25 december 2026.

51. **`/me/rounds` krijgt ook `walkers`** (vastgesteld 20): dezelfde weergavenamen als in beslissing 20, ook in de
    MCP-tool op dezelfde handler. De proef heeft het veld nodig voor "Je volgende ronde" op Start, dus het zit in T4.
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
    ("Alleen lezen" of "Lezen en wijzigen", dus `read` of `read` en `write`; geen `admin` voor een loper) en
    vervaldatum, standaard 90 dagen vooruit. "Wijzigen" en niet "aanmelden", want met `write` kan een AI-app ook een
    ronde plannen, afmelden, een resultaat melden en een opmerking toevoegen; de mail over een nieuwe koppeling gebruikt
    hetzelfde woord. De weg is Koppelingen, zo nodig bevestigen (beslissing 68), Nieuwe koppeling, Koppeling gemaakt.
56. **Start toont een tegel "Nog te doen" met "Resultaat melden"** als er een gelopen ronde zonder terugmelding is, uit
    `GET /me/rounds?view=to_report&limit=2`: twee, want de ronde van de kaart (beslissing 46) valt af. `plan.md` noemt Terugmelden als een van de drie dingen op Start.
    Alternatief: het alleen op Mijn rondes zetten en `plan.md` aanpassen; dan vindt een loper het melden pas via het
    derde tabblad.
57. **Weg uit het ontwerp**: "Dit jaar 14 keer gelopen" op Mijn rondes (vastgesteld 24), en de links naar Mijn activiteit
    en Koppelingen in Mijn gegevens, die al in Mijn account staan (beslissing 41).
58. **Onder een notitieveld staat alleen de hint, niet ook de hele spoedtekst** (wijzigt beslissing 23). De spoedtekst
    is langer dan het veld; onder een klein veld leest niemand hem, en de hint verdwijnt erin. Spoed en contact blijft
    de plek van de spoedtekst.
59. **Welkom toont de welkomsttekst van de vereniging** (`welcomeText` uit `GET /config`, zonder eigen tekst de
    standaardtekst), op de plek van de vaste uitleg over de loopgroep.
    - **Opbouw**: de kop "Welkom", zonder naam (vastgesteld 27), de welkomsttekst, de vaste zin dat de uitnodiging één
      keer en twee dagen werkt, de tip over de app op het beginscherm (beslissing 73), de knop Inloggen en de twee regels
      onderaan (beslissing 44).
    - **Platte tekst**: een lege regel begint een alinea. De app toont hem als tekst, nooit als HTML, en maakt geen
      link of belknop van een adres of nummer: zonder inloggen staat er geen belknop op het scherm.
    - **Lengte**: een tekst mag 2000 tekens zijn. Dan scrolt het scherm en staat Inloggen onder de vouw; de
      standaardtekst past op 844 px. De app kapt niets af.
    - **Goedkeuring**: het scherm is met de tip goedgekeurd op 26 december 2026.
    - **Tests**: een browsertest met de standaardtekst, met een eigen tekst van twee alinea's met HTML-tekens en een
      telefoonnummer, en met 2000 tekens op 320 px breed.
    - **Alternatieven**: de vaste tekst houden; dan doet de instelling niets. De tekst op Start; daar staat hij elke
      dag in de weg. De naam in de link of een extra verzoek; dat geeft de naam prijs aan wie de link heeft, voor
      alleen een begroeting.

### Uit de controle van de schermen

De beslissingen 60 tot en met 69 zijn besloten op 25 december 2026, bij de controle van de schermen. 60 tot en met 63,
65, 68 en 69 staan in het canvas en prompt Q controleert ze; 64 en 66 gelden alleen voor de app, en 67 gaat over
de schermen van de beheerder in fase 5b.

60. **De link om te melden bij de gemeente heet "Online melden bij de gemeente"** ("Report it to the municipality
    online"; vervangen door beslissing 74; wijzigt de tekst in beslissing 47). De standaardtekst erboven begint al met
    "Iets kapot of vies op straat? Meld het bij de gemeente", dus de link herhaalt die zin. De spoedtekst zelf blijft:
    die is van de vereniging, en zonder adres is er geen link. Alternatief: de zin uit de standaardtekst halen; dan mist
    een vereniging zonder adres hem.
61. **Een belknop voor 112 staat alleen op Spoed en contact**, zodat niemand per ongeluk het alarmnummer belt. Geen
    ander scherm waar de loper is ingelogd noemt 112 in een tekst van de app: een ronde en de doodlopende schermen
    (beslissing 44) hebben alleen de link naar Spoed en contact. Wat een loper zelf in een notitie schrijft, blijft
    staan. De Handleiding voor lopers (`handbook`, later) noemt 112 alleen voor acuut gevaar of spoed, als gewone tekst:
    "Bij acuut gevaar of spoed: bel altijd eerst 112." De loper opent Spoed en contact en belt daar: de link staat op
    elk doodlopend scherm, en tijdens een ronde in de bovenbalk (beslissing 46). Zonder inloggen is Spoed en contact
    niet te openen; daar blijft "Spoed of gevaar? Bel direct 112." staan, als gewone tekst (beslissing 44). Beslissing
    86 heeft twee uitzonderingen: `error-no-member` heeft geen link, en zonder verbinding opent Spoed en contact ook als
    de app niet weet wie er is. Alternatief: 112 als link in een regel op die schermen; dat scheelt een scherm, maar één
    verkeerde tik belt het alarmnummer.
62. **Een afgelaste ronde heet "Afgelast", een ronde zonder loopmaatje "Niet gelopen"** (vastgesteld 28; de naam
    "Afgelast" is van 28 december 2026, `phase-5-rounds.md`, Ontwerp, punt 12), in Kalender, Mijn rondes en Afgelopen
    ronde. Op Mijn rondes staan ze met de gelopen rondes onder de kop "Eerdere rondes". Welke status de tekst op "Ronde
    ging niet door" noemt, staat open (`phase-5-round-actions.md`, Open vraag 1). Alternatief: één naam voor beide; dan
    leest een loper bij noodweer dat er geen loopmaatje was.
63. **Nieuwe koppeling begint op "Alleen lezen"**. Wie niet kiest, geeft zo het minste recht; wijzigen namens de loper
    is een bewuste keuze. Alternatief: "Lezen en wijzigen" vooraf gekozen; dat scheelt een tik voor wie
    dat wil.
64. **Op een smal scherm (tot 360 px) houdt "Spoed en contact" in de bovenbalk van een ronde zijn tekst; "Terug" wordt
    daar alleen de pijl**, met "Terug" als naam voor schermlezers. Het canvas doet het op 320 px ook zo; op 390 px, en
    dus op de afbeelding, staat er "Terug". De app doet dit met een media query: een container query kent Safari op
    iOS 15 niet. Alternatief: van "Spoed en contact" alleen het icoon; dan moet een loper het icoon herkennen, juist
    tijdens een ronde.
65. **Code invullen zegt niet dat er een code gemaild is.** Onder de kop staat het getypte e-mailadres op een eigen
    regel, met daaronder "Is dit adres bij ons bekend? Dan krijg je een mail met een code van 6 cijfers." ("Is this
    address known to us? Then you will get an email with a six-digit code."). De server mailt een onbekend adres niets
    en zegt dat ook niet (`plan.md`, WCAG 2.2 niveau AA), dus "Er is een code gemaild" klopt dan niet: wie een typefout
    maakt, blijft wachten. De tekst is in elke toestand hetzelfde. Alternatief: "Er is een code gemaild"; dat verraadt
    ook niets, maar is niet altijd waar.
66. **Spoed en contact heeft altijd precies één knop "Bel 112"** ("Call 112"), wat er ook in de spoedtekst staat. Die
    knop is de enige plek in de app om 112 te bellen (beslissing 61), en de beheerder kan de spoedtekst aanpassen
    (vastgesteld 5). De knop staat onder de eerste alinea die 112 noemt, zoals in het canvas. Noemt geen alinea 112, dan
    staat de knop bovenaan het blok "Spoed of gevaar", boven de tekst. Hij hoort bij de app en niet bij de instelling:
    hij staat er ook als `GET /config` niet laadt. Alternatief: alleen een knop als de tekst 112 noemt; dan verdwijnt
    die met één wijziging van de tekst. Of 112 verplicht maken in de instelling; dan mislukt het opslaan van een tekst
    die verder klopt.
67. **Of AI-apps (MCP) aan staan, ziet de beheerder en niet de loper** (besloten op 25 december 2026). Koppelingen
    heeft daar geen regel over. In fase 5b laat het beheerscherm bij de instellingen zien of MCP
    aan staat en voor welke rollen, en het ledenbeheer per lid of AI-apps voor dat lid aan staan. Dat is zo als
    `apiAccess` en `mcpAccess` aan staan en het lid `mcpAllowed` heeft of een rol uit `mcpRoles`; `GET /admin/settings`
    en `GET /admin/members/{id}` geven die velden al, dus de API verandert niet. Alternatief: een regel op Koppelingen;
    dan krijgt elke loper een melding over een instelling die alleen de beheerder kan wijzigen.
68. **Bevestigen gaat altijd met een code per mail** (besloten op 25 december 2026), bij Wachtwoord instellen en bij
    Nieuwe koppeling (beslissing 44). Zo is er één manier voor elke loper, ook voor wie geen wachtwoord heeft.
    - **De API neemt een code aan als bevestiging**: `POST /auth/confirm` krijgt naast `{password}` ook
      `{challengeId, code}`, met het id uit `POST /auth/login-code`. De code moet van het lid van de sessie zijn; een
      code van een ander lid is `login_code_ended`. Een foute code geeft `login_code_wrong` met `attemptsLeft`, zoals
      bij inloggen, en laat de sessie en ingelogd blijven staan.
    - **Niet via `POST /auth/login-code/verify`**: dat is een nieuwe login. Een foute code wist daar de cookie van
      ingelogd blijven, en een goede code zonder `rememberMe` ook.
    - **Het wachtwoord blijft mogelijk in `POST /auth/confirm`**, voor scripts zoals Hurl die geen mail lezen. De
      frontend gebruikt het niet.
    - **Alleen als het nodig is**: een sessie die in de laatste 15 minuten inlogde of bevestigde, is al recent
      (fase 2, beslissing 15). `GET /me` geeft daarvoor `recentlyAuthenticated`, altijd `false` met een API-token. Is
      dat `true`, dan vraagt de app geen code. Verloopt de termijn tijdens het invullen, dan geeft de API 403
      `reauthentication_required`; de app vraagt dan alsnog een code, en wat de loper invulde blijft staan.
    - **De code gaat weg bij het tikken op de knop**, niet bij elk openen van het scherm, want per adres gaan er
      hooguit 3 codes per uur, inloggen meegeteld. Bij 429 zegt het scherm wanneer het weer kan.
    - **Werkt de mail niet**, dan logt wie een wachtwoord heeft uit en weer in, en is de sessie recent. Wie geen
      wachtwoord heeft, wacht tot de mail werkt; die kan dan ook niet inloggen.
    - **Koppelingen** zegt "Je bevestigt eerst met een code per mail.", zoals op de goedgekeurde
      afbeelding.
    - **Alternatief**: het wachtwoord vragen aan wie er een heeft. Dan zijn er twee versies van elk scherm en moet de
      API vertellen of een lid een wachtwoord heeft. Het is niet veiliger, want iedereen kan ook daar de code kiezen.
    - **Tests**: een goede code maakt de sessie recent zonder nieuwe login in het auditlog; een foute, verlopen of
      gebruikte code en een code van een ander lid niet, en ingelogd blijven blijft dan staan.
69. **De standaardtekst van Spoed en contact noemt een misdrijf en iets verdachts bij 112** (besloten op 25 december
    2026): "Is er gevaar, of zie je een misdrijf of iets verdachts? Bel 112." ("Is there danger, or do you see a crime
    or something suspicious? Call 112."). Dat is wat een loper onderweg het eerst tegenkomt, en de politie vraagt
    daarvoor 112 te bellen. De tekst staat in `translations/settings.nl.yaml` en `settings.en.yaml` en geldt voor een
    vereniging zonder eigen spoedtekst. "Iets verdachts" gaat over de situatie en niet over een persoon. `help` is
    daarna opnieuw goedgekeurd, op 26 december 2026, met een nieuwe export. Alternatief: "gebeurt er nu iets ernstigs";
    dan is niet duidelijk dat iets verdachts ook telt, en deelt een loper het misschien alleen in de groepsapp.
70. **Een regel op Mijn activiteit begint met wat er gebeurde, zonder "Je"** (besloten op 26 december 2026), zoals
    "Aangemeld voor de ronde van donderdag 19 november, 20:00". De teksten voor elke soort activiteit, in het Nederlands
    en Engels, staan in `docs/design/walker/mobile/my-activity.md`. T11 zet ze in `frontend/i18n/`, met een test dat elke
    actie die op naam van een lid in het auditlog komt een eigen tekst heeft.
    - **De API krijgt de datum van een ronde** (akkoord op 26 december 2026): `GET /me/activity` geeft van een ronde
      alleen het id. Daar komt een veld `roundStartsAt` per regel bij, `null` bij een verwijderde ronde en bij een regel die niet
      over een ronde gaat. Audit leest de tijden in één keer via een interface in `Shared\Domain` die Patrol invult,
      zoals bij `MemberDirectory`. Dat gebeurt in T11, test eerst.
    - **Alternatieven**: de app haalt elke ronde apart op, dat zijn tot 50 verzoeken per pagina; of het auditlog bewaart
      de datum bij elke regel, maar dan houden bestaande regels geen datum en klopt die niet meer als de ronde wijzigt.
71. **Een vereniging kiest een kleurthema of stelt zelf kleuren in** (besloten op 26 december 2026). De thema's zijn
    Blauw (de standaard, de kleur van het ontwerp), Bruin, Groen, Paars en Grijs; de onderbouwing en de
    contrasten staan in [themes.md](../design/themes.md). Elk thema heeft kleuren voor licht en donker, en het toestel
    van de loper bepaalt welke er te zien zijn, tenzij de loper zelf kiest (beslissing 72).
    - **Nu in de API**: de instelling `colorTheme`, met `custom` voor eigen kleuren. De vier kleuren in `GET /config`
      blijven, dus de app en de mails veranderen niet. Zonder eigen icoon toont de app het logo
      uit het ontwerp in de kleur van de vereniging.
    - **Eigen kleuren en een thema gaan niet samen**: een eigen kleur maakt het thema `custom`, en een ander thema haalt
      de eigen kleuren weg. Anders blijven er kleuren staan die niemand ziet. Het auditlog bewaart de oude waarden.
    - **Het logo staat in donkere modus op een wit vlak**, zoals in de mails: een donker logo met een doorzichtige
      achtergrond valt anders weg.
    - **De donkere kleuren zijn die van het canvas**, goedgekeurd op 26 december 2026: pagina `#121418`, kaart
      `#1c2026`. Een eigen kleur voor donker wordt getoetst tegen die kaart, en dat is strenger dan de eerdere `#121212`.
      De mails houden `#121212`: wat op de kaart genoeg contrast heeft, heeft dat daar ook.
    - **Later**: in fase 5b het scherm om een thema te
      kiezen, met hulp bij het contrast van eigen kleuren.
72. **Een loper kiest zelf licht of donker en de tekstgrootte, op het scherm Weergave** (besloten op 26 december 2026),
    bereikbaar via Mijn account. De keuzes en teksten staan in `docs/design/walker/mobile/README.md`, onder Account.
    - **Standaard volgt de app de telefoon**, bij allebei. Een eigen keuze helpt wie niet weet waar die instelling op de
      telefoon zit.
    - **De keuze werkt meteen**, zonder knop om op te slaan.
    - **De app volgt altijd ook de tekstgrootte en het inzoomen van de telefoon**; Groot en Extra groot komen daar
      bovenop, met ongeveer 115% en 135%.
    - **De donkere kleuren** zijn die van beslissing 71.
    - **De app bewaart de keuze alleen op het toestel** (`localStorage`). Er is geen veld in de API nodig, de keuze
      werkt ook op Inloggen en zonder bereik, en een andere telefoon volgt zijn eigen instelling. De keuze zegt niets
      over de loper en blijft staan na uitloggen. Nadeel: een loper stelt het op elk toestel opnieuw in. Alternatief:
      bij het account; dan geldt de keuze op elk toestel, maar pas na het inloggen, en is er een veld in `Member` en
      `PATCH /me` nodig.
    - **Alternatief**: alleen de telefoon volgen, zonder scherm.
73. **De uitleg om de app op het beginscherm te zetten staat bij Mijn account, op het scherm App op de telefoon**
    (`install-app`, besloten op 26 december 2026; die dag ook hernoemd van "App op je telefoon" en verplaatst van
    INSTELLINGEN naar INFORMATIE). De teksten en stappen staan in
    `docs/design/walker/mobile/README.md`, onder Account.
    - **Eerst inloggen, dan installeren.** Op een iPhone deelt een app op het beginscherm het inloggen niet met Safari, en
      de uitnodigingslink werkt één keer. Wie installeert vóór het inloggen, opent dus een app zonder sessie. Daarom
      heeft Welkom alleen een tip zonder knop, die naar Mijn account wijst, en zegt het scherm dat een loper op een
      iPhone in de app één keer opnieuw inlogt.
    - **iPhone of Android**: de app kiest de telefoon die hij herkent, en de loper kan wisselen.
    - **In de geïnstalleerde app** (`display-mode: standalone`) staat "Je gebruikt de app al." op de plek van de keuze en
      de stappen.
    - **Geen tip op Start**, bewust: Start toont al meldingen over rondes, terugmelden, bereik en een nieuwe versie.
    - **Het manifest** (vastgesteld 3) heeft de naam, `theme_color`, `background_color` en iconen van 192 en 512 px. Een
      maskable icon ontbreekt; zonder dat zet Android het icoon verkleind op een witte vorm. T12 voegt het toe.
    - **Elk scherm onder de drie tabbladen en Mijn account heeft een eigen link terug**, linksboven, want de
      geïnstalleerde app heeft geen terugknop van de browser. Op een modaal scherm is dat "Annuleren" en op een
      doodlopend scherm de hoofdknop (beslissing 44).
    - **Alternatief**: een tip of knop om te installeren op Welkom of Start. Op Welkom gaat het op een iPhone mis, en op
      Start komt er een melding bij.
74. **De beheerder stelt de rijen onder "Contact en melden" op Spoed en contact zelf in** (besloten op 26 december 2026;
    vervangt de beslissingen 47 en 60, en de groepslink uit `docs/plans/phase-3.md`, beslissing 4a). Elke vereniging
    heeft andere plekken om iets te delen of te melden: een groep in WhatsApp of Signal, BuitenBeter of een andere app
    van de gemeente, of een telefoonnummer.
    - **Een rij** heeft drie velden, als platte tekst:

      | Veld | Regel | Voorbeeld |
      | --- | --- | --- |
      | `name` | verplicht, hooguit 40 tekens | "WhatsApp-groep van de buurt" |
      | `link` | verplicht: een `https`-adres of een telefoonnummer | `https://example.org/melden`, `14 0123` |
      | `explanation` | mag leeg, hooguit 100 tekens | "Deel hier wat je in de buurt ziet." |

    - **Hooguit vijf rijen**, in de volgorde die de beheerder kiest, zodat het scherm kort blijft. Standaard zijn er
      geen; dan staat het blok met zijn kop er niet.
    - **Een webadres** volgt de regel van `privacyUrl`: alleen `https`, met een host en zonder gebruikersnaam.
    - **Een telefoonnummer** heeft minstens vijf cijfers, want `14` met een netnummer van drie cijfers is er vijf.
      `PhoneNumber` vraagt er zes en past hier dus niet. `112` is geen rij en krijgt een eigen foutmelding: de enige
      belknop daarvoor is die van beslissing 66.
    - **Instelling**: één case in `SettingName`, `community.contact_links`, als JSON in de bestaande kolom. `groupUrl`
      en `publicSpaceReportUrl` vervallen, met `GroupLink`, `GroupService` en `InvalidGroupLink`. Zonder migratie: er
      is geen release, en `Settings` slaat een opgeslagen naam over die het niet kent.
    - **API**: `GET` en `PATCH /admin/settings` krijgen `contactLinks`, altijd de hele lijst; een fout noemt de rij en
      het veld. `GET /config` geeft `contactLinks` alleen aan een ingelogd lid en anders `null`, want wie de link van
      een groep heeft, kan meedoen en ziet de telefoonnummers van de leden. Om dezelfde reden noemt het auditlog alleen
      dát de lijst wijzigde, zonder waarde.
    - **Scherm**: een rij is één link over de hele breedte, met de naam, daaronder de toelichting en rechts een icoon
      dat uit de link volgt. Een webadres opent in een nieuw tabblad met `rel="noopener"`, en een schermlezer hoort dat.
      Een telefoonnummer wordt `tel:` met alleen de cijfers en een plus vooraan. Alles komt als tekst in de DOM.
    - **De standaard-spoedtekst** houdt twee alinea's: 112 en 0900-8844. De alinea's over de gemeente en de groepsapp
      gaan eruit, want daar zijn de rijen voor. Een eigen spoedtekst van een vereniging blijft zoals die is.
    - **Privacy**: de app stuurt zelf niets naar deze plekken, en een link draagt geen gegevens over de loper of de ronde.
    - **Beheer**: fase 5b maakt het scherm, met de drie voorbeelden uit het canvas als hulptekst. Zonder rijen leest een
      loper nergens hoe die iets bij de gemeente meldt; het scherm zegt dat tegen de beheerder.
    - **Alternatieven**: losse instellingen voor de groep en de gemeente houden; dan past een derde plek er niet bij. Of
      alles in de spoedtekst; dan wordt het rode blok lang en is een webadres geen link.
75. **Het scherm `help` heet "Spoed en contact"** (in het canvas sinds 26 december 2026; daarvoor "Hulp en spoed"), in
    de kop, in Mijn account, in de bovenbalk van een ronde en op de doodlopende schermen. De beslissingen 47 en 60 zijn
    vervangen en noemen de oude naam.
    - **Wat blijft**: de route `#/help` en de bestandsnaam `help`.
    - **In het Engels** heet het "SOS and contact" (besloten op 26 december 2026); het canvas is alleen Nederlands.
    - **De Handleiding voor lopers staat in Mijn account**, onder INFORMATIE na Spoed en contact, en niet op het scherm
      zelf (wijzigt de beslissingen 34 en 41).
    - **Volgorde**: Spoed of gevaar, Contact en melden, Coördinator.
    - **Coördinator** (besloten op 26 december 2026): de naam, met Bellen alleen als er een telefoonnummer is ingevuld
      en Mailen alleen als er een e-mailadres is. Met allebei staan de knoppen naast elkaar, onder "Bel of mail de
      coördinator". Met één van de twee staat er één brede knop, onder "Mail de coördinator" of "Bel de coördinator".
      Zonder allebei staat het hele blok er niet. Onder die tekst staat "Niet voor spoed. Bij spoed bel je 112."
76. **Een loper kiest zelf de taal, Nederlands of Engels, op het scherm Taal** (`language`, goedgekeurd op 26
    december 2026), bereikbaar via Mijn account, onder INSTELLINGEN na Weergave. De taal van de app
    komt dus niet uit `/config` (beslissing 18). De teksten staan in `docs/design/walker/mobile/README.md`, onder
    Account.
    - **De keuze werkt meteen**, zonder knop om op te slaan, en geldt voor de app en voor de mails aan de loper.
    - **De eerste keer** kiest de app de taal van de telefoon, en Engels als dat geen Nederlands of Engels is.
      Bij de eerste keer inloggen bewaart de app die taal bij het lid, als het lid er nog geen heeft. Ze geldt dan ook
      voor de mails, zodat die kloppen met wat op het scherm Taal is aangevinkt.
    - **De taal staat bij het lid**, in een veld in `Member`: in `GET` en `PATCH /me`, met een auditregel, en in
      `GET /me/export`. De server verstuurt de mails, in de taal van de ontvanger, dus de keuze alleen op het toestel
      bewaren, zoals bij Weergave, is niet genoeg.
    - **Elke tekst van de vereniging heeft één veld en staat er zoals die is geschreven**; de app vertaalt niets. Wil
      een beheerder een tekst in meer talen, dan zet die ze onder elkaar in dat ene veld: een eigen keuze. Dit geldt
      voor:
      - de welkomst- en de spoedtekst;
      - de contactteksten: de naam en de toelichting van elke rij onder Contact en melden (beslissing 74), en de naam
        van de coördinator;
      - de naam en de korte naam van de vereniging, en de afzendernaam van de mails;
      - de startpunten en de uitkomsten.
    - **De instellingen krijgen `welcomeText` en `emergencyText`**, in plaats van `welcomeTextNl`, `welcomeTextEn`,
      `emergencyTextNl` en `emergencyTextEn` (wijzigt de catalogus in `docs/plans/phase-3.md`), elk hooguit 2.000
      tekens. Er is nog geen release, dus geen vereniging heeft al een tekst om over te zetten.
    - **Is een van deze twee velden leeg**, dan toont de app de standaardtekst, in de taal van de loper. Die tekst is
      van de app en bestaat in het Nederlands en in het Engels.
    - **Wat lopers en coördinatoren zelf schrijven**, staat er ook zoals het is geschreven: een opmerking, een notitie
      bij het startpunt of de uitkomst, en de reden van een afgelaste ronde.
    - **De knoppen Bel 112 en Bel 0900-8844** en de koppen zijn van de app en staan altijd in de taal van de loper, ook
      onder een spoedtekst in een andere taal.
    - **De welkomst- en de spoedtekst zijn platte tekst** (`docs/plans/phase-3.md`, beslissing 3). Een lege regel begint
      een nieuwe alinea, een `<p>`, en één enter een nieuwe regel, met `white-space: pre-line`. Geen HTML en geen
      `nl2br`: de app voegt de tekst als tekst in, zodat er geen script in de pagina kan komen.
    - **Een regel met alleen een taalcode, zoals `[en]`**, geeft in die twee teksten de taal van alles eronder, tot de
      volgende code. De beheerder kiest zelf of die hem gebruikt. De regel komt niet in beeld. Een code is een taal van
      twee letters uit ISO 639-1; iets anders, zoals `[eng]`, blijft als tekst staan, zodat de beheerder de typefout
      ziet. Tekst zonder code krijgt de taal van de vereniging. In fase 5b staat onder het veld een korte uitleg met een
      voorbeeld.
    - **Voor schermlezers** (WCAG 3.1.2) krijgt elke alinea van deze twee teksten `lang`. De server leest de codes, en
      `GET /config` geeft elke tekst als een lijst van delen met elk een taal; een standaardtekst is één deel in de taal
      van de loper. De andere teksten van de vereniging krijgen als `lang` de taal van de vereniging. Een eigennaam,
      zoals de naam van de vereniging, heeft geen `lang` nodig: WCAG 3.1.2 maakt daarvoor een uitzondering. Een tekst
      van een loper krijgt geen `lang`: de app weet de taal niet.
    - **Alternatief voor de code**: de app herkent de taal zelf. Dat gaat mis bij korte zinnen, juist in een spoedtekst.
    - **Alternatief**: een veld per taal, zoals in de code. Dan moet de app kiezen wat een loper leest als één veld leeg
      is, en ziet de beheerder niet in één keer wat elke loper leest.
    - **Vertalen door de browser komt er niet**, ook niet met een waarschuwing erbij (besloten op 26 december 2026). De
      Translator API werkt niet in Safari, dus op geen enkele iPhone, en niet in Firefox (nagekeken op 26 december
      2026). Een vertaaldienst van buiten krijgt gegevens van de loper, zoals het IP-adres. En een fout in een vertaalde
      spoedtekst kan gevaarlijk zijn, ook met een waarschuwing.
    - **De instelling `language` is de basistaal van de vereniging**: de taal waarin beheerders schrijven en die de
      meeste lopers lezen, `nl` of `en`, standaard `nl`. Ze geldt voor de `lang` van teksten van de vereniging, en voor
      de uitnodiging en andere mails aan een lid dat nog geen taal heeft.
    - **De schermen zonder inloggen** staan in de taal van de telefoon, en in het Engels als dat geen Nederlands of
      Engels is.

### Uit de plannen voor deel 3 en 4

Alle besloten op 27 december 2026.

77. **Deel 3 bestaat uit twee losse delen**: 3a bekijken en meelopen, 3b wijzigen. Elk heeft een eigen plan, branch en
    pull request, en 3b begint als 3a gemergd is.
    - De grens loopt tussen een scherm met tabbalk en een scherm van één stap met "Annuleren". Wat niet terug kan, zit
      zo samen in één pull request.
    - Tot 3b klaar is, opent een knop van 3b In aanbouw.
    - Alternatief: hernummeren tot deel 3, 4 en 5. Dat verandert niets aan het werk, wel elke verwijzing naar deel 4.
78. **Een opmerking bij een ronde lezen alleen de lopers van die ronde en de coördinator.**
    - **Wie zich afmeldt, leest ze niet meer**, ook de eigen opmerking niet. In de API is dat al zo: afmelden haalt de
      loper van de ronde. De eigen opmerkingen staan wel in de export van de eigen gegevens.
    - **De analist leest ze niet meer**, behalve bij een ronde waar die zelf op staat. In de code mag dat nog wel; deel
      3a past het aan.
    - **De notitie bij een resultaat verandert niet**: die lezen de lopers van de ronde, de coördinator en de analist,
      want die werkt met de resultaten.
    - Alternatief: opmerkingen open voor elk lid. Dan leest de hele groep wat lopers onderling afspreken.
79. **De app mag 130 KB zijn, gecomprimeerd**, in plaats van 100 KB, vanaf deel 3a.
    - Op 27 december 2026 is ze 77 KB. De schatting is 95 KB na 3a, 110 na 3b en 120 na deel 4.
    - Op trage 4G (1,6 Mbit/s) kost 30 KB ongeveer 0,15 seconde, één keer.
    - De release van fase 6b haalt het commentaar uit de bestanden; dat scheelt ongeveer 15 KB (`plan.md`, Fase 6b). De
      grens blijft gelden voor de bestanden in de repository.
    - Wordt het toch meer, dan volgt het reserveplan uit beslissing 85.
    - Alternatief: elk scherm pas laden als het nodig is. Dan kan elk scherm apart mislukken zonder bereik.
80. **Bij het plannen en wijzigen heet het tekstveld "Waar spreken jullie af?"** en gaat het naar `startNote`. Elk lid
    leest het, en dat staat onder het veld. Een opmerking zou het gezochte loopmaatje niet zien (beslissing 78).
81. **De app vraagt om een bevestiging vóór het verwijderen van een ronde en van een eigen opmerking**, zoals bij het
    intrekken van een koppeling: het kan niet terug. Alternatief: "Ongedaan maken" bij een opmerking. Dat plaatst een
    nieuwe, met een andere tijd en onderaan de lijst.
82. **Zonder bereik heeft de app één duidelijke offline modus**, op Start, Kalender en Mijn rondes.
    - Bovenaan staat steeds dezelfde zwarte melding, met een teken en tekst en niet alleen kleur: er is geen internet,
      van wanneer de gegevens zijn, en wat pas weer kan met internet. Ze blijft staan zolang er geen bereik is.
    - De loper leest de laatst opgehaalde rondes. Een ronde openen, meelopen, plannen en melden kan niet, en dat is te
      zien: geen link, en een knop die grijs of weg is.
    - Komt het bereik terug, dan ververst de app de gegevens en verdwijnt de melding vanzelf.
    - Elk ander scherm toont `error-offline`, behalve Spoed en contact: dat blijft staan, met de knop "Bel 112"
      (beslissing 86). Een open formulier blijft staan met wat de loper invulde (beslissing 44).
    - Op iOS 15 is er geen offline modus (beslissing 32).
    - Alternatief: alleen Start zonder bereik. Dan ziet een loper buiten niet wanneer de ronde van volgende week is.
83. **Alleen het standaardicoon krijgt een maskable versie.** Een icoon van de vereniging zelf blijft heel: Android zet
    het verkleind op een witte vorm. Alternatief: het op een vlak in de hoofdkleur zetten, of een tweede upload vragen.
84. **Offline wijkt op drie punten af van beslissing 32.** Wat verder in beslissing 32 staat, blijft gelden, ook wat er
    nooit op de telefoon komt en dat uitloggen en elke 401 alles van het lid wissen.

    | Punt | Beslissing 32 | Zo wordt het | Waarom |
    | --- | --- | --- | --- |
    | Wie de rondes bewaart | de service worker, op adres | de app zelf, onder een vaste naam per lijst; de service worker bewaart alleen de bestanden van de app en het logo | Start vraagt de ronde van nu op met een adres dat elke minuut anders is, dus een cache op adres vindt dat antwoord nooit terug |
    | De initialen | apart bewaard, twee letters | niet apart; ze volgen uit de bewaarde weergavenaam | een tweede veld kan alleen maar gaan afwijken |
    | De taal | die van de vereniging, uit `/config` | die van het lid | anders opent een lid dat Engels koos de app zonder bereik in het Nederlands; een lid heeft pas een eigen taal sinds beslissing 76 |

85. **De app heeft kernschermen: wat een loper buiten of met haast nodig heeft, en wat moet werken als iets anders
    misgaat.** Ze zijn het belangrijkst voor de app, niet alleen voor de grootte.

    | Kernscherm | Waarom | Deel |
    | --- | --- | --- |
    | Spoed en contact | de enige plek met de knop voor 112; mag nooit mislukken | 2 |
    | Start | het eerste scherm, met "Ik loop mee" | 1 |
    | Inloggen en Code invoeren | zonder deze twee komt een loper er niet in | 1 |
    | de foutschermen | anders is er niets te tonen als een ander scherm mislukt | 1 |
    | Ronde | wie loopt mee, waar en hoe laat, vaak buiten gelezen | 3a |
    | Mijn rondes en Kalender | de tabbalk, en leesbaar zonder bereik (beslissing 82) | 3a |
    | Afmelden en Resultaat melden | anderen wachten erop | 3b |

    De andere schermen zijn geen kern: Mijn account en alles daaronder, Koppelingen, Welkom, een wachtwoord instellen,
    een ronde plannen, wijzigen of verwijderen, en een opmerking plaatsen of verwijderen.
    - **Bij het bouwen en nakijken gaat de kern voor**: een fout op een kernscherm wordt hersteld vóór een pull request
      van draft gaat. Moet er iets af, dan eerst buiten de kern.
    - **Bij het testen**: elk kernscherm heeft een browsertest met alleen het toetsenbord, met een traag antwoord en
      zonder bereik. Op een echte telefoon en in de testsessie na de eerste release komen ze als eerste aan de beurt.
    - **Voor de grootte is dit het reserveplan.** Komt de app na deel 3b boven 130 KB (beslissing 79), dan laadt ze de
      kern meteen, en haalt ze de andere schermen op de achtergrond op zodra Start in beeld staat. Op 27 december 2026
      is dat ongeveer 52 van de 77 KB. Dat gebeurt dan in deel 4, samen met de service worker: die voorkomt dat een app
      die open bleef, na een update een nieuw scherm bij oude bestanden laadt. Op iOS 15 is er geen service worker, dus
      daar vraagt dat een eigen oplossing.
    - Alternatief: alle schermen even belangrijk. Dan zegt niets welke fout het eerst hersteld wordt.
86. **Weet de app door een fout niet wie er is, dan heeft Hier liep iets mis geen vereniging en geen link**
    (`error-no-member`, besloten op 27 december 2026).
    - De bovenbalk heeft alleen BUURTPREVENTIE, zonder logo, naam of initialen. De onderbalk is even hoog als het menu,
      leeg en verborgen voor een schermlezer.
    - Er is geen link naar Spoed en contact: die pagina toont de gegevens van één vereniging, en de app weet niet welke
      dat is. De regel over 112 blijft staan, als tekst.
    - Zonder verbinding blijft de link staan, zoals op het goedgekeurde scherm `error-offline`, ook als de app niet weet
      wie er is. Spoed en contact toont dan alleen de knop "Bel 112", de melding en "Opnieuw proberen".
    - Weet de app zonder verbinding niet wie er is, dan heeft Er ging iets mis de vorm van Inloggen, en niet die van de
      afbeelding: bovenaan BUURTPREVENTIE (met logo en naam als de instellingen er al zijn), geen bovenbalk, initialen
      of tabbalk, de link naar Spoed en contact, en onderaan "Lukt het niet? Vraag het je coördinator." en "Spoed of
      gevaar? Bel direct 112.". Zo is de knop voor 112 te bereiken, en belooft het scherm geen tabbladen die niet
      openen.
    - Alternatief: de vorm van Inloggen met een link naar Spoed en contact, voor de knop "Bel 112".

## Nieuwe afhankelijkheden (goedgekeurd op 18 november 2026)

Alleen voor tests in CI, in `tests/browser/package.json` met `package-lock.json`, geïnstalleerd met
`npm ci --ignore-scripts`; niets daarvan gaat mee in de release. Versies en datums van npm op 18 november 2026;
cooldown 7 dagen voor patch en minor. T5 kiest opnieuw: de nieuwste versie die op die dag buiten de cooldown is. Op 19
december 2026 waren dat `@playwright/test` 1.66.0, en op 25 december 1.66.1 (17 december), met
`@axe-core/playwright` en `axe-core` 4.14.1 en `acorn` 8.19.2.

| Pakket | Waarvoor | Licentie | Versie (datum, leeftijd) | Buiten de cooldown |
| --- | --- | --- | --- | --- |
| `@playwright/test` (met `playwright`, `playwright-core`) | Browsertests in Chromium, WebKit en Firefox | Apache-2.0 | 1.65.0 (5 nov 2026, 13 dagen) | ja; 1.65.1 (13 nov, 5 dagen) nog niet |
| `@axe-core/playwright` | axe-core in Playwright | MPL-2.0 | 4.14.0 (15 okt 2026, 34 dagen) | ja |
| `axe-core` (indirect, `~4.14.0`) | De regels van axe | MPL-2.0 | 4.14.0 (5 okt 2026), vastgezet in de lockfile | ja; 4.14.1 (16 nov, 2 dagen) nog niet |
| `acorn` | ES2021- en ES5-controle | MIT | 8.19.0 (5 okt 2026, 44 dagen) | ja |

- Chromium en Firefox haalt `npx playwright install` in CI, per job één. WebKit draait daar in de image van Playwright,
  die de systeempakketten al heeft.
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
- De besluiten tot en met 63 in het canvas, met de nieuwe schermen `round-in-progress` en `new-integration`: gedaan op
  25 december 2026.
- De controle van elk scherm tegen dit plan met prompt Q: gedaan op 25 december 2026, ook na beslissing 68;
  de uitkomst staat bij vastgesteld 26. Na een grotere wijziging geef je Q opnieuw; een afwijking los je op
  vóór de goedkeuring.
- `docs/design/walker/mobile/README.md`: de afspraken (2x, een maat uit de afbeelding gedeeld door twee is de maat in
  CSS-pixels) en de lijst van schermen met per scherm de status en de hoogte in CSS-pixels.
- Jij keurt alle schermen goed (beslissing 3), ook de schermen voor inloggen die op 28 november 2026 al goedgekeurd
  waren: sinds 25 december 2026 staat elk scherm op concept, zodat je ze opnieuw bekijkt. Op 26 december waren er 35
  goedgekeurd: de negen onder Inloggen, de zes onder Start, de negen onder Account, de vier onder Koppelingen, de zes
  doodlopende schermen (beslissing 44) en `help`. Op 26 december 2026 kregen `set-password` en `set-password-error` een
  nieuwe hulptekst en een nieuwe goedkeuring: "Kies drie of vier losse woorden die niet bij elkaar horen", zonder
  voorbeeld, want een voorbeeld wordt overgenomen. `confirm-identity` heeft dezelfde tekst. Daarna is "drie of vier"
  veranderd in "vier" (T7, besluit 5), ook in het canvas en op de drie afbeeldingen; die zijn op 26 december 2026
  opnieuw goedgekeurd. Op die dag gingen `login-code` en `login-code-error` (een onderstreepte link), `integrations`
  (een rode rand om "Intrekken") en `my-account` (twee groepen en de rij Weergave, beslissing 41) terug naar concept, en
  kwam `display` erbij (beslissing 72). Die vijf, `welcome` (de tip, beslissing 73), `notifications`, `install-app`
  (beslissing 73), `not-found` en `no-access` zijn die dag goedgekeurd, en elk goedgekeurd scherm kreeg een export in
  licht en in donker. Later die dag zijn `my-account`, `install-app` (beslissing 73) en de zes doodlopende schermen
  (beslissing 75) opnieuw goedgekeurd, met een nieuwe export. Daarna kwam `language` erbij (beslissing 76), en is het
  die dag goedgekeurd met `my-account` en `help`, die na hun goedkeuring veranderd waren (beslissingen 69, 74, 75 en
  76). `language` kreeg diezelfde dag een duidelijkere zin over teksten van de vereniging en is opnieuw goedgekeurd. Op
  27 december 2026 zijn zeventien schermen goedgekeurd met een nieuwe export; welke, staat in
  [phase-5-account.md](phase-5-account.md#schermen-terug-naar-concept). Op 28 december 2026 volgden de schermen onder
  Start en My rounds. Op 29 december 2026 zijn `my-rounds-past` en `my-rounds-offline-past` opnieuw goedgekeurd met een
  nieuwe export, door de regel voor namen (`phase-5-rounds.md`, Ontwerp, punt 14). De andere schermen van deel 3a, 3b en
  4 volgen, en `handbook` komt later.
- Per goedgekeurd scherm: prompt B in de chat van het canvas (titels en een tabel), dan export via het menu van het
  canvas, dan prompt D in Claude Code met die tabel: de PNG's en de status in `docs/design/walker/mobile/`
  (beslissingen 1 en 2).

B en D horen bij elke goedkeuring, Q gaat eraan vooraf. Een eenmalige
prompt die in het canvas verwerkt is, gaat uit dit plan; de overige houden hun letter.

Het canvas is een voorbeeld, geen werkende app. Een link naar een ronde gaat naar het scherm met dezelfde toestand, ook
als de datum of de namen daar anders zijn: een eigen scherm per ronde voegt niets toe aan wat gebouwd wordt.

Wat Claude Code met het canvas kan:

- **Lezen en wijzigen** kan altijd, zolang de verbinding met claude.ai werkt. Claude leest het canvas opnieuw vóór elke
  controle of wijziging: jij en de chat van het canvas wijzigen het ook, dus een eerdere kopie telt niet.
- **Jouw wijzigingen ziet Claude niet vanzelf.** Meld ze, of stuur een opmerking in het canvas naar Claude; die komt
  alleen aan zolang de sessie loopt.
- **Eén tegelijk:** geef een wijziging aan Claude Code of aan de chat van het canvas, niet aan allebei.
- **PNG's exporteren kan Claude Code niet**, en de chat van het canvas ook niet: dat doe jij.

**Prompt B** (bij elke goedkeuring; vul de namen en de datum in):

```text
Deze schermen zijn goedgekeurd op <datum>: <bestand>, <bestand>, ...
1. Zet in project/canvas.json de titel van elk van deze schermen van "🔴 <naam> · concept" op
   "✅ <naam> · goedgekeurd <datum>".
2. Verander verder niets.
3. Geef me een Markdown-tabel met één rij per scherm, in de volgorde van de pagina Mobile, precies zo:
   | Bestand | Titel in het canvas | Hoogte (CSS px) |
   | ------- | ------------------- | --------------- |
   | login   | Inloggen            | 844             |
   Bestand is de bestandsnaam zonder .dc.html (Main heet in de tabel start), titel is de titel zonder het teken
   ervoor en zonder de status na de "·", hoogte is de volle hoogte van het scherm (844, of meer als het scrolt).
4. Noem elk scherm uit de lijst dat je niet vindt, en elk ander scherm dat al "· goedgekeurd" heeft.
```

Jij exporteert de schermen daarna via het menu van het canvas (Share, Export) als PNG op
2x, over de volle hoogte, één keer in licht en één keer met de tweak "donker" aan; de export krijgt de titel als naam
("✅ Inloggen · goedgekeurd 19 nov@2x.png").

**Prompt D** (in Claude Code, na elke export na prompt B; plak de tabel uit prompt B en vul de datum in). Jij zet
de PNG's eerst in `shared/light-mode/` en `shared/dark-mode/` (genegeerd door git): `~/Downloads` is voor Claude Code
niet leesbaar (macOS, Privacy en beveiliging).

```text
Ik heb goedgekeurde schermen uit het canvas geëxporteerd (PNG, 2x), licht in shared/light-mode/ en donker in
shared/dark-mode/. Ze zijn goedgekeurd op
<JJJJ-MM-DD>. De tabel komt uit de chat van het canvas:

<tabel uit prompt B>

Werk op de branch van het deel waar deze schermen bij horen.

1. Verplaats elk scherm uit shared/light-mode/ naar docs/design/walker/mobile/ en uit shared/dark-mode/ naar
   docs/design/walker/mobile/dark/: "✅ <titel> · goedgekeurd <datum>*.png" wordt
   <bestand>.png. Ontbreekt een bestand of zijn er meer kandidaten, stop en meld het.
2. Controleer elke afbeelding: 780 px breed en precies 2 × de hoogte uit de tabel hierboven, niet uit de README. Een
   scherm dat scrolt is hoger dan 844 (844 wordt 1688, 920 wordt 1840). Lees daarna het scherm live uit het canvas,
   vergelijk tekst, titel en hoogte met beide afbeeldingen, en kijk of er onderaan niets is afgesneden. Wijkt iets af:
   niet committen, melden.
3. Werk docs/design/walker/mobile/README.md bij: per scherm de status "approved <JJJJ-MM-DD>" en de hoogte uit de
   tabel; is die hoger dan 844, dan komt "(scrolls)" erachter (`920 (scrolls)`). Een
   scherm zonder rij krijgt er een in zijn groep; noem het.
4. Commit: "docs(design): add the approved <bestand> and <bestand> screens".
```

**Prompt Q** (controle, vóór een goedkeuring; verandert niets):

```text
Controleer elk scherm op de pagina Mobile tegen de regels hieronder. Verander niets: geen scherm, geen titel, geen
notitie. Lees de bron van elk scherm opnieuw en ga niet af op wat je eerder deed.

A. Welke schermen er zijn. Verwacht, op bestandsnaam:
   Inloggen: login, login-error, session-expired, login-code, login-code-error, welcome, set-password,
   set-password-error.
   Start: Main (Start), start-during-round, start-empty, start-offline, no-connection, update-available,
   buddy-needed-list.
   Kalender: calendar, calendar-list, calendar-past, calendar-thursday, calendar-offline.
   Ronde plannen: plan-round, form-error, change-round, delete-round.
   Ronde: round-buddy-needed, round-open-spots, round-just-full, round-with-others, round-with-daan, round-in-progress,
   round-started-alone, round-alone, round-full.
   Opmerking en afmelden: add-comment, delete-comment, confirm-withdrawal, confirm-withdrawal-enough,
   confirm-withdrawal-last.
   Resultaat: report-result, round-not-walked, round-past, round-past-unreported.
   Mijn rondes: my-rounds, my-rounds-past, my-rounds-offline, my-rounds-offline-past, my-rounds-empty.
   Fouten bij een ronde: not-found, no-access.
   Mijn account: my-account, my-details, download-data, confirm-identity, confirm-identity-no-code, notifications,
   display, language, help, help-error, install-app, my-activity.
   Koppelingen: integrations, integrations-off, integrations-expired, revoke-integration, confirm-identity-integration,
   new-integration, integration-created.
   Algemeen: error, error-no-member, error-offline, page-not-found, under-construction, browser-unsupported. Met
   "· later" in de titel, bij Mijn account: handbook; dat controleer je alleen op zijn titel. flow heeft geen status. Elk ander scherm heeft "· concept", tenzij
   ik het na deze controle goedkeurde.

B. Navigatie
   1. Zonder inloggen (de acht schermen onder Inloggen, en browser-unsupported): geen bovenbalk, geen tabbalk, geen
      belknop en geen link om te bellen. Onderaan, in deze volgorde: "Lukt het niet? Vraag het je coördinator." en
      "Spoed of gevaar? Bel direct 112.". error-no-member heeft die twee regels ook, met een bovenbalk met alleen
      BUURTPREVENTIE en een lege onderbalk: geen logo, vereniging, initialen, tabblad of link.
   2. Ingelogd: rechtsboven een rondje met initialen naar my-account, met "Mijn account, MV" als naam voor schermlezers.
   3. Tabbalk met precies Start, Kalender, Mijn rondes op elk ingelogd scherm, behalve de modale. Geen gemarkeerd
      tabblad op my-account en de schermen daaronder, help, help-error, page-not-found, not-found, no-access, error,
      error-offline en under-construction: in het canvas is niet te zien waar de loper vandaan kwam. In de app markeert
      een foutscherm het tabblad van de route (beslissing 44).
   4. Modaal: plan-round, form-error, change-round, report-result, add-comment, delete-comment, delete-round,
      confirm-withdrawal, confirm-withdrawal-enough, confirm-withdrawal-last, round-not-walked, confirm-identity,
      confirm-identity-no-code, confirm-identity-integration, revoke-integration. Geen tabbalk, precies één "Annuleren"
      en die staat bovenaan. Onderaan de hoofdknop; alleen change-round (Ronde verwijderen), report-result (De ronde
      ging niet door) en de drie schermen confirm-identity (Stuur een nieuwe code) hebben daaronder een tweede actie.
      De kop van confirm-identity is "Wachtwoord instellen", gelijk aan de knop op my-details, met de velden Code uit de
      e-mail en Nieuw wachtwoord en de knop "Wachtwoord opslaan". Die van confirm-identity-integration en
      new-integration is "Nieuwe koppeling maken", gelijk aan de knop op integrations; de eerste heeft alleen de code en
      de knop "Bevestigen". Geen van de drie vraagt het huidige wachtwoord.
   5. "Spoed en contact" staat in de bovenbalk alleen op een ronde van de loper zelf, van 15 minuten vóór de start tot 4
      uur erna.
   6. De knoppen van een ronde staan in een vaste balk direct boven de tabbalk.
   7. Afmelden staat alleen bij een ronde die nog niet begonnen is, Resultaat melden alleen bij een ronde die begonnen is.
   29. Elk scherm met een tabbalk heeft linksboven een link terug, behalve Main, calendar, my-rounds, my-account en de
       doodlopende schermen.

C. Doodlopende schermen (page-not-found, not-found, no-access, error, error-offline, under-construction)
   8. Van boven naar beneden: kop, illustratie, korte uitleg, één hoofdknop, link Spoed en contact, en geen regel
      over 112. error-no-member heeft geen link en wel de twee regels uit punt 1. Hoofdknop:
      "Naar Start", bij error en error-offline "Opnieuw proberen", bij under-construction "Terug".
      Een woordgrap staat alleen op deze schermen.

D. Vaste teksten, letterlijk
   9. my-account, in deze volgorde: de kop INSTELLINGEN met Mijn gegevens, Meldingen, Weergave, Taal,
      Koppelingen; de kop INFORMATIE met Spoed en contact, Handleiding voor lopers, App op de telefoon, Mijn
      activiteit, Privacyverklaring, Toegankelijkheidsverklaring; los daaronder Uitloggen, en onderaan de versie. Geen
      Lopers.
      Een notitie ernaast zegt dat de twee verklaringen er alleen staan als de beheerder het adres heeft ingevuld.
   10. notifications: "Mail over rondes die een loopmaatje zoeken", met daaronder "Je krijgt een mail als een ronde een
       loopmaatje zoekt. Hooguit één mail per dag."
   11. set-password, set-password-error en confirm-identity: "Minstens 15 tekens. Kies vier losse woorden die niet bij
       elkaar horen. Geen bekende zin, niet je naam en niet je e-mailadres."
   12. report-result, add-comment, plan-round en form-error: "Schrijf geen namen, kentekens of signalementen. Zag je iets
       strafbaars? Geef het direct door aan de politie."
   13. help-error heeft alleen de knop "Bel 112", een foutmelding en "Opnieuw proberen". help: de spoedtekst met precies één knop "Bel 112" en 0900-8844 als belknop (geen ander ingelogd scherm noemt
       112, behalve in een notitie van een loper), onder "Contact en melden" drie voorbeeldrijen met naam, link en
       toelichting (twee naar buiten, één om te bellen), en daaronder de coördinator met Bellen en Mailen (met één van
       de twee één brede knop, zonder allebei geen blok). BuitenBeter staat alleen in een voorbeeldrij. Geen link naar
       de Handleiding. Nergens "Hulp en spoed": het heet Spoed en contact.
   14. integration-created: "Je krijgt hierover ook een mail."
   15. round-buddy-needed en round-open-spots: "Je krijgt vooraf een herinnering per mail." Nergens "de dag ervoor" of
       "de dag voor je ronde".
   16. De uitkomst van een ronde heet overal "Gelopen, geen bijzonderheden", "Gelopen, met opmerkingen", "Incident
       gemeld", "Nog niet gemeld", "Niet gelopen" (geen loopmaatje) of "Afgelast" (met een reden).
       In een blokje van de kalender mag het korter. De keuzes op report-result stelt de vereniging in;
       Toelichting staat daar alleen als Opmerkingen of Incident gekozen is.
   17. Main: onder "Je volgende ronde" staat een tegel "Nog te doen" met "Resultaat melden". my-rounds: geen
       "Dit jaar … keer gelopen". my-details: geen links naar Mijn activiteit en Koppelingen.
   18. new-integration: Naam, een keuze tussen "Alleen lezen" en "Lezen en wijzigen" (de eerste vooraf gekozen),
       Werkt tot, en "Koppeling maken".
   19. Het label "Vandaag" staat alleen bij een open ronde van vandaag, en die ronde staat vooraan.
   20. Nergens "Meer" of "Account" als naam van een plek; het heet Mijn account.
   21. welcome: de kop is "Welkom", zonder naam, met daaronder "Welkom bij de buurtpreventie. Hier zie je welke rondes
       nog een loopmaatje zoeken. Loop je mee? Meld je dan aan bij een ronde." Onder het vak over de uitnodiging, zonder
       knop: "Tip: je kunt deze app op het beginscherm van je telefoon zetten. Hoe dat werkt, lees je na het inloggen
       bij Mijn account."
   28. login-code en login-code-error: het e-mailadres op een eigen regel, met daaronder "Is dit adres bij ons bekend?
       Dan krijg je een mail met een code van 6 cijfers.". Nergens dat er een code gemaild is.
   30. install-app: onder de kop "Zet deze app op het beginscherm van je telefoon. Dan open je hem met één tik, net als
       een gewone app. Je hoeft niets te downloaden." Daaronder een keuze tussen iPhone en Android, met vier stappen per
       telefoon. Is de app geïnstalleerd, dan staat op die plek alleen "Je gebruikt de app al.".
   31. Main heeft geen tip om de app te installeren.

E. Toegankelijk en leesbaar
   22. Op 390 en op 320 px breed: geen tekst over een rand, niets afgekapt, niets over elkaar, geen horizontaal scrollen.
   23. Tekst minstens 4,5 : 1 contrast. Randen van velden, keuzekaarten en knoppen 3 : 1; een kaart die alleen inhoud
       groepeert en een blokje met een ronde in de kalender mogen een lichtere rand hebben, want tekst en icoon maken ze
       herkenbaar. Hoofdknoppen 52 px hoog, andere tikvlakken minstens 44 × 44 px. Status altijd met tekst en
       icoon.
   24. Elk veld heeft een zichtbaar label, en een fout staat als tekst bij het veld.
   25. Tekst op B1: zinnen van hooguit 20 woorden, geen vaktaal. "Browser", "update" en "AI-app" mogen.
   26. De voorbeelddata klopt binnen een scherm: dag en datum, namen, status, en geen open ronde die al voorbij is. Een link
       naar een ronde gaat naar een scherm met dezelfde toestand; een andere datum of andere namen zijn daar goed. Een
       afgelopen ronde gaat naar round-past, waar je de uitkomst kiest met de tweak; een eigen ronde waarvan het
       resultaat nog gemeld moet worden, gaat naar report-result.
   27. Elke link gaat naar een scherm dat bestaat.

Geef als antwoord:
1. Een tabel met alleen de afwijkingen: | Bestand | Regel | Wat er staat | Wat het moet zijn |.
2. Elk verwacht scherm dat ontbreekt, elk scherm dat niet in de lijst staat, en elk scherm met een andere status in de
   titel dan verwacht.
3. Per scherm de volle hoogte in CSS-pixels als die meer is dan 844, en elk scherm waarvan het kader lager is dan zijn
   inhoud.
4. De schermen zonder afwijking, op één regel: die kan ik goedkeuren.
5. Wat je niet kon controleren, met de reden.
```

### T3. Lit vendoren (test eerst)

- `VendoredLibraryTest`, dan `tools/vendor-lit.php` en `php tools/vendor-lit.php 3.3.3`.
- De job `vendored` in `weekly.yml` (beslissing 12).

### T4. Ontbrekend veld voor de proef (test eerst)

- `walkers` in `/staffing-gaps` en `staffing_gaps` (beslissing 20), met OpenAPI, Hurl en pariteit.
- `walkers` ook in `/me/rounds` en de MCP-tool op dezelfde handler (beslissing 51), met dezelfde tests.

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
  een ronde van morgen (beslissing 48); de tegel "Nog te doen" alleen bij een gelopen ronde zonder terugmelding
  (beslissing 56); de regels van Start uit `docs/design/walker/mobile/start.md`: de groet per uur, "Daarna nog" bij
  geen, één en twee andere rondes, en geen kaart voor een ronde waar de loper al op staat; een mislukte
  inlog met één melding boven beide velden, het e-mailadres nog ingevuld en het wachtwoord leeg, en Code invullen met
  dezelfde tekst voor een bekend en een onbekend adres, ook na een verkeerde code (`plan.md`, WCAG 2.2 niveau AA, en
  beslissing 65).
- App-shell, router, API-client, vertalingen, Inloggen, Code invullen en Start (beslissing 10), alleen als die drie
  goedgekeurd zijn.
- `docs/frontend.md`: de patronen uit de proef (light DOM, eigenschappen, gebeurtenissen, formulieren, focus en
  `aria-live`, fouten, vertalingen).

### T7. Evaluatie

- De punten van beslissing 11 hier in het plan. Daarna stop ik tot je akkoord.

**Uitkomst (26 december 2026): verder met Lit.** Akkoord voor T8 op 26 december 2026.

| Punt | Uitkomst |
|---|---|
| axe-core, toetsenbord en CSP | Schoon in Chromium, WebKit en Firefox: 651 browsertests in de job "Browser" (ruim 10 minuten). Inloggen met wachtwoord en met een code, aanmelden en ongedaan maken lukken met alleen het toetsenbord |
| Safari 15.0 | De controle is schoon, maar draait op de broncode (`acorn`, `FrontendSourceTest`) en niet in een echte Safari 15. In de drie schermen hield die niets tegen, omdat de grenzen bij het schrijven bekend waren: geen class fields, `:has()`, `:focus-visible`, `dvh` of `<dialog>` |
| App-shell | 34 KB gecomprimeerd (gzip -9, met één taal), waarvan Lit 6 KB; de grens is 100 KB |
| Eigen code per scherm | Inloggen 185 regels, Code invullen 172, Start 219; de app eromheen (`app.js`) 287; alle eigen JavaScript bijna 1500 en `app.css` bijna 900, zonder lege regels |
| Ontwerp | Naast de goedgekeurde afbeeldingen vrijwel gelijk, op 390 px breed in Chromium. Anders: het systeemlettertype in plaats van Inter, de unieke weergavenaam ("Mila V."), en bij een opgebruikte code geen tijd tot de API die geeft. Donker is afgeleid, want daar is geen ontwerp van |

**Wat lastig was**

- **Toestand tussen schermen.** Lit regelt één component, niet het verkeer ertussen. Een laat antwoord zette een ronde
  terug waar de loper al op stond, en een mislukte aanmelding bleef onvermeld als de loper al doorgelopen was. Beide
  zijn opgelost met een patroon in `docs/frontend.md`, dat elk volgend scherm nodig heeft.
- **Focus.** Safari en Firefox laten een knop met focus achter een vaste balk staan; de app schuift nu zelf na Tab. Een
  knop die verdwijnt, neemt de focus mee, dus elke plek waar dat gebeurt heeft eigen code.
- **Formulieren.** Weinig last van Lit. De velden worden pas gelezen bij het versturen; alleen het codeveld zet zijn
  waarde zelf.
- **Meldingen voor schermlezers.** Het vak voor meldingen moet er al zijn voordat er een melding in komt. Of een
  schermlezer alles goed voorleest, is niet getest.
- **Foutafhandeling.** Het meeste werk: een fout bij laden, bij opslaan, in een formulier, na het verlopen van de sessie
  en bij een bestand dat niet aankomt, elk met een eigen uitkomst.

**Oordeel.** Geen van deze problemen komt door Lit; met Preact en htm waren ze er ook geweest. Lit zelf gaf weinig
verrassingen: geen buildstap, geen CSP-uitzondering en tekst van leden komt altijd als tekst op de pagina. Overstappen
betekent de drie schermen opnieuw bouwen zonder winst die de proef laat zien. Drie voorwaarden voor de schermen hierna:

1. Een scherm met een id in het adres (Ronde) laadt opnieuw als het id verandert, want Lit hergebruikt het component.
2. `app.js` wordt vóór T9 kleiner: sessie en meldingen gaan naar eigen bestanden. Gedaan bij T9, op 26 december 2026:
   `Session` in `js/session.js` en `Announcements` in `js/components/announcements.js`; `app.js` heeft 201 regels.
3. Elk scherm krijgt een test met een traag antwoord en een test die er met Tab doorheen loopt.

**Besloten op 26 december 2026: alle vijf de voorstellen**

1. **Een oude browser met modules krijgt een lege pagina** in plaats van "Update nodig". `nomodule` (beslissing 28)
   werkt alleen in een browser die geen modules kent; Safari 11 tot en met 13 kent die wel, en struikelt over de syntaxis van
   Lit. Voorstel: een klein script met ES2021-syntaxis zet een vlag, en `unsupported.js` draait als die ontbreekt.
   Gebouwd bij T8.
2. **Het contrast van de hoofdkleur** wordt getoetst tegen wit, terwijl het ontwerp links in die kleur ook op de grijze
   pagina (`#F6F7F9`) zet. Een kleur die net 4,5 haalt op wit, haalt daar 4,19. Voorstel: `BrandPalette` toetst tegen de
   kleur van de pagina. Gebouwd bij T8, alleen voor de lichte kleuren: donker is het vlak (`#121212`, sinds de
   kleuren van beslissing 71 `#1c2026`) lichter dan de pagina en dus al de strengste achtergrond.
3. **De melding zonder internet** is `role="status"` in beslissing 44 en `role="alert"` in het canvas. Gebouwd is
   `alert`, omdat de melding antwoord geeft op een tik van de loper. Voorstel: `alert` na een actie, `status` als het
   bereik uit zichzelf wegvalt. De tweede melding komt met het offline lezen in T12.
4. **De job "Browser" is geen verplichte controle** op `develop`. Voorstel: verplicht maken bij de merge van deze fase.
   Niet eerder: een andere pull request naar `develop` heeft die job nog niet en zou erop blijven wachten. Opgelost: de
   verplichte controle "CI passed" slaagt alleen als deze job slaagt.
5. **De hulptekst zegt "drie of vier losse woorden", maar drie korte woorden zijn vaak te zwak** voor de sterktecontrole
   (fase 2, beslissing 34). In een steekproef van 20.000 combinaties van 3 uit 65 korte woorden weigerde die 47% van
   wat lang genoeg was, zoals "kast wolk lepel"; bij vier woorden 1%. Voorstel: "Kies vier losse woorden". Alternatief:
   een lagere grens; de lijst, de naam en het e-mailadres houden dan de slechtste wachtwoorden tegen. De tekst staat in
   `docs/design/walker/mobile/confirm-identity.md`; T11 bouwt hem.

**Klein, voor een latere taak**

- "Opnieuw proberen" dat weer mislukt, verandert niets op het scherm.
- Een verzoek heeft geen tijdslimiet. Opgelost: `api.js` stopt na 10 seconden (`ANSWER_WITHIN`).
- "Wacht een kwartier" klopt niet bij de limiet per IP-adres, die een uur telt. Opgelost: het inlogscherm noemt de tijd
  ("Wacht tot 10:42").
- Een telefoon die op zijn kant ligt, is breder dan 768 px en blijft dan niet ingelogd (tot het vinkje uit fase 5c).
- Wie een link opent, met een code inlogt en op "Terug" tikt, moet twee keer tikken.
- De regels voor `/app` in `public/.htaccess` zijn met de hand op Apache gecontroleerd en hebben geen test in CI.
- `FrontendSourceTest` herkent niet elke vorm van geneste CSS, en `FrontendHeaders` niet elke schrijfwijze van een
  header.

### T8. Overige ontbrekende velden (test eerst)

**Klaar op 26 december 2026**, met de drie voorstellen uit T7 die hier horen: het script voor een te oude browser
(`syntax-check.js`), het contrast tegen de lichte pagina, en de regel over `alert` en `status` in `docs/frontend.md`.

- `walkers` en `outcomeKind` in `/rounds` (beslissing 21), `outcomeKind` in `/me/rounds`, en `actions` (beslissing
  22), met OpenAPI, Hurl, pariteit en de matrixtests waar de Voters meedoen. `actions` volgt ook de
  toestand van de ronde (beslissing 52), met een test per rij van die tabel.
- `channel` op terugmelding en opmerking (beslissing 38): domeintest dat de handler het kanaal uit `ExecutionContext`
  opslaat, migratie op MariaDB 10.11 en 11.8 en MySQL 8.4, OpenAPI en Hurl voor `GET /rounds/{id}`, en de voorbeelddata
  `demo` met één terugmelding via `mcp`. `get_round` via MCP geeft het veld ook, zoals elk veld van de handler.
- `publicSpaceReportUrl` (beslissing 47): de case in `SettingName`, `ChangeSettings` (alleen `https`), `GetSettings`
  en `GetPublicConfig`, met OpenAPI, Hurl, de test dat een anoniem verzoek `null` krijgt, en `demo` met een
  verzonnen adres op `example.org`.
- `POST /auth/confirm` met `{challengeId, code}` en `recentlyAuthenticated` in `GET /me` (beslissing 68), met de tests
  daaruit, OpenAPI (`nelmio_api_doc.yaml`) en Hurl, en ADR 0006 en `docs/architecture.md` bijgewerkt. **Klaar op 26
  december 2026**, op verzoek vóór de rest van T8. De export (`GET /me/export`) geeft `recentlyAuthenticated` niet:
  dat zegt iets over de sessie, niet over het lid.

**Keuzes bij het bouwen**

- `actions` noemt alleen wat iets verandert: wie al meeloopt, krijgt geen `sign_up`. Een token dat alleen mag lezen,
  krijgt dezelfde lijst als het lid zelf; de API weigert de actie dan op het token.
- De handler vraagt de Voters via `Authorization::isGranted()`, nieuw naast `denyUnlessGranted()`.
- De export van eigen gegevens krijgt geen `channel`: beslissing 38 noemt hem niet, en het eigen activiteitenlog in
  dezelfde export geeft het kanaal van elke actie al.
- Safari 14 kan `syntax-check.js` lezen en krijgt dus de app, al is 15.0 de ondergrens. Getest is dat niet.

### T9. Ronde: de delen die bij Start horen (test eerst)

- Eerst een kleinere `app.js` (T7, voorwaarde 2). Gedaan op 26 december 2026.
- De kaart op Start tijdens een ronde (beslissing 46) en de browsertest dat de doodlopende schermen geen 112 noemen
  (beslissing 61): gedaan op 26 december 2026.

De rest van T9, en T10, staan in [phase-5-rounds.md](phase-5-rounds.md) (bekijken en meelopen) en
[phase-5-round-actions.md](phase-5-round-actions.md) (wijzigen), T11 in [phase-5-account.md](phase-5-account.md), T12 en
T13 in [phase-5-offline.md](phase-5-offline.md).

### T14. Documentatie

- `docs/adr/0010-lit-frontend.md`: de evaluatie van T7. Klaar op 26 december 2026.
- De andere documenten over dit deel zijn bijgewerkt op 26 december 2026: `docs/frontend.md`, `docs/architecture.md`
  (regel 6, `actions`), `docs/testing.md` (browsertests en de optionele checklist met de hand), `docs/configuration.md`,
  `docs/operations.md`, `docs/getting-started.md`, `docs/threat-model.md`, `docs/glossary.md`, `CHANGELOG.md` en
  `AGENTS.md`.

### T15. Plan bijwerken

- `plan.md`: de vier delen, de tabel "Fasen en stand", de afwijkingen van dit deel en de endpointtabel. Klaar op 26
  december 2026. De kalender als week volgt in deel 3a, de vaste hint bij een notitie in deel 3b, en wat de app offline
  bewaart in deel 4.

### T16. Verifiëren en opleveren

- `composer test` zonder database, `symfony composer check`, de browsertests; uitvoer in het verslag, met elke check die
  niet draaide.
- Push, titel en beschrijving van pull request #100; CI volgen. Akkoord op de merge gegeven op 26 december 2026: een
  squash naar `develop` zodra elke check groen is, ook "Browser".
- De job "Browser" telt mee voor de merge (T7, besluit 4) via de verplichte controle "CI passed", die alleen slaagt als
  elke job van `ci.yml` slaagt. De tabel met instellingen in `docs/operations.md` noemt die controle.

## Afspraken

1. Claude commit op de branch van het deel (`feature/phase-5` voor deel 1) in kleine commits en pusht die. De pull request opent als draft; pas na jouw
   akkoord gaat hij van draft af, en dan volgt de merge als squash zodra CI op de laatste commit groen is (`AGENTS.md`).
   - Geen `cd`, `pushd`, `-C`, `--git-dir`, `--work-tree` of `GIT_DIR=` in dezelfde aanroep als `git add` of
     `git commit`.
   - Alleen de bestanden van die commit stagen, met letterlijke paden; daarna `git show --stat HEAD`.
2. De proef (T3 tot en met T7) wacht alleen op zijn eigen schermen: Inloggen, Code invullen en Start, goedgekeurd op 25
   december 2026. De goedkeuring van de andere schermen (T2) loopt ernaast door. De overige schermen bouwt Claude pas na
   akkoord op de evaluatie, en elk alleen als het goedgekeurd is. Een link in de proef naar een scherm dat er nog niet
   is, opent `under-construction`.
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

## Lessen uit deel 2

Ze gelden voor elk deel hierna. Een plan herhaalt ze niet; de opdracht per fase verwijst hierheen.

### Vóór het bouwen

1. **Leg elk conceptscherm naast de API en de code vóór de goedkeuring.** Een veld dat de API niet geeft, een toestand
   zonder afbeelding of een knop zonder vervolg kost in het canvas één zin, en na de goedkeuring een nieuwe ronde.
2. **Beslis open keuzes vooraf.** Een run zonder toezicht kiest zelf wat het makkelijkst terug te draaien is, en dat
   bouw je daarna om. Een keuze voor de gebruiker staat dus onder Open vragen, met een advies.
3. **Een actie die je niet kunt terugdraaien, vraagt eerst om een bevestiging**, met de gevolgen in gewone woorden. Kan
   het wel terug, dan volgt een melding met "Ongedaan maken".
4. **Zeg vóór het formulier dat iets niet kan**, en niet pas na het versturen.
5. **Een knop die een tekst letterlijk noemt, staat tussen aanhalingstekens** (`docs/writing.md`).

### Een nieuw scherm

6. Zijn rij in `router.js`: `back` voor de link terug, `isModal` voor een scherm van één stap ("Annuleren", geen
   tabbalk). Het scherm onder "Annuleren" is altijd bekend, ook als de loper het adres zelf opent.
7. In `router.spec.js` gaat de route uit `LATER` en komt ze in `BUILT`. `LATER` is een patroon: maak het smaller, zodat
   het geen gebouwde route meer dekt.
8. Haalt het scherm iets op, dan staat het antwoord ook in `startAnswers()`: `router.spec.js` en `display.spec.js`
   bezoeken elk scherm. `display.spec.js` krijgt een regel voor elk nieuw scherm (Extra groot, tekst op 200%).
9. Elke toestand die een loper kan zien, krijgt een test met `expectGoodAppearance()`, ook een fout en een lege lijst.
10. Een veld dat `GET /config` alleen aan een lid geeft, staat ook in `forVisitor()` in `app.js`.

### Tests in de browser

11. Dubbel tikken test je met `clickTwice()`, dat het antwoord van de API vasthoudt. Twee gewone klikken na elkaar
    bewijzen niets: het eerste antwoord is er dan vaak al.
12. Een nagebootst antwoord is een antwoord dat de API zo kan geven. Neem de velden over uit de echte API, en laat ten
    minste één test per scherm tegen de echte API lopen.
13. Draai een nieuw of gewijzigd bestand vóór een push ook lokaal in WebKit en Firefox; CI vindt het anders pas na
    tien minuten.
14. Nooit twee runs van de browsertests tegelijk: ze delen de database `buurtpreventie_browser`.
15. Leg elke toestand naast de goedgekeurde afbeelding, licht en donker, op de dag dat het scherm klaar is. Wat afwijkt,
    herstel je of zet je direct in de lijst "Schermen terug naar concept" van het plan, met de reden.

### Draaien en opleveren

16. Bewijs uit een achtergrondtaak lees je op de regel die het script aan het eind schrijft, niet op een woord dat ook in
    het script zelf staat.
17. Lees CI vóór de volgende push: een nieuwe push breekt de vorige run af.
18. Een tekst of aantal dat je wijzigt, zoek je daarna in heel `docs/`. Vooral Stand, `docs/frontend.md` en
    `docs/testing.md` lopen achter.
19. Elke tekst zonder goedgekeurd scherm en elke keuze staat in de bijlage "Keuzes en teksten" van het plan, met het
    alternatief en de plek in de code.
20. `composer test` werkt zonder database; een kale `vendor/bin/phpunit` over alles loopt tegen de geheugengrens aan.

## Open punten

Gemeld, niet in deze fase opgelost:

- **Fase 5b** bouwt het beheerscherm voor de instellingen met de contrastmelding in gewone taal (open punt van fase 3)
  en de schakelaars voor API-tokens en MCP (open punt van fase 4) en de rijen van Contact en melden (beslissing 74),
  het uur van de mail over open rondes (`openRoundsMailHour`), en de schermen voor coördinator en analist. Uit
  `docs/plans/phase-4-misuse-guards.md` (open punten) komen daar bij: bij de MCP-schakelaar de rollen die MCP gebruiken
  (`mcpRoles`, ook een lege lijst); in het ledenbeheer MCP per lid (`mcpAllowed`), of AI-apps voor een lid aan staan
  (beslissing 67) en de knop die alle gekozen leden in één keer terugzet (`POST /admin/members/mcp-allowed/reset`); en
  het overzicht van alle actieve tokens (`GET /admin/api-tokens`) met intrekken van alle tokens van één lid
  (`POST /admin/members/{id}/api-tokens/revoke`).
- **Fase 5c** maakt de schermen responsive voor tablet en desktop, met de week in kolommen (`calendar-desktop`), de
  maandkalender op Start (`start-desktop`) en het vinkje "Ingelogd blijven" vanaf 768 px (fase 2, beslissing 9).
- **De testsessie met lopers** komt na de eerste release (beslissing 3).
- **Opengrep scant geen JavaScript** (vastgesteld 12). Regels voor `frontend/` (bijvoorbeeld `innerHTML`,
  `unsafeHTML`, `eval`) kunnen erbij als de frontend groeit.
- **Handleiding voor lopers** (beslissing 34): de tekst en zijn bron, het A4 voor lopers in `docs/user-guide/` met
  schermafbeeldingen uit de browsertests, het scherm volgens het canvas, en met de tekst de link naar de Handleiding op
  de schermen zonder inloggen.
- **Privacyverklaring**: het voorstel voor de tekst komt in fase 6c, met
  [phase-6c-privacy-statement.md](phase-6c-privacy-statement.md) als begin.
- **Het statistiekscherm** op `/stats` blijft U5; offline terugmelden U6; pushmeldingen U4.
- **De release kopieert `frontend/` naar `public/app/`** en de installer controleert de headers op een echte host:
  fase 6b.
- **Leaflet** (U9) komt als tweede regel in `frontend/vendor/vendor.json`, met hetzelfde script.
