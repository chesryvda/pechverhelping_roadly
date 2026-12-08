-- =====================================================================
-- Roadly - databaseschema (issue #20)
-- Gebaseerd op de ERD van het team, aangevuld volgens PRD.md.
-- MySQL 5.7+ (MAMP), InnoDB, utf8mb4.
--
-- Kolomnamen zijn gelijk aan de name-attributen van de formulieren
-- (bv. birth_date, postal_code, build_year), zodat een klasse $_POST
-- zonder omzetting kan gebruiken.
--
-- Feiten opslaan, toestanden berekenen. NIET opgeslagen:
--   betaalstatus (betaald / openstaand / te-laat), "2 van 3 gebruikt",
--   btw, kosten (100 EUR per afgehandelde oproep), winst, aankomstuur,
--   "op oproep" bij een pechverhelper, paginatoestanden ($dashboardState...).
-- Vaste waarden staan in de config: 200/170 EUR, 80 EUR extra oproep,
--   100 EUR kost, 3 gratis oproepen, 21 % btw, 30 dagen betaaltermijn.
-- Let op: MySQL 5.7 leest CHECK-regels wel, maar voert ze niet uit.
--   De klassen controleren die regels dus ook zelf.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Admins (medewerkers van Roadly)
-- ---------------------------------------------------------------------
CREATE TABLE admins (
    admin_id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    first_name            VARCHAR(100)  NOT NULL,
    last_name             VARCHAR(100)  NOT NULL,
    email                 VARCHAR(255)  NOT NULL,
    password_hash         VARCHAR(255)  NOT NULL,               -- password_hash(), cost 12
    must_change_password  BOOLEAN       NOT NULL DEFAULT FALSE, -- extra admin met tijdelijk wachtwoord
    created_at            TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (admin_id),
    UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Klanten. Geen provincie (geschrapt).
-- ---------------------------------------------------------------------
CREATE TABLE customers (
    customer_id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    first_name            VARCHAR(100)  NOT NULL,
    last_name             VARCHAR(100)  NOT NULL,
    email                 VARCHAR(255)  NOT NULL,
    phone                 VARCHAR(30)   NOT NULL,               -- vorm +32478123456
    birth_date            DATE          NOT NULL,               -- controle 18+
    password_hash         VARCHAR(255)  NOT NULL,
    street                VARCHAR(150)  NOT NULL,
    house_number          VARCHAR(20)   NOT NULL,
    postal_code           VARCHAR(15)   NOT NULL,
    city                  VARCHAR(100)  NOT NULL,
    country               VARCHAR(100)  NOT NULL DEFAULT 'België',
    privacy_accepted_at   DATETIME      NOT NULL,               -- K03: akkoord met de privacyvoorwaarden
    created_at            TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (customer_id),
    UNIQUE KEY uq_customers_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Pechverhelpers.
-- shift_status: schakelaar "Niet beschikbaar" = 'pauze', afmelden = 'offline'.
-- "Op oproep" wordt berekend: er is een actieve oproep met deze helper_id.
-- ---------------------------------------------------------------------
CREATE TABLE helpers (
    helper_id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    employee_number       VARCHAR(30)   NULL,                   -- bv. V-0142
    first_name            VARCHAR(100)  NOT NULL,
    last_name             VARCHAR(100)  NOT NULL,
    email                 VARCHAR(255)  NOT NULL,               -- bedrijfs-e-mail
    phone                 VARCHAR(30)   NOT NULL,               -- bedrijfstelefoon
    password_hash         VARCHAR(255)  NOT NULL,
    must_change_password  BOOLEAN       NOT NULL DEFAULT TRUE,  -- tijdelijk wachtwoord van de admin
    region                VARCHAR(15)   NOT NULL,               -- werkregio (postcode)
    shift_status          ENUM('offline', 'beschikbaar', 'pauze') NOT NULL DEFAULT 'offline',
    current_lat           DECIMAL(9,6)  NULL,                   -- laatste locatie, alleen als ingeklokt
    current_lng           DECIMAL(9,6)  NULL,
    location_updated_at   DATETIME      NULL,
    is_active             BOOLEAN       NOT NULL DEFAULT TRUE,  -- FALSE = gedeactiveerd
    created_at            TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (helper_id),
    UNIQUE KEY uq_helpers_email (email),
    UNIQUE KEY uq_helpers_employee_number (employee_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Voertuigtypes: één vaste lijst voor voertuigen en pechverhelpers.
-- De code is gelijk aan de waarde in de formulieren.
-- ---------------------------------------------------------------------
CREATE TABLE vehicle_types (
    vehicle_type          VARCHAR(20)   NOT NULL,
    PRIMARY KEY (vehicle_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO vehicle_types (vehicle_type) VALUES
    ('motorfiets'), ('personenwagen'), ('bestelwagen'), ('camper');

-- Welke voertuigtypes een pechverhelper kan vervoeren (veel-op-veel)
CREATE TABLE helper_vehicle_types (
    helper_id             INT UNSIGNED  NOT NULL,
    vehicle_type          VARCHAR(20)   NOT NULL,
    PRIMARY KEY (helper_id, vehicle_type),
    CONSTRAINT fk_hvt_helper
        FOREIGN KEY (helper_id) REFERENCES helpers (helper_id) ON DELETE CASCADE,
    CONSTRAINT fk_hvt_vehicle_type
        FOREIGN KEY (vehicle_type) REFERENCES vehicle_types (vehicle_type) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Voertuigen: horen bij een klant (max. 2 per klant -> controle in een klasse).
-- ---------------------------------------------------------------------
CREATE TABLE vehicles (
    vehicle_id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    customer_id           INT UNSIGNED  NOT NULL,
    license_plate         VARCHAR(20)   NOT NULL,               -- in hoofdletters, bv. 1-ABC-234
    vehicle_type          VARCHAR(20)   NOT NULL,
    build_year            YEAR          NOT NULL,
    created_at            TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (vehicle_id),
    UNIQUE KEY uq_vehicles_license_plate (license_plate),
    KEY idx_vehicles_customer (customer_id),
    CONSTRAINT fk_vehicles_customer
        FOREIGN KEY (customer_id) REFERENCES customers (customer_id) ON DELETE RESTRICT,
    CONSTRAINT fk_vehicles_vehicle_type
        FOREIGN KEY (vehicle_type) REFERENCES vehicle_types (vehicle_type) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Abonnementen: 1 rij per periode per voertuig.
-- Verlengen = nieuwe rij, start_date = vorige end_date + 1 dag.
-- De klant vind je via vehicles.customer_id.
-- ---------------------------------------------------------------------
CREATE TABLE subscriptions (
    subscription_id       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    vehicle_id            INT UNSIGNED  NOT NULL,
    start_date            DATE          NOT NULL,
    end_date              DATE          NOT NULL,
    price                 DECIMAL(10,2) NOT NULL,               -- excl. btw, vast bij afsluiten (200.00 of 170.00)
    auto_renewal          BOOLEAN       NOT NULL DEFAULT TRUE,
    vehicle_changed_at    DATE          NULL,                   -- nummerplaat gewijzigd in deze periode (K11c)
    created_at            TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (subscription_id),
    KEY idx_subscriptions_vehicle_end (vehicle_id, end_date),
    CONSTRAINT fk_subscriptions_vehicle
        FOREIGN KEY (vehicle_id) REFERENCES vehicles (vehicle_id) ON DELETE RESTRICT,
    CONSTRAINT chk_subscriptions_dates CHECK (end_date > start_date),
    CONSTRAINT chk_subscriptions_price CHECK (price > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Oproepen. Voertuig en klant via subscription_id.
-- Actief      = status IN ('wachten', 'toegewezen', 'onderweg', 'bezig')
-- Afgehandeld = status IN ('opgelost', 'garage')  -> kost Roadly 100 EUR
-- Zonder locatie geen oproep: latitude en longitude zijn verplicht.
-- ---------------------------------------------------------------------
CREATE TABLE calls (
    call_id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    subscription_id       INT UNSIGNED  NOT NULL,
    helper_id             INT UNSIGNED  NULL,                   -- ingevuld bij aanvaarden
    status                ENUM('wachten', 'toegewezen', 'onderweg', 'bezig',
                               'opgelost', 'garage', 'geannuleerd') NOT NULL DEFAULT 'wachten',
    license_plate         VARCHAR(20)   NOT NULL,               -- nummerplaat op het moment van de oproep
    breakdown_type        ENUM('battery', 'tyre', 'engine', 'other') NOT NULL,
    description           TEXT          NULL,                   -- optioneel (K05)
    contact_phone         VARCHAR(30)   NOT NULL,               -- standaard telefoon van de klant, aanpasbaar
    latitude              DECIMAL(9,6)  NOT NULL,
    longitude             DECIMAL(9,6)  NOT NULL,
    street                VARCHAR(150)  NULL,                   -- bv. E17 richting Antwerpen
    postal_code           VARCHAR(15)   NOT NULL,
    city                  VARCHAR(100)  NOT NULL,
    location_detail       VARCHAR(255)  NULL,                   -- kilometerpaal of straat (optioneel)
    extra_fee             DECIMAL(10,2) NOT NULL DEFAULT 0.00,  -- 80.00 als de klant een extra oproep bevestigde
    problem               TEXT          NULL,                   -- "Wat is het probleem?" bij afsluiten
    garage                VARCHAR(150)  NULL,                   -- naam van de garage, alleen bij status 'garage'
    created_at            TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    accepted_at           DATETIME      NULL,                   -- -> onderweg
    arrived_at            DATETIME      NULL,                   -- -> bezig (binnen ±100 m)
    closed_at             DATETIME      NULL,                   -- opgelost / garage / geannuleerd
    PRIMARY KEY (call_id),
    KEY idx_calls_status (status),
    KEY idx_calls_subscription (subscription_id),
    KEY idx_calls_helper (helper_id),
    CONSTRAINT fk_calls_subscription
        FOREIGN KEY (subscription_id) REFERENCES subscriptions (subscription_id) ON DELETE RESTRICT,
    CONSTRAINT fk_calls_helper
        FOREIGN KEY (helper_id) REFERENCES helpers (helper_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Voorstellen aan pechverhelpers (toewijzing: 60 seconden per voorstel).
-- response NULL = wacht nog op antwoord.
-- Weigeringen deze week: response IN ('geweigerd', 'geen-antwoord')
--   AND YEARWEEK(offered_at, 3) = YEARWEEK(NOW(), 3)   (maandag tot zondag)
-- ---------------------------------------------------------------------
CREATE TABLE call_offers (
    offer_id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    call_id               INT UNSIGNED  NOT NULL,
    helper_id             INT UNSIGNED  NOT NULL,
    offered_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    response              ENUM('aanvaard', 'geweigerd', 'geen-antwoord') NULL,
    responded_at          DATETIME      NULL,
    PRIMARY KEY (offer_id),
    UNIQUE KEY uq_offers_call_helper (call_id, helper_id),     -- zelfde oproep nooit 2x aan dezelfde
    KEY idx_offers_helper_time (helper_id, offered_at),
    CONSTRAINT fk_offers_call
        FOREIGN KEY (call_id) REFERENCES calls (call_id) ON DELETE RESTRICT,
    CONSTRAINT fk_offers_helper
        FOREIGN KEY (helper_id) REFERENCES helpers (helper_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Facturen: óf voor een abonnement, óf voor een extra oproep.
-- Betaalstatus wordt berekend:
--   paid_at IS NOT NULL                          -> betaald
--   invoice_date < CURDATE() - INTERVAL 30 DAY   -> te-laat
--   anders                                       -> openstaand
-- ---------------------------------------------------------------------
CREATE TABLE invoices (
    invoice_id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    subscription_id       INT UNSIGNED  NULL,
    call_id               INT UNSIGNED  NULL,
    amount                DECIMAL(10,2) NOT NULL,               -- excl. btw (200 / 170 / 80)
    invoice_date          DATE          NOT NULL,
    payment_method        ENUM('now', 'invoice') NOT NULL,      -- zelfde codes als account-aangemaakt.php
    paid_at               DATETIME      NULL,                   -- de admin kan dit invullen (als betaald markeren)
    created_at            TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (invoice_id),
    UNIQUE KEY uq_invoices_subscription (subscription_id),     -- 1 factuur per abonnementsperiode
    UNIQUE KEY uq_invoices_call (call_id),                     -- 1 factuur per extra oproep
    KEY idx_invoices_date (invoice_date),
    CONSTRAINT fk_invoices_subscription
        FOREIGN KEY (subscription_id) REFERENCES subscriptions (subscription_id) ON DELETE RESTRICT,
    CONSTRAINT fk_invoices_call
        FOREIGN KEY (call_id) REFERENCES calls (call_id) ON DELETE RESTRICT,
    CONSTRAINT chk_invoices_one_source CHECK (
        (subscription_id IS NOT NULL AND call_id IS NULL) OR (subscription_id IS NULL AND call_id IS NOT NULL)
    ),
    CONSTRAINT chk_invoices_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Wachtwoord vergeten (klanten en pechverhelpers), zonder e-mail.
-- De app toont de link op het scherm. Alleen de hash van het token
-- wordt bewaard: hash('sha256', $token). Geldig = used_at IS NULL
-- AND expires_at > NOW() (1 uur).
-- ---------------------------------------------------------------------
CREATE TABLE password_resets (
    reset_id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    customer_id           INT UNSIGNED  NULL,
    helper_id             INT UNSIGNED  NULL,
    token_hash            CHAR(64)      NOT NULL,
    expires_at            DATETIME      NOT NULL,
    used_at               DATETIME      NULL,
    created_at            TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (reset_id),
    UNIQUE KEY uq_password_resets_token (token_hash),
    CONSTRAINT fk_password_resets_customer
        FOREIGN KEY (customer_id) REFERENCES customers (customer_id) ON DELETE RESTRICT,
    CONSTRAINT fk_password_resets_helper
        FOREIGN KEY (helper_id) REFERENCES helpers (helper_id) ON DELETE RESTRICT,
    CONSTRAINT chk_password_resets_one_account CHECK (
        (customer_id IS NOT NULL AND helper_id IS NULL) OR (customer_id IS NULL AND helper_id IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
