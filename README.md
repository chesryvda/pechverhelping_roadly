# Roadly 🚗

Pechverhelping-applicatie in PHP + MySQL (OOP). Klanten worden lid voor een jaar en doen een oproep als ze in panne staan, medewerkers volgen klanten, pechverhelpers en winstgevendheid op, en pechverhelpers sluiten het dossier af zodra de pech verholpen is.

## Team

| Naam | GitHub |
|------|--------|
| Chesry Van den Abeele | [@chesryvda](https://github.com/chesryvda) |
| Brozy | [@Brozy-D](https://github.com/Brozy-D) |
| Aarn Lasure | [@Aarn17](https://github.com/Aarn17) |
| Arno Raats | [@arnoraats29-ship-it](https://github.com/arnoraats29-ship-it) |

## Installatie

Je hebt [MAMP](https://www.mamp.info/) (PHP + MySQL) en Git nodig.

1. Clone de repository in de map `htdocs` van MAMP:
   ```bash
   cd /Applications/MAMP/htdocs
   git clone https://github.com/chesryvda/pechverhelping_roadly.git
   ```
2. Start de servers in MAMP.

## Functionaliteit

- **Klant worden** voor een jaar en daarna pechverhelping kunnen oproepen
- **Oproep plaatsen** wanneer je in panne staat
- **Pechverhelper** ziet de openstaande oproepen en sluit het dossier af na de herstelling
- **Medewerker (admin)** krijgt een overzicht van klanten, pechverhelpers en winstgevendheid

### Prijzen en regels

| Regel | Bedrag |
|-------|--------|
| Klant worden (per jaar) | 200 € excl. BTW |
| Elke afgehandelde dépannage-oproep kost Roadly | 100 € |
| Maximaal 3 oproepen per jaar per klant | daarna 80 € voor de klant die de oproep plaatst |

### Testaccounts

| Rol | E-mail | Wachtwoord |
|-----|--------|------------|
| Medewerker (admin) | admin@admin.com | Admin |
| Klant | user@user.com | User |
| Pechverhelper | helper@helper.com | Helper |

## Van nepdata naar database

De pagina's van klant, pechverhelper en admin gebruiken nu nepdata: PHP-arrays en een toestandsvariabele bovenaan elke pagina. Zoek in het project op `Nepdata` om alle plaatsen te vinden waar later een klasse de gegevens levert. Hou deze afspraken aan wanneer je de database en de klassen bouwt.

### Taal
- Code is Engels: variabelen, array-sleutels, tabellen en kolommen.
- Inhoud is Nederlands: wat de gebruiker te zien krijgt.
- Tabellen en kolommen in `snake_case` (`first_name`), PHP in `camelCase` (`firstName`). Zet de namen op één plek om, in de klasse, en niet in elke pagina.

### Database instellen
- Database en tabellen in `utf8mb4` met collation `utf8mb4_unicode_ci`, anders gaan "België", "één" en "€" stuk.
- PDO-verbinding met `charset=utf8mb4`, bv. `mysql:host=localhost;dbname=roadly;charset=utf8mb4`.
- Zet de inloggegevens van de database in een configbestand of `.env` dat in `.gitignore` staat.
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

### Statussen en toestanden
- Een status in de database is een korte, vaste code, gelijk aan de badge-klasse: `onderweg`, `opgelost`, `garage`, `geannuleerd`…
- Het Nederlandse label ("Doorverwezen naar garage") staat op één plek in een klasse, bv. `getStatusLabel()`.
- Paginatoestanden zoals `$dashboardState` zijn geen kolommen. Een klasse berekent ze uit de echte gegevens.

### De HTML blijft gelijk
- Een klasse geeft arrays terug met dezelfde sleutels als de nepdata (`$customer['firstName']`, `$call['badge']`…). Dan hoeft de HTML niet te veranderen.
- Queries staan in een klasse, nooit in een bestand dat HTML toont.
- Vaste teksten (koppen, uitleg, knoppen, privacyvoorwaarden) blijven in de HTML.

### Veiligheid
- Altijd PDO prepared statements: `$_POST` of `$_GET` komt nooit rechtstreeks in een SQL-string.
- `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')` blijft bij elke `echo`.
- Wachtwoorden met `password_hash()` en `password_verify()`.
- Controleer elk formulier ook op de server, `required` in de HTML is niet genoeg.

