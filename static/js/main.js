document.addEventListener('DOMContentLoaded', () => {
  const dialog = document.getElementById('customer-dialog');
  const accountButton = document.getElementById('customer-account-button');
  const logoutButton = document.getElementById('customer-logout-button');
  const loginForm = document.getElementById('customer-login-form');
  const registerForm = document.getElementById('customer-register-form');
  const accountStatus = document.getElementById('customer-account-status');
  const loginTab = document.getElementById('show-login');
  const registerTab = document.getElementById('show-register');

  function showAccountTab(tab) {
    const login = tab === 'login';
    loginForm.hidden = !login;
    registerForm.hidden = login;
    loginTab.classList.toggle('active', login);
    registerTab.classList.toggle('active', !login);
    accountStatus.textContent = '';
  }

  async function refreshCustomerState() {
    try {
      const response = await fetch('/api/customer/me', { credentials: 'same-origin' });
      const state = await response.json();
      if (state.logged_in) {
        accountButton.hidden = true;
        logoutButton.hidden = false;
      } else {
        accountButton.textContent = 'Customer Login';
        accountButton.hidden = false;
        logoutButton.hidden = true;
      }
    } catch (_) {
      accountButton.hidden = false;
      logoutButton.hidden = true;
    }
  }

  accountButton?.addEventListener('click', () => dialog.showModal());
  document.getElementById('customer-dialog-close')?.addEventListener('click', () => dialog.close());
  loginTab?.addEventListener('click', () => showAccountTab('login'));
  registerTab?.addEventListener('click', () => showAccountTab('register'));

  async function submitCustomerAccount(form, url) {
    accountStatus.textContent = 'Please wait…';
    const payload = Object.fromEntries(new FormData(form).entries());
    try {
      const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(payload)
      });
      const result = await response.json();
      if (!response.ok) throw new Error(result.error || 'Request failed.');
      accountStatus.textContent = `Welcome, ${result.name}.`;
      form.reset();
      await refreshCustomerState();
      window.setTimeout(() => dialog.close(), 700);
    } catch (error) {
      accountStatus.textContent = error.message;
    }
  }

  loginForm?.addEventListener('submit', (event) => {
    event.preventDefault();
    submitCustomerAccount(loginForm, '/api/customer/login');
  });
  registerForm?.addEventListener('submit', (event) => {
    event.preventDefault();
    submitCustomerAccount(registerForm, '/api/customer/register');
  });

  logoutButton?.addEventListener('click', async () => {
    try {
      const response = await fetch('/api/customer/logout', {
        method: 'POST',
        credentials: 'same-origin'
      });
      if (!response.ok) throw new Error('Unable to log out.');
      await refreshCustomerState();
    } catch (error) {
      accountStatus.textContent = error.message;
    }
  });

  refreshCustomerState();
});
