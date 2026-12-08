# Roadly 🚗

Pechverhelping-applicatie in PHP + MySQL (OOP). Klanten worden lid voor een jaar en doen een oproep als ze in panne staan, de admin volgt klanten, pechverhelpers en winstgevendheid op, en pechverhelpers sluiten het dossier af zodra de pech verholpen is.

Functionaliteit, prijzen en regels staan in [PRD.md](PRD.md). Afspraken voor ontwikkelaars en AI staan in [AGENTS.md](AGENTS.md).

## Team

| Voornaam | GitHub |
|---|---|
| Chesry | chesryvda |
| Brozy | Brozy-D |
| Aarn | Aarn17 |
| Arno | arnoraats29-ship-it |

## Installatie

Je hebt Git nodig, en MAMP (Mac) of XAMPP (Windows en Linux).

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
