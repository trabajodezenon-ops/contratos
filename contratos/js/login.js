document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('loginForm');

    // Autocompletar usuario si existe
    loadRememberedUser();

    loginForm.addEventListener('submit', e => {
        e.preventDefault();
        login();
    });

    document.getElementById('password').addEventListener('keypress', e => {
        if (e.key === 'Enter') {
            login();
        }
    });
});

/* =============================
   UI helpers
============================= */

function showMessage(message, type = 'danger') {
    const loginMessage = document.getElementById('loginMessage');
    loginMessage.innerHTML = `
        <div class="alert alert-${type} alert-dismissible fade show">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    loginMessage.style.display = 'block';
}

function showLoading(show) {
    document.getElementById('btnText').style.display = show ? 'none' : 'inline';
    document.getElementById('btnLoading').style.display = show ? 'inline' : 'none';
    document.getElementById('btnLogin').disabled = show;
}

/* =============================
   Validaciones
============================= */

function validateForm() {
    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('password');

    let valid = true;

    usernameInput.classList.remove('is-invalid');
    passwordInput.classList.remove('is-invalid');

    if (!usernameInput.value.trim()) {
        usernameInput.classList.add('is-invalid');
        document.getElementById('usernameError').textContent = 'El usuario es requerido';
        valid = false;
    }

    if (!passwordInput.value.trim()) {
        passwordInput.classList.add('is-invalid');
        document.getElementById('passwordError').textContent = 'La contraseña es requerida';
        valid = false;
    }

    return valid;
}

/* =============================
   Login
============================= */

async function login() {
    if (!validateForm()) return;

    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value.trim();
    const rememberMe = document.getElementById('rememberMe').checked;

    showLoading(true);

    try {
        const response = await fetch('php/auth/login.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `username=${encodeURIComponent(username)}&password=${encodeURIComponent(password)}`
        });

        const data = await response.json();

        if (!data.success) {
            showMessage(data.message || 'Credenciales incorrectas');
            showLoading(false);
            return;
        }

        // Recordar usuario (solo UX)
        if (rememberMe) {
            localStorage.setItem('sistemaContratos_username', username);
            localStorage.setItem('sistemaContratos_remember', 'true');
        } else {
            localStorage.removeItem('sistemaContratos_username');
            localStorage.removeItem('sistemaContratos_remember');
        }

        showMessage('Inicio de sesión exitoso', 'success');

        setTimeout(() => {
            window.location.href = 'reportes.php';
        }, 1000);

    } catch (error) {
        console.error(error);
        showMessage('Error de conexión con el servidor');
        showLoading(false);
    }
}

/* =============================
   Remember me
============================= */

function loadRememberedUser() {
    const username = localStorage.getItem('sistemaContratos_username');
    const remember = localStorage.getItem('sistemaContratos_remember');

    if (username && remember === 'true') {
        document.getElementById('username').value = username;
        document.getElementById('rememberMe').checked = true;
    }
}
