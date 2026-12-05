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
                <a href="#" class="button button--primary">Accepteren</a>
                <a class="button button--primary" role="link" aria-disabled="true">Disabled</a>
            </div>

            <h2>Secundair</h2>
            <div class="button-example">
                <a href="#" class="button button--secondary">Accepteren</a>
                <a class="button button--secondary" role="link" aria-disabled="true">Disabled</a>
            </div>

            <h2>Gevaar</h2>
            <div class="button-example">
                <a href="#" class="button button--danger">Accepteren</a>
                <a class="button button--danger" role="link" aria-disabled="true">Disabled</a>
            </div>

            <h2>Tertiair</h2>
            <div class="button-example">
                <a href="#" class="button button--tertiary">Accepteren</a>
                <a class="button button--tertiary" role="link" aria-disabled="true">Disabled</a>
            </div>
        </section>
    </main>
</body>
</html>