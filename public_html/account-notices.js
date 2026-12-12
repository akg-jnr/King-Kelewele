//100% independently coded.
const notice = document.querySelector('[data-account-notice]');
if (notice && typeof HTMLDialogElement !== 'undefined') {
  const dialog = document.createElement('dialog');
  dialog.setAttribute('aria-labelledby', 'account-message');
  const message = document.createElement('p');
  message.id = 'account-message';
  message.textContent = notice.textContent.trim();
  const close = document.createElement('button');
  close.textContent = 'OK';
  close.addEventListener('click', () => dialog.close());
  dialog.append(message, close);
  document.body.append(dialog);
  dialog.showModal();
}
for (const confirm of document.querySelectorAll('[name="confirm_password"]')) {
  const password = confirm.form.querySelector('[name="password"],[name="new_password"]');
  const feedback = confirm.form.querySelector('#password-match');
  function validate() {
    const short = [...password.value.trim()].length < 12;
    const long = new TextEncoder().encode(password.value).length > 72;
    password.setCustomValidity(short ? 'Use at least 12 characters.' :
      long ? 'Shorten your password. Some symbols take more space.' : '');
    const mismatch = confirm.value !== '' && confirm.value !== password.value;
    confirm.setCustomValidity(mismatch ? 'Passwords do not match.' : '');
    if (feedback) {
      confirm.setAttribute('aria-invalid', String(mismatch));
      const message = !confirm.value ? '' : mismatch ? 'Passwords do not match.' : 'Passwords match.';
      if (feedback.textContent !== message) feedback.textContent = message;
    }
  }
  password.addEventListener('input', validate);
  confirm.addEventListener('input', validate);
}
