<?php
namespace Roadly\Models;

use Roadly\Db;
use PDO;
use Exception;

// Wachtwoord vergeten zonder e-mail (ALG4): een link met een geheim token dat 1 uur werkt en maar één keer.
// De database bewaart alleen de hash van het token (hash('sha256')), zoals een wachtwoord nooit leesbaar opgeslagen wordt.
// Een link hoort bij één klant óf één pechverhelper. MySQL 5.7 controleert dat niet (CHECK), dus save() doet het.
class PasswordReset
{
    private $id;
    private $customerId;
    private $helperId;
    private $token;

    // Haalt de link op die bij dit token hoort, als ze nog niet gebruikt is en jonger is dan 1 uur. Anders false.
    public static function getValidByToken($token)
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('SELECT * FROM password_resets WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > NOW()');
        $statement->bindValue(':token_hash', hash('sha256', $token));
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

    public function getCustomerId()
    {
        return $this->customerId;
    }

    public function setCustomerId($customerId)
    {
        $this->customerId = $customerId;
        return $this;
    }

    public function getHelperId()
    {
        return $this->helperId;
    }

    public function setHelperId($helperId)
    {
        $this->helperId = $helperId;
        return $this;
    }

    // Het leesbare token bestaat alleen in dit object, voor de link op het scherm. Pas bekend na save().
    public function getToken()
    {
        return $this->token;
    }

    // Maakt een nieuw token en slaat de link op. De oude, nog niet gebruikte links van hetzelfde account werken daarna niet meer.
    // Roep eerst setCustomerId() of setHelperId() op (niet allebei).
    public function save()
    {
        if (empty($this->customerId) === empty($this->helperId)) {
            throw new Exception('Een link hoort bij één klant of bij één pechverhelper.');
        }

        $conn = Db::getConnection();

        if (!empty($this->customerId)) {
            $statement = $conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE customer_id = :customer_id AND used_at IS NULL');
            $statement->bindValue(':customer_id', $this->customerId);
        } else {
            $statement = $conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE helper_id = :helper_id AND used_at IS NULL');
            $statement->bindValue(':helper_id', $this->helperId);
        }
        $statement->execute();

        // 64 willekeurige tekens, zoals het CSRF-token in includes/csrf.php
        $this->token = bin2hex(random_bytes(32));

        $statement = $conn->prepare('INSERT INTO password_resets (customer_id, helper_id, token_hash, expires_at) VALUES (:customer_id, :helper_id, :token_hash, NOW() + INTERVAL 1 HOUR)');
        $statement->bindValue(':customer_id', $this->customerId);
        $statement->bindValue(':helper_id', $this->helperId);
        $statement->bindValue(':token_hash', hash('sha256', $this->token));
        return $statement->execute();
    }

    // Na het opslaan van het nieuwe wachtwoord werkt de link niet meer. Roep eerst setId() op.
    public function markUsed()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE reset_id = :reset_id');
        $statement->bindValue(':reset_id', $this->id);
        return $statement->execute();
    }
}
