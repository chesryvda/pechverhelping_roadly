<?php
namespace Roadly\Models;

use Roadly\Db;
use PDO;
use Exception;

class Customer
{
    private $id;
    private $firstName;
    private $lastName;
    private $email;
    private $phone;
    private $birthDate;
    private $street;
    private $houseNumber;
    private $postalCode;
    private $city;
    private $country;
    private $passwordHash;
    private $privacyAcceptedAt;

    // Haalt één klant op als rij uit de database (sleutels = kolomnamen), of false
    public static function getById($customerId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM customers WHERE customer_id = :customer_id');
        $statement->bindValue(':customer_id', $customerId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function getId()
    {
        return $this->id;
    }

    public function setId($id)
    {
        $this->id = $id;
        return $this;
    }

    public function getFirstName()
    {
        return $this->firstName;
    }

    public function setFirstName($firstName)
    {
        $firstName = trim($firstName);
        if (empty($firstName)) {
            throw new Exception('Vul je voornaam in.');
        }
        if (mb_strlen($firstName) > 100) {
            throw new Exception('Je voornaam mag maximaal 100 tekens hebben.');
        }
        $this->firstName = $firstName;
        return $this;
    }

    public function getLastName()
    {
        return $this->lastName;
    }

    public function setLastName($lastName)
    {
        $lastName = trim($lastName);
        if (empty($lastName)) {
            throw new Exception('Vul je familienaam in.');
        }
        if (mb_strlen($lastName) > 100) {
            throw new Exception('Je familienaam mag maximaal 100 tekens hebben.');
        }
        $this->lastName = $lastName;
        return $this;
    }

    public function getEmail()
    {
        return $this->email;
    }

    // Bestaande klant: roep eerst setId() op, want het e-mailadres mag wel bij hemzelf horen.
    // Nieuwe klant: er is nog geen id, dus (int) maakt er 0 van. Die id bestaat nooit, dus elk account telt mee.
    public function setEmail($email)
    {
        $email = trim($email);
        if (empty($email)) {
            throw new Exception('Vul je e-mailadres in.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Vul een geldig e-mailadres in, zoals naam@voorbeeld.be.');
        }

        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT customer_id FROM customers WHERE email = :email AND customer_id != :customer_id');
        $statement->bindValue(':email', $email);
        $statement->bindValue(':customer_id', (int)$this->getId());
        $statement->execute();
        if ($statement->fetch()) {
            throw new Exception('Dit e-mailadres hoort al bij een ander account.');
        }

        if (mb_strlen($email) > 255) {
            throw new Exception('Je e-mailadres mag maximaal 255 tekens hebben.');
        }
        $this->email = $email;
        return $this;
    }

    public function getPhone()
    {
        return $this->phone;
    }

    // "0478 12 34 56" wordt "+32478123456", zoals in de database
    public function setPhone($phone)
    {
        $phone = str_replace([' ', '.', '/', '-'], '', $phone);
        if (empty($phone)) {
            throw new Exception('Vul je telefoonnummer in.');
        }
        // "0032478..." wordt "+32478...", en "0478..." wordt "+32478..."
        if (substr($phone, 0, 2) === '00') {
            $phone = '+' . substr($phone, 2);
        } elseif (substr($phone, 0, 1) === '0') {
            $phone = '+32' . substr($phone, 1);
        }
        if (!preg_match('/^\+[0-9]{8,14}$/', $phone)) {
            throw new Exception('Vul een geldig telefoonnummer in, zoals 0478 12 34 56.');
        }
        $this->phone = $phone;
        return $this;
    }

    public function getBirthDate()
    {
        return $this->birthDate;
    }

    // Krijgt dd/mm/jjjj van het formulier en bewaart jjjj-mm-dd voor de database
    public function setBirthDate($birthDate)
    {
        $birthDate = trim($birthDate);
        if (empty($birthDate)) {
            throw new Exception('Vul je geboortedatum in.');
        }

        // "13-07-1999", "13.07.1999" en "13 07 1999" worden "13/07/1999"
        $birthDate = str_replace(['-', '.', ' '], '/', $birthDate);
        // "13071999" wordt "13/07/1999": het cijferklavier op een gsm heeft vaak geen schuine streep
        if (preg_match('/^[0-9]{8}$/', $birthDate)) {
            $birthDate = substr($birthDate, 0, 2) . '/' . substr($birthDate, 2, 2) . '/' . substr($birthDate, 4, 4);
        }

        if (!preg_match('/^[0-9]{1,2}\/[0-9]{1,2}\/[0-9]{4}$/', $birthDate)) {
            throw new Exception('Vul je geboortedatum in als dd/mm/jjjj, bijvoorbeeld 13/07/1999.');
        }

        $parts = explode('/', $birthDate);
        if ($parts[2] < 1900 || !checkdate((int)$parts[1], (int)$parts[0], (int)$parts[2])) {
            throw new Exception('Deze geboortedatum bestaat niet. Gebruik dd/mm/jjjj, bijvoorbeeld 13/07/1999.');
        }

        // date() zet de nullen erbij: "5/9/2008" wordt "2008-09-05". Anders klopt de vergelijking hieronder niet.
        $databaseDate = date('Y-m-d', strtotime($parts[2] . '-' . $parts[1] . '-' . $parts[0]));

        // Wie na deze datum geboren is, is nog geen 18
        $latestAllowedDate = date('Y-m-d', strtotime('-18 years'));
        if ($databaseDate > $latestAllowedDate) {
            throw new Exception('Je moet minstens 18 jaar zijn voor een Roadly-account.');
        }

        $this->birthDate = $databaseDate;
        return $this;
    }

    public function getStreet()
    {
        return $this->street;
    }

    public function setStreet($street)
    {
        $street = trim($street);
        if (empty($street)) {
            throw new Exception('Vul je straat in.');
        }
        if (mb_strlen($street) > 150) {
            throw new Exception('Je straat mag maximaal 150 tekens hebben.');
        }
        $this->street = $street;
        return $this;
    }

    public function getHouseNumber()
    {
        return $this->houseNumber;
    }

    public function setHouseNumber($houseNumber)
    {
        $houseNumber = trim($houseNumber);
        if (empty($houseNumber)) {
            throw new Exception('Vul je huisnummer in.');
        }
        if (mb_strlen($houseNumber) > 20) {
            throw new Exception('Je huisnummer mag maximaal 20 tekens hebben.');
        }
        $this->houseNumber = $houseNumber;
        return $this;
    }

    public function getPostalCode()
    {
        return $this->postalCode;
    }

    // Zelfde regel als het pattern-attribuut in het formulier
    public function setPostalCode($postalCode)
    {
        $postalCode = trim($postalCode);
        if (!preg_match('/^[1-9][0-9]{3}$/', $postalCode)) {
            throw new Exception('Vul een postcode van 4 cijfers in, bijvoorbeeld 9052.');
        }
        $this->postalCode = $postalCode;
        return $this;
    }

    public function getCity()
    {
        return $this->city;
    }

    public function setCity($city)
    {
        $city = trim($city);
        if (empty($city)) {
            throw new Exception('Vul je gemeente in.');
        }
        if (mb_strlen($city) > 100) {
            throw new Exception('Je gemeente mag maximaal 100 tekens hebben.');
        }
        $this->city = $city;
        return $this;
    }

    public function getCountry()
    {
        return $this->country;
    }

    public function setCountry($country)
    {
        $country = trim($country);
        if (empty($country)) {
            throw new Exception('Vul je land in.');
        }
        if (mb_strlen($country) > 100) {
            throw new Exception('Je land mag maximaal 100 tekens hebben.');
        }
        $this->country = $country;
        return $this;
    }

    // Bewaart alleen de hash. Er is geen getter: het wachtwoord mag nergens getoond worden.
    public function setPassword($password)
    {
        if (strlen($password) < 8) {
            throw new Exception('Kies een wachtwoord van minstens 8 tekens.');
        }
        if (strlen($password) > 72) {
            throw new Exception('Kies een wachtwoord van maximaal 72 tekens.');
        }
        $this->passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        return $this;
    }

    public function getPrivacyAcceptedAt()
    {
        return $this->privacyAcceptedAt;
    }

    // Datum en uur waarop de klant akkoord ging, zoals in de database: 2026-12-27 14:30:00
    public function setPrivacyAcceptedAt($privacyAcceptedAt)
    {
        if (empty($privacyAcceptedAt)) {
            throw new Exception('Ga akkoord met de privacyvoorwaarden om je account aan te maken.');
        }
        $this->privacyAcceptedAt = $privacyAcceptedAt;
        return $this;
    }

    // Slaat een nieuwe klant op. Daarna geeft getId() zijn nieuwe id.
    public function save()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('INSERT INTO customers (first_name, last_name, email, phone, birth_date, password_hash, street, house_number, postal_code, city, country, privacy_accepted_at) VALUES (:first_name, :last_name, :email, :phone, :birth_date, :password_hash, :street, :house_number, :postal_code, :city, :country, :privacy_accepted_at)');
        $statement->bindValue(':first_name', $this->getFirstName());
        $statement->bindValue(':last_name', $this->getLastName());
        $statement->bindValue(':email', $this->getEmail());
        $statement->bindValue(':phone', $this->getPhone());
        $statement->bindValue(':birth_date', $this->getBirthDate());
        $statement->bindValue(':password_hash', $this->passwordHash);
        $statement->bindValue(':street', $this->getStreet());
        $statement->bindValue(':house_number', $this->getHouseNumber());
        $statement->bindValue(':postal_code', $this->getPostalCode());
        $statement->bindValue(':city', $this->getCity());
        $statement->bindValue(':country', $this->getCountry());
        $statement->bindValue(':privacy_accepted_at', $this->getPrivacyAcceptedAt());
        $result = $statement->execute();

        // lastInsertId() geeft de id die de database net gemaakt heeft
        $this->setId($conn->lastInsertId());
        return $result;
    }

    public function update()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('UPDATE customers SET first_name = :first_name, last_name = :last_name, email = :email, phone = :phone, birth_date = :birth_date, street = :street, house_number = :house_number, postal_code = :postal_code, city = :city, country = :country WHERE customer_id = :customer_id');
        $statement->bindValue(':first_name', $this->getFirstName());
        $statement->bindValue(':last_name', $this->getLastName());
        $statement->bindValue(':email', $this->getEmail());
        $statement->bindValue(':phone', $this->getPhone());
        $statement->bindValue(':birth_date', $this->getBirthDate());
        $statement->bindValue(':street', $this->getStreet());
        $statement->bindValue(':house_number', $this->getHouseNumber());
        $statement->bindValue(':postal_code', $this->getPostalCode());
        $statement->bindValue(':city', $this->getCity());
        $statement->bindValue(':country', $this->getCountry());
        $statement->bindValue(':customer_id', $this->getId());
        return $statement->execute();
    }

    // Haalt de klant met dit e-mailadres op (voor het aanmelden), of false.
    // Toegevoegd door Algemeen (ALG2, #66).
    public static function getByEmail($email)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM customers WHERE email = :email');
        $statement->bindValue(':email', $email);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // true als er een klant met dit e-mailadres is en het wachtwoord klopt (zoals in de les).
    // Zegt bewust niet wat er fout is: zo kan niemand uitzoeken welke e-mailadressen bestaan.
    // Toegevoegd door Algemeen (ALG2, #66).
    public static function canLogin($email, $password)
    {
        $customer = Customer::getByEmail($email);
        if (!$customer) {
            return false;
        }
        return password_verify($password, $customer['password_hash']);
    }

    // Slaat een nieuw wachtwoord op (wachtwoord vergeten, wachtwoord wijzigen). Roep eerst setId() en setPassword() op.
    // Toegevoegd door Algemeen (ALG4, #81).
    public function updatePassword()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('UPDATE customers SET password_hash = :password_hash WHERE customer_id = :customer_id');
        $statement->bindValue(':password_hash', $this->passwordHash);
        $statement->bindValue(':customer_id', $this->getId());
        return $statement->execute();
    }
}
