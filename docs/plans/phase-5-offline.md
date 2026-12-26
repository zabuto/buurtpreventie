# Fase 5, deel 4: offline en afronding

Status: op 26 december 2026 afgesplitst van `docs/plans/phase-5.md`, dat op 18 november 2026 goedgekeurd is. Nog niet
begonnen; begint na deel 3, want de service worker bewaart ook de schermen van de delen 2 en 3.

Bron: `docs/plans/phase-5.md`. De feiten (vastgesteld 1 tot en met 29), de beslissingen (1 tot en met 76) en de
afspraken staan daar en gelden ook hier; een beslissing zonder bestandsnaam hieronder staat daar. De taken houden hun
nummer.

## Doel en klaar-criterium

De app staat op het beginscherm, opent zonder bereik met de laatst opgehaalde rondes, en meldt een nieuwe versie.
Daarmee is fase 5 klaar.

Klaar als:

- `start-offline` en `update-available` gebouwd zijn; beide zijn goedgekeurd;
- de service worker alleen bewaart wat beslissing 32 noemt en alles wist bij uitloggen en bij een 401 (test);
- geen link in de app op Pagina niet gevonden uitkomt (test);
- elk scherm uit `docs/design/walker/mobile/README.md`, behalve die met status "later", goedgekeurd en gebouwd is, en
  elk scherm van de oude app dat een loper gebruikt een tegenhanger heeft (beslissing 24);
- `ACCESSIBILITY.md` noemt wat getest is;
- axe-core op elk scherm en elke toestand van dit deel geen overtreding vindt en de hoofdtaken met alleen het
  toetsenbord lukken, in de job "Browser" (beslissing 29);
- `symfony composer check` groen is en de pull request naar `develop` groen en gemergd is.

## Taken

Branch: `feature/phase-5-offline` vanaf `develop`.

### T12. PWA (test eerst)

- Manifest-link, service worker en Start, offline (beslissing 32), met tests voor wat wel en niet in de cache komt en
  het wissen bij uitloggen; "Nieuwe versie beschikbaar"; zonder `HTMLScriptElement.supports` (iOS 15) geen service
  worker en zonder bereik `error-offline`.
- Een maskable icon in het manifest (beslissing 73): `purpose` bij de iconen in `GET /manifest.webmanifest`, met
  OpenAPI en Hurl. Android snijdt de rand van zo'n icoon weg. **Nog te kiezen**: wat er gebeurt met een icoon dat de
  vereniging zelf uploadt en dat tot de rand loopt.
- De initialen in `localStorage` (beslissing 32): het rondje staat er zonder bereik, en na uitloggen en na een 401
  staan ze er niet meer.
- De eigen naam en de huisstijl in `localStorage` en het logo in de cache (beslissing 32): `start-offline` toont ze
  zonder bereik, er staan precies de genoemde velden in, en na uitloggen en na een 401 is alles weg.

### T13. Geen kapotte links en foutschermen

- De browsertests uit beslissing 34: elke link naar `#/…` op elk scherm komt uit op een route van de router, en
  "Privacyverklaring" en "Toegankelijkheidsverklaring" gaan naar hun URL als die is ingesteld en
  ontbreken anders; zonder inloggen staat er geen link naar een scherm in aanbouw.
- Tabbalk, doodlopende schermen en de router bij een fout (beslissing 44), met de tests daaruit; alleen de schermen
  die goedgekeurd zijn.

### Verklaring over de toegankelijkheid

- `ACCESSIBILITY.md` in het Engels met een korte Nederlandse samenvatting, een link in de README, en
  `.github/ISSUE_TEMPLATE/accessibility.yml` (beslissing 50), zonder belofte van een antwoord of oplossing.

### Opleveren

- `docs/`, `CHANGELOG.md` en `docs/threat-model.md` bijwerken waar dit deel ze raakt, de tabel onder Schermen in
  `docs/plans/phase-5.md`, en in `docs/plans/plan.md` de tabel "Fasen en stand", fase 5 afvinken, en onder Frontend
  wat de app offline bewaart: ook de weergavenamen van andere lopers, de eigen naam en de huisstijl (beslissing 32).
- `composer test` zonder database, `symfony composer check` en de browsertests, met elke controle die niet draaide in
  het verslag. Daarna een pull request die als draft opent.
