<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testing - Pechknop</title>
    <link rel="stylesheet" href="../css/main.css">
    <!-- Tijdelijk: alleen voor het pechknopvoorbeeld -->
    <style>
        .emergency-button-example {
            display: flex;
            flex-direction: column;
            gap: var(--space-4);
            max-width: var(--width-form-tablet);
            margin-bottom: var(--space-8);
        }
    </style>
</head>
<body>
    <main class="wrapper">
        <!-- Pechknopvoorbeeld -->
        <section>
            <h2>Actief</h2>
            <div class="emergency-button-example">
                <a class="emergency-button" href="#">
                    <img class="emergency-button__icon" src="../assets/icons/alert-triangle-white.svg" alt="" width="24" height="24">
                    Pech melden
                </a>
            </div>

            <h2>Disabled</h2>
            <div class="emergency-button-example">
                <a class="emergency-button" role="link" aria-disabled="true">
                    <img class="emergency-button__icon" src="../assets/icons/alert-triangle-disabled.svg" alt="" width="24" height="24">
                    Pech melden
                </a>
            </div>
        </section>
    </main>
</body>
</html>
