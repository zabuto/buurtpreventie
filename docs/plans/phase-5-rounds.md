---
status: draft
branch: feature/phase-5-rounds
---

# Fase 5, deel 3a: rondes bekijken en meelopen (T9 en T10)

Een loper opent een ronde, loopt met één tik mee, ziet de eigen rondes en vindt een ronde in de kalender.

## Stand

| Fase | Stappen klaar | Stand |
| --- | --- | --- |
| 1. Basis voor de schermen van een ronde | 0 van 9 | open |
| 2. Ronde vóór de start, en meelopen | 0 van 12 | Open vraag 4 |
| 3. Ronde tijdens en na de start | 0 van 7 | Open vragen 1 en 4 |
| 4. Mijn rondes | 0 van 8 | eerste stap: Open vraag 2 |
| 5. Kalender: de week | 0 van 8 | Open vraag 1 |
| 6. Kalender: de lijst | 0 van 3 | Open vraag 1 |
| 7. Opleveren | 1 van 5 | open |

- **Per**: 29 december 2026, `develop`, met deel 2 (pull request #105) erin.
- **Gestopt bij**: nog geen code; alleen de naam "Afgelast" (fase 7) staat in de documenten.
- **Volgende**: fase 1, eerste stap.
- **Wacht op een mens**: geen, buiten de open vragen.
- **Let op**: alleen twee stappen in fase 1 wijzigen PHP: die over beslissing 78 en die over een verborgen toelichting.
  De andere gegevens komen uit bestaande endpoints; lijkt een andere stap PHP nodig te hebben, kijk dan eerst bij
  vastgesteld 19 in `phase-5.md`.

## Doel

1. Elk scherm in de tabel hieronder is gebouwd zoals de goedgekeurde afbeelding.
2. Een link naar een ronde, uit een mail of uit de app, opent die ronde; is ze er niet meer, dan Ronde niet gevonden.
3. "Ik loop mee" werkt vanaf een ronde zoals vanaf Start, met "Ongedaan maken".

| Groep in `docs/design/walker/mobile/README.md` | Schermen | Ontwerp |
| --- | --- | --- |
| Start | `start`, `start-during-round`, `start-empty`, `no-connection`, `buddy-needed-list` | goedgekeurd |
| Round | alle negen | goedgekeurd |
| Result | `round-past`, `round-past-unreported` | concept |
| My rounds | `my-rounds`, `my-rounds-past`, `my-rounds-empty` | goedgekeurd |
| Calendar | `calendar`, `calendar-list`, `calendar-past`, `calendar-thursday` | concept |
| Errors with a round | `not-found`, `no-access` | goedgekeurd |

Bronnen: `docs/plans/phase-5.md` voor de feiten (vastgesteld 1 tot en met 29), de beslissingen (1 tot en met 86), de
afspraken en [de lessen uit deel 2](phase-5.md#lessen-uit-deel-2); een beslissing zonder bestandsnaam hieronder staat
daar. `docs/design/walker/mobile/` voor de afbeeldingen en de README. De conceptschermen zijn op 27 december 2026 naast
de API gelegd, in versie `1798323193-982e` van het canvas; wat niet klopte, is die dag
aangepast met prompt S (Bijlagen). Mijn rondes volgt het ontwerp van 28 december 2026 (Ontwerp, punt 9), en
de kant Eerder dat van 29 december 2026 (punt 14).

**Buiten dit deel**: alles met een formulier of een bevestiging, dus afmelden, een opmerking plaatsen, resultaat melden,
ging niet door, plannen, wijzigen en verwijderen (`docs/plans/phase-5-round-actions.md`), en offline
(`docs/plans/phase-5-offline.md`). Hun knoppen staan er wel en openen In aanbouw.

## Open vragen

1. **De schermen onder Result en Calendar goedkeuren.** De gebruiker. Blokkeert: fase 3, 5 en 6, elk alleen voor de
   eigen schermen. De schermen onder Round zijn goedgekeurd op 29 december 2026.
2. **Waar komt een loper uit met "Terug" vanaf een eerdere ronde?** De gebruiker. Blokkeert: de eerste stap van fase 4.
   Staat de kant in het adres, zoals de week (Ontwerp, punt 6), dan is dat Eerder. Staat ze er niet in, dan opent Mijn
   rondes weer op Komend en moet de loper opnieuw kiezen.

3. **Geldt de grens van drie namen (Ontwerp, punt 14) ook op Start en `buddy-needed-list`?** De gebruiker. Blokkeert
   niets: tot het antwoord staan daar alle namen. Voorstel: ja, dan staan alleen op de ronde zelf alle namen.

4. **Welke regels horen bij de goedgekeurde schermen onder Round?** De gebruiker. Blokkeert: de stappen over die
   schermen in fase 2 en 3. De afbeeldingen van 29 december 2026 tonen op deze punten iets anders dan dit plan:
   - **`round-started-alone`** geldt in de laatste 15 minuten vóór de start (besloten op 29 december 2026): aanmelden kan
     dan nog, en vanaf de start niet meer. Open is nog:
     - Er staat geen knop op, terwijl afmelden tot de start kan (beslissing 52).
     - "Er loopt nog niemand mee" klopt niet voor twee lopers bij een minimum van drie.
     - Vanaf de start ziet de loper `round-past`, "Niet gelopen". Voorstel: tot 4 uur na de start met Spoed en contact in
       de bovenbalk (beslissing 46).
   - **STARTPUNT** staat ook op een eigen ronde, met "Nog niet afgesproken" als er geen plek is. De opmerkingen hebben
     een eigen blok, OPMERKINGEN. Ontwerp, punt 16, zet beide onder AFSPRAAK.
   - **`round-with-daan`** heeft onder Afmelden de zin "Meld je je af? Dan heeft Daan weer een loopmaatje nodig.";
     `round-with-others` heeft daar geen zin. De tabel onder Ontwerp, punt 1, kent alleen `round-with-others`.
   - **Een eigen opmerking** heeft een prullenbak in plaats van de link "Verwijderen".

De andere vragen zijn beantwoord op 27 december 2026: beslissing 77 (splitsen), 78 (wie een opmerking leest) en 79 (de
grootte van de app) in `docs/plans/phase-5.md`.

## Klaar als

1. Elk scherm uit de tabel goedgekeurd en gebouwd is.
2. De link in een mail naar `#/rounds/<id>` de ronde opent, ook na inloggen, en een ronde die weg is Ronde niet
   gevonden.
3. Een scherm met een id of een week in het adres opnieuw laadt als dat verandert (T7, voorwaarde 1).
4. Geen link in de app op Pagina niet gevonden uitkomt, en In aanbouw alleen opent voor de Handleiding en de schermen
   van deel 3b.
5. axe-core op elk scherm en elke toestand geen overtreding vindt, en een ronde vinden en meelopen met alleen het
   toetsenbord lukt, in de job `browser` (beslissing 29).
6. Elke controle onder Controles groen is, en CI groen op de laatste commit van de pull request naar `develop`. De merge
   volgt na akkoord van de beheerder van de repo.

## Regels en risico's

1. De app toont een knop alleen als `actions` hem noemt (beslissing 52). Tot fase 5b ziet een coördinator op elke ronde
   dezelfde knoppen als een loper (besloten op 27 december 2026), want `actions` noemt er voor een coördinator meer, en
   die horen bij de schermen van de coördinator. Twee regels gelden daarom voor elk lid:
   - Op een ronde waar het lid niet op staat, staat alleen "Ik loop mee". Wijzigen, verwijderen, melden, ging niet door en
     een opmerking plaatsen vervallen.
   - Op een eigen ronde staan wijzigen en verwijderen er alleen als het lid de enige loper is, zoals
     `RoundPolicy::mayChange()` dat voor een loper bepaalt.
2. Wie zich afmeldt, leest de opmerkingen van die ronde niet meer (beslissing 78): het scherm haalt de ronde opnieuw op
   en houdt niets van het vorige antwoord vast. Telefoonnummers, opmerkingen en toelichtingen uit `GET /rounds/{id}`
   staan alleen in het geheugen van het scherm: nooit in `localStorage`, een cache, een log of een adres (vastgesteld
   8).
3. Geen ander scherm dan Spoed en contact heeft `tel:112` of noemt 112 in een tekst van de app (beslissing 61). Wat een
   loper zelf schreef, blijft staan, als tekst zonder belknop.
4. Tekst van een loper komt als tekst in de DOM, nooit als HTML.
5. Een kwetsbaarheid die nog openstaat, komt alleen in het verslag aan de gebruiker, nooit in de repo, een commit of de
   pull request.
6. Een test wordt niet afgezwakt, overgeslagen of weggehaald om groen te worden.

| Risico | Gevolg | Maatregel |
| --- | --- | --- |
| Een laat antwoord van een vorige ronde of week | De loper ziet de verkeerde ronde onder het goede adres | Alleen het antwoord bij het huidige adres telt, met een test die het eerste antwoord vasthoudt |
| De toestand volgt uit status, tijd, aantal lopers en wie kijkt | Een combinatie zonder scherm | Eén functie met een test per rij van de tabel onder Ontwerp, punt 1 |
| De app-shell groeit: 77 van 100 KB op 27 december 2026, en deel 2 voegde 39 KB toe | `AppShellSizeTest` wordt rood | De test draait in elke fase. De grens wordt 130 KB (beslissing 79) |
| Een week heeft 21 vakken van 65 px breed op 320 px | Tekst loopt eruit, of een vak is te klein om te raken | Uiterlijktests op 320 px met Extra groot en tekst op 200% |

## Ontwerp

Punten 1 tot en met 17 vullen in wat de beslissingen openlaten. In `draft` kan de gebruiker ze nog wijzigen.

1. **Eén scherm Ronde (`frontend/js/screens/round.js`), één functie die de toestand kiest**, in `frontend/js/rounds.js`,
   uit het antwoord, de eigen `id` en de klok. De eerste rij die past, telt:

   | Toestand | Als |
   | --- | --- |
   | `round-past`, "Afgelast" | `status` is `cancelled` |
   | `round-past`, met de uitkomst | er is een `report` |
   | `round-in-progress` | begonnen, hooguit 4 uur geleden, en `walked` |
   | `round-past`, "Niet gelopen" | begonnen en `not_walked` |
   | `round-past-unreported` | langer dan 4 uur geleden begonnen, zonder terugmelding |
   | `round-started-alone` | niet begonnen, hooguit 15 minuten vóór de start, `seeking_buddy`, en de loper staat erop (besloten op 29 december 2026) |
   | `round-alone` | niet begonnen, de loper staat er als enige op |
   | `round-with-others` | niet begonnen, de loper staat erop met anderen |
   | `round-full` | niet begonnen, geen plek meer |
   | `round-buddy-needed` | niet begonnen, `seeking_buddy` |
   | `round-open-spots` | de rest |

   Het label (Loopmaatje nodig, Genoeg lopers) volgt `status`, niet het aantal lopers: een vereniging kan een minimum
   van drie kiezen, en dan zoekt een ronde met twee lopers nog iemand.
2. **`round-in-progress` voor wie niet meeloopt** heeft het label "Nu bezig" en geen knoppen. Spoed en contact in de
   bovenbalk en "Jij loopt mee" zijn er alleen voor een loper van de ronde (beslissing 46). Op "Niet gelopen" houdt een
   loper van de ronde de knop "De ronde ging niet door", zolang `actions` `cancel` noemt.
3. **`round-just-full` is geen toestand van de ronde maar een antwoord op de tik**: de API weigert met `round_is_full`,
   het scherm laadt opnieuw en toont de melding. Hetzelfde gebeurt als de loper op Start tikt; daar blijft de melding
   die er is.
4. **Na elke actie haalt het scherm de ronde opnieuw op**, want `actions` verandert mee.
5. **"Terug" op een ronde gaat naar de vorige pagina in de app**, en zonder vorige pagina naar Start, zoals de knop
   "Terug" op In aanbouw. In `router.js` wordt dat een waarde van `back`.
6. **De week staat in het adres**: `#/calendar` is deze week, `#/calendar/<maandag>` een andere. Zo komt een loper met
   "Terug" in dezelfde week uit. Bladeren vervangt het adres, zodat de terugknop de kalender verlaat en niet week voor
   week teruggaat. Een datum die niet bestaat, wordt deze week; een andere dag dan maandag de week van die dag.
7. **"Melden" in de week staat alleen bij een ronde waar de loper op stond** (`signedUp`) en opent Resultaat melden. Bij
   een ronde van anderen kan de loper niets melden: daar staat "Niet gemeld", en die opent de ronde.
8. **Een plus staat alleen in een dagdeel dat nog kan**: niet in een dag die voorbij is, en vandaag niet in een dagdeel
   dat voorbij is. Hij opent `#/rounds/new/<dag>/<dagdeel>`, tot deel 3b In aanbouw.
9. **Mijn rondes heeft twee kanten, Komend en Eerder** (ontwerp van 28 december 2026), en opent op Komend.
   - **Komend** toont Nog te doen en Komende rondes.
   - **Eerder** toont onder de kop "Eerdere rondes" de rondes van de laatste 3 maanden, nieuwste eerst en per maand.
     Erboven staat: "Hier staan je rondes van de laatste 3 maanden. Je liep er 16." Dat aantal telt de rondes met status
     `walked` uit hetzelfde antwoord. Een aantal per jaar kan niet (beslissing 57).
   - **De laatste 3 maanden** beginnen om 0:00 uur in Nederland op dezelfde datum, drie maanden eerder (besloten op 28
     december 2026): op 16 november is dat 16 augustus. Bestaat die datum niet, dan is het de laatste dag van die maand.
     De API geeft hooguit 93 dagen in één keer (`ListingPeriod`). Gaat in de periode de wintertijd in, dan kan ze na
     23:00 uur net langer zijn; ze begint dan precies 93 dagen voor nu. Alternatief: hele kalendermaanden; dan ziet een
     loper op de eerste van de maand maar twee maanden en een dag.
   - **"Meer rondes laten zien"** staat onder de eerste tien rondes en toont de rest uit hetzelfde antwoord, dus zonder
     nieuw verzoek. Het verzoek vraagt daarom om 200 rondes (`limit`), want zonder die waarde geeft de API er hooguit
     50.
   - Alternatief: een knop die verder teruggaat dan 3 maanden; dat vraagt meer verzoeken voor iets wat een loper zelden
     zoekt.
10. **De keuze Week of Lijst** staat in `localStorage` onder `buurtpreventie.calendar-view` en blijft na uitloggen,
    zoals de keuzes van Weergave.
11. **Een gewist lid** heet "verwijderd lid" (`docs/glossary.md`), bij een opmerking of terugmelding zonder naam.
    `inactiveWalkerCount` telt mee in het aantal lopers, zoals in "Jij en 4 anderen"; staan er namen (punt 14), dan
    komt het erachter: "Kees en 1 ander".
12. **De status `cancelled` heet "Afgelast"** (besloten op 28 december 2026). Dat is kort, en bekend van bijvoorbeeld
    een wedstrijd die niet doorgaat. "Niet gelopen" is de naam voor een ronde zonder loopmaatje (beslissing 62). De knop
    en het scherm "De ronde ging niet door" houden hun tekst.
13. **De week leest per dag** (besloten op 28 december 2026): maandag ochtend, middag en avond, dan dinsdag. Die
    volgorde geldt voor een schermlezer en voor Tab, op een telefoon en op een breed scherm. De HTML gaat daarom per
    dag: elke dag is een groep met een naam, zoals "Vandaag, donderdag 19 november". Op een breed scherm (fase 5c) staan
    de dagen naast elkaar; dat doet alleen de CSS, met dezelfde HTML. HTML per dagdeel mag niet: dan leest een
    schermlezer eerst alle ochtenden voor en dan alle middagen. De dagdelen hebben een vaste volgorde: ochtend, middag,
    avond. Op een telefoon staan ze van links naar rechts, op een breed scherm van boven naar beneden. De blokken met een
    ronde zijn op beide gelijk: dezelfde kleuren, iconen en teksten, uit dezelfde code.
14. **Namen van lopers staan op alfabet, op elk scherm, met de loper zelf vooraan** (besloten op 29 december 2026).
    - **In Kalender en op Mijn rondes** staan bij 1 tot 3 lopers de namen, en bij meer alleen het aantal: "7 lopers", of
      "Jij en 4 anderen" als de loper meeloopt. Alle namen staan op de ronde zelf.
    - **De app sorteert**, met de regels van de gekozen taal (`Intl.Collator`), uit één functie voor elk scherm. De API
      geeft de lopers in de volgorde van aanmelden en weet niet in welke taal de lijst in beeld komt. Alternatief: de
      API sorteert; dan verandert de volgorde ook voor MCP en voor andere programma's.
15. **Het blok LOPERS heeft een regel per loper, en een regel voor een lege plek** (besloten op 29 december 2026).
    Alleen vóór de start is er een lege plek, en nooit meer dan één regel, hoeveel lopers er ook bij kunnen. De eerste
    rij die past, telt:

    | Ronde | Lege plek |
    | --- | --- |
    | `round-started-alone` | geen |
    | `round-alone` | "?" met "Nog geen loopmaatje" |
    | `seeking_buddy` | "?" met "Nog 1 loper nodig"; het aantal is `minimumWalkers` min `walkerCount` |
    | `round-open-spots` | "+" met "Er kunnen nog 5 lopers bij"; het aantal is `openSpots` |
    | `round-with-others`, `round-full`, `round-just-full` | geen |

    - **De loper zelf** staat bovenaan, met een vinkje en "(jij)" achter de naam. Bellen kan alleen op een eigen ronde.
    - **Op `round-full` en `round-just-full`** staan de namen als één zin, zonder rondjes: "Abdelrahman, Jan B., Jan H.,
      Marie-Louise, Sanne, Wilhelmina en Yıldız". Zo blijft een lange lijst kort. Op een eigen ronde die vol is, houdt
      elke loper een regel, want daar staat de knop om te bellen.
16. **De plek staat onder STARTPUNT of onder AFSPRAAK** (besloten op 29 december 2026), vóór en tijdens de ronde:
    - **STARTPUNT** staat op een ronde waar het lid niet op staat, met alleen de plek.
    - **AFSPRAAK** staat op een eigen ronde, met "Start: " en de plek, de opmerkingen en de link "Opmerking". Is er geen
      plek, dan staat er "Start: nog niet afgesproken".
    - Een coördinator ziet op een ronde van anderen ook STARTPUNT. De API geeft de opmerkingen daar wel (beslissing 78);
      ze tonen hoort bij de schermen van de coördinator (fase 5b).
17. **"Vandaag" en "Deze week" staan alleen op een ronde waar de loper aan mee kan doen** (besloten op 29 december
    2026): `round-buddy-needed` en `round-open-spots`. Vandaag geeft "Vandaag", een latere dag tot en met zondag "Deze
    week", en een ronde daarna heeft geen van beide. De dag volgt de klok in Nederland, zoals op Start (beslissing
    48). Het label is grijs en staat vóór "Loopmaatje nodig" of "Genoeg lopers". Op een eigen ronde staat daar "Jij
    loopt mee", op het lichte vlak van de accentkleur.

| Route | Scherm | Fase |
| --- | --- | --- |
| `#/rounds/<id>` | `round-*`, `not-found`, `no-access` | 2 en 3 |
| `#/my-rounds` | `my-rounds`, `my-rounds-past`, `my-rounds-empty` | 4 |
| `#/calendar`, `#/calendar/<maandag>` | `calendar`, `calendar-past`, `calendar-thursday`, `calendar-list` | 5 en 6 |

## Stappen

Elke stap begint met de test.

### Fase 1: Basis voor de schermen van een ronde

Hangt af van: deel 2 in `develop`. Deze fase heeft geen goedgekeurd scherm nodig.

- [ ] De functie die de toestand kiest (Ontwerp, punt 1), met een test per rij, op de minuut van de start, op 4 uur
  erna, met een minimum van drie lopers, en voor een loper die niet meeloopt.
- [ ] `isUnderWay()` werkt met het antwoord van `GET /rounds/{id}` (`report`) en met dat van `GET /me/rounds`
  (`reported`), en is één functie.
- [ ] `router.js`: "Terug" naar de vorige pagina (Ontwerp, punt 5) en een adres met meer dan één deel dat wisselt.
  `LATER` in `router.spec.js` noemt elke route van 3a en 3b apart, zodat een gebouwde route er niet meer onder valt.
- [ ] `getRound` en `listRounds` in `ENDPOINTS`, elk vanaf de fase die ze gebruikt, en `roundAnswers()` in
  `tests/browser/support/rounds.js` met antwoorden zoals de echte API ze geeft: een `status` uit `RoundStatus`, en
  `actions` die daarbij past.
- [ ] Elke route van deel 3b in `router.js`, op In aanbouw, met de naam van de pagina in `nl.json` en `en.json`. De
  tabel staat onder Ontwerp in `phase-5-round-actions.md`. Zonder deze stap komt "Afmelden" op Pagina niet gevonden uit.
- [ ] De grens in `AppShellSizeTest` naar 130 KB (beslissing 79), ook waar `docs/adr/0009-system-font.md`,
  `docs/adr/0010-lit-frontend.md`, `docs/plans/plan.md` (Frontend, "Klein en snel") en `docs/plans/phase-5.md`
  (beslissing 33) de 100 KB noemen.
- [ ] Een analist leest geen opmerkingen meer, de notitie bij een resultaat nog wel (beslissing 78): een eigen regel in
  `ReportReadingPolicy` en `GetRoundHandler`, in een eigen commit. Een test per lezer: een loper van de ronde, een loper
  die zich afmeldde, een loper van een andere ronde, een analist, een analist die meeloopt, een coördinator en een
  beheerder. Met de documenten die de regel beschrijven: `docs/architecture.md`, `docs/threat-model.md` (I13) en
  `CHANGELOG.md`.
- [ ] `GET /rounds/{id}` zegt bij een terugmelding dat er een toelichting is die de lezer niet mag lezen, in een eigen
  veld (`noteHidden`) naast `note` (besloten op 27 december 2026). `note` is `null` als de toelichting leeg is en ook
  als ze verborgen is, en de app kan die twee anders niet uit elkaar houden. In een eigen commit, met OpenAPI, de
  MCP-tool, `hurl/rounds.hurl`, `CHANGELOG.md` en een test per lezer uit de stap hierboven, met en zonder toelichting.
- [ ] `docs/frontend.md`: hoe een scherm met een id in het adres laadt.

**Acceptatie**: `router.spec.js`, `start.spec.js`, `start-during-round.spec.js`, `tests/Frontend`, `tests/Patrol` en
`hurl/rounds.hurl` groen, en Start is niet veranderd.

### Fase 2: Ronde vóór de start, en meelopen

Hangt af van: fase 1, Open vraag 4. Schermen: `round-buddy-needed`, `round-open-spots`, `round-just-full`,
`round-with-others`, `round-with-daan`, `round-alone`, `round-full`, `buddy-needed-list`, en `start`,
`start-during-round`, `start-empty` en `no-connection` in het ontwerp van 28 december 2026.

- [ ] De zeven schermen op één component, met de tekst over de herinnering zonder aantal dagen (beslissing 53). Het blok
  LOPERS, STARTPUNT of AFSPRAAK, en de labels volgen Ontwerp, punten 15 tot en met 17, met een test per rij van de
  tabel, met een minimum van drie lopers, en voor vandaag, zondag en de maandag erna. (Open vraag 4)
- [ ] De knoppen volgen `actions` (beslissing 52), met een browsertest per toestand, ook als `actions` leeg is, en voor
  een coördinator op een ronde van anderen, op een eigen ronde alleen en op een eigen ronde met een loopmaatje (Regels,
  punt 1). De knoppen van 3b openen In aanbouw. (Open vraag 4)
- [ ] "Ik loop mee" met "Ongedaan maken", één verzoek bij dubbel tikken, een ronde die net vol is (Ontwerp, punt 3) en
  geen bereik. De code van Start wordt gedeeld, niet gekopieerd. (Open vraag 4)
- [ ] De telefoonknop bij een loper die zijn nummer deelt, met de naam in de naam van de link, en zonder nummer geen
  knop. (Open vraag 4)
- [ ] De vaste balk met knoppen boven de tabbalk, met de ruimte uit de README van het ontwerp (Rules for parts that
  return): de focus blijft zichtbaar en de knop is op 844 px in beeld (beslissing 44). (Open vraag 4)
- [ ] Ronde niet gevonden bij een 404 en Geen toegang bij een 403, met 112 nergens op het scherm (beslissing 61), en een
  link uit een mail die na het inloggen de ronde opent.
- [ ] Loopmaatje nodig met alle rondes (`buddy-needed-list`): elke komende ronde die een loopmaatje zoekt, uit
  `GET /staffing-gaps` zonder `days`, onder Deze week, Volgende week en Later. "Ik loop mee" werkt er zoals op Start,
  uit dezelfde code.
- [ ] Start: "De komende 7 dagen" onder Loopmaatje nodig, zonder aantal naast de kop. Onder de kaarten de link naar die
  lijst: "Daarna nog 3 rondes zonder maatje", met een test voor één ronde en voor geen
  (`docs/design/walker/mobile/start.md`). De link komt samen met het scherm. De kaarten krijgen de grijze rand van elke
  andere kaart, op Start en in die lijst; de app geeft ze een oranje rand (`.open-round` in `frontend/app.css`).
- [ ] Start zonder kaarten (`start-empty`): zoekt een ronde na de komende 7 dagen een loopmaatje, dan "Daarna zoeken nog
  2 rondes een loopmaatje." met "Bekijk deze 2 rondes" naar die lijst en "Ronde plannen" eronder. Een test voor twee
  rondes, voor één en voor geen; bij geen blijft de tekst zoals die is. Zoekt in die 7 dagen alleen je eigen ronde een
  loopmaatje, dan is de kop met latere rondes "De komende 7 dagen zoekt alleen je eigen ronde een loopmaatje", met
  dezelfde twee knoppen, en ook daarvoor een test.
- [ ] De namen van lopers op alfabet, met de loper zelf vooraan (Ontwerp, punt 14), uit één functie, op Ronde, Start en
  `buddy-needed-list`. Een test met lopers die zich in een andere volgorde aanmeldden, en met een naam met een accent.
- [ ] Terug in de app na een minuut haalt de ronde opnieuw op (beslissing 36). (Open vraag 4)
- [ ] Ronde is een kernscherm (beslissing 85): een test met alleen het toetsenbord, een met een traag antwoord en een
  zonder bereik. (Open vraag 4)

**Acceptatie**: de browsertests in Chromium, WebKit en Firefox voor de nieuwe bestanden, `tests/Frontend`, en de
afbeeldingen naast de schermen gelegd.

### Fase 3: Ronde tijdens en na de start

Hangt af van: fase 2, Open vragen 1 en 4. Schermen: `round-in-progress`, `round-started-alone`, `round-past`,
`round-past-unreported`.

- [ ] De ronde die nu bezig is en de ronde zonder loopmaatje, met een vaste klok vóór, op en na de start. Het scherm
  wisselt vanzelf van toestand als de minuut omslaat (beslissing 46). Er is dan geen lege plek (Ontwerp, punt 15), en
  wie niet meeloopt, ziet STARTPUNT (punt 16). (Open vraag 4)
- [ ] Spoed en contact in de bovenbalk met de tests uit beslissing 46: 16 en 15 minuten vóór de start, 4 uur erna, na
  een terugmelding, bij een afgelaste ronde en voor wie niet meeloopt. (Open vraag 4)
- [ ] Op 320 px staat de tekst "Spoed en contact" er en is "Terug" alleen de pijl, met een test op de zichtbare tekst en
  op de naam van beide links (beslissing 64). (Open vraag 4)
- [ ] Afgelopen ronde met de vijf uitkomsten, "Afgelast" met de reden en "Niet gelopen" zonder (beslissing 62;
  Ontwerp, punt 12), en de ronde die nog niet gemeld is. (Open vraag 1)
- [ ] De toelichting alleen voor wie haar mag lezen: zegt de API dat ze verborgen is, dan staat er geen leeg blok maar
  de regel uit het ontwerp. Is er geen toelichting, dan staat die regel er niet. (Open vraag 1)
- [ ] De opmerkingen op een afgelopen ronde, met "Opmerking" voor een loper van de ronde, en "De ronde ging niet door"
  op "Niet gelopen" (Ontwerp, punt 2). Wie de opmerkingen niet mag lezen, ziet het blok niet (beslissing 78). (Open
  vraag 1)
- [ ] Het label "via een AI-app" bij `channel` `mcp` (beslissing 38), met een nagebootst antwoord: de browsertests
  draaien op de set `test`, en de terugmelding via `mcp` zit alleen in `demo`. (Open vraag 1)

**Acceptatie**: als fase 2.

### Fase 4: Mijn rondes

Hangt af van: fase 1 en 2, Open vraag 2. Schermen: `my-rounds`, `my-rounds-past`, `my-rounds-empty`.

- [ ] De keuze Komend of Eerder (Ontwerp, punt 9), met de drie blokken uit drie verzoeken: Nog te doen (`to_report`) en
  Komende rondes (`upcoming`) onder Komend, en Eerdere rondes (`all`, nieuwste eerst) onder Eerder. Een ronde staat er
  één keer. (Open vraag 2)
- [ ] Eerder per maand, met het aantal gelopen rondes en "Meer rondes laten zien" (Ontwerp, punt 9), met een test voor
  één gelopen ronde, voor geen, en voor tien rondes of minder: dan staat de knop er niet.
- [ ] De periode van Eerder (Ontwerp, punt 9), met een test op een gewone dag, op 31 mei, die bij de laatste dag van
  februari begint, op 1 januari om 23:30 uur, waar 93 dagen de grens is, en op een telefoon in een andere tijdzone.
- [ ] De uitkomst per ronde met de namen uit beslissing 54 en 62 en Ontwerp, punt 12, met een test per
  uitkomst.
- [ ] De lopers per ronde: namen of het aantal (Ontwerp, punt 14), met een test bij drie en bij vier lopers.
- [ ] Leeg: geen enkele ronde, en alleen eerdere rondes. De knop "Rondes met Maatje nodig" opent `buddy-needed-list` uit
  fase 2.
- [ ] Terug in de app na een minuut haalt de lijst opnieuw op (beslissing 36).
- [ ] Mijn rondes is een kernscherm (beslissing 85): een test met alleen het toetsenbord, een met een traag antwoord en
  een zonder bereik.

**Acceptatie**: als fase 2.

### Fase 5: Kalender: de week

Hangt af van: fase 1, Open vraag 1. Schermen: `calendar`, `calendar-past`, `calendar-thursday`.

- [ ] De week met drie dagdelen per dag uit `GET /rounds`, van maandag 0:00 tot de maandag erna in Nederland, met een
  test op de week waarin de klok verzet wordt en op een telefoon in een andere tijdzone. (Open vraag 1)
- [ ] Vorige en volgende week, het weeknummer, "deze week" en "vorige week", en het adres (Ontwerp, punt 6), ook rond de
  jaarwisseling. (Open vraag 1)
- [ ] Wat er in een vak staat: Maatje nodig, Lopers, Vol, Jij en de uitkomsten, twee rondes in één dagdeel, en "Melden"
  of "Niet gemeld" (Ontwerp, punt 7). (Open vraag 1)
- [ ] De plus per dagdeel (Ontwerp, punt 8) met dag en dagdeel in zijn naam. (Open vraag 1)
- [ ] De week voor een schermlezer: elke dag een groep met een naam (Ontwerp, punt 13), elk dagdeel met zijn naam, en
  elke link met de volledige uitkomst als naam. Een test controleert de volgorde: maandag ochtend, middag en
  avond, dan dinsdag, in de HTML en met Tab. (Open vraag 1)
- [ ] Een laat antwoord van een andere week telt niet, met een test die het antwoord vasthoudt. (Open vraag 1)
- [ ] Terug in de app na een minuut haalt de week opnieuw op (beslissing 36). (Open vraag 1)
- [ ] Kalender is een kernscherm (beslissing 85): een test met alleen het toetsenbord, een met een traag antwoord en een
  zonder bereik. (Open vraag 1)

**Acceptatie**: als fase 2, met de week op 320 px, Extra groot en tekst op 200%.

### Fase 6: Kalender: de lijst

Hangt af van: fase 5, Open vraag 1. Scherm: `calendar-list`.

- [ ] De wissel Week en Lijst (beslissing 5), die de telefoon onthoudt (Ontwerp, punt 10), ook als de browser opslag
  weigert. (Open vraag 1)
- [ ] De lijst met alleen de dagen met een ronde, de lopers met hun namen of het aantal (Ontwerp, punt 14), en een week
  zonder rondes. (Open vraag 1)
- [ ] Een week die voorbij is, met de uitkomsten uit `calendar-past`. (Open vraag 1)

**Acceptatie**: als fase 2.

### Fase 7: Opleveren

Hangt af van: elke fase die klaar is. Blijft er een fase open, dan beschrijft deze fase alleen wat er is.

- [ ] Een ronde vinden in de kalender en meelopen met alleen het toetsenbord, met een browsertest tegen de echte API.
- [x] "Afgelast" in plaats van "Niet doorgegaan" (Ontwerp, punt 12) in `docs/glossary.md`, de README van het ontwerp,
  `docs/plans/plan.md` en `docs/plans/phase-5.md` (beslissing 62 en de lijst van uitkomsten).
- [ ] `docs/`, `CHANGELOG.md`, `docs/glossary.md` en `docs/threat-model.md` opnieuw gelezen tegen de code: wie een
  telefoonnummer, een opmerking en een toelichting ziet.
- [ ] De tabel onder Schermen in `docs/plans/phase-5.md`, en in `docs/plans/plan.md` "Fasen en stand" en, onder
  Frontend, de kalender als week met dagdelen en een lijst (beslissing 5).
- [ ] `composer test` zonder database, elke controle onder Controles, en CI groen op de pull request.

**Acceptatie**: Klaar als, punten 1 tot en met 6.

## Uitvoeren

### Wat een mens doet

| Wat | Blokkeert | Hoe |
| --- | --- | --- |
| De schermen onder Round, Result en Calendar goedkeuren en exporteren | ja, fase 2, 3, 5 en 6 voor hun eigen schermen | Met prompt B en D uit `phase-5.md` |
| Database, Mailpit en de Symfony-server starten | ja, voor browsertests | Staan ze uit, dan meldt de sessie welke |
| De dev-database vullen met `demo` | ja, voor Hurl na fase 1 | Met akkoord, want elke sessie deelt hem |
| De pull request van draft halen en mergen | nee | Alleen de beheerder van de repo |
| VoiceOver en een echte telefoon | nee | Met de hand, en geen voorwaarde (`docs/testing.md`, By hand) |

### Controles

De commando's staan in [phase-5-account.md](phase-5-account.md#controles) en gelden hier ongewijzigd: de geraakte tests
tijdens een stap, de vijftien onderdelen aan het eind van een fase, en daarna de browsertests in Chromium. Voor dit deel
komt erbij:

- **Elke nieuwe of gewijzigde spec ook in WebKit en Firefox**, vóór een push: `cd tests/browser && symfony run npx
  playwright test --project='webkit behaviour' --project='firefox behaviour' <bestand>`.
- **De grootte van de app**: `symfony php vendor/bin/phpunit tests/Frontend/AppShellSizeTest.php`.
- **Hurl** na fase 1, die de API raakt, met `demo` in de dev-database.

**Vooraf nodig**: `gh pr view 105 --json state` geeft `MERGED`, `git rev-list --count HEAD..origin/develop` geeft 0, en
van elk scherm dat een fase noemt staan de afbeelding en `dark/` in `docs/design/walker/mobile/`, met status "approved"
in de README.

### Modellen

| Fase | Model | Omdat | Beslissingen |
| --- | --- | --- | --- |
| 1 | `opus` | de toestand van een ronde en het patroon voor elk scherm erna; wie een opmerking leest | 44, 46, 52, 78, 79, 85 |
| 2 | `opus` | wie wat van een ander ziet, en een wedloop om de laatste plek | 22, 36, 37, 44, 48, 52, 53, 61, 78, 85 |
| 3 | `opus` | spoedhulp tijdens een ronde, en de toelichting die niet iedereen mag lezen | 38, 46, 54, 61, 62, 64, 85 |
| 4 | `sonnet` | een lijst volgens het patroon, bewezen door browsertests | 21, 36, 51, 54, 57, 62, 85 |
| 5 | `opus` | rekenen met weken en tijdzones, en een tabel op 320 px | 5, 21, 36, 54, 62, 85 |
| 6 | `sonnet` | dezelfde gegevens in een andere vorm | 5, 21, 62, 85 |
| 7 | `sonnet` | documenten en controles, daarna leest `opus` alles na | 5, 29 |

### Opdracht per fase

Eén opdracht voor elke fase, met het nummer ingevuld:

```
Lees /Users/anke.heijnen/Sites/buurtpreventie/docs/plans/phase-5-rounds.md en voer fase <n> uit, en niets anders. Lees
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

`opus`, want fase 4, 6 en 7 hebben geen andere lezer op een sterk model.

```
Lees /Users/anke.heijnen/Sites/buurtpreventie/docs/plans/phase-5-rounds.md. Review de branch feature/phase-5-rounds
tegen origin/develop met php-team:php-code-review, langs Regels en risico's, Ontwerp en Klaar als, en de beslissingen
onder Modellen. Kijk het scherpst naar: een toestand van een ronde zonder scherm, een laat antwoord onder een ander
adres, een telefoonnummer of toelichting die buiten het scherm terechtkomt, tijd rond de start en het verzetten van de
klok, en 112 buiten Spoed en contact. Verander niets en vraag niets. Meld elke bevinding met bestand, regel, wat er
misgaat en hoe zeker je bent. Een kwetsbaarheid meld je alleen hier, niet in een bestand.
```

### Zonder toezicht

Unattended: no, because Open vraag 1 blokkeert fase 3, 5 en 6, Open vraag 2 fase 4, en Open vraag 4 fase 2 en 3. Is elk
scherm goedgekeurd, zijn Open vragen 2 en 4 beantwoord en draaien de database, Mailpit en de Symfony-server, dan kan dit
deel in één nacht. De opdracht voor de nacht uit [phase-5-account.md](phase-5-account.md#zonder-toezicht) is dan de
basis.

## Bijlagen

### Prompt S: de conceptschermen gelijk aan de API

Op 27 december 2026 in de chat van het canvas gegeven (versie `1798380939-439a`), en hier te lezen tot de schermen zijn
goedgekeurd. De prompt gaat over de schermen van deel 3a, 3b en 4 samen, met één scherm van deel 2, zodat het canvas
maar één keer verandert. Hij volgt de beslissingen 77 tot en met 84 in `docs/plans/phase-5.md`.

| Punt | Hoort bij |
| --- | --- |
| 1 | beslissing 78 |
| 2 tot en met 6 | Ontwerp, punten 1, 2, 7 en 9 van dit deel |
| 7 | beslissing 80 |
| 8 tot en met 12 | Ontwerp van deel 3b, en beslissing 81 |
| 13 | beslissing 82 |
| 14 | de regel voor namen van knoppen in `docs/writing.md` |

````text
Pas op de pagina Mobile de schermen hieronder aan. Lees eerst de bron van elk scherm opnieuw. Verander alleen wat hier
staat: geen ander scherm, geen andere tekst en geen andere maat. Gebruik de onderdelen, kleuren en maten die het canvas
al heeft, voor licht en voor donker (de tweak "donker"). Neem elke tekst letterlijk over. Elk scherm hieronder heeft of
krijgt de titel "🔴 <naam> · concept". Een nieuw scherm is een eigen bestand van 390 px breed en minstens 844 px hoog,
naast het scherm waar het bij hoort. Maak elk kader zo hoog als zijn inhoud.

A. Een ronde bekijken
1. round-buddy-needed: haal de opmerking van Joost weg uit het blok AFSPRAAK. De regel "Start: ..." blijft. Een loper
   die nog niet meeloopt, ziet geen opmerkingen.
2. Nieuw: round-started-alone, "Ronde — begonnen, te weinig lopers", naast round-in-progress. Een kopie van
   round-in-progress met deze verschillen. Het label "Nu bezig, gestart om 20:00" wordt "Begonnen om 20:00", grijs. In
   het blok LOPERS staat alleen "Mila (jij)". Onder het blok AFSPRAAK komt de tekst: Er zijn te weinig lopers, dus deze
   ronde telt niet als gelopen. De knop onderaan heet "De ronde ging niet door", in de stijl van die knop op
   report-result, en gaat naar round-not-walked. "Resultaat melden" is er niet. "Spoed en contact" blijft in de
   bovenbalk.
3. round-past: onder het blok RESULTAAT, WAAROM NIET of "Er was geen loopmaatje." komt een blok in dezelfde stijl, met
   de kop OPMERKINGEN en rechts de link "Opmerking" met het plusje, zoals bij AFSPRAAK op round-in-progress. Hij gaat
   naar add-comment. Erin staat, in de stijl van een opmerking op round-in-progress: Jij: "Het hek bij de speeltuin
   stond open." Alleen in de toestand "Niet gelopen" komt onderaan een vaste balk met de knop "De ronde ging niet door",
   in de stijl van die knop op report-result. Hij gaat naar round-not-walked.
4. Nieuw: round-past-unreported, "Afgelopen ronde — nog niet gemeld", naast round-past. Een kopie van round-past na punt
   3, zonder de knop "De ronde ging niet door". Het label is "Nog niet gemeld", oranje, zoals in calendar-past. In het
   blok RESULTAAT staat: Er is nog geen resultaat gemeld. Onderaan komt een vaste balk met de knop "Resultaat melden",
   zoals op round-in-progress. Die gaat naar report-result.
5. my-rounds: onder de kop "Eerder" komt in de grijze tekststijl: Je ziet de laatste 3 maanden.
6. calendar-past: voeg op zaterdag 14 november, in de avond, een ronde van anderen toe: 20:00, met daaronder "Niet
   gemeld". Dezelfde stijl als "Melden" (oranje, gestreepte rand). Hij gaat naar round-past-unreported. "Melden" blijft
   voor de ronde waar Mila zelf op stond.

B. Een ronde wijzigen
7. plan-round, form-error en change-round: het veld "Opmerking (mag leeg blijven)" wordt "Waar spreken jullie af? (mag
   leeg blijven)", met als voorbeeldtekst: Bijvoorbeeld: bij de bakker. Eronder komt in de grijze tekststijl: Elk lid
   kan dit lezen. Daaronder blijft de hint "Schrijf geen namen, ..." staan. Op change-round is dit veld nieuw, onder
   Startpunt.
8. round-not-walked: onder het veld "Waarom niet? (mag leeg blijven)" komt in de grijze tekststijl: Elk lid kan dit
   lezen. Daaronder: Schrijf geen namen, kentekens of signalementen. Zag je iets strafbaars? Geef het direct door aan de
   politie.
9. Nieuw: confirm-withdrawal-enough, "Afmelden — genoeg lopers over", naast confirm-withdrawal. Een kopie. De tekst
   wordt: Er blijven genoeg lopers over. De ronde gaat gewoon door.
10. Nieuw: delete-round, "Ronde verwijderen", naast change-round. Een kopie van confirm-withdrawal-last. "Annuleren"
   gaat naar change-round. De kop wordt: Ronde verwijderen? De tekst wordt: De ronde van dinsdag 24 november, 20:00
   verdwijnt. Je kunt dit niet terugdraaien. De rode knop heet "Verwijderen". "Ronde verwijderen" op change-round opent
   dit scherm.
11. round-with-others, round-in-progress, round-alone en round-past: bij een opmerking van Mila zelf ("Jij: ...") komt
   rechts de link "Verwijderen", in de rode tekstkleur, minstens 44 px hoog. Hij gaat naar delete-comment.
12. Nieuw: delete-comment, "Opmerking verwijderen", naast add-comment. Een kopie van delete-round. "Annuleren" gaat naar
   round-with-others. De kop wordt: Opmerking verwijderen? De tekst wordt: "Ik ben er om 19:55." Daaronder: Je kunt dit
   niet terugdraaien. De rode knop heet "Verwijderen".

C. Zonder internet
13. Nieuw: calendar-offline, "Kalender — offline", naast calendar, en my-rounds-offline, "Mijn rondes — offline", naast
   my-rounds. Elk een kopie, met onder de bovenbalk dezelfde zwarte melding als op start-offline. Een ronde is geen link
   en heeft geen pijl. Op calendar-offline zijn de plus in een dagdeel en de knop "Ronde plannen" weg. Op
   my-rounds-offline is "Resultaat melden" grijs, zoals "Ik loop mee" op start-offline.

D. Mijn account
14. install-app: in stap 2, "Tik onderin op Delen", komt "Delen" in vet, zoals "Zet op beginscherm" en "Voeg toe". Het
   icoon ernaast blijft. De titel wordt "🔴 App op de telefoon · concept".

Voeg aan het eind elk nieuw scherm toe aan flow, met dezelfde pijlen als hierboven. Zet nergens "goedgekeurd": dat doe
ik zelf. Meld daarna in een tabel per bestand: nieuw of gewijzigd, de titel, de hoogte, en wat je niet kon doen. Voeg
voor docs/design/walker/mobile/README.md per nieuw scherm een regel toe: bestandsnaam, titel, "draft" en de hoogte.
````

### Schermen terug naar concept

Wat bij het bouwen bewust anders wordt dan de goedgekeurde afbeelding, staat hier, met de reden. Nog leeg.

### Keuzes en teksten

| Fase | Soort | Wat | Waarom en alternatief | Waar |
| --- | --- | --- | --- | --- |
