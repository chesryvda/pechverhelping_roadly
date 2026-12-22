# Richtlijnen voor de agent

## Over dit project
- Dit is een beginnersproject in PHP dat door studenten wordt gebouwd met gewone PHP en MySQL, en zonder frameworks tenzij iemand anders aangeeft.
- De gebruiker is een beginner die OOP en een werkwijze met AI leert. Leg in eenvoudige taal uit wat je verandert en waarom. Werk liever in kleine stappen dan met grote herschrijvingen. Pas alleen bestanden aan die bij het issue horen.
- Functionaliteit, prijzen en regels staan in [PRD.md](PRD.md).
- Het ontwerp staat in Figma: https://www.figma.com/design/EfATRyyyWXhL1sEAYd0qaw/Pechverhelping_Roadly

## Testaccounts
Er is een testaccount per rol (admin, klant, pechverhelper). De gegevens staan niet in git: elke teamgenoot krijgt ze privé en zet ze in een eigen `.env`-bestand (kopie van `.env.example`). `.env` staat in `.gitignore`. Schrijf de gegevens nooit in code, documentatie of een commit.

## Codestijl
- Geef variabelen en functies namen waaruit hun doel duidelijk blijkt.
- Zet alleen een commentaar bij logica die moeilijk te volgen is, en hou het kort.
- Scheid PHP-logica zo veel als praktisch mogelijk is van HTML-uitvoer.

### Taal
- Code is Engels: variabelen, array-sleutels, tabellen en kolommen.
- Inhoud is Nederlands: wat de gebruiker te zien krijgt.
- Tabellen en kolommen in `snake_case` (`first_name`), PHP in `camelCase` (`firstName`). Zet de namen op één plek om, in de klasse, en niet in elke pagina.

## Database
- Ontwerp tabellen met normalisatie in gedachten (1NF, 2NF en 3NF).
- Als een tabel te veel kolommen krijgt, verdeel je die in kleinere tabellen die via foreign keys met elkaar verbonden zijn.
- Geef alles duidelijke en consistente namen in `snake_case` (zie Taal). Enkelvoud of meervoud maakt niet uit, zolang je één keuze maakt en die aanhoudt.
- Elke tabel heeft een primary key.
- Definieer altijd een foreign key wanneer tabellen aan elkaar gerelateerd zijn.
- Het schema staat in `database/schema.sql`. Een kolom heet hetzelfde als het `name`-attribuut van het formulier (`birth_date`, `postal_code`, `build_year`…), behalve `password_hash`.
- MAMP draait MySQL 5.7: `CHECK`-regels worden daar niet uitgevoerd. Een klasse controleert die regels dus ook zelf.
- De provincie is geschrapt: geen kolom en geen veld.
- Wachtwoord vergeten werkt zonder e-mail: `password_resets` bewaart alleen de hash van een token dat 1 uur geldig is, en de app toont de link op het scherm.

### Database instellen
- Elke teamgenoot kopieert `settings/settings.example.php` naar `settings/settings.php` en vult zijn eigen gegevens in (MAMP: poort 8889, XAMPP: poort 3306). `settings.php` staat in `.gitignore`.
- Database en tabellen in `utf8mb4` met collation `utf8mb4_unicode_ci`, anders gaan "België", "één" en "€" stuk.
- PDO-verbinding met `charset=utf8mb4`, bv. `mysql:host=localhost;dbname=roadly;charset=utf8mb4`.
- Zet bovenaan `date_default_timezone_set('Europe/Brussels');`.

### Gegevens, geen zinnen
| In de nepdata | In de database |
|---------------|----------------|
| `'14/03/2026 tot 13/03/2027'` | `start_date` en `end_date` als `DATE` |
| `"€\u{00A0}242,00"` | `price_cents` als `INT` (24200) of `DECIMAL(10,2)`, nooit `FLOAT` |
| `'2 van 3 gebruikt'` | niet opslaan, tellen met `COUNT(*)` |
| btw-bedrag | niet opslaan, berekenen uit de prijs zonder btw |
| telefoonnummer | `VARCHAR` in de vorm `+32478123456` (geen getal, anders verdwijnt de 0) |

Datums (dd/mm/jjjj) en bedragen (€ met vaste spatie) maak je op in één hulpmethode, niet op elke pagina.

### Statussen
- Een status in de database is een korte, vaste code, gelijk aan de badge-klasse: `onderweg`, `opgelost`, `garage`, `geannuleerd`…
- Het Nederlandse label ("Doorverwezen naar garage") staat op één plek in een klasse, bv. `getStatusLabel()`.

## Van nepdata naar database (tijdelijk)
Deze sectie is tijdelijk: ze legt alleen uit hoe we de database en de klassen moeten bouwen. Schrap ze zodra de pagina's echte gegevens gebruiken.

- De pagina's van klant, pechverhelper en admin gebruiken nu nepdata: PHP-arrays en een toestandsvariabele bovenaan elke pagina. Zoek in het project op `Nepdata` om alle plaatsen te vinden waar later een klasse de gegevens levert.
- Paginatoestanden zoals `$dashboardState` zijn geen kolommen. Een klasse berekent ze uit de echte gegevens.
- De HTML blijft gelijk:
  - Een klasse geeft arrays terug met dezelfde sleutels als de nepdata (`$customer['firstName']`, `$call['badge']`…). Dan hoeft de HTML niet te veranderen.
  - Queries staan in een klasse, nooit in een bestand dat HTML toont.
  - Vaste teksten (koppen, uitleg, knoppen, privacyvoorwaarden) blijven in de HTML.

## Beveiliging
- Hou geheimen en gevoelige gegevens buiten commits, zoals wachtwoorden, API-sleutels, privésleutels en databasegegevens.
  - Zet inloggegevens in een configbestand of `.env` en voeg dat bestand toe aan `.gitignore`.
- Bescherm tegen SQL-injectie door elke keer parameterized queries (PDO prepared statements) te gebruiken.
  - Variabelen mogen nooit rechtstreeks in een SQL-string terechtkomen.
  - Voorbeeld: `$stmt = $pdo->prepare('SELECT * FROM customers WHERE email = :email');`
- Bescherm tegen XSS door elke waarde die je toont door `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')` te halen, bij elke `echo`. Dat geldt ook voor foutmeldingen, waarden uit de database en waarden uit een klasse.
- Maak wachtwoordhashes met `password_hash()` en controleer ze met `password_verify()`. Wachtwoorden in platte tekst, MD5 en SHA1 zijn niet toegestaan.
- Controleer elk formulier ook op de server. `required` in de HTML is niet genoeg.
- Elke pagina controleert op de server of de aangemelde persoon de juiste rol heeft (klant, pechverhelper of admin). Zo niet, dan stuurt ze hem weg. Dit bouwen we samen met het aanmelden.

## Red flags
Controleer bij elke wijziging op onderstaande punten en op alles onder "Beveiliging". Schrijf zelf nooit code met een red flag. Zie je er een in bestaande code, waarschuw dan de student, leg uit waarom het een probleem is en stel een oplossing voor. Pas code buiten het issue niet aan zonder toestemming.

- **Queries in de frontend:** geen SQL in bestanden of blokken die HTML tonen. Queries horen in een aparte klasse.
- **Geen OOP:** logica in losse functies of losse code terwijl die in een klasse hoort.
- **Spaghetticode:** logica, database en HTML door elkaar. Splits duidelijk op in klassen, elk met één verantwoordelijkheid.

## Eerst een issue
- Begin nooit met coderen zonder issuenummer. Geeft de student er geen, vraag er dan naar. Bestaat er nog geen issue, vraag de student om er een aan te maken op GitHub met de issue-template. Maak zelf geen issues aan.
- Een issue is een user story ("Als <rol> wil ik <doel>, zodat <nut>") en heeft minstens één controleerbaar criterium als `- [ ] …` onder "Wanneer is het klaar?".
- De titel is de volledige user story, met het voorvoegsel van de template ervoor en zonder punt op het einde:
  - `[Taak]` voor iets nieuws (template "Nieuwe taak / feature"), bv. `[Taak] Als klant wil ik mijn gegevens aanpassen, zodat Roadly mij altijd kan bereiken`
  - `[Bug]` voor een fout (template "Bug")
  - `[Chore]` voor opruimwerk
- Hou het issue bij terwijl je eraan werkt: vink een criterium af zodra het klaar is, zet nieuw werk erbij en schrijf een beslissing onder "Wat weet ik nog niet?".
- Elke commit verwijst naar het issue: `Refs #N` terwijl je eraan werkt, `Fixes #N` wanneer het issue klaar is.

## Pull requests
- Commit nooit rechtstreeks op `main`. Werk op de branch van het issue.
- Breng een branch in `main` via een pull request, niet via een lokale merge.
- Zet `Closes #N` in de beschrijving van de pull request.
- Een teamgenoot reviewt de pull request (Approve of Comment) voordat hij gemerged wordt.

## Commits
Schrijf elke commit als een conventional commit volgens het patroon `Type: Onderwerp`.

Zo schrijf je de onderwerpregel:
- Gebruik de tegenwoordige tijd en de gebiedende wijs (dus "Voeg loginformulier toe", niet "Loginformulier toegevoegd").
- Begin met een hoofdletter.
- Blijf onder de 50 tekens.
- Zet geen punt aan het einde.

Kies een van deze types:
- `Feat:` een nieuwe functie
- `Fix:` een bugfix
- `Docs:` een wijziging in de documentatie
- `Style:` alleen opmaakwijzigingen, zonder verandering in de logica
- `Refactor:` code herstructureren terwijl het gedrag gelijk blijft
- `Chore:` onderhoudswerk zoals config of .gitignore

Zet het issuenummer niet in de onderwerpregel, maar in de body van elke commit (`Refs #N` of `Fixes #N`):

```
git commit -m "Feat: Voeg loginformulier toe" -m "Refs #4"
```

Voorbeelden van onderwerpregels:
- `Feat: Voeg registratieformulier voor klanten toe`
- `Fix: Escape gebruikersnaam op profielpagina`
- `Docs: Werk installatiestappen in README bij`

## Reflectie bij het sluiten van een issue
Wil de student een issue sluiten (een commit met `Fixes #N`), dan mag je de reflectie NIET zelf schrijven. Doe in plaats daarvan dit:
1. Stel de student deze vier vragen, één per keer, en wacht telkens op het antwoord:
   - Geleerd: welk concept begrijp je nu dat je eerst niet begreep?
   - AI hielp: waar heeft de AI je echt vooruit geholpen?
   - Bijgestuurd: waar zat de AI fout, of moest je je prompt aanpassen? Hoe merkte je dat?
   - Volgende keer: wat doe je de volgende keer anders?
2. Is een antwoord vaag (bv. "alles", "niks", "het werkte"), stel dan één vervolgvraag om het concreet te maken.
3. Zet de antwoorden van de student letterlijk in de body van de commit (verbeter alleen de spelling), in dit formaat:

```
Feat: Voeg Line-klasse toe

Fixes #3

Geleerd: ...
AI hielp: ...
Bijgestuurd: ...
Volgende keer: ...
```