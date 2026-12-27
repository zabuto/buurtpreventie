---
status: in-progress
branch: feature/phase-5-account
---

# Fase 5, deel 2: welkom en account (T11)

Een nieuw lid komt met de uitnodiging binnen, en een loper beheert gegevens, meldingen, weergave, taal en koppelingen
en vindt Spoed en contact.

## Stand

| Fase | Stappen klaar | Stand |
| --- | --- | --- |
| 1. API: Contact en melden | 5 van 5 | klaar |
| 2. API: teksten en versie in `GET /config` | 6 van 6 | klaar |
| 3. API: de taal van een lid en Mijn activiteit | 6 van 6 | klaar |
| 4. Basis van de schermen en Mijn account | 8 van 8 | klaar |
| 5. Spoed en contact | 5 van 5 | klaar |
| 6. Welkom en Wachtwoord instellen | 4 van 4 | klaar |
| 7. Mijn gegevens en bevestigen met een code | 7 van 7 | klaar |
| 8. Koppelingen | 5 van 5 | klaar |
| 9. Meldingen, Weergave en Taal | 6 van 6 | klaar |
| 10. Mijn activiteit en App op de telefoon | 3 van 3 | klaar |
| 11. Opleveren | 5 van 5 | klaar |

- **Per**: 27 december 2026, `c380d54`.
- **Gestopt bij**: alle fasen zijn gebouwd, de review is verwerkt, en de keuzes van de gebruiker van 27 december zijn
  uitgevoerd.
- **Volgende**: de gebruiker leest de pull request na en haalt die van draft.
- **Wacht op een mens**: `set-password-code` in het canvas goedkeuren en exporteren, zie
  [Schermen terug naar concept](#schermen-terug-naar-concept).
- **Let op**: een scherm onder Mijn account krijgt zijn link terug met `back: ACCOUNT` in zijn rij in `router.js`.
  `<bp-app>` tekent dan de bovenbalk; het scherm houdt zijn eigen `<h1>`.
- **Let op**: mislukt `GET /config`, dan leest de app toch wie is ingelogd. `config` is dan leeg, en elk scherm behalve
  Spoed en contact wordt Hier liep iets mis (`isDeadEnd` in `app.js`).
- **Let op**: een keuze uit een paar mogelijkheden heeft de klassen `options` en `option` uit `app.css`; App op de
  telefoon kiest zo tussen iPhone en Android. Een scherm met instellingen heeft de klasse `screen-settings`.
- **Let op**: `startAnswers()` in `tests/browser/support/rounds.js` geeft ook een lege lijst koppelingen. Haalt een nieuw
  scherm iets op, zet dat er dan bij: `router.spec.js` bezoekt elk scherm.
- **Let op**: een scherm voor één stap, met "Annuleren" en zonder tabbalk, krijgt `isModal` en `back` in zijn rij in
  `router.js`, en de klasse `screen-modal`.
- **Let op**: bewaart een scherm iets van het lid, dan stuurt het `member-changed` met die velden. Zo heeft het volgende
  scherm ze ook.
- **Let op**: geeft `GET /config` een nieuw veld alleen aan een lid, zet het dan ook in `forVisitor()` in `app.js`.
- **Let op**: `router.spec.js` noemt in `LATER` de schermen van een later deel. Bouwt een deel er een, dan gaat die
  route uit `LATER`, en hoort ze bij dit deel, ook in `BUILT` met haar element.
- **Let op**: `display.spec.js` bezoekt elk scherm met Extra groot en tekst op 200%, ook `#/account/activity` en
  `#/account/install-app`. `expectReflow()` verdubbelt de maat die op het scherm staat.

## Doel

1. Elk scherm in de tabel hieronder is gebouwd zoals de goedgekeurde afbeelding.
2. De API geeft wat die schermen nodig hebben: `contactLinks`, één welkomst- en één spoedtekst met hun taal, de taal van
   een lid en de versie van de app.

| Groep in `docs/design/walker/mobile/README.md` | Schermen | Ontwerp |
| --- | --- | --- |
| Sign-in | `welcome`, `set-password`, `set-password-error`, `set-password-code` | goedgekeurd, behalve `set-password-code` |
| Account | alle, behalve `handbook` (later) | goedgekeurd |
| Integrations | alle | goedgekeurd |
| General | `error-no-member` | goedgekeurd |

Bronnen: `docs/plans/phase-5.md` voor de feiten (vastgesteld 1 tot en met 29), de beslissingen (1 tot en met 76) en de
afspraken; een beslissing zonder bestandsnaam hieronder staat daar. `docs/design/walker/mobile/` voor de afbeeldingen,
de teksten in de README, `confirm-identity.md` en `my-activity.md`. Dit plan heet in andere documenten T11.

**Buiten dit deel**: rondes en kalender (`docs/plans/phase-5-rounds.md` en `docs/plans/phase-5-round-actions.md`),
offline (`docs/plans/phase-5-offline.md`), het beheerscherm voor deze instellingen (fase 5b) en de Handleiding voor
lopers, die In aanbouw blijft (beslissing 34).

## Open vragen

Geen. Wat het plan openliet, is ingevuld onder Ontwerp.

## Klaar als

1. Elk scherm uit de tabel gebouwd is.
2. Geen link naar `#/account`, een onderdeel daarvan, `#/help` of `#/welcome/<geheim>` op In aanbouw uitkomt; alleen de
   Handleiding voor lopers doet dat (beslissing 34).
3. axe-core op elk scherm en elke toestand van dit deel geen overtreding vindt en de hoofdtaken met alleen het
   toetsenbord lukken, in de job `browser` (beslissing 29).
4. Elke controle onder Controles groen is.
5. CI groen is op de laatste commit van de pull request naar `develop`. De merge volgt na akkoord van de beheerder van
   de repo.

## Regels en risico's

1. Spoed en contact heeft altijd precies één `tel:112`, ook als `GET /config` mislukt (beslissing 66).
2. Tekst van de vereniging of van een loper komt als tekst in de DOM, nooit als HTML (beslissingen 59, 74 en 76).
3. Een anoniem verzoek krijgt `contact`, `contactLinks` en `version` niet, met een test per veld (beslissingen 42 en
   74).
4. Het auditlog noemt van een contactrij, een welkomst- of een spoedtekst alleen dát die wijzigde.
5. Het geheim van een koppeling en dat van een uitnodiging staan nooit in een log, in `localStorage` of in een adres dat
   de app zelf maakt. Een koppeling toont haar geheim één keer.
6. Elke schrijfactie heeft een auditregel, een Voter en een rij in de matrixtest (`AGENTS.md`).
7. Een kwetsbaarheid die nog openstaat, komt alleen in het eindverslag aan de gebruiker, nooit in de repo, een commit of
   de pull request.
8. Een test wordt niet afgezwakt, overgeslagen of weggehaald om groen te worden.

| Risico | Gevolg | Maatregel |
| --- | --- | --- |
| De vorm van `GET /config` verandert twee keer | De bestaande app of MCP gaat stuk | Elke fase die hem wijzigt, past ook `ConfigResource`, de frontend, Hurl en OpenAPI aan en eindigt groen |
| Een browsertest faalt soms | Een goede fase stopt | Eén keer opnieuw draaien, daarna pas herstellen |
| Hooguit 3 inlogcodes per adres per uur | `account.hurl` geeft 429 bij de vierde keer | `cache.login_attempts` legen vóór Hurl (Controles) |

## Ontwerp

Punten 1 tot en met 7 vullen in wat de beslissingen openlaten (26 december 2026). Ze komen in het eindverslag terug.

1. **Volgorde bij het starten.** De app kiest eerst de taal van het toestel: `navigator.language` in het Nederlands is
   `nl`, al het andere `en`. Ze zet die als `lang` op `<html>`, laadt de teksten en haalt dan `GET /config` en `GET /me`
   op. Heeft het lid een andere taal, dan laadt ze de teksten opnieuw. Zodra iemand is ingelogd, ook na het inloggen
   zelf, haalt ze `GET /config` opnieuw op, in de taal van het lid. Reden: `api.js` stuurt `lang` van `<html>` als
   `Accept-Language`, en dat is bij het starten `nl`, ook op een Engelse telefoon.
2. **De taal van de standaardtekst** in `GET /config` is die van het verzoek (`Accept-Language`, via
   `AcceptLanguageLocale`), en zonder die header de basistaal van de vereniging. De controller geeft de taal mee in
   `GetPublicConfig`, zodat de handler niets van HTTP weet.
3. **De vorm van de twee teksten**: `welcomeText` en `emergencyText` worden een lijst van `{language, text}`. Een lege
   regel blijft in `text` staan; de app maakt de alinea's.
4. **Een geldige taalcode** is twee kleine letters waarvan `Locale::getDisplayLanguage()` een naam kent. `ext-intl` is
   al verplicht, dus er komt geen pakket bij.
5. **De taal bij de eerste keer inloggen** bewaart de app zelf: geeft `GET /me` `language: null`, dan stuurt ze één keer
   `PATCH /me` met de taal die ze toont. Die wijziging heeft een eigen auditregel, `member.language_changed`, zoals
   `member.consent_changed` bij hetzelfde verzoek. Mislukt het, dan merkt de loper niets en probeert de app het bij de
   volgende start.
6. **De regel op Mijn activiteit** daarvoor is "Taal ingesteld op Nederlands" of "Taal ingesteld op Engels" ("Language
   set to Dutch", "Language set to English"), en komt in `my-activity.md`.
7. **De taal van een mail**: elke mail leest de taal al uit `Branding::language()`. `MailNotifier` geeft daarom de
   branding in de taal van de ontvanger door, en de mails zelf veranderen niet.
8. **Elke route van dit deel staat vanaf fase 4 in `router.js`**. Een scherm dat er nog niet is, opent In aanbouw, dus
   geen link is ooit stuk.

| Route | Scherm | Fase |
| --- | --- | --- |
| `#/account` | `my-account` | 4 |
| `#/help` | `help` | 5 |
| `#/welcome/<geheim>` | `welcome`, `set-password`, `set-password-error` | 6 |
| `#/account/details` | `my-details`, `confirm-identity`, `download-data` | 7 |
| `#/account/integrations`, `#/account/integrations/new` | `integrations`, `confirm-identity-integration`, `new-integration`, `integration-created` | 8 |
| `#/account/notifications`, `#/account/display`, `#/account/language` | `notifications`, `display`, `language` | 9 |
| `#/account/activity`, `#/account/install-app` | `my-activity`, `install-app` | 10 |

## Stappen

Elke stap begint met de test. "Met API" betekent: OpenAPI (`symfony composer openapi`), Hurl en
`docs/configuration.md` of `docs/architecture.md` bijgewerkt in dezelfde fase.

### Fase 1: API: Contact en melden

Hangt af van: niets.

- [x] Domeintests op de regels van een rij en van de lijst (beslissing 74): nul, vijf en zes rijen, `http`, een
  gebruikersnaam in het adres, `14 099`, `112`, een lege naam, en een naam en toelichting op en over de grens. (`ContactLinksTest`)
- [x] `contactLinks` in `ChangeSettings`, `GetSettings` en `GetPublicConfig`, in de plaats van `groupUrl` en
  `publicSpaceReportUrl`, met API, de test dat een anoniem verzoek `null` krijgt en de test dat de auditregel geen
  waarde heeft. `GroupLink`, `GroupService` en `InvalidGroupLink` gaan weg. (`ChangeSettingsEndpointTest`,
  `ChangeSettingsHandlerTest`, `GetSettingsHandlerTest`, `GetPublicConfigHandlerTest`, `PublicConfigEndpointTest`)
- [x] De standaard-spoedtekst in `nl` en `en` met twee alinea's (beslissing 74). (`TranslatedStandardTextsTest`)
- [x] `demo` met de drie rijen uit het canvas, met adressen op `example.org` en een verzonnen nummer.
  (`LoadedSettingsAndChainTest`)
- [x] `docs/glossary.md` (Groepslink en Meldadres van de gemeente worden Contact en melden, `ContactLink`) en
  `CHANGELOG.md`.

**Acceptatie**: de geraakte tests, `tests/Architecture` en `HttpMatrixTest` groen, Hurl groen, en
`grep -rE "groupUrl|publicSpaceReportUrl|GroupLink" src tests frontend hurl` vindt niets.

### Fase 2: API: teksten en versie in `GET /config`

Hangt af van: fase 1.

- [x] Eén instelling voor de welkomsttekst en één voor de spoedtekst, in plaats van een per taal (beslissing 76), met
  API. (`SettingsTest`, `ChangeSettingsEndpointTest`, `ChangeSettingsHandlerTest`, `GetSettingsHandlerTest`)
- [x] De tekst in delen lezen: tests op een eigen tekst zonder code, met één en met meer codes, op `[eng]`, dat tekst
  blijft, en op een lege tekst na een code (Ontwerp, punten 3 en 4). (`TextInLanguagesTest`)
- [x] `GET /config` geeft beide teksten in delen met hun taal, en bij een leeg veld de standaardtekst in de taal van het
  verzoek (Ontwerp, punt 2): tests met `Accept-Language` `nl`, `en` en zonder die header. (`GetPublicConfigHandlerTest`,
  `PublicConfigEndpointTest`)
- [x] `tools/write-version.php` met een test op de drie vormen (tag, tag met hash, geen tag), de Composer-hook, en
  `VERSION` in `.gitignore` (beslissing 42). (`WriteVersionTest`)
- [x] `AppVersion` en `version` in `GET /config`, alleen voor een ingelogd lid, met API en een test dat een anoniem
  verzoek het veld niet krijgt. (`FileAppVersionTest`, `GetPublicConfigHandlerTest`, `PublicConfigEndpointTest`)
- [x] `docs/configuration.md`, `docs/architecture.md` en `CHANGELOG.md`.

**Acceptatie**: de geraakte tests groen, Hurl groen, en `grep -rE "(welcome|emergency)Text(Nl|En)" src tests hurl` vindt
niets.

### Fase 3: API: de taal van een lid en Mijn activiteit

Hangt af van: fase 2.

- [x] Een taal in `Member`, leeg tot de eerste keer inloggen, met een migratie die een kolom toevoegt, op de drie
  databases in CI. (`MemberTest`, `DoctrineMemberRepositoryTest`)
- [x] De taal in `GET` en `PATCH /me` met de auditregel `member.language_changed`, een Voter en een rij in de matrix, en
  in `GET /me/export`, met API. (`ChangeLanguageHandlerTest`, `ChangeOwnContactDetailsHandlerTest`,
  `GetOwnProfileHandlerTest`, `OwnProfileEndpointsTest`, `AuthorizationMatrixTest`, `InputChoicesTest`)
- [x] Elke mail in de taal van de ontvanger, en in die van de vereniging als het lid er geen heeft, met een test op
  allebei (Ontwerp, punt 7). (`MailLanguageTest`, `RoundMailsTest`, `RepositoryMemberDirectoryTest`)
- [x] `roundStartsAt` per regel in `GET /me/activity` (beslissing 70), `null` bij een verwijderde ronde en bij een regel
  die niet over een ronde gaat, met API. Audit leest de tijden in één keer via een interface in `Shared\Domain` die
  Patrol invult, zoals `MemberDirectory`. `my-activity.md` noemt het veld dan als bestaand.
  (`ListOwnActivityHandlerTest`, `ListOwnActivityControllerTest`, `RepositoryRoundDirectoryTest`,
  `DoctrineRoundRepositoryGetManyTest`)
- [x] De taal van een lid verdwijnt bij het wissen van dat lid, met een test. (`MemberTest`)
- [x] De regel in `docs/design/walker/mobile/my-activity.md` (Ontwerp, punt 6), `docs/architecture.md`,
  `docs/glossary.md` en `CHANGELOG.md`.

**Acceptatie**: de geraakte tests met de database, `HttpMatrixTest` en Hurl groen, na de migratie van de
dev-database.

### Fase 4: Basis van de schermen en Mijn account

Hangt af van: fase 2 en 3. Deze fase zet het patroon neer voor elk scherm erna.

- [x] De volgorde bij het starten (Ontwerp, punt 1), met browsertests op een telefoon in het Nederlands, Engels en een
  andere taal, zonder en met inloggen, op `lang` van de pagina, en op `GET /config` na het inloggen.
  (`language.spec.js`, `base.spec.js`, `login.spec.js` tegen de echte API)
- [x] De taal bij de eerste keer inloggen bewaren (Ontwerp, punt 5), met een browsertest dat een telefoon in een andere
  taal een bewaarde keuze niet wijzigt. (`language.spec.js`, `login.spec.js` tegen de echte API)
- [x] Elke route uit de tabel onder Ontwerp in `router.js`, met een browsertest die elke route langsgaat: elk scherm
  onder de drie tabbladen en Mijn account heeft een link terug (beslissing 73), en geen link komt op Pagina niet
  gevonden uit. (`router.spec.js`)
- [x] Mijn account op `#/account` (beslissing 41): de twee groepen, uitloggen, geen Lopers (beslissing 43) en de versie
  onderaan (beslissing 42). (`account.spec.js` in `behaviour/` en `appearance/`, `logout.spec.js`)
- [x] Privacyverklaring en Toegankelijkheidsverklaring naar `privacyUrl` en `accessibilityUrl`, anders geen link, en
  Handleiding voor lopers in aanbouw; zonder inloggen geen link naar een scherm in aanbouw (beslissing 34).
  (`account.spec.js`, `login-states.spec.js`)
- [x] De naam Spoed en contact, in het Engels "SOS and contact" (beslissing 75): eerst `router.spec.js` en
  `login-states.spec.js`, dan `page.help` en `under_construction.text` in `nl.json` en `en.json`, en het commentaar in
  `frontend/js/screens/dead-end.js`. (`router.spec.js`, `login-states.spec.js`)
- [x] `BuddyNeededMail` zegt "bij Mijn account → Meldingen" en linkt naar `app/#/account/notifications`, de tokenmails
  zeggen "bij Mijn account → Koppelingen", in `nl` en `en`, test eerst. (`RoundMailsTest`, `MailNotifierTest`)
- [x] `docs/frontend.md` en `CHANGELOG.md`.

**Acceptatie**: de browsertests in Chromium, `tests/Frontend` en de tests van de mails groen, en
`grep -rE "Hulp en spoed|Help and emergencies" frontend tests/browser` vindt niets.

### Fase 5: Spoed en contact

Hangt af van: fase 1, 2 en 4.

- [x] De spoedtekst in alinea's met hun `lang`, met een belknop voor 0900-nummers en `14` met een netnummer (beslissing
  45), en een tekst met HTML erin die als tekst in beeld komt.
  (`help.spec.js` in `behaviour/`, `FrontendSourceTest`)
- [x] De knop "Bel 112" (beslissing 66), met een browsertest op precies één `tel:112`: met de standaardtekst, een tekst
  zonder 112, een tekst die 112 twee keer noemt, een tekst in twee talen, en als `GET /config` mislukt.
  (`help.spec.js`)
- [x] De rijen van Contact en melden (beslissing 74), met browsertests: de volgorde, een webadres in een nieuw tabblad,
  een nummer als `tel:`, een rij zonder toelichting, geen blok zonder rijen, opmaak in een naam blijft tekst, de `lang`
  van de vereniging, en vijf lange rijen op 320 px. (`help.spec.js`)
- [x] Het blok Coördinator (beslissing 75), met een browsertest op elk van de vier gevallen.
  (`help.spec.js`)
- [x] De uiterlijktests (`specs/appearance/`) voor het scherm, met en zonder rijen en coördinator.
  (`help.spec.js` in `appearance/`)

**Acceptatie**: de browsertests in Chromium groen, en de afbeelding naast het scherm gelegd (Uitvoeren, Opdracht per
fase).

### Fase 6: Welkom en Wachtwoord instellen

Hangt af van: fase 2 en 4.

- [x] Welkom met de welkomsttekst en geen naam, de tip over de app op het beginscherm (beslissing 73) en de tests uit
  beslissing 59, ook met `lang` per alinea. Geen tip op Start. (`invitation.spec.js` in `behaviour/` en
  `appearance/`, `visitor-settings.spec.js`)
- [x] Inloggen met de uitnodiging: het geheim gaat pas met de knop naar de server en verdwijnt daarna uit het adres
  (`replacePage()`), met een browsertest op een gebruikte en een verlopen link. (`invitation.spec.js`: gebruikt tegen de
  echte API; verlopen met het antwoord dat de API voor beide geeft, want een browsertest kan geen twee dagen wachten)
- [x] Wachtwoord instellen (mag), met de melding bij 422 `password_too_weak` op `set-password-error`
  (`docs/plans/phase-2-guessable-passwords.md`). (`set-password.spec.js`, `invitation.spec.js` tegen de echte API)
- [x] De uiterlijktests voor de drie schermen. (`invitation.spec.js` in `appearance/`)

**Acceptatie**: de browsertests in Chromium groen, met de hele weg van uitnodiging naar Start tegen de echte API, en
de afbeeldingen naast de schermen gelegd.

### Fase 7: Mijn gegevens en bevestigen met een code

Hangt af van: fase 4.

- [x] `POST /auth/confirm` neemt een code aan (beslissing 68; `ConfirmationAuthenticator`, `ConfirmationByCodeTest`).
- [x] `recentlyAuthenticated` in `GET /me` (`GetOwnProfileOutput`, `GetOwnProfileHandlerTest`).
- [x] Mijn gegevens met "Zo zien andere lopers jou" in het blok van het vinkje: met het vinkje aan de weergavenaam,
  telefoon en adres, met het vinkje uit alleen de weergavenaam. Een leeg veld krijgt daar geen regel. Een browsertest
  op het vinkje aan, uit en een leeg adres. (`behaviour/details.spec.js`, ook tegen de echte API)
- [x] Het deel dat om een code vraagt, als één component voor deze fase en fase 8 (beslissing 44). (`confirmation.js`,
  met het veld uit `code-field.js` dat ook Code invullen gebruikt)
- [x] Wachtwoord instellen (`docs/design/walker/mobile/confirm-identity.md`), met een browsertest per rij van de tabel
  "What happens", waaronder een foute code (geen `PUT /me/password`), een te zwak wachtwoord (geen nieuwe code) en een
  recente sessie (geen code gevraagd, geen mail). (`behaviour/new-password.spec.js`, met een code uit de mail tegen de
  echte API)
- [x] Mijn gegevens downloaden, met de bestandsnaam van `GET /me/export` op datum en tijd van `exportedAt` (`plan.md`,
  Rechten van leden), in plaats van `buurtpreventie-export.json` in `ExportOwnDataController`. Test eerst:
  `Content-Disposition` bij een vaste klok, in `ExportOwnDataControllerTest`. (die test en `behaviour/download.spec.js`)
- [x] De uiterlijktests voor de drie schermen. (`appearance/details.spec.js`)

**Acceptatie**: de browsertests in Chromium en `tests/Membership` groen, Hurl groen, en de afbeeldingen naast de
schermen gelegd.

### Fase 8: Koppelingen

Hangt af van: fase 7.

- [x] Koppelingen: de lijst en intrekken, met "Je bevestigt eerst met een code per mail." (beslissing 68).
  (`integrations.spec.js` in `behaviour/`)
- [x] Bevestigen met alleen de code (`confirm-identity-integration`), en niet bij een recente sessie.
  (`new-integration.spec.js`, met een code uit de mail tegen de echte API)
- [x] Nieuwe koppeling op `#/account/integrations/new` (beslissing 55), met "Alleen lezen" vooraf gekozen (beslissing
  63) en een vervaldatum die standaard 90 dagen vooruit staat (beslissing 39), met een browsertest op beide standaarden
  bij een vaste klok en op een 422 bij een datum na 365 dagen. (`new-integration.spec.js`; de laatste dag die het veld
  aanbiedt ook tegen de echte API)
- [x] Koppeling gemaakt: het geheim één keer getoond, en de zin over de mail (beslissing 40). Een browsertest dat het
  geheim weg is na herladen en na de terugknop. (`new-integration.spec.js`, ook na "Klaar" en als de browser de pagina
  in het geheugen houdt)
- [x] De uiterlijktests voor de vier schermen. (`integrations.spec.js` in `appearance/`)

**Acceptatie**: de browsertests in Chromium groen, en de afbeeldingen naast de schermen gelegd.

### Fase 9: Meldingen, Weergave en Taal

Hangt af van: fase 3 en 4.

- [x] Meldingen met de teksten uit de beslissingen 49 en 53 en de mails die altijd gaan (vastgesteld 29).
  (`behaviour/notifications.spec.js`, ook tegen de echte API)
- [x] Weergave (beslissing 72): licht of donker overstemt `prefers-color-scheme` in `app.css`, ook in `color-scheme`, en
  staat er vóór de eerste weergave. Een los script, want de Content-Security-Policy weigert script in de pagina.
  (`appearance.js`, `behaviour/display.spec.js`, `FrontendSourceTest`)
- [x] De tekstgrootte zet de basismaat op `<html>`, met alle maten in `rem`. Op een iPhone volgt de app de tekstgrootte
  van de telefoon met `font: -apple-system-body` (beslissing 4), want "Zoals mijn telefoon" belooft het.
  (`behaviour/display.spec.js`, met een nagebootste iPhone; een echte iPhone is niet geprobeerd)
- [x] Browsertests bij Weergave: elke keuze werkt meteen, geldt na herladen en blijft na uitloggen (`localStorage`),
  "Zoals mijn telefoon" volgt de browser, en met Extra groot scrolt geen scherm horizontaal op 320 px, ook met tekst op
  200%. `docs/frontend.md` en I41 in `docs/threat-model.md` noemen het nieuwe veld. (`behaviour/display.spec.js`)
- [x] Taal (beslissing 76), met de teksten uit de README van het ontwerp en browsertests: een keuze werkt meteen, ook in
  de link terug en de tabbalk, en geldt na herladen; de rijen van Contact en melden blijven gelijk.
  (`behaviour/language-choice.spec.js`, ook tegen de echte API)
- [x] De uiterlijktests voor de drie schermen. (`appearance/settings.spec.js`)

**Acceptatie**: de browsertests in Chromium en `tests/Frontend` groen, en de afbeeldingen naast de schermen gelegd.

### Fase 10: Mijn activiteit en App op de telefoon

Hangt af van: fase 3 en 4.

- [x] Mijn activiteit met de teksten uit `my-activity.md` in `nl.json` en `en.json`, en een test dat elke actie die op
  naam van een lid in het auditlog komt een eigen tekst heeft (beslissing 70). (`ActivityLinesTest` leest de acties uit
  `src/`; `behaviour/activity.spec.js` elke regel in beide talen, en het inloggen tegen de echte API)
- [x] App op de telefoon (beslissing 73), met een browsertest op de vooraf gekozen telefoon bij een iPhone en bij
  Android, op het wisselen, en op "Je gebruikt de app al." in de geïnstalleerde app. (`behaviour/install-app.spec.js`,
  met een nagebootste telefoon; een echte is niet geprobeerd)
- [x] De uiterlijktests voor de twee schermen. (`appearance/activity.spec.js`, `appearance/install-app.spec.js`)

**Acceptatie**: de browsertests in Chromium en `tests/Frontend` groen, en de afbeeldingen naast de schermen gelegd.

### Fase 11: Opleveren

Hangt af van: elke fase die klaar is. Blijft er een fase open, dan beschrijft deze fase alleen wat er is.

- [x] Elke link naar een route van dit deel opent een gebouwd scherm, met een browsertest (Klaar als, punt 2).
  (`behaviour/router.spec.js`: elke route opent het element van haar scherm, en de tocht langs alle links vindt geen
  andere route van dit deel. Faalt met `#/account/language` op In aanbouw)
- [x] De hoofdtaken met alleen het toetsenbord, met een browsertest: van uitnodiging naar Start, een wachtwoord
  instellen, een koppeling maken, de taal kiezen. (`behaviour/invitation.spec.js`, `new-password.spec.js`,
  `new-integration.spec.js` en `language-choice.spec.js`; de weg van Start naar de eerste pagina van de laatste drie in
  `account.spec.js`)
- [x] `docs/`, `CHANGELOG.md`, `docs/glossary.md` en `docs/threat-model.md` opnieuw gelezen tegen de code en bijgewerkt.
  (`glossary.md` en `threat-model.md` aangevuld, `phase-3.md` verwijst naar beslissingen 74 en 76; `CHANGELOG.md`,
  `architecture.md`, `configuration.md`, `frontend.md` en `testing.md` kloppen; `testing.md` noemt hoe de
  CI-job `browser` verdeeld is)
- [x] In `docs/plans/phase-5.md` de tabel onder Schermen, vastgesteld 2 en 5, en de kolom "Ontbreekt" bij vastgesteld
  19; in `docs/plans/plan.md` "Fasen en stand". (`4d4f157`, `6bade6f`)
- [x] `composer test` zonder database, elke controle onder Controles, en CI groen op de pull request. (`composer test`
  met 3444 tests, waarvan 205 overgeslagen zonder database, op `8d5a4a4`; elk onderdeel onder Controles, 1083
  browsertests in Chromium en Hurl op `b9f18c5`; CI groen op `b9f18c5`, met de browsertests in drie engines)

**Acceptatie**: Klaar als, punten 1 tot en met 5.

## Uitvoeren

### Wat een mens doet

| Wat | Blokkeert | Hoe |
| --- | --- | --- |
| Database, Mailpit en de Symfony-server starten | ja, voor browsertests en Hurl | Staan ze uit, dan meldt de sessie welke |
| De pull request van draft halen en mergen | nee | Alleen de beheerder van de repo |
| De schermen in het canvas aanpassen, goedkeuren en exporteren | nee | [Schermen terug naar concept](#schermen-terug-naar-concept) |
| Een nieuw pakket | nee, geen stap vraagt erom | Alleen als een stap niet zonder kan, zie Zonder toezicht |
| VoiceOver en een echte iPhone | nee | Met de hand, en geen voorwaarde (`docs/testing.md`, By hand) |
| De stappen van App op de telefoon nalopen op echte telefoons | nee | Gebeurt bij de uitrol naar een vereniging, buiten dit plan |

### Controles

Alles vanuit de root van de repo en buiten de sandbox: die blokkeert `.env` en het netwerk. Alle commando's zijn op 26
december 2026 gedraaid. Elke run van PHPUnit krijgt een eigen database, en de browsertests hebben er ook een.

**Tijdens een stap**: de geraakte tests, met `symfony php vendor/bin/phpunit <map of bestand>`, en één bestand met
`vendor/bin/mago lint <bestand>`. Na een wijziging aan een route, invoer of uitvoer eerst `symfony composer openapi`.
Browsertests: `cd tests/browser && symfony run npx playwright test --project='chromium behaviour' <bestand>`.

**Aan het eind van een fase**, naast elkaar in één aanroep:

```sh
mkdir -p var/check
symfony console cache:warmup --env=dev && symfony console cache:warmup --env=test
part() { name=$1; shift; ( "$@" > "var/check/$name.log" 2>&1; echo "$name: exit $?" ) & }
part composer sh -c 'symfony composer validate --strict && symfony composer audit'
part container sh -c 'symfony console lint:container && symfony console lint:yaml config && symfony composer deprecations'
part mago-format vendor/bin/mago format --dry-run
part mago-lint vendor/bin/mago lint --minimum-fail-level warning
part mago-analyze vendor/bin/mago analyze --minimum-fail-level error
part rector symfony php vendor/bin/rector process --dry-run
part phpstan symfony php vendor/bin/phpstan analyse --no-progress
part phpunit-modules symfony php vendor/bin/phpunit tests/Patrol tests/Identity tests/Membership tests/Audit
part phpunit-shared symfony php vendor/bin/phpunit tests/Shared
part phpunit-settings symfony php vendor/bin/phpunit tests/Settings
part phpunit-maintenance symfony php vendor/bin/phpunit tests/Maintenance
part phpunit-sample-sets symfony php vendor/bin/phpunit --exclude-filter LoadFixturesCommandTest tests/SampleData
part phpunit-fixtures-1 symfony php vendor/bin/phpunit --filter 'same_people|within_its_limits' tests/SampleData
part phpunit-fixtures-2 symfony php vendor/bin/phpunit --filter LoadFixturesCommandTest \
  --exclude-filter 'same_people|within_its_limits' tests/SampleData
part phpunit-rest symfony php vendor/bin/phpunit tests/Architecture tests/Database tests/Dependencies tests/Frontend \
  tests/Hosting tests/Release tests/Support tests/Workflows tests/Tools
wait
```

Dit zijn samen de onderdelen van `symfony composer check`. Daarna, niet tegelijk ermee, als de fase `frontend/`,
`tests/browser/` of de API raakt: `cd tests/browser && symfony run npm run test:chromium`.

**Hurl**, alleen door de sessie die de fasen aanstuurt, want Hurl draait tegen de dev-database:

```sh
symfony console doctrine:migrations:migrate --no-interaction
symfony console app:fixtures:load demo --no-interaction
symfony console cache:pool:clear cache.login_attempts
hurl --test --variables-file hurl/local.variables --insecure --proxy http://127.0.0.1:7080 \
  --header 'Sec-Fetch-Site: same-origin' --header 'Accept-Language: nl' \
  --variable "mailpitUrl=$(symfony var:export MAILER_WEB_URL)" \
  --variable "inAWeek=$(php -r 'echo gmdate("Y-m-d\TH:i:s\Z", time() + 7 * 86400);')" \
  --variable "aMonthAgo=$(php -r 'echo gmdate("Y-m-d\TH:i:s\Z", time() - 30 * 86400);')" \
  hurl/*.hurl
```

Zonder `--no-interaction` wacht `app:fixtures:load` op een antwoord. De laatste migratie terugdraaien:
`symfony console doctrine:migrations:migrate prev --no-interaction`.

**Alleen in CI**: Firefox, de drie databases, Opengrep. WebKit draait ook lokaal, met `--project='webkit*'`. Lees CI met
`gh pr checks <nummer>`.

**Vooraf nodig**: `git rev-list --count HEAD..origin/develop` geeft 0, `curl -sk https://127.0.0.1:8001/api/v1/health`
geeft 200 (poort uit `symfony server:status`), en `docker ps` toont `buurtpreventie-database-1` en
`buurtpreventie-mailer-1`.

### Modellen

| Fase | Model | Omdat | Beslissingen |
| --- | --- | --- | --- |
| 1 | `opus` | de regels van een nieuw waardeobject, en wat een anoniem verzoek ziet | 66, 69, 74 |
| 2 | `opus` | de vorm van `GET /config`, en wat een anoniem verzoek ziet | 42, 59, 76 |
| 3 | `opus` | `Member`, een migratie, het auditlog en elke mail | 70, 76 |
| 4 | `opus` | de volgorde bij het starten en het patroon voor elk scherm erna | 34, 41, 42, 43, 44, 73, 75, 76 |
| 5 | `opus` | de enige plek om 112 te bellen; een fout is hier gevaarlijk | 45, 61, 66, 69, 74, 75, 76 |
| 6 | `opus` | inloggen met een geheim uit een link | 34, 44, 59, 73, 76 |
| 7 | `opus` | bevestigen met een code vóór een nieuw wachtwoord | 44, 57, 68 |
| 8 | `opus` | een geheim dat één keer in beeld komt | 39, 40, 44, 55, 63, 67, 68 |
| 9 | `sonnet` | schermen volgens het patroon, bewezen door browsertests | 4, 49, 53, 71, 72, 76 |
| 10 | `sonnet` | schermen volgens het patroon, met vaste teksten | 70, 73 |
| 11 | `sonnet` | documenten en controles, daarna leest `opus` alles na | 29, 34 |

### Opdracht per fase

Eén opdracht voor elke fase, met het nummer ingevuld:

```
Lees /Users/anke.heijnen/Sites/buurtpreventie/docs/plans/phase-5-account.md en voer fase <n> uit, en niets anders. Lees
ook AGENTS.md, en uit docs/plans/phase-5.md alleen de beslissingen die onder Modellen bij fase <n> staan.

- Het plan is het goedgekeurde ontwerp: begin geen ontwerp- of planworkflow. Beslissingen, regels en de volgorde van de
  stappen staan vast. Namen en aantallen haal je uit de code als die afwijkt van het plan.
- Controleer eerst de vinkjes van deze fase tegen de code.
- Test eerst, volgens anke:writing-tests. Schrijf de code volgens anke:code-elegance en binnen de grenzen van Mago.
- Een scherm bouw je naar de afbeelding in docs/design/walker/mobile/ en dark/. Maak aan het eind met Playwright een
  schermafbeelding op 390 px, licht en donker, bekijk die naast de goedgekeurde en herstel de verschillen. De
  schermafbeeldingen blijven buiten de repo.
- Laat het plan iets open, kies dan wat het dichtst bij het plan en de afbeelding ligt en het makkelijkst terug te
  draaien is. Zet elke keuze, en elke tekst die in geen goedgekeurd scherm of document staat, in de bijlage "Keuzes en
  teksten" van dit plan.
- Is er een beslissing nodig die alleen de gebruiker kan nemen, laat dan dat deel weg, zet het in die bijlage en ga
  verder met de rest.
- Raak de dev-database niet aan, draai geen Hurl, push niet en gebruik gh niet: dat doet de sessie die je aanstuurt.
  Werk de bestanden in hurl/ wel bij.
- Start of stop geen services, lees geen .env.local, en verander niets aan het canvas.
- Een geweigerd commando omzeil je niet: meld het.
- Draai aan het eind de controles uit "Controles" en commit pas als ze groen zijn, volgens anke:commit-message. Kleine
  commits mogen; geen commit hoort bij twee fasen.
- Vink de stappen af met hun bewijs en herschrijf Stand, in de laatste commit van de fase.
- Meld kort: de commits, elke controle met de uitslag, de keuzes, en wat er openbleef.
```

### Opdracht voor de review

`opus`, want fase 9 tot en met 11 hebben geen andere lezer op een sterk model.

```
Lees /Users/anke.heijnen/Sites/buurtpreventie/docs/plans/phase-5-account.md. Review de branch feature/phase-5-account
tegen origin/develop met php-team:php-code-review, langs Regels en risico's, Ontwerp en Klaar als, en de beslissingen
onder Modellen. Kijk het scherpst naar: het bevestigen met een code, het geheim van een uitnodiging en van een
koppeling, wat een anoniem verzoek uit GET /config krijgt, tekst die als HTML in de DOM komt, en de knop voor 112.
Verander niets en vraag niets. Meld elke bevinding met bestand, regel, wat er misgaat en hoe zeker je bent. Een
kwetsbaarheid meld je alleen hier, niet in een bestand.
```

### Zonder toezicht

Unattended: yes

Dat geldt zolang de database, Mailpit en de Symfony-server draaien en de laptop aan de stroom staat en open is.

Een fase die niet lukt, stopt de nacht niet; dat wijkt af van de gewone regel om bij de eerste fout te stoppen. Alleen
die fase en wat ervan afhangt, wachten.

```
Bouw vannacht fase 5, deel 2 van buurtpreventie, zonder toezicht. Ik slaap: stel nooit een vraag en wacht nergens op.

Lees /Users/anke.heijnen/Sites/buurtpreventie/docs/plans/phase-5-account.md. Jij stuurt aan; subagents bouwen.

IK GEEF TOESTEMMING VOOR
- De dev-database buurtpreventie migreren en opnieuw vullen met app:fixtures:load demo, zo vaak als nodig, en Hurl
  tegen de draaiende app.
- Migraties maken en draaien die een stap nodig heeft, zolang er geen gegevens door verloren gaan.
- Installeren wat een stap of controle nodig heeft: composer install, npm ci --ignore-scripts, browsers van Playwright.
  Een nieuw pakket alleen als een stap echt niet zonder kan, volgens de regels in docs/plans/phase-5.md onder Nieuwe
  afhankelijkheden, in een eigen commit en genoemd in het verslag.
- Committen en pushen naar feature/phase-5-account.
- Eén pull request naar develop openen, als draft, en de beschrijving bijhouden.

NOOIT
De pull request van draft halen, auto-merge aanzetten of mergen. Force-pushen, of pushen naar develop of main. Services
starten of stoppen. Het canvas wijzigen of de opmerkingen daar lezen. .env.local lezen. Aan deel 3 of 4 beginnen.

ZO GA JE TE WERK
1. Controleer alles onder "Vooraf nodig" en draai elke controle één keer. Is een service uit of wordt een commando
   geweigerd, ga dan door met wat wel kan en noteer het.
2. Voor elke fase met een open stap, op volgorde en nooit twee tegelijk: start een subagent op het model uit "Modellen"
   met de tekst van "Opdracht per fase". Controleer daarna zelf: de acceptatie, de commits op de branch, geen commit
   voor twee fasen en een schone werkmap. Draai na fase 1, 2, 3 en 7 ook Hurl. Push als alles groen is.
3. Lukt iets niet: draai het één keer opnieuw. Nog rood: laat dezelfde subagent het één keer herstellen. Nog rood:
   bewaar werk dat niet gecommit is als patch in de scratchpad, draai een migratie van die fase terug in de
   dev-database (het commando staat onder Controles), zet de commits van de fase terug met git revert, en controleer
   dat alles groen is. Schrijf in Stand waarom, sla de fasen over die ervan afhangen en ga door met de volgende. Bouw
   nooit verder op rood.
4. Open na de eerste push de pull request als draft. Lees CI na fase 3, 6, 8 en 11, en niet na elke push, want een
   nieuwe push breekt de vorige run af. Herstel wat faalt.
5. Pauzeert auto mode een commando om iets op te zoeken, stuur het dan één keer opnieuw. Een echte weigering omzeil je
   niet.
6. Na de laatste fase die kan: start de review als subagent op opus. Controleer elke bevinding zelf en herstel wat
   klopt, met een test. Draai daarna alle controles nog een keer en lees CI.
7. Laat de werkmap schoon achter en alles wat groen is gepusht.

VERSLAG, kort, in het Nederlands, in deze volgorde
1. Wat klaar is en wat niet, per fase, met de commits en de pull request.
2. Elke controle met de uitslag, en wat niet gedraaid is.
3. Keuzes die gemaakt zijn: wat, waarom, het alternatief en waar je het verandert. Ook Ontwerp, punten 1 tot en met 7.
4. Open keuzes voor mij, elk met je advies.
5. Keuzes uit het plan die je wilt bespreken, nu het gebouwd is.
6. Teksten die in geen goedgekeurd scherm of document staan, in het Nederlands en Engels.
7. Kwetsbaarheden die nog openstaan, alleen hier.
```

Stopt de sessie halverwege, bijvoorbeeld door een gebruikslimiet, dan gaat dezelfde opdracht verder waar Stand is.

## Bijlagen

### Schermen terug naar concept

De gebouwde app wijkt hier af van het goedgekeurde canvas, of kent een toestand die het canvas niet heeft. Op 27 december
2026 is elk gebouwd scherm van dit deel, met Inloggen en Code invullen, op 390 px naast zijn afbeelding gelegd. De
gebruiker geeft prompt R aan de chat van het canvas, beoordeelt de schermen en exporteert ze opnieuw, met prompt B en D
uit [phase-5.md](phase-5.md). Tot die tijd staat de oude afbeelding in de repo.

Goedgekeurd op 27 december 2026, met een afbeelding in de repo: `error`, `error-no-member`, `help`, `help-error`,
`login-code`, `login-code-error`, `confirm-identity-no-code`, `notifications`, `display`, `language`,
`new-integration`, `revoke-integration`, `integrations-off` en `integrations-expired`. Nog concept:
`set-password-code`.

- [x] Prompt R is verwerkt in het canvas (alle schermen uit de twee tabellen staan erin).
- [ ] De gebruiker heeft de schermen goedgekeurd en opnieuw geëxporteerd, licht en donker. Alleen `set-password-code`
      ontbreekt nog.
- [ ] De afbeeldingen, statussen en hoogtes staan in `docs/design/walker/mobile/`. Alleen `set-password-code`
      ontbreekt nog.
- [ ] Wat de gebruiker anders wil dan gebouwd, is aangepast in de app. Klaar: `error-no-member` (beslissing 86) en de
      rondjes op `display`, `language` en `new-integration` (rand van 2 px, stip van 10 px).

**Goedgekeurd, en veranderd**

| Bestand | Wat er anders is | Waarom |
| --- | --- | --- |
| `error` | "Tik op "Opnieuw proberen"." heeft aanhalingstekens om de naam van de knop | Keuze van de gebruiker: een tekst op B1 die een knop letterlijk noemt, zet de naam tussen aanhalingstekens |
| `help` | "Geen spoed, wel de politie nodig? Bel 0900-8844." staat er helemaal, met de knop eronder; het scherm wordt een regel hoger | De app toont de spoedtekst zoals de vereniging die schreef (beslissing 76) |
| `login-code` | Onderaan staat ook de link Privacyverklaring | Zoals op Inloggen; de link staat er als het adres is ingevuld (beslissing 34) |
| `login-code-error` | Idem | Idem |
| `notifications` | Het lege vinkje heeft een rand van 2 px; in donker is het niet grijs gevuld | De app tekent het vinkje zelf, gelijk in elke browser |
| `display`, `language`, `new-integration` | Alleen in donker: een leeg keuzerondje is niet grijs gevuld | De app tekent het rondje zelf, gelijk in elke browser |

**Nieuw: een scherm of toestand zonder afbeelding**

| Bestand | Titel | Wat |
| --- | --- | --- |
| `revoke-integration` | Koppeling intrekken | De vraag na "Intrekken" op Koppelingen |
| `integrations-off` | Koppelingen — uitgezet | De beheerder heeft koppelingen uitgezet |
| `integrations-expired` | Koppelingen — verlopen | Een eigen blok voor een verlopen koppeling |
| `set-password-code` | Wachtwoord instellen (mag) — code nodig | Meer dan een kwartier na het inloggen met de uitnodiging |
| `confirm-identity-no-code` | Wachtwoord instellen (via Mijn gegevens) — nog geen code | Er is nog geen code onderweg |
| `error-no-member` | Hier liep iets mis — onbekend wie | De app weet niet wie er is ingelogd; de vorm staat in beslissing 86 |
| `help-error` | Spoed en contact — fout | De instellingen zijn niet op te halen; "Bel 112" werkt wel |

In de lijst staat alleen wat een eigen vormgeving heeft. Een verschil van een paar pixels, een regel die door het
lettertype anders afbreekt, en een lege lijst of een laadtekst van één regel staan er niet in. De stappen voor Android en
"Je gebruikt de app al." bestaan in het canvas als toestand van `install-app`.

**Prompt R** (eenmalig, in de chat van het canvas; verwerkt op 27 december 2026). Voor punt 11 geldt daarna
beslissing 86 uit [phase-5.md](phase-5.md): een boven- en onderbalk, en geen link naar Spoed en contact.

````text
Pas op de pagina Mobile deze schermen aan, zodat ze gelijk zijn aan de gebouwde app. Lees eerst de bron van elk scherm
opnieuw. Verander alleen wat hier staat: geen ander scherm, geen andere tekst en geen andere maat. Gebruik de
onderdelen, kleuren en maten die het canvas al heeft, voor licht en voor donker (de tweak "donker"). Neem elke tekst
letterlijk over, met de aanhalingstekens.

A. Deze schermen zijn goedgekeurd en veranderen. Zet in project/canvas.json de titel van elk van "✅ <naam> ·
goedgekeurd <datum>" op "🔴 <naam> · concept".
1. error: de tweede alinea wordt: Tik op "Opnieuw proberen". Lukt het dan nog niet? Kom later terug.
2. help: de tweede alinea in het blok Spoed of gevaar wordt: Geen spoed, wel de politie nodig? Bel 0900-8844.
   De knop "Bel 0900-8844" blijft eronder staan. Maak het kader zo hoog als de inhoud.
3. login-code en login-code-error: zet onder "Spoed of gevaar? Bel direct 112." de link Privacyverklaring, met het
   pictogram voor een link naar buiten, precies zoals op login.
4. notifications: het lege vinkje krijgt een rand van 2 px in de kleur voor randen van velden, en geen vulling. In donker
   is het dus niet grijs gevuld: je ziet de kleur van de kaart.
5. display, language en new-integration: een leeg keuzerondje heeft een rand in de kleur voor randen van velden en geen
   vulling, ook in donker. Een gekozen rondje heeft de rand en de stip in de primaire kleur, zonder grijs ertussen.

B. Deze schermen zijn nieuw. Maak elk scherm als een eigen bestand van 390 px breed en minstens 844 px hoog, naast het
scherm waar het bij hoort, met de titel "🔴 <naam> · concept".
6. revoke-integration, "Koppeling intrekken", naast integrations. Modaal: "Annuleren" linksboven, de initialen
   rechtsboven, geen tabbalk. Kop: Koppeling intrekken? Tekst: De koppeling Claude op tablet werkt daarna niet meer. Je
   kunt dit niet terugdraaien. De naam, Claude op tablet, is vet. Onderaan één knop over de volle breedte: Intrekken. Hij
   is rood en gevuld, zoals "Bel 112" op help. "Intrekken" op integrations, integrations-off en integrations-expired
   opent dit scherm; "Annuleren" en "Intrekken" gaan naar integrations.
7. integrations-off, "Koppelingen — uitgezet": een kopie van integrations. Tussen de uitleg en het blok ACTIEF komt een
   oranje melding met het waarschuwingspictogram, zoals op integration-created: De beheerder heeft koppelingen uitgezet.
   Ze werken nu niet, en je kunt geen nieuwe maken. De knop "Nieuwe koppeling maken" en de regel eronder zijn weg.
   "Intrekken" blijft.
8. integrations-expired, "Koppelingen — verlopen": een kopie van integrations. Onder het blok ACTIEF komt een tweede blok
   in dezelfde stijl, met de kop VERLOPEN en één koppeling: Weekschema, met daaronder: Alleen lezen · verlopen op 1
   november 2026. Rechts ervan de knop "Intrekken", zoals in het blok ACTIEF.
9. set-password-code, "Wachtwoord instellen (mag) — code nodig": een kopie van set-password. Onder de alinea "Het hoeft
   niet. ..." komt, in deze volgorde:
   - een rode melding met het foutpictogram: Het is te lang geleden dat je inlogde. Vul eerst de code in die je per mail
     krijgt.
   - de tekst: Je krijgt een mail op mila@example.org met een code van 6 cijfers. Zo weten we zeker dat jij het bent. Het
     adres is vet.
   - het label Code uit de e-mail met de zes vakjes, daaronder: De code plakken mag ook.
   - in dezelfde grijze stijl: Geen code gekregen? Kijk ook in je spam.
   Daarna volgen de velden E-mailadres en Nieuw wachtwoord. Het wachtwoord is al ingevuld, met bolletjes. Tussen
   "Wachtwoord opslaan" en "Nu niet, ga naar de app" komt de knop: Stuur een nieuwe code (over 0:48), in de stijl van
   login-code. Maak het kader zo hoog als de inhoud.
10. confirm-identity-no-code, "Wachtwoord instellen (via Mijn gegevens) — nog geen code": een kopie van confirm-identity.
   De alinea onder de kop wordt: Tik op "Stuur een nieuwe code". Je krijgt dan een mail op mila@example.org met een code
   van 6 cijfers. Zo weten we zeker dat jij het bent. Het adres is vet. De onderste knop heet: Stuur een nieuwe code. Hij
   telt niet af, dus hij heeft een witte achtergrond en zwarte tekst, zoals "Klaar" op integration-created.
11. error-no-member, "Hier liep iets mis — onbekend wie": de inhoud van error in de vorm van login. Geen bovenbalk, geen
   tabbalk. Bovenaan in het midden alleen BUURTPREVENTIE, zonder logo en zonder naam van de vereniging. Daaronder de kop,
   de illustratie en de twee alinea's van error, dan de knop "Opnieuw proberen", de link Spoed en contact, en de twee
   regels die onderaan login staan: Lukt het niet? Vraag het je coördinator. en: Spoed of gevaar? Bel direct 112.
12. help-error, "Spoed en contact — fout": help zonder de instellingen van de vereniging. In het blok Spoed of gevaar
   staan alleen de kop en de rode knop "Bel 112", zonder tekst. Eronder een rode melding met het foutpictogram: Er ging
   iets mis. Probeer het opnieuw. Daaronder de knop "Opnieuw proberen" in de primaire kleur. Contact en melden en
   Coördinator staan er niet.

Keur niets goed: dat doe ik. Geef als antwoord:
1. Een Markdown-tabel met elk aangepast en elk nieuw scherm: | Bestand | Titel in het canvas | Hoogte (CSS px) | Wat er
   veranderde |.
2. Elk punt dat niet lukte of waar je moest kiezen, met wat je koos.
````

### Keuzes en teksten

Elke fase voegt hier een regel toe per keuze die het plan openliet, per tekst die in geen goedgekeurd scherm of document
staat, en per beslissing die op de gebruiker wacht.

| Fase | Soort | Wat | Waarom, en het alternatief | Waar |
| --- | --- | --- | --- | --- |
| 1 | Keuze | De fout bij een rij is 422 `invalid_contact_link` met `field`, zoals `contactLinks[1][link]`, geteld vanaf 0. Alleen een rij die geen object is, of een zesde rij, komt in `violations` | De regels staan zo één keer, in het domein, en gelden ook voor de voorbeelddata. Alternatief: elke regel ook als validatie op de invoer; dan krijgt elk veld een eigen melding, maar staan de regels er twee keer | `ContactLink`, `ChangeSettings` |
| 1 | Keuze | `112` heeft een eigen foutcode, `emergency_number_as_contact_link`. Alleen de cijfers tellen, dus ook `1 1 2` en `+112` | Beslissing 74 vraagt een eigen foutmelding, en de titel hoort bij de code | `EmergencyNumberAsContactLink` |
| 1 | Keuze | Een link is hooguit 255 tekens | Zoals `privacyUrl`; beslissing 74 noemt geen grens | `ContactLink::LONGEST_LINK` |
| 1 | Keuze | Een telefoonnummer bestaat uit cijfers, spaties, haakjes en streepjes, met een plus vooraan | Dezelfde tekens als `PhoneNumber`; alleen het aantal cijfers verschilt | `ContactLink::PHONE_NUMBER` |
| 1 | Keuze | Een lege toelichting wordt `null`, en spaties en regeleinden in een tekst worden één spatie | De app hoeft dan maar één geval te kennen. Alternatief: een lege tekst | `ContactLink` |
| 1 | Keuze | Zonder rijen geeft de API een lege lijst: `GET /admin/settings`, en `GET /config` aan een lid. Een lege lijst opslaan waar er geen rijen waren, geeft geen auditregel | `null` in `GET /config` betekent dan alleen: niet ingelogd | `ContactLinks::NONE` |
| 1 | Keuze | Een veld in een rij dat de API niet kent, telt niet mee en geeft geen fout | Zoals een onbekend veld op het hoogste niveau. Alternatief: weigeren in `ContactLink::fromRow` | `ContactLink` |
| 1 | Keuze | Een webadres mag zonder topdomein, zoals `https://localhost/`; bij `privacyUrl` weigert de invoer dat | Beslissing 74 noemt alleen `https`, een host en geen gebruikersnaam | `WebAddress` |
| 1 | Keuze | `[]` bewaart een lege lijst, `null` haalt de instelling weg. Beide lezen terug als een lege lijst; alleen na `null` staat `contactLinks` in `defaults` | Zoals `mcpRoles` | `ContactLinks`, `Settings` |
| 1 | Tekst | nl: "Dit veld klopt niet. Een naam is verplicht, met hooguit 40 tekens. Een toelichting heeft hooguit 100 tekens. Een link is een webadres met https of een telefoonnummer van minstens vijf cijfers." en: "This field is not right. A name is required, with at most 40 characters. An explanation has at most 100 characters. A link is a web address with https or a phone number of at least five digits." | Titel van `invalid_contact_link` | `translations/problems.*.yaml` |
| 1 | Tekst | nl: "De app heeft al een knop om 112 te bellen. Kies een ander nummer." en: "The app already has a button to call 112. Choose another number." | Titel van `emergency_number_as_contact_link` | `translations/problems.*.yaml` |
| 2 | Keuze | Een eigen tekst met alleen taalcodes telt als leeg: de app krijgt de standaardtekst | Het scherm voor spoed is dan nooit leeg. Alternatief: zo'n tekst weigeren bij het opslaan | `GetPublicConfigHandler::text` |
| 2 | Keuze | Een deel zonder tekst, zoals tussen twee codes onder elkaar, valt weg | De app hoeft geen lege alinea te kennen | `TextInLanguages` |
| 2 | Keuze | Spaties en tabs om een code tellen niet mee; hoofdletters, zoals `[EN]`, blijven tekst | Een spatie achteraan ziet de beheerder niet, een hoofdletter wel. Alternatief: ook hoofdletters aannemen | `TextInLanguages::CODE_LINE` |
| 2 | Keuze | `GET /admin/settings` toont bij een leeg veld de standaardtekst in de basistaal van de vereniging | Slaat de beheerder die tekst zonder code op, dan klopt de taal. Alternatief: de taal van het verzoek | `GetSettingsHandler` |
| 2 | Keuze | Vraagt een verzoek om een andere taal dan Nederlands of Engels, dan is de standaardtekst Nederlands | Zo kiest `AcceptLanguageLocale` al voor elke foutmelding; de app zelf stuurt altijd `nl` of `en` | `AcceptLanguageLocale` |
| 2 | Keuze | `language` in `GET /config` blijft de taal van de vereniging, ook als het verzoek een andere vraagt | De app heeft die nodig voor de `lang` van de contactteksten (beslissing 76) | `GetPublicConfigOutput` |
| 2 | Keuze | Alleen een tag in de vorm `v1.2.3` telt als release; een andere tag, ook `v1.2.3-rc1`, telt niet mee | `AGENTS.md` kent alleen die vorm, en Git zet `v1.2.3-rc1` boven `v1.2.3` | `GitVersion::RELEASE_TAG` |
| 2 | Keuze | Zonder Git, zonder commit of zonder `tools/` blijft `VERSION` zoals het is, en `composer install` slaagt | De release heeft geen `tools/`, maar wel een versie. Alternatief: een fout; dan mislukt de installatie van een gedownloade kopie. De release-workflow van fase 6b moet `VERSION` daarom zelf controleren | `tools/write-version.php`, `composer.json` |
| 2 | Keuze | De Opengrep-regel `command-execution` slaat één bestand over, dat `git` aanroept | Het bestand zit niet in de release en krijgt niets uit een verzoek. Alternatief: de Composer-hook roept `git` aan en geeft het antwoord aan het script; dan staat die logica in `composer.json` en in de release-workflow | `.opengrep/rules/command-execution.yaml` |
| 3 | Keuze | `PATCH /me` neemt alleen `nl` en `en`. `null`, een lege tekst, `NL` en `nl-NL` geven 422, dus een lid kan niet terug naar geen taal | De app zet de taal bij de eerste keer inloggen, en het scherm Taal kent alleen deze twee. Alternatief: `null` zet het lid terug op de taal van de vereniging | `ChangeOwnContactDetails` |
| 3 | Keuze | Dezelfde taal nog een keer opslaan geeft geen auditregel | Zoals bij toestemming en meldingen | `ChangeLanguageHandler` |
| 3 | Keuze | De auditregel bewaart de oude en de nieuwe taal; bij het wissen van het lid verdwijnen die waarden | De regel in Mijn activiteit noemt de gekozen taal | `ChangeLanguageHandler` |
| 3 | Keuze | De beheerder ziet de taal van een lid niet in `GET /admin/members` | Het plan vraagt er niet om. Alternatief: het veld ook daar tonen | `GetMemberOutput` |
| 3 | Keuze | `Language` staat in `Shared`; de instelling voor de taal van de vereniging houdt haar eigen lijst met `nl` en `en` | De instelling werkt zoals ze is. Alternatief: ook daar `Language` gebruiken, zodat een derde taal op één plek komt | `Language`, `Settings` |
| 3 | Keuze | De prompts van de MCP-server blijven in de taal van de vereniging | Ontwerp, punt 7 gaat alleen over mails. Alternatief: de taal van het lid van het token | `PlanWeekPrompt`, `MonthlyReportPrompt` |
| 3 | Keuze | `roundStartsAt` is lokale tijd met het verschil met UTC, zoals `occurredAt` | De app leest beide op dezelfde manier | `ListOwnActivityHandler` |
| 3 | Keuze | `roundStartsAt` staat ook bij de activiteit in `GET /me/export` | De export gebruikt dezelfde regels. Alternatief: het veld daar weglaten | `ExportOwnDataOutput` |
| 3 | Keuze | In `demo` heeft één loper Engels en de rest geen taal | Zo zijn mails in beide talen te bekijken, en blijft de eerste keer inloggen te proberen. Alternatief: niemand een taal | `DemoSet::READS_ENGLISH` |
| 4 | Keuze | Bij het starten haalt de app `GET /config` alleen opnieuw op als het lid een andere taal heeft dan de telefoon. Na het inloggen haalt ze het altijd opnieuw op | Bij het starten gaat de sessie al mee, dus het eerste antwoord is dan al dat van een lid. Het scheelt een verzoek bij slecht bereik. Alternatief, de letter van Ontwerp, punt 1: altijd opnieuw | `Session.restore()` |
| 4 | Keuze | De app zet `lang` op `<html>` als de teksten er zijn, en vóór `GET /config` | Komen de teksten niet, dan staat er een Nederlandse melding, en die moet `nl` blijven voor een schermlezer | `App.start()` |
| 4 | Keuze | Na uitloggen, en als de sessie stopt, staat de app weer in de taal van de telefoon | Beslissing 76: schermen zonder inloggen volgen de telefoon. Alternatief: in de taal van het vorige lid blijven | `Session.showVisitor()` |
| 4 | Keuze | De app wacht niet tot de taal bij de eerste keer inloggen is bewaard | Een trage verbinding houdt het inloggen dan niet op | `keepLanguage()` in `session.js` |
| 4 | Keuze | Ook Browser te oud volgt de taal van de telefoon, niet die van de vereniging | Beslissing 76 noemt alle schermen zonder inloggen | `unsupported.js` |
| 4 | Keuze | Op Mijn account staat de kop in de bovenbalk, in plaats van de naam van de vereniging. Op In aanbouw blijft de naam staan | Zoals in de twee afbeeldingen | `titleInBar` in `router.js` |
| 4 | Keuze | De kaart bovenaan Mijn account is geen link | De afbeelding toont geen pijl; Mijn gegevens staat er direct onder | `account.js` |
| 4 | Tekst | nl: "Versie onbekend" en: "Version unknown" | Een build zonder versie geeft `unknown`. Alternatief: dan geen regel tonen | `account.no_version` |
| 4 | Tekst | en: "Settings", "Information" en "Version {version}" | De koppen en de versie staan alleen in het Nederlands in het ontwerp | `account.*` in `en.json` |
| 4 | Tekst | en: "My details", "Display", "New integration", "App on your phone" en "Accessibility statement" | De namen van de schermen staan alleen in het Nederlands in het ontwerp | `page.*` en `link.accessibility` in `en.json` |
| 4 | Tekst | nl: "Naar Meldingen" en: "Go to Notifications", in plaats van "Naar je account" en "Go to your account" | De link in de mail over open rondes gaat naar Meldingen, en een linktekst zegt waar die heen gaat (`docs/writing.md`) | `round.buddy_needed.settings` |
| 4 | Tekst | nl: "Zet het dan uit bij Mijn account → Meldingen." en: "Then turn it off under My account → Notifications." | Beslissing 41, zonder "in de app" | `round.buddy_needed.why` |
| 4 | Tekst | nl: "Trek het token in bij Mijn account → Koppelingen." en: "Revoke the token under My account → Integrations." | Beslissing 41 | `account.token.not_you` |
| 5 | Keuze | De spoedtekst staat er zoals die is geschreven, met de knop eronder. Onder "Geen spoed, wel de politie nodig? Bel 0900-8844." staat dus de knop "Bel 0900-8844"; op de afbeelding ontbreken de woorden "Bel 0900-8844." in de tekst | Beslissing 76: een tekst van de vereniging staat er zoals die is geschreven, en bij 112 toont de afbeelding het ook zo. Alternatief: de app haalt een laatste zin met alleen een nummer weg; dan wijzigt de app een spoedtekst | `renderEmergency()` in `help.js` |
| 5 | Keuze | Mislukt `GET /config` of `GET /me`, dan toont `#/help` de knop "Bel 112" met de melding en "Opnieuw proberen", ook als de app niet weet wie is ingelogd. Zegt de API dat niemand is ingelogd, dan blijft het Hier liep iets mis | Zonder bereik weet de app niet wie is ingelogd, en juist dan is de knop nodig (Regels, punt 1). Zonder inloggen is het scherm niet te openen (beslissing 61). Alternatief: ook zonder bereik Er ging iets mis, met 112 als gewone tekst onderaan | `isDeadEnd` in `app.js` |
| 5 | Keuze | Mislukt `GET /config`, dan vraagt de app toch `GET /me`. Een lid ziet dan op elk scherm de link naar Spoed en contact | Zonder die link is de knop voor 112 alleen te bereiken met het adres. Alternatief: alleen de knop op `#/help` | `start()` in `app.js`, `Session.restore()` |
| 5 | Keuze | Een lid van wie de instellingen in de eigen taal niet laden, kan verder in de taal van de telefoon | De instellingen in die taal zijn er al. Alternatief: op elk scherm Hier liep iets mis | `Session.restore()` |
| 5 | Keuze | Achter 0900 staan vier of zeven cijfers; achter 14 een netnummer van drie of vier cijfers dat met 0 begint. Ook een harde spatie telt als spatie | Zo zijn deze nummers opgebouwd, en een tekst van een website heeft vaak harde spaties. Staat er na 14 en het netnummer nog een getal, dan blijft het tekst: het kan een huisnummer met een telefoonnummer zijn | `NUMBERS` in `phone-numbers.js` |
| 5 | Keuze | Een nummer dat vaker in dezelfde alinea staat, krijgt één knop; in een andere alinea krijgt het weer een knop | Bij een tekst in twee talen staat de knop zo onder allebei de talen. Alternatief: één knop in het hele blok | `phoneNumbersIn()` |
| 5 | Keuze | Een alinea noemt 112 alleen als die cijfers los staan; `06 112 345 67` telt niet | Anders staat de knop onder de verkeerde alinea. De knop is er altijd | `phoneNumbersIn()` |
| 5 | Keuze | Weet de app door een fout niet wie er is, dan heeft Hier liep iets mis geen vereniging, geen lid en geen link; 112 staat er als tekst. Zonder verbinding staat de link naar Spoed en contact er wel | Beslissing 86. `error-offline` staat niet in die beslissing | `isUnrecognised` in `app.js`, `dead-end.js` |
| 5 | Keuze | Een link van een rij die niet met `https://` begint, telt als telefoonnummer | De instellingen nemen alleen die twee aan (beslissing 74), en zo voert een link nooit een script uit | `renderContactLink()` in `help.js` |
| 5 | Keuze | Na een landnummer laat de app `(0)` weg: `+31 (0)99 123 45 67` wordt `tel:+31991234567`. Zo ook bij de coördinator | Besloten op 27 december 2026. Die nul geldt alleen binnen het land. In `(099) 123 45 67` blijft ze staan | `callAddress()` in `phone-numbers.js` |
| 5 | Keuze | De naam van de vereniging in de zin over de coördinator heeft geen eigen `lang` | WCAG 3.1.2 maakt een uitzondering voor namen, en de zin zelf is van de app. Alternatief: de zin in delen knippen | `questionFor()` in `help.js` |
| 5 | Tekst | nl: "Vraag over een ronde? Mail de coördinator van {vereniging}." en "Vraag over een ronde? Bel de coördinator van {vereniging}." | De zin van de afbeelding, met de woorden uit beslissing 75 voor één knop | `help.question_mail`, `help.question_call` |
| 5 | Tekst | en: "Emergency or danger", "Contact and reporting", "Coordinator", "Call", "Email" en "Call {number}" | De koppen en knoppen staan alleen in het Nederlands in het ontwerp; "Call 112" staat in beslissing 66 | `help.*` in `en.json` |
| 5 | Tekst | en: "Question about a round? Call or email the coordinator of {association}.", met "Call" of "Email" bij één knop, en "Not for emergencies. In an emergency, call 112." | Vertaling van de afbeelding | `help.*` in `en.json` |
| 6 | Keuze | Wachtwoord instellen staat op `#/welcome`, zonder geheim. Dat adres komt in de plaats van dat van de uitnodiging, en na herladen staat het scherm er nog | Een telefoon die de app sluit terwijl de loper een wachtwoord bedenkt, opent zo hetzelfde scherm. Alternatief: het scherm alleen in het geheugen houden; dan geeft herladen Start | `router.js`, `AFTER_LOGIN` in `welcome.js` |
| 6 | Keuze | Een gebruikte, verlopen of vervangen uitnodiging leidt naar Inloggen, met de tekst van de API in het grijze blok van Opnieuw inloggen | De API geeft voor alle drie dezelfde fout, en op Inloggen vraagt de loper meteen een code. Alternatief: de melding op Welkom, met een link naar Inloggen | `refuseInvitation()` in `session.js` |
| 6 | Keuze | Mislukt het verzoek door iets anders, dan blijft Welkom staan met de melding boven de knop, en blijft het geheim in het adres | De uitnodiging is dan nog niet gebruikt, en nog een keer tikken werkt | `showFailure()` in `welcome.js` |
| 6 | Keuze | Wie al is ingelogd, ziet Welkom ook, zonder tabbalk. De knop logt het lid van de uitnodiging in; werkt die niet meer, dan volgt Start | Een telefoon kan van twee mensen zijn. Alternatief: meteen naar Start | `renderScreen()` in `app.js` |
| 6 | Keuze | Op Welkom en Wachtwoord instellen staat geen link naar de privacyverklaring | Beslissing 34 noemt alleen Inloggen en Mijn account, en de afbeeldingen hebben hem niet. Op Code invullen staat hij wel als het adres is ingevuld, terwijl die afbeelding hem ook niet heeft; dat is niet gewijzigd | `isInvitation` in `app.js` |
| 6 | Keuze | "Je bent ingelogd." is de kop van niveau 1 en "Wil je een wachtwoord?" die van niveau 2; de titel van het tabblad is "Wil je een wachtwoord?" | Een schermlezer begint zo bij het nieuws. Alternatief: andersom; dan slaat de focus het groene vak over | `set-password.js` |
| 6 | Keuze | De app controleert zelf op 15 tekens, vóór het versturen. Een leeg veld krijgt dezelfde melding | Zoals `docs/plans/phase-2-guessable-passwords.md`, open vraag 2 | `SHORTEST_PASSWORD` in `password-field.js` |
| 6 | Keuze | Meer dan een kwartier na het inloggen vraagt Wachtwoord instellen een code in hetzelfde formulier; het wachtwoord blijft staan | Besloten op 27 december 2026, zodat de loper niet naar Mijn gegevens hoeft. Het werkt zoals daar | `PasswordSaving` |
| 6 | Keuze | Na het opslaan volgt Start met de melding "Je wachtwoord is opgeslagen.", en de terugknop slaat Wachtwoord instellen over | Net als de bevestiging op Mijn gegevens (`confirm-identity.md`) | `leavePage()` in `app.js` |
| 6 | Keuze | Een fout bij een veld heeft overal een pictogram en het rood `#B42318`, ook op Inloggen | Zo staat het op `set-password-error` en in de README onder Kleuren. Alternatief: alleen op Wachtwoord instellen | `fieldError()` in `message.js`, `.field-error` in `app.css` |
| 6 | Keuze | Het veld voor een wachtwoord is één component, ook voor Inloggen | Fase 7 heeft hetzelfde veld nodig | `password-field.js` |
| 6 | Keuze | Na uitloggen, en als de sessie stopt, gebruikt de app de instellingen die ze al had in de taal van de telefoon, zonder de velden die alleen een lid krijgt | Uitloggen vraagt zo geen extra verzoek en werkt zonder bereik. Alternatief: `GET /config` opnieuw ophalen; dan heeft Welkom zonder bereik geen tekst in de goede taal | `showVisitorSettings()` in `app.js` |
| 6 | Tekst | nl: "Je hebt het te vaak geprobeerd. Wacht tot {tijd} en probeer het opnieuw." en: "You tried too often. Wait until {time} and try again." | Bij te veel pogingen met een uitnodiging (429) | `welcome.too_many_tries` |
| 6 | Tekst | nl: "Kies een wachtwoord van minstens 15 tekens." en: "Choose a password of at least 15 characters." | `confirm-identity.md` vraagt een fout die de lengte noemt | `password.too_short` |
| 6 | Tekst | nl: "Je wachtwoord is opgeslagen." en: "Your password is saved." | De melding op Start | `password.saved` |
| 6 | Tekst | en: "This invitation works once, for two days. After that you log in with a code by email, or with a password if you set one." en "Tip: you can put this app on the home screen of your phone. After you log in, you can read how under My account." | Vertaling van de afbeelding | `welcome.*` in `en.json` |
| 6 | Tekst | en: "You are logged in.", "Do you want a password?", "You do not have to. Without a password you log in with a code by email. With a password it is quicker.", "New password", "Save password", "Not now, go to the app" en "You can also set one later under My account → My details." | Vertaling van de afbeelding | `password.*` in `en.json` |
| 6 | Tekst | en: "At least 15 characters. Choose four separate words that do not belong together. No well-known phrase, not your name and not your email address." | Vertaling van de hulptekst in `confirm-identity.md`; fase 7 gebruikt dezelfde | `password.hint` in `en.json` |
| 7 | Keuze | Wachtwoord instellen en Mijn gegevens downloaden hebben een eigen adres: `#/account/details/password` en `#/account/details/download` | De terugknop van Android, de focus en de titel werken zo vanzelf, en na herladen staat het scherm er nog. Alternatief: toestanden van Mijn gegevens op één adres | `ROUTES` in `router.js` |
| 7 | Keuze | Alleen de tik op "Wachtwoord instellen" verstuurt een code. Wie het adres op een andere manier opent, ziet "Stuur een nieuwe code" en tikt zelf | Een adres krijgt drie codes per uur, en een link op een andere site kan ze anders opmaken. Alternatief: altijd een code bij het openen | `askForCode()` in `confirmation.js` |
| 7 | Keuze | Elke tik verstuurt een nieuwe code, ook binnen een minuut na "Annuleren" | `confirm-identity.md` zegt dat de code met de tik gaat. Alternatief: een code van minder dan een minuut oud opnieuw gebruiken; dat spaart een van de drie codes per uur | `prepare()` in `confirmation.js` |
| 7 | Keuze | De app bewaart het verzoek om deze code op dezelfde plek als dat voor het inloggen, hooguit een uur | Een telefoon kan de app sluiten terwijl de loper de mail leest. Het is ook hetzelfde verzoek aan de API. Alternatief: alleen in het geheugen; dan werkt de code na herladen niet meer | `keepCodeRequest()` in `session.js` |
| 7 | Keuze | De app controleert eerst de code en daarna de lengte van het wachtwoord | Zo staat het in `confirm-identity.md`: een goede code telt ook bij een te kort wachtwoord. Alternatief: de lengte eerst, zonder verzoek | `save()` in `new-password.js` |
| 7 | Keuze | Is het kwartier voorbij bij het opslaan, dan verstuurt de app zelf een code en zegt waarom. De focus gaat naar het veld voor de code | `confirm-identity.md` zegt alleen dat er om een nieuwe code wordt gevraagd | `require()` in `confirmation.js` |
| 7 | Keuze | Werkt een code niet meer, dan kan de loper meteen een nieuwe vragen, zonder de minuut te wachten | Zoals op Code invullen | `end()` in `confirmation.js` |
| 7 | Keuze | Mislukt opslaan of versturen, dan staat de melding vast onder de bovenbalk en niet in het formulier | Mijn gegevens is langer dan het scherm. Alternatief: boven het formulier, zoals bij Inloggen | `problem` in `details.js`, `new-password.js` en `confirmation.js` |
| 7 | Keuze | "Zo zien andere lopers jou" volgt wat er in het formulier staat, ook voor het opslaan | De loper ziet zo wat een keuze doet. Alternatief: alleen wat bewaard is | `readForm()` in `details.js` |
| 7 | Keuze | Opslaan stuurt alleen de velden die zijn gewijzigd | Een wijziging op een ander toestel blijft zo staan. Alternatief: altijd alle velden | `changes` in `details.js` |
| 7 | Keuze | Een lid met meer rollen ziet ze achter elkaar, met een komma. Zonder rol staat er "Geen" | De afbeelding toont alleen "Loper" | `renderKeptByAdmin()` in `details.js` |
| 7 | Keuze | Bij de tik vraagt de app eerst `GET /me`, om te weten of er een code nodig is. Mislukt dat, dan volgt Hier liep iets mis en gaat er geen code uit | Wat de app weet, dateert van het begin van het bezoek. Alternatief: daarop vertrouwen; dan krijgt wie net inlogde soms toch een mail | `prepare()` in `confirmation.js` |
| 7 | Keuze | Het formulier heeft een verborgen veld met het e-mailadres | Een wachtwoordbeheerder weet zo bij welk account het nieuwe wachtwoord hoort, zoals op Wachtwoord instellen na de uitnodiging | `renderFields()` in `new-password.js` |
| 7 | Keuze | De browser mag bij Adres de straat met het huisnummer voorstellen (`address-line1`) | Het veld heeft één regel. Alternatief: `street-address`, dat voor meer regels is | `render()` in `details.js` |
| 7 | Keuze | De app haalt het bestand zelf op en geeft het aan de browser | Zo kan ze zeggen dat er geen internet is of dat de sessie voorbij is. Alternatief: een gewone link naar `GET /me/export`; die toont dan een foutmelding als bestand of als pagina. Niet geprobeerd op een iPhone met de app op het beginscherm; werkt het daar niet, dan is de link de uitweg | `save()` in `download.js` |
| 7 | Keuze | Na het downloaden volgt geen melding | De browser laat het bestand zelf zien. Lukt het niet, dan zegt de app dat | `download.js` |
| 7 | Keuze | De bestandsnaam is `buurtpreventie-gegevens-2026-12-25-2047.json`, met de Nederlandse tijd | Datum en tijd van `exportedAt`, zonder tekens die Windows weigert | `ExportOwnDataController::fileNameOf()` |
| 7 | Keuze | De knop "Stuur een nieuwe code" heeft tijdens het aftellen dezelfde rand als ervoor, ook op Code invullen | Zo staat het op `confirm-identity` en `login-code` | `.button-outline:disabled` in `app.css` |
| 7 | Tekst | nl: "Je gegevens zijn opgeslagen." en: "Your details are saved." | De melding na het opslaan | `details.saved` |
| 7 | Tekst | nl: "Adres: {adres}", "Nee" en "Geen" en: "Address: {address}", "No" en "None" | Toestanden die niet op de afbeelding staan | `details.preview_address`, `details.no`, `role.none` |
| 7 | Tekst | nl: "Coördinator", "Analist" en "Beheerder" en: "Walker", "Coordinator", "Analyst" en "Admin" | De rollen uit `docs/glossary.md`; de afbeelding toont alleen "Loper" | `role.*` |
| 7 | Tekst | nl: "Even geduld." en: "One moment." | Zolang de app nagaat of er een code nodig is | `confirm.loading` |
| 7 | Tekst | nl: "Je hebt te vaak een code gevraagd. Vanaf {tijd} kun je een nieuwe code vragen." en: "You asked for a code too often. You can ask for a new one from {time}." | Bij drie codes in een uur (429) | `confirm.too_many_requests` |
| 7 | Tekst | nl: "Het is te lang geleden dat je inlogde. Vul eerst de code in die je per mail krijgt." en: "You logged in too long ago. First enter the code you get by email." | Bij `reauthentication_required` | `confirm.too_late` |
| 7 | Tekst | en: "You will get an email at {email} with a six-digit code. That way we know for sure that it is you.", "This code is not correct. Tries left: {count}." en "This code no longer works. Ask for a new code." | Vertaling van `confirm-identity.md` en de afbeelding | `confirm.*` in `en.json` |
| 7 | Tekst | en: "Name", "Role", "Certificate", "Yes", "Is something not right? The admin can change this.", "Phone number", "Address", "Other walkers may see my phone number and address", "They only see what you filled in. You can always turn this off.", "This is how other walkers see you", "Phone: {phone}", "The coordinator sees your full name. The admin sees all your details." en "Save" | Vertaling van de afbeelding | `details.*` in `en.json` |
| 7 | Tekst | en: "Set a password", "Download my details" en "Cancel" | De namen van de schermen en de knop staan alleen in het Nederlands in het ontwerp | `page.*`, `download.submit` en `action.cancel` in `en.json` |
| 7 | Tekst | en: "You get one file with everything the app keeps about you.", "What is in it", "Your name, email address, phone number and address", "Your rounds and sign-ups", "The results and comments you posted", "Your recent activity", "Your integrations and your last login" en "You get a JSON file. Open it on a computer with a program for text, such as Notepad." | Vertaling van de afbeelding | `download.*` in `en.json` |
| 8 | Keuze | Bevestigen, het formulier en de gemaakte koppeling zijn drie stappen op één adres, `#/account/integrations/new`. Alleen bij het bevestigen staat er "Annuleren" en geen tabbalk | De tabel onder Ontwerp geeft de drie schermen één adres. `confirmsFirst` in de rij in `router.js` volgt of het lid net heeft bevestigd. Alternatief: een eigen adres voor het bevestigen | `confirmsFirst` in `router.js`, `isModal` in `app.js` |
| 8 | Keuze | Een koppeling werkt tot het begin van de gekozen dag, in Nederlandse tijd | "Werkt tot 14 februari" klopt zo precies, ook in de mail, en de laatste dag die het veld aanbiedt valt binnen de 365 dagen van de API. Uitzondering: op een server in UTC weigert de API die laatste dag op enkele dagen per jaar rond een klokwissel, tussen 0:00 en 1:00 uur; de melding staat dan bij het veld. Alternatief: tot het einde van die dag; dan weigert de API de laatste dag altijd | `startOf()` in `dates.js` |
| 8 | Keuze | Het veld voor de datum biedt morgen tot en met 365 dagen vooruit aan. Een latere datum die de loper typt, gaat naar de API, en haar melding staat bij het veld | De grens staat zo op één plek, in de API. De melding zegt "token", zoals de mail | `renderForm()` in `new-integration.js` |
| 8 | Keuze | De app controleert zelf of er een naam en een datum is | Zoals bij Inloggen: een eigen zin, zonder verzoek | `missingFields()` in `new-integration.js` |
| 8 | Keuze | Is het kwartier voorbij bij "Koppeling maken", dan vraagt de app een code en komt het formulier daarna ingevuld terug. De loper tikt nog een keer op "Koppeling maken" | Beslissing 68: wat de loper invulde, blijft staan. Alternatief: de koppeling na de code meteen maken; dat scheelt een tik | `requireCode()` in `new-integration.js` |
| 8 | Keuze | De code van een koppeling staat alleen in het geheugen van de pagina, en de pagina begint leeg als de browser haar verlaat (`pagehide`) | Een browser kan een pagina bewaren en na de terugknop tonen zoals ze was. Naar een andere app gaan om te plakken telt niet mee | `startAnew()` in `new-integration.js` |
| 8 | Keuze | "Klaar" is een gewone link. De terugknop daarna geeft een leeg formulier | De eenvoudigste vorm; er wordt niets twee keer gemaakt. Alternatief: het formulier uit de geschiedenis halen, zoals bij Wachtwoord instellen | `renderCreated()` in `new-integration.js` |
| 8 | Keuze | Lukt kopiëren niet, dan selecteert de app de code en zegt ze dat | Een browser kan kopiëren weigeren, en de code is maar één keer te zien | `copy()` in `new-integration.js` |
| 8 | Keuze | Een verlopen koppeling staat in een eigen blok, "Verlopen", met de dag waarop die stopte en ook met "Intrekken" | De API houdt haar in de lijst, zodat het lid ziet waarom een programma stopte. Alternatief: niet tonen | `renderIntegrations()` in `integrations.js` |
| 8 | Keuze | Na het intrekken haalt de app de lijst opnieuw op en gaat de focus naar de kop | De knop is dan weg; zoals bij Start | `loadAfterChange()` in `integrations.js` |
| 8 | Keuze | Heeft de beheerder tokens uitgezet, dan zegt Koppelingen dat en is er geen knop voor een nieuwe. `GET /me/tokens` geeft daarvoor `apiAccess`; de export van een lid heeft het veld daardoor ook | Besloten op 27 december 2026: de loper hoort het dan niet pas na het formulier. Intrekken blijft werken | `ListApiTokensOutput`, `integrations.js` |
| 8 | Tekst | nl: "De beheerder heeft koppelingen uitgezet. Ze werken nu niet, en je kunt geen nieuwe maken." en: "The admin switched integrations off. They do not work now, and you cannot create a new one." | Op Koppelingen, en na "Koppeling maken" als het net is uitgezet | `integrations.switched_off` |
| 8 | Keuze | Een koppeling die een beheerder via de API maakte met het recht om te beheren, toont "Lezen, wijzigen en beheren" | Het formulier biedt dat recht niet aan (beslissing 55), maar de lijst moet kloppen | `describeScopes()` in `scopes.js` |
| 8 | Keuze | De rondjes bij "Wat mag de koppeling?" tekent de app zelf | Zo is de hele kaart te tikken en volgt de kleur de vereniging, ook in Safari 15.0. Op de donkere afbeelding is het lege rondje grijs gevuld, omdat Chrome het daar tekent; in de app is het leeg. Fase 9 kan ze gebruiken | `.option` in `app.css` |
| 8 | Keuze | Wat op 390 px nog afwijkt van de afbeeldingen: "Bevestigen" staat ongeveer 4 px lager, en op de pagina van de gemaakte koppeling staan de code en "Kopiëren" 1 tot 2 px lager | De knoppen en meldingen delen hun maten met de andere schermen. Het lettertype is op de afbeeldingen anders; regels breken daardoor soms op een andere plek af | `.screen-integration` in `app.css` |
| 8 | Keuze | "Intrekken" opent eerst een scherm met de vraag "Koppeling intrekken?", op `#/account/integrations/<id>/revoke` | Besloten op 27 december 2026: intrekken is niet terug te draaien. Het scherm heeft nog geen goedgekeurde afbeelding, zie Schermen terug naar concept | `revoke-integration.js` |
| 8 | Tekst | nl: "Koppeling intrekken?", "De koppeling {naam} werkt daarna niet meer. Je kunt dit niet terugdraaien." en "Deze koppeling is er niet meer." en: "Revoke integration?", "The integration {name} will stop working. You cannot undo this." en "This integration no longer exists." | De vraag, en wat er staat als een ander apparaat de koppeling al introk | `page.revoke_integration`, `integrations.revoke_consequence`, `integrations.gone` |
| 8 | Tekst | nl: "Even geduld, je koppelingen komen eraan." en "Je hebt geen koppelingen." en: "One moment, your integrations are on their way." en "You have no integrations." | Toestanden die niet op de afbeelding staan | `integrations.loading`, `integrations.none` |
| 8 | Tekst | nl: "Verlopen", "verlopen op {datum}", "laatst gebruikt vandaag", "laatst gebruikt op {datum}" en "nog niet gebruikt" en: "Expired", "expired on {date}", "last used today", "last used on {date}" en "not used yet" | De afbeelding toont alleen "verloopt" en "laatst gebruikt gisteren" | `integrations.*` |
| 8 | Tekst | nl: "Alleen wijzigen", "Alleen beheren", "Lezen en beheren", "Wijzigen en beheren" en "Lezen, wijzigen en beheren" en: "Change only", "Manage only", "Read and manage", "Change and manage" en "Read, change and manage" | Een koppeling die via de API is gemaakt, kan andere rechten hebben dan de twee op de afbeelding | `scope.*`, `describeScopes()` in `scopes.js` |
| 8 | Tekst | nl: "De koppeling {naam} is ingetrokken." en "De koppeling {naam} werkt nog." en: "The integration {name} is revoked." en "The integration {name} still works." | De melding na het intrekken, en wat er nog geldt als het mislukt | `integrations.revoked`, `integrations.not_revoked` |
| 8 | Tekst | nl: "Vul een naam in." en "Kies een datum." en: "Enter a name." en "Choose a date." | Bij een leeg veld | `integration.name_missing`, `integration.until_missing` |
| 8 | Tekst | nl: "De code is gekopieerd." en "Kopiëren lukt niet. De code is nu geselecteerd. Kopieer die zelf." en: "The code is copied." en "Copying does not work. The code is selected now. Copy it yourself." | Na een tik op "Kopiëren" | `integration.copied`, `integration.not_copied` |
| 8 | Tekst | en: "Create a new integration", in plaats van "New integration" | De kop op de afbeelding is "Nieuwe koppeling maken" | `page.new_integration` in `en.json` |
| 8 | Tekst | en: "An integration gives another program, such as an AI app, access to all rounds. You choose: read only, or change too.", "Every integration has a secret code. Give it to nobody.", "Active", "expires {date}", "last used yesterday", "Revoke" en "You confirm with a code by email first. An integration works for a year at most." | Vertaling van de afbeelding | `integrations.*` in `en.json` |
| 8 | Tekst | en: "Confirm", "Name", "For example: Claude", "What may the integration do?", "Read only", "Read and change", "Works until", "A year ahead at most." en "Create integration" | Vertaling van de afbeelding | `integration.*` en `scope.*` in `en.json` |
| 8 | Tekst | en: "works until {date}", "The integration is created.", "You will get an email about it too.", "You see this code only once. Paste it into your AI app or program now. Lost it? Revoke the integration and create a new one.", "Code for the integration", "Copy", "Share the code with nobody. Whoever has it can use your integration." en "Done" | Vertaling van de afbeelding | `integration.*` in `en.json` |
| 9 | Keuze | `appearance.js` zet `data-scheme` en `data-text-size` op `<html>`; in `app.css` staan de donkere kleuren daardoor twee keer, en een test houdt ze gelijk | Zonder nesten en zonder `light-dark()` (Safari 15.0) kan het niet in één keer. Alternatief: het script kiest altijd licht of donker; dan is er zonder script geen donker | `app.css`, `FrontendSourceTest` |
| 9 | Keuze | Groot is 21 px en Extra groot 24 px, dus 7/6 en 4/3 | De maten uit de README; beslissing 72 zegt "ongeveer" 115% en 135% | `--text-scale` in `app.css` |
| 9 | Keuze | De app leest de tekstgrootte van een iPhone met `font: -apple-system-body` en zet die maal 18/17 als basismaat, alleen op iOS | iOS geeft 17 px waar het ontwerp 18 px heeft. Safari op een Mac kent het lettertype ook, maar dan veel kleiner. Alternatief: het lettertype direct op `<html>`; dan is alles 6% kleiner dan het ontwerp en werkt Groot niet. Niet geprobeerd op een echte iPhone | `followPhone()` in `appearance.js` |
| 9 | Keuze | Een rij in een lijst mag afbreken: bij grote tekst staat de tekst onder het eerste pictogram | Met Extra groot en tekst op 200% liep Mijn account in WebKit 7 px zijwaarts | `.row` in `app.css` |
| 9 | Keuze | Na een keuze op Taal blijft de focus bij de keuze en gaat hij niet naar de kop | Wie met het toetsenbord kiest, staat anders opeens bovenaan. Dit geldt voor elke titel die alleen door de taal verandert | `Screen.updated()` |
| 9 | Keuze | De app haalt eerst de teksten en `GET /config`, bewaart dan de taal en wisselt pas daarna. Lukt iets niet, dan blijft alles zoals het was | Scherm en mail lopen zo niet uiteen. Kiest de loper intussen opnieuw, dan telt de laatste keuze | `Session.chooseLanguage()`, `switchTo()` in `language.js` |
| 9 | Keuze | "Opslaan" op Meldingen stuurt alleen een gewijzigd vinkje, en toont "Je gegevens zijn opgeslagen." | Zoals op Mijn gegevens; een eigen zin staat in geen scherm | `notifications.js` |
| 9 | Tekst | en: "Messages come by email to {email}.", "You always get these", "A reminder before your round.", "A message when your buddy drops out.", "A code when you ask for one to log in.", "A message when a round of yours is off." en "A message about your integrations, for example when there is a new one." | Vertaling van de afbeelding | `notifications.*` in `en.json` |
| 9 | Tekst | en: "Your choice works at once.", "Light or dark", "Like my phone", "Now: light", "Now: dark", "Light", "Dark", "Text size", "Large", "Extra large", "Example" en "Your next round is Thursday 19 November at 20:00, with Daan." | Vertaling van de afbeelding | `display.*` in `en.json` |
| 9 | Keuze | Het scherm Taal krijgt een functie, `choose`, in plaats van een event te sturen | Het moet weten of de keuze is gelukt, om anders het rondje terug te zetten. Alternatief: een event met een functie voor de fout | `renderScreen()` in `app.js`, `language.js` |
| 9 | Keuze | Mislukt een keuze op Taal of "Opslaan" op Meldingen, dan staat de melding onder de bovenbalk. Op Taal gaat het rondje terug, op Meldingen blijft het vinkje zoals gezet | Taal heeft geen knop, en het rondje moet kloppen met het scherm. Op Meldingen kan de loper nog een keer op "Opslaan" tikken. "Opslaan" zonder wijziging meldt ook dat het is opgeslagen | `language.js`, `notifications.js` |
| 9 | Keuze | Weigert de browser opslag, dan geldt de keuze op Weergave tot de pagina sluit, zonder melding | Zoals bij het verzoek om een code | `appearance.js` |
| 9 | Keuze | `expectReflow()`, van alle uiterlijktests, verdubbelt de maat die op het scherm staat in plaats van 225% te zetten | 225% haalde de keuze van Weergave weg, zodat Extra groot met 200% niet werd getest. Zonder keuze is de maat gelijk, 36 px | `tests/browser/support/test.js` |
| 9 | Keuze | Wat op 390 px nog afwijkt van de afbeeldingen: het vinkje op Meldingen heeft een rand van 2 px, lege rondjes en vinkjes zijn in donker niet grijs gevuld, en op Meldingen begint de lijst ongeveer 3 px lager | Het vinkje en de rondjes zijn die van Mijn gegevens en Nieuwe koppeling. Het lettertype van de afbeeldingen breekt regels soms anders af | `.check-box`, `.option`, `.screen-settings` in `app.css` |
| 10 | Keuze | Een actie zonder regel, ook een bekende actie met een wijziging die de app niet kent, leest "Iets gewijzigd". `ActivityLinesTest` zoekt de acties in `src/`; die via een variabele komen, staan in de test | Zo toont een oudere app nooit een code. Alternatief: een vaste lijst in de test; die loopt achter zonder dat iets faalt | `js/activity.js`, `ActivityLinesTest` |
| 10 | Keuze | Onder een regel staat "Vandaag, 09:12" of "12 november, 18:02", en bij een ander jaar ook het jaar. "Gisteren" komt niet voor. De datum van de ronde in de regel zelf heeft nooit een jaar | De afbeelding toont alleen vandaag en een datum; regels blijven twee jaar, dus zonder jaar zijn twee dagen niet te onderscheiden | `formatPast()` in `dates.js` |
| 10 | Keuze | "Meer laden" zet de focus op de eerste nieuwe regel | Een schermlezer leest daar verder, en op de laatste pagina verdwijnt de knop. Alternatief: de focus op de knop laten | `loadMore()` in `activity.js` |
| 10 | Keuze | Bij terugkeer in de app haalt het scherm de lijst opnieuw op, behalve na "Meer laden" | Een nieuwe keer ophalen haalt de extra regels weg. Alternatief: alle geladen paginas opnieuw ophalen | `screens/activity.js` |
| 10 | Keuze | App op de telefoon kiest Android als de browser dat zegt, en anders iPhone, ook op een computer | De afbeelding toont de iPhone gekozen. Alternatief: niets kiezen | `screens/install-app.js` |
| 10 | Keuze | De keuze tussen iPhone en Android is een keuzerondje in de vorm van twee vakken naast elkaar | Zoals de afbeelding, en met het toetsenbord en een schermlezer een gewone keuze. In donker heeft het gekozen vak een eigen kleur, `--raised` | `.segments` in `app.css` |
| 10 | Keuze | In de geïnstalleerde app blijft de inleiding staan; de keuze, de stappen en de zin eronder vervallen | Het ontwerp vervangt "de keuze en de stappen"; de zin eronder hoort bij de stappen | `screens/install-app.js` |
| 10 | Keuze | De stappen voor Android hebben geen pictogram; "Toevoegen aan startscherm", "App installeren" en "Installeren" zijn vet | Op de afbeelding staat alleen de iPhone, met zijn knoppen vet. "Tik op Delen" is daar niet vet en blijft zo | `install.android_*` in `i18n/` |
| 10 | Keuze | Mijn activiteit zegt "Inloggen wordt 90 dagen bewaard, de rest twee jaar"; het opruimen zelf komt in fase 6b | Besloten op 27 december 2026: de zin blijft. Fase 6b in `plan.md` moet het opruimen klaar hebben vóór de eerste release met echte leden, en bewijst dat met een test | `activity.intro` in `i18n/` |
| 10 | Tekst | nl: "Afgemeld voor een ronde", "Loper afgemeld voor een ronde", "Loper automatisch afgemeld voor een ronde", "Een ronde gepland", "Een ronde gewijzigd", "Gemeld dat een ronde niet doorging", "Opmerking geplaatst bij een ronde", "Opmerking verwijderd bij een ronde", "Resultaat gemeld van een ronde" en "Resultaat verwijderd van een ronde" en: "Signed up for a round", "Withdrawn from a round", "Walker removed from a round", "Walker automatically withdrawn from a round", "A round planned", "A round changed", "Reported that a round did not take place", "Comment added to a round", "Comment deleted from a round", "Result reported of a round" en "Result deleted of a round" | Bij een verwijderde ronde; `my-activity.md` geeft alleen "Aangemeld voor een ronde" | `activity.*_some` |
| 10 | Tekst | nl: "Even geduld, je activiteit komt eraan." en "Er staat nog niets in je activiteit." en: "One moment, your activity is on its way." en "There is nothing in your activity yet." | Toestanden die niet op de afbeelding staan | `activity.loading`, `activity.none` |
| 10 | Tekst | en: "What you did in the app lately. Logins are kept for 90 days, the rest for two years.", "Today, {time}" en "Load more" | Vertaling van de afbeelding | `activity.*` in `en.json` |
| 10 | Tekst | nl: "Welke telefoon heb je?" en: "Which phone do you have?" | De naam van de keuze voor een schermlezer; niet in beeld | `install.which` |
| 10 | Tekst | en: "Put this app on the home screen of your phone. Then you open it with one tap, like any other app. You do not have to download anything.", "iPhone, with Safari", "Open this website in Safari.", "Tap Share at the bottom.", "Choose Add to Home Screen. Do you not see it? Then scroll down.", "Tap Add at the top right.", "On an iPhone you log in once more in the app. After that you stay logged in.", "Android, with Chrome", "Open this website in Chrome.", "Tap the menu at the top right.", "Choose Add to Home screen or Install app.", "Tap Install.", "Do you not see the choice? Then update Chrome in the Play Store." en "You are already using the app." | Vertaling van de README en de afbeelding. De namen van de knoppen van iOS en Chrome zijn niet op een telefoon nagekeken | `install.*` in `en.json` |
| 11 | Keuze | De test voor Klaar als, punt 2, kijkt per route welk scherm er staat, niet welke kop | In aanbouw toont dezelfde kop als het scherm, dus een test op de kop slaagt ook zonder scherm. Alternatief: kijken of de tekst van In aanbouw ontbreekt; dat slaagt ook voordat er iets staat | `BUILT` in `router.spec.js` |
| 11 | Keuze | Voor de vier hoofdtaken blijven de bestaande toetsenbordtests; er is alleen een test bij voor de weg van Start naar Mijn gegevens, Koppelingen en Taal | Elke taak is al met het toetsenbord gedaan, vanaf haar eigen pagina. Alternatief: elke test bij Start laten beginnen; dan herhalen drie tests dezelfde weg met de echte API | `account.spec.js` |
| 11 | Keuze | `plan.md` noemt deel 2 "gebouwd, op `feature/phase-5-account`" en vinkt het af | De pull request is niet gemergd. Alternatief: "klaar, in `develop`" alvast in deze pull request schrijven | `docs/plans/plan.md` |
| Review | Keuze | `GET /config` en `GET /me` krijgen bij het starten en bij het inloggen tien seconden; daarna telt het als geen internet | Zonder grens blijft Spoed en contact leeg zolang een verzoek hangt, dus zonder knop voor 112. Dat is per verzoek, en het zijn er twee, of drie als het lid een andere taal heeft dan de telefoon. Keerzijde: met heel traag internet ziet een lid een foutscherm waar de app anders alsnog laadde. Alternatief: langer, dan duurt het ook langer tot de knop voor 112 er staat | `ANSWER_WITHIN` in `api.js` |
| Review | Keuze | Wie zonder inloggen een link opent naar een pagina die de app niet kent, komt na het inloggen op Start. Wie al is ingelogd, ziet Pagina niet gevonden | Een beschadigde link uit een uitnodiging bevat het geheim, en dat hoort niet in de opslag van de telefoon. Alternatief: het adres tonen als Pagina niet gevonden, zonder het te bewaren | `returnPath()` in `session.js` |
| Review | Keuze | Een tik met Ctrl, Cmd of Shift op "Wachtwoord instellen" of "Nieuwe koppeling maken" verstuurt geen code | De pagina opent dan in een ander tabblad, dat van de tik niets weet. Daar staat hoe je een code krijgt | `askForCode()` in `confirmation.js` |
| Review | Tekst | nl: "Tik op "Stuur een nieuwe code". Je krijgt dan een mail op {email} met een code van 6 cijfers. Zo weten we zeker dat jij het bent." en: "Tap "Send a new code". You will then get an email at {email} with a six-digit code. That way we know for sure that it is you." | Staat er als er geen code onderweg is; de goedgekeurde tekst belooft dan een mail die niet komt | `confirm.not_sent` |
| Review | Tekst | nl: "Tik op "Opnieuw proberen". Lukt het dan nog niet? Kom later terug." en: "Tap "Try again". Does it still not work? Come back later." | Besloten op 27 december 2026: een tekst die een knop letterlijk noemt, zet de naam tussen aanhalingstekens (`docs/writing.md`) | `error.advice` |
| Review | Keuze | De CI-job `browser` is gesplitst in negen: Chromium, WebKit en Firefox, elk in drie delen | Besloten op 27 december 2026: in één job duurden ze ruim een half uur, in zes jobs hooguit 9 minuten, waarvan ruim 80% testtijd. Branch protection kijkt alleen naar "CI passed" | `ci.yml`, `BrowserJobMatrixTest` |
| Review | Keuze | `GET /config` geeft `loggedIn`, en de app vraagt `GET /me` niet als dat `false` is. Mislukt `GET /config`, dan vraagt ze `GET /me` toch | Besloten op 27 december 2026: elke browser zet de 401 van `GET /me` als fout in de console. Alternatief: het afleiden uit `contactLinks`, dat voor een bezoeker `null` is; dan hangt de app aan een toevallig kenmerk | `GetPublicConfigHandler`, `start()` in `app.js` |
| Review | Keuze | CI stopt het ophalen van de systeempakketten van WebKit na 3 minuten en probeert het hooguit drie keer | Besloten op 27 december 2026: het duurt 23 tot 53 seconden, of het hangt ruim 10 minuten. Alternatief: het image van Playwright, als dit niet genoeg is | `ci.yml`, `WebKitPackagesTest` |
| Review | Keuze | `installation.md` en `operations.md` zeggen wat de host op nginx instelt voor `/app/`: de headers en de compressie van `frontend/.htaccess` | Besloten op 27 december 2026: nginx leest `.htaccess` niet, en zonder de headers mist de app haar Content-Security-Policy zonder dat iemand het ziet. De overige installatiestappen horen bij de uitrol. Alternatief: ook dit pas dan | `NginxConfigurationTest` |
