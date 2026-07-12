// ============================================================
//  cc.js — loaded on EVERY page
// ============================================================

const API = 'backend/api';

function getToken()  { return localStorage.getItem('cc_token') || ''; }
function setToken(t) { localStorage.setItem('cc_token', t); }
function clearAuth() {
    localStorage.removeItem('cc_token');
    localStorage.removeItem('cc_user');
    localStorage.removeItem('cc_admin');
}

// Every API call sends token in Authorization header
async function apiFetch(url, opts = {}) {
    const headers = { ...(opts.headers || {}) };
    const token   = getToken();
    if (token) headers['Authorization'] = 'Bearer ' + token;
    if (opts.body instanceof FormData) delete headers['Content-Type'];
    const res = await fetch(url, { ...opts, headers });
    return res;
}

// Verify token with server — returns session data or null
async function checkSession() {
    if (!getToken()) return null;
    try {
        const res  = await apiFetch(`${API}/auth.php?action=me`);
        const data = await res.json();
        if (data.success) return data;
        // Token rejected by server — clear it so we don't loop
        clearAuth();
        return null;
    } catch {
        return null;
    }
}

// Update navbar based on session
async function initNav() {
    const session = await checkSession();
    if (!session) return;

    const navRight = document.querySelector('.nav');
    const sideMenu = document.getElementById('side-menu');

    if (session.type === 'customer') {
        const name = session.user.first_name + ' ' + session.user.last_name;
        if (navRight) navRight.innerHTML = `
            <span style="color:#c49a6c;font-weight:600;font-size:.88rem;">👤 ${name}</span>
            <button onclick="location.href='profile.html'" class="btn-signin" style="margin-left:8px">My Profile</button>
            <button onclick="ccLogout()" class="btn-signup">Sign Out</button>`;
        if (sideMenu) {
            const si = sideMenu.querySelector('.sign-in-btn');
            const su = sideMenu.querySelector('.sign-up-btn');
            if (si) si.outerHTML = `<button onclick="location.href='profile.html'" class="sign-in-btn">My Profile</button>`;
            if (su) su.outerHTML = `<button onclick="ccLogout()" class="sign-up-btn">Sign Out</button>`;
        }
    } else if (session.type === 'admin') {
        if (navRight) navRight.innerHTML = `
            <button onclick="location.href='admin.html'" class="btn-signin">Admin Panel</button>
            <button onclick="ccLogout()" class="btn-signup">Sign Out</button>`;
    }
}

async function ccLogout() {
    try { await apiFetch(`${API}/auth.php?action=logout`, { method: 'POST' }); } catch {}
    clearAuth();
    location.href = 'index.html';
}

document.addEventListener('DOMContentLoaded', initNav);
