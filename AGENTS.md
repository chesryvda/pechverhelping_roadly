# Richtlijnen voor de agent

## Over dit project
- Dit is een beginnersproject in PHP dat door studenten wordt gebouwd met gewone PHP en MySQL, en zonder frameworks tenzij iemand anders aangeeft.
- De gebruiker is een beginner die OOP en een werkwijze met AI leert. Leg in eenvoudige taal uit wat je verandert en waarom. Werk liever in kleine stappen dan met grote herschrijvingen. Pas alleen bestanden aan die bij het issue horen.

## Codestijl
- Geef variabelen en functies namen waaruit hun doel duidelijk blijkt.
- Zet alleen een commentaar bij logica die moeilijk te volgen is, en hou het kort.
- Scheid PHP-logica zo veel als praktisch mogelijk is van HTML-uitvoer.

## Database
- Ontwerp tabellen met normalisatie in gedachten (1NF, 2NF en 3NF).
- Als een tabel te veel kolommen krijgt, verdeel je die in kleinere tabellen die via foreign keys met elkaar verbonden zijn.
- Geef alles duidelijke en consistente namen, bijvoorbeeld in `snake_case`. Enkelvoud of meervoud maakt niet uit, zolang je één keuze maakt en die aanhoudt.
- Elke tabel heeft een primary key.
- Definieer altijd een foreign key wanneer tabellen aan elkaar gerelateerd zijn.

## Beveiliging
- Hou geheimen en gevoelige gegevens buiten commits, zoals wachtwoorden, API-sleutels, privésleutels en databasegegevens.
  - Zet inloggegevens in een configbestand of `.env` en voeg dat bestand toe aan `.gitignore`.
- Bescherm tegen SQL-injectie door elke keer parameterized queries (PDO prepared statements) te gebruiken.
  - Variabelen mogen nooit rechtstreeks in een SQL-string terechtkomen.
  - Voorbeeld: `$stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email');`
- Bescherm tegen XSS door alles wat een gebruiker kan beïnvloeden door `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')` te halen voordat je het toont.
- Maak wachtwoordhashes met `password_hash()` en controleer ze met `password_verify()`. Wachtwoorden in platte tekst, MD5 en SHA1 zijn niet toegestaan.

## Red flags
Controleer bij elke wijziging op onderstaande punten en op alles onder "Beveiliging". Schrijf zelf nooit code met een red flag. Zie je er een in bestaande code, waarschuw dan de student, leg uit waarom het een probleem is en stel een oplossing voor. Pas code buiten het issue niet aan zonder toestemming.

- **Queries in de frontend:** geen SQL in bestanden of blokken die HTML tonen. Queries horen in een aparte klasse.
- **Geen OOP:** logica in losse functies of losse code terwijl die in een klasse hoort.
- **Spaghetticode:** logica, database en HTML door elkaar. Splits duidelijk op in klassen, elk met één verantwoordelijkheid.

## Eerst een issue
- Begin nooit met coderen zonder issuenummer. Geeft de student er geen, vraag er dan naar. Bestaat er nog geen issue, vraag de student om er een aan te maken op GitHub met de issue-template. Maak zelf geen issues aan.
- Elke commit verwijst naar het issue: `Refs #N` terwijl je eraan werkt, `Fixes #N` wanneer het issue klaar is.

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