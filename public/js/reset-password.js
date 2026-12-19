const ResetPassword = {

    startCountdown: function(Countdown) {

        const ExpiresAt = Number(Countdown.dataset.expiresAt);

        if (!Number.isFinite(ExpiresAt) || ExpiresAt <= 0) {
            return;
        }

        const Deadline = ExpiresAt * 1000;
        const SubmitButton = Countdown.closest('.page-card')?.querySelector('form button[type="submit"]');

        const UpdateCountdown = () => {

            const RemainingSeconds = Math.max(0, Math.ceil((Deadline - Date.now()) / 1000));
            const Minutes = Math.floor(RemainingSeconds / 60).toString().padStart(2, '0');
            const Seconds = (RemainingSeconds % 60).toString().padStart(2, '0');

            Countdown.textContent = `${Minutes}:${Seconds}`;

            if (RemainingSeconds === 0) {
                if (SubmitButton) {
                    SubmitButton.disabled = true;
                }

                window.location.replace('/reset-password-expired');
                return;
            }

            window.setTimeout(UpdateCountdown, 1000);

        };

        UpdateCountdown();

    },

    validateForm: function(Form, AlertBox) {

        const Token = Form.querySelector('input[name="Token"]');
        const EmailValue = Form.querySelector('input[name="Email"]');

        if (!Token || Token.value.trim() === '') {

            AlertBox.textContent = 'The reset token is required!';
            AlertBox.hidden = false;

            if (Token) {
                Token.focus();
            }

            return false;

        }

        if (!EmailValue || EmailValue.value.trim() === '') {

            AlertBox.textContent = 'The email field is mandatory!';
            AlertBox.hidden = false;
            document.getElementById('Email')?.focus();
            return false;

        }

        if (!Form.checkValidity()) { //HTML field validations

            const InvalidField = Form.querySelector(':invalid');

            let LabelText = '';

            if (InvalidField.id) {

                const Label = document.querySelector('label[for="'+InvalidField.id+'"]');

                if (Label){

                    LabelText = Label.textContent + ': ';

                }

            }

            AlertBox.textContent = LabelText + InvalidField.validationMessage;
            AlertBox.hidden = false;

            InvalidField.focus();

            return false;

        }

        const Email = document.getElementById('Email');
        let Regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if(!Regex.test(Email.value)){

            AlertBox.textContent = 'Invalid email!';
            AlertBox.hidden = false;
            Email.focus();
            return false;

        }

        const Password = document.getElementById('Password');

        Regex = /[A-Z]/;

        if(!Regex.test(Password.value)){

            AlertBox.textContent = 'The password must contain at least one capital letter!';
            AlertBox.hidden = false;
            Password.focus();
            return false;

        }

        Regex = /[\W_]/;

        if(!Regex.test(Password.value)){

            AlertBox.textContent = 'The password must contain at least one special character!';
            AlertBox.hidden = false;
            Password.focus();
            return false;

        }

        const PasswordConfirmation = document.getElementById('PasswordConfirmation');

        if(Password.value != PasswordConfirmation.value){

            AlertBox.textContent = 'The passwords provided do not match!';
            AlertBox.hidden = false;
            Password.focus();
            return false;

        }

        AlertBox.textContent = '';
        AlertBox.hidden = true;
        return true;

    }

};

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

    const Countdown = document.getElementById('reset-countdown');

    if (Countdown) {
        ResetPassword.startCountdown(Countdown);
    }

});
