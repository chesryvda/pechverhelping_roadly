<?php
// Dialoog "Pechverhelper deactiveren" (A07) voor admin/pechverhelpers.php, met de variant A07b bij een lopende oproep.
// Gebruik onderaan de pagina, na </main>:
//   $deactivateHelper = [...];      // helperId, name, firstName
//   $deactivateCallPlate = '…';     // nummerplaat van de lopende oproep, of '' als er geen is (dan A07)
//   $hasActiveCall = true/false;    // true = A07b: deactiveren kan nog niet
//   include __DIR__ . '/../includes/admin-deactivate-dialog.php';
// Zonder JavaScript: PHP zet de dialoog open, "Annuleren" gaat terug naar de lijst.
?>
    <dialog class="dialog" open aria-labelledby="deactivate-title" aria-describedby="deactivate-text">
        <div class="dialog__panel">
            <h2 id="deactivate-title"><?php echo htmlspecialchars($deactivateHelper['name'], ENT_QUOTES, 'UTF-8'); ?> deactiveren?</h2>

            <?php if ($hasActiveCall): ?>
                <!-- A07b: de server weigert deactiveren ook (Helper::setIsActive) -->
                <p id="deactivate-text"><?php echo htmlspecialchars($deactivateHelper['firstName'], ENT_QUOTES, 'UTF-8'); ?> heeft nog een lopende oproep<?php if ($deactivateCallPlate !== '') echo ' (' . htmlspecialchars($deactivateCallPlate, ENT_QUOTES, 'UTF-8') . ')'; ?>. Deactiveer hem nadat die oproep is afgesloten.</p>
            <?php else: ?>
                <p id="deactivate-text"><?php echo htmlspecialchars($deactivateHelper['firstName'], ENT_QUOTES, 'UTF-8'); ?> kan dan niet meer aanmelden en krijgt geen oproepen. Zijn afgesloten dossiers blijven bewaard. Je kunt hem later weer activeren.</p>
            <?php endif; ?>

            <div class="dialog__actions">
                <form action="pechverhelpers.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="helper_id" value="<?php echo htmlspecialchars($deactivateHelper['helperId'], ENT_QUOTES, 'UTF-8'); ?>">
                    <button class="button button--danger dialog__button" type="submit" name="action" value="deactivate"<?php if ($hasActiveCall) echo ' disabled'; ?>>Ja, deactiveren</button>
                </form>
                <a class="button button--secondary dialog__button" href="pechverhelpers.php"<?php if ($hasActiveCall) echo ' autofocus'; ?>>Annuleren</a>
            </div>
        </div>
    </dialog>
