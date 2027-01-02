# Buurtpreventie v4 — Onderzoek & implementatieplan

Nov 15, 2026 · @Anke Heijnen

## Samenvatting

Buurtpreventie v4 wordt een Symfony 7.4 LTS-backend met een echte REST-API (`/api/v1`) en een MCP-server (`/mcp`) bovenop dezelfde use cases, plus een losse, buildless frontend die alleen die API gebruikt. Het domeinmodel en de structuur worden verbeterd; de data van bestaande v3-installaties gaat mee via een eenmalige conversie. Voor ontwikkeling, tests en demo's zijn er verzonnen voorbeelddata die met de tijd meegaan.

**Uitgangspunten** (gelden voor elke fase):

- PHP ≥ 8.4, Symfony 7.4 LTS, MySQL/MariaDB; geen Redis, geen workers, geen long-running processen.
- Draait op shared hosting, altijd in een eigen map, op een eigen subdomein (voorkeur) of in een pad, los van andere software zoals WordPress; ook zonder SSH en cron.
- Frontend praat uitsluitend met `/api/v1`; geen domeindata in Twig. Bruikbaar voor lopers van elk digitaal niveau, ook op oudere telefoons (iOS 15 en nieuwer).
- REST en MCP delen dezelfde use cases en Voters; MCP bevat geen eigen logica.
- Geen vereniging-specifieke naam, logo of tekst in de code: alles via instellingen.
- Licentie PolyForm Noncommercial 1.0.0; README in het Engels met een korte Nederlandse samenvatting; docs in het Engels, behalve de woordenlijst en de plannen; code, API, AGENTS.md, CLAUDE.md en alle map- en bestandsnamen in het Engels.
- Weinig afhankelijkheden, geen deprecations, tests vóór code, en overdraagbaar aan een andere ontwikkelaar (zie Overdraagbaarheid). Een beter domeinmodel gaat voor compatibiliteit met v3; data gaat over via conversie.

**Fasen en stand van de MVP** (bijgewerkt op 27 december 2026; details in Implementatieplan):

| Fase | Inhoud | Stand |
| --- | --- | --- |
| 0 | Basis: skelet, CI, docs, codescan | klaar, in `develop` |
| 1 | Domein, use cases, Voters, auditlog, database, voorbeelddata | klaar, in `develop`; T13 naar fase 6a |
| 2 | REST-API v1 met inloggen en API-tokens | klaar, in `develop` |
| 3 | Branding en configuratie | klaar, in `develop` |
| 4 | MCP-server | klaar, in `develop` |
| 5 | Frontend voor de loper, mobiel (Lit, PWA, WCAG 2.2 AA), in vijf delen | bezig |
| 5, deel 1 | Basis en proef met Lit: inloggen, Start, doodlopende schermen, velden in de API, kleurthema's (`docs/plans/phase-5.md`) | klaar, in `develop` |
| 5, deel 2 | Welkom en account, met Koppelingen en Spoed en contact (`docs/plans/phase-5-account.md`) | klaar, in `develop` |
| 5, deel 3a | Rondes bekijken en meelopen, Mijn rondes en kalender (`docs/plans/phase-5-rounds.md`) | plan in concept; Mijn rondes is goedgekeurd, de ronde en de kalender wachten op goedkeuring |
| 5, deel 3b | Afmelden, opmerking, resultaat, ronde plannen en wijzigen (`docs/plans/phase-5-round-actions.md`) | plan in concept; de schermen wachten op goedkeuring |
| 5, deel 4 | Offline en afronding (`docs/plans/phase-5-offline.md`) | plan in concept; alleen `calendar-offline` wacht op goedkeuring |
| 5b | Frontend voor coördinator, analist en beheerder | open |
| 5c | Frontend op tablet en desktop | open |
| 6a | Conversie v3 → v4 | open |
| 6b | Installeren en releasen | open; de mail over open rondes op een vast uur is klaar, in `develop`, en wacht op de scheduler |
| 6c | Bijwerken en onderhoud, en overdracht mogelijk maken; daarmee is de MVP klaar en begint de uitrol | open |

Nummering sinds 18 november 2026: tekst van vóór die datum in de taakplannen van fase 0 tot en met 4 noemt de conversie
fase 5b, installeren en releasen fase 6a, en bijwerken en onderhoud fase 6b; dat zijn 6a, 6b en 6c. Fase 5
is daar de hele frontend: 5, 5b en 5c. Latere tekst in die plannen gebruikt de nummers uit deze tabel.

**Uitbreidingen na de MVP** (extra functies, elk los aan of uit; volgorde en afweging in Uitbreidingen na de MVP):

| Uitbreiding | Inhoud | Stand |
| --- | --- | --- |
| U1 | Vast loopmaatje uitnodigen | open |
| U2 | iCal-feed met eigen rondes | open |
| U3 | Reageren op de terugmelding | open |
| U4 | Pushmeldingen | open |
| U5 | Statistieken voor analist | open |
| U6 | Offline terugmelden | open |
| U7 | Terugmelden met spraak | later |
| U8 | Vaste export voor politie en gemeente | later, nog uit te werken |
| U9 | Route en incidentkaart | open, opt-in per vereniging, na DPIA |
| U10 | OAuth voor MCP-clients | later |
| U11 | No-shows bijhouden | open, opt-in per vereniging |

**Klaar-afspraak voor elke taak** (naast het "Klaar als" per fase):

- Tests eerst geschreven en groen; PHPStan, PHPat en Mago schoon; geen nieuwe deprecations.
- Schrijvende acties laten een auditregel achter; rechten zitten in een Voter en in de matrixtest.
- Nieuwe teksten in `nl` en `en`; schermen getest met toetsenbord en op een smal scherm.
- Voorbeelddata en woordenlijst bijgewerkt waar het model veranderde.
- `docs/` bijgewerkt waar gedrag of beheer veranderde, plus een regel in `CHANGELOG.md`.
- Werkt met de verzonnen voorbeelddata; echte gegevens horen niet in de ontwikkeling.

## Huidige code

De huidige app is een nette maar monolithische Symfony 7.3-app (PHP 8.4, \~5.100 regels in `src/`) waarin Twig-pagina's, formulieren en een kleine JSON-"API" door elkaar lopen. Laatste commit: 28 mei 2026, MIT-licentie ([repo](https://github.com/zabuto/buurtpreventie-legacy)).

| Onderdeel | Wat er nu is | Knelpunt voor de vernieuwing |
| --- | --- | --- |
| Stack | Symfony 7.3, Doctrine ORM 3, Twig, AssetMapper, Bootstrap, eigen Zabuto Calendar (jQuery-plugin) | Frontend zit in Twig + jQuery; geen losse client |
| Entiteiten | `User`, `Round`, `RoundWalker`, `RoundResult`, `Result`, `MeetingPoint`, `Comment`; basisklasse met blame, timestamps en soft delete | Goed bruikbaar als basis; `Result` is eigenlijk een uitkomst-type (catalogus) |
| Rollen | `ROLE_MEMBER`, `ROLE_WALK`, `ROLE_COORDINATE`, `ROLE_ANALYST`, `ROLE_ADMIN`, `ROLE_SUPER_ADMIN` | Rechten zitten verspreid in controllers en templates (\~80 vermeldingen) |
| "API" | 8 routes onder `/api/*`, sessie-cookie | Niet REST, geen schema, geen tokens |
| Overige routes | \~40 Twig-routes: kalender, rondes, gelopen rondes, resultaten, leden, admin (gebruikers, startpunten, uitkomsten), account, wachtwoord-reset via token | Al deze schermen worden API + nieuwe frontend |
| Domeinlogica | `WalkService` (aanmelden, afmelden, resultaat, opmerking, minimumaantal lopers), `CalendarService`, `MailService` | Logica is herbruikbaar; mag naar een applicatielaag |
| Achtergrond | `app:reminder --days=1` (e-mailherinnering), Messenger; mail staat sinds de laatste commit op `sync` | Past bij shared hosting: cron + synchroon |
| Privacy | `User.permitted`: lid geeft wel/geen toestemming om contactgegevens te tonen; `User.credited` = certificaat | Moet in API-serialisatie per veld afgedwongen worden |
| Branding | Naam en afzender via `.env` (`APPLICATION_NAME`, `APPLICATION_EMAIL`); kleuren hardcoded in CSS/Twig, afbeeldingen in `public/images` | Logo, kleuren, teksten nog niet instelbaar |
| Hosting | Root-`.htaccess` herschrijft alles naar `public/` — al gebouwd voor shared hosting | Behouden |
| Kwaliteit | PHPStan, Rector en PHPUnit geconfigureerd, maar `tests/` bevat alleen `bootstrap.php` | Geen vangnet bij herbouw: tests eerst |

Conclusie: de domeinregels uit WalkService zijn de moeite waard om mee te nemen; model en structuur worden verbeterd (zie Domeinmodel en Codestructuur). De herbouw zit vooral in een echte API-laag, een losse frontend, tokens voor niet-browser-clients en een testbasis.

## Uitgangssituatie: hoe een loopgroep werkt

**Twee vormen van buurtpreventie.** Actieve buurtpreventie is de verzamelnaam voor bewoners die samen met gemeente en politie werken aan een veilige en leefbare wijk. Er zijn twee vormen. In een buurtpreventieteam, in dit plan loopgroep, lopen bewoners regelmatig door de wijk, meestal met z'n tweeën, 's avonds en herkenbaar aan een reflecterend hesje; ze letten op verdachte situaties, geven gebreken door zoals kapotte straatverlichting, en zijn ogen en oren voor de politie. Gemeente (wijkregisseur) en wijkagent zijn er vanaf de start bij betrokken. In WhatsApp-buurtpreventie (WABP) waarschuwen buren elkaar via een groep, vaak volgens de SAAR-methode. Deze app is alleen voor buurtpreventieteams; buurtsignalen blijven in de WhatsApp-groep (zie Spoedmeldingen hieronder).

Een buurtpreventie-loopgroep bestaat uit tientallen vrijwillige lopers met een of enkele coördinatoren, vaak in samenwerking met politie en gemeente. Lopers roosteren zichzelf in via de app. Een loper loopt nooit alleen; een ronde gaat pas door als er een loopmaatje bij is. Route en startpunt spreken de lopers onderling af.

**Wat de praktijk met v3 laat zien.** Het vinden van een loopmaatje is het knelpunt: een flink deel van de geplande rondes gaat niet door omdat er geen tweede loper is. Daarom krijgen open rondes in de app de meeste aandacht, en komen er later statistieken voor de analist in de app (uitbreiding U5).

Wat dat vraagt van de software:

- **Kleine schaal, weinig beheer.** Tientallen gebruikers, één of twee beheerders. Simpel installeren en bijwerken weegt zwaarder dan schaalbaarheid. Lopers verschillen sterk in digitale vaardigheid en gebruiken niet altijd een nieuw toestel; de app moet werken voor de minst ervaren loper.
- **Zelf inroosteren, altijd met loopmaatje.** Elke loper kan een ronde aanmaken. Die staat op "zoekt loopmaatje" tot een tweede loper zich aanmeldt. Het minimum (standaard 2, en nooit lager) is instelbaar, net als een maximum (standaard 7), zodat een groep niet te groot wordt. Een ronde zonder loopmaatje wordt niet gelopen en krijgt geen terugmelding.
- **Loopmaatjes vinden is de kern.** Rondes die een loopmaatje zoeken staan bovenaan. Lopers kunnen zich laten mailen over rondes die een loopmaatje zoeken, één keer per dag op een vast uur (later ook pushmelding). Wie zich afmeldt waardoor een ander alleen komt te staan, krijgt een waarschuwing, en de achterblijver krijgt bericht. Meldt de laatste loper zich af, dan vervalt de ronde (zoals in v3). Later kan een loper een vast loopmaatje gericht uitnodigen, als die dat zelf heeft toegestaan (uitbreiding U1).
- **Route en startpunt vrij.** Die spreken lopers onderling af. De app biedt een optioneel startpunt en opmerkingen bij de ronde, maar legt in de basis geen routes vast. Route opnemen en een pin bij een incident kan later als uitbreiding U9, alleen met toestemming van de loper.
- **Terugkoppeling na de ronde.** Uitkomst kiezen (geen bijzonderheden / bijzonderheden / incident) plus vrije notitie; dit is wat de coördinator doorgeeft aan politie en gemeente.
- **Spoedmeldingen horen niet in de app.** Acuut: 112. Openbare ruimte: 14 en het netnummer van de gemeente, of BuitenBeter. Buurtsignalen: de WhatsApp-groep. De app moet dit tonen (instelbare teksten), niet vervangen.
- **Altijd los van andere sites.** De app staat altijd in een eigen map of op een eigen subdomein, los van een eventuele website van de vereniging, zoals WordPress. Die mag op dezelfde hosting draaien, maar de twee delen geen map of database-tabellen; in een pad krijgt de andere software wel de inlogcookies van de app mee (zelfde origin), en dat is een keuze van de beheerder (dreigingsmodel N3). Voorkeur: een eigen subdomein (bijvoorbeeld `buurtpreventie.example.nl`); een pad zonder `/public` in de URL blijft ondersteund. Oude v3-URL's verwijzen door naar de nieuwe.
- **Privacy.** Contactgegevens van lopers alleen zichtbaar met toestemming (bestaat al) en een link naar het privacybeleid van de vereniging. Zie Privacy en AVG voor het volledige overzicht.

## Hosting: shared hosting

De app draait op gewone shared hosting. Die biedt moderne PHP, maar SSH en cron zitten niet in elk pakket, en soms alleen met beperkingen. De app moet dus ook zonder shell te installeren, bij te werken en te plannen zijn.

Gevolgen voor het ontwerp:

1. **Minimum PHP 8.4.29.** Gangbare shared hosting biedt 8.4, het krijgt security-updates tot eind 2028, en het houdt de latere stap naar Symfony 8.4 LTS klein. De oude app zit er al op. Elke eerdere 8.4-versie heeft een bekende kritieke kwetsbaarheid, waaronder PHP2Shell (CVE-2026-109618 en CVE-2026-109619), daarom 8.4.29 als ondergrens.
2. **Geen workers, geen long-running processen.** Geen Messenger: mail gaat direct uit, na het antwoord; geen Mercure, geen websockets, geen SSE-streams die minuten openstaan.
3. **Cron is optioneel.** Herinneringen draaien via `bin/console app:scheduler:run` als er cron is, en anders via een beveiligde URL (`POST /api/v1/system/tick` met geheime sleutel) die een externe dienst als cron-job.org aanroept. Een vertraging van uren is acceptabel voor een herinnering "morgen loop je".
4. **Installeren zonder SSH.** Een GitHub Release levert een kant-en-klare zip (met `vendor/`, de frontend en `.htaccess`). Migraties en de eerste beheerder kunnen via een eenmalige, met een token beveiligde web-installer; met SSH gewoon via `bin/console`.
5. **Pad of subdomein.** De bestaande root-`.htaccess` die naar `public/` herschrijft, blijft; de updater laat hem naar de actieve map `releases/<versie>/public/` wijzen. Op een eigen subdomein (de voorkeur en de standaard in de handleiding) wijst de documentroot naar de app-map, en stuurt dezelfde root-`.htaccess` door naar de actieve release; cookies staan dan los van andere sites op het domein. De installer waarschuwt als de map binnen de map van een andere applicatie staat (bijvoorbeeld een WordPress-installatie), omdat diens `.htaccess`-regels dan kunnen doorwerken. In een pad werkt `example.nl/buurtpreventie/` zonder `/public` in de URL.
6. **`Authorization`-header.** Apache/LiteSpeed met FastCGI stript die header vaak; `.htaccess` moet hem doorgeven (`CGIPassAuth On` of een `RewriteRule` met `E=HTTP_AUTHORIZATION`). Zonder dit werken API-tokens en MCP niet.

**HTTPS en certificaat.** De app werkt alleen via HTTPS: veilige cookies, de service worker en de link in een uitnodiging vereisen het, en de installer weigert zonder. Een nieuw subdomein heeft dus eerst een eigen certificaat nodig. Veel hosters bieden gratis Let's Encrypt in het hostingpaneel, per subdomein aan te zetten en automatisch verlengd. Daarnaast stuurt de app `http://` door naar `https://`. De handleiding beschrijft de volgorde: subdomein aanmaken, DNS laten wijzen, certificaat aanvragen, en pas daarna installeren. Onderhoud waarschuwt als het certificaat binnen 14 dagen verloopt.

## Afhankelijkheden: tijdtrigger, e-mail en externe diensten

Alles wat op een vast moment moet gebeuren, zoals de herinnering de dag vooraf, heeft een tijdtrigger nodig. Alles wat een lid zelf in gang zet, zoals afmelden, werkt direct tijdens dat verzoek en heeft alleen e-mail nodig.

**Twee manieren om de tijdtrigger te geven.** De app gebruikt de beste die er is:

1. **Cron op de server** (`bin/console app:scheduler:run`, elke 15 minuten): stipt, ook 's nachts.
2. **Externe tick:** een dienst als cron-job.org roept elke 15 minuten `POST /api/v1/system/tick` aan, met een geheime sleutel.

**De cronregel.** Updates komen in een nieuwe releasemap, dus cron roept niet een releasemap aan maar een vast script in de app-map, `bin/scheduler.php`, dat zelf de actieve release kiest. Het scherm Onderhoud toont de precieze regel om over te nemen, inclusief het pad naar PHP 8.4 op die server; de laatste run laat daarna zien of het werkt. Je maakt de taak aan in het hostingpaneel; met `>/dev/null 2>&1` aan het eind komt er niet bij elke run een mail. Voorbeeld voor een subdomein, elke 15 minuten (`*/15 * * * *`):

```text
cd /home/<gebruiker>/domains/buurtpreventie.example.nl && <pad-naar-php-8.4> bin/scheduler.php >/dev/null 2>&1
```

Taken meeliften op gewone verzoeken van lopers gebeurt bewust niet: dat zou de app voor hen trager maken. Is er geen cron en geen externe tick, dan worden er **geen herinneringen** verstuurd en ruimt de app niet vanzelf op; de beheerder kan dan opruimen met de knop "Nu opruimen" in Onderhoud. Onderhoud toont welke trigger actief is en wanneer de laatste run was, en meldt het als er 24 uur geen run is geweest.

**Welke functie hangt waarvan af.**

| Functie | Tijdtrigger | E-mail (SMTP) | Andere externe dienst | Zonder die afhankelijkheid |
| --- | --- | --- | --- | --- |
| Herinnering de dag vooraf, met "nog geen loopmaatje" | ja | ja | — | Geen herinnering; de ronde staat wel in de app |
| Mail over rondes die een loopmaatje zoeken | ja, op het ingestelde uur | ja | — | Geen mail; de ronde staat wel in de app |
| Mail "je loopmaatje heeft zich afgemeld" | nee, direct | ja | — | Alleen zichtbaar in de app |
| Uitnodiging, inlogcode | nee, direct | ja | — | De beheerder ziet de link van de uitnodiging in het beheerscherm, alleen na een recente aanmelding en voor een lid dat nog nooit inlogde, en geeft hem zelf door; zonder mail logt een lid alleen met een wachtwoord in |
| Opruimen volgens bewaartermijnen (auditlog, routes) | ja | — | — | Beheerder ruimt op met de knop Nu opruimen; anders blijven gegevens langer staan dan de privacyverklaring belooft |
| Dagelijkse controle op updates en beveiligingsadviezen | ja | ja (melding) | GitHub, Packagist | Geen melding; Onderhoud controleert wel als de beheerder het scherm opent |
| Update installeren | alleen voor een beveiligingspatch die vanzelf gaat | ja (melding) | GitHub (download) | Zonder tijdtrigger met de knop Bijwerken; anders handmatig via FTP volgens `docs/admin-guide/` |
| Pushmelding (uitbreiding U4) | ja | — | Pushdiensten van Apple, Google, Mozilla | Alleen e-mail |
| Kaart (uitbreiding U9) | — | — | PDOK of OpenStreetMap, vanuit de browser | Geen kaart; terugmelden werkt gewoon |
| Controle op uitgelekte wachtwoorden (later, standaard uit) | nee, direct | — | Have I Been Pwned of een andere dienst | Alleen de lijst met veelgebruikte wachtwoorden in de repo |

Aanmelden, afmelden, terugmelden, kalender, auditlog, API en MCP hangen van geen van deze af.

**E-mail.** De app verstuurt via de SMTP-server van de eigen hosting of een externe mailservice (instelling `MAILER_DSN`). Zonder SPF- en DKIM-records voor het afzenderdomein komen mails vaak in de spam; de handleiding beschrijft dat per host. DMARC raden we aan: net als SPF is het een TXT-record in de DNS, dus waar SPF kan, kan DMARC ook (begin met `p=none`). Wat op budget hosting kan ontbreken is DKIM, want dat moet de mailserver van de host ondertekenen. Onderhoud heeft een knop "Testmail sturen" en toont de laatste verzonden mail en de laatste fout.

**Voorbeeld.** De app verstuurt via de mailserver van de eigen hosting, met een apart mailadres voor de app (bijvoorbeeld `buurtpreventie@example.nl`). Server, poort en beveiliging staan in de handleiding van de hoster; meestal poort 587 met STARTTLS, en de gebruikersnaam is het volledige mailadres. In `.env.local` of `.env.local.php` wordt dat:

```text
MAILER_DSN=smtp://buurtpreventie%40example.nl:WACHTWOORD@mail.example.nl:587
```

Het `@` in de gebruikersnaam wordt `%40`; bij poort 465 begint de regel met `smtps://`. Na installatie: testmail sturen vanuit Onderhoud, en controleren of SPF, DKIM en DMARC voor het domein goed staan.

**Privacy per externe dienst.** Alles hieronder hoort in de privacyverklaring van de vereniging; het voorstel in `docs/privacy/` (fase 6c) noemt het.

| Dienst | Welke gegevens gaan erheen | Risico | Maatregel |
| --- | --- | --- | --- |
| Externe tick (bv. cron-job.org) | Adres van de app en de geheime sleutel; geen persoonsgegevens | Gelekte sleutel: iemand start de tick vaker | Sleutel alleen voor de tick, rate limit, in Onderhoud te vervangen; kies een dienst in de EU |
| E-mail (SMTP) | E-mailadressen, namen, datum en tijd van rondes in de mailtekst | Persoonsgegevens bij een derde partij | Bij voorkeur de mailserver van de eigen hosting (valt onder de afspraken met de hoster); een externe maildienst alleen met verwerkersovereenkomst en servers in de EU; mails zonder telefoonnummers en zonder notities van terugmeldingen |
| GitHub (releases) | IP-adres van de server en de versie van de app | Verwaarloosbaar; geen gegevens van leden | Geen |
| Packagist (beveiligingsadviezen) | IP-adres van de server en de lijst met geïnstalleerde pakketten | Verwaarloosbaar; geen gegevens van leden | Geen |
| Pushdiensten van Apple, Google, Mozilla (uitbreiding U4) | Apparaatadres en tijdstip; de inhoud is versleuteld | De dienst ziet dát iemand een melding krijgt, en wanneer | Alleen als het lid het aanzet; korte tekst zonder namen ("Je loopt morgen om 20:00") |
| Kaartondergrond PDOK of OpenStreetMap (uitbreiding U9) | IP-adres van de browser en welk kaartgebied wordt bekeken | Laat zien welk gebied iemand bekijkt | PDOK (Nederlandse overheid) als standaard; nooit lopergegevens in de kaartverzoeken |
| AI-client via MCP | Wat de tools teruggeven: rondes, weergavenamen van lopers, uitkomsten en aantallen; geen notities, opmerkingen of contactgegevens (besloten op 17 november 2026, fase 4) | Gegevens bij de AI-aanbieder die het lid zelf kiest | MCP standaard uit en per rol of per lid open te zetten, dataminimalisatie (zie MCP-server), token per lid in te trekken |
| Controle op uitgelekte wachtwoorden, Have I Been Pwned of een andere dienst na onderzoek (later) | Bij Have I Been Pwned de eerste 5 tekens van de SHA-1-hash van het nieuwe wachtwoord en het IP-adres van de server; nooit het wachtwoord, de naam of het e-mailadres | De dienst ziet dat er op dat moment een wachtwoord wordt ingesteld, niet welk | Standaard uit, per vereniging aan te zetten; een onbereikbare dienst blokkeert niemand; zonder de dienst weigert de app wel de wachtwoorden uit de lijst in de repo |
| Spraakherkenning in de browser (uitbreiding U7) | De gesproken tekst van de terugmelding | De browsermaker (bij Chrome Google, bij Safari Apple) verwerkt de spraak | Opt-in per vereniging en per lid, melding vooraf, geen opnames op de server; dicteren via het toetsenbord als alternatief |

## Licentie

Gekozen: de nieuwe versie verschijnt onder **PolyForm Noncommercial 1.0.0**, net als [apps-script-event-listings](https://github.com/zabuto/apps-script-event-listings), met dezelfde `Required Notice:`-regel en dezelfde README-tekst over "as is, geen support".

- **Wat de licentie doet.** Gebruiken, wijzigen en delen mag voor elk niet-commercieel doel, ook door goede doelen, onderwijs, overheid en vergelijkbare organisaties; commercieel gebruik niet. Wie het doorgeeft, geeft de voorwaarden en de `Required Notice:`-regel mee ([licentietekst](https://polyformproject.org/licenses/noncommercial/1.0.0)).
- **Overgang van MIT.** De huidige repo is MIT, met dezelfde auteur als rechthebbende. Die mag nieuwe versies onder een andere licentie uitbrengen; bestaande MIT-versies blijven MIT. Leg dit vast met een tag (`v3-mit-final`) en een regel in de README.
- **Afhankelijkheden.** Symfony en Doctrine zijn MIT, de MCP SDK MIT/Apache 2.0; dat combineert met PolyForm NC voor de eigen code, mits hun licentieteksten in `vendor/` meekomen.
- **Let op de term "open source".** PolyForm NC is source-available, geen OSI-licentie. Spreek in de README van "free to use for non-commercial purposes", in de Nederlandse samenvatting "vrij te gebruiken voor niet-commerciële doelen".
- **Bewonersverenigingen.** Een vereniging zonder winstoogmerk die het voor haar leden inzet, valt naar de geest onder niet-commercieel gebruik. Een expliciete zin in de README ("intended for neighbourhood and residents' associations", in de samenvatting "bedoeld voor buurt- en bewonersverenigingen") voorkomt twijfel. Dit is geen juridisch advies.

## API en MCP in Symfony

Keuze: **Symfony 7.4 LTS op PHP 8.4, gewone controllers met invoerklassen, en de officiële MCP SDK via `symfony/mcp-bundle` in stateless HTTP-modus.**

**Symfony-versie.** 7.4 LTS krijgt bugfixes tot november 2028 en security-fixes tot november 2029 ([Symfony](https://symfony.com/blog/symfony-8-0-reaches-its-end-of-maintenance)). Voor een vrijwilligersproject betekent dat één grote upgrade in drie jaar in plaats van één per half jaar. Het project wordt gebouwd zonder deprecations, zodat de overstap naar 8.4 LTS (verwacht november 2027) klein blijft; die staat gepland in 2028, ruim vóór het einde van de 7.4-bugfixes. De oude app draait op 7.3.

**API-laag.** Gewone Symfony-controllers in de use-case-mappen, met invoerklassen via `#[MapRequestPayload]`, de Validator, en OpenAPI via NelmioApiDocBundle. De kern van dit domein zijn acties zoals aanmelden en terugmelden, geen CRUD; één controller per use case past daar precies bij.

**MCP SDK.** De officiële PHP SDK (`mcp/sdk`) is gebouwd door de PHP Foundation en Symfony; laatste versie 0.9.0 van 18 oktober 2026, nog "experimental" en op weg naar 1.0 ([Packagist](https://packagist.org/packages/mcp/sdk), [repo](https://github.com/modelcontextprotocol/php-sdk)). Nieuwe bijdragen vallen onder Apache 2.0, oudere code onder MIT. `symfony/mcp-bundle` (MIT) koppelt hem aan Symfony: tools, prompts, resources en resource templates, over HTTP of STDIO ([bundle](https://github.com/symfony/mcp-bundle)).

**Waarom dit op shared hosting werkt.** Protocolrevisie `2026-07-28` schrapt de handshake en sessies: elk verzoek bevat alles wat de server nodig heeft. Daardoor kan elk PHP-proces elk verzoek afhandelen, zonder gedeelde staat ([protocolversies](https://github.com/modelcontextprotocol/php-sdk/blob/main/docs/protocol-versions.md)). Oudere clients (handshake-tijdperk) kunnen ook zonder sessies, of met de `FileSessionStore` op schijf; geen Redis nodig.

**Autorisatie.** De SDK is alleen *resource server*: hij valideert bearer-tokens, publiceert Protected Resource Metadata (RFC 9728) en dwingt scopes af. Tokens uitgeven (OAuth-autorisatieserver, client-registratie) doet hij bewust niet ([autorisatie](https://github.com/modelcontextprotocol/php-sdk/blob/main/docs/run/authorization.md)). Gevolg voor dit project:

- **Vanaf fase 2:** persoonlijke API-tokens die een lid of beheerder zelf aanmaakt, gecontroleerd door de Symfony-firewall vóór de MCP-route. Werkt met clients die een eigen `Authorization`-header toestaan (bv. Claude Code, Claude Desktop-config, de MCP Inspector).
- **Later, optioneel (uitbreiding U10):** een eigen OAuth 2.1-autorisatieserver (authorization code + PKCE) voor clients die alleen OAuth doen. Dat is extra code en extra beveiligingsrisico; komt als latere uitbreiding, per vereniging aan of uit te zetten.

## Architectuur

Eén Symfony-app met drie ingangen (REST, MCP, scheduler) die allemaal via dezelfde applicatielaag gaan; de frontend is een losse map met statische bestanden die alleen de API aanroept.

De applicatielaag is het hart: een regel als "minimaal twee lopers" of "alleen eigen melding verwijderen" staat daar één keer, en geldt dus voor browser, AI-client en cron tegelijk.

**Waarom buildless.** Geen Node-toolchain bij installeren of bijwerken, net als in je andere projecten. Lit draait als één gevendord bestand (lit-core.min.js) via relatieve imports, zonder importmap; de release-workflow kopieert `frontend/` naar `public/app/`.

**Lit, met een evaluatiemoment.** Lit is de keuze voor v4, ook al heeft de ontwikkelaar er nog weinig ervaring mee. Fase 5 begint daarom met een proef van één scherm. De proef beviel, dus de app gaat verder met Lit ([ADR 0010](../adr/0010-lit-frontend.md)). Blijkt Lit later toch lastig, dan kan een latere versie overstappen, bijvoorbeeld naar Preact met htm, zonder gevolgen voor API, MCP of backend: de frontend staat volledig los.

## Codestructuur

De backend is een modulaire monoliet: elke module staat direct onder `src/` en heeft dezelfde drie mappen (`Domain`, `UseCase`, `Infrastructure`). Elke use case heeft één eigen map met invoer, handler, REST-controller en MCP-tool. De frontend staat los in `frontend/` en praat alleen met de API.

**Modules.**

| Module | Gaat over |
| --- | --- |
| `Patrol` | Rondes, aanmelden, loopmaatjes, terugmelden, herinneringen en de mail over open rondes (de kern) |
| `Membership` | Leden, rollen, toestemming, certificaat |
| `Identity` | Inloggen (wachtwoord, code per mail, uitnodiging), wachtwoorden, API-tokens |
| `Audit` | Auditlog vastleggen en tonen |
| `Settings` | Branding en teksten |
| `SampleData` | Voorbeelddata laden (alleen in `dev` en `test`) |
| `Maintenance` | Gezondheidscheck en API-beschrijving; gepland: updates, installer, conversie uit v3 |

`Shared` is geen module: het bevat algemene bouwstenen, zoals klok, ID's en foutafhandeling (`problem+json`).

**Binnen elke module.**

- **`Domain/`**: entiteiten, value objects, regels (zoals `StaffingRule`) en repository-interfaces. Gewone PHP zonder HTTP of MCP, dus alle domeinregels zijn in milliseconden te testen met in-memory repositories.
- **`UseCase/<Naam>/`**: tot vijf bestanden met vaste namen; alleen de invoerklasse en de handler zijn verplicht, de andere drie komen erbij als de use case ze nodig heeft. De invoerklasse (`SignUpForRound`, met Validator-regels) is het contract. De `…Handler` regelt rechten, regels en auditlog. De `…Controller` (REST) en `…Tool` (MCP) zijn dunne adapters: invoer omzetten, handler aanroepen, uitvoer teruggeven. De uitvoer staat in `…Output`, zonder entiteiten. Een pariteitstest controleert per use case dat beide dezelfde handler met dezelfde invoer aanroepen.
- **`Infrastructure/`**: Doctrine-repositories, e-mail, Symfony-koppelingen zoals authenticators, console-commando's.
- **Tussen modules** alleen via elkaars use cases of interfaces in `Shared\Domain`, bijvoorbeeld `Patrol` haalt een lopernaam op via `Shared\Domain\MemberDirectory`, nooit via diens entiteiten.

```text
buurtpreventie/
  src/                              backend (PHP, Symfony)
    Patrol/
      Domain/                       Round, Participation, RoundReport, Outcome,
                                    MeetingPoint, RoundComment, StaffingRule,
                                    RoundRepository (interface)
      UseCase/
        SignUpForRound/
          SignUpForRound.php        invoer + validatie (contract)
          SignUpForRoundHandler.php rechten, regels, auditlog
          SignUpForRoundController.php  REST: PUT /api/v1/rounds/{id}/walkers/me
          SignUpForRoundTool.php    MCP: sign_up_for_round
        WithdrawFromRound/
        CreateRound/
        ReportRoundResult/
        ListRounds/
        FindStaffingGaps/
      Infrastructure/               Doctrine-repositories, e-mail
    Membership/                     Domain/  UseCase/  Infrastructure/
    Identity/                       Domain/  UseCase/  Infrastructure/
    Audit/                          Domain/  UseCase/  Infrastructure/
    Settings/                       Domain/  UseCase/  Infrastructure/
    Maintenance/                    Domain/  UseCase/  Infrastructure/
    SampleData/                     Domain/  UseCase/  Infrastructure/
    Shared/                         klok, ID's, problem+json (geen module)
    Kernel.php
  frontend/                         buildless app: index.html, Lit, CSS, i18n/
  templates/                        alleen e-mails en installer
  public/                           index.php; app/ = link naar frontend/, bij release een kopie
  config/  migrations/  bin/
  tests/                            zelfde mappen als src/, plus onder meer Frontend/ en
                                    browser/ (Playwright)
  docs/                             architecture, adr/, glossary, admin-guide/, user-guide/
```

Een test (`ModuleStructureTest`) bewaakt dit: elke map direct onder `src/` behalve `Shared` is een module met dezelfde drie submappen.

**Grenzen bewaakt in CI** met [PHPat](https://www.phpat.dev/getting-started/), een PHPStan-extensie, dus geen extra tool. Elke regel heeft een `because()`-tekst die naar `docs/architecture.md` verwijst:

1. `*\Domain` hangt alleen af van het eigen `Domain`, `Shared\Domain`, de mapping-attributen en collecties van Doctrine, en Symfony Uid.
2. Invoerklassen en handlers hangen niet af van Symfony HttpFoundation, het MCP SDK of `*\Infrastructure`.
3. `*Controller` en `*Tool` roepen alleen de handler uit hun eigen map aan; geen Doctrine, en geen entiteiten in de uitvoer.
4. Een module gebruikt een andere module alleen via diens `UseCase`-handlers, of via een interface in `Shared\Domain` die een module implementeert (zoals `AuditTrail`).
5. Twig alleen voor e-mails en de installer; de backend rendert geen schermen.
6. De frontend roept alleen endpoints aan die in de OpenAPI-spec staan (contracttest in CI).

## Overdraagbaarheid

Welke codestructuur het ook wordt: het project moet over te dragen zijn aan een andere ontwikkelaar. Doel: een PHP/Symfony-ontwikkelaar vindt binnen een uur de weg, en levert binnen een dag een eerste wijziging op.

**Code en kennis.**

1. **`docs/architecture.md`** legt de gekozen structuur uit met één volledig uitgewerkt voorbeeld, plus een recept "nieuwe functie toevoegen" in een paar stappen.
2. **Beslisnotities (ADR's)** in `docs/adr/` voor elke grote keuze: structuur, Symfony 7.4 LTS en de route naar 8.4 LTS, licentie, afhankelijkheden, database, inloggen, auditketen, MCP, lettertype en de buildless frontend met Lit. Een opvolger begrijpt waarom, en kan een keuze bewust herzien.
3. **Generators of sjablonen** voor terugkerende code, zodat nieuwe code vanzelf het patroon volgt (bij de huidige structuur: `symfony console app:make:use-case`).
4. **Bewaking die uitlegt:** architectuurregels en CI-controles zeggen in hun foutmelding waarom ze bestaan en waar de uitleg staat.
5. **Vaste namen en `docs/glossary.md`**, zodat Nederlandse begrippen en codenamen eenduidig gekoppeld zijn.
6. **`AGENTS.md` en `CLAUDE.md`** met dezelfde regels, ook voor opvolgers die met AI-tools werken.
7. **Eén commando om te starten en één om te testen:** lokale omgeving met voorbeelddata (fixtures), beschreven in `docs/getting-started.md`.

**Toegang en beheer.**

1. **`docs/operations.md`** beschrijft wat er buiten de code bestaat: GitHub-repo, releases en Dependabot, hostingaccounts, DNS/subdomein, cron of tick, back-ups. Hosting, cron of tick en releases komen erin met fase 6b, back-ups en overdracht met fase 6c.
2. **Eigendom van de repo en overdracht via een fork.** De oorspronkelijke ontwikkelaar blijft de enige eigenaar van de GitHub-repo en van de sleutel waarmee releases worden ondertekend. Neemt iemand anders het project over, dan gaat dat zo:
   - De opvolger maakt een fork; de licentie (PolyForm NC met de `Required Notice:`-regel) gaat mee.
   - De opvolger maakt een eigen ondertekeningssleutel en zet CI, Dependabot en releases in de fork aan.
   - De oorspronkelijke ontwikkelaar brengt één laatste, ondertekende **overdrachtsrelease** uit. Die zet in elke installatie de updatebron om naar de fork en voegt de publieke sleutel van de opvolger toe. Webbeheerders hoeven daarvoor alleen op Bijwerken te klikken.
   - De oorspronkelijke repo wordt gearchiveerd (alleen-lezen), met bovenaan de README een verwijzing naar de fork.

   Is de oorspronkelijke ontwikkelaar onbereikbaar, dan kan een beheerder in Onderhoud zelf een andere updatebron en sleutel instellen: alleen na bevestigen met een code per mail, met een duidelijke waarschuwing, en vastgelegd in het auditlog. `docs/operations.md` beschrijft vanaf fase 6c beide routes.
3. **Geheimen nooit in de repo;** wel een lijst welke geheimen er zijn en waar ze staan.

**Toets (optioneel, zodra een overdracht aan de orde is):** Claude Code volgt in een lege map, zonder voorkennis, `docs/getting-started.md` en voegt één kleine functie toe. Wat onduidelijk blijkt, wordt herschreven.

## Voorbeelddata (fixtures)

Het project krijgt verzonnen voorbeelddata die altijd actueel ogen: alle datums worden bij het laden berekend vanaf vandaag, zodat de kalender nooit leeg of verouderd is. Ze dienen voor lokale ontwikkeling, tests en schermafbeeldingen in de handleidingen.

**Wat erin zit (set `demo`).**

- **Een verzonnen vereniging** "Buurtpreventie Voorbeeldwijk" met neutrale branding, een paar startpunten en de standaarduitkomsten.
- **Hooguit 20 leden** met elke rol (vooral lopers; hooguit drie leden met een andere rol: één coördinator die ook loopt, en één analist en één beheerder die niet per se lopen), wisselende toestemming voor contactgegevens, een gedeactiveerd lid, een gewist lid in de historie en een lid met een API-token. Alleen adressen op `example.org` en verzonnen telefoonnummers.
- **Rondes van drie maanden terug tot zes weken vooruit**, met het patroon uit de echte loopschema's: vooral avonden, soms ochtend of middag, ruim een kwart zonder loopmaatje, soms een volle ronde, af en toe een incident, terugmeldingen bij gelopen rondes en een paar zonder.
- **Auditlog-regels** die bij die rondes passen, zodat het scherm Auditlog meteen iets laat zien.

**Andere sets.**

| Set | Voor | Inhoud |
| --- | --- | --- |
| `demo` | Ontwikkelen, schermafbeeldingen | Zie hierboven |
| `test` | Automatische tests | Minimaal; elke test bouwt zelf wat hij nodig heeft |
| `edge` | Lastige gevallen | Ronde rond de zomer-/wintertijdwissel, laatste loper die zich afmeldt, verwijderd lid in de historie, lid zonder toestemming, ronde net onder het minimum, ronde op het maximum, twee leden met dezelfde naam en een eigen weergavenaam |
| `v3` | Test van de conversie | Een kleine, verzonnen v3-database, nooit echte data |

**Zo blijven ze bruikbaar.**

- **Gebouwd via dezelfde use cases** als de app (`CreateRound`, `SignUpForRound`, …), niet door rechtstreeks in de database te schrijven. Verandert een regel of het model, dan gaan de fixtures mee of falen ze meteen.
- **Vaste startwaarde voor het toeval** (seed), dus elke keer dezelfde mensen en hetzelfde patroon; alleen de datums schuiven mee met vandaag. Tests zetten de klok vast met Symfony Clock.
- **CI laadt elke set** en doet een korte rooktest; zo merkt niemand pas bij een demo dat de voorbeelddata stuk zijn.
- **Eén commando:** `symfony console app:fixtures:load demo`, ook onderdeel van het startcommando uit `docs/getting-started.md`.
- **Nooit in productie:** `src/SampleData/` staat met `export-ignore` in `.gitattributes`, dus niet in `git archive` en niet in de release-zip; `tests/Release/ReleaseArchiveTest.php` bewaakt dat. Ook een proefinstallatie begint leeg: zonder SSH kan voorbeelddata alleen via de web-installer, en dan zou een knop die de database leegmaakt in elke release zitten. De schermafbeeldingen in de handleiding laten zien hoe een volle kalender eruitziet.
- **Gebruik `doctrine/data-fixtures`** (de bibliotheek onder de bundle uit v3) met een eigen commando en kleine factories per module, alleen als dev-afhankelijkheid; de bundle voegt alleen toe wat dit project niet gebruikt.

## Frontend: PWA, responsive en toegankelijk

De frontend ís de PWA: dezelfde app krijgt een manifest en een service worker, zodat lopers hem vanuit de browser op hun beginscherm zetten. Geen aparte app, geen app store, één codebase.

**Wat de PWA hier oplevert.**

| Onderdeel | Wat de loper merkt | Fase of uitbreiding |
| --- | --- | --- |
| Installeerbaar | Eigen naam, icoon en kleur van de vereniging op het beginscherm, opent zonder browserbalk; de uitleg staat bij Mijn account, onder App op de telefoon (`docs/plans/phase-5.md`, beslissing 73) | 5 |
| App-shell in cache | Opent direct, ook bij slecht bereik | 5 |
| Offline lezen | Laatst opgehaalde rondes en eigen aanmeldingen zichtbaar, met duidelijke melding "offline" | 5 |
| Offline terugmelden | Terugmelding gaat in een wachtrij en wordt verstuurd zodra er bereik is | U6 |
| Pushmelding als herinnering | Naast de e-mail, alleen als het lid dat aanzet | U4 |

**Regels voor de service worker.**

- Cachet de app-shell en alleen de eigen rondegegevens; nooit ledenlijsten, contactgegevens, beheer of auth-verzoeken. Bij uitloggen wordt de cache gewist.
- Staat in de map van de app (`app/sw.js`, bv. `/buurtpreventie/app/sw.js`) zodat zijn scope de hele app dekt; `start_url` en `scope` in het manifest komen uit de configuratie. Zo werkt het ook in een submap.
- Een nieuwe versie meldt zich met "Nieuwe versie beschikbaar, vernieuwen"; nooit stil halverwege een formulier.
- Draait niet op iOS 15: offline is daar zonder toestel niet te testen, en een kapotte service worker kan een oude versie vasthouden. De app werkt daar als gewone website.

**Responsive.**

- Mobiel eerst; bruikbaar vanaf 320 px breed en bij 400% zoom zonder horizontaal scrollen.
- De kalender toont op een telefoon een week, met een rij per dag en de drie dagdelen ernaast, of een lijst. Vanaf 900 px breed toont Kalender dezelfde week met de dagen als kolommen, en heeft Start een maandkalender (Kalender (loopschema)). Zeven kolommen op 360 px zijn niet te lezen of aan te tikken.
- Tikdoelen minstens 44 × 44 px (WCAG vraagt 24), knoppen voor de hoofdacties 52 px hoog.
- Volgt systeeminstellingen: donkere modus en minder beweging.

**Kalender (loopschema).** De v3-kalender toont per dag drie dagdelen naast elkaar: ochtend, middag, avond. Een dagdeel is groen als een ronde daar genoeg lopers heeft, lichtrood als die nog een loopmaatje zoekt. Na afloop kleurt het dagnummer groen (geen incidenten), rood (incident) of grijs (geen terugmelding); geel betekent dat je zelf meeloopt. v4 houdt die informatie, maar maakt hem leesbaar zonder kleur:

- **"Loopmaatje nodig" op Start**: de komende open rondes met datum, tijd en wie al loopt, plus de knop "Ik loop mee". Een ronde van vandaag staat vooraan met het label "Vandaag", want die kan na de mail van die dag gepland zijn. Dit is het belangrijkste blok van de app.
- **Per ronde een regel in tekst**: "Avond 20:00 · 2 lopers" of "Avond 21:00 · zoekt loopmaatje", met een icoon; kleur komt erbij, niet in plaats van.
- **Na afloop**: "Gelopen, geen bijzonderheden", "Gelopen, met opmerkingen", "Incident gemeld" of "Nog niet gemeld"; "Niet gelopen" als er geen loopmaatje was en "Afgelast" voor een geannuleerde ronde (`docs/plans/phase-5.md`, beslissingen 54 en 62).
- **Eigen rondes** krijgen "Je loopt mee" en vallen op zonder geel als enige signaal.
- **Telefoon**: een week met drie dagdelen per dag, met een plus in een dagdeel om daar een ronde te plannen, of een lijst met alleen de dagen waarop iets gepland staat. **Breed scherm**: een week in Kalender en een maand op Start, elk met een eigen doel; zie hieronder.
- **Ronde toevoegen**: dag, tijd, en optioneel startpunt en opmerking ("start bij de school, route via het park"); een routekaart volgt eventueel in uitbreiding U9.

**Kalender op desktop** (fase 5c, vanaf 900 px breed). Het doel is plannen en meedoen: hier zie je de rondes zelf en doe je er iets mee.

- **Periode**: één week, met knoppen voor de vorige en de volgende week. De kop is "16 – 22 november" met "Week 47 · deze week".
- **Raster**: dagen als kolommen (Ma t/m Zo), dagdelen als rijen (Ochtend, Middag, Avond).
- **Per ronde een blok** met icoon, tijd, status in tekst en namen: "20:00 · Niet gelopen · Joost".
- **Lege dagdelen** in de toekomst hebben een plus: Ronde plannen voor die dag en dat dagdeel. Lege dagdelen die voorbij zijn, zijn grijs en hebben geen plus.
- **Bovenaan** staan de schakelaar Week/Lijst en de knop Ronde plannen.
- **Legenda**: KOMENDE RONDES (Jij loopt mee, Loopmaatje nodig, Genoeg lopers je kunt mee, Vol) en EERDERE RONDES (Gelopen, Incident gemeld, Nog niet gemeld, Niet gelopen, Afgelast). Vorige week toont alleen de legenda voor rondes die voorbij zijn, volgende week alleen die voor komende rondes.
- **Vandaag** heeft een lichte achtergrond in de themakleur en een rondje om het dagnummer. Dagnummers die voorbij zijn, zijn grijs.
- **Geen zijblok**: de kalender gebruikt de volle breedte.
- **Een schermlezer leest per dag voor** (ochtend, middag, avond), net als op een telefoon. Elke dag is een groep met een naam, zoals "Vandaag, donderdag 19 november". De zichtbare kolommen komen uit CSS (subgrid), niet uit de volgorde in de HTML.
- **Een browser zonder subgrid** (Safari ouder dan 16; de app ondersteunt Safari vanaf 15.0) toont ook op een breed scherm de mobiele kalender, met `@supports`.
- **Onder 900 px breed** toont de app de mobiele kalender: dagen als rijen, dagdelen als kolommen.

**Maandkalender op Start** (fase 5c, desktop). Het doel is in één oogopslag zien hoe de maand loopt. Hij doet denken aan het Loopschema uit v3.

- **Periode**: één maand, met knoppen voor de vorige en de volgende maand.
- **Per dag** alleen het dagnummer, met daaronder een teken per ronde in de kleur van de status uit de weekkalender. Elke status heeft een eigen vorm of icoon, ook in de legenda, zodat een loper die kleuren slecht ziet hem herkent. Geen tijden, namen of knoppen.
- **Kleuren in de legenda**: groen is gelopen of genoeg lopers, oranje is melden of loopmaatje nodig, rood is incident, grijs is niet gelopen, afgelast of vol, en de themakleur is jij loopt mee.
- **Een dag aanklikken** opent de week van die dag in Kalender. Onderaan staat de link "Naar de kalender".
- **Plannen en meelopen** kan hier niet. Dat doe je in Kalender, of via Loopmaatje nodig op Start.
- **Elke dag heeft een `aria-label`** met alles wat er die dag is, bijvoorbeeld "vrijdag 13 november: incident gemeld". Een schermlezer leest dat voor.
- **Vandaag** heeft hetzelfde rondje en dezelfde lichte achtergrond als in Kalender.

**Start op desktop** (fase 5c) is een dashboard. Links staan Je volgende ronde, Nog te doen en Loopmaatje nodig, rechts de maandkalender. Op een telefoon heeft Start (nog) geen maandkalender.

De week en de maand gebruiken allebei `ListRounds`. Een maand valt binnen de grens van 93 dagen.

**Voor elke loper, ook met een oudere telefoon.** Lopers verschillen sterk in digitale vaardigheid, en niet iedereen heeft het nieuwste toestel. De app wordt ontworpen voor de minst ervaren loper.

| Toestel | Afspraak |
| --- | --- |
| iPhone / iPad | Safari op iOS/iPadOS 15 en nieuwer, dus ook iPhone 6s, 7 en SE (1e generatie), die niet verder komen dan iOS 15. Installeren en offline pas vanaf iOS 16.4; op iOS 15 werkt de app online |
| Android | Chrome of Samsung Internet van de laatste twee jaar, ook op goedkope toestellen |
| Computer | Actuele Chrome, Edge, Firefox en Safari |
| Te oud | Een duidelijke melding in gewone taal met wat te doen en wie te bellen, geen leeg scherm |

Technische keuzes die daarbij horen:

- **Lit als één gevendord bestand, zonder import map.** Lit importeert intern met "kale" pakketnamen, die de browser alleen via een import map of een gebundelde versie kan laden ([Lit-vereisten](https://lit.dev/docs/tools/requirements)). Import maps werken pas vanaf Safari 16.4; de gebundelde `lit-core.min.js` met relatieve imports werkt ook op iOS 15. Eigen code blijft binnen ES2021, net als Lit zelf.
- **Melding voor te oude browsers** (`unsupported.js`), zodat niemand een wit scherm krijgt.
- **Klein en snel:** app-shell inclusief Lit onder 100 KB gecomprimeerd (gecontroleerd in CI), systeemlettertype ([ADR 0009](../adr/0009-system-font.md)), bruikbaar op traag mobiel internet.
- **Installeren als app is een extraatje;** alles werkt ook gewoon in de browser.

Eenvoud in gebruik:

- **Gewone taal (B1)**, geen vaktermen als "sessie". "Token" staat alleen in teksten over het koppelen van een AI-app (`docs/writing.md`). Knoppen zeggen wat ze doen: "Ik loop mee", "Afmelden".
- **Startscherm met drie dingen:** Je volgende ronde, Nog te doen, Loopmaatje nodig.
- **Grote basistekst (18 px)** die meeschaalt met de lettergrootte van de telefoon. Een loper kan de tekst op het scherm Weergave nog groter zetten, en daar licht of donker kiezen (`docs/plans/phase-5.md`, beslissing 72).
- **Bevestiging in woorden na elke actie**, met ongedaan maken waar het kan ("Afgemeld. Ongedaan maken").
- **Inloggen zonder gedoe:** "ingelogd blijven" voor 90 dagen, op een telefoon altijd aan en zonder vinkje (een telefoon is persoonlijk), op een breed scherm vanaf 768 px met een vinkje dat standaard uit staat; uitloggen staat altijd onder Mijn account. Inloggen kan ook met een code van acht cijfers per mail; "wachtwoord vergeten" is inloggen met een code. Een wachtwoord kan, maar is nooit verplicht. Een nieuw lid krijgt een uitnodiging: een link die één keer werkt. E-mails hebben een directe knop naar de ronde.
- **Hulp van de coördinator:** een nieuwe uitnodiging laten sturen, zonder de link zelf te zien, en een loper die het zelf niet lukt namens die loper aan- of afmelden; dat staat als "namens" in het auditlog.
- **Handleiding voor lopers:** één A4 met schermafbeeldingen in `docs/user-guide/`, en dezelfde uitleg in de app onder "Handleiding voor lopers".

Oudere toestellen test CI: browsertests in Chromium, WebKit en Firefox, en de controle dat de eigen code niets gebruikt wat Safari 15 mist. Een release wacht niet op een test op een echt toestel. De ontwikkelaar zoekt geen lopers of toestellen; lopers testen pas na de eerste release (zie Testsessie na de eerste release).

**WCAG 2.2 niveau AA.** Een vereniging is daar wettelijk niet altijd toe verplicht, maar lopers zijn vaak ouder of op straat met één hand bezig. De punten die in deze app het meest uitmaken:

| Punt | Hoe |
| --- | --- |
| Niet alleen kleur | De oude kalender toont bezetting alleen met rood/groen; nieuw: tekst "1 van 2 lopers" plus icoon |
| Toetsenbord | Alles bereikbaar met Tab; kalender met pijltjestoetsen; focus altijd zichtbaar en niet verstopt achter een vaste kop |
| Statusmeldingen | "Aangemeld voor ronde 21:00" via een `aria-live`-regio, zodat schermlezers het voorlezen |
| Formulieren | Zichtbare labels, foutmelding in tekst bij het veld, gekoppeld met `aria-describedby`; ingevulde gegevens niet opnieuw vragen |
| Inloggen | Wachtwoordmanager en plakken toegestaan, geen puzzels of captcha |
| Vaste hulp | Spoed en contact (contact coördinator en wat te doen bij spoed) staat telkens op dezelfde plek: in Mijn account, op elk foutscherm en tijdens een ronde in de bovenbalk (`docs/plans/phase-5.md`, beslissingen 44 en 46). Eén foutscherm heeft de link niet: weet de app door een fout niet wie er is, dan staat er alleen de regel over 112 (beslissing 86) |
| Contrast | Tekst 4,5 : 1, knoppen en randen 3 : 1; brandingkleuren worden bij opslaan gecontroleerd, ook in donkere modus |
| Taal | `lang="nl"` of `"en"` op de pagina: de taal van de telefoon, en na het inloggen die van het lid, dat op Taal zelf kiest (`docs/plans/phase-5.md`, beslissing 76) |

Uitzondering: mislukt inloggen met e-mailadres en wachtwoord. Dan staat er één melding boven beide velden: "E-mailadres of wachtwoord klopt niet. Probeer het opnieuw." De melding zegt niet welk veld fout was. Anders kan iemand uitproberen welke e-mailadressen een account hebben. Beide velden krijgen `aria-invalid="true"` en verwijzen met `aria-describedby` naar die ene melding. De melding heeft `role="alert"`. Na een mislukte poging blijft het e-mailadres staan en is het wachtwoordveld leeg. De server doet hetzelfde (`docs/plans/phase-2.md`, T5): een fout wachtwoord, een onbekend adres en een gedeactiveerd lid geven dezelfde 401, en de tijd verraadt niets. Zo geven scherm en server samen niets prijs.

Bij inloggen met een code per mail geldt dit ook. Is de code verkeerd, verlopen of al gebruikt, dan zegt de melding alleen iets over de code en niets over het e-mailadres. Na het aanvragen staat er altijd hetzelfde scherm, ook als het adres onbekend is. De server geeft dan ook hetzelfde antwoord (`docs/plans/phase-2.md`, beslissing 10 en T6).

**Valkuil bij Lit.** Lit gebruikt standaard shadow DOM; `aria-labelledby` en `<label for>` werken niet over die grens heen. Formuliercomponenten renderen daarom in de light DOM, of houden label en invoerveld in dezelfde component.

**Testen.**

- Automatisch: axe-core op elk scherm in CI (Playwright in Chromium, WebKit en Firefox, alleen in CI, niet nodig op de server), met de tags `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa` en `wcag22aa`. De contrastregel blijft aan, omdat beheerders de kleuren zelf instellen.
- Handmatig, als de ontwikkelaar dat wil: één ronde met alleen toetsenbord, met VoiceOver op een iPhone, met TalkBack op Android, met NVDA op Windows en met het hoge contrast van Windows (`forced-colors`); checklist in `docs/testing.md`. Geen voorwaarde voor een release; `ACCESSIBILITY.md` noemt alleen wat echt getest is.
- Twee verklaringen: de vereniging heeft er een over haar eigen installatie, waar Mijn account naar linkt (`accessibilityUrl`; zonder die URL staat de link er niet, `docs/plans/phase-5.md`, beslissing 34), en de repository krijgt in fase 5 `ACCESSIBILITY.md` over de software. De vereniging kan die van de software als basis gebruiken.

## Domeinmodel en API-ontwerp

Het domeinmodel wordt verbeterd waar dat de app helderder en eenvoudiger maakt; v3 is geen keurslijf. De data van bestaande v3-installaties gaat mee via een eenmalige conversie (zie Conversie v3 → v4 hieronder).

| Entiteit | Module | Uit v3 | Wat verandert |
| --- | --- | --- | --- |
| `Account` | Identity | deel van `User` | Alleen inloggen: wachtwoordhash (nooit verplicht), laatste login en het moment van het laatste nieuwe wachtwoord, met een verwijzing naar het lid. Los van het profiel, zodat de v3-`User` geen god object meer is |
| `Invitation` | Identity | nieuw | Uitnodigingslink voor een lid: alleen de hash van het geheim, 48 uur geldig, één keer te gebruiken |
| `LoginChallenge` | Identity | nieuw | Aanvraag van een inlogcode: alleen een hash met sleutel van aanvraag en code, 60 minuten geldig, hooguit vijf pogingen. Een adres zonder lid krijgt er ook een, zodat het antwoord niet verraadt wie lid is |
| `Member` | Membership | deel van `User` | E-mailadres (voor mails én inloggen), naam, unieke weergavenaam (`displayName`, zoals "Jan H."), telefoon, adres, rollen, `consentContactShare` (was `permitted`), `certified` (was `credited`), `active`, `notifyOpenRounds`, `language` (`nl` of `en`, leeg tot de eerste keer inloggen), `mcpAllowed` (MCP met alle eigen rollen, zie MCP-server), `erasedAt` (moment van wissen) |
| `Round` | Patrol | `Round` | `startsAt`, aangemaakt door een loper, optioneel `meetingPoint` en vrije tekst `startNote`; `minimumWalkers` en `maximumWalkers` vastgelegd bij aanmaken; annulering met moment en optionele reden; `buddyCallSentAt` (laatste mail over een open plek); status, open plekken en dagdeel afgeleid |
| `Participation` | Patrol | `RoundWalker` | Aanmelding: lid, `joinedAt`, `remindedAt`, `onBehalfOf` (als de coördinator aanmeldde); ronde + lid is uniek |
| `RoundReport` | Patrol | `RoundResult` | Terugmelding per ronde: één uitkomst + notitie, door een loper van die ronde of de coördinator; alleen bij een gelopen ronde |
| `Outcome` | Patrol | `Result` | Eén veld `kind` (`nothing_to_report`, `remarks`, `incident`) in plaats van twee vinkjes die elkaar konden tegenspreken; `archived` in plaats van soft delete |
| `MeetingPoint` | Patrol | `MeetingPoint` | Optionele lijst met suggesties, coördinaat optioneel (breedte- en lengtegraad in WGS84); `archived` in plaats van soft delete |
| `RoundComment` | Patrol | `Comment` | Opmerking met auteur en tijdstip |
| `BuddyMailDay` | Patrol | nieuw | De dag waarop de mail over open rondes haar beurt had, zodat die hooguit één keer per dag gaat |
| `AuditEntry` | Audit | nieuw | Zie Auditlog |
| `AuditChainMark` | Audit | nieuw | De laatste regel van elke hashketen: `actions` en `logins` |
| `ApiToken` | Identity | nieuw | Hash, naam, scopes, verloopdatum, laatst gebruikt |
| `Setting` | Settings | nieuw | Eén waarde per naam: huisstijl, contact, teksten, aantallen lopers, herinnering, uur van de mail over open rondes, taal, en API- en MCP-toegang (zie Branding) |

Verbeteringen ten opzichte van v3:

- **Geen generieke soft delete en blame meer.** Het auditlog bewaart de geschiedenis. Leden worden gedeactiveerd of op verzoek gewist (AVG), catalogi gearchiveerd, rondes echt verwijderd. Geen globale filter meer die je in een query kunt vergeten; alleen velden met betekenis blijven, zoals de auteur van een opmerking.
- **Rollen als vaste lijst** op `Member`: `walker`, `coordinator`, `analyst`, `admin`. De v3-rollen `ROLE_MEMBER`, `ROLE_SUPER_ADMIN` en "switch user" vervallen; de coördinator handelt "namens" een loper, zichtbaar in het auditlog.
- **UUIDv7 als ID** in plaats van oplopende nummers: niet te raden in URL's en API. De conversie houdt een koppeltabel oud → nieuw bij.
- **Tijd zonder verrassingen:** `startsAt` in UTC opgeslagen, getoond in Europe/Amsterdam, met Symfony Clock zodat tests de tijd vastzetten.
- **Value objects** voor wat regels heeft: `EmailAddress`, `PhoneNumber`, `Daypart`, `RoundStatus`, `StaffingRule`.

**Status van een ronde** wordt afgeleid, niet opgeslagen: `seeking_buddy` (minder lopers dan het minimum), `staffed` (minimum gehaald), `walked` (voorbij en gehaald), `not_walked` (voorbij zonder loopmaatje) en `cancelled` (begonnen maar niet gelopen, zoals bij een no-show of overmacht). "Vol" is geen status maar een veld: `openSpots` is het maximum min het aantal lopers zolang de ronde niet begonnen is, en 0 vanaf de start; een volle ronde is `staffed`. Elke ronde in API en MCP bevat `status`, `walkerCount`, `minimumWalkers`, `maximumWalkers`, `openSpots` en `daypart`, en in de lijsten (`/rounds`, `/staffing-gaps`, `list_rounds`, `staffing_gaps`) ook `signedUp`: of de vrager zelf op de ronde staat. Die lijsten en `/me/rounds` (`my_rounds`) geven ook `walkers`, de weergavenamen van wie er loopt, en op de open rondes na `outcomeKind`, de soort uitkomst van de terugmelding. `GET /rounds/{id}` (`get_round`) geeft in `actions` wat de vrager op dat moment met de ronde mag, en bij een terugmelding en opmerking in `channel` hoe die binnenkwam (opmerkingen niet via MCP). `daypart` is `morning` vóór 12:00, `afternoon` tot 18:00, `evening` vanaf 18:00, zoals de v3-kalender ze al indeelt.

Regels die daaruit volgen:

- Terugmelden kan alleen bij `walked`.
- Een loper van de ronde of de coördinator annuleert een begonnen ronde, met een optionele reden; vóór de start meldt een loper zich af of wordt de ronde verwijderd. Een ronde met een terugmelding wordt niet geannuleerd.
- Een gearchiveerd startpunt of een gearchiveerde uitkomst wordt niet aangeboden voor een nieuwe keuze of een nieuwe ronde; een ronde houdt het startpunt dat ze al had. Een startpunt waar nog een ronde start die niet begonnen is, kan niet gearchiveerd worden.
- Minimum en maximum (minimum ≥ 2, maximum ≥ minimum) komen bij aanmaken uit de instellingen en gelden voor die ronde; een gewijzigde instelling geldt alleen voor nieuwe rondes.
- Aanmelden bij een volle ronde wordt geweigerd, ook namens; wie al aangemeld is, krijgt geen fout.
- Meldt de laatste loper zich af, dan vervalt de ronde (zoals in v3).
- Wordt een ronde door een afmelding weer `seeking_buddy`, dan ziet de afmelder vooraf een waarschuwing en krijgt de overgebleven loper een e-mail.
- Zoekt een ronde een loopmaatje, dan krijgen de lopers met `notifyOpenRounds` aan een mail op een vast uur, hooguit één per dag (besloten op 25 december 2026). Het uur is een instelling per vereniging: een heel uur van 7:00 tot en met 20:00 (`Europe/Amsterdam`), zodat er 's nachts geen mail uitgaat, standaard 9:00. Een ronde gaat mee in de eerste mail op 5, 3 of 1 dag vooraf, of op de dag zelf, die na het plannen valt en vóór de start. De mail noemt ook de eerder gemelde rondes die nog een loopmaatje zoeken; staat er voor een lid niets nieuws in, dan krijgt dat lid geen mail. De eerste keer dat de scheduler vanaf dat uur draait, is de beurt van die dag, ook als er niets te mailen is: een ronde die daarna haar loopmaatje kwijtraakt, wacht tot de volgende dag. Een ronde plannen verstuurt zelf nooit een mail, en verwijderen alleen het bericht aan de andere lopers dat hun ronde niet doorgaat: een ronde die op het laatste moment gepland wordt, staat alleen in de app, zodat niemand zich onder druk gezet voelt.
- De herinnering (standaard de dag ervoor, in te stellen van 1 tot en met 7 dagen) zegt het erbij als de ronde nog geen loopmaatje heeft (zoals in v3).

**Conventies.** Alles onder `/api/v1`, JSON, datums als ISO 8601 met tijdzone `Europe/Amsterdam`, fouten als `application/problem+json` (RFC 9457) met veldfouten van de Validator. Muterende acties nooit via `GET`. Aan- en afmelden zijn idempotent (`PUT`/`DELETE`), zodat dubbelklikken en herhalingen geen dubbele aanmeldingen geven. OpenAPI-spec op `/api/v1/docs.json`.

**Wat `/api/v1` belooft** (besloten op 28 december 2026). Vanaf de eerste release komt er binnen v1 alleen iets bij. Dat geldt voor koppelingen met een API-token, en voor een telefoon met een oudere app in de cache die met een bijgewerkte server praat.

- Een adres, veld of code verdwijnt niet en houdt zijn betekenis. Een verzoek dat werkte, blijft werken: er komt geen verplichte invoer bij.
- Nieuwe velden en nieuwe codes in een antwoord mogen wel. De documentatie voor koppelingen zegt daarom dat een client overslaat wat hij niet kent.
- Wat een client toch breekt, komt in `/api/v2`, naast v1.
- Een lek dichten gaat voor: kan dat niet zonder een client te breken, dan zegt het advies bij de release wat er verandert.

**Endpoints.**

| Groep | Endpoints | Wie |
| --- | --- | --- |
| Publiek | `GET /config` (huisstijl, teksten, minimum- en maximumaantal lopers; contact en de rijen van Contact en melden alleen voor een ingelogd lid), `GET /manifest.webmanifest`, `GET /health`, `GET /docs.json` | iedereen |
| Sessie | `POST /auth/login`, `POST /auth/logout`, `POST /auth/confirm` (bevestigen met een code per mail, of met het wachtwoord voor scripts; geen aparte wachtwoord-reset, zie Fase 2) | iedereen; `/auth/confirm` alleen een ingelogd lid |
| Eigen account | `GET/PATCH /me` (met `recentlyAuthenticated`: of een gevoelige actie zonder bevestigen kan), `PUT /me/password`, `GET/POST /me/tokens`, `DELETE /me/tokens/{id}` | lid |
| Rondes | `GET /rounds?from=&to=&status=`, `GET /rounds/{id}`, `POST /rounds`, `PATCH /rounds/{id}`, `DELETE /rounds/{id}`, `POST /rounds/{id}/cancellation`, `GET /staffing-gaps?days=` | lid leest; loper en coördinator maken aan; de loper die er als enige op staat en de coördinator wijzigen en verwijderen; een loper van de ronde en de coördinator annuleren |
| Aanmelden | `PUT /rounds/{id}/walkers/me`, `DELETE /rounds/{id}/walkers/me` | loper |
| Na de ronde | `GET /me/rounds?view=&from=&to=&order=&limit=` (`view`: `upcoming`, `to_report` of `all`), `POST /rounds/{id}/reports`, `DELETE /reports/{id}`, `POST /rounds/{id}/comments`, `DELETE /comments/{id}` | `/me/rounds`: lid (eigen rondes); de rest: loper (eigen items), coördinator |
| Leden | `GET /members?search=` (contactgegevens alleen bij toestemming) | lid |
| Keuzelijsten | `GET /meeting-points`, `GET /outcomes` (alleen niet gearchiveerd) | lid |
| Analyse | `GET /reports?from=&to=&outcome=`, `GET /reports/summary?from=&to=`, `GET /stats?from=&to=&groupBy=` | analist, coördinator |
| Beheer | `/admin/members` (CRUD, zoeken met `?search=`, rollen, (de)activeren, uitnodiging), `/admin/meeting-points`, `/admin/outcomes` (met archiveren en terugzetten), `GET/PATCH /admin/settings`, `PUT/DELETE /admin/settings/images/{logo\|icon}`, `GET /admin/api-tokens`, `POST /admin/members/{id}/api-tokens/revoke`, `POST /admin/members/mcp-allowed/reset` | beheerder; uitnodigen ook coördinator |
| Systeem (gepland, fase 6b) | `POST /system/tick` (geheime sleutel; draait herinneringen, mails over open rondes en opruimen) | cron |
| Inloggen per e-mail | `POST /auth/login-code`, `POST /auth/login-code/verify` (code van acht cijfers), `POST /auth/invitation` (uitnodiging) | iedereen |
| Namens een loper | `PUT /rounds/{id}/walkers/{memberId}`, `DELETE /rounds/{id}/walkers/{memberId}` | coördinator |
| Auditlog | `GET /me/activity?before=`, `GET /rounds/{id}/history`, `GET /admin/audit?member=&action=&from=&to=&page=` (met `Accept: text/csv` alle regels als bestand) | lid, coördinator, beheerder (zie Auditlog) |
| Onderhoud (gepland, fase 6c) | `GET /admin/maintenance`, `POST /admin/maintenance/update`, `POST /admin/maintenance/rollback`, `POST /admin/maintenance/backup`, `POST /admin/maintenance/offline` | beheerder |
| Media | `GET /media/brand/{bestand}` | iedereen |
| Privacy | `GET /me/export`, `DELETE /admin/members/{id}` (wissen) | lid (eigen gegevens), beheerder (wissen) |

**Rechten.** Eén Voter per onderwerp (`RoundVoter`, `ReportVoter`, `MemberVoter`, …) met de rollen walker, coordinator, analyst en admin. Rollen tellen op, en elke rol geeft alleen zijn eigen rechten. De beheerder (`admin`) beheert leden, catalogi, instellingen en onderhoud, en heeft geen rechten op de inhoud van rondes; wie dat nodig heeft, krijgt ook de rol coördinator. De analist leest alleen; loopt de analist ook, dan komt de rol loper erbij. Controllers en MCP-tools roepen dezelfde Voters aan; een test controleert de volledige matrix rol × actie.

**Authenticatie.** Uitgewerkt en vastgelegd in fase 2 ([ADR 0006](../adr/0006-authentication.md)).

- **Browser:** sessiecookie (`SameSite=Lax`, `HttpOnly`, `Secure`) met eigen authenticators voor wachtwoord, code per mail, uitnodiging en bevestigen, CSRF op muterende verzoeken en "ingelogd blijven" voor 90 dagen. Frontend en API staan op hetzelfde domein, dus geen CORS nodig.
- **Scripts en MCP:** `Authorization: Bearer <token>` via een eigen authenticator. Tokens worden alleen gehasht opgeslagen, eenmalig getoond, met scopes `read`, `write`, `admin` en een verloopdatum.

**Conversie v3 → v4.**

- `bin/console app:import-v3` leest de v3-database via een tweede, alleen-lezen databaseverbinding en vult de lege v4-database. Ook te starten vanuit de web-installer, voor hosts zonder SSH.
- Eerst `--dry-run`: rapport met aantallen per soort en waarschuwingen, zoals een lid zonder e-mail, dubbele e-mailadressen, een ronde zonder lopers, een ronde met meer lopers dan het maximum (die krijgt het aantal lopers als maximum) of een terugmelding bij een niet-gelopen ronde.
- Wachtwoorden gaan niet mee: v3 stelde minder eisen aan een wachtwoord dan v4. Een lid logt na de overstap in met een code per mail of een uitnodiging, en stelt daarna een nieuw wachtwoord in als het dat wil.
- Verwijderde rondes en catalogusitems uit v3 gaan niet mee. Verwijderde leden die nog in de historie voorkomen, worden "verwijderd lid".
- De v3-blamevelden worden startregels in het auditlog, met kanaal `import`. Het model krijgt geen velden die alleen voor de conversie bestaan.
- **Standaard gaat alle historie mee.** Rondes en terugmeldingen ouder dan de bewaartermijn worden tijdens de conversie meteen geanonimiseerd: geen leden en geen notitietekst, wel datum, dagdeel, startpunt, aantal lopers, status en uitkomst. Zo kloppen de statistieken over de hele historie zonder oude persoonsgegevens. Auditregels uit v3 gaan alleen mee binnen de bewaartermijn van het auditlog. Met `--since=<datum>` neemt een vereniging minder mee.
- v3 wordt nooit gewijzigd. Tot de overstap definitief is, kan een vereniging dus altijd terug, en de conversie opnieuw draaien op een lege v4-database geeft hetzelfde resultaat.

## MCP-server

De MCP-server is een dunne laag op `/mcp` die dezelfde use cases en Voters aanroept als de REST-API; er zit geen eigen logica in, dus wat de API toestaat is precies wat MCP toestaat.

**Tools** (namen in het Engels; modellen kiezen ze daar het betrouwbaarst op):

| Tool | Doet | Scope | Rol |
| --- | --- | --- | --- |
| `list_rounds` | Rondes in een periode, met bezetting en of het minimum gehaald is | `read` | lid |
| `get_round` | Eén ronde: tijd, startpunt, lopers, meldingen | `read` | lid |
| `my_rounds` | Eigen komende en gelopen rondes, open terugmeldingen | `read` | lid |
| `staffing_gaps` | Rondes de komende N dagen (`days`, 1 tot en met 31) die nog een loopmaatje zoeken | `read` | lid |
| `sign_up_for_round` / `withdraw_from_round` | Aan- en afmelden | `write` | loper |
| `create_round` | Nieuwe ronde op datum, tijd, startpunt | `write` | loper |
| `report_round_result` | Uitkomst + notitie na de ronde | `write` | loper van die ronde, coördinator |
| `add_round_comment` | Opmerking bij een ronde | `write` | loper van die ronde, coördinator |
| `report_summary` | Aantallen per uitkomst en incidenten in een periode | `read` | analist, coördinator |
| `list_meeting_points`, `list_outcomes` | Keuzelijsten | `read` | lid |
| `round_statistics` | Aantallen gepland, gelopen, niet gelopen (geen loopmaatje) en incidenten, per maand, weekdag of dagdeel, met percentages en vergelijking met de vorige periode | `read` | analist, coördinator |

**Resources:** `buurtpreventie://config` (naam, taal, minimum- en maximumaantal lopers, startpunten, uitkomsten). **Prompts:** `monthly_report` (maandoverzicht uit `report_summary` en `round_statistics`) en `plan_week` (open plekken komende week).

**Plugin.** Een Claude Code-plugin in `plugins/buurtpreventie`, met een marketplace in deze repo, koppelt de server met adres en token uit de installatie en voegt een skill toe over welke tool bij welke vraag hoort en wat alleen het model kan bewaken. De skill is gebruiksgemak, geen beveiliging; uitwerking in `docs/plans/phase-4-agent-plugin.md`.

**Voorbeeldvragen.** De tools leveren exacte aantallen uit de database; de AI-client maakt er een samenvatting van, zoals de analyse van de loopschema's in dit plan.

| Rol | Vraag | Tools |
| --- | --- | --- |
| Analist | "Hoeveel rondes gingen dit kwartaal niet door door een gebrek aan loopmaatjes, per maand?" | `round_statistics` |
| Analist | "Op welke weekdagen en dagdelen ontbreekt het vaakst een loopmaatje?" | `round_statistics` |
| Analist | "Vergelijk oktober met september" | `round_statistics` |
| Analist | "Hoeveel incidenten waren er dit jaar, en in welke maanden?" | `report_summary` |
| Analist | "Schrijf het maandoverzicht van oktober" | prompt `monthly_report` |
| Coördinator | "Welke rondes zoeken deze week nog een loopmaatje?" | `staffing_gaps` |
| Coördinator | "Op welke avonden volgende week staat niets gepland?" | prompt `plan_week` |
| Loper | "Wanneer loop ik de komende weken, en heb ik nog terugmeldingen open?" | `my_rounds` |
| Loper | "Meld me aan voor de open ronde op donderdag" | `staffing_gaps`, `sign_up_for_round` |

**Bewust niet te vragen:** ranglijsten of aantallen per loper ("wie loopt het minst?"), contactgegevens, en alles wat iets verwijdert. De tools geven die gegevens niet terug, dus de AI-client kan ze ook niet samenvatten.

**Bewust niet in v1:** verwijderen, ledenbeheer en instellingen. Die blijven in de beheerschermen, waar een mens bevestigt.

**Beveiliging.**

- Elk verzoek werkt als het lid van het token; scope én rol moeten kloppen.
- Uitvoer bevat alleen wat nodig is: geen telefoonnummers of adressen, ook niet bij toestemming.
- Notities en opmerkingen zijn door leden getypte tekst, mogelijk indirect over een persoon; MCP geeft ze niet (besloten op 17 november 2026, fase 4): `get_round` geeft de uitkomst van de terugmelding zonder notitie en geen opmerkingen. Startnotitie en reden van annulering staan in een eigen veld, zodat clients ze als data behandelen en niet als instructie.
- Schrijftools krijgen MCP-annotaties (`readOnlyHint`, `destructiveHint: false`, `idempotentHint` bij aan-/afmelden).
- Grenzen per token met `symfony/rate-limiter` op de bestandscache, voor API en MCP samen: lezen per minuut en per dag, schrijven per uur. De eerste keer per dag dat een token de daggrens haalt, geeft een auditregel en een e-mail aan het lid; een nieuw token geeft ook een e-mail.
- DNS-rebinding-bescherming van de bundle met de eigen hostnaam als enige toegestane host.
- Elke schrijfactie via MCP komt in het auditlog met kanaal `mcp`.

**Transport.** Streamable HTTP, JSON-antwoorden zonder SSE-stream, sessieloos; het `2026-07-28`-tijdperk wordt standaard bediend, het handshake-tijdperk met een sessie in bestanden. Daarnaast `symfony console mcp:server` over STDIO voor lokaal gebruik door de ontwikkelaar, met een API-token in `MCP_TOKEN`.

**Aan en uit.** De instelling `mcpAccess` staat standaard uit; uit geeft `/mcp` op elk verzoek 404, nog vóór het token wordt opgezocht. Alleen API-tokens geven toegang, geen browsersessie. De instelling `mcpRoles` bepaalt welke rollen een lid via MCP houdt (standaard alle vier); een lid dat de beheerder kiest (`mcpAllowed`), houdt alle eigen rollen. Een lid zonder toegestane rol krijgt 403 `mcp_not_for_role`. REST houdt alle rollen.

Afwijkingen in fase 4 (`docs/plans/phase-4.md`, beslissingen 3, 12, 15 en 16, en T9): het handshake-tijdperk werkt in de SDK alleen met een sessiestore, dus het krijgt een sessie in bestanden die alleen het onderhandelde protocol bewaart; `report_summary` kreeg een eigen use case (`SummariseRoundReports`, ook op `GET /reports/summary`) en is, net als de lijst terugmeldingen, voor analist én coördinator; `staffing_gaps` kreeg `days`, ook op REST; `withdraw_from_round` heeft `destructiveHint: true`, omdat de laatste loper die zich afmeldt de ronde laat vervallen; `plan_week` vraagt alleen `list_rounds`, die de status al geeft.

## Auditlog

Elke wijziging door een lid wordt vastgelegd als regel in een alleen-toevoegen-log: wie, wat, wanneer, via welk kanaal (web, API, MCP, cron, console) en wat er veranderde. Zo kan een coördinator zien wie zich wanneer afmeldde, en kan een lid zijn eigen geschiedenis inzien.

**Wat wordt vastgelegd.**

| Onderwerp | Acties |
| --- | --- |
| Rondes | aangemaakt, gewijzigd, verwijderd (ook als de laatste loper eraf gaat), geannuleerd, mail over een open plek verstuurd (met het aantal ontvangers) |
| Aanmeldingen | loper aangemeld, afgemeld, door coördinator verwijderd, automatisch uitgeschreven (inactief of gewist lid, of lid dat de rol loper verliest), herinnerd |
| Na de ronde | terugmelding geplaatst of verwijderd, opmerking geplaatst of verwijderd |
| Leden | toegevoegd, gewijzigd (ook gecertificeerd en MCP-toegang), eigen contactgegevens gewijzigd (alleen welk veld), rol gewijzigd, gedeactiveerd, weer geactiveerd, toestemming contactgegevens gewijzigd, mail over open rondes aan- of uitgezet, gewist, naam uit het auditlog gewist |
| Account | ingelogd (met wachtwoord, code of uitnodiging), mislukte inlog, inlogcode aangevraagd, uitnodiging verstuurd, wachtwoord gewijzigd, open uitnodigingen en codes beëindigd, sessies en ingelogd blijven beëindigd, account gewist, API-token aangemaakt of ingetrokken, daggrens van een token gehaald |
| Beheer | instelling gewijzigd, logo of icoon gewijzigd, startpunt of uitkomst toegevoegd, gewijzigd, gearchiveerd of teruggezet; vanaf fase 6c ook update uitgevoerd of teruggezet |

**Per regel:** tijdstip (UTC, getoond in Europe/Amsterdam), wie (lid-id plus naam op dat moment, of "systeem"), actie (bv. `participation.walker_removed`), onderwerp (type + id), kanaal, en de gewijzigde velden als oud → nieuw. Nooit wachtwoorden, tokens of volledige IP-adressen; bij mislukte inlogpogingen alleen een ingekort IP-adres.

**Wie ziet wat.**

| Rol | Ziet | Waar |
| --- | --- | --- |
| Lid | Eigen activiteit | Mijn account → "Mijn activiteit" (`GET /api/v1/me/activity`) |
| Coördinator | Geschiedenis van rondes en aanmeldingen | Ronde → "Geschiedenis" (`GET /api/v1/rounds/{id}/history`) |
| Beheerder | Alles, met filters op lid, actie en periode, plus CSV-export | Beheer → "Auditlog" (`GET /api/v1/admin/audit`) |

**Hoe het gebouwd wordt.**

- Een eigen module `Audit` met entiteit `AuditEntry`. Andere modules schrijven via de interface `Shared\Domain\AuditTrail::record()`, die `Audit` implementeert.
- Handlers in `UseCase/` roepen `record()` expliciet aan, in dezelfde databasetransactie als de wijziging. Geen Doctrine-listeners: die weten niet wat de bedoeling was of via welk kanaal het kwam.
- Het kanaal (`web`, `api`, `mcp`, `cron` of `console`) komt uit de `ExecutionContext` en hoeft dus niet door elke handler doorgegeven te worden.
- De app heeft geen endpoint om regels te wijzigen of te verwijderen. Elke regel draagt een HMAC-keten met de vorige, zodat achteraf geknoei in de database opvalt; uitgewerkt in Fase 3.
- Er zijn geen generieke blame-velden meer; het auditlog is de volledige geschiedenis, en entiteiten houden alleen velden met betekenis, zoals de auteur van een opmerking.
- Een test faalt als een schrijvende handler geen auditregel achterlaat.

**Bewaren en privacy (AVG).**

- Vaste bewaartermijn, geen instelling: 24 maanden voor acties, 90 dagen voor inlogregels; de scheduler ruimt ouder op.
- Wordt een lid op verzoek gewist, dan wordt de naam in het log vervangen door "verwijderd lid"; de handelingen zelf blijven.
- Het auditlog en de bewaartermijn horen in de privacyverklaring van de vereniging; het voorstel in `docs/privacy/` (fase 6c) noemt ze.

## Privacy en AVG

De vereniging is verwerkingsverantwoordelijke: zij stelt de privacyverklaring en de afspraken met verwerkers vast, en neemt met de app de vaste bewaartermijnen over. De app zorgt dat dat kan met instellingen, standaardteksten en vaste voorzieningen. Dit overzicht is geen juridisch advies.

**Rollen.**

- **Vereniging:** verwerkingsverantwoordelijke.
- **Hoster**: verwerker, via de afspraken in het hostingcontract.
- **Externe diensten** (maildienst, externe tick, later pushdiensten en kaart): zie Privacy per externe dienst bij Afhankelijkheden.
- **Ontwikkelaar:** werkt tijdens de ontwikkeling alleen met verzonnen voorbeelddata. Beheert een vrijwilliger van de vereniging de installatie, dan werkt die onder verantwoordelijkheid van het bestuur. Een verwerkersovereenkomst is nodig als iemand van buiten de vereniging de app beheert. Kopieën van de database voor de conversie worden na afloop gewist.

**Welke gegevens, waarvoor, en hoe lang.** De bewaartermijnen zijn vast en geen instelling (besloten op 25 december 2026): zo klopt het voorstel voor de privacyverklaring altijd met wat de app opruimt, en zet niemand een termijn per ongeluk te lang.

| Gegevens | Doel | Grondslag | Wie ziet het | Bewaartermijn |
| --- | --- | --- | --- | --- |
| Naam, e-mailadres | Inloggen, inroosteren, mails | Gerechtvaardigd belang: de loopgroep organiseren | Weergavenaam: leden; volledige naam: coördinator en beheerder; e-mailadres: beheerder | Tot 3 maanden na einde lidmaatschap |
| Telefoon, adres | Contact tussen loopmaatjes | Toestemming (per lid aan/uit) | Andere leden alleen met toestemming; beheerder altijd | Idem; bij intrekken meteen onzichtbaar voor leden |
| Rollen, certificaat, actief | Rechten in de app | Gerechtvaardigd belang | Beheerder | Tot einde lidmaatschap |
| Rondes en aanmeldingen | Inroosteren, statistiek | Gerechtvaardigd belang | Leden | 24 maanden, daarna zonder namen (alleen aantallen) |
| Terugmeldingen | Doorgeven aan politie en gemeente | Gerechtvaardigd belang | Lopers van die ronde, coördinator, analist | 12 maanden, daarna zonder tekst (uitkomst blijft) |
| Opmerkingen bij een ronde | Afspraken tussen de lopers van een ronde | Gerechtvaardigd belang | Lopers van die ronde en coördinator; niet wie zich afmeldde (besloten op 27 december 2026, `docs/plans/phase-5.md`, beslissing 78) | 12 maanden |
| Auditlog | Verantwoording, beveiliging | Gerechtvaardigd belang | Lid: eigen; coördinator: rondes; beheerder: alles | 24 maanden; inlogregels 90 dagen |
| Meldingsvoorkeuren, push-abonnement | Herinneringen, uitnodigingen | Toestemming | Het lid zelf en de beheerder | Tot intrekken |
| Toestemmingen en uitnodigingen vast loopmaatje (uitbreiding U1) | Gericht uitnodigen | Toestemming | De twee betrokkenen | Tot intrekken; uitnodigingen 12 maanden |
| Routes en pins (uitbreiding U9) | Dekking, plek van een incident | Toestemming | Coördinator, analist, lopers van de ronde | Routes 3 maanden; pins zo lang als de terugmelding |
| API-tokens | Toegang voor scripts en MCP | Gerechtvaardigd belang | Het lid zelf en de beheerder (naam, rechten, laatst gebruikt; nooit het token) | Tot intrekken of verlopen |
| Back-ups | Herstel na een fout | Gerechtvaardigd belang | Beheerder | Laatste 5, niet via het web bereikbaar |
| Serverlogs | Fouten opsporen | Gerechtvaardigd belang | Beheerder | 30 dagen |

**Statistiek na de bewaartermijn.** Oude rondes worden geanonimiseerd, niet verwijderd: de koppeling met leden verdwijnt en de tekst van terugmeldingen ook, maar datum, tijd, dagdeel, startpunt, aantal lopers, status en uitkomst blijven. Daarmee blijven alle statistieken over elke periode exact te berekenen, ook voor indelingen die later bedacht worden. Een aparte tabel met totalen is dus niet nodig. Wat er overblijft zijn geen persoonsgegevens meer.

**Gegevens over anderen in terugmeldingen.** Een notitie over een incident kan indirect over een persoon gaan. Gegevens over mogelijke strafbare feiten horen niet bij een vereniging. Daarom:

- Het formulier zegt erbij: geen namen, kentekens of signalementen; die gaan direct naar de politie. Het is een vaste tekst zonder nummers (`docs/plans/phase-5.md`, beslissingen 23 en 58).
- Notities zijn alleen zichtbaar voor de lopers van die ronde, de coördinator en de analist; MCP geeft ze aan niemand.
- Korte bewaartermijn: na 12 maanden verdwijnt de tekst.

**Rechten van leden.**

- **Inzage en export:** Account → "Mijn gegevens downloaden" (`GET /api/v1/me/export`, JSON).
  - In fase 5 (`docs/plans/phase-5-account.md`, T11) krijgt de bestandsnaam datum en tijd van de download in `Europe/Amsterdam`, zodat je bij twee downloads ziet welke de nieuwste is: `buurtpreventie-gegevens-JJJJ-MM-DD-UUMM.json`, bijvoorbeeld `buurtpreventie-gegevens-2026-12-25-2047.json`.
  - De API geeft die naam dan mee in de header `Content-Disposition` (`attachment; filename="..."`).
  - De naam staat niet op het scherm. Daar staat alleen: "Je krijgt een JSON-bestand. Dat open je op een computer met een programma voor tekst, zoals Kladblok."
- **Correctie:** zelf onder Account, anders via de beheerder.
- **Toestemming intrekken:** elke toestemming apart aan en uit, met direct effect.
- **Verwijdering:** de beheerder kiest "Lid wissen". Profiel, contactgegevens, account en tokens verdwijnen, en in de historie staat "verwijderd lid". Het auditlog legt vast dát er gewist is, niet wat.
- **Bezwaar of vragen:** via het contact van de vereniging uit de instellingen.

**Beveiliging.**

- Alleen HTTPS; de installer weigert zonder.
- Beveiligingsheaders: de API stuurt een CSP die niets toestaat, `nosniff`, `Referrer-Policy: no-referrer` en `Cross-Origin-Opener-Policy: same-origin` (fase 1); de frontend krijgt een eigen CSP en `Permissions-Policy` (fase 5). HSTS staat in de API per installatie aan met `HSTS_MAX_AGE` (opt-in, sinds fase 2, zonder `includeSubDomains`); de installer van fase 6b kan het zetten na zijn HTTPS-controle.
- Wachtwoorden en tokens alleen gehasht opgeslagen.
- Elk geheim maakt de app zelf, met `random_bytes` (een inlogcode met `random_int`), en niemand typt het in: API-tokens, uitnodigingen, inlogcodes en het id van hun aanvraag, het installer-token, `APP_SECRET` en de tick-sleutel. Zo kan er geen kort of zelfbedacht geheim in komen. De installer schrijft `APP_SECRET` en `TICK_SECRET` in `.env.local.php`; Onderhoud vervangt de tick-sleutel met een knop, zonder invoerveld. Het domein weigert een geheim dat niet het gegenereerde formaat heeft.
- Rechten via rollen en Voters, gecontroleerd met de matrixtest.
- Bevestigen met een code per mail bij gevoelige acties, zoals Wachtwoord instellen en Nieuwe koppeling maken, tenzij het lid in de laatste 15 minuten inlogde of bevestigde. Zo werkt het ook voor een lid zonder wachtwoord (`docs/plans/phase-5.md`, beslissing 68). De API neemt ook het wachtwoord aan, voor scripts die geen mail lezen; de app vraagt er nooit om.
- Beperkt aantal inlogpogingen.
- Geheimen in `.env.local` of `.env.local.php`, back-ups buiten de webmap.
- Snelle beveiligingsupdates, zie Beveiligingsupdates.

**Datalek.** `docs/admin-guide/data-breach.md` (fase 6c) krijgt de stappen:

1. Wachtwoorden en tokens resetten.
2. API en MCP uitzetten met de schakelaar, of de hele app offline zetten.
3. In het auditlog nagaan wat er gebeurd is.
4. Bij risico voor leden binnen 72 uur melden bij de Autoriteit Persoonsgegevens, en de leden informeren.

**Voor de vereniging.**

- Voorstel voor een privacyverklaring in `docs/privacy/` (fase 6c), met alle bovenstaande punten en de externe diensten. De vereniging zet haar eigen verklaring op een pagina en vult het adres in bij de instellingen.
- Sjabloon voor een verwerkingsregister in `docs/privacy/` (fase 6c).
- Vóór het aanzetten van routes en kaart (uitbreiding U9): een korte risicoafweging (DPIA) en afstemming met het bestuur.

## Branding en configuratie

De repo bevat geen enkele verwijzing naar een specifieke vereniging: technische instellingen staan in `.env.local`, alles wat een vereniging zelf wil aanpassen staat in de database en is via een beheerscherm te wijzigen.

| Instelling | Waar | Voorbeeld / standaard |
| --- | --- | --- |
| Database, mail, geheime sleutels, basis-URL | `.env.local` | `DATABASE_URL`, `MAILER_DSN`, `MAILER_FROM`, `APP_SECRET`, `AUDIT_SECRET`, `DEFAULT_URI`, `UPLOAD_DIR`, `HSTS_MAX_AGE`; vanaf fase 6b `TICK_SECRET` |
| Naam vereniging, korte naam | `Setting` | "Buurtpreventie" |
| Logo en app-icoon (de favicon komt uit het icoon) | `Setting` + upload naar `UPLOAD_DIR` (`shared/uploads/brand/`), geserveerd via `GET /media/brand/{bestand}` | geen logo (de naam als tekst); een icoon dat de app zelf tekent |
| Kleurthema, of eigen kleuren (primair en accent, voor licht en donker) | `Setting` → CSS custom properties | thema Blauw; contrast van eigen kleuren gecontroleerd bij opslaan, tegen de lichte pagina (`#f6f7f9`) en een donkere kaart (`#1c2026`) |
| Afzendernaam van de e-mail | `Setting`; het afzenderadres blijft `MAILER_FROM` | de naam van de vereniging |
| Contact coördinator (naam, e-mail, telefoon) | `Setting`, alleen voor ingelogde leden in `/config` | leeg |
| Rijen onder "Contact en melden" op Spoed en contact: naam, link (`https` of telefoonnummer) en korte toelichting, hooguit vijf, zoals een WhatsApp-groep, BuitenBeter of 14 met het netnummer (besloten op 26 december 2026, `docs/plans/phase-5.md` beslissing 74); in de API `contactLinks` | `Setting` (lijst), alleen voor ingelogde leden in `/config` | leeg (geen blok) |
| Teksten: welkom, "wat te doen bij spoed" | `Setting` (platte tekst, één veld per tekst met de talen onder elkaar; `docs/plans/phase-5.md`, beslissing 76) | neutrale standaardtekst in `nl` en `en` |
| Privacyverklaring en toegankelijkheidsverklaring | `Setting` (URL naar een pagina van de vereniging) | leeg |
| Minimum- en maximumaantal lopers, herinnering N dagen vooraf | `Setting` | 2, 7 en 1 |
| Uur van de mail over open rondes (`openRoundsMailHour`), 7 tot en met 20 | `Setting` | 9:00 |
| Taal van de teksten van de vereniging, en van de mail aan een lid zonder eigen taal | `Setting` | `nl` |
| API-tokens aan of uit (`apiAccess`) | `Setting` | aan |
| MCP aan of uit (`mcpAccess`) | `Setting` | uit |
| Rollen die een lid via MCP houdt (`mcpRoles`) | `Setting` | alle vier |

Afwijkingen in fase 3 (`docs/plans/phase-3.md`, beslissingen 2, 3, 5, 6, 8 en 17): de tijdzone is geen instelling
(elke regel over dagdelen en kalenderdagen rekent in `Europe/Amsterdam`); teksten zijn platte tekst, geen Markdown;
privacy- en toegankelijkheidsverklaring zijn een URL; vertalingen overschrijven per vereniging valt af; twee uploads
(logo en icoon) in plaats van drie; het afzenderadres is geen instelling, alleen de afzendernaam.

De rijen van Contact en melden zijn alleen links: de app stuurt zelf niets naar de gemeente, haar dienst of de groep, en
de link draagt geen gegevens (geen plek, ronde of tekst). Daarom staan die diensten niet in de tabel "Privacy per externe
dienst".

Hoe het doorwerkt:

- `GET /api/v1/config` levert het publieke deel; de frontend zet kleuren als CSS-variabelen en toont logo en teksten.
- `manifest.webmanifest` wordt uit dezelfde instellingen gegenereerd (naam, icoon, themakleur), zodat de app op een telefoon met de eigen naam op het beginscherm komt.
- E-mails blijven server-side Twig-templates met dezelfde branding.
- Vertalingen: `nl` en `en` voor API-meldingen, e-mails en frontend; wat een vereniging zelf wil zeggen, staat in de instellingen.
- Een voorbeeldinrichting staat in de voorbeeldset `demo` ("Buurtpreventie Voorbeeldwijk"), gezet via dezelfde instellingen en uploads, niet in de code.

## Beveiligingsupdates en zelf bijwerken

Ja: na de eerste installatie kan de webbeheerder updates zelf installeren met één knop in het beheerscherm. Voor beveiligingspatches hoeft de ontwikkelaar meestal alleen een automatisch klaargezette update goed te keuren; de release wordt daarna vanzelf gebouwd.

Van beveiligingsadvies tot bijgewerkte site: Dependabot zet een update klaar en CI test hem; een groene patch- of minor-update wordt automatisch samengevoegd, de rest keurt de ontwikkelaar goed. Elke samengevoegde fix levert een ondertekende patchversie. Een beveiligingspatch installeert de app 's nachts zelf; bij elke andere versie krijgt de beheerder een melding en klikt op Bijwerken.

Alleen als CI rood blijft, moet de ontwikkelaar zelf iets doen; de beheerder merkt daar niets van tot de release er is.

**Wie houdt wat bij.**

| Laag | Wie | Hoe |
| --- | --- | --- |
| Server, PHP-patches, MySQL | Hoster | Automatisch, buiten de app |
| PHP-versie kiezen (bv. 8.4 → 8.5) | Webbeheerder | Eén keuzemenu in het hostingpaneel; de app waarschuwt een half jaar voor het einde van security-support (PHP 8.4: eind 2028) |
| Symfony, Doctrine, MCP SDK, overige Composer-pakketten | Ontwikkelaar, grotendeels automatisch | Dependabot + `composer audit`; patchrelease automatisch gebouwd |
| Frontend-bibliotheek (Lit) | Ontwikkelaar | Versie in `frontend/vendor/vendor.json`, gecontroleerd in CI |
| Eigen code | Ontwikkelaar | `SECURITY.md`, privé melden via GitHub, GitHub Security Advisory (met CVE-aanvraag) |
| De app op de server bijwerken | Beveiligingspatch: de app zelf; elke andere versie: webbeheerder | Automatisch in de nacht (uit te zetten), of de knop "Bijwerken" in het beheerscherm |

**Kant ontwikkelaar: eenmalig inrichten, daarna bijna vanzelf.**

- Dependabot-beveiligingsupdates voor Composer, npm (alleen de browsertests) en GitHub Actions; patch- en minor-updates worden automatisch samengevoegd als CI groen is, behalve minor-updates van pakketten onder 1.0.
- **Cooldown tegen gekaapte releases:** Dependabot stelt een nieuwe versie van een Composer- of npm-pakket pas voor na 7 dagen (patch of minor) of 14 dagen (major), een nieuwe action na 7 dagen (Dependabot kent voor actions geen dagen per soort update) en een nieuw image in `compose.yaml` ook na 7 dagen, zonder uitzonderingen: ook een vertrouwd project kan een gekaapt account van een maintainer hebben. Beveiligingsupdates vallen niet onder die cooldown. Composer zelf (2.11 of nieuwer) houdt elke release van minder dan 24 uur oud tegen bij `composer update` en `composer require`, ook op de machine van de ontwikkelaar en ook voor een beveiligingsupdate; daarom blijft die periode kort.
- CI faalt op `composer audit`, dat `composer.lock` toetst aan de beveiligingsadviezen van Packagist ([Composer audit](https://github.com/composer/composer/pull/10798)); een wekelijkse geplande run opent een issue als er iets nieuws is.
- **Een kwetsbaarheid in PHP zelf** (zoals PHP2Shell) ziet Dependabot niet. De ontwikkelaar verhoogt dan de ondergrens in `composer.json` (`require` en `config.platform.php`) en brengt een patchrelease uit; de installer en Onderhoud controleren dezelfde ondergrens.
- **Codescan (SAST) in CI** met Opengrep (LGPL-2.1) en een eigen regelset in de repo, elke regel met een regeltest; een bevinding laat CI falen. De binary komt uit de releases van `opengrep/opengrep`, nooit via `install.sh` of PyPI. CI controleert de Cosign-handtekening tegen de release-workflow van Opengrep als vaste certificaatidentiteit en issuer, en zet de gekozen versie en de SHA-256 in de log.
- **Cooldown voor Opengrep:** er is geen Composer-pakket of image, dus Dependabot kan Opengrep niet bijwerken. CI kiest daarom bij elke run zelf de nieuwste release binnen de huidige major, met dezelfde cooldown als Dependabot: een patch of minor na 7 dagen. Een nieuwe major gaat nooit automatisch. Zodra die 14 dagen oud is, waarschuwt `composer update` de ontwikkelaar en opent de wekelijkse workflow een issue; overstappen gaat via een pull request. De waarschuwing laat `composer update` nooit falen, ook niet zonder internet.
- **Geen regels of scanners met een licentie die dit project uitsluit.** Semgrep-regels komen niet in de repo: hun licentie verbiedt verspreiden. CodeQL valt af: de licentie staat analyse alleen toe op code onder een OSI-licentie, en PolyForm Noncommercial is dat niet.
- Symfony 7.4 LTS krijgt alleen bug- en securityfixes, dus patch-updates zijn klein en weinig riskant. De overstap naar 8.4 LTS volgt in 2028 en komt bij de webbeheerder als gewone release via de knop Bijwerken.
- Elke samengevoegde fix levert automatisch een patchversie (4.0.x): zip, SHA-256 en een handtekening (libsodium) waarvan de publieke sleutel in de app zit.

**Kant webbeheerder: het scherm "Onderhoud".**

- **Dagelijkse controle** (via cron of tick): nieuwste release op GitHub, en de geïnstalleerde pakketten tegen de Packagist-adviezen. Bij een beveiligingsupdate: rode melding in beheer en een e-mail aan de beheerders.
  - **Waar de informatie vandaan komt.** Een oude versie weet zelf niet dat er een lek in zit. De app vraagt het dus elke dag buiten zichzelf na, zonder account en zonder gegevens van leden mee te sturen, en vergelijkt het antwoord met het eigen `VERSION`.
  - **Wat een release meestuurt.** Een klein bestand met de versie, of het een beveiligingspatch is, voor welke versies die geldt en het advies aan de vereniging. Het valt onder dezelfde handtekening als de zip. De app gelooft het alleen als die klopt met de publieke sleutel in de app.
  - **Een advies voor een pakket** geeft de beheerder nog niets te doen: de fix komt met de volgende patchversie. Onderhoud toont zo'n advies, en er gaat pas mail uit als die versie er is.
  - **Als de controle niet lukt.** Onderhoud toont wanneer die voor het laatst lukte. Na 7 dagen zonder geslaagde controle krijgen de beheerders een mail, want stilte lijkt anders op "alles in orde". Zonder cron of tick werkt ook die mail niet; dan toont beheer een waarschuwing.
  - **Vanaf de eerste release.** De controle zit in de eerste release met echte leden, want een versie zonder controle hoort nooit van een update.
- **Beveiligingspatches installeert de app zelf** (besloten op 28 december 2026), standaard aan en uit te zetten door een beheerder. Een vrijwilliger leest een mail soms pas na dagen of weken.
  - Alleen een ondertekende patchversie van dezelfde minor die als beveiligingspatch gemarkeerd is, 's nachts, met dezelfde stappen als Bijwerken in één klik: back-up, gezondheidscheck en automatisch terugzetten.
  - Daarna krijgen de beheerders een mail, ook als het mislukte, en komt er een regel in het auditlog. Een mislukte patch probeert de app niet elke nacht opnieuw.
  - **Dit lukt niet op elke hosting.** Nodig zijn een tijdtrigger, een map waarin PHP mag schrijven, uitgaand verkeer naar GitHub, de extensies `zip` en `sodium`, een PHP-versie die hoog genoeg is, en ruimte voor twee releases en een back-up. Een goedkoop pakket mist soms een van deze.
  - **De app test het vooraf.** De installer en daarna Onderhoud controleren elk punt echt, met een testbestand en een verzoek naar GitHub. Onderhoud toont "Automatisch bijwerken werkt hier" of wat er ontbreekt en waar de beheerder dat in het hostingpaneel aanzet. Een schakelaar die aan staat terwijl het niet kan, geeft valse zekerheid; de app toont dan dat de vereniging zelf moet bijwerken.
  - **In stappen.** Een verzoek mag op goedkope hosting soms maar 30 seconden duren. Downloaden, uitpakken, back-up en migraties zijn daarom losse stappen, die een volgende run van cron of tick oppakt. Omzetten naar de nieuwe versie komt als laatste: stopt het eerder, dan draait de oude versie gewoon door.
  - **Als het niet kan**, in deze volgorde: de knop Bijwerken als alleen de tijdtrigger ontbreekt; de zip via FTP volgens de handleiding als PHP niet mag schrijven; de app offline tot dat gedaan is als het advies dat zegt.
  - De handtekeningsleutel wordt hiermee waardevoller voor een aanvaller: wie die heeft, bereikt elke installatie. De sleutel staat nooit in de repository; het taakplan van fase 6b kiest waar wel en wie er een release mee tekent.
- **App offline zetten** (besloten op 28 december 2026), als noodrem bij een ernstig lek of een misbruikt account. Een paar dagen zonder app is op te vangen, gelekte namen en adressen niet.
  - Op twee manieren: een knop in Onderhoud, en een bestand `shared/offline` dat de beheerder in het hostingpaneel aanmaakt. Het bestand werkt ook als de app of een beheerdersaccount niet te vertrouwen is. De knop maakt hetzelfde bestand.
  - De app kijkt daarnaar vóór de autoloader, zodat ook een lek in een pakket niet te bereiken is. Elk verzoek krijgt 503: een korte pagina in het Nederlands of Engels, en `problem+json` met de code `app_offline` voor de API en MCP. `mcp:server` en de taken van de scheduler stoppen ook, behalve de updatecontrole en een beveiligingspatch.
  - De server kiest de taal van de browser (`Accept-Language`): Engels als dat vóór Nederlands staat, en anders Nederlands (besloten op 28 december 2026). Er is geen keuze op de pagina zelf. Het antwoord heeft `Vary: Accept-Language` en `Cache-Control: no-store`, zodat niemand een bewaarde pagina ziet als de app weer online is. Het goedgekeurde ontwerp toont het Nederlands; het Engels heeft dezelfde opbouw. Dit geldt ook voor de pagina "De app komt eraan" (fase 6b).
  - De pagina is één HTML-bestand per taal, met de stijl erin, zonder script en zonder iets op te halen: de rest van de app antwoordt dan niet. Er is dus geen foto en geen extern lettertype: ze gebruikt het lettertype van het systeem. Er is ook geen animatie. Ze krijgt een eigen CSP die alleen die stijl toestaat. Ze noemt geen vereniging, want de instellingen zijn dan niet te lezen. "Opnieuw proberen" is een link naar `app/`.
  - Een app die uit de cache van de telefoon opent, gaat bij die code zelf naar `/`, waar de pagina ook staat (`docs/plans/phase-5-offline.md`, Ontwerp, punt 9). Is de app weer online, dan stuurt `/` door naar `app/`, zodat herladen daar werkt.
  - De bestanden onder `/app/` komen van de webserver, zonder PHP. Een regel in `.htaccess` kijkt daarom ook naar `shared/offline` en stuurt die verzoeken naar PHP, dat de pagina met 503 geeft. Zonder die regel opent de app gewoon en mislukt elk verzoek. Voor nginx komt dezelfde regel in het voorbeeld in `docs/operations.md`.
  - Weer online gaat door het bestand weg te halen; een update doet dat nooit zelf.
  - De ontwikkelaar kan een installatie niet op afstand offline zetten, en de app doet het nooit zelf: één vals alarm of een gekaapt releasekanaal legt anders elke vereniging tegelijk plat.
  - Tegen een lek in PHP of de webserver helpt dit niet; dan sluit de beheerder de site af in het hostingpaneel.
- **Een advies per lek.** Elke melding zegt wat de vereniging doet: "werk deze week bij", of "zet de app offline tot je hebt bijgewerkt". Dat tweede alleen bij een ernstig lek dat zonder inloggen te misbruiken is.
- **Status in één oogopslag:** versie, PHP-versie en einddatum, laatste back-up, open adviezen, een test of de `Authorization`-header werkt, welke tijdtrigger actief is met de laatste run, en de laatste verzonden mail met een knop "Testmail sturen".
- **Bijwerken in één klik:** handtekening controleren → database-back-up (downloadbaar) → nieuwe versie uitpakken naast de oude in `releases/<versie>/` → migraties → root-`.htaccess` naar de nieuwe map → gezondheidscheck. Mislukt een stap, dan zet de app zelf de vorige map en de back-up terug.
- **Terugzetten** naar de vorige versie blijft beschikbaar tot de volgende update. Daarom zijn migraties vanaf de eerste release altijd terugdraaibaar: alleen toevoegen, nooit tabellen of kolommen weggooien (ADR 0005). Vóór de eerste release mag dat wel, want dan heeft nog geen installatie gegevens.
- **Data staat buiten de releases**, in `shared/`: instellingen en geheimen (`.env.local.php`), uploads, back-ups en logs. Een update raakt die nooit. Elke release leest `.env.local.php` uit `shared/` via de `dotenv_path`-optie van Symfony Runtime (fase 6b); cache staat per release, logs in `shared/`.
- Alleen beheerders mogen bijwerken, de app offline zetten en het automatisch bijwerken uitzetten, en ze bevestigen eerst met een code per mail, tenzij ze in de laatste 15 minuten inlogden of bevestigden.

**Wat toch kennis of hulp vraagt.**

- De eerste installatie: eenmalig, met een stappenhandleiding (FTP-upload + web-installer, circa 30 minuten).
- Grote versies (v4 → v5) en een hogere minimale PHP-versie: de app kondigt ze vooraf aan, met een eigen handleiding; de ontwikkelaar is vangnet, geen vereiste.
- Hosts die PHP niet laten schrijven in de app-map: dan dezelfde stappen handmatig, via FTP volgens de handleiding.
- Een lek zonder patch: de beheerder kan MCP en API-tokens met één schakelaar uitzetten tot de fix er is.

**Handleiding voor de beheerder** in `docs/admin-guide/`, in gewone taal en met schermafbeeldingen: bijwerken, terugzetten, back-up terugzetten, PHP-versie wijzigen in gangbare hostingpanelen, en wat te doen bij een beveiligingsmelding. Een webbeheerder zonder dev-achtergrond loopt hem door in de testsessie na de eerste release; wat onduidelijk is, wordt herschreven.

## Overstap naar Symfony 8.4 LTS

v4 start op 7.4 LTS en stapt in 2028 over naar 8.4 LTS (verwacht november 2027), ruim vóór de 7.4-bugfixes stoppen in november 2028. Wat nu al gebeurt, maakt die overstap een gewone release.

**Wat 8.x brengt dat hier van pas komt.** Tot de overstap bouwt v4 dit zelf achter een kleine eigen interface, gemarkeerd met `@upgrade-8.4`, zodat het later één vervanging is.

| Symfony 8.x | Waarvoor in dit project | Tot dan op 7.4 |
| --- | --- | --- |
| Sudo mode: bevestigen vóór gevoelige acties ([8.2](https://symfony.com/blog/new-in-symfony-8-2-sudo-mode)) | Bijwerken, terugzetten, rollen wijzigen, tokens aanmaken | Eigen controle: ingelogd of bevestigd in de laatste 15 minuten (`RecentAuthentication`) |
| `#[Lock]` op controllers tegen gelijktijdige verzoeken ([8.2](https://symfony.com/blog/category/living-on-the-edge?page=2)) | Twee lopers tegelijk op de laatste plek; dubbel klikken op Bijwerken | Laatste plek: slot op de rij van de ronde in de database (ADR 0005); Bijwerken: Lock-component met bestandsopslag |
| `#[Encrypted]` voor Doctrine-velden ([8.2](https://symfony.com/blog/category/living-on-the-edge?page=2)) | Telefoon en adres versleuteld opslaan | Velden onversleuteld, achter toestemming |
| Eenmalige ondertekende URL's ([8.2](https://symfony.com/blog/category/a-week-of-symfony?page=1)) | Niet nodig: een uitnodiging werkt één keer en moet dus opgeslagen zijn, en inloggen per mail gaat met een code | Uitnodiging en inlogcode als eigen entiteit, met hash en verloopdatum |
| `#[Serialize]` voor controller-uitvoer en betere request-mapping, ook uploads in DTO's ([8.1](https://symfony.com/blog/symfony-8-1-curated-new-features)) | Dunnere controllers, logo-upload | Serializer handmatig aanroepen |
| SSRF-allow-list in HttpClient ([8.1](https://symfony.com/blog/symfony-8-1-curated-new-features)) | Updater haalt alleen bij GitHub op | Vaste host-check in de updater |

**Nu al voorbereiden (vanaf fase 0).**

- **Nul deprecations:** PHPUnit faalt op deprecation-meldingen, plus PHPStan-deprecationregels.
- **Vooruitkijk-job in CI:** een wekelijkse, niet-blokkerende run met de nieuwste Symfony 8 en PHP 8.5. Wat daar breekt, komt meteen als issue binnen.
- **Alleen afhankelijkheden die Symfony 8 al ondersteunen**, zoals `symfony/mcp-bundle` (7.3 én 8).
- **Rector met de Symfony-regels** in de repo, om de overstap grotendeels automatisch te doen.
- **Alleen attributen**, geen verouderde configuratievormen.

**De overstap zelf (begin 2028).**

1. Wachten tot 8.4 een paar patchreleases heeft (rond februari 2028).
2. Op een branch: `extra.symfony.require` naar `8.4.*`, `composer update`, Rector, tests, alle `@upgrade-8.4`-plekken vervangen.
3. Proefinstallatie, daarna een gewone release (v4.x) via de knop Bijwerken; terugzetten blijft mogelijk.
4. In dezelfde periode PHP naar 8.5, omdat de security-ondersteuning van PHP 8.4 eind 2028 stopt; de app waarschuwt de beheerder vooraf.

## Implementatieplan

Fase 0 tot en met 6c vormen de MVP: na fase 2 is de API bruikbaar, na fase 6c is de MVP klaar en kan de uitrol beginnen. Daarna volgen de uitbreidingen U1 tot en met U11: extra functies, elk los aan of uit te zetten, in volgorde van aanpak (zie Uitbreidingen na de MVP). De overstap van bestaande installaties is een apart project. Elke fase levert iets testbaars op en krijgt bij de start een eigen gedetailleerd taakplan (test eerst, kleine commits).

Fase 3, 4 en 5 hangen alleen van de API af; MCP (fase 4) gaat vóór de frontend (fase 5).

### Fase 0 — Basis

- [x] Oude repo afgerond (verwijzing in de README, tag `v3-mit-final`, hernoemd naar `buurtpreventie-legacy`); nieuwe repo `zabuto/buurtpreventie` met `main` en `develop` (zie Werkwijze), en `LICENSE` (PolyForm NC + `Required Notice:`) vanaf de eerste commit.
- [x] Symfony 7.4 LTS-skelet, PHP 8.4, modulaire mapindeling uit Codestructuur, PHPat-regels in PHPStan, docs/glossary.md, docs/architecture.md met voorbeeld, ADR 0001 over de structuur, en de generator app:make:use-case.
- [x] CI (GitHub Actions): PHPStan level max, Mago (opmaak, lint en analyse), PHPUnit, `composer audit`, controle op deprecations, wekelijkse vooruitkijk-job met de nieuwste Symfony 8 en PHP 8.5, Rector met Symfony-regels; Dependabot met automatisch samenvoegen van groene patch- en minor-updates (minor niet onder 1.0), wekelijkse audit-run, SECURITY.md en privé melden van kwetsbaarheden aan.
- [x] `AGENTS.md` + `CLAUDE.md`, en `docs/` met `getting-started`, `configuration`, `architecture`, `operations`, `testing`, `gotchas`, `writing`, `code-style`.
- [x] Dependabot-cooldown van 7, 7 en 14 dagen voor patch-, minor- en major-updates van Composer en 7 dagen voor actions en de images in `compose.yaml`, zonder uitzonderingen, en een Composer-cooldown van 24 uur (zie Beveiligingsupdates en zelf bijwerken).
- [x] Codescan in CI met Opengrep en een eigen regelset met regeltests, als verplichte check op `develop`; CI kiest de Opengrep-versie zelf binnen de huidige major, met cooldown, en `composer update` en de wekelijkse workflow melden een nieuwe major (zie Beveiligingsupdates en zelf bijwerken).

**Klaar als:** CI groen op een lege app; `docs/getting-started.md` brengt een nieuwe dev in één keer tot een draaiende lokale omgeving.

### Fase 1 — Domein en use cases

- [x] Entiteiten in `src/*/Domain` met Doctrine-mapping volgens het verbeterde model; nieuw zijn ook `ApiToken`/`Setting`. De conversie uit v3 volgt in fase 6a.
- [x] Use cases in UseCase/ per module, elk met invoerklasse, handler en later de adapters (zie Codestructuur): `SignUpForRound`, `WithdrawFromRound`, `CreateRound`, `ChangeRound`, `ReportRoundResult`, `AddRoundComment`, `SendReminders`, `NotifyBuddyNeeded`, …
- [x] Voters per onderwerp en de module Audit (elke schrijvende handler legt een auditregel vast, met test); regels uit de oude `WalkService` (minimum lopers, inactieve lopers uit toekomstige rondes, eigen melding verwijderen) als unit tests vastgelegd; fixture-sets demo, test en edge (zie Voorbeelddata); de set v3 volgt met de conversie in fase 6a.
- [x] Database: lokaal MariaDB 10.11 (`compose.yaml`), omdat shared hosting meestal MariaDB biedt. CI draait de migraties vanaf een lege database en de databasetests op MariaDB 10.11 en 11.8 én MySQL 8.4, omdat niet elke hoster MariaDB heeft en Doctrine niet alles gelijktrekt: gegenereerde migraties, collation en gelijktijdige schrijfacties kunnen per database verschillen. Standaard-tabelopties in `doctrine.yaml`: `utf8mb4` met `utf8mb4_unicode_ci`, dat op beide bestaat. Wat mensen intypen en waarop de app zoekt (e-mailadressen, namen) is hoofdletterongevoelig: `Anke@example.org` en `anke@example.org` zijn hetzelfde adres. Namen zijn ook accentongevoelig: zoeken op "Jose" vindt "José". De app maakt in PHP een zoeksleutel, vóór opslag en vóór het zoeken, zodat zoeken en unieke sleutels niet van de collation afhangen; de weergave blijft zoals getypt. Bij leden zijn e-mailadres en weergavenaam uniek: twee leden mogen dezelfde volledige naam hebben, maar in rondes en lijsten staan ze met een eigen weergavenaam ("Jan H." en "Jan B."). Geheimen (inlogcode, uitnodiging, API-token) zijn de uitzondering: die worden exact vergeleken, als hash. Geen eigen SQL, behalve in een repositorymethode met een integratietest op beide. Coördinaten zijn twee getallen in WGS84 (`DECIMAL(9,6)`), geen spatial types.

**Klaar als:** alle domeinregels uit de oude app hebben een test, en de migraties en databasetests draaien op MariaDB 10.11 en 11.8 én MySQL 8.4.

**Ter goedkeuring in het taakplan:** `dama/doctrine-test-bundle` als nieuwe dev-afhankelijkheid. Elke databasetest rolt dan terug, en controles filteren op het id van wat de test zelf aanmaakt, nooit op de hele tabel. De test voor twee lopers die tegelijk aanmelden (review-focus 1) zet DAMA voor zichzelf uit: hij werkt met twee eigen verbindingen die echt committen, en ruimt zijn rijen zelf op. Het schema staat er vóór de tests, omdat MariaDB bij DDL stil commit.

### Fase 2 — REST-API v1

- [x] Auth: sessie met eigen authenticators voor wachtwoord, code per mail en uitnodiging (geen `json_login` en geen inloglink), CSRF en ingelogd blijven (90 dagen); authenticator voor API-tokens (zie hieronder); `/me/tokens`; aan- en afmelden namens een loper (coördinator); auditlog-endpoints. Vastgelegd in [ADR 0006](../adr/0006-authentication.md); de uitwerking staat in `docs/plans/phase-2.md`.
- [x] Authenticator voor `Authorization: Bearer <token>` (vastgelegd op 15 november 2026):
  - hij neemt elk verzoek op de API-firewall aan, zodat een ontbrekend token net zo geweigerd en gelogd wordt als een fout token;
  - hij zoekt het token op de SHA-256-hash; het token zelf staat nergens, en draagt geen inhoud en geen controlegetal;
  - één `match` met elke reden om te weigeren: onbekend, ingetrokken, verlopen, lid gedeactiveerd of gewist (review-focus 4: het token werkt meteen niet meer);
  - een weigering is een 401 zonder body, met `WWW-Authenticate: Bearer`; de reden gaat alleen naar ons log, in woorden die het datamodel niet prijsgeven, en de exceptie draagt een algemene melding;
  - bij succes: `markUsed()` op het token en `ExecutionContext` gevuld met het lid, de rollen van het lid en kanaal `api` (of `mcp` in fase 4), zodat er één bron is voor wie de actie uitvoert;
  - geen JWT: dat is niet meteen in te trekken zonder toch bij elk verzoek op te zoeken, de inhoud is leesbaar, en één gelekte sleutel ondertekent elk token.
  Het werd een eigen authenticator, geen `access_token` met handler: die slaat een verzoek zonder header over.
- [x] **Afwijking: scopes per verzoek, niet in de Voters** (beslissing 17 van `phase-2.md`). Een listener op de tokenfirewall eist `read` voor `GET` en `HEAD`, `write` voor de andere methodes en `admin` voor `/api/v1/admin/`; de Voters gaan alleen over rollen. Rol én scope moeten kloppen, en één test dekt elke scope.
- [x] **Afwijking: Identity vindt een lid via `Shared\Domain\MemberDirectory`, niet via een use case** (beslissing 4 van `phase-2.md`): een use case vraagt een Voter, en bij inloggen is nog niemand ingelogd. De user provider leest rollen en status bij elk verzoek opnieuw.
- [x] Alle endpoints uit het API-ontwerp behalve Systeem en Onderhoud (fase 6b en 6c), `problem+json`-fouten, OpenAPI via NelmioApiDocBundle. De spec noemt per operatie het geslaagde antwoord met zijn uitvoer en de problem-antwoorden (`phase-2.md`, T14 en T21).
- [x] Functionele tests per endpoint plus één matrixtest rol × actie (`HttpMatrixTest`), naast de matrix op de Voters.
- [x] Opengrep-regelset uitgebreid voor wat deze fase toevoegt: verzoekinvoer naar SQL en bestandspaden, inloggen en CSRF; elke regel met een regeltest.

**Klaar als:** de OpenAPI-spec dekt elk endpoint, de matrixtest is groen, en `curl` met een token kan een lid aanmelden voor een ronde.

### Fase 3 — Branding en configuratie

- [x] `Setting`-repository met standaardwaarden, `/admin/settings`, logo-upload, `GET /config`, `manifest.webmanifest`. De uitwerking staat in `docs/plans/phase-3.md`; de afwijkingen staan bij Branding en configuratie.
- [x] E-mailtemplates (uitnodiging, inlogcode, herinnering, nieuwe ronde zoekt loopmaatje, loopmaatje afgemeld) met branding en `nl`/`en`; altijd met een tekstversie, geen informatie die alleen in een afbeelding staat, en zo min mogelijk persoonsgegevens in de mail zelf.
- [x] Berichten gaan pas na de commit uit, niet binnen de transactie; een test bewijst dat een teruggedraaide wijziging niets verstuurt.
- [x] Hashketen in het auditlog, vastgelegd in [ADR 0007](../adr/0007-audit-hash-chain.md) (beslissing 16 van fase 1, besloten op 16 november 2026), vóór de conversie van fase 6a, die de eerste echte regels schrijft. Hij maakt geknoei zichtbaar voor wie de database kan wijzigen maar niet bij de bestanden kan, zoals bij een SQL-injectie of een gelekte databaselogin; wie ook bij de bestanden kan, houdt hij niet tegen.
  - **HMAC-SHA-256 met een eigen sleutel** `AUDIT_SECRET` in `.env.local` of `.env.local.php`, buiten de database en los van `APP_SECRET`, zodat het vervangen van `APP_SECRET` de keten niet breekt. Zonder sleutel is een geldige keten niet na te maken. De installer van fase 6b maakt de sleutel aan, zoals de andere geheimen.
  - **De hash dekt alleen wat nooit verandert**: id, tijdstip, lid-id, actie, onderwerp en kanaal, plus de hash van de vorige regel. De naam van de uitvoerder valt erbuiten, zodat wissen hem kan vervangen door "verwijderd lid".
  - **De gewijzigde velden krijgen een eigen hash**, en de keten loopt over die hash. Wissen haalt de inhoud weg en laat de hash staan: van die regel is de inhoud dan niet meer te controleren, de keten wel.
  - **De controle begint bij de eerste regel.** Opruimen volgens de bewaartermijn (fase 6b) legt zichzelf vast als ondertekende regel in het log, zodat de keten vanaf daar te controleren blijft; de regels daarvoor staan in ADR 0007.
  - **Een slot op één rij met de laatste hash**, als laatste stap van de transactie, zodat twee gelijktijdige schrijfacties nooit aan dezelfde vorige regel koppelen. Het zet alle schrijfacties achter elkaar, wat bij tientallen gebruikers niets uitmaakt; omdat het altijd als laatste komt, kan het niet vastlopen op het slot van een ronde.
  - `app:audit:verify` meldt "intact tot en met …" of de eerste regel die niet klopt; Onderhoud (fase 6c) toont hetzelfde.
  - Tests: een gewijzigde, verwijderde of tussengevoegde regel valt op; wissen en opruimen breken de keten niet; twee gelijktijdige schrijfacties op MariaDB en MySQL geven een kloppende keten.
- [x] Aanvulling: de controle van een draaiende app van buitenaf staat in platte tekst in `hurl/`, één `.hurl`-bestand per onderwerp dat zelf inlogt en op zichzelf draait; de Postman-collectie is weg. `OpenApiCoverageTest` houdt elk verzoek uit die bestanden tegen de OpenAPI-spec. Hurl draait buiten `composer check` en CI, omdat het een draaiende app met Mailpit nodig heeft; `docs/testing.md` beschrijft het commando. De uitwerking staat in `docs/plans/phase-3-hurl.md`.
- [x] Aanvulling: elke PHPUnit-run krijgt een eigen testdatabase en gooit die aan het eind weg, zodat twee runs op één machine (twee terminals of twee agent-sessies) elkaars tabellen niet weghalen. In `AGENTS.md` staan de afspraken die erbij horen: tijdens het werk alleen de geraakte tests, de volledige `symfony composer check` één keer voordat een taak klaar is, en één sessie tegelijk op de ontwikkeldatabase. De metingen en de afweging staan in `docs/plans/phase-3-check-speed.md`.

**Klaar als:** een tweede vereniging alleen via `/admin/settings` en de logo-upload (API) een eigen naam, logo, kleuren en teksten krijgt, zonder codewijziging; het beheerscherm in fase 5b gebruikt dezelfde endpoints.

### Fase 4 — MCP-server

- [x] `symfony/mcp-bundle` + `mcp/sdk` (minor vastgepind), tools als `…Tool`-klasse in de map van de use case: dunne wrappers om de handler, met een pariteitstest tegen de REST-controller. De uitwerking staat in `docs/plans/phase-4.md` en [ADR 0008](../adr/0008-mcp-server.md); de afwijkingen staan bij MCP-server.
- [x] Use case `RoundStatistics` met de tool `round_statistics` (het scherm volgt in uitbreiding U5); token-scopes, rate limit, audit `via: mcp`, DNS-rebinding-instelling.
- [x] Tests met de SDK-client in PHPUnit: elke tool, en elke tool geweigerd zonder juiste scope of rol.
- [x] Aanvulling: `staffing_gaps` en `list_rounds` (en `GET /staffing-gaps` en `GET /rounds`) zeggen per ronde of de vrager er zelf op staat (`signedUp`). Bij de handmatige test zette Claude Code de eigen rondes van een loper anders tussen de rondes om bij aan te schuiven; het scherm van fase 5 heeft het veld ook nodig. Een open punt uit `docs/plans/phase-4.md`.
- [x] Aanvulling: grenzen tegen misbruik van tokens. Grenzen per token voor API en MCP samen, een e-mail bij een nieuw token en bij de daggrens, een overzicht van alle tokens en intrekken per lid voor de beheerder, MCP per rol (`mcpRoles`) en per lid (`mcpAllowed`), en `monthly_report` als concept. De uitwerking staat in `docs/plans/phase-4-misuse-guards.md`.

**Klaar als:** de MCP Inspector alle tools ziet en Claude Code met een token `staffing_gaps` en `sign_up_for_round` kan gebruiken.

### Fase 5 — Frontend voor de loper, mobiel

**Eerst ontwerp.** De schermen voor de loper op telefoonformaat staan in een ontwerp-canvas; het taakplan
(`docs/plans/phase-5.md`) beschrijft hoe een scherm goedgekeurd wordt; alleen een goedgekeurd scherm wordt gebouwd. De schermen en hun status staan in `docs/design/walker/mobile/README.md`. Andere rollen en brede schermen volgen in fase 5b en 5c.

**Vijf delen** (besloten op 26 en 27 december 2026), elk met een eigen branch en pull request: basis en proef (`docs/plans/phase-5.md`, ook de beslissingen voor alle delen), welkom en account (`docs/plans/phase-5-account.md`), rondes, resultaat en kalender (`docs/plans/phase-5-rounds.md` en `docs/plans/phase-5-round-actions.md`; gesplitst in 3a en 3b op 27 december 2026), en offline en afronding (`docs/plans/phase-5-offline.md`). Account gaat vóór de rondes, omdat het ontwerp daarvan bijna helemaal goedgekeurd is.

- [x] `frontend/`: buildless app (ES-modules, gevendorde Lit-bundel, geen importmap), die alleen `/api/v1` aanroept. Begin met een proef (inloggen en "Zoekt een loopmaatje") om Lit te leren kennen, met de gebruikte patronen in docs/frontend.md.
- [x] Deel 1: inloggen, code, start (ook tijdens een ronde) en de doodlopende schermen; axe-core in CI.
- [x] Deel 1: de ADR over Lit (`docs/adr/0010-lit-frontend.md`).
- [x] Deel 2: uitnodiging en wachtwoord instellen, mijn gegevens, meldingen, weergave (licht of donker, tekstgrootte), taal, app op de telefoon (uitleg om te installeren), koppelingen (tokens), activiteit, spoed en contact, een link naar de handleiding (geen ledenlijst voor de loper, fase 5 beslissing 43).
- [ ] Deel 3a: ronde bekijken en meelopen, mijn rondes, kalender (week met dagdelen, en een lijst).
- [ ] Deel 3b: afmelden, opmerking, terugmelden, niet doorgegaan, ronde plannen, wijzigen en verwijderen.
- [ ] Deel 4: PWA met service worker en offline lezen; geen kapotte links.
- [ ] Alle delen: mobiel eerst en WCAG 2.2 AA (zie Frontend).
- [ ] Deel 4: `ACCESSIBILITY.md` in het Engels met een korte Nederlandse samenvatting, met een link in de README: het doel (WCAG 2.2 AA), hoe het getest is en op welke toestellen, wat nog niet werkt en hoe het dan wel kan, en hoe je een probleem meldt. Alleen wat echt getest is, dus pas als de schermen er zijn, en zonder belofte van een antwoord of oplossing (`.github/CONTRIBUTING.md`). Daarbij een eigen issueformulier, `.github/ISSUE_TEMPLATE/accessibility.yml`, dat vraagt naar toestel, browser, hulpmiddel en wat er niet lukt. Elke release loopt de lijst met bekende beperkingen na.
- [x] Beveiligingsheaders voor de statische frontend via `.htaccess`: CSP `default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'`, en `Permissions-Policy: camera=(), microphone=(), geolocation=()`. Geen inline scripts of stijlen, dus ook geen `'unsafe-inline'`.
- [x] Geen zoekmachines: `robots.txt` met `Disallow: /` en `X-Robots-Tag: noindex, nofollow` op frontend en API.

**Klaar als:** elk scherm van de oude app dat een loper gebruikt een tegenhanger heeft, een loper op een telefoon in drie tikken kan aanmelden en de eigen code niets gebruikt wat Safari 15 mist. De evaluatie van Lit staat in een ADR.

**Besloten in het taakplan:** geen Renovate. Een wekelijkse job opent een issue zodra er een nieuwe Lit-release buiten de cooldown is, en `tools/vendor-lit.php` haalt hem gecontroleerd binnen (ADR 0004: Renovate zou een token met schrijfrechten nodig hebben om CI op zijn pull requests te laten draaien).

Afwijkingen in deel 1 (`docs/plans/phase-5.md`, beslissingen 4, 20 tot en met 22, 28, 38, 51, 52, 68 en 71): de app gebruikt het systeemlettertype en het ontwerp Inter; de API kreeg `walkers`, `outcomeKind`, `actions`, `channel` en `recentlyAuthenticated`, zodat de schermen geen regels kopiëren en geen ronde apart hoeven op te halen; bevestigen kan ook met een code per mail; een vereniging kiest een kleurthema of eigen kleuren; een browser die wel modules maar geen ES2021 kent, krijgt ook de melding dat hij te oud is.

### Fase 5b — Frontend voor coördinator, analist en beheerder

Op dezelfde basis als fase 5, eerst op een telefoon, met een eigen ontwerp- en goedkeuringsronde.

- [ ] Coördinator: namens een loper aan- en afmelden, elke ronde wijzigen, annuleren en verwijderen, geschiedenis van een ronde, een nieuwe uitnodiging laten sturen.
- [ ] Analist: terugmeldingen met filter en de samenvatting (het statistiekscherm volgt in U5).
- [ ] Beheerder: instellingen met logo, icoon en kleurthema of eigen kleuren (contrastmelding in gewone taal, zie `docs/design/themes.md`), de schakelaars voor API-tokens en MCP, MCP per rol (`mcpRoles`) en per lid (`mcpAllowed`, ook voor alle gekozen leden in één keer terug te zetten), per lid zien of AI-apps aan staan, het overzicht van alle API-tokens met intrekken per lid, het uur van de mail over open rondes (`openRoundsMailHour`), de rijen van Contact en melden, leden met rollen, (de)activeren, wissen en uitnodigen, startpunten en uitkomsten met archiveren, het auditlog.
- [ ] Beheerder: de contactgegevens van de coördinator (naam, e-mail, telefoon), die elke loper op Spoed en contact ziet (besloten op 26 december 2026).
  - Ze staan los van het account van de coördinator. Alleen de beheerder wijzigt ze, zoals elke instelling; een coördinator die niet gebeld wil worden, vraagt de beheerder het nummer leeg te laten.
  - Bij het telefoonnummer staat een waarschuwing: "Elke loper ziet dit nummer. Vul alleen een nummer in als de coördinator dat goed vindt."
  - Zonder nummer staat er geen knop Bellen, zonder e-mailadres geen knop Mailen.
- [ ] Een logo of icoon als SVG kiezen: de browser van de beheerder maakt er een PNG van en stuurt alleen die op.
  - De server blijft SVG weigeren. Een SVG kan scripts bevatten, en die zouden draaien op het adres van de app als iemand het bestand rechtstreeks opent.
  - Mails en het beginscherm van een iPhone hebben toch een PNG nodig.
  - Het kan zonder nieuwe afhankelijkheid: de browser tekent de SVG in een `<img>`, waar scripts niet draaien, op een canvas. De PNG past binnen de grenzen van de API (logo hooguit 2048 × 2048 pixels, icoon vierkant en minstens 512 × 512, hooguit 2 MB) en houdt een doorzichtige achtergrond.
  - Te testen in Chromium, WebKit en Firefox: een SVG zonder vaste breedte en hoogte, en een SVG met een script of een verwijzing naar een ander adres.

**Klaar als:** elk overig scherm van de oude app een tegenhanger heeft en elke schrijfactie van deze rollen via de app kan.

### Fase 5c — Frontend op tablet en desktop

- [ ] Responsive vanaf de mobiele schermen: de week in Kalender met de dagen als kolommen en met pijltjestoetsen, en Start als dashboard met de maandkalender (Kalender (loopschema)); lijsten en formulieren die de breedte benutten; de navigatie voor een breed scherm.
- [ ] De kalender leest op een breed scherm in dezelfde volgorde als op een telefoon: per dag, met ochtend, middag en avond, en dan de volgende dag (`docs/plans/phase-5-rounds.md`, Ontwerp, punt 13). De HTML blijft per dag, met elke dag als groep met een naam; alleen de CSS zet de dagen naast elkaar, met de dagdelen van boven naar beneden. De blokken met een ronde zijn die van de telefoon. Dezelfde test op de volgorde, ook met Tab, draait op de breedte van een desktop.
- [ ] Het vinkje "Ingelogd blijven" vanaf 768 px en in een smal venster zonder aanraakscherm, standaard uit (fase 2, beslissing 9); op een telefoon blijft de loper altijd ingelogd, zonder vinkje (fase 5).
- [ ] Browsertests op tablet- en desktopbreedte naast die van fase 5.

**Klaar als:** elk scherm van fase 5 en 5b op 768 en 1280 px breed bruikbaar is, met axe-core schoon en alleen met het toetsenbord te bedienen.

### Fase 6a — Conversie v3 → v4

Na fase 2 tot en met 5c staat het model dat uitgebracht wordt; de conversie volgt dat model, en de web-installer van fase 6b moet haar kunnen starten.

- [ ] `app:import-v3` met `--dry-run`, volgens Conversie v3 → v4 in Domeinmodel en API-ontwerp, met de beslissingen uit het taakplan van fase 1 (tweede verbinding `legacy`, alleen een lege v4-database, dry-run in een teruggerolde transactie, koppeltabel `legacy_id_map`).
- [ ] Fixture-set `v3`: een verzonnen v3-database met soft-deleted rijen, een verwijderd lid in de historie, een tijd rond de wintertijdwissel, leden met telefoon én mobiel, en een ronde boven het maximum.
- [ ] Review-focus 2 voor de conversie: een v3-tijd in het dubbele uur geeft een waarschuwing en een vaste keuze.
- [ ] Integratietests op MariaDB 10.11 en 11.8 en MySQL 8.4; CI converteert de set `v3`; een korte pagina in `docs/admin-guide/`.

**Klaar als:** `app:import-v3 --dry-run` en `app:import-v3` foutloos draaien op de verzonnen v3-set, de aantallen kloppen, voorbeeldlopers inloggen met een code per mail en niet met hun v3-wachtwoord, en een tweede conversie naar een lege database hetzelfde oplevert.

### Fase 6b — Installeren en releasen

- [ ] Release-workflow: zip met `vendor/`, frontend en `.htaccess` (pad of subdomein, `Authorization`-header) bij elke GitHub Release, met SHA-256 en libsodium-handtekening; patchversies automatisch na een samengevoegde fix. Vóór het zippen schrijft `tools/write-version.php` de versie uit de tag in `VERSION` (`docs/plans/phase-5.md`, beslissing 42). Bij elke release hoort een ondertekend bestand met de versie, of het een beveiligingspatch is en het advies aan de vereniging (Beveiligingsupdates, Dagelijkse controle).
- [ ] De zip wordt gebouwd uit `git archive` met daarna `composer install --no-dev`, zodat de `export-ignore`-regels in `.gitattributes` bepalen wat er op een server komt: geen tests, tools, documentatie, voorbeelddata of ontwikkelconfiguratie (al gebouwd, bewaakt door `tests/Release/ReleaseArchiveTest.php`). Een rooktest pakt de zip uit en controleert dat `src/SampleData/` en `tests/` ontbreken en dat `/api/v1/health` antwoordt.
- [ ] De release bevat de frontend zonder commentaar (besloten op 27 december 2026). In de repository blijft het commentaar staan. Dat scheelt ongeveer 15 KB gecomprimeerd van de 77 KB; op die dag gemeten, met `acorn` over de 48 eigen scripts (62 naar 49 KB) en een schatting van 2 KB voor `app.css`.
  - Een script in `tools/` doet dit bij het bouwen van de zip, na `git archive`. `acorn` vindt het commentaar in JavaScript; dat pakket zit al in `tests/browser`, dus er komt geen nieuw pakket bij. Een vereniging heeft er geen Node voor nodig. Alleen commentaar gaat weg: namen, regels en bestanden blijven zoals ze zijn.
  - `frontend/vendor/` blijft onaangeraakt, want daar staat de licentie van Lit in het commentaar.
  - Het script vergelijkt de code vóór en na met `acorn` en stopt de release bij een verschil.
  - Het draait vóór de versie in `sw.js` (`docs/plans/phase-5.md`, beslissing 32) en vóór de SHA-256 en de handtekening, zodat die over de bestanden gaan die een loper krijgt.
  - De browsertests draaien in de release-workflow op de uitgepakte zip, in de drie engines. Anders krijgt een loper bestanden die niemand testte.
  - ADR 0010 zegt dat de browser de bestanden laadt zoals ze in de repository staan. Die zin krijgt deze uitzondering, met `docs/frontend.md`.
- [ ] Web-installer (eenmalig token): controle op HTTPS, PHP-versie, schrijfrechten en een map binnen een andere applicatie; daarna migraties en eerste beheerder; geen voorbeelddata.
- [ ] De pagina "De app komt eraan", naar het ontwerp `under-construction-mobile` en `under-construction-desktop` in `docs/design/server-pages/`: de server geeft haar met 503 op elk adres behalve dat van de installer, tot de installer klaar is. Ook op `/app/`, met dezelfde regel in `.htaccess` als voor de pagina van een app die offline is (Beveiligingsupdates en zelf bijwerken). Eén HTML-bestand per taal volgens de regels die daar staan, zonder knop; de API antwoordt met `problem+json` met de code `not_installed`. Tests: elk adres geeft haar vóór de installatie, ook `/app/`, en geen enkel adres erna; de taal volgt de browser.
- [x] Eén mail over open rondes op een vast uur, met een instelling voor dat uur (regel onder Status van een ronde), in een eigen branch vóór de scheduler. `NotifyBuddyNeeded` doet dat; tot de scheduler er is, roept niets het aan en gaat er geen mail over open rondes uit.
- [ ] Uiterste tijd voor de mail over open rondes, zodat er ook na een storing 's nachts geen mail uitgaat. Voorstel: 21:00 (`Europe/Amsterdam`), een uur na het laatste uur dat in te stellen is, vast en geen instelling. Draait de scheduler op een dag pas na die tijd voor het eerst, dan gaat er die dag geen mail uit. De rondes wachten op de mail van de volgende dag; een ronde die dan al begonnen is, stond alleen in de app.
- [ ] Vast uur en uiterste tijd voor de herinnering. `SendReminders` kijkt nu alleen naar de dag, dus met een scheduler die elke paar minuten draait, gaat de herinnering vlak na middernacht uit. Voorstel: van 9:00 tot 21:00 (`Europe/Amsterdam`), vast en geen instelling. Draait de scheduler op een dag pas na 21:00 voor het eerst, dan gaat de gemiste herinnering de volgende ochtend vanaf 9:00 alsnog uit (besloten op 25 december 2026), als de ronde dan nog moet beginnen; anders vervalt ze. Wie zich pas na de dag van de herinnering aanmeldt, krijgt er geen, zoals nu. Zet een beheerder `reminderDaysAhead` hoger, dan krijgen de rondes tussen het oude en het nieuwe aantal dagen geen herinnering, want hun dag is al voorbij; het taakplan lost dat op, zonder wie zich later aanmeldt alsnog te herinneren. De mail noemt de dag met de datum en nooit "morgen", zodat de tekst ook klopt op de ochtend van de ronde zelf; dat is nu zo, en een test bewaakt het in `nl` en `en`.
- [ ] Mapindeling `releases/` + `shared/`; `bin/scheduler.php` voor cron en `POST /api/v1/system/tick`, voor herinneringen, mails over open rondes en opruimen volgens bewaartermijnen. Inlogregels gaan na 90 dagen weg en andere auditregels na 24 maanden, en opruimen volgt de regels van [ADR 0007](../adr/0007-audit-hash-chain.md), die alleen de oudste regels van een hashketen in één keer weghalen: de ketens `actions` en `logins` worden elk op hun eigen termijn opgeruimd. Mijn activiteit belooft dit aan elk lid ("Inloggen wordt 90 dagen bewaard, de rest twee jaar.", besloten op 27 december 2026), dus het opruimen is klaar vóór de eerste release met echte leden.
- [ ] Slotbestanden opruimen. Elke limiet maakt per adres, IP-adres of token een leeg bestand in `lock/<env>/` onder `STATE_DIR`, en niets haalt het weg, terwijl een host het aantal bestanden vaak begrenst. Alleen de leeftijd zegt niet genoeg: een slot pakken verandert de datum van het bestand niet, en wie een bestand weghaalt dat een verzoek net opent, laat twee verzoeken tegelijk tellen. Het taakplan kiest tussen opruimen door de scheduler en een vast aantal bestanden, waarbij meer sleutels één slot delen. Een test laat zien dat het aantal begrensd blijft en dat `RateLimitLockTest` slaagt.
- [ ] Instellingen en geheimen als PHP-bestand: de installer schrijft `shared/.env.local.php`, een bestand dat een array teruggeeft. `Dotenv::bootEnv()` laadt `<dotenv_path>.local.php` als eerste en leest dan geen `.env`-bestand meer: dat scheelt werk bij elk verzoek, en een webserver die het bestand toch serveert, voert het uit en toont niets. Het bestand bevat dus elke waarde, ook de standaardwaarden uit `.env`; een wijziging gaat via de installer of Onderhoud, nooit door een `.env.local` ernaast, en `docs/admin-guide/` zegt dat. `composer dump-env` past niet: dat schrijft in de releasemap in plaats van `shared/`, zodat elke update het opnieuw vraagt, en het heeft Composer op de server nodig, wat hosting zonder SSH niet biedt.
- [ ] HSTS (`Strict-Transport-Security: max-age=31536000`) zodra de installer HTTPS heeft gecontroleerd, zonder `includeSubDomains`: de app staat vaak op een subdomein van een domein met andere sites, die anders ook HTTPS moeten hebben.
- [ ] Proefinstallatie op shared hosting, op een subdomein én in een pad, zonder SSH, met cron en testmail. Op een gewoon basispakket, zonder iets aan de webserver te wijzigen: `/app/` en `/app/app.css` geven daar de headers en de compressie (`docs/admin-guide/installation.md`, Web server).
- [ ] `docs/admin-guide/`: SPF, DKIM en DMARC per host, DMARC aanbevolen.
- [ ] De belofte over `/api/v1` (API-ontwerp, Wat `/api/v1` belooft) in `docs/architecture.md` en in de documentatie voor koppelingen, vóór de eerste release.
- [ ] Controle op die belofte met `oasdiff breaking` (Apache 2.0), in elke pull request en in de release-workflow. Eerst een proef op ons eigen `openapi.json` (OpenAPI 3.1): een verdwenen veld en nieuwe verplichte invoer worden gevonden, een nieuw veld en een nieuwe code in een antwoord niet.
  - Ze vergelijkt `openapi.json` met die van de laatste releasetag, niet met `develop`: het gaat om wat er bij verenigingen draait. Zonder releasetag is er niets te vergelijken en slaagt de controle.
  - Het programma zelf, in een vaste versie en met de SHA-256 gecontroleerd. Niet hun GitHub Action: die stuurt de API-beschrijving versleuteld naar hun site en vraagt schrijfrechten op pull requests.
  - Een toegestane uitzondering staat in een bestand in de repository, met de reden erbij.
  - Ze ziet geen ander gedrag bij dezelfde velden, zoals strengere rechten, en geen MCP-tools: die staan niet in `openapi.json`.
- [ ] Eén keer Schemathesis vóór de eerste release: het bedenkt vreemde verzoeken bij `openapi.json` en zoekt een 500 of een antwoord dat niet bij de beschrijving past. Alleen tegen een lokale app met verzonnen voorbeelddata in een eigen database, want het vult die met rommel; nooit tegen een echte installatie. Het komt niet in de repository of in CI. Elke fout die het vindt, krijgt een eigen test.
- [ ] Issueformulieren vóór de eerste release: `.github/ISSUE_TEMPLATE/bug.yml` vraagt naar versie, hosting en stappen, en laat de melder bevestigen dat er geen namen of andere persoonsgegevens in staan. `config.yml` zet lege issues uit en verwijst voor een kwetsbaarheid naar de privémelding uit `SECURITY.md`.
- [ ] `docs/threat-model.md` nalopen: de release-workflow, de installer en de tick krijgen een eigen oppervlak, en wat de repository dan laat zien verliest `(assumed)`, zoals de zip die uit `git archive` wordt gebouwd.

**Klaar als:** installatie volgens `docs/getting-started.md` lukt op shared hosting zonder SSH, op een subdomein en in een pad; herinneringen gaan via cron of tick; de testmail komt aan; de browsertests slagen op de frontend uit de zip, zonder commentaar; een test laat zien dat één run van de scheduler inlogregels ouder dan 90 dagen en andere auditregels ouder dan 24 maanden verwijdert, jongere laat staan, en dat `app:audit:verify` daarna slaagt; een pull request die een veld uit `openapi.json` haalt dat in de laatste release zat, faalt in CI.

### Fase 6c — Bijwerken, onderhoud en overdracht mogelijk maken

- [ ] Scherm Onderhoud: versie, PHP, certificaat, tijdtrigger en laatste mail; updatecheck en beveiligingsadviezen; knoppen Testmail sturen, Nu opruimen en Voorbeelddata wissen.
- [ ] Updater: handtekening controleren, back-up, nieuwe release naast de oude, migraties, omzetten, gezondheidscheck, automatisch terugzetten bij een fout; knop Terugzetten.
- [ ] Beveiligingspatches automatisch installeren, in stappen die een volgende run oppakt, met de controle vooraf of de hosting het kan, de instelling om dat uit te zetten, de mail erna en de mail na 7 dagen zonder geslaagde controle.
- [ ] App offline, naar het ontwerp `maintenance-mobile` en `maintenance-desktop` in `docs/design/server-pages/`: de knop, het bestand `shared/offline`, de pagina met 503 als één HTML-bestand per taal, `/` die anders doorstuurt naar `app/`, en de regel in `.htaccess` (en in het voorbeeld voor nginx) voor `/app/`. Tests: een verzoek laadt dan de autoloader niet, de pagina haalt niets op, de taal volgt de browser, en `/app/` geeft ook 503.
- [ ] Overdracht mogelijk maken: updatebron en vertrouwde sleutels zijn te wijzigen via een ondertekende overdrachtsrelease, en met de hand in Onderhoud. Een echte overdracht is optioneel en nu niet aan de orde.
- [ ] `docs/admin-guide/` in gewone taal: installeren, bijwerken, terugzetten, back-up terugzetten, PHP-versie, cron, testmail, datalek, en de app offline zetten in het hostingpaneel.
- [ ] `docs/privacy/`: een voorstel voor de privacyverklaring en voor de toegankelijkheidsverklaring, en een sjabloon voor het verwerkingsregister, volgens Privacy en AVG. Een begin van de privacyverklaring staat in `docs/plans/phase-6c-privacy-statement.md`. De vereniging past ze aan en zet de verklaringen op haar eigen pagina.

**Klaar als:** de proefinstallatie een beveiligingspatch 's nachts zelf installeert en een kapotte patch zelf terugzet, een onderbroken update de oude versie laat draaien, Onderhoud zonder schrijfrechten of tijdtrigger zegt dat automatisch bijwerken niet kan, het bestand `shared/offline` de app met 503 laat antwoorden, ook op `/app/`, een update én een terugzetting op de proefinstallatie lukken met alleen de stappen uit `docs/admin-guide/`, en een test laat zien dat updatebron en sleutel via een overdrachtsrelease en via Onderhoud te wijzigen zijn. Een overdrachtsrelease naar een echte fork en de toets uit Overdraagbaarheid zijn optioneel. Daarmee is de MVP klaar.

### Testsessie na de eerste release

Tot en met de eerste release test alleen de ontwikkelaar, met de controles uit Frontend; geen fase wacht op een test door anderen. Daarna volgt een testsessie op een staging-installatie van die release, met verzonnen gegevens die vooraf in de app zijn ingevoerd:

- Drie lopers, onder wie de minst ervaren en liefst iemand die een hulpmiddel gebruikt, zoals een schermlezer of vergroting. Zij doen op hun eigen telefoon drie opdrachten zonder hulp: meld je aan bij een ronde die een loopmaatje zoekt, meld je weer af, geef door dat je niets bijzonders zag.
- Een webbeheerder zonder dev-achtergrond doet met alleen `docs/admin-guide/` een update en een terugzetting.

Wat niet lukt of onduidelijk is, wordt een issue voor een volgende release.

### Uitbreidingen na de MVP (U1–U11)

Extra functies, geen onderdeel van de MVP. Ze komen pas na de uitrol van fase 6c, elk met een eigen taakplan, en elke uitbreiding is per vereniging los aan of uit te zetten.

Geen enkele uitbreiding is nodig voor de beveiliging: de MVP is zonder ze compleet. Elke uitbreiding heeft een feature flag (fase 3) met een standaard: wat een nieuw risico voor beveiliging of privacy meebrengt, staat standaard uit en zet de beheerder per vereniging aan; de rest staat aan en kan uit. De volgorde:

1. **Eerst wat lopers snel helpt**, want zij gebruiken de app het meest, en een loopmaatje vinden is het kernprobleem.
2. **Dan wat coördinator en analist helpt.**
3. **Als laatste wat zwaar is of nog uitgewerkt moet worden**, en wat nieuwe risico's voor beveiliging of privacy meebrengt.

Binnen elke groep gaat waarde vóór moeite.

| Uitbreiding | Inhoud | Voor | Waarde | Moeite | Beveiliging en privacy | Standaard | Waarom op deze plek |
| --- | --- | --- | --- | --- | --- | --- | --- |
| U1 | Vast loopmaatje uitnodigen | lopers | hoog | middel | Alleen met toestemming per persoon; geen uitnodigingen via MCP | aan | Pakt het kernprobleem aan: ruim een kwart van de rondes vindt geen loopmaatje |
| U2 | iCal-feed met eigen rondes | lopers | middel | klein | Een geheime agenda-URL, in te trekken; de agenda-app haalt de feed op, dus alleen weergavenamen, geen contactgegevens | uit, per lid aan te zetten | Snelle winst: rondes in de eigen agenda, met de herinnering van de telefoon, ook zonder cron |
| U3 | Reageren op de terugmelding | lopers | laag tot middel | klein | Geen nieuwe risico's | aan | Snelle winst: de andere lopers laten zien of ze het met de ene terugmelding eens zijn |
| U4 | Pushmeldingen | lopers | middel | middel | Nieuwe afhankelijkheid en pushdiensten van derden; alleen als het lid het aanzet | uit | Maakt uitnodigingen (U1) en herinneringen sneller |
| U5 | Statistieken voor analist | analist, coördinator | middel tot hoog | klein | Alleen totalen, geen cijfers per loper | aan | De use case bestaat al sinds fase 4 (MCP); alleen het scherm komt erbij |
| U6 | Offline terugmelden | lopers | laag tot middel | middel | Geen nieuwe risico's | aan | Handig bij slecht bereik; terugmelden kan ook thuis |
| U7 | Terugmelden met spraak | lopers | middel | klein tot middel | De browser stuurt spraak naar zijn maker; opt-in, de server krijgt alleen tekst | uit | Dicteren via het toetsenbord kan al in fase 5; de route via MCP volgt na OAuth (U10) |
| U8 | Vaste export voor politie en gemeente | coördinator | nog te bepalen | klein tot middel | Geen persoonsgegevens in de export | aan | Eerst met de coördinator uitwerken welke cijfers, in welke vorm en hoe vaak |
| U9 | Route en incidentkaart | coördinator, analist | middel | groot | Locatie is gevoelig: toestemming per loper, DPIA en afstemming met het bestuur vooraf | uit | Veel werk en privacy-afwegingen |
| U10 | OAuth voor MCP-clients | lopers via een AI-app | laag | groot | Een eigen autorisatieserver is het grootste nieuwe aanvalsoppervlak; per vereniging aan of uit | uit | Maakt MCP bruikbaar met inloggen in plaats van een token; tot dan werkt MCP met tokens |
| U11 | No-shows bijhouden | coördinator | middel | klein | Een oordeel over betrouwbaarheid is gevoelig: opt-in per vereniging; alleen coördinator en het lid zelf, vaste bewaartermijn, inzage en bezwaar | uit | Helpt de coördinator een loper aan te spreken die vaak niet komt, maar vraagt eerst een privacy-afweging |

### Uitbreiding U1 — Vast loopmaatje uitnodigen

Een loper kan iemand met wie die vaak loopt vragen of die weer meeloopt, maar alleen als die ander dat uitdrukkelijk heeft toegestaan. Standaard kan niemand een ander uitnodigen; de vereniging kan de functie in de instellingen uitzetten.

- [ ] **Toestemming per persoon (opt-in):** lid B zet in het eigen account "A mag mij uitnodigen" aan. Dat kan op eigen initiatief, of na een verzoek van A ("A wil je kunnen uitnodigen voor rondes. Toestaan?"). Een verzoek dat B laat liggen, vervalt na 30 dagen; A ziet nooit of B weigerde, alleen of het is toegestaan.
- [ ] **Altijd terug te draaien:** B kan toestemming per persoon intrekken of alle uitnodigingen pauzeren ("even niet"). A krijgt daar geen bericht over.
- [ ] **Suggesties voor A:** "Vaak met je gelopen" op basis van gezamenlijke rondes in het afgelopen halfjaar. Dat zijn gegevens die A in de rondes al kon zien.
- [ ] **Uitnodigen:** bij een eigen ronde die een loopmaatje zoekt, tikt A op "Vraag B mee". B krijgt een mail (en later pushmelding) met de knoppen "Ik loop mee" en "Kan deze keer niet". "Ik loop mee" meldt B direct aan.
- [ ] **Geen druk:** hooguit één uitnodiging per ronde per maatje, hooguit twee per week per maatje, geen pushmeldingen 's nachts. A ziet alleen "uitgenodigd", "loopt mee" of "kan niet", zonder reden.
- [ ] **Model:** in module `Patrol` de entiteiten `BuddyPermission` (wie mag wie uitnodigen, gepauzeerd tot) en `BuddyInvite` (ronde, van, aan, verstuurd, antwoord); endpoints `GET /me/buddies`, `POST /me/buddies/requests`, `PUT/DELETE /me/buddy-permissions/{memberId}`, `POST /rounds/{id}/invites`, `POST /invites/{id}/response`.
- [ ] **Auditlog en privacy:** uitnodigingen en toestemmingen komen in het auditlog, zichtbaar voor de twee betrokkenen. Geen statistieken per persoon; niet via MCP in de eerste versie, zodat een AI-client geen uitnodigingen kan versturen.
- [ ] **Voorbeelddata:** de `demo`-set krijgt een paar vaste duo's met toestemming, een openstaand verzoek en een gepauzeerd lid.

**Klaar als:** een loper een vast loopmaatje met toestemming in twee tikken uitnodigt, het maatje met één tik meeloopt, en een lid zonder toestemming nooit een uitnodiging krijgt.

### Uitbreiding U2 — iCal-feed met eigen rondes

- [ ] Persoonlijke, alleen-lezen agenda-URL per lid (`/ical/{token}.ics`) met de eigen komende rondes, wie meeloopt en of er nog een loopmaatje nodig is.
- [ ] Eigen token, los van de API-tokens: alleen lezen, in te trekken en te vernieuwen onder Account.
- [ ] Geen contactgegevens in de feed, alleen namen van loopmaatjes.
- [ ] Uitleg in `docs/user-guide/` voor de agenda op iPhone, Android en in Outlook.

**Klaar als:** een loper de eigen rondes in de agenda van de eigen telefoon ziet, en wijzigingen doorkomen bij de volgende verversing van die agenda (dat bepaalt de agenda-app zelf).

### Uitbreiding U3 — Reageren op de terugmelding

Een ronde heeft één terugmelding, van één loper of de coördinator. De andere lopers van die ronde geven er een duim omhoog of omlaag bij, zodat zichtbaar is of ze het eens zijn zonder een tweede terugmelding.

- [ ] Per loper van de ronde één reactie (eens of oneens) op de terugmelding, te wijzigen of in te trekken; in het auditlog.
- [ ] Coördinator en analist zien de reacties bij de ronde; een terugmelding met een "oneens" valt op in het overzicht.

**Klaar als:** een loper die meeliep met één tik laat zien of die het met de terugmelding eens is.

### Uitbreiding U4 — Pushmeldingen

- [ ] Web Push via de service worker, alleen als het lid het aanzet, per soort: herinnering, rondes die een loopmaatje zoeken, uitnodiging van een loopmaatje.
- [ ] Werkt op Android en desktop; op een iPhone pas vanaf iOS 16.4 en alleen als de app op het beginscherm staat. E-mail blijft daarom altijd het hoofdkanaal. De knop om meldingen aan te zetten verschijnt alleen als `Notification` en `PushManager` bestaan.
- [ ] Korte tekst zonder namen ("Je loopt morgen om 20:00"), geen meldingen 's nachts.
- [ ] Herinneringen gaan via de tijdtrigger. De melding over rondes die een loopmaatje zoeken ook: hooguit één per dag, op het uur en met de regels van de mail, dus nooit bij het plannen van een ronde. Alleen een uitnodiging van een loopmaatje gaat direct, want die is aan één lid gericht. Zonder tijdtrigger komen dus alleen uitnodigingen aan.
- [ ] Eén kleine Web Push-bibliotheek als afhankelijkheid, vastgelegd in een ADR.

**Klaar als:** een loper met meldingen aan een uitnodiging en een herinnering op de eigen telefoon krijgt, en een lid zonder toestemming niets.

### Uitbreiding U5 — Statistieken voor analist

Er komt een scherm Statistieken voor analist en coördinator, met exacte cijfers uit de database in plaats van tellingen uit schermafbeeldingen. Er zijn geen externe diensten voor nodig.

- [ ] **Grafieken:** per maand gelopen tegenover niet gelopen (geen loopmaatje), met percentage; per weekdag; per dagdeel; uitkomsten en incidenten per maand; de komende weken met rondes die nog een loopmaatje zoeken.
- [ ] **Filters:** periode, dagdeel en startpunt, en vergelijken met de vorige periode.
- [ ] **API en MCP:** het scherm gebruikt `GET /api/v1/stats?from=&to=&groupBy=month|weekday|daypart` (`RoundStatistics`) en `GET /api/v1/reports/summary?from=&to=` (`SummariseRoundReports`) uit fase 4, die ook de MCP-tools `round_statistics` en `report_summary` voeden. Wat ze missen: geen van beide filtert op dagdeel of startpunt, en de samenvatting geeft per maand alleen de incidenten, niet de uitkomsten.
- [ ] **Getekend als eigen SVG-componenten in Lit**, zonder grafiekbibliotheek. Elke grafiek heeft een titel die de conclusie zegt, een tabelweergave voor schermlezers, en kleur is nooit de enige drager (WCAG).
- [ ] **Privacy:** alleen totalen, geen ranglijsten of cijfers per loper. Een loper ziet alleen de eigen aantallen onder Mijn rondes.
- [ ] **Export:** de getoonde cijfers als CSV; een vaste rapportage voor politie en gemeente volgt eventueel in uitbreiding U8.
- [ ] **Snel op shared hosting:** tellingen als SQL-aggregaties, een dag gecachet in de bestandscache. Meet eerst: `RoundStatistics` telt in PHP over de hele periode (`phase-4.md`, beslissing 14). Meet de tijd en het geheugen één keer met een grote database, bijvoorbeeld twee jaar met 5.000 rondes, op gewone shared hosting, en neem aggregaties en cache alleen op als die meting het vraagt.

**Klaar als:** de analist de grafieken voor elke periode zelf maakt, de cijfers kloppen met een handtelling op de voorbeelddata, en een schermlezer de conclusie en de tabel voorleest.

### Uitbreiding U6 — Offline terugmelden

- [ ] Een terugmelding zonder bereik gaat in een wachtrij in de browser en wordt verstuurd zodra er weer verbinding is; de loper ziet "Wordt verstuurd zodra je weer bereik hebt".
- [ ] Elke terugmelding heeft een eigen ID, zodat dubbel versturen nooit dubbele meldingen geeft.
- [ ] Versturen gebeurt bij het volgende openen van de app, zonder achtergrondsynchronisatie (die Safari niet kent). Op iOS 15 niet: daar draait geen service worker.

**Klaar als:** een terugmelding die in vliegtuigmodus is gedaan, na het uitzetten daarvan precies één keer aankomt.

### Uitbreiding U7 — Terugmelden met spraak (later)

Een loper zegt na de ronde wat er was, in plaats van te typen. Dat helpt onderweg, met koude handen, en voor lopers die moeilijk typen. Opt-in per vereniging, en de browserroute ook per lid.

- [ ] **Dicteren via het toetsenbord:** het notitieveld is groot genoeg en de uitleg wijst op de microfoonknop van het telefoontoetsenbord (iPhone en Android). Dat vraagt geen code en werkt ook op iOS 15; de tip kan al in fase 5 mee.
- [ ] **Microfoonknop in de app:** spraakherkenning van de browser, alleen waar de browser dat ondersteunt; anders is de knop er niet. De tekst komt eerst in het veld, de loper controleert en verstuurt zelf. Vooraf een melding dat de browser de spraak verwerkt, bij Chrome via Google.
- [ ] **Via MCP:** de loper spreekt in een AI-app, bijvoorbeeld "Ronde van vanavond gelopen, niets bijzonders, lantaarnpaal kapot bij de school". De AI-app maakt daar een uitkomst en notitie van en roept `report_round_result` aan, na bevestiging door de loper. Voor lopers op de telefoon is OAuth nodig (uitbreiding U10). De terugmelding is daarna in de app aan te passen of te verwijderen; het auditlog noteert kanaal `mcp`.
- [ ] **Bescherming in de notitie:** lijkt iets op een kenteken, telefoonnummer of e-mailadres, dan waarschuwt de app ("Geef dit liever direct door aan de politie"), in het scherm én in de uitvoer van de MCP-tool.
- [ ] **Geen opnames:** de server krijgt alleen tekst, nooit audio.

**Klaar als:** een loper zonder typen een terugmelding plaatst, in de app of via een AI-app, en een kenteken in de notitie een waarschuwing geeft.

### Uitbreiding U8 — Vaste export voor politie en gemeente (later, nog uit te werken)

Nog open: of de coördinator een vaste rapportage wil, en zo ja welke. Vóór het bouwen eerst met de coördinator vastleggen:

- [ ] Welke cijfers en welke periode (bijvoorbeeld per maand: gelopen rondes, uitkomsten, incidenten).
- [ ] In welke vorm: CSV, een afdrukbare pagina of PDF.
- [ ] Hoe vaak, en of de export automatisch per mail moet (dat vraagt dan een tijdtrigger).

De bouwstenen zijn er dan al: de use case `RoundStatistics` (fase 4), het statistiekenscherm (uitbreiding U5) en de MCP-prompt `monthly_report`. Uitgangspunt: geen persoonsgegevens in de export.

### Uitbreiding U9 — Route en incidentkaart

Een opt-in-functie achter een feature flag, die pas start als fase 0 t/m 6 draaien: standaard uit, de beheerder zet hem per vereniging aan in de instellingen, en daarna kiest elke loper zelf of die meedoet.

- [ ] **Toestemming per loper:** apart vinkje "mijn route mag worden vastgelegd", standaard uit en altijd in te trekken. Pas na toestemming verschijnt de knop "Route opnemen".
- [ ] **Locatie in `Permissions-Policy`:** `geolocation=(self)` alleen als de uitbreiding aan staat; uit fase 5 staat locatie uit.
- [ ] **Route opnemen tijdens de ronde** via de locatie van de browser, alleen zolang de app open en het scherm aan is: een webapp kan niet betrouwbaar op de achtergrond volgen. Duidelijke melding "Route wordt opgenomen" met een stopknop.
- [ ] **Alternatief zonder volgen:** de route achteraf op de kaart intekenen of alleen de gelopen straten aantikken. Werkt ook op oude telefoons en kost geen batterij.
- [ ] **Pin bij een melding:** bij een terugmelding "Locatie toevoegen", met de huidige plek of door op de kaart te tikken, zodat de coördinator weet waar het was.
- [ ] **Kaart** met Leaflet (gevendord, geen buildstap). De kaartondergrond is instelbaar; voor Nederland ligt de gratis BRT-Achtergrondkaart van PDOK voor de hand, anders OpenStreetMap met naamsvermelding.
- [ ] **Overzicht voor coördinator en analist:** route en pins per ronde, en een dekkingskaart over een periode (waar weinig wordt gelopen, geteld per rastervak van bijvoorbeeld 50 × 50 m) om routes af te spreken.
- [ ] **Model:** module `Tracking` met `RoundTrack` (ronde, loper, vereenvoudigde lijn, start/eind) en een optionele `location` op `RoundReport`; endpoints `POST/GET /rounds/{id}/track`. Uitzetten verwijdert de knoppen, niet de rest van de app.
- [ ] **Geo in PHP, niet in SQL:** de lijn als GeoJSON-tekst (`json_encode`) in een `TEXT`-kolom, vereenvoudigd vóór opslag, want een JSON-kolom geeft op MariaDB en MySQL een ander schema; een pin als twee getallen in WGS84; de dekking telt punten per rastervak in PHP. Geen spatial types of `ST_*`-functies: MariaDB en MySQL rekenen daarmee verschillend, Doctrine kent ze niet zonder extra pakket, en de aantallen (tientallen lopers, routes 3 maanden bewaard) vragen er niet om.
- [ ] **Privacy (AVG):** locatie is gevoelige persoonsgegevens. Alleen zichtbaar voor coördinator, analist en de lopers van die ronde; niet via MCP behalve geaggregeerd; routes na 3 maanden weg, pins zo lang als de terugmelding. Vooraf de privacyverklaring aanpassen en met het bestuur afstemmen.

**Klaar als:** een loper met toestemming een route opneemt of intekent en een pin bij een melding zet, de coördinator dat op de kaart ziet, en alles uit staat voor wie geen toestemming gaf.

### Uitbreiding U10 — OAuth voor MCP-clients (later)

- [ ] OAuth 2.1-autorisatieserver (authorization code + PKCE) naast de bestaande tokens, voor MCP-clients die alleen OAuth ondersteunen. Opt-in per vereniging: standaard uit, de beheerder zet het aan in de instellingen, dus elke vereniging beslist zelf. Uitzetten trekt alle OAuth-koppelingen meteen in.
- [ ] Een latere uitbreiding: tot die tijd werkt MCP met de tokens uit fase 4, vooral voor ontwikkelaar en coördinator vanuit bijvoorbeeld Claude Code of Claude Desktop. Met OAuth kunnen ook lopers MCP gebruiken vanuit een web- of telefoonapp, door in te loggen in plaats van een token in te vullen. De MCP SDK controleert tokens maar geeft ze niet uit, dus dit is extra code en extra beveiligingsrisico.

**Klaar als:** de gewenste client via OAuth inlogt, met dezelfde scopes en rollen als een token.

### Uitbreiding U11 — No-shows bijhouden

Een opt-in-functie achter een feature flag: standaard uit, de beheerder zet hem per vereniging aan in de instellingen. Zolang hij uit staat, is er geen knop, geen veld in de uitvoer en wordt er niets vastgelegd.

- [ ] **Markeren bij annuleren:** wie een begonnen ronde annuleert (`CancelRound`, een loper van die ronde of de coördinator), vinkt aan welke lopers niet kwamen. De coördinator kan dat achteraf aanpassen.
- [ ] **Model:** `noShowAt` op de aanmelding (`Participation`) van die loper in die ronde; geen eigen tabel. Elke markering en elke verwijdering laat een auditregel achter.
- [ ] **Zichtbaar voor de coördinator:** het aantal no-shows per lid over een periode, bij het lid in het ledenoverzicht, zodat de coördinator iemand kan aanspreken. Geen ranglijst; niet zichtbaar voor andere lopers of de analist, en via MCP alleen voor de coördinator.
- [ ] **Zichtbaar voor het lid zelf:** de eigen no-shows bij "Mijn activiteit", met de mogelijkheid bezwaar te maken bij de coördinator.
- [ ] **Privacy (AVG):** een oordeel over hoe betrouwbaar iemand is, is gevoelige persoonsinformatie. Vaste bewaartermijn van 12 maanden, geen instelling; daarna verwijdert de scheduler de markering; vermelding in de privacyverklaring van de vereniging; inzage en correctie voor het lid; uitzetten verwijdert alle markeringen.

**Klaar als:** een no-show bij het annuleren vastligt, de coördinator het aantal per lid ziet, het lid de eigen no-shows ziet, en markeringen na de bewaartermijn weg zijn.

## Overstap van bestaande v3-installaties

Een vereniging die nu op v3 draait, blijft dat doen tot de MVP klaar is (fase 0 tot en met 6c). De overstap is per vereniging een apart project, buiten deze repo; de ontwikkeling van v4 wacht er niet op. De stappen in het kort:

1. **Voorbereiden:** subdomein en certificaat, PHP 8.4, cron, een mailadres voor de app.
2. **Installeren en oefenen:** web-installer, cronregel, testmail; een generale repetitie van de conversie op een kopie van de database, eerst met `--dry-run`, en de kopie daarna wissen; testen met de coördinator en een paar lopers (zie Testsessie na de eerste release).
3. **Overstappen:** v3 alleen-lezen, laatste conversie, oude URL's doorverwijzen, korte parallelle periode.

`docs/admin-guide/` beschrijft deze stappen voor een webbeheerder.

## Werkwijze: lokale opzet en Claude Code-prompts

v4 komt in een **nieuwe repo** `zabuto/buurtpreventie`, met vanaf de eerste commit PolyForm Noncommercial en een schone branchindeling. De oude repo wordt hernoemd naar `zabuto/buurtpreventie-legacy`; hij blijft MIT en houdt zijn branches `v1`, `v2` en `v3`. Lokaal staan beide naast elkaar:

| Map | Branch | Rol |
| --- | --- | --- |
| `~/Sites/buurtpreventie-legacy` | `v3` (oude repo) | Naslag: blijft draaien en wordt niet aangeraakt |
| `~/Sites/buurtpreventie` | `develop` (nieuwe repo) | Hier wordt gebouwd |

**Oude repo afronden.** Op `v3` komt één laatste commit met bovenaan de README een verwijzing: v3 wordt niet verder ontwikkeld, de opvolger staat op `zabuto/buurtpreventie` onder PolyForm Noncommercial, en deze repo blijft MIT. Het `LICENSE`-bestand blijft ongewijzigd. Die commit krijgt de tag `v3-mit-final`. `v3` krijgt daarna alleen nog fixes zolang bestaande installaties erop draaien; na de overstap wordt de repo op GitHub gearchiveerd.

**Branches en versies in de nieuwe repo.**

- **`develop`:** hier gebeurt het werk, en tot `v4.0.0` is dit de standaardbranch op GitHub. Elke taak krijgt een eigen branch `feature/<korte-naam>`, een bugfix `bugfix/<korte-naam>`, en gaat via een pull request terug, die als draft opent en pas na akkoord automatisch samengevoegd wordt (`AGENTS.md`), altijd als squash merge: één commit per pull request.
- **GitHub-issue:** de korte naam van de branch begint met het nummer van het issue (`bugfix/26-<korte-naam>`), en de beschrijving van de pull request bevat `Fixes #26`, die het issue bij de merge sluit. De squash commit bevat die beschrijving onder de titel.
- **`main`:** alleen uitgebrachte versies. Een release is een merge van `develop` naar `main` (een merge commit, geen squash, zodat `main` de commits van `develop` houdt) met een tag `vX.Y.Z`; die tag start de release-workflow. `v4.0.0` is de MVP; vanaf dan is `main` de standaardbranch.
- **Wanneer een release:** zodra de standaarden gevolgd zijn en alle checks en tests in CI groen zijn, beslist de ontwikkelaar. Tests met de hand of door een vereniging zijn geen voorwaarde.
- **Spoedfix:** `hotfix/<korte-naam>` vanaf `main`, terug naar `main` met een nieuwe patchtag, én naar `develop`.
- **Dependabot:** gewone updates richten zich op `develop`; beveiligingsupdates gaan via de standaardbranch.

**Versienummers.** Buurtpreventie is geen SaaS: elke vereniging draait een eigen installatie en werkt die zelf bij. Daarom zijn er twee losse versienummers:

- **App: semantic versioning (`vX.Y.Z`).** De updater gebruikt het nummer om te bepalen hoe voorzichtig hij moet zijn. Een patch bevat alleen fixes en mag automatisch. Een minor brengt nieuwe functies en migraties die terug kunnen. Een major vraagt handwerk, zoals een hogere minimale PHP-versie, en wordt vooraf aangekondigd.
- **API: alleen een hoofdnummer in het pad (`/api/v1`).** Dat gaat pas omhoog bij een wijziging die bestaande clients breekt. Nieuwe velden en endpoints blijven in `v1`. Komt er ooit een `v2`, dan draait `v1` minstens één major van de app nog mee. MCP-tools volgen dezelfde regel.

**Eenmalig opzetten.**

```bash
# Oude repo: laatste commit, tag, hernoemen (vereist de GitHub CLI, gh)
cd ~/Sites/buurtpreventie
git fetch origin && git switch v3 && git pull --ff-only
# README: verwijzing naar de opvolger bovenaan zetten, dan:
git commit -am "docs: point to successor repository" && git push
git tag v3-mit-final && git push origin v3-mit-final
gh repo rename buurtpreventie-legacy --repo zabuto/buurtpreventie --yes
git remote set-url origin git@github.com:zabuto/buurtpreventie-legacy.git
cd .. && mv buurtpreventie buurtpreventie-legacy

# Nieuwe repo met main en develop
gh repo create zabuto/buurtpreventie --public
mkdir buurtpreventie && cd buurtpreventie
git init -b main
# LICENSE (Required Notice + PolyForm NC 1.0.0) en een korte README toevoegen, dan:
git add LICENSE README.md && git commit -m "chore: initial commit with license and readme"
git remote add origin git@github.com:zabuto/buurtpreventie.git && git push -u origin main
git switch -c develop && git push -u origin develop
gh repo edit zabuto/buurtpreventie --default-branch develop
```

Daarna dit plan exporteren als Markdown naar `docs/plans/plan.md` in de nieuwe repo en committen op `develop`. Claude Code starten met de oude repo erbij als naslag:

```bash
cd ~/Sites/buurtpreventie
claude --add-dir ../buurtpreventie-legacy
```

**`AGENTS.md` en `CLAUDE.md`.** `AGENTS.md` bevat de regels voor iedereen, mens of AI-tool; `CLAUDE.md` verwijst ernaar. De geldende tekst staat in de repo; dit plan houdt er geen kopie van bij.

**Prompts per fase.** Elke prompt begint met een taakplan en wacht op akkoord; zo blijft de ontwikkelaar aan het stuur.

Fase 0 — basis:

```text
Lees AGENTS.md en docs/plans/plan.md, vooral Samenvatting, Uitgangspunten, Licentie,
Codestructuur, Overdraagbaarheid en Fase 0. v3 staat in ../buurtpreventie-legacy (alleen lezen).
Maak eerst een taakplan in docs/plans/phase-0.md en wacht op mijn akkoord.

Daarna, op een branch feature/phase-0 vanaf develop:
- Symfony 7.4 LTS-skelet met PHP 8.4 en de modulemappen uit Codestructuur.
- PHPStan level max met PHPat-regels (met uitleg in de foutmeldingen), Mago,
  PHPUnit, Rector met Symfony-regels.
- GitHub Actions: tests, PHPStan, Mago, composer audit, falen op deprecations, plus de
  wekelijkse vooruitkijk-job met de nieuwste Symfony 8 en PHP 8.5 (niet-blokkerend).
- Dependabot met target-branch develop, en SECURITY.md.
- docs/: getting-started.md, architecture.md met uitgewerkt voorbeeld, glossary.md,
  operations.md, adr/0001 over de structuur, lege admin-guide/ en user-guide/.
- De generator bin/console app:make:use-case <Module> <Naam>.
- Vul in AGENTS.md de sectie Commands in. LICENSE, README, AGENTS.md en CLAUDE.md
  bestaan al; LICENSE niet wijzigen.
Klaar als CI lokaal en op GitHub groen is en één voorbeeld-use case via de generator
alle PHPat-regels doorstaat. Daarna een pull request naar develop.
```

Fase 1 — domein en use cases:

```text
Fase 1 uit docs/plans/plan.md. Taakplan eerst in docs/plans/phase-1.md, wacht op akkoord.
Lees ../buurtpreventie-legacy/src/Entity, src/Service/WalkService.php en migrations/.
Leg elke domeinregel uit v3 eerst vast als test, bouw dan Patrol, Membership, Identity
en Audit volgens Codestructuur. Verbeter het domeinmodel volgens het plan (v3 is geen keurslijf); de conversie
uit v3 volgt in fase 6a.
Vergeet de review-focuspunten 1, 2 en 4 uit het plan niet.
```

Fase 2 — REST-API:

```text
Fase 2 uit docs/plans/plan.md. Taakplan eerst, wacht op akkoord.
Bouw de endpoints uit Domeinmodel en API-ontwerp als …Controller in UseCase/<Naam>/: json_login
+ CSRF, access_token-authenticator met gehashte tokens en scopes, problem+json,
OpenAPI via NelmioApiDocBundle. Per endpoint een functionele test, plus één matrixtest
rol × actie. Contactgegevens alleen bij toestemming (review-focus 3).
```

Fase 3 — branding en configuratie:

```text
Fase 3 uit docs/plans/plan.md. Taakplan eerst, wacht op akkoord.
Module Settings met standaardwaarden zonder verenigingsnaam, /admin/settings, logo-upload,
GET /config, manifest.webmanifest, contrastcontrole bij opslaan, e-mailtemplates nl/en.
Neem de teksten uit ../buurtpreventie-legacy/translations als startpunt.
Links in e-mails moeten werken in een submap (review-focus 5).
```

Fase 4 — MCP:

```text
Fase 4 uit docs/plans/plan.md. Taakplan eerst, wacht op akkoord.
symfony/mcp-bundle + mcp/sdk (minor vastgepind), stateless HTTP op /mcp, tools uit de
sectie MCP-server als dunne wrappers om bestaande handlers. Scopes, rate limit, kanaal
"mcp" in het auditlog. Test elke tool met de SDK-client, ook geweigerd zonder scope of rol.
```

Fase 5 — frontend:

```text
Fase 5 uit docs/plans/plan.md, met de sectie Frontend: PWA, responsive en toegankelijk.
Taakplan eerst, wacht op akkoord.
Bouw frontend/ buildless met de gevendorde Lit-bundel (geen importmap), alleen tegen
/api/v1. Doelgroep: lopers van elk digitaal niveau, ook op iOS 15; zie die alinea. Gebruik
../buurtpreventie-legacy/templates als lijst van schermen, niet als ontwerp. Mobiel eerst,
WCAG 2.2 AA, formulieren in light DOM, service worker op het basispad, axe-core in CI.
```

Fase 6a — conversie v3 → v4:

```text
Fase 6a uit docs/plans/plan.md, met de conversiebeslissingen uit docs/plans/phase-1.md. Taakplan eerst.
Lees ../buurtpreventie-legacy/src/Entity en migrations/. Bouw de fixture-set v3 en app:import-v3
met --dry-run, test op MariaDB en MySQL; echte data hoort bij het overstapproject.
```

Fase 6b en 6c — installeren, releasen en bijwerken:

```text
Fase 6b en daarna 6c uit docs/plans/plan.md, met Hosting en Beveiligingsupdates. De overstap van
bestaande installaties hoort er niet bij; die is een apart project. Taakplan eerst.
Release-workflow met ondertekende zip, web-installer, scherm Onderhoud met updater en
terugzetten (releases/ + shared/), .htaccess voor submap en Authorization-header, tick.
Het opruimen volgens de bewaartermijnen hoort bij 6b: het scherm Mijn activiteit belooft het al.
Schrijf docs/admin-guide/ in gewone taal voor een webbeheerder zonder dev-achtergrond.
```

Uitbreiding U1 — vast loopmaatje uitnodigen:

```text
Uitbreiding U1 uit docs/plans/plan.md. Taakplan eerst, wacht op akkoord.
BuddyPermission en BuddyInvite in Patrol, opt-in per persoon, intrekken en pauzeren zonder
bericht aan de ander, suggesties uit gezamenlijke rondes, limieten (1 per ronde, 2 per week),
mail met "Ik loop mee"/"Kan deze keer niet". Test vooral: zonder toestemming nooit een
uitnodiging, en de uitnodiger ziet nooit een weigering van toestemming. Niet via MCP.
```

Uitbreiding U5 — statistieken voor analist:

```text
Uitbreiding U5 uit docs/plans/plan.md. Taakplan eerst, wacht op akkoord.
Use cases en endpoints voor statistieken per maand, weekdag, dagdeel en uitkomst, met
SQL-aggregaties en een dagcache. Scherm Statistieken in de frontend met eigen SVG-
componenten in Lit, elk met conclusie-titel en tabelweergave. Geen cijfers per loper.
Controleer de uitkomsten tegen een handtelling op de demo-fixtures.
```

Uitbreiding U9 — route en incidentkaart:

```text
Uitbreiding U9 uit docs/plans/plan.md. Taakplan eerst, wacht op akkoord.
Module Tracking, standaard uit via een instelling. Toestemming per loper, route opnemen
alleen met app open, route achteraf intekenen als alternatief, pin bij terugmelding.
Leaflet gevendord, kaartondergrond instelbaar (PDOK BRT-Achtergrondkaart als standaard).
Zichtbaarheid, bewaartermijn en MCP-beperkingen precies zoals in het plan; test dat een
loper zonder toestemming nergens locatiegegevens achterlaat.
```

**Na elke fase:**

```text
Review de branch tegen docs/plans/plan.md: wat ontbreekt uit deze fase, welke uitgangspunten
of PHPat-regels worden geschonden, welke review-focuspunten hebben nog geen test?
Alleen rapporteren, niets wijzigen.
```

## Risico's en review-focus

**Risico's.**

| Risico | Gevolg | Maatregel |
| --- | --- | --- |
| MCP SDK en bundle zijn nog pre-1.0 | Breaking changes bij updates | Minor vastpinnen, alle MCP-code in `…Tool`-klassen, tests per tool; MCP pas in fase 4 |
| Hosting zonder SSH | Geen `bin/console` voor installatie en migraties | Release-zip + web-installer; herinneringen via cron in het hostingpaneel, of een externe tick |
| Host stript `Authorization`-header | Tokens en MCP werken niet | Regel in `.htaccess` + een diagnosepagina in de installer die het controleert |
| Persoonsgegevens via AI-clients | AVG-vraag voor de vereniging | Dataminimalisatie in MCP-uitvoer, MCP standaard uit, per vereniging aan te zetten |
| Gekaapte release van een afhankelijkheid | Kwaadaardige code via een automatisch samengevoegde update | Dependabot-cooldown (Composer 7, 7 en 14 dagen, actions en images in `compose.yaml` 7) en een Composer-cooldown van 24 uur; actions vastgepind op commit-SHA; Opengrep alleen met een geldige handtekening van zijn release-workflow, na dezelfde cooldown en binnen de huidige major; CI zonder geheimen in pull requests |
| Eén onderhouder | Kennis zit bij één persoon | `docs/`, `AGENTS.md`, weinig afhankelijkheden, geen buildstap; webbeheerder werkt zelf bij via het scherm Onderhoud |
| Slot op alle ledenrijen bij de laatste-beheerdercontrole (geaccepteerd risico) | Terwijl een beheerder rollen wijzigt, een lid deactiveert of wist, wacht elke andere schrijfactie op een lid enkele milliseconden; een deadlock laat één verzoek falen met een fout | Geaccepteerd bij enkele honderden leden (ADR 0005); bij wachttijden of deadlocks in het log een geïndexeerde beheerderskolom of één slotrij |
| Overstap 7.4 → 8.4 LTS blijft liggen | Na november 2029 geen security-fixes meer | Geen deprecations (CI faalt erop); overstap gepland in 2028 en vastgelegd in docs/operations.md |

**Review-focus** — invoer die geen enkele fasetest vanzelf raakt en die lopers het eerst zullen merken. Elk punt krijgt een test in de genoemde fase:

1. **Twee lopers melden tegelijk aan** voor de laatste plek of de eerste aanmelding: geen dubbele `Participation`, nooit meer lopers dan het maximum (de ander krijgt "ronde is vol"), minimumstatus klopt (slot op de ronde, unique constraint + test, fase 1).
2. **Rondes rond de zomer-/wintertijdwissel**: een ronde om 22:00 blijft 22:00 lokale tijd in kalender, API, MCP en herinnering (fase 1 en 2).
3. **Lid zonder toestemming** verschijnt in `/members`, `get_round` of een e-mail: nooit telefoon, e-mail of adres (fase 2 en 4).
4. **Gedeactiveerd of verwijderd lid** in toekomstige rondes, ledenlijst of als token-eigenaar: wordt uitgeschreven, en het token werkt meteen niet meer (fase 1 en 2).
5. **App in een pad of op een subdomein**: links in e-mails, ook die van een uitnodiging, en `manifest` gebruiken de ingestelde basis-URL (subdomein of `/buurtpreventie/`) en bevatten nooit `/public/` (fase 3 en 6).
