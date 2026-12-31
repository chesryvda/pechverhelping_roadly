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
}
