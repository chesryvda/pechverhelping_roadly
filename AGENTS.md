# Richtlijnen voor de agent

## Over dit project
- Dit is een beginnersproject in PHP dat door studenten wordt gebouwd met gewone PHP en MySQL, en zonder frameworks tenzij iemand anders aangeeft.
- Kies code die makkelijk te lezen is boven code die slim of kort is.
- Vraag eerst toestemming aan de gebruiker voordat je een nieuwe library of dependency toevoegt.
- Beperk elke wijziging tot wat nodig is en refactor geen code die niets met de taak te maken heeft.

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

Voorbeelden:
- `Feat: Voeg registratieformulier voor klanten toe`
- `Fix: Escape gebruikersnaam op profielpagina`
- `Docs: Werk installatiestappen in README bij`