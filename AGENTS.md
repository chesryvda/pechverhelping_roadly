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
- Tabellen en kolommen in `snake_case` (`first_name`), PHP-variabelen, properties en methodes in `camelCase` (`$firstName`, `getFirstName()`).
- Een rij uit de database houdt de kolomnamen: `$customer['first_name']`. Zet ze niet om naar camelCase.

## OOP zoals in de les
We schrijven OOP zoals we het in de les gezien hebben: eenvoudig, en in elke klasse op dezelfde manier. Twijfel je, kies dan de eenvoudigste versie.

### Waar staat wat?
- `classes/` is de namespace `Roadly` (zie "Namespaces en Composer").
- `classes/Db.php`: de databaseverbinding `Roadly\Db` (`Db::getConnection()`). Die blijft zoals ze is.
- `classes/Format.php` en `classes/Price.php`: elke datum en elk bedrag op het scherm via `Format` (`Format::date()`, `Format::dateTime()`, `Format::money()`, en `Format::elapsed()` voor "45 min" of "9 u" in een teller), elke vaste prijs via `Price` (`Price::withVat(Price::getSubscriptionPrice())`). Typ nooit zelf een prijs of een datumformaat in een pagina.
- `classes/Models/`: één klasse per ding uit de database, met namespace `Roadly\Models`: `Customer.php`, `Vehicle.php`, `Helper.php`, `Call.php`… Alleen hier staan queries.
- `includes/`: stukken HTML die op meerdere pagina's terugkomen (header, footer, navigatie). Dat zijn gewone includes zonder klasse. Een pagina zet een paar variabelen (`$role`, `$headerType`…) en de include toont met `if` de juiste versie.
- De pagina (bv. `klant/voertuig-wijzigen.php`): bovenaan de PHP die de klasse gebruikt, daaronder de HTML.

### De klasse
- `private` properties, en voor elke property een getter en een setter.
- De setter controleert de waarde. Is ze fout, dan gooit hij `throw new Exception('…')` met de foutmelding voor de gebruiker, in het Nederlands. Is ze juist, dan bewaart hij ze en geeft hij `return $this;` terug.
- `save()` (nieuw), `update()` (wijzigen) en `delete()` (verwijderen) werken met de properties van het object.
- Ophalen gebeurt met een `static` methode: `getById($id)` geeft één rij terug met `fetch(PDO::FETCH_ASSOC)`, `getAll()` een lijst met `fetchAll(PDO::FETCH_ASSOC)`. Geen rij gevonden? Dan geeft `fetch` `false` terug.
- Elke methode met een query begint met `$conn = Db::getConnection();` en gebruikt `prepare`, `bindValue` en `execute`.
- Een wachtwoord heeft geen getter. De setter maakt meteen de hash met `password_hash()`.

```php
<?php
namespace Roadly\Models;

use Roadly\Db;
use PDO;
use Exception;

class Vehicle
{
    private $customerId;
    private $licensePlate;
    private $buildYear;

    public function getCustomerId()
    {
        return $this->customerId;
    }

    public function setCustomerId($customerId)
    {
        $this->customerId = $customerId;
        return $this;
    }

    public function getLicensePlate()
    {
        return $this->licensePlate;
    }

    public function setLicensePlate($licensePlate)
    {
        if (empty($licensePlate)) {
            throw new Exception('Vul je nummerplaat in.');
        }
        $this->licensePlate = $licensePlate;
        return $this;
    }

    public function getBuildYear()
    {
        return $this->buildYear;
    }

    public function setBuildYear($buildYear)
    {
        if ($buildYear < 1901 || $buildYear > date('Y') + 1) {
            throw new Exception('Vul een geldig bouwjaar in, bijvoorbeeld 2021.');
        }
        $this->buildYear = $buildYear;
        return $this;
    }

    public function save()
    {
        $conn = Db::getConnection();
        $query = $conn->prepare('INSERT INTO vehicles (customer_id, license_plate, build_year) VALUES (:customer_id, :license_plate, :build_year)');
        $query->bindValue(':customer_id', $this->getCustomerId());
        $query->bindValue(':license_plate', $this->getLicensePlate());
        $query->bindValue(':build_year', $this->getBuildYear());
        return $query->execute();
    }

    public static function getByCustomerId($customerId)
    {
        $conn = Db::getConnection();
        $query = $conn->prepare('SELECT * FROM vehicles WHERE customer_id = :customer_id');
        $query->bindValue(':customer_id', $customerId);
        $query->execute();
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}
```

### De pagina
- Bovenaan laadt de pagina `bootstrap.php` in (autoloader, sessie, Belgische tijd). Daarna zegt ze met `use` welke klassen ze gebruikt. Een `require_once` van een klasse is niet nodig.
- Een afgeschermde pagina zet meteen daarna `$role` en laadt `includes/check-role.php` in (zie "Aanmelden en de sessie"). Een formulier laadt ook `includes/csrf.php` in (zie "CSRF").
- Een formulier verwerk je in `if (!empty($_POST)) { … }`, met daarin een `try`:
  - maak het object met `new`, roep de setters aan en daarna `save()` of `update()`
  - na het opslaan stuur je door met `header('Location: …');` en `exit;`
- `catch (PDOException $e)` vangt een databasefout op en toont een algemene melding, want de technische melding hoort niet op het scherm. Daarna vangt `catch (Exception $e)` de fout uit een setter op met `$error = $e->getMessage();`.
- De HTML toont één foutmelding boven het formulier met `if (isset($error))`, en escapet ze met `htmlspecialchars`.

```php
<?php
require_once __DIR__ . '/../bootstrap.php';
use Roadly\Models\Vehicle;

$role = 'klant';
include __DIR__ . '/../includes/check-role.php';
include __DIR__ . '/../includes/csrf.php';

$customerId = $_SESSION['user_id'];

if (!empty($_POST)) {
    try {
        include __DIR__ . '/../includes/check-csrf.php';

        $vehicle = new Vehicle();
        $vehicle->setCustomerId($customerId);
        $vehicle->setLicensePlate($_POST['license_plate']);
        $vehicle->setBuildYear($_POST['build_year']);
        $vehicle->save();

        header('Location: dashboard.php');
        exit;
    } catch (PDOException $e) {
        $error = 'Je voertuig kon niet worden opgeslagen. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$vehicles = Vehicle::getByCustomerId($customerId);
?>
<!-- HTML -->
<?php if (isset($error)): ?>
    <p class="alert alert--error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<form action="" method="post">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
    <!-- velden -->
</form>

<?php foreach ($vehicles as $vehicle): ?>
    <p><?php echo htmlspecialchars($vehicle['license_plate'], ENT_QUOTES, 'UTF-8'); ?></p>
<?php endforeach; ?>
```

### CSRF
`includes/csrf.php` maakt één keer per sessie een geheim token in `$_SESSION['csrf_token']`. Daarvoor moet de sessie gestart zijn (`session_start()` in `bootstrap.php`). Zet bovenaan dat bestand een kort commentaar dat uitlegt wat het doet. Elk formulier met `method="post"`:
1. laadt `includes/csrf.php` in
2. heeft een verborgen veld `csrf_token`
3. laadt als eerste regel in de `try` `includes/check-csrf.php` in, zoals in het voorbeeld hierboven. Dat controleert het token met `hash_equals()` en gooit anders een `Exception` met de melding voor de gebruiker

### Aanmelden en de sessie
Na het aanmelden staan er twee sleutels in de sessie:
- `$_SESSION['role']`: `'klant'`, `'pechverhelper'` of `'admin'`
- `$_SESSION['user_id']`: de id uit `customers`, `helpers` of `admins`

Zo werkt het:
- Aanmelden: de aanmeldpagina roept `Customer::canLogin($email, $password)` aan (of die van `Helper` of `Admin`), zoals in de les. Klopt het, dan haalt ze de rij op met `getByEmail()`, roept ze `session_regenerate_id(true)` aan, zet ze de twee sleutels en stuurt ze door. Bij een fout toont ze alleen "E-mail of wachtwoord klopt niet", nooit wat er precies fout is.
- Afmelden: altijd met `includes/logout-form.php`, een POST-formulier met een CSRF-token naar `afmelden.php`. Nooit met een link. Een andere stijl voor de knop? Zet vóór de include `$logoutButtonClass = 'button button--tertiary';`.
- Gegevens van de aangemelde persoon (naam, e-mail…) zet je nooit in de sessie. Haal ze op met `getById($_SESSION['user_id'])`: zo zijn ze altijd juist.
- Controle van de rol: zet bovenaan elke afgeschermde pagina, na `bootstrap.php` en `$role`, `include __DIR__ . '/../includes/check-role.php';`. Wie niet aangemeld is of een andere rol heeft, gaat naar de aanmeldpagina van die rol. Een pechverhelper of admin met een tijdelijk wachtwoord kan alleen `nieuw-wachtwoord.php` openen, en een gedeactiveerde pechverhelper wordt afgemeld. Zet de include vóór de pagina iets verwerkt. Een pagina die antwoordt op `fetch()` zet vooraf `$isAjaxPage = true;`: die krijgt dan foutcode 401 in plaats van een doorverwijzing.

Naast `role`, `user_id` en `csrf_token` mag de sessie alleen dit bewaren (afgesproken met Arno in #68):
- Een formulier in stappen: de gegevens wachten in de sessie tot de laatste stap, onder één sleutel per ding, bv. `$_SESSION['registration_customer']` (een object `Customer`). Een wachtwoord staat er alleen als hash in (de setter maakt die). Na het opslaan in de database haal je de sleutel weg met `unset()`.
- Een eenmalige melding na een redirect: de pagina zet de sleutel vlak voor `header('Location: …')`, de volgende pagina toont de melding en haalt de sleutel meteen weg met `unset()`.

| Sleutel | Soort | Waar |
|---|---|---|
| `registration_customer`, `registration_vehicle` | formulier in stappen | `klant/registratie-*.php` |
| `new_vehicle` | formulier in stappen | `klant/voertuig-toevoegen.php`, `betalen.php` |
| `pending_call` | formulier in stappen | `klant/pech-melden.php`, `pech-bevestiging.php` |
| `registration_invoice_id`, `vehicle_added`, `vehicle_saved`, `subscription_renewed`, `password_changed` | eenmalige melding | `klant/account-aangemaakt.php`, `abonnement.php`, `voertuig-wijzigen.php`, `profiel.php` |
| `invoice_paid` | eenmalige melding | `admin/klant-detail.php` |

Een nieuwe sleutel nodig? Volg een van deze twee vormen en zet hem in deze tabel.
- De id van de aangemelde persoon is `$_SESSION['user_id']`: `$customerId = $_SESSION['user_id'];` na de controle van de rol. Een id uit de URL of een formulier (bv. van een auto) zoek je altijd op bij die persoon, bv. `Vehicle::getForCustomer($vehicleId, $customerId)`, zodat niemand bij de gegevens van een ander kan.

### Namespaces en Composer
- Elke klasse heeft bovenaan een namespace: `namespace Roadly;` in `classes/`, `namespace Roadly\Models;` in `classes/Models/`. De namespace volgt de map: `Roadly\Models\Vehicle` staat in `classes/Models/Vehicle.php`.
- In een klasse met een namespace zeg je met `use` welke andere klassen je gebruikt, ook die van PHP zelf: `use Roadly\Db;`, `use PDO;`, `use Exception;`.
- Composer laadt de klassen vanzelf in (PSR-4, zie `composer.json`: `"Roadly\\": "classes/"`). Een nieuwe klasse in `classes/` met de juiste namespace werkt meteen, zonder `require_once` en zonder Composer opnieuw te draaien.
- `vendor/` staat in git: na een `git pull` werkt alles, je hoeft Composer niet te installeren.
- Pas `composer.json` alleen aan na overleg met het team. Voer daarna `composer dump-autoload` uit en commit `vendor/` mee.

### Niet gebruiken (nog niet gezien in de les)
- type hints en returntypes (`string $name`, `: bool`, `?string`, `mixed`)
- `const` in een klasse en `static` properties (behalve in `Db`)
- `InvalidArgumentException` of eigen exceptions: gebruik gewoon `Exception`
- abstracte klassen
- interfaces en traits, tenzij er een echte reden is. Vraag het dan eerst aan de student. Voorbeelden van een echte reden: een interface `iUser` zodat klant, pechverhelper en admin allemaal kunnen aanmelden, of een trait `HasContactDetails` voor de setters van naam, e-mail en telefoon die `Customer` en `Helper` allebei nodig hebben
- externe pakketten via Composer (`composer require`)
- klassen die HTML maken of links berekenen (zoals de vroegere View-klassen): gebruik een include
- een `validate()` die een array met fouten teruggeeft: de setter gooit een `Exception`
- een constructor met parameters: gebruik `new` en daarna de setters
- transacties, `filter_var` met opties en andere functies die we nog niet zagen. Denk je dat je ze nodig hebt, vraag het dan eerst aan de student en leg uit waarom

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
- Online (Railway) is er geen `settings.php`: `classes/Db.php` gebruikt dan `settings/settings.railway.php`, dat de variabelen van Railway leest met `getenv()`. Zet daar nooit een wachtwoord in. Hoe je online gaat, staat in de README ("Online zetten (Railway)") en in issue #40.
- `database/install.php` vult online een lege databank met `schema.sql` en `seed.sql`. Staan de tabellen er al, dan doet het niets. Verander je later `schema.sql`, dan moet die wijziging online apart gebeuren (bv. met `ALTER TABLE`): overleg eerst met het team.
- Database en tabellen in `utf8mb4` met collation `utf8mb4_unicode_ci`, anders gaan "België", "één" en "€" stuk.
- PDO-verbinding met `charset=utf8mb4`, bv. `mysql:host=localhost;dbname=roadly;charset=utf8mb4`.
- Zet bovenaan `date_default_timezone_set('Europe/Brussels');`.

### Gegevens, geen zinnen
| Als tekst | In de database |
|---------------|----------------|
| `'14/03/2026 tot 13/03/2027'` | `start_date` en `end_date` als `DATE` |
| `"€\u{00A0}242,00"` | `price_cents` als `INT` (24200) of `DECIMAL(10,2)`, nooit `FLOAT` |
| `'2 van 3 gebruikt'` | niet opslaan, tellen met `COUNT(*)` |
| btw-bedrag | niet opslaan, berekenen uit de prijs zonder btw |
| telefoonnummer | `VARCHAR` in de vorm `+32478123456` (geen getal, anders verdwijnt de 0) |

Datums (dd/mm/jjjj) en bedragen (€ met vaste spatie) maak je op met `Format`, niet op elke pagina. Bedragen staan in euro zonder btw, zoals in de databank (`DECIMAL(10,2)`); de btw reken je uit met `Price`.

### Statussen
- Een status in de database is een korte, vaste code, gelijk aan de badge-klasse: `onderweg`, `opgelost`, `garage`, `geannuleerd`…
- Het Nederlandse label ("Doorverwezen naar garage") staat op één plek in een klasse: `Call::getStatusLabel()`.

## Gegevens uit de database op een pagina
Alle pagina's gebruiken echte gegevens uit de database (sinds ALG6, #64). Bouw je een nieuwe pagina of een extra (EX1–EX3), werk dan zo, één pagina per keer, en volg daarbij "OOP zoals in de les":

1. Kijk in `database/schema.sql` welke tabellen en kolommen je nodig hebt, en in `database/seed.sql` welke testgegevens er zijn.
2. Zoek de klasse in `classes/Models/` die bij de gegevens hoort (`Customer`, `Vehicle`, `Helper`, `Call`…). Bestaat ze nog niet, maak ze dan.
3. Schrijf in die klasse een `static` methode die de gegevens ophaalt: `getById($id)` voor één rij, `getAll()` of `getByCustomerId($customerId)` voor een lijst. Bestaat er al een methode die doet wat je nodig hebt, gebruik die dan.
4. Haal de gegevens op de pagina op met een `use` van de klasse (en `bootstrap.php` bovenaan) en een aanroep van de methode. Geen rij gevonden (`false`)? Toon dan de foutpagina van de rol (`fout.php`). Bij een databasefout stuur je naar `fout.php?fout=500`.
5. Gebruik in de HTML de kolomnamen als sleutel: `$customer['first_name']`, niet `$customer['firstName']`.
6. Labels en opmaak komen uit de klasse, niet uit de pagina: `Call::getStatusLabel($call['status'])`, `Helper::getVehicleTypeLabels()`. Een datum uit de database (`1999-07-13`) toon je als `13/07/1999`.
7. Een formulier verwerk je zoals in "De pagina": de setters controleren de invoer, `save()` of `update()` slaat op.
8. Test met de gegevens uit `seed.sql`, ook de fouten (lege velden, gegevens van een andere klant). Controleer in phpMyAdmin wat er in de database staat.

Daarbij geldt altijd:
- Queries staan in een klasse, nooit in een bestand dat HTML toont.
- Paginatoestanden zoals `$dashboardState` zijn geen kolommen. Een methode van de klasse berekent ze uit de echte gegevens.
- Vaste teksten (koppen, uitleg, knoppen, privacyvoorwaarden) blijven in de HTML.
- De id van de aangemelde persoon komt uit de sessie (`$customerId = $_SESSION['user_id'];`), nooit een vaste id (zie "Aanmelden en de sessie").

Voorbeelden: `klant/profiel.php` (Customer), `pechverhelper/profiel.php` (Helper) en `klant/voertuig-wijzigen.php` (Vehicle).

## Beveiliging
- Hou geheimen en gevoelige gegevens buiten commits, zoals wachtwoorden, API-sleutels, privésleutels en databasegegevens.
  - Zet inloggegevens in een configbestand of `.env` en voeg dat bestand toe aan `.gitignore`.
- Bescherm tegen SQL-injectie door elke keer parameterized queries (PDO prepared statements) te gebruiken.
  - Variabelen mogen nooit rechtstreeks in een SQL-string terechtkomen.
  - Voorbeeld: `$stmt = $pdo->prepare('SELECT * FROM customers WHERE email = :email');`
- Bescherm tegen XSS door elke waarde die je toont door `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')` te halen, bij elke `echo`. Dat geldt ook voor foutmeldingen, waarden uit de database en waarden uit een klasse.
- Maak wachtwoordhashes met `password_hash()` en controleer ze met `password_verify()`. Wachtwoorden in platte tekst, MD5 en SHA1 zijn niet toegestaan.
- Controleer elk formulier ook op de server. `required` in de HTML is niet genoeg.
- Elke pagina controleert op de server of de aangemelde persoon de juiste rol heeft (klant, pechverhelper of admin). Zo niet, dan stuurt `includes/check-role.php` hem weg (zie "Aanmelden en de sessie").

## Red flags
Controleer bij elke wijziging op onderstaande punten en op alles onder "Beveiliging". Schrijf zelf nooit code met een red flag. Zie je er een in bestaande code, waarschuw dan de student, leg uit waarom het een probleem is en stel een oplossing voor. Pas code buiten het issue niet aan zonder toestemming.

- **Queries in de frontend:** geen SQL in bestanden of blokken die HTML tonen. Queries horen in een aparte klasse.
- **Geen OOP:** logica in losse functies of losse code terwijl die in een klasse hoort.
- **Te ingewikkelde OOP:** iets uit "Niet gebruiken" onder "OOP zoals in de les".
- **Spaghetticode:** logica, database en HTML door elkaar. Splits duidelijk op in klassen, elk met één verantwoordelijkheid.

## Wie beheert welk bestand
Elk bestand heeft één eigenaar: een groep issues uit de featurelijst. Werk alleen in de bestanden van je eigen issues, dan botsen we niet. Wie welke groep doet, staat in de featurelijst.

| Bestanden | Eigenaar |
|---|---|
| Gedeeld: `bootstrap.php`, `classes/Db.php`, `classes/Format.php`, `classes/Price.php`, `includes/`, `css/main.css`, `css/base/`, `css/components/*.css`, `database/`, `settings/`, `composer.json`, `vendor/`, `Dockerfile`, `docker/`, `js/wachtwoord-tonen.js`, `AGENTS.md`, `README.md` | Algemeen (ALG1–ALG5) |
| Aanmelden en wachtwoorden: `afmelden.php`, `*/aanmelden.php`, `*/wachtwoord-vergeten.php`, `*/nieuw-wachtwoord.php`, `klant/wachtwoord-wijzigen.php`, en `*/fout.php`, `*/privacy.php`, `klant/index.php` | Algemeen (ALG1–ALG5) |
| `admin/`, `css/components/admin/` en `js/admin/` | Admin (AD1–AD5) |
| `pechverhelper/` (behalve aanmelden en wachtwoorden), `css/components/pechverhelper/` en `js/pechverhelper/` | Pechverhelper (PV1–PV5) |
| `klant/registratie-*.php`, `account-aangemaakt.php`, `abonnement.php`, `betalen.php`, `verlengen.php`, `voertuig-toevoegen.php`, `voertuig-wijzigen.php`, `profiel.php`, hun CSS, `js/invoer-opmaak.js` en `js/locatie-toestaan.js` | Klant A (KA1–KA5) |
| `klant/dashboard.php`, `pech-melden.php`, `pech-bevestiging.php`, `oproepen.php`, `oproep-status.php`, hun CSS, `js/kaart.js`, `js/oproep-volgen.js` en `js/leaflet/` | Klant B (KB1–KB5) |

| Klasse | Eigenaar | Wie gebruikt ze ook |
|---|---|---|
| `Customer`, `Vehicle`, `Subscription`, `Invoice` | Klant A (een factuur maken, T-07, zit in KA2) | Klant B, Pechverhelper (factuur extra oproep), Admin |
| `Call` | Klant B (KB2 maakt een oproep) | Pechverhelper (toewijzen, aanvaarden, afsluiten), Admin |
| `Helper` | Pechverhelper | Admin (toevoegen, deactiveren) |
| `Admin` | Algemeen | – |
| `Report` (de cijfers van het financieel dashboard) | Admin (AD5) | – |

Afspraken:
- Heb je een methode nodig in een klasse van iemand anders? Voeg ze onderaan de klasse toe, verander geen bestaande methode, en zeg het in je pull request. Moet een bestaande methode anders, vraag het dan aan de eigenaar.
- Een nieuw CSS-bestand voeg je toe met één regel `@import` in `css/main.css`, onderaan het blok van je rol.
- `database/schema.sql` en `seed.sql` pas je alleen aan na overleg met het team. Daarna importeert iedereen eerst `schema.sql` en dan `seed.sql` opnieuw.
- Na elke merge in `main`: `git pull origin main` in je eigen branch, zodat je met de nieuwste versie werkt.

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
- Een branch heet `<github-naam>/issue<nummer>`, bv. `chesryvda/issue39`. Maak hem vanaf een bijgewerkte `main` (`git switch main`, `git pull`, `git switch -c <github-naam>/issue<nummer>`).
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