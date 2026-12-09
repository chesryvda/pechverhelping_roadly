<?php
require_once __DIR__ . '/../Db.php';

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

    // Haalt één klant op, met dezelfde sleutels als de nepdata op de pagina
    public static function getById($customerId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM customers WHERE customer_id = :customer_id');
        $statement->bindValue(':customer_id', $customerId);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return false;
        }

        return [
            'firstName' => $row['first_name'],
            'lastName' => $row['last_name'],
            'email' => $row['email'],
            'phone' => $row['phone'],
            // In de database staat 1999-07-13, op de pagina 13/07/1999
            'birthDate' => date('d/m/Y', strtotime($row['birth_date'])),
            'street' => $row['street'],
            'houseNumber' => $row['house_number'],
            'postalCode' => $row['postal_code'],
            'city' => $row['city'],
            'country' => $row['country'],
        ];
    }

    public function setId($id)
    {
        $this->id = $id;
        return $this;
    }

    public function setFirstName($firstName)
    {
        $firstName = trim($firstName);
        if (empty($firstName)) {
            throw new Exception('Vul je voornaam in.');
        }
        $this->firstName = $firstName;
        return $this;
    }

    public function setLastName($lastName)
    {
        $lastName = trim($lastName);
        if (empty($lastName)) {
            throw new Exception('Vul je familienaam in.');
        }
        $this->lastName = $lastName;
        return $this;
    }

    // Roep eerst setId() op: het e-mailadres mag wel bij deze klant zelf horen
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
        $statement->bindValue(':customer_id', $this->id);
        $statement->execute();
        if ($statement->fetch()) {
            throw new Exception('Dit e-mailadres hoort al bij een ander account.');
        }

        $this->email = $email;
        return $this;
    }

    // "0478 12 34 56" wordt "+32478123456", zoals in de database
    public function setPhone($phone)
    {
        $phone = str_replace([' ', '.', '/', '-'], '', $phone);
        if (empty($phone)) {
            throw new Exception('Vul je telefoonnummer in.');
        }
        if (substr($phone, 0, 1) === '0') {
            $phone = '+32' . substr($phone, 1);
        }
        if (!preg_match('/^\+[0-9]{8,14}$/', $phone)) {
            throw new Exception('Vul een geldig telefoonnummer in, zoals 0478 12 34 56.');
        }
        $this->phone = $phone;
        return $this;
    }

    // Krijgt dd/mm/jjjj van het formulier en bewaart jjjj-mm-dd voor de database
    public function setBirthDate($birthDate)
    {
        $birthDate = trim($birthDate);
        if (empty($birthDate)) {
            throw new Exception('Vul je geboortedatum in.');
        }

        $parts = explode('/', $birthDate);
        if (count($parts) !== 3 || !checkdate((int)$parts[1], (int)$parts[0], (int)$parts[2])) {
            throw new Exception('Vul je geboortedatum in als dd/mm/jjjj, bijvoorbeeld 13/07/1999.');
        }
        $databaseDate = $parts[2] . '-' . $parts[1] . '-' . $parts[0];

        // Wie na deze datum geboren is, is nog geen 18
        $latestAllowedDate = date('Y-m-d', strtotime('-18 years'));
        if ($databaseDate > $latestAllowedDate) {
            throw new Exception('Je moet minstens 18 jaar zijn voor een Roadly-account.');
        }

        $this->birthDate = $databaseDate;
        return $this;
    }

    public function setStreet($street)
    {
        $street = trim($street);
        if (empty($street)) {
            throw new Exception('Vul je straat in.');
        }
        $this->street = $street;
        return $this;
    }

    public function setHouseNumber($houseNumber)
    {
        $houseNumber = trim($houseNumber);
        if (empty($houseNumber)) {
            throw new Exception('Vul je huisnummer in.');
        }
        $this->houseNumber = $houseNumber;
        return $this;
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

    public function setCity($city)
    {
        $city = trim($city);
        if (empty($city)) {
            throw new Exception('Vul je gemeente in.');
        }
        $this->city = $city;
        return $this;
    }

    public function setCountry($country)
    {
        $country = trim($country);
        if (empty($country)) {
            throw new Exception('Vul je land in.');
        }
        $this->country = $country;
        return $this;
    }

    public function update()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('UPDATE customers SET first_name = :first_name, last_name = :last_name, email = :email, phone = :phone, birth_date = :birth_date, street = :street, house_number = :house_number, postal_code = :postal_code, city = :city, country = :country WHERE customer_id = :customer_id');
        $statement->bindValue(':first_name', $this->firstName);
        $statement->bindValue(':last_name', $this->lastName);
        $statement->bindValue(':email', $this->email);
        $statement->bindValue(':phone', $this->phone);
        $statement->bindValue(':birth_date', $this->birthDate);
        $statement->bindValue(':street', $this->street);
        $statement->bindValue(':house_number', $this->houseNumber);
        $statement->bindValue(':postal_code', $this->postalCode);
        $statement->bindValue(':city', $this->city);
        $statement->bindValue(':country', $this->country);
        $statement->bindValue(':customer_id', $this->id);
        return $statement->execute();
    }
}
