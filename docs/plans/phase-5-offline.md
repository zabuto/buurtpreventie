---
status: draft
branch: feature/phase-5-offline
---

# Fase 5, deel 4: offline en afronding (T12 en T13)

De app opent zonder bereik met de laatst opgehaalde rondes en meldt een nieuwe versie; daarmee is fase 5 klaar.

## Stand

| Fase | Stappen klaar | Stand |
| --- | --- | --- |
| 1. De app in de cache van de telefoon | 0 van 8 | open |
| 2. Wat de telefoon bewaart, en wissen | 0 van 6 | open |
| 3. Start, Kalender en Mijn rondes zonder bereik | 0 van 8 | open; twee stappen: Open vraag 1 |
| 4. Nieuwe versie beschikbaar | 0 van 4 | open |
| 5. Iconen voor het beginscherm | 0 van 3 | open |
| 6. Links en `ACCESSIBILITY.md` | 0 van 4 | open |
| 7. Opleveren | 0 van 5 | open |

- **Per**: 27 december 2026, `develop`; dit deel begint als deel 3b gemergd is.
- **Gestopt bij**: nog niet begonnen.
- **Volgende**: fase 1, eerste stap.
- **Wacht op een mens**: geen, buiten de open vragen.
- **Let op**: de link naar het manifest staat al in `frontend/index.html`, en een service worker mag al van de CSP
  (`worker-src 'self'`).

## Doel

1. Zonder bereik heeft de app één duidelijke offline modus (beslissing 82), en een nieuwe versie meldt zich
   (`update-available`).
2. De telefoon bewaart alleen wat beslissing 32 en 84 noemen, en niets daarvan na uitloggen of een 401.
3. Geen link in de app is kapot, en elk scherm van de oude app dat een loper gebruikt, heeft een tegenhanger
   (beslissing 24).
4. `ACCESSIBILITY.md` zegt wat getest is en wat niet (beslissing 50).

| Groep in `docs/design/walker/mobile/README.md` | Schermen | Ontwerp |
| --- | --- | --- |
| Start | `start-offline`, `update-available` | goedgekeurd |
| Calendar, My rounds | `calendar-offline`, `my-rounds-offline`, `my-rounds-offline-past` | concept |

Bronnen: `docs/plans/phase-5.md` voor de feiten (vastgesteld 1 tot en met 29), de beslissingen (1 tot en met 86), de
afspraken en [de lessen uit deel 2](phase-5.md#lessen-uit-deel-2); een beslissing zonder bestandsnaam hieronder staat
daar. Prompt S staat in [phase-5-rounds.md](phase-5-rounds.md#prompt-s-de-conceptschermen-gelijk-aan-de-api).

**Buiten dit deel**: terugmelden zonder bereik (U6 in `plan.md`), pushmeldingen (U4), offline op iOS 15 (beslissing 32),
de release die `frontend/` naar `public/app/` kopieert (fase 6b) en de pagina met 503 zelf (fase 6c).

## Open vragen

1. **`calendar-offline`, `my-rounds-offline` en `my-rounds-offline-past` goedkeuren.** De gebruiker. Blokkeert: in fase
   3 de stappen over die drie schermen. Daarbij horen twee vragen over het ontwerp:
   - Op `calendar-offline` staat de melding onder het bladeren per week. Blijft dat zo, of komt ze direct onder de
     bovenbalk, zoals in punt 7 van het Ontwerp?
   - Op `my-rounds-offline-past` is "Meer rondes laten zien" grijs. De telefoon bewaart alle rondes van die 3 maanden
     (Ontwerp, punt 2), dus de knop kan ook zonder bereik werken.

De andere vragen zijn beantwoord op 27 december 2026: beslissing 82 (de offline modus), 83 (het eigen icoon) en 84 (wat
er anders gaat dan in beslissing 32) in `docs/plans/phase-5.md`.

## Klaar als

1. `start-offline`, `calendar-offline`, `my-rounds-offline`, `my-rounds-offline-past` en `update-available` gebouwd
   zijn, en elk ander scherm zonder bereik voldoet aan beslissing 82, met Spoed en contact als uitzondering (Ontwerp,
   punt 7).
2. Een test de hele opslag van de browser (`localStorage`, `sessionStorage` en elke cache) naast de lijst onder Ontwerp,
   punt 3, legt, en na uitloggen en na een 401 alleen overblijft wat daar "blijft" heet.
3. De app zonder `HTMLScriptElement.supports` (iOS 15) geen service worker heeft en zonder bereik `error-offline` toont.
4. Geen link in de app op Pagina niet gevonden uitkomt.
5. Elk scherm uit `docs/design/walker/mobile/README.md`, behalve die met status "later", goedgekeurd en gebouwd is.
6. `ACCESSIBILITY.md` alleen noemt wat getest is.
7. axe-core op elke toestand van dit deel geen overtreding vindt en de hoofdtaken met alleen het toetsenbord lukken, in
   de job `browser` (beslissing 29).
8. Elke controle onder Controles groen is, en CI groen op de laatste commit van de pull request naar `develop`. De merge
   volgt na akkoord van de beheerder van de repo.

## Regels en risico's

1. De app kiest elk bewaard veld bij naam en bewaart nooit een heel antwoord van `/me` of `/config` (beslissing 32).
2. Nooit op de telefoon: `/rounds/{id}`, `/members`, `/me/tokens`, `/admin/`, `/auth/`, een e-mailadres van een ander,
   een telefoonnummer of een adres. Het e-mailadres in het verzoek om een code is er al en valt hier niet onder.
3. Uitloggen, een 401 en een login door een ander lid wissen alles wat aan een lid hangt, ook als een antwoord daarna
   nog binnenkomt.
4. Alleen een verzoek zonder bereik leest uit de opslag. Een 5xx is een fout en toont geen oude gegevens, ook de 503 van
   een app die een beheerder offline zette (Ontwerp, punt 9).
5. De service worker neemt een nieuwe versie nooit uit zichzelf over en herlaadt nooit een formulier.
6. Een fout in de service worker mag niemand vastzetten: `sw.js` komt altijd vers van de server, en `docs/operations.md`
   zegt hoe een beheerder hem uitzet.
7. Een kwetsbaarheid die nog openstaat, komt alleen in het verslag aan de gebruiker, nooit in de repo, een commit of de
   pull request.
8. Een test wordt niet afgezwakt, overgeslagen of weggehaald om groen te worden.

| Risico | Gevolg | Maatregel |
| --- | --- | --- |
| Een browser weigert een service worker op `https://localhost` met het testcertificaat | Geen enkele test van dit deel draait | Eerste stap van fase 1, in de drie engines, vóór er iets anders gebouwd wordt |
| Een verzoek dat via de service worker loopt, komt niet langs `mockApi()` | Bestaande browsertests falen of praten met de echte API | De bestaande projecten krijgen `serviceWorkers: 'block'`; alleen de specs van dit deel laten hem toe |
| De versie in `sw.js` loopt achter op een gewijzigd bestand | Lopers houden de oude app | `ServiceWorkerVersionTest` in `composer check`, en één commando dat de versie schrijft |
| Twee branches wijzigen allebei `frontend/` | Een conflict in de versieregel | Het commando opnieuw draaien; de regel wordt nooit met de hand samengevoegd |
| De app groeit over de grens | `AppShellSizeTest` wordt rood | De grens is 130 KB (beslissing 79); de test telt `sw.js` mee |

## Ontwerp

Punten 1, 4 en 5 werken beslissing 84 uit, en de andere punten beslissing 32 en 82.

1. **De service worker bewaart alleen de bestanden van de app en het logo; de rondes bewaart de app zelf**, met de Cache
   API, vanuit `api.js`.
   - Start vraagt de ronde van nu op met een `from` en `to` die elke minuut anders zijn (`periodUnderWay()`). Een cache
     die op het adres zoekt, vindt dat antwoord nooit terug en groeit bij elke start. De app weet wél waar een verzoek
     voor is.
   - Wissen staat dan op één plek, bij de sessie, en `mockApi()` blijft de API nabootsen.
   - Zonder service worker (iOS 15) bewaart de app geen lijsten: dezelfde controle op `HTMLScriptElement.supports` geldt
     voor allebei. Een open pagina toont daar dus `error-offline` en nooit `start-offline`.
   - Alternatief: alles in de service worker, met een eigen regel per adres; dan staat de kennis over Start in twee
     bestanden.
2. **Elke lijst heeft een vaste naam**, met de tijd van het antwoord erbij. De melding noemt de oudste tijd van wat er
   op het scherm staat.

   | Naam | Verzoek | Voor |
   | --- | --- | --- |
   | `upcoming` | `/me/rounds?view=upcoming` | Start, Mijn rondes |
   | `current` | `/me/rounds?view=all` rond nu | Start |
   | `to-report` | `/me/rounds?view=to_report` | Start, Mijn rondes |
   | `earlier` | `/me/rounds?view=all` van de laatste 3 maanden | Mijn rondes |
   | `gaps` | `/staffing-gaps?days=7`, met het aantal rondes zonder loopmaatje daarna | Start |
   | `week-<maandag>` | `/rounds` van die week | Kalender; hooguit deze week en de drie erna |

   Start vraagt `to_report` met een limiet van 2 en Mijn rondes zonder. Het korte antwoord mag het lange niet vervangen,
   dus alleen dat van Mijn rondes wordt bewaard zodra het er is.
3. **Wat er op de telefoon staat**, volledig:

   | Wat | Waar | Na uitloggen of een 401 |
   | --- | --- | --- |
   | de bestanden van de app | cache | blijft |
   | het logo | cache | weg |
   | de lijsten uit punt 2 | cache | weg |
   | eigen weergavenaam, naam van de vereniging, kleuren, taal | `localStorage` | weg |
   | het verzoek om een code | `localStorage` | zoals het nu werkt |
   | de keuzes van Weergave, en Week of Lijst | `localStorage` | blijft |

4. **De initialen worden niet apart bewaard.** Beslissing 32 bewaarde eerst alleen de twee letters, en later ook de
   weergavenaam. `initials()` maakt ze uit die naam, dus een tweede veld kan alleen maar gaan afwijken.
5. **De bewaarde taal is die van het scherm**, dus van het lid, en niet `language` uit `GET /config`: dat is de taal
   waarin de vereniging haar eigen teksten schrijft, en die bepaalt in de app niets (`docs/frontend.md`). De teksten in
   beide talen horen bij de bestanden van de app.
6. **Starten zonder bereik**: mislukken `GET /config` en `GET /me` allebei door het bereik, dan start de app met wat er
   bewaard is. Is er niets bewaard, dan is het `error-offline`, zoals nu. Komt het bereik terug (`online`, of de app
   wordt zichtbaar), dan haalt de app alles opnieuw op; is de sessie dan voorbij, dan wist ze alles en toont ze
   Inloggen.
7. **De offline modus is één onderdeel** (beslissing 82), dat Start, Kalender en Mijn rondes delen.
   - De zwarte melding onder de bovenbalk noemt de tijd van de gegevens. Zijn die van een andere dag, dan staat de dag
     erbij: "zoals ze gisteren om 18:42 waren" of "zoals ze op 12 november om 18:42 waren".
   - Een ronde is geen link, want de ronde zelf wordt niet bewaard. Een knop die internet nodig heeft, is grijs of weg,
     zoals op de afbeelding.
   - Een scherm zonder bewaarde gegevens toont `error-offline`. Spoed en contact is de uitzondering: dat blijft staan,
     met de knop "Bel 112", ook als de app niet weet wie er is (beslissing 86, `isDeadEnd` in `app.js`).
8. **Een nieuwe versie wacht** tot de loper op "Vernieuwen" tikt. Op een scherm met een formulier komt de melding pas
   als de loper het verlaat. Het kruisje haalt hem weg tot de volgende start. De eerste keer dat de service worker zich
   installeert, is geen nieuwe versie en toont niets.
9. **Een app die een beheerder offline zette** (`plan.md`, Beveiligingsupdates en zelf bijwerken) opent door de service
   worker gewoon uit de cache. De API antwoordt dan 503 met de code `app_offline`.
   - Bij het openen van een scherm gaat de app naar `../`. Dat adres valt buiten de service worker, dus daar staat de
     pagina met 503 van de server. Er is zo één pagina en geen tweede scherm in de app.
   - Bij het opslaan blijft het scherm staan, met de melding die er bij een fout al is: wat de loper invulde, blijft.
   - Een 503 zonder die code, zoals van de host, blijft een gewone fout.
   - Wat de telefoon bewaart, blijft staan. De app toont het niet zolang de API 503 antwoordt.

## Stappen

Elke stap begint met de test.

### Fase 1: De app in de cache van de telefoon

Hangt af van: deel 3b in `develop`.

- [ ] Een proef: een lege service worker registreert zich in Chromium, WebKit en Firefox op de testserver, en
  `context.setOffline()` werkt. Lukt het in een engine niet, dan staat hier welke, en wat dat betekent voor de tests.
- [ ] `serviceWorkers: 'block'` voor de bestaande projecten in `playwright.config.js`, en een eigen project voor de
  specs van dit deel, dat in elke engine en in elk deel van de CI-job meedraait.
- [ ] `composer frontend:version` schrijft in `sw.js` de lijst van bestanden en de SHA-256 erover, met
  `ServiceWorkerVersionTest` (beslissing 32). De test faalt bij een gewijzigd, een nieuw en een verwijderd bestand.
- [ ] `FrontendSourceTest` verbiedt het woord `importmap` in elk bestand van de app, en de controle in de stap hierna
  gebruikt dat woord. Beperk het patroon tot een import map in HTML (`<script type="importmap"`), met een voorbeeld dat
  wel en een dat niet mag.
- [ ] De app registreert de service worker alleen als `HTMLScriptElement.supports?.('importmap')` waar is.
- [ ] De app opent zonder bereik, in beide talen, met het hele scherm en zonder CSP-overtreding.
- [ ] Alleen als de app na deel 3b groter is dan 130 KB (`AppShellSizeTest`): de kernschermen laden meteen, en de andere
  op de achtergrond zodra Start in beeld staat (beslissing 85). Een app die openstaat, haalt na een update nooit een
  nieuw scherm bij oude bestanden, ook niet op iOS 15, waar geen service worker is. Is de app kleiner, dan vervalt deze
  stap, met de gemeten grootte erbij.
- [ ] `docs/frontend.md`: het commando na een wijziging in `frontend/`, en `AGENTS.md` onder Commands.

**Acceptatie**: de browsertests in Chromium groen, ook de bestaande, `tests/Frontend` groen, en
`symfony composer check` rood na een wijziging in `frontend/` zonder nieuwe versie.

### Fase 2: Wat de telefoon bewaart, en wissen

Hangt af van: fase 1.

- [ ] De lijsten uit Ontwerp, punt 2, bewaren na elk goed antwoord en lezen zonder bereik, met een test dat een 5xx
  niets uit de opslag toont, en dat er zonder `supports` niets bewaard wordt.
- [ ] De velden in `localStorage` (Ontwerp, punten 3 tot en met 5), ververst na elk goed antwoord.
- [ ] Het logo in de cache; zonder service worker staat er alleen de naam.
- [ ] De test uit Klaar als, punt 2: alles wat er staat, bij naam, na een bezoek aan elk scherm.
- [ ] Wissen bij uitloggen, bij een 401 en bij een login door een ander lid, met een antwoord dat pas daarna binnenkomt.
 
- [ ] Een browser die opslag weigert of vol is: de app werkt, zonder offline.

**Acceptatie**: als fase 1, met `logout.spec.js` en `messages.spec.js` groen.

### Fase 3: Start, Kalender en Mijn rondes zonder bereik

Hangt af van: fase 2. Schermen: `start-offline`, en na Open vraag 1 `calendar-offline`,
`my-rounds-offline` en `my-rounds-offline-past`.

- [ ] Starten zonder bereik, met en zonder bewaarde gegevens, en het bereik dat terugkomt (Ontwerp, punt 6), ook als de
  sessie intussen voorbij is.
- [ ] Spoed en contact zonder bereik houdt "Bel 112", met en zonder bewaarde gegevens (Ontwerp, punt 7).
- [ ] Start zonder bereik zoals de afbeelding: de tijd in de melding, geen links, "Ik loop mee" uit op
  elke kaart, met de zin één keer eronder. Ook "Daarna nog 3 rondes zonder maatje" is geen link: grijs, met de pijl van
  de afbeelding. De melding is `role="status"` als het bereik uit zichzelf wegvalt (T7, besluit 3).
- [ ] De ronde die nu bezig is, op Start zonder bereik: de klok loopt door.
- [ ] De offline modus op één plek (Ontwerp, punt 7): dezelfde melding op de drie schermen, met de dag erbij als de
  gegevens van een andere dag zijn, en weg zodra de gegevens ververst zijn.
- [ ] Kalender zonder bereik, met een week die wel en een die niet bewaard is. (Open vraag 1)
- [ ] Mijn rondes zonder bereik, met beide kanten, Komend en Eerder. (Open vraag 1)
- [ ] De 503 met `app_offline` (Ontwerp, punt 9): een scherm openen gaat naar `../`, ook als de app uit de cache komt;
  opslaan houdt het formulier; een andere 503 toont `error`.

**Acceptatie**: de browsertests in Chromium, WebKit en Firefox, en de afbeeldingen naast de schermen gelegd.

### Fase 4: Nieuwe versie beschikbaar

Hangt af van: fase 1. Scherm: `update-available`.

- [ ] De melding met "Vernieuwen" en het kruisje, niet bij de eerste installatie, met een test die twee versies na
  elkaar serveert.
- [ ] "Vernieuwen" laadt de pagina één keer, met de nieuwe bestanden, ook met een tweede tabblad open.
- [ ] Een half ingevuld formulier blijft staan; de melding komt daarna (Ontwerp, punt 8).
- [ ] Hoe een beheerder een kapotte service worker uitzet, in `docs/operations.md`, met een test die het doet.

**Acceptatie**: als fase 3.

### Fase 5: Iconen voor het beginscherm

Hangt af van: niets.

- [ ] Een maskable versie van het standaardicoon van 192 en 512 px, met alles wat telt binnen de middelste 80%.
- [ ] `purpose` bij de iconen, alleen `maskable` bij het standaardicoon (beslissing 83), in `GET /manifest.webmanifest`,
  met OpenAPI, Hurl (`hurl/public.hurl`) en `docs/configuration.md`, en een test met een eigen icoon.
- [ ] `<link rel="apple-touch-icon">` met het icoon van 180 px, dat de server al maakt, zoals het pictogram van het
  tabblad in `theme.js`. Nu verwijst niets ernaar.

**Acceptatie**: de geraakte tests, `HttpMatrixTest`, de OpenAPI-tests en Hurl groen.

### Fase 6: Links en `ACCESSIBILITY.md`

Hangt af van: fase 3 en 4.

- [ ] De tests uit beslissing 34 en 44 langslopen en alleen toevoegen wat ontbreekt. `router.spec.js` volgt al elke
  link, en deel 1 en 2 testten de doodlopende schermen; schrijf per regel van de tabel in beslissing 44 op welke test
  haar dekt.
- [ ] Elk scherm van de oude app naast zijn tegenhanger (beslissing 24), met een lijst van wat ontbreekt.
- [ ] `ACCESSIBILITY.md` in het Engels met een korte Nederlandse samenvatting, en een link in de README (beslissing 50
  en `plan.md`, Fase 5): het doel, wat getest is met browsers en breedtes, wat niet getest is (een echte telefoon, een
  schermlezer, iOS 15), en geen belofte van een antwoord.
- [ ] `.github/ISSUE_TEMPLATE/accessibility.yml`: toestel, browser, hulpmiddel, en wat er niet lukt.

**Acceptatie**: elke bewering in `ACCESSIBILITY.md` verwijst naar een test of een controle die in de repo te vinden is.

### Fase 7: Opleveren

Hangt af van: elke fase die klaar is. Blijft er een fase open, dan beschrijft deze fase alleen wat er is.

- [ ] Starten zonder bereik en vernieuwen met alleen het toetsenbord, met een browsertest.
- [ ] `docs/`, `CHANGELOG.md` en `docs/glossary.md` opnieuw gelezen tegen de code, en `docs/threat-model.md` met wat er
  op een verloren telefoon staat.
- [ ] De tabel onder Schermen in `docs/plans/phase-5.md`, en in `docs/plans/plan.md` "Fasen en stand" en, onder
  Frontend, wat de app offline bewaart (beslissing 32).
- [ ] Fase 5 afgevinkt in `docs/plans/plan.md`, met elk open punt op een plek in een latere fase.
- [ ] `composer test` zonder database, elke controle onder Controles, en CI groen op de pull request.

**Acceptatie**: Klaar als, punten 1 tot en met 8.

## Uitvoeren

### Wat een mens doet

| Wat | Blokkeert | Hoe |
| --- | --- | --- |
| Deel 3b mergen | ja, alles | Alleen de beheerder van de repo |
| `calendar-offline`, `my-rounds-offline` en `my-rounds-offline-past` goedkeuren en exporteren | ja, twee stappen van fase 3 | Met prompt B en D uit `phase-5.md` |
| Database, Mailpit en de Symfony-server starten | ja, voor browsertests en Hurl | Staan ze uit, dan meldt de sessie welke |
| De dev-database vullen met `demo` | ja, voor Hurl na fase 5 | Met akkoord, want elke sessie deelt hem |
| De app installeren op een Android-telefoon en een iPhone, en het icoon en de start zonder bereik bekijken | nee | Met de hand; geen browsertest ziet een beginscherm |
| De pull request van draft halen en mergen | nee | Alleen de beheerder van de repo |

### Controles

De commando's staan in [phase-5-account.md](phase-5-account.md#controles), met Hurl na fase 5. Voor dit deel komt erbij
wat onder Controles in [phase-5-rounds.md](phase-5-rounds.md#controles) staat, en vanaf fase 1 na elke wijziging in
`frontend/`: `composer frontend:version` (dat commando maakt fase 1).

**Vooraf nodig**: `LATER` in `tests/browser/specs/behaviour/router.spec.js` noemt op `develop` alleen `#/handbook`, en
`git rev-list --count HEAD..origin/develop` geeft 0.

### Modellen

| Fase | Model | Omdat | Beslissingen |
| --- | --- | --- | --- |
| 1 | `opus` | een fout hier houdt lopers op een oude versie | 27, 29, 32, 33, 79, 85 |
| 2 | `opus` | wat er op een verloren telefoon staat | 32, 41, 42, 74, 84 |
| 3 | `opus` | de volgorde bij het starten verandert | 32, 36, 37, 44, 46, 82, 84, 85, 86 |
| 4 | `opus` | twee versies van de app tegelijk | 32, 37, 44 |
| 5 | `sonnet` | een veld in een bestaand antwoord | 73, 83 |
| 6 | `opus` | een openbare verklaring die moet kloppen | 24, 29, 30, 34, 44, 50 |
| 7 | `sonnet` | documenten en controles, daarna leest `opus` alles na | 29, 32 |

### Opdracht per fase

Eén opdracht voor elke fase, met het nummer ingevuld:

```
Lees /Users/anke.heijnen/Sites/buurtpreventie/docs/plans/phase-5-offline.md en voer fase <n> uit, en niets anders. Lees
ook AGENTS.md, docs/frontend.md, uit docs/plans/phase-5.md "Lessen uit deel 2" en alleen de beslissingen die onder
Modellen bij fase <n> staan, en uit docs/plans/phase-5-account.md alleen "Controles".

- Het plan is het goedgekeurde ontwerp: begin geen ontwerp- of planworkflow. Beslissingen, regels en de volgorde van de
  stappen staan vast. Namen en aantallen haal je uit de code als die afwijkt van het plan.
- Sla een stap over die een open vraag noemt, en bouw geen scherm zonder status "approved" in
  docs/design/walker/mobile/README.md.
- Controleer eerst de vinkjes van deze fase tegen de code.
- Test eerst, volgens anke:writing-tests. Schrijf de code volgens anke:code-elegance.
- Maak aan het eind met Playwright een schermafbeelding van elke toestand op 390 px, licht en donker, bekijk die naast
  de goedgekeurde en herstel de verschillen. Wat bewust afwijkt, gaat in "Schermen terug naar concept" van dit plan. De
  schermafbeeldingen blijven buiten de repo.
- Zet elke keuze die het plan openliet, en elke tekst zonder goedgekeurd scherm, in de bijlage "Keuzes en teksten".
- Is er een beslissing nodig die alleen de gebruiker kan nemen, zet dan status op paused, schrijf in Stand welke, en
  stop vóór dat deel.
- Raak de dev-database niet aan, push niet en gebruik gh niet. Start of stop geen services, lees geen .env.local, en
  verander niets aan het canvas. Een geweigerd commando omzeil je niet: meld het.
- Draai aan het eind de controles en commit pas als ze groen zijn, volgens anke:commit-message. Geen commit hoort bij
  twee fasen.
- Vink de stappen af met hun bewijs en herschrijf Stand, in de laatste commit van de fase.
- Meld kort: de commits, elke controle met de uitslag, de keuzes, en wat er openbleef.
```

### Opdracht voor de review

`opus`, want fase 5 en 7 hebben geen andere lezer op een sterk model.

```
Lees /Users/anke.heijnen/Sites/buurtpreventie/docs/plans/phase-5-offline.md. Review de branch feature/phase-5-offline
tegen origin/develop met php-team:php-code-review, langs Regels en risico's, Ontwerp en Klaar als, en de beslissingen
onder Modellen. Kijk het scherpst naar: wat er na uitloggen of een 401 op de telefoon achterblijft, een antwoord dat na
het wissen nog bewaard wordt, een service worker die een oude versie vasthoudt of een formulier herlaadt, oude gegevens
die als nieuw getoond worden, en een bewering in ACCESSIBILITY.md zonder test. Verander niets en vraag niets. Meld elke
bevinding met bestand, regel, wat er misgaat en hoe zeker je bent. Een kwetsbaarheid meld je alleen hier, niet in een
bestand.
```

### Zonder toezicht

Unattended: no, because Open vraag 1 blokkeert twee stappen in fase 3, en deel 3b is er nog niet. Is deel 3b gemergd,
zijn de twee nieuwe schermen goedgekeurd en draaien de database, Mailpit en de Symfony-server, dan kan dit deel in één
nacht, met de opdracht uit [phase-5-account.md](phase-5-account.md#zonder-toezicht) als basis.

## Bijlagen

### Schermen terug naar concept

Wat bij het bouwen bewust anders wordt dan de goedgekeurde afbeelding, staat hier, met de reden. Nog leeg.

### Keuzes en teksten

| Fase | Soort | Wat | Waarom en alternatief | Waar |
| --- | --- | --- | --- | --- |
