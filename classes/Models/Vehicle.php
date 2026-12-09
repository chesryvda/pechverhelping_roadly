<?php
// Eén voertuig van één klant: laden, controleren en wijzigen (K-08).

require_once __DIR__ . '/../Db.php';

class Vehicle
{
    private $vehicleId = null;
    private $customerId;
    private $licensePlate = '';
    private $vehicleType = '';
    private $buildYear = '';

    // Lopend abonnement van dit voertuig (null = geen lopend abonnement)
    private $subscriptionId = null;
    private $subscriptionEndDate = null;
    private $vehicleChangedAt = null;

    public function __construct($customerId)
    {
        $this->customerId = (int) $customerId;
    }

    public function getVehicleId()
    {
        return $this->vehicleId;
    }

    public function getCustomerId()
    {
        return $this->customerId;
    }

    public function getLicensePlate()
    {
        return $this->licensePlate;
    }

    public function setLicensePlate($licensePlate)
    {
        if (!is_string($licensePlate)) {
            $licensePlate = '';
        }

        $licensePlate = strtoupper(trim($licensePlate));
        $licensePlate = str_replace(' ', '', $licensePlate);

        // 1ABC234 wordt 1-ABC-234
        if (preg_match('/^[0-9][A-Z]{3}[0-9]{3}$/', $licensePlate)) {
            $licensePlate = substr($licensePlate, 0, 1) . '-' . substr($licensePlate, 1, 3) . '-' . substr($licensePlate, 4, 3);
        }

        $this->licensePlate = $licensePlate;
    }

    public function getVehicleType()
    {
        return $this->vehicleType;
    }

    public function setVehicleType($vehicleType)
    {
        if (!is_string($vehicleType)) {
            $vehicleType = '';
        }

        $this->vehicleType = trim($vehicleType);
    }

    public function getBuildYear()
    {
        return $this->buildYear;
    }

    public function setBuildYear($buildYear)
    {
        if (!is_string($buildYear)) {
            $buildYear = '';
        }

        $this->buildYear = trim($buildYear);
    }

    public function getVehicleTypes()
    {
        return [
            'personenwagen' => 'Personenwagen',
            'bestelwagen' => 'Bestelwagen tot 3,5 ton',
            'motorfiets' => 'Motorfiets',
            'camper' => 'Camper tot 3,5 ton',
        ];
    }

    public function loadForCustomer($vehicleId)
    {
        $conn = Db::getConnection();

        if ($vehicleId === null || $vehicleId === '') {
            $statement = $conn->prepare(
                'SELECT vehicle_id, license_plate, vehicle_type, build_year
                 FROM vehicles
                 WHERE customer_id = :customer_id
                 ORDER BY vehicle_id
                 LIMIT 1'
            );
            $statement->bindValue(':customer_id', $this->customerId, PDO::PARAM_INT);
        } else {
            $vehicleId = filter_var($vehicleId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($vehicleId === false) {
                return false;
            }

            $statement = $conn->prepare(
                'SELECT vehicle_id, license_plate, vehicle_type, build_year
                 FROM vehicles
                 WHERE vehicle_id = :vehicle_id AND customer_id = :customer_id'
            );
            $statement->bindValue(':vehicle_id', $vehicleId, PDO::PARAM_INT);
            $statement->bindValue(':customer_id', $this->customerId, PDO::PARAM_INT);
        }

        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return false;
        }

        $this->vehicleId = (int) $row['vehicle_id'];
        $this->licensePlate = (string) $row['license_plate'];
        $this->vehicleType = (string) $row['vehicle_type'];
        $this->buildYear = (string) $row['build_year'];

        $this->loadCurrentSubscription();

        return true;
    }

    public function getFormValues()
    {
        return [
            'licensePlate' => $this->licensePlate,
            'vehicleType' => $this->vehicleType,
            'buildYear' => $this->buildYear,
        ];
    }

    public function hasActiveCall()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare(
            "SELECT COUNT(*)
             FROM calls
             INNER JOIN subscriptions ON calls.subscription_id = subscriptions.subscription_id
             WHERE subscriptions.vehicle_id = :vehicle_id
               AND calls.status IN ('wachten', 'toegewezen', 'onderweg', 'bezig')"
        );
        $statement->bindValue(':vehicle_id', $this->vehicleId, PDO::PARAM_INT);
        $statement->execute();

        $activeCalls = (int) $statement->fetchColumn();

        if ($activeCalls > 0) {
            return true;
        }

        return false;
    }

    public function getBlockReason()
    {
        if ($this->subscriptionId === null) {
            return 'Je hebt geen lopend abonnement voor dit voertuig. Verleng eerst je abonnement.';
        }

        if ($this->vehicleChangedAt !== null) {
            $changedOn = date('d/m/Y', strtotime($this->vehicleChangedAt));
            return 'Je wijzigde je voertuig al op ' . $changedOn . '. Opnieuw mogelijk vanaf ' . $this->getNextChangeDate() . '.';
        }

        if ($this->hasActiveCall()) {
            return 'Kan niet zolang je oproep loopt. Daarna nog 1 keer mogelijk in deze periode.';
        }

        return '';
    }

    public function getNextChangeDate()
    {
        if ($this->subscriptionEndDate === null) {
            return '';
        }

        // De volgende periode start de dag na de einddatum
        return date('d/m/Y', strtotime($this->subscriptionEndDate . ' +1 day'));
    }

    public function validate()
    {
        $errors = [];

        if ($this->licensePlate === '') {
            $errors['licensePlate'] = 'Vul je nummerplaat in.';
        } elseif (!preg_match('/^[1-9]-[A-Z]{3}-[0-9]{3}$/', $this->licensePlate)) {
            $errors['licensePlate'] = 'Gebruik de vorm 1-ABC-234.';
        } elseif ($this->isLicensePlateTaken()) {
            $errors['licensePlate'] = 'Deze nummerplaat hoort al bij een ander abonnement.';
        }

        $vehicleTypes = $this->getVehicleTypes();
        if (!array_key_exists($this->vehicleType, $vehicleTypes)) {
            $errors['vehicleType'] = 'Kies een type voertuig.';
        }

        $highestBuildYear = (int) date('Y') + 1;
        if ($this->buildYear === '') {
            $errors['buildYear'] = 'Vul het bouwjaar in.';
        } elseif (!preg_match('/^[0-9]{4}$/', $this->buildYear)) {
            $errors['buildYear'] = 'Vul een geldig bouwjaar in, bijvoorbeeld 2021.';
        } elseif ((int) $this->buildYear < 1901 || (int) $this->buildYear > $highestBuildYear) {
            $errors['buildYear'] = 'Vul een geldig bouwjaar in, bijvoorbeeld 2021.';
        }

        return $errors;
    }

    public function save()
    {
        if ($this->vehicleId === null || $this->subscriptionId === null) {
            return false;
        }

        $conn = Db::getConnection();

        try {
            $conn->beginTransaction();

            $statement = $conn->prepare(
                'UPDATE vehicles
                 SET license_plate = :license_plate, vehicle_type = :vehicle_type, build_year = :build_year
                 WHERE vehicle_id = :vehicle_id AND customer_id = :customer_id'
            );
            $statement->bindValue(':license_plate', $this->licensePlate);
            $statement->bindValue(':vehicle_type', $this->vehicleType);
            $statement->bindValue(':build_year', (int) $this->buildYear, PDO::PARAM_INT);
            $statement->bindValue(':vehicle_id', $this->vehicleId, PDO::PARAM_INT);
            $statement->bindValue(':customer_id', $this->customerId, PDO::PARAM_INT);
            $statement->execute();

            // vehicle_changed_at IS NULL: wie 2x tegelijk verstuurt, kan maar 1x wijzigen
            $statement = $conn->prepare(
                'UPDATE subscriptions
                 SET vehicle_changed_at = CURDATE()
                 WHERE subscription_id = :subscription_id AND vehicle_id = :vehicle_id AND vehicle_changed_at IS NULL'
            );
            $statement->bindValue(':subscription_id', $this->subscriptionId, PDO::PARAM_INT);
            $statement->bindValue(':vehicle_id', $this->vehicleId, PDO::PARAM_INT);
            $statement->execute();

            if ($statement->rowCount() !== 1) {
                $conn->rollBack();
                return false;
            }

            $conn->commit();
            $this->vehicleChangedAt = date('Y-m-d');
            return true;
        } catch (PDOException $exception) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            // Alleen in het serverlog, nooit op het scherm
            error_log('Vehicle::save: ' . $exception->getMessage());
            return false;
        }
    }

    private function isLicensePlateTaken()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare(
            'SELECT COUNT(*)
             FROM vehicles
             WHERE license_plate = :license_plate AND vehicle_id <> :vehicle_id'
        );
        $statement->bindValue(':license_plate', $this->licensePlate);
        $statement->bindValue(':vehicle_id', $this->vehicleId, PDO::PARAM_INT);
        $statement->execute();

        $count = (int) $statement->fetchColumn();

        if ($count > 0) {
            return true;
        }

        return false;
    }

    private function loadCurrentSubscription()
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare(
            'SELECT subscription_id, end_date, vehicle_changed_at
             FROM subscriptions
             WHERE vehicle_id = :vehicle_id AND start_date <= CURDATE() AND end_date >= CURDATE()
             ORDER BY start_date DESC
             LIMIT 1'
        );
        $statement->bindValue(':vehicle_id', $this->vehicleId, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            $this->subscriptionId = null;
            $this->subscriptionEndDate = null;
            $this->vehicleChangedAt = null;
            return;
        }

        $this->subscriptionId = (int) $row['subscription_id'];
        $this->subscriptionEndDate = $row['end_date'];
        $this->vehicleChangedAt = $row['vehicle_changed_at'];
    }
}
