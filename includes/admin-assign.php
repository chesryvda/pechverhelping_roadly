<?php
// Toewijzen (AD2, A-04): de admin wijst een wachtende oproep zelf toe aan een pechverhelper.
// Gedeeld door admin/oproepen.php en admin/dashboard.php. Gebruik bovenaan de pagina, na csrf.php:
//   $assignPage = 'oproepen.php?status=wachten&pagina=1';   // de pagina zelf, met de filter: daar gaan het formulier,
//                                                           // "Annuleren" en de doorverwijzing na het toewijzen naartoe
//   include __DIR__ . '/../includes/admin-assign.php';
// Daarna zijn er: $assignCall (de oproep voor de dialoog, of null), $availableHelpers en $assignError.
// De dialoog opent met een link: $assignPage . '&toewijzen=' . <call_id>. De HTML staat in includes/admin-assign-dialog.php.
use Roadly\Models\Call;
use Roadly\Models\Assignment;

$assignError = '';
$callIdToAssign = '';
if (isset($_GET['toewijzen']) && ctype_digit($_GET['toewijzen'])) {
    $callIdToAssign = $_GET['toewijzen'];
}

// "Toewijzen" in de dialoog: de gekozen pechverhelper krijgt een voorstel, de oproep gaat op Toegewezen
if (!empty($_POST) && isset($_POST['action']) && $_POST['action'] === 'assign-call') {
    try {
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Je sessie is verlopen. Probeer het opnieuw.');
        }
        if (empty($_POST['call_id']) || empty($_POST['helper_id'])) {
            throw new Exception('Kies een pechverhelper.');
        }

        Assignment::assignManually($_POST['call_id'], $_POST['helper_id']);

        header('Location: ' . $assignPage);
        exit;
    } catch (PDOException $e) {
        $assignError = 'De oproep kon niet worden toegewezen. Probeer het later opnieuw.';
    } catch (Exception $e) {
        $assignError = $e->getMessage();
    }
    // Bij een fout blijft de dialoog open voor dezelfde oproep, met de melding
    $callIdToAssign = $_POST['call_id'];
}

// De oproep voor de dialoog: alleen een oproep die nog op hulp wacht
$assignCall = null;
$availableHelpers = [];
if ($callIdToAssign !== '') {
    foreach (Call::getActiveForAdmin() as $row) {
        if ($row['call_id'] == $callIdToAssign && $row['status'] === 'wachten') {
            $assignCall = [
                'callId' => $row['call_id'],
                'customer' => $row['customer_first_name'] . ' ' . $row['customer_last_name'],
                'licensePlate' => $row['license_plate'],
                'location' => $row['postal_code'] . ' ' . $row['city'],
            ];
        }
    }
}
if ($assignCall !== null) {
    foreach (Assignment::getCandidatesForCall($assignCall['callId']) as $candidate) {
        $availableHelpers[] = [
            'helperId' => $candidate['helper_id'],
            'name' => $candidate['name'],
            'distance' => Call::formatDistance($candidate['distance_km']),
        ];
    }
}
