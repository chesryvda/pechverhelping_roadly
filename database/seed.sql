-- =====================================================================
-- Roadly - testdata (issue #23)
-- Importeer eerst schema.sql, daarna dit bestand.
-- Dit bestand WIST eerst alle gegevens, zodat je het altijd opnieuw
-- kunt importeren. Gebruik het alleen op je eigen testdatabase.
--
-- Datums worden berekend vanaf het moment van importeren (NOW(), CURDATE()),
-- zodat abonnementen geldig blijven en lopende oproepen "net gemeld" zijn.
--
-- Testaccounts (wachtwoorden staan alleen in je eigen .env):
--   admin          Anthony Gordon
--   klant          Lamine Yamal   (2 voertuigen)
--   pechverhelper  Karim Adeyemi
-- De andere personen hebben een willekeurig wachtwoord: je kunt er niet
-- mee aanmelden.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Alles wissen (vehicle_types blijft: die komen uit schema.sql)
--    DELETE in volgorde: eerst de tabellen die naar een andere verwijzen.
--    (TRUNCATE weigert in phpMyAdmin bij foreign keys.)
-- ---------------------------------------------------------------------
DELETE FROM password_resets;
DELETE FROM invoices;
DELETE FROM call_offers;
DELETE FROM calls;
DELETE FROM subscriptions;
DELETE FROM vehicles;
DELETE FROM helper_vehicle_types;
DELETE FROM helpers;
DELETE FROM customers;
DELETE FROM admins;

-- Nummering opnieuw vanaf 1
ALTER TABLE password_resets AUTO_INCREMENT = 1;
ALTER TABLE invoices        AUTO_INCREMENT = 1;
ALTER TABLE call_offers     AUTO_INCREMENT = 1;
ALTER TABLE calls           AUTO_INCREMENT = 1;
ALTER TABLE subscriptions   AUTO_INCREMENT = 1;
ALTER TABLE vehicles        AUTO_INCREMENT = 1;
ALTER TABLE helpers         AUTO_INCREMENT = 1;
ALTER TABLE customers       AUTO_INCREMENT = 1;
ALTER TABLE admins          AUTO_INCREMENT = 1;

-- ---------------------------------------------------------------------
-- 2. Admin
-- ---------------------------------------------------------------------
INSERT INTO admins (admin_id, first_name, last_name, email, password_hash, must_change_password) VALUES
    (1, 'Anthony', 'Gordon', 'admin@roadly.test', '$2y$12$hsK/iw.6X2xPEjj2mwd5Ve31siGczZjw1C.OsntJvRztN26nnGpau', FALSE);

-- ---------------------------------------------------------------------
-- 3. Klanten
-- ---------------------------------------------------------------------
INSERT INTO customers (customer_id, first_name, last_name, email, phone, birth_date, password_hash,
                       street, house_number, postal_code, city, privacy_accepted_at) VALUES
    (1, 'Lamine', 'Yamal', 'klant@roadly.test', '+32478123456', '1999-07-13', '$2y$12$f0mENEc2ODHJr0cVHquuFOsgMrPPd9BQCBhfkByOyyy.lOYYSV1QS',
        'Veldstraat', '12', '9000', 'Gent', NOW() - INTERVAL 60 DAY),
    (2, 'Sofie', 'Peeters', 'sofie.peeters@example.com', '+32479234567', '1988-03-02',
        '$2y$12$DWVYf9yTo4PT5axSvQyige8H7pn0tudHs0NWdXTnlG2C9g//gB7vG',
        'Grotesteenweg', '45', '9052', 'Zwijnaarde', NOW() - INTERVAL 90 DAY),
    (3, 'Jonas', 'Maes', 'jonas.maes@example.com', '+32476345678', '1995-11-21',
        '$2y$12$SQ1vMa0LC9x8xCtQdiJeNuVnHi4PlvW54FwClgbIHEfb9p7GT6BBe',
        'Brusselsesteenweg', '210', '9050', 'Gentbrugge', NOW() - INTERVAL 10 DAY);

-- ---------------------------------------------------------------------
-- 4. Pechverhelpers (alle drie ingeklokt, zodat ze een voorstel kunnen krijgen)
-- ---------------------------------------------------------------------
INSERT INTO helpers (helper_id, employee_number, first_name, last_name, email, phone, password_hash,
                     must_change_password, region, shift_status, current_lat, current_lng, location_updated_at) VALUES
    (1, 'V-0101', 'Karim', 'Adeyemi', 'helper@roadly.test', '+32470111111', '$2y$12$cH1uZ2ZwBnUR9PAoiHAZ5.EV8oluVwlYoJFz3L7wYZzst/zse8Uhi',
        FALSE, '9000', 'beschikbaar', 51.050400, 3.722800, NOW()),
    (2, 'V-0142', 'Kevin', 'Claes', 'kevin.claes@example.com', '+32470142142',
        '$2y$12$iBwLL9YWgx1uRleLctcDeeuy1BWq8Nzft9hcALtLYpc7UoVW6Yrc.',
        FALSE, '9000', 'beschikbaar', 51.010200, 3.705100, NOW()),
    (3, 'V-0157', 'Ruben', 'Peeters', 'ruben.peeters@example.com', '+32470157157',
        '$2y$12$el/80WnmReS46hGubTZER.SZUhhzRGqUULP97CVzBc.Y/JxE2hsGm',
        FALSE, '9800', 'beschikbaar', 50.986900, 3.527000, NOW());

INSERT INTO helper_vehicle_types (helper_id, vehicle_type) VALUES
    (1, 'motorfiets'), (1, 'personenwagen'), (1, 'bestelwagen'),
    (2, 'personenwagen'), (2, 'bestelwagen'),
    (3, 'motorfiets'), (3, 'personenwagen'), (3, 'camper');

-- ---------------------------------------------------------------------
-- 5. Voertuigen en abonnementen (1 jaar, eindigt de dag voor de startdatum)
-- ---------------------------------------------------------------------
INSERT INTO vehicles (vehicle_id, customer_id, license_plate, vehicle_type, build_year) VALUES
    (1, 1, '1-YAM-019', 'personenwagen', 2021),
    (2, 1, '2-LMN-027', 'motorfiets',    2019),
    (3, 2, '1-ABC-234', 'personenwagen', 2017),
    (4, 3, '2-KLM-778', 'bestelwagen',   2020);

-- 200.00 = eerste voertuig, 170.00 = tweede voertuig van dezelfde klant
INSERT INTO subscriptions (subscription_id, vehicle_id, start_date, end_date, price, auto_renewal) VALUES
    (1, 1, CURDATE() - INTERVAL 60 DAY, CURDATE() - INTERVAL 60 DAY + INTERVAL 1 YEAR - INTERVAL 1 DAY, 200.00, TRUE),
    (2, 2, CURDATE() - INTERVAL 30 DAY, CURDATE() - INTERVAL 30 DAY + INTERVAL 1 YEAR - INTERVAL 1 DAY, 170.00, TRUE),
    (3, 3, CURDATE() - INTERVAL 90 DAY, CURDATE() - INTERVAL 90 DAY + INTERVAL 1 YEAR - INTERVAL 1 DAY, 200.00, TRUE),
    (4, 4, CURDATE() - INTERVAL 10 DAY, CURDATE() - INTERVAL 10 DAY + INTERVAL 1 YEAR - INTERVAL 1 DAY, 200.00, FALSE);

-- Betaald = paid_at ingevuld. Openstaand of te laat berekent een klasse.
INSERT INTO invoices (invoice_id, subscription_id, call_id, amount, invoice_date, payment_method, paid_at) VALUES
    (1, 1, NULL, 200.00, CURDATE() - INTERVAL 60 DAY, 'now',     NOW() - INTERVAL 60 DAY),
    (2, 2, NULL, 170.00, CURDATE() - INTERVAL 30 DAY, 'invoice', NULL),
    (3, 3, NULL, 200.00, CURDATE() - INTERVAL 90 DAY, 'now',     NOW() - INTERVAL 90 DAY),
    (4, 4, NULL, 200.00, CURDATE() - INTERVAL 10 DAY, 'invoice', NULL);

-- ---------------------------------------------------------------------
-- 6. Oproepen: één per status
--    Lopend (max. 1 per voertuig): wachten, toegewezen, onderweg, bezig
--    Afgesloten (voertuig 1-YAM-019): opgelost, garage, geannuleerd
-- ---------------------------------------------------------------------
INSERT INTO calls (call_id, subscription_id, helper_id, status, license_plate, breakdown_type, description,
                   contact_phone, latitude, longitude, street, postal_code, city, location_detail,
                   problem, garage, created_at, accepted_at, arrived_at, closed_at) VALUES
    -- Afgesloten oproepen van Lamine (telt: opgelost + garage = 2 van 3)
    (1, 1, 1, 'opgelost', '1-YAM-019', 'battery', 'Auto start niet meer na het weekend.',
        '+32478123456', 51.054300, 3.717400, 'Korenmarkt', '9000', 'Gent', NULL,
        'Batterij leeg, opgeladen met een booster.', NULL,
        NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 20 DAY + INTERVAL 2 MINUTE,
        NOW() - INTERVAL 20 DAY + INTERVAL 25 MINUTE, NOW() - INTERVAL 20 DAY + INTERVAL 50 MINUTE),
    (2, 1, 1, 'garage', '1-YAM-019', 'engine', 'Rook uit de motorkap.',
        '+32478123456', 51.030100, 3.690200, 'E40 richting Brussel', '9050', 'Gentbrugge', 'Kilometerpaal 52',
        'Lek in de koelvloeistof, moet naar de garage.', 'Garage Van Damme',
        NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 10 DAY + INTERVAL 1 MINUTE,
        NOW() - INTERVAL 10 DAY + INTERVAL 30 MINUTE, NOW() - INTERVAL 10 DAY + INTERVAL 70 MINUTE),
    -- Geannuleerd tijdens "wachten": gratis en telt niet mee
    (3, 1, NULL, 'geannuleerd', '1-YAM-019', 'tyre', NULL,
        '+32478123456', 51.060000, 3.730000, 'Dampoortstraat', '9000', 'Gent', NULL,
        NULL, NULL,
        NOW() - INTERVAL 5 DAY, NULL, NULL, NOW() - INTERVAL 5 DAY + INTERVAL 3 MINUTE),
    -- Lopend: Lamine, auto -> bezig bij Karim (de testpechverhelper)
    (4, 1, 1, 'bezig', '1-YAM-019', 'tyre', 'Lekke band rechtsachter.',
        '+32478123456', 51.043700, 3.725000, 'Kortrijksesteenweg', '9000', 'Gent', NULL,
        NULL, NULL,
        NOW() - INTERVAL 40 MINUTE, NOW() - INTERVAL 38 MINUTE, NOW() - INTERVAL 10 MINUTE, NULL),
    -- Lopend: Lamine, motorfiets -> toegewezen (voorstel aan Ruben, nog geen antwoord)
    (5, 2, NULL, 'toegewezen', '2-LMN-027', 'other', 'Ketting gesprongen.',
        '+32478123456', 51.000500, 3.600100, NULL, '9800', 'Deinze', 'Parking Brielpoort',
        NULL, NULL,
        NOW() - INTERVAL 1 MINUTE, NULL, NULL, NULL),
    -- Lopend: Sofie -> onderweg met Kevin
    (6, 3, 2, 'onderweg', '1-ABC-234', 'battery', NULL,
        '+32479234567', 51.017800, 3.711900, 'Technologiepark', '9052', 'Zwijnaarde', NULL,
        NULL, NULL,
        NOW() - INTERVAL 15 MINUTE, NOW() - INTERVAL 13 MINUTE, NULL, NULL),
    -- Lopend: Jonas -> wachten op hulp
    (7, 4, NULL, 'wachten', '2-KLM-778', 'engine', 'Motorlampje brandt, wagen valt stil.',
        '+32476345678', 51.039000, 3.757000, 'Brusselsesteenweg', '9050', 'Gentbrugge', NULL,
        NULL, NULL,
        NOW() - INTERVAL 2 MINUTE, NULL, NULL, NULL);

-- Voorstellen van 60 seconden (call_offers)
INSERT INTO call_offers (call_id, helper_id, offered_at, response, responded_at) VALUES
    -- Oproep 1: eerst geweigerd door Ruben, daarna aanvaard door Karim
    (1, 3, NOW() - INTERVAL 20 DAY,                     'geweigerd', NOW() - INTERVAL 20 DAY + INTERVAL 20 SECOND),
    (1, 1, NOW() - INTERVAL 20 DAY + INTERVAL 1 MINUTE, 'aanvaard',  NOW() - INTERVAL 20 DAY + INTERVAL 2 MINUTE),
    (2, 1, NOW() - INTERVAL 10 DAY,                     'aanvaard',  NOW() - INTERVAL 10 DAY + INTERVAL 1 MINUTE),
    (4, 1, NOW() - INTERVAL 39 MINUTE,                  'aanvaard',  NOW() - INTERVAL 38 MINUTE),
    (6, 2, NOW() - INTERVAL 14 MINUTE,                  'aanvaard',  NOW() - INTERVAL 13 MINUTE),
    -- Oproep 5: voorstel loopt nog (response NULL). Na 60 s is het in het echt verlopen.
    (5, 3, NOW() - INTERVAL 20 SECOND,                  NULL,        NULL);
