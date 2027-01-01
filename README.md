# Roadly 🚗

Pechverhelping-applicatie in PHP + MySQL (OOP). Klanten worden lid voor een jaar en doen een oproep als ze in panne staan, de admin volgt klanten, pechverhelpers en winstgevendheid op, en pechverhelpers sluiten het dossier af zodra de pech verholpen is.

Functionaliteit, prijzen en regels staan in [PRD.md](PRD.md). Afspraken voor ontwikkelaars en AI staan in [AGENTS.md](AGENTS.md).

**Online:** https://pechverhelpingroadly-production.up.railway.app (op Railway, zie [Online zetten](#online-zetten-railway)). De testaccounts krijg je privé van Chesry.

## Team

| Voornaam | GitHub |
|---|---|
| Chesry | chesryvda |
| Brozy | Brozy-D |
| Aarn | Aarn17 |
| Arno | arnoraats29-ship-it |

### Werkverdeling

- **Chesry:** algemeen (gedeelde klassen, aanmelden en wachtwoorden, eindcontrole), online zetten en de admin (oproepen, klanten en facturen, pechverhelpers, winst)
- **Aarn:** pechverhelper (profiel, shift, voorstellen aanvaarden of weigeren, dossier afsluiten)
- **Arno:** klant, lid worden en blijven (registreren, abonnement en betalen, tweede auto, verlengen, facturen)
- **Brozy:** klant, pech melden en volgen (dashboard, oproep starten, kaart, extra oproep en annuleren, live status)

## Installatie

Je hebt Git nodig, en MAMP (Mac) of XAMPP (Windows en Linux). Composer is niet nodig: de autoloader (`vendor/`) staat in de repo.

### Mac (MAMP)

1. Installeer [MAMP](https://www.mamp.info/).
2. Clone de repository in de map `htdocs` van MAMP:
   ```bash
   cd /Applications/MAMP/htdocs
   git clone https://github.com/chesryvda/pechverhelping_roadly.git
   ```
3. Zet `mod_rewrite` aan, anders zie je bij een fout adres de 404 van Apache in plaats van die van Roadly:
   open `/Applications/MAMP/conf/apache/httpd.conf` en haal het `#` weg voor
   `LoadModule rewrite_module modules/mod_rewrite.so`. Bij XAMPP staat dit al aan.
4. Open MAMP en klik op **Start** (Apache en MySQL).
5. Surf naar http://localhost:8888/pechverhelping_roadly/

### Windows en Linux (XAMPP)

1. Installeer [XAMPP](https://www.apachefriends.org/).
2. Clone de repository in de map `htdocs` van XAMPP:
   ```bash
   # Windows
   cd C:\xampp\htdocs
   # Linux
   cd /opt/lampp/htdocs

   git clone https://github.com/chesryvda/pechverhelping_roadly.git
   ```
3. Start Apache en MySQL:
   - Windows: open het XAMPP Control Panel en klik bij **Apache** en **MySQL** op **Start**.
   - Linux: `sudo /opt/lampp/lampp start`
4. Surf naar http://localhost/pechverhelping_roadly/

### Databank instellen (MAMP en XAMPP)

1. Maak in phpMyAdmin een databank `roadly` met collation `utf8mb4_unicode_ci`.
2. Importeer eerst `database/schema.sql` en daarna `database/seed.sql` (de testgegevens).
3. Kopieer `settings/settings.example.php` naar `settings/settings.php` en vul je eigen gegevens in (MAMP: poort 8889, XAMPP: poort 3306). Dit bestand komt niet op GitHub.
4. Kopieer `.env.example` naar `.env` en vul de testaccounts in die je van Chesry kreeg. Ook dit bestand komt niet op GitHub.

Verandert `schema.sql` of `seed.sql` na een `git pull`, importeer ze dan allebei opnieuw, in dezelfde volgorde.

## Online zetten (Railway)

Roadly is klaar om te draaien op [Railway](https://railway.com) met de `Dockerfile` in deze repo: PHP 8.2 met Apache, net als MAMP. Zo werkt `.htaccess` (de eigen 404 en de afgeschermde mappen) ook online.
Zodra de repo gekoppeld is, zet Railway elke push naar `main` automatisch online.

1. Railway-project met twee diensten: de app (deze GitHub-repo) en een **MySQL**-databank.
2. Variabelen van de app (ze verwijzen naar de MySQL-dienst, er staat geen wachtwoord in de code):
   ```
   MYSQLHOST=${{MySQL.MYSQLHOST}}
   MYSQLPORT=${{MySQL.MYSQLPORT}}
   MYSQLDATABASE=${{MySQL.MYSQLDATABASE}}
   MYSQLUSER=${{MySQL.MYSQLUSER}}
   MYSQLPASSWORD=${{MySQL.MYSQLPASSWORD}}
   PORT=8080
   ```
3. Maak bij de app onder **Settings > Networking** een publiek domein aan en zet de link bovenaan deze README.
4. Bij de eerste start maakt `database/install.php` de tabellen en de testgegevens aan (`database/schema.sql` en `database/seed.sql`).
   Daarna verandert het script niets meer, zodat de online gegevens bewaard blijven.

Online is er geen `settings/settings.php`: `classes/Db.php` gebruikt dan `settings/settings.railway.php`, dat de variabelen hierboven leest.
