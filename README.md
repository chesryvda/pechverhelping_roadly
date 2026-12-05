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

