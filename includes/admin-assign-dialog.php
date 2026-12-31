<?php
// Gedeelde dialoog "Oproep toewijzen" (AD2) voor admin/oproepen.php en admin/dashboard.php.
// De gegevens komen uit includes/admin-assign.php. Gebruik onderaan de pagina, na </main>:
//   if ($assignCall !== null) include __DIR__ . '/../includes/admin-assign-dialog.php';
// $assignCall: callId, customer, licensePlate, location. $availableHelpers: helperId, name, distance (leeg = niemand).
// Zonder JavaScript: PHP zet de dialoog open, "Annuleren" gaat terug naar de pagina.
?>
    <dialog class="dialog" open aria-labelledby="assign-title" aria-describedby="assign-text">
        <div class="dialog__panel">
            <h2 id="assign-title">Oproep toewijzen</h2>

            <?php if ($assignError !== ''): ?>
                <div class="alert alert--error" role="alert">
                    <img class="alert__icon" src="../assets/icons/alert-error.svg" alt="" width="20" height="20">
                    <p class="alert__text"><?php echo htmlspecialchars($assignError, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($availableHelpers)): ?>
                <p id="assign-text"><?php echo htmlspecialchars($assignCall['customer'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($assignCall['licensePlate'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($assignCall['location'], ENT_QUOTES, 'UTF-8'); ?>. De pechverhelper krijgt de oproep als voorstel en heeft 60 seconden om te antwoorden.</p>

                <!-- De keuzelijst hoort bij het formulier hieronder via form="assign-form" -->
                <div class="input">
                    <label class="input__label" for="helper-id">Pechverhelper</label>
                    <div class="input__box input__box--select">
                        <select class="input__control input__control--select" id="helper-id" name="helper_id" form="assign-form" required>
                            <option value="">Kies een pechverhelper</option>
                            <?php foreach ($availableHelpers as $helper): ?>
                                <option value="<?php echo htmlspecialchars($helper['helperId'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($helper['name'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($helper['distance'], ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="dialog__actions">
                    <!-- De pechverhelper krijgt een voorstel van 60 seconden, de oproep gaat op Toegewezen (Assignment::assignManually) -->
                    <form id="assign-form" action="<?php echo htmlspecialchars($assignPage, ENT_QUOTES, 'UTF-8'); ?>" method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="call_id" value="<?php echo htmlspecialchars($assignCall['callId'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button class="button button--primary dialog__button" type="submit" name="action" value="assign-call">Toewijzen</button>
                    </form>
                    <a class="button button--secondary dialog__button" href="<?php echo htmlspecialchars($assignPage, ENT_QUOTES, 'UTF-8'); ?>">Annuleren</a>
                </div>
            <?php else: ?>
                <p id="assign-text">Er is nu geen pechverhelper beschikbaar voor <?php echo htmlspecialchars($assignCall['customer'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($assignCall['licensePlate'], ENT_QUOTES, 'UTF-8'); ?>. De oproep blijft op Wachten op hulp. Probeer het straks opnieuw.</p>

                <div class="dialog__actions">
                    <a class="button button--secondary dialog__button" href="<?php echo htmlspecialchars($assignPage, ENT_QUOTES, 'UTF-8'); ?>" autofocus>Sluiten</a>
                </div>
            <?php endif; ?>
        </div>
    </dialog>
