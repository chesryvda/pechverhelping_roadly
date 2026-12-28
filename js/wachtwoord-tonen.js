// Laat het oogje bij een wachtwoordveld werken: het wachtwoord tonen of verbergen (issue #69).
// includes/footer.php laadt dit script op elke pagina. Zonder wachtwoordveld doet het niets.

function showPassword(button, visible) {
    const box = button.closest('.input__box');
    const input = box.querySelector('.input__control');
    const icon = button.querySelector('.input__toggle-icon');

    // type="text" toont de tekens, type="password" verbergt ze
    input.type = visible ? 'text' : 'password';

    // De naam zegt wat een klik nu doet. Een schermlezer leest die voor.
    button.setAttribute('aria-label', visible ? 'Wachtwoord verbergen' : 'Wachtwoord tonen');
    icon.src = icon.src.replace(visible ? 'eye.svg' : 'eye-off.svg', visible ? 'eye-off.svg' : 'eye.svg');
}

document.querySelectorAll('.input__toggle').forEach(function (button) {
    const input = button.closest('.input__box').querySelector('.input__control');

    button.addEventListener('click', function () {
        showPassword(button, input.type === 'password');
    });

    // Bij het versturen weer verbergen: zo blijft de browser het als een wachtwoord zien
    input.form.addEventListener('submit', function () {
        showPassword(button, false);
    });
});
