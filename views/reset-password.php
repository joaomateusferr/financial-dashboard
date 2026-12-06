<section class="page-shell overflow-x-auto">

    <div class="page-card">

        <div class="reset-countdown" role="timer" aria-live="polite" aria-label="Time until the reset link expires">
            <span class="reset-countdown-label">Expires in:</span>
            <strong id="reset-countdown" data-expires-at="<?php echo (int) $ExpiresAt; ?>">--:--</strong>
        </div>

        <h1 class="page-title">Password reset</h1>

        <p class="page-description">Enter your details to start the password reset.</p>

        <div class="form-alert" id="form-alert" role="alert" aria-live="polite" hidden>
        </div>

        <form class="form-grid" method="post" action="/reset-password/result" novalidate>

            <input type="hidden" id="Token" name="Token" value="<?php echo htmlspecialchars($Token, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" id="EmailValue" name="Email" value="<?php echo htmlspecialchars($Email, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="form-field">
                <label class="form-label" for="Email">E-mail</label>
                <input class="form-input" type="email" id="Email" placeholder="user@domain.com" value="<?php echo htmlspecialchars($Email, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="email" disabled>
            </div>

            <div class="form-field">
                <label class="form-label" for="Password">Password</label>
                <input class="form-input" type="password" id="Password" name="Password" placeholder="Create a password" autocomplete="new-password" minlength="8" required>
            </div>

            <div class="form-field">
                <label class="form-label" for="PasswordConfirmation">Confirmar senha</label>
                <input class="form-input" type="password" id="PasswordConfirmation" name="PasswordConfirmation" placeholder="Repeat your password" autocomplete="new-password" minlength="8" required>
            </div>

            <button class="btn-primary" type="submit">Reset password</button>

        </form>

        <div class="page-footer">
            Would you like to log in? <a href="<?php echo "/login";?>">Login</a>
        </div>

    </div>

</section>

<style>
    .reset-countdown {
        --reset-countdown-background: #171717;
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: center;
        gap: 12px;
        padding: 12px 14px;
        border: 1px solid #404040;
        border-radius: 10px;
        background: var(--reset-countdown-background);
    }

    .reset-countdown-label {
        color: #ececec;
        font-size: .88rem;
        text-align: center;
    }

    .reset-countdown strong {
        min-width: 88px;
        padding: 7px 10px;
        border: 1px solid color-mix(in srgb, var(--primary) 30%, var(--border-color));
        border-radius: 7px;
        background: color-mix(in srgb, var(--primary) 9%, var(--sidebar-bg));
        color: var(--primary);
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 1.25rem;
        font-variant-numeric: tabular-nums;
        font-weight: 750;
        letter-spacing: .08em;
        line-height: 1;
        text-align: center;
        text-shadow: 0 0 12px color-mix(in srgb, var(--primary) 22%, transparent);
    }
</style>

<script src="/js/reset-password.js" defer></script>

<script>

    document.addEventListener('DOMContentLoaded', () => {

        const Form = document.querySelector('.form-grid');
        const AlertBox = document.getElementById('form-alert');

        Form.addEventListener('submit', (Event) => {

            const IsValid = ResetPassword.validateForm(Form, AlertBox);

            if (!IsValid) {

                Event.preventDefault();
                return;

            }

        });

    });

    document.addEventListener('DOMContentLoaded', () => {

        const Countdown = document.getElementById('reset-countdown');

        if (Countdown) {
            ResetPassword.startCountdown(Countdown);
        }

    });

</script>
