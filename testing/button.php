<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testing - Button</title>
    <link rel="stylesheet" href="../css/main.css">
    <!-- Tijdelijk: alleen voor het knoppenvoorbeeld -->
    <style>
        .button-example {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: var(--space-4);
            margin-bottom: var(--space-8);
        }
    </style>
</head>
<body>
    <main class="wrapper">
        <!-- Knoppenvoorbeeld -->
        <section>
            <h2>Primair</h2>
            <div class="button-example">
                <button type="button" class="button button--primary">Accepteren</button>
                <button type="button" class="button button--primary" disabled>Disabled</button>
            </div>

            <h2>Secundair</h2>
            <div class="button-example">
                <button type="button" class="button button--secondary">Accepteren</button>
                <button type="button" class="button button--secondary" disabled>Disabled</button>
            </div>

            <h2>Gevaar</h2>
            <div class="button-example">
                <button type="button" class="button button--danger">Accepteren</button>
                <button type="button" class="button button--danger" disabled>Disabled</button>
            </div>

            <h2>Tertiair</h2>
            <div class="button-example">
                <button type="button" class="button button--tertiary">Accepteren</button>
                <button type="button" class="button button--tertiary" disabled>Disabled</button>
            </div>
        </section>
    </main>
</body>
</html>