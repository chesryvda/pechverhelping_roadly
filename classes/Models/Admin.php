<?php
namespace Roadly\Models;

use Roadly\Db;
use PDO;
use Exception;

class Admin
{
    private $id;
    private $firstName;
    private $lastName;
    private $email;
    private $passwordHash;

    // Haalt één admin op als rij uit de database (sleutels = kolomnamen), of false
    public static function getById($adminId)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM admins WHERE admin_id = :admin_id');
        $statement->bindValue(':admin_id', $adminId);
        $statement->execute();
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Haalt de admin met dit e-mailadres op (voor het aanmelden), of false
    public static function getByEmail($email)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM admins WHERE email = :email');
        $statement->bindValue(':email', $email);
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
            throw new Exception('Vul de voornaam in.');
        }
        if (mb_strlen($firstName) > 100) {
            throw new Exception('De voornaam mag maximaal 100 tekens hebben.');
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
            throw new Exception('Vul de familienaam in.');
        }
        if (mb_strlen($lastName) > 100) {
            throw new Exception('De familienaam mag maximaal 100 tekens hebben.');
        }
        $this->lastName = $lastName;
        return $this;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function setEmail($email)
    {
        $email = trim($email);
        if (empty($email)) {
            throw new Exception('Vul het e-mailadres in.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Vul een geldig e-mailadres in, zoals naam@voorbeeld.be.');
        }
        if (Admin::getByEmail($email)) {
            throw new Exception('Dit e-mailadres is al in gebruik. Kies een ander e-mailadres.');
        }
        if (mb_strlen($email) > 255) {
            throw new Exception('Het e-mailadres mag maximaal 255 tekens hebben.');
        }
        $this->email = $email;
        return $this;
    }

    // Een wachtwoord heeft geen getter: de setter bewaart meteen de hash (bcrypt, cost 12)
    public function setPassword($password)
    {
        if (strlen($password) < 8) {
            throw new Exception('Kies een wachtwoord van minstens 8 tekens.');
        }
        $options = [
            'cost' => 12,
        ];
        if (strlen($password) > 72) {
            throw new Exception('Kies een wachtwoord van maximaal 72 tekens.');
        }
        $this->passwordHash = password_hash($password, PASSWORD_DEFAULT, $options);
        return $this;
    }

    // true als er een admin met dit e-mailadres is en het wachtwoord klopt (zoals in de les).
    // Zegt bewust niet wat er fout is: zo kan niemand uitzoeken welke e-mailadressen bestaan.
    public static function canLogin($email, $password)
    {
        $admin = Admin::getByEmail($email);
        if (!$admin) {
            return false;
        }
        return password_verify($password, $admin['password_hash']);
    }

    // Slaat het nieuwe wachtwoord op en zet must_change_password op 0 (extra admin met een tijdelijk wachtwoord).
    // Roep eerst setId() en setPassword() op.
    public function updatePassword()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('UPDATE admins SET password_hash = :password_hash, must_change_password = 0 WHERE admin_id = :admin_id');
        $statement->bindValue(':password_hash', $this->passwordHash);
        $statement->bindValue(':admin_id', $this->getId());
        return $statement->execute();
    }

    // Slaat een nieuwe (extra) admin op met een tijdelijk wachtwoord dat hij bij de eerste aanmelding moet wijzigen (A-16, ALG3).
    // Roep eerst setFirstName(), setLastName(), setEmail() en setPassword() op.
    public function save()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('INSERT INTO admins (first_name, last_name, email, password_hash, must_change_password) VALUES (:first_name, :last_name, :email, :password_hash, 1)');
        $statement->bindValue(':first_name', $this->getFirstName());
        $statement->bindValue(':last_name', $this->getLastName());
        $statement->bindValue(':email', $this->getEmail());
        $statement->bindValue(':password_hash', $this->passwordHash);
        return $statement->execute();
    }

    // Een willekeurig tijdelijk wachtwoord van 12 tekens voor een nieuw account (pechverhelper of admin).
    // Zonder tekens die op elkaar lijken (0/O, 1/l/I), zodat de admin het makkelijk kan doorgeven.
    public static function makeTemporaryPassword()
    {
        $characters = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $password = '';
        for ($i = 0; $i < 12; $i++) {
            $password .= $characters[random_int(0, strlen($characters) - 1)];
        }
        return $password;
    }
}
