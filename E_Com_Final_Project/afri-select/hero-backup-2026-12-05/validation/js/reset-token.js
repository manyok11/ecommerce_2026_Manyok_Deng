(() => {
  const form = document.getElementById('reset-token-form');
  const input = document.getElementById('reset-token-value');
  const message = document.getElementById('reset-link-message');
  const token = new URLSearchParams(window.location.hash.slice(1)).get('token') || '';
  if (!form || !input || !/^[a-f0-9]{64}$/i.test(token)) {
    if (message) message.textContent = 'The reset link is missing or invalid. Request a fresh password reset.';
    return;
  }
  input.value = token;
  window.history.replaceState(null, '', window.location.pathname + window.location.search);
  form.submit();
})();
