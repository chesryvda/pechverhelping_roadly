# PRD: Roadly

> Wat bouwen we, voor wie, met welke regels, en wat bewust niet.
> Vak: Back-end development (Thomas More, SEM3) · Klant: docent
> Deadline: begin januari 2027 · Laatste update: 2026-12-08

## 1. Probleem

**Automobilist.** Wie in panne staat, heeft veel stress en weet even niet wat te doen.
Daardoor geeft hij soms verkeerde gegevens door, zoals een verkeerde nummerplaat of
locatie, waardoor de hulp vertraging oploopt of naar de verkeerde plek rijdt.
Daarnaast weet hij niet wanneer de hulp aankomt.

**Roadly.** Zonder overzicht raken oproepen kwijt of blijven ze te lang liggen, waardoor
klanten niet op tijd geholpen worden. Daarnaast weet Roadly niet welke leden winst
opleveren en welke niet, en of het in zijn geheel winst maakt. Elk lid betaalt 200 € per
jaar, terwijl elke oproep 100 € kost: vanaf de 3e oproep is een lid verlieslatend.

## 2. Rollen

### Klant (automobilist)
- **Doel:** snel hulp krijgen en duidelijk zien wat er gebeurt, zodat hij zich niet alleen voelt.
- **Omstandigheden:** staat in panne langs de (snel)weg, is gestrest, gebruikt zijn gsm.
- **Mag:** een account maken, eigen gegevens wijzigen, abonnementen afsluiten en verlengen,
  auto's registreren (max. 2), eigen facturen bekijken. Met een geldig abonnement: een
  oproep doen, de status volgen, annuleren zolang de status Wachten op hulp of Toegewezen is.
- **Mag niet:** gegevens, abonnementen of oproepen van anderen zien; admin- of
  pechverhelperpagina's openen; prijzen of kortingen aanpassen; een oproep doen zonder
  geldig abonnement, met een factuur die meer dan 30 dagen te laat is, of zonder
  locatietoestemming; 2 actieve oproepen voor dezelfde auto hebben; annuleren na aanvaarding.

### Pechverhelper
- **Doel:** klanten in panne zo snel mogelijk bereiken en helpen.
- **Omstandigheden:** ingeklokt, rijdt rond, zit vaak achter het stuur. Elke actie moet in
  een paar tikken kunnen.
- **Mag:** voertuigtypes aanvinken, in- en uitklokken, pauzeren, oproepen aanvaarden of
  weigeren (max. 3 weigeringen per week), de klant en zijn locatie op de kaart zien, het
  dossier afsluiten.
- **Mag niet:** klantgegevens zien buiten zijn actieve oproep; oproepen van andere
  pechverhelpers zien; zichzelf een oproep toewijzen; bedragen, prijzen of winst zien;
  admin- of klantpagina's openen; pauzeren of uitklokken tijdens een actieve oproep.

### Admin (medewerker Roadly)
- **Doel:** het overzicht houden over oproepen, klanten, pechverhelpers en geld.
- **Omstandigheden:** zit achter een computer.
- **Mag:** alle oproepen en statussen zien, oproepen manueel toewijzen, klanten en
  pechverhelpers bekijken, pechverhelpers aanmaken en deactiveren, openstaande facturen
  zien en als betaald markeren, het winstoverzicht en het gemiddeld aantal oproepen per
  klant zien, het aantal weigeringen per pechverhelper zien.
- **Mag niet:** wachtwoorden zien; prijzen aanpassen; oproepen of facturen verwijderen;
  pechverhelper- of klantpagina's gebruiken alsof hij die persoon is.

### Hoe accounts ontstaan
- **Klant:** registreert zichzelf.
- **Eerste admin:** zetten wij als makers via een SQL-seed in de database (wachtwoord gehasht).
- **Pechverhelper (en extra admins):** de admin maakt het account aan. Het systeem maakt een
  willekeurig tijdelijk wachtwoord, en dat moet bij de eerste login gewijzigd worden.

## 3. Kernflows

### Klant

**K1. Lid worden**
1. De klant maakt een account: naam, e-mail, telefoon, geboortedatum, wachtwoord, adres
   (straat, nummer, postcode, gemeente, land). Jonger dan 18 → registratie geweigerd.
2. Hij leest en aanvaardt de privacyvoorwaarden (aparte pagina).
3. Hij registreert zijn auto: nummerplaat, voertuigtype, bouwjaar.
4. Hij ziet het abonnement (200 € excl. btw / 242 € incl. btw) en kiest een betaalwijze:
   meteen betalen (nep-betaallink) of factuur (binnen 30 dagen).
5. De app vraagt locatietoestemming en legt uit dat een oproep zonder locatie niet kan.
6. Het abonnement is actief voor 1 jaar vanaf vandaag.

**K2. Oproep doen**
1. De klant tikt "Ik sta in panne".
2. Het systeem controleert, met per probleem een eigen melding:
   - geen geldig abonnement → naar verlengen
   - factuur meer dan 30 dagen te laat → meteen naar het betaalscherm
   - geen locatietoestemming → "Zonder locatie kan je geen oproep doen", met uitleg hoe
     je locatie aanzet in je browser
3. Hij kiest de auto (bij 1 auto gebeurt dat automatisch). Daarmee ligt ook het
   abonnement vast waarop de oproep telt. Loopt er voor die auto al een oproep → naar
   die oproep.
4. Hij ziet zijn locatie als speld op de kaart, met de naam van de gemeente.
5. Hij geeft een korte beschrijving van het probleem.
6. Hij controleert het telefoonnummer waarop hij bereikbaar is. Dat is al ingevuld met
   het nummer van het account, maar hij kan het aanpassen (bv. als een gezinslid met de
   auto rijdt).
7. Is dit de 4e of een volgende oproep op dit abonnement, dan toont de app "Deze oproep
   kost 80 € excl. btw (96,80 € incl. btw)" en moet de klant bevestigen.
8. Verzenden → status **Wachten op hulp**. Op het scherm staat altijd:
   "Ongeval met gewonden? Bel 112."

**K3. Oproep volgen**
1. De status ververst automatisch (AJAX), zonder dat de pagina herlaadt.
2. Vanaf **Onderweg** ziet de klant de voornaam van de pechverhelper, een kaart met
   beide locaties en het verwachte aankomstuur.
3. Annuleren kan bij **Wachten op hulp** en **Toegewezen**.
4. Na **Opgelost** of **Doorverwezen naar garage** is de oproep afgesloten.
5. Lopen er 2 oproepen tegelijk (2 auto's), dan ziet de klant ze allebei, elk met de
   nummerplaat erbij.

**K4. Verlengen en een tweede auto**
1. Per abonnement krijgt de klant een waarschuwing in de app: 1 maand, 2 weken en
   1 week voor het einde.
2. Verlengen kan vanaf de eerste waarschuwing. De nieuwe periode sluit aan op de oude,
   met 3 nieuwe gratis oproepen.
3. Verlopen: de klant kan nog inloggen, maar met die auto geen oproep doen.
4. Een tweede auto kan hij op elk moment toevoegen, met een eigen abonnement en eigen
   datums. De prijs volgt de kortingsregel in sectie 4 (Lidmaatschap).

### Pechverhelper

**P1. Eerste login**
1. De pechverhelper krijgt van de admin zijn e-mail en een tijdelijk wachtwoord.
2. Hij logt in en moet meteen een eigen wachtwoord kiezen. Tot dan ziet hij niets anders.
3. Hij vult zijn gegevens aan en vinkt de voertuigtypes aan die hij kan vervoeren.

**P2. Shift**
1. Inloggen → inklokken. Zolang hij ingeklokt is, deelt hij zijn locatie.
2. Pauze en uitklokken kunnen alleen als hij geen actieve oproep heeft.
3. Het scherm blijft aan zolang hij ingeklokt is.

**P3. Oproep afhandelen**
1. Hij krijgt een voorstel met afstand, voertuigtype en gemeente.
2. Hij heeft 60 seconden om te aanvaarden of te weigeren.
3. Aanvaard → status **Onderweg**. Hij ziet de naam, het telefoonnummer van de oproep
   (niet per se dat van het account; bellen met één tik), de nummerplaat, het voertuigtype en de beschrijving, plus een kaart met
   beide locaties.
4. Binnen ±100 m van de klant → automatisch **Bezig**.
5. Hij sluit af met **Opgelost** of **Doorverwezen naar garage** en is weer beschikbaar.

### Systeem

**S1. Toewijzing**
1. Kandidaten: ingeklokt, niet in pauze, geen actieve oproep, kan het voertuigtype
   vervoeren.
2. Gesorteerd op afstand tot de klant. De dichtstbijzijnde krijgt het voorstel → status
   **Toegewezen**.
3. Weigeren of 60 seconden niet antwoorden → naar de volgende kandidaat.
4. Geen kandidaat meer → status terug naar **Wachten op hulp** en de oproep komt bij de
   admin terecht.

### Admin

**A1. Oproepen opvolgen**
- Lijst van alle oproepen met een filter per status, plus een lijst "Nu actief"
  (gemeente en pechverhelper).
- Ziet welke pechverhelpers online, in pauze of op oproep zijn.
- Wijst oproepen zonder pechverhelper manueel toe.

**A2. Financieel dashboard**
- Periode: dit jaar, deze maand, alles.
- Inkomsten, kosten, winst, gemiddeld aantal oproepen per klant, aantal oproepen per status.

**A3. Klanten en facturen**
- Lijst van klanten met zoekveld en een filter: betaald, openstaand, te laat.
- Per abonnement het aantal gebruikte oproepen ("2 van 3", "3 + 1 extra").
- Een factuur als betaald markeren.

**A4. Pechverhelpers beheren**
- Een pechverhelper toevoegen: naam, e-mail, voertuigtypes. Het systeem toont het
  tijdelijke wachtwoord één keer.
- Overzicht: naam, status (offline, beschikbaar, pauze, op oproep), voertuigtypes,
  afgehandelde oproepen, weigeringen.
- Een pechverhelper deactiveren.

## 4. Bedrijfsregels

### Accounts
- Registreren kan vanaf 18 jaar.
- Elk e-mailadres kan maar één account hebben.
- Een wachtwoord heeft minstens 8 tekens.
- Een account mag op meerdere toestellen tegelijk ingelogd zijn (bv. een gezin met 2 auto's
  dat samen één account gebruikt).

### Lidmaatschap
- 1 abonnement = 1 auto, 1 jaar, 200 € excl. btw (242 € incl. btw).
- Max. 2 actieve abonnementen per klant. Elk abonnement staat los, met eigen start- en
  einddatum.
- **Korting bij 2 auto's:** een abonnement kost 170 € excl. btw (15 % korting,
  205,70 € incl. btw) **alleen** als de klant op het moment van afsluiten of verlengen
  al een ander actief abonnement **van 200 €** heeft. In alle andere gevallen kost het
  200 €.
  - Een klant heeft dus nooit 2 abonnementen van 170 € tegelijk.
  - De prijs ligt vast bij het afsluiten. Loopt het abonnement van 200 € af, dan blijft
    het lopende abonnement van 170 € gewoon 170 € tot zijn einddatum.
  - Wie een abonnement afsluit of verlengt terwijl hij alleen een actief abonnement van
    170 € heeft, betaalt 200 €.
- Voorbeeld:

  | Datum | Wat gebeurt er | Prijs |
  |---|---|---|
  | 1 maart 2027 | Sarah sluit abonnement A af voor haar Polo | A: 200 € |
  | 10 september 2027 | Ze sluit abonnement B af voor haar Peugeot. A (200 €) is actief. | B: 170 € |
  | 1 maart 2028 | A loopt af en ze verlengt. B is actief, maar dat is een abonnement van 170 €. | A: 200 € |
  | 10 september 2028 | Ze verlengt B. A (200 €) is actief. | B: 170 € |

  Laat Sarah in maart 2028 abonnement A vallen, dan loopt B aan 170 € door tot
  9 september 2028. Verlengt ze B daarna, dan kost dat 200 €.
- De klant kan een auto wijzigen, behalve tijdens een actieve oproep voor die auto.
- Verlopen abonnement → geen oproep met die auto.

### Facturen en betaling
- De klant betaalt 21 % btw bovenop de prijs.
- Betalen kan meteen (nep-betaallink) of via factuur binnen 30 dagen. Het abonnement is
  actief vanaf het afsluiten.
- Elke factuur (abonnement of extra oproep) volgt dezelfde regel: na 30 dagen niet betaald
  → status **Te laat** + melding in de app. De klant kan dan geen oproep doen en wordt
  naar het betaalscherm gestuurd.
- Alleen de admin kan een factuur manueel als betaald markeren.

### Oproepen
- Max. 1 actieve oproep per auto. Met 2 auto's kunnen er dus 2 oproepen tegelijk lopen.
- Elke oproep heeft een eigen telefoonnummer, standaard dat van het account.
- 3 gratis oproepen per abonnement per jaar. Ongebruikte oproepen vervallen.
- Vanaf de 4e oproep: 80 € excl. btw (96,80 € incl. btw), vooraf bevestigd door de klant
  en aangerekend bij het afsluiten.
- Annuleren bij Wachten op hulp of Toegewezen is gratis en telt niet mee.
- Elke afgehandelde oproep (Opgelost of Doorverwezen naar garage) kost Roadly 100 € en
  telt mee als een van de 3.
- Loopt het abonnement af tijdens een oproep, dan wordt die oproep gewoon afgewerkt.
- Voertuigtypes: Motor, Personenwagen, Bestelwagen, Camper (allemaal ≤ 3,5 ton).

### Statussen
| Status | Betekenis |
|---|---|
| Wachten op hulp | Verstuurd, nog geen pechverhelper |
| Toegewezen | Voorgesteld aan een pechverhelper, wacht max. 60 s op antwoord |
| Onderweg | Aanvaard, de pechverhelper rijdt naar de klant |
| Bezig | Pechverhelper binnen ±100 m, aan het werk |
| Opgelost | Eindstatus: ter plaatse opgelost |
| Doorverwezen naar garage | Eindstatus: de auto gaat naar een garage |
| Geannuleerd | Eindstatus: door de klant geannuleerd |

### Toewijzing
- Zie S1. Niet antwoorden binnen 60 s telt als weigering.
- Max. 3 weigeringen per kalenderweek (maandag tot zondag). Daarna verdwijnt de knop
  Weigeren voor de rest van die week.

### Aankomstuur
- Afstand in vogelvlucht (Haversine) × 1,3 ÷ 60 km/u + 10 minuten marge.
- Ruim geschat: liever vroeger aankomen dan later.
- Wordt bij elke locatie-update opnieuw berekend.

### Financieel overzicht
- Alles excl. btw. Btw is geen inkomst.
- Inkomsten = gefactureerde abonnementen (200 € of 170 €) + extra oproepen, geteld op de
  factuurdatum (ook als die nog niet betaald zijn).
- Kosten = 100 € × aantal oproepen met status Opgelost of Doorverwezen naar garage.
- Winst = inkomsten − kosten, in totaal en per klant.
- Gemiddeld aantal oproepen = afgehandelde oproepen ÷ aantal klanten met minstens één
  abonnement in de gekozen periode.

## 5. Succescriteria

### Werking
- Alle testcases uit de opdracht werken van begin tot eind op de online versie: lid
  worden, een oproep doen, een pechverhelper krijgt en aanvaardt de oproep, het dossier
  wordt afgesloten, en de admin ziet klanten, pechverhelpers en winst.
- Een klant doet een oproep zonder een nummerplaat of adres te typen.
- Een pechverhelper aanvaardt een oproep met 1 tik.
- De klant ziet een nieuwe status binnen 10 seconden, zonder de pagina te herladen.
- De winst op het dashboard is gelijk aan een berekening met de hand op de testdata.
- De prijs van een abonnement volgt de kortingsregel: het voorbeeld van Sarah uit
  sectie 4 geeft in de app dezelfde bedragen.

### Veiligheid
- Wachtwoorden staan alleen als bcrypt-hash in de database (`password_hash`, cost
  factor 12) en worden gecontroleerd met `password_verify`. Nergens staat een
  wachtwoord in platte tekst.
- Een nieuw account van een pechverhelper of admin krijgt een willekeurig tijdelijk
  wachtwoord dat bij de eerste login gewijzigd moet worden.
- Elke query met invoer van een gebruiker loopt via PDO prepared statements.
  Test: `' OR 1=1 --` in het loginveld geeft geen toegang.
- Alle output van gebruikers gaat door `htmlspecialchars`.
  Test: `<script>alert(1)</script>` in een tekstveld verschijnt gewoon als tekst.
- Elk formulier en elke AJAX-call die iets wijzigt, heeft een CSRF-token dat de server
  controleert. Data wijzigen via een GET-link kan nergens.
- Elke PHP-pagina controleert de rol op de server. Een klant die de URL van een
  admin-pagina intypt, wordt weggestuurd.
- Na het inloggen wordt `session_regenerate_id()` uitgevoerd.
- De server valideert alle invoer opnieuw, niet alleen JavaScript.
- Een mislukte login zegt alleen "E-mail of wachtwoord klopt niet".
- De databasegegevens staan in een config-bestand dat in `.gitignore` staat.

## 6. Niet in scope

| Wat | Waarom |
|---|---|
| Echte betalingen | Een nep-betaallink volstaat voor een schoolproject |
| Echte e-mail, post en pushmeldingen | Meldingen verschijnen alleen in de app |
| Chat en beoordelingen | Lossen het kernprobleem niet op |
| Prijzen aanpassen door de admin | De prijzen staan vast in de config |
| Navigatie met afslagen, echte routeberekening | Een kaart met beide punten en een schatting op basis van vogelvlucht volstaan |
| Ongevallen | Alleen panne, het scherm verwijst naar 112 |
| Shiftplanning | Pechverhelpers klokken zelf in (Uber-model) |
| Zelfregistratie van pechverhelpers | De admin maakt hun accounts aan |
| Extra abonnementsvormen (bv. Premium) | Eén abonnement per auto, nep-opties lossen niets op |
| Vrachtwagens en voertuigen > 3,5 ton | Niet in de opdracht |
| Regionale werking, admin per regio | Mogelijke uitbreiding. De provincie is dan af te leiden uit de postcode. |
| Zelf je account verwijderen | Facturen moeten bewaard blijven |
| Aparte logins per gezinslid | Vraagt meerdere gebruikers per abonnement. Een gezin deelt één account. |
| Meerdere talen | Alleen Nederlands |
| Native app | Roadly is een website die werkt in de browser van je gsm |

## 7. Open vragen voor de klant (docent)

1. Hoort doorverwijzen naar een garage (takelen) bij de dienst? En kost dat Roadly ook
   100 €, of meer?
   → Antwoord:
2. We geven de 15 % korting alleen op een tweede abonnement naast een actief abonnement
   van 200 € (dus 200 € + 170 €, nooit 2 × 170 €). Klopt dat met wat u bedoelde?
   → Antwoord:
3. Is het bewust dat een 4e oproep (80 €) minder kost dan wat Roadly ervoor betaalt (100 €)?
   → Antwoord:

## 8. Beslissingenlog

> Alleen toevoegen, nooit wijzigen of verwijderen. Verandert een beslissing, dan komt er
> een nieuwe regel bij die de oude vervangt.

| Datum | Beslissing | Reden |
|---|---|---|
| 2026-12-02 | Echte browser-geolocatie, toestemming verplicht | Gevraagd door de klant (docent) |
| 2026-12-06 | Klant én Roadly staan centraal | Beide hebben een eigen probleem |
| 2026-12-06 | Toewijzing automatisch aan de dichtstbijzijnde beschikbare pechverhelper, met de admin als vangnet | Sneller dan manueel, en niemand blijft liggen |
| 2026-12-06 | Pechverhelpers vinken voertuigtypes aan in plaats van een type rijbewijs | Eenvoudiger. Het rijbewijs-idee kwam van het team, niet van de klant. |
| 2026-12-06 | Uber-model: pechverhelpers klokken zelf in | Geen planning nodig |
| 2026-12-06 | Aankomstuur via vogelvlucht × 1,3 + marge, geen routing-API | Genoeg voor de opdracht, liever te vroeg dan te laat |
| 2026-12-06 | Kaart met beide locaties voor klant en pechverhelper | De klant ziet dat er hulp komt |
| 2026-12-06 | Max. 1 actieve oproep per klant | Voorkomt dubbele oproepen in paniek |
| 2026-12-06 | Max. 3 weigeringen per week per pechverhelper | Klanten blijven niet liggen |
| 2026-12-06 | 1 abonnement per auto, elk met eigen datums en eigen 3 oproepen | Eenvoudig en eerlijk per auto |
| 2026-12-06 | 15 % korting alleen als er al een actief abonnement van 200 € loopt, nooit 2 × 170 € | Klantwens: korting voor de tweede auto, niet voor allebei |
| 2026-12-06 | Factuur > 30 dagen te laat → geen oproep, doorverwijzing naar het betaalscherm | Klant betaalt, maar zit niet vast |
| 2026-12-06 | Geen locatietoestemming → geen oproep | Zonder locatie kan niemand de klant vinden |
| 2026-12-06 | Status Doorverwezen naar garage hoort erbij | Klantwens 3 gaat over vervoeren. Zonder deze status klopt het dashboard niet. |
| 2026-12-06 | Statusnamen Bezig en Opgelost | Namen die het team al gebruikte |
| 2026-12-06 | Geboortedatum blijft, provincie valt weg | 18+-controle. Provincie wordt nergens gebruikt. |
| 2026-12-06 | Pechverhelper-accounts via admin, met een tijdelijk wachtwoord per account | Eenvoudig, en veiliger dan één gedeeld wachtwoord |
| 2026-12-06 | 4 voertuigtypes: Motor, Personenwagen, Bestelwagen, Camper | Genoeg variatie voor de toewijzing |
| 2026-12-06 | Nep-abonnementsopties geschrapt | Lossen niets op en maken een gestreste klant onzeker |
| 2026-12-06 | Dashboard rekent zonder btw, inkomsten op factuurdatum | Btw is geen inkomst |
| 2026-12-06 | CSRF-tokens op alle formulieren die iets wijzigen | Extra beveiliging bovenop wat in de les gezien werd |
| 2026-12-06 | Max. 1 actieve oproep per auto (vervangt: per klant) | 2 auto's van één gezin kunnen tegelijk in panne staan |
| 2026-12-06 | Eén account mag op meerdere toestellen tegelijk ingelogd zijn | Een gezin deelt één account, aparte logins vallen buiten de scope |
| 2026-12-06 | Telefoonnummer per oproep, standaard dat van het account | De pechverhelper moet de persoon bij de auto kunnen bellen, niet de eigenaar van het account |
| 2026-12-08 | Toewijzing via een voorstel van 60 s bevestigd, geen lijst waaruit de pechverhelper zelf kiest | Teambeslissing: volgt S1 |
| 2026-12-08 | Locatie niet gevonden → geen oproep. "Locatie aanpassen" wordt "Opnieuw zoeken" | Met een zelf getypt adres vindt de pechverhelper de klant misschien niet |
| 2026-12-08 | Klant met 2 voertuigen: één dashboard, duidelijk gesplitst per nummerplaat | De klant ziet alles in één oogopslag |
| 2026-12-08 | Wachtwoord vergeten zonder e-mail: de app toont een link die 1 uur werkt | Echte e-mail valt buiten de scope |
| 2026-12-08 | Tijdelijk wachtwoord van een pechverhelper geeft de admin zelf door, geen welkomstmail | Echte e-mail valt buiten de scope |
| 2026-12-08 | Bij Doorverwezen naar garage factureert de garage de herstelling zelf, los van Roadly | De garage is een tweede partij. Roadly betaalt alleen de 100 € van de oproep |
| 2026-12-31 | Aanmelden klokt niet vanzelf in: de pechverhelper klokt in met de knop in de inbox (afwijking van P2.1) | Zonder locatie krijgt hij toch geen voorstellen; hij kiest zelf wanneer hij begint. Beslist in #79 |
| 2026-12-31 | Wachtwoord vergeten vraagt naast het e-mailadres ook de geboortedatum (klant) of het personeelsnummer (pechverhelper) | Zonder e-mail zou iedereen met alleen een e-mailadres de link van een ander krijgen. Beslist in #81 |
