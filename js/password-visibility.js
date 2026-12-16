(function () {
    var passwordInputs = document.querySelectorAll('input[type="password"]');

    Array.prototype.forEach.call(passwordInputs, function (input) {
        if (input.dataset.passwordVisibilityReady || input.disabled || input.readOnly) {
            return;
        }

        input.dataset.passwordVisibilityReady = 'true';

        var wrapper = document.createElement('span');
        wrapper.className = 'password-visibility-field';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        var toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'password-visibility-toggle';
        var eyeIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
        var eyeOffIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18"></path><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path><path d="M9.9 5.2A10.9 10.9 0 0 1 12 5c6.4 0 10 7 10 7a14.8 14.8 0 0 1-3.1 3.9"></path><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 4-.8"></path></svg>';
        toggle.innerHTML = eyeIcon;
        toggle.setAttribute('aria-label', 'Show password');
        toggle.title = 'Show password';
        toggle.setAttribute('aria-pressed', 'false');
        wrapper.appendChild(toggle);

        input.style.paddingRight = '3.25rem';

        toggle.addEventListener('click', function () {
            var showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            toggle.innerHTML = showPassword ? eyeOffIcon : eyeIcon;
            toggle.setAttribute(
                'aria-label',
                showPassword ? 'Hide password' : 'Show password'
            );
            toggle.title = showPassword ? 'Hide password' : 'Show password';
            toggle.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
        });
    });
})();
