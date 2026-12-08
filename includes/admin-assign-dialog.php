<?php
// Gedeelde dialoog "Oproep toewijzen" voor admin/oproepen.php en admin/dashboard.php.
// Gebruik onderaan de pagina, na </main>:
//   $assignCall = [...];               // de oproep: callId, customer, licensePlate, region
//   $availableHelpers = [...];         // helperId, name, region; leeg = geen pechverhelper beschikbaar
//   $assignFormAction = 'oproepen.php'; // de pagina die het formulier verwerkt
//   include __DIR__ . '/../includes/admin-assign-dialog.php';
?>
    <!-- PHP zet open. "Annuleren" en "Sluiten" sluiten de dialoog zonder JS dankzij method="dialog". -->
    <dialog class="dialog" open aria-labelledby="assign-title" aria-describedby="assign-text">
        <div class="dialog__panel">
            <h2 id="assign-title">Oproep toewijzen</h2>

            <?php if (!empty($availableHelpers)): ?>
                <p id="assign-text"><?php echo htmlspecialchars($assignCall['customer'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($assignCall['licensePlate'], ENT_QUOTES, 'UTF-8'); ?> · regio <?php echo htmlspecialchars($assignCall['region'], ENT_QUOTES, 'UTF-8'); ?>. De pechverhelper krijgt de oproep als voorstel en heeft 60 seconden om te antwoorden.</p>

                <!-- De keuzelijst hoort bij het formulier hieronder via form="assign-form" -->
                <div class="input">
                    <label class="input__label" for="helper-id">Pechverhelper</label>
                    <div class="input__box input__box--select">
                        <select class="input__control input__control--select" id="helper-id" name="helper_id" form="assign-form" required>
                            <option value="">Kies een pechverhelper</option>
                            <?php foreach ($availableHelpers as $helper): ?>
                                <option value="<?php echo htmlspecialchars($helper['helperId'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($helper['name'], ENT_QUOTES, 'UTF-8'); ?> · regio <?php echo htmlspecialchars($helper['region'], ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="dialog__actions">
                    <!-- Verwerkt nog niets: later stuurt de klasse het voorstel en krijgt de oproep status Toegewezen -->
                    <form id="assign-form" action="<?php echo htmlspecialchars($assignFormAction, ENT_QUOTES, 'UTF-8'); ?>" method="post">
                        <input type="hidden" name="call_id" value="<?php echo htmlspecialchars($assignCall['callId'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button class="button button--primary dialog__button" type="submit" name="action" value="assign-call">Toewijzen</button>
                    </form>
                    <form method="dialog">
                        <button class="button button--secondary dialog__button" type="submit">Annuleren</button>
                    </form>
                </div>
            <?php else: ?>
                <p id="assign-text">Er is nu geen pechverhelper beschikbaar voor <?php echo htmlspecialchars($assignCall['customer'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($assignCall['licensePlate'], ENT_QUOTES, 'UTF-8'); ?>. De oproep blijft op Wachten op hulp. Probeer het straks opnieuw.</p>

                <div class="dialog__actions">
                    <form method="dialog">
                        <button class="button button--secondary dialog__button" type="submit" autofocus>Sluiten</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </dialog>
