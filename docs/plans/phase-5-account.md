# Fase 5, deel 2: welkom en account

Status: op 26 december 2026 afgesplitst van `docs/plans/phase-5.md`, dat op 18 november 2026 goedgekeurd is. Nog niet
begonnen; deel 1 zit in `develop`.

Bron: `docs/plans/phase-5.md`. De feiten (vastgesteld 1 tot en met 29), de beslissingen (1 tot en met 76) en de
afspraken staan daar en gelden ook hier; een beslissing zonder bestandsnaam hieronder staat daar. De taken houden hun
nummer.

## Doel en klaar-criterium

Een nieuw lid komt met de uitnodiging binnen, en een loper beheert de eigen gegevens, meldingen, weergave en
koppelingen en vindt Spoed en contact.

Klaar als:

- elk scherm hieronder goedgekeurd en gebouwd is;
- geen link naar `#/account`, een onderdeel daarvan, `#/help` of `#/welcome/<geheim>` nog op In aanbouw uitkomt;
  alleen de Handleiding voor lopers doet dat (beslissing 34);
- axe-core op elk scherm en elke toestand van dit deel geen overtreding vindt en de hoofdtaken met alleen het
  toetsenbord lukken, in de job "Browser" (beslissing 29);
- `symfony composer check` groen is en de pull request naar `develop` groen en gemergd is.

## Schermen

Status en hoogte per scherm: `docs/design/walker/mobile/README.md`.

| Groep daar | Schermen | Ontwerp |
| --- | --- | --- |
| Sign-in | `welcome`, `set-password`, `set-password-error` | goedgekeurd |
| Account | alle negen | goedgekeurd |
| Integrations | alle vier | goedgekeurd |
| General | `help` | goedgekeurd |

Elk scherm van dit deel is goedgekeurd.

## Taken

Branch: `feature/phase-5-account` vanaf `develop`.

### T11. Welkom en Account (test eerst)

- Welkom en Wachtwoord instellen via de uitnodigingslink, met de melding bij 422 `password_too_weak`
  (`docs/plans/phase-2-guessable-passwords.md`) op `set-password-error`. Welkom toont de welkomsttekst en geen naam,
  met de tests uit beslissing 59.
- Account (beslissing 41), Mijn gegevens, Wachtwoord instellen (via Mijn gegevens) en Nieuwe koppeling — bevestigen
  (modaal, beslissing 44; `docs/design/walker/mobile/confirm-identity.md`), Mijn activiteit (beslissing 70),
  Koppelingen (het geheim één keer getoond), Meldingen, Spoed en contact met belknoppen in de spoedtekst (beslissing 45)
  en de rijen van Contact en melden (beslissing 74), uitloggen; geen Lopers (beslissing 43).
- De naam Spoed en contact, in het Engels "SOS and contact" (beslissing 75), in de app. Eerst in de tests
  (`router.spec.js` en `login-states.spec.js` in `tests/browser/specs/behaviour/`), dan `page.help` en
  `under_construction.text` in `frontend/i18n/nl.json` en `en.json`, en het commentaar in
  `frontend/js/screens/dead-end.js`.
- Het blok Coördinator (beslissing 75), met een browsertest op elk van de vier gevallen: nummer en e-mailadres, alleen
  een e-mailadres, alleen een nummer, en geen van beide.
- Contact en melden (beslissing 74), eerst de API en dan het scherm:
  - domeintests op de regels van een rij en van de lijst: nul, vijf en zes rijen, `http`, een gebruikersnaam in het
    adres, `14 099`, `112`, een lege naam, en een naam en toelichting op en over de grens;
  - `contactLinks` in `ChangeSettings`, `GetSettings` en `GetPublicConfig`, in de plaats van `groupUrl` en
    `publicSpaceReportUrl`, met OpenAPI, Hurl, de test dat een anoniem verzoek `null` krijgt en de test dat de
    auditregel geen waarde heeft;
  - de standaard-spoedtekst in `nl` en `en` met twee alinea's, en `demo` met de drie rijen uit het canvas, met adressen
    op `example.org` en een verzonnen nummer;
  - browsertests: de rijen in volgorde, een webadres in een nieuw tabblad, een nummer als `tel:`, een rij zonder
    toelichting, geen blok zonder rijen, opmaak in een naam blijft tekst, en vijf lange rijen op 320 px;
  - `docs/configuration.md`, `docs/architecture.md`, `docs/glossary.md` (Groepslink en Meldadres van de gemeente worden
    Contact en melden, `ContactLink`) en `CHANGELOG.md`.
- Bevestigen met een code per mail (beslissing 68) bij Wachtwoord instellen en Nieuwe koppeling (beslissing 44), met
  een browsertest op een foute code (geen `PUT /me/password`, de fout bij de code), een te zwak nieuw wachtwoord (de
  fout bij Nieuw wachtwoord, zonder nieuwe code), opslaan, en een recente sessie (geen code gevraagd, geen mail).
- Mijn gegevens toont in het blok van het vinkje "Zo zien andere lopers jou": met het vinkje aan de weergavenaam,
  telefoon en adres, met het vinkje uit alleen de weergavenaam. Een leeg veld krijgt daar geen regel. Met een
  browsertest op het vinkje aan, uit en een leeg adres.
- De bestandsnaam van `GET /me/export` met datum en tijd van de download (`plan.md`, Rechten van leden), in plaats van
  `buurtpreventie-export.json` in `src/Membership/UseCase/ExportOwnData/ExportOwnDataController.php:32`. De tijd is
  die van `exportedAt`. Test eerst: `Content-Disposition` bij een vaste klok, in `ExportOwnDataControllerTest.php:48`.
- De knop "Bel 112" op Spoed en contact (beslissing 66), met een browsertest op precies één `tel:112`: met de
  standaardtekst, met een tekst zonder 112, met een tekst die 112 twee keer noemt en als `GET /config` mislukt.
- Nieuwe koppeling op `#/account/integrations/new` (beslissing 55), met "Alleen lezen" vooraf gekozen (beslissing 63)
  en een vervaldatum die standaard 90 dagen vooruit staat (beslissing 39), met een browsertest op beide standaarden
  bij een vaste klok en op een 422 bij een datum na 365 dagen; Koppeling gemaakt met de zin over de mail (beslissing
  40).
- Meldingen met de teksten uit de beslissingen 49 en 53 en de mails die altijd gaan (vastgesteld 29).
- Weergave op `#/account/display` (beslissing 72):
  - licht of donker overstemt `prefers-color-scheme` in `app.css`, ook in `color-scheme`, en staat er vóór de eerste
    weergave, zodat de app niet eerst in de andere kleuren verschijnt. Een los script, want de
    Content-Security-Policy weigert script in de pagina;
  - de tekstgrootte zet de basismaat op `<html>`; alle maten zijn in `rem` en groeien mee;
  - op een iPhone volgt de app de tekstgrootte van de telefoon met `font: -apple-system-body` (beslissing 4). Dat
    staat niet in `app.css`, en "Zoals mijn telefoon" belooft het;
  - browsertests: elke keuze werkt meteen en geldt na herladen, "Zoals mijn telefoon" volgt de browser, en met Extra
    groot scrolt geen scherm horizontaal op 320 px, ook met tekst op 200 %;
  - de keuze staat in `localStorage` en blijft staan na uitloggen, met een browsertest; `docs/frontend.md` en I41 in
    `docs/threat-model.md` noemen het nieuwe veld.
- Taal op `#/account/language` (beslissing 76), eerst de API en dan het scherm:
  - een taal in `Member`, leeg tot de eerste keer inloggen, met een migratie, in `GET` en `PATCH /me` met een
    auditregel en in `GET /me/export`, met OpenAPI en Hurl;
  - elke mail in de taal van de ontvanger, en in die van de vereniging als het lid er geen heeft, met een test op
    allebei;
  - één instelling voor de welkomsttekst en één voor de spoedtekst, in plaats van een per taal, met OpenAPI en Hurl;
  - `GET /config` geeft beide teksten in delen met hun taal: tests op een eigen tekst zonder code, met één en met meer
    codes, op `[eng]`, dat tekst blijft, en op een leeg veld, met de standaardtekst in de taal van de loper;
  - browsertests: een telefoon in het Nederlands, Engels en een andere taal, ook zonder inloggen; een keuze werkt meteen
    en geldt na herladen; een telefoon in een andere taal wijzigt een bewaarde keuze niet; `lang` op de pagina, op elke
    alinea van een eigen welkomst- en spoedtekst en op de rijen van Contact en melden, die in elke taal hetzelfde
    blijven; en een tekst met HTML erin, die als tekst in beeld komt;
  - `docs/configuration.md`, `docs/architecture.md`, `docs/frontend.md` en `CHANGELOG.md`.
- App op de telefoon op `#/account/install-app` (beslissing 73), met een browsertest op de vooraf gekozen telefoon bij
  een iPhone en bij Android, op het wisselen, en op "Je gebruikt de app al." in de geïnstalleerde app; de tip op
  Welkom, en geen tip op Start.
- Elk scherm onder de drie tabbladen en Mijn account heeft een link terug (beslissing 73), met een browsertest die
  elke route van de router langsgaat.
- Account op `#/account` met de onderdelen onder `#/account/…` (beslissing 41), met een browsertest dat `#/account`
  en elk onderdeel een scherm openen. Test eerst: `BuddyNeededMail` zegt "bij Mijn account → Meldingen" en linkt
  naar `app/#/account/notifications`, de tokenmails zeggen "bij Mijn account → Koppelingen", in `nl` en `en`.
- De versie onderaan Mijn account (beslissing 42): `tools/write-version.php` met een test op de drie vormen (tag,
  tag met hash, geen tag), de Composer-hook, `VERSION` in `.gitignore`, `AppVersion` en `version` in `GET /config`
  alleen voor een ingelogd lid, met OpenAPI, Hurl en een test dat een anoniem verzoek het veld niet krijgt.
- Privacyverklaring en Toegankelijkheidsverklaring (naar `privacyUrl` en `accessibilityUrl`, anders geen link) en
  Handleiding voor lopers (in aanbouw); zonder inloggen geen link naar een scherm in aanbouw (beslissing 34).

### Opleveren

- `docs/`, `CHANGELOG.md` en `docs/threat-model.md` bijwerken waar dit deel ze raakt, de tabel onder Schermen in
  `docs/plans/phase-5.md`, en in `docs/plans/plan.md` de tabel "Fasen en stand".
- `composer test` zonder database, `symfony composer check` en de browsertests, met elke controle die niet draaide in
  het verslag. Daarna een pull request die als draft opent.
