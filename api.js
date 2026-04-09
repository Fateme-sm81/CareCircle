// api.js  –  Shared helper used by all dashboards


const API_BASE = 'api';   // Relative path to the /api/ folder

// -------------------------------------------------------
//  Core fetch wrapper
// -------------------------------------------------------
async function apiCall(endpoint, action, method = 'GET', body = null) {
    const url = `${API_BASE}/${endpoint}.php?action=${action}`;
    const opts = {
        method,
        headers: { 'Content-Type': 'application/json' },
    };
    if (body && method !== 'GET') opts.body = JSON.stringify(body);

    const res = await fetch(url, opts);
    const data = await res.json();
    if (!data.success && data.error) {
        throw new Error(data.error);
    }
    return data;
}

// Short-hands
const api = {
    get:    (endpoint, action, params = {}) => {
        const qs = new URLSearchParams({ action, ...params }).toString();
        return fetch(`${API_BASE}/${endpoint}.php?${qs}`, {
            headers: { 'Content-Type': 'application/json' }
        }).then(r => r.json());
    },
    post:   (endpoint, action, body = {}) => apiCall(endpoint, action, 'POST', body),
};

// -------------------------------------------------------
//  Session helpers
// -------------------------------------------------------
const SESSION_KEY = 'cc_user';

function saveSession(user) {
    sessionStorage.setItem(SESSION_KEY, JSON.stringify(user));
}

function getSession() {
    const raw = sessionStorage.getItem(SESSION_KEY);
    return raw ? JSON.parse(raw) : null;
}

function clearSession() {
    sessionStorage.removeItem(SESSION_KEY);
}

// Redirect to login if not authenticated; optionally check role
function requireAuth(allowedRoles = []) {
    const user = getSession();
    if (!user) {
        window.location.href = 'index.html';
        return null;
    }
    if (allowedRoles.length && !allowedRoles.includes(user.role)) {
        alert('Access denied.');
        window.location.href = 'index.html';
        return null;
    }
    return user;
}

// Fill in the logged-in user's name wherever .cc-username appears
function renderUserBadge() {
    const user = getSession();
    if (!user) return;
    document.querySelectorAll('.cc-username').forEach(el => el.textContent = user.full_name);
    document.querySelectorAll('.cc-role').forEach(el => el.textContent = user.role);
}

// Logout button handler
async function logout() {
    await fetch(`${API_BASE}/auth.php?action=logout`, { method: 'POST' }).catch(() => {});
    clearSession();
    window.location.href = 'index.html';
}
