<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Betalen - Roadly</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <!-- Plaats voor de include van de appbalk (zonder navigatie, want je bent nog niet aangemeld) -->

    <main class="wrapper">
        <section class="form form--compact" aria-labelledby="payment-title">
            <div class="progress">
                <p class="progress__label">Stap 3 van 3</p>
                <div class="progress__bar" aria-hidden="true">
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step progress__step--done"></span>
                    <span class="progress__step progress__step--done"></span>
                </div>
            </div>

            <h1 id="payment-title">Betalen</h1>

            <form class="form__fields form__fields--compact" action="account-aangemaakt.php" method="post">
                <div class="form__fields form__fields--compact" role="radiogroup" aria-labelledby="payment-title">
                    <label class="choice-card">
                        <input class="choice-card__input" type="radio" name="payment_method" value="now" checked>
                        <span class="choice-card__content">
                            <span class="choice-card__top">
                                <span>Nu betalen</span>
                                <span>€ 242,00</span>
                            </span>
                            <span class="choice-card__text">Je gaat naar de betaalpagina.</span>
                        </span>
                    </label>

                    <label class="choice-card">
                        <input class="choice-card__input" type="radio" name="payment_method" value="invoice">
                        <span class="choice-card__content">
                            <span class="choice-card__top">
                                <span>Met factuur</span>
                                <span>€ 242,00</span>
                            </span>
                            <span class="choice-card__text">Betaal binnen 30 dagen. Daarna rekenen we een toeslag aan.</span>
                        </span>
                    </label>
                </div>

                <dl class="summary summary--subtle">
                    <div class="summary__row">
                        <dt class="summary__label">Roadly Basis, 1 jaar</dt>
                        <dd class="summary__value summary__value--regular">€ 200,00</dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label">btw 21%</dt>
                        <dd class="summary__value summary__value--regular">€ 42,00</dd>
                    </div>
                    <div class="summary__row">
                        <dt class="summary__label summary__label--strong">Totaal</dt>
                        <dd class="summary__value">€ 242,00</dd>
                    </div>
                </dl>

                <p class="form__text">Je abonnement is meteen actief, ook als je met een factuur betaalt.</p>

                <label class="checkbox">
                    <input class="checkbox__input" type="checkbox" name="privacy" value="1" required>
                    <span class="checkbox__label">Ik ga akkoord met de privacyvoorwaarden</span>
                </label>

                <a class="button button--tertiary" href="privacy.php">Lees de privacyvoorwaarden</a>

                <button class="button button--primary form__button" type="submit">Account aanmaken</button>
            </form>
        </section>
    </main>

    <!-- Plaats voor de include van de footer -->
</body>
</html>
