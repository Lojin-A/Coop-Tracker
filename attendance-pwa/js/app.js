// Talks to two services:
// - auth-service (Jana's): login, and fetching the logged-in user's own
//   profile (role, placement_id).
// - attendance-service (this project): check-in/out and attendance history,
//   using the bearer token auth-service issued.
//
// IMPORTANT: change these if either service runs somewhere else.
// const AUTH_BASE = "http://localhost:8001/api";
// const API_BASE = "http://localhost:8002/api";
const AUTH_BASE = "http://10.52.224.106:8001/api";
const API_BASE = "http://10.52.224.102:8002/api";

const els = {
  loginCard: document.getElementById("login-card"),
  loginEmail: document.getElementById("login-email"),
  loginPassword: document.getElementById("login-password"),
  loginBtn: document.getElementById("login-btn"),
  loginMessage: document.getElementById("login-message"),

  userBar: document.getElementById("user-bar"),
  userInfo: document.getElementById("user-info"),
  logoutBtn: document.getElementById("logout-btn"),

  roleBlockedCard: document.getElementById("role-blocked-card"),

  statsCard: document.getElementById("stats-card"),
  statApproved: document.getElementById("stat-approved"),
  statAbsent: document.getElementById("stat-absent"),
  actionCard: document.getElementById("action-card"),
  historyCard: document.getElementById("history-card"),
  todayStatus: document.getElementById("today-status"),
  checkInBtn: document.getElementById("check-in-btn"),
  checkOutBtn: document.getElementById("check-out-btn"),
  actionMessage: document.getElementById("action-message"),
  historyBody: document.querySelector("#history-table tbody"),
};

// The token and the user's own profile (id, name, role, placement_id) live
// in localStorage, so the login survives a reload/restart — same spot the
// placement ID used to live in before real auth existed.
function getAuth() {
  const token = localStorage.getItem("auth_token");
  const userJson = localStorage.getItem("auth_user");
  if (!token || !userJson) return null;
  return { token, user: JSON.parse(userJson) };
}

function setAuth(token, user) {
  localStorage.setItem("auth_token", token);
  localStorage.setItem("auth_user", JSON.stringify(user));
}

function clearAuth() {
  localStorage.removeItem("auth_token");
  localStorage.removeItem("auth_user");
}

async function authPost(path, data) {
  const res = await fetch(`${AUTH_BASE}${path}`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(data),
  });
  const body = await res.json().catch(() => null);
  return { ok: res.ok, status: res.status, body };
}

async function authGet(path, token) {
  const res = await fetch(`${AUTH_BASE}${path}`, {
    headers: { Authorization: `Bearer ${token}` },
  });
  const body = await res.json().catch(() => null);
  return { ok: res.ok, status: res.status, body };
}

// apiGet/apiPost always attach the stored token — every attendance-service
// route requires one now. A 401 means the token's gone bad (expired/
// revoked), so these drop straight back to the login screen rather than
// failing silently.
async function apiGet(path) {
  const auth = getAuth();
  const res = await fetch(`${API_BASE}${path}`, {
    headers: { Authorization: `Bearer ${auth?.token}` },
  });
  if (res.status === 401) {
    handleExpiredSession();
    return { ok: false, status: 401, body: null };
  }
  const body = await res.json().catch(() => null);
  return { ok: res.ok, status: res.status, body };
}

async function apiPost(path, data = {}) {
  const auth = getAuth();
  const res = await fetch(`${API_BASE}${path}`, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      Authorization: `Bearer ${auth?.token}`,
    },
    body: JSON.stringify(data),
  });
  if (res.status === 401) {
    handleExpiredSession();
    return { ok: false, status: 401, body: null };
  }
  const body = await res.json().catch(() => null);
  return { ok: res.ok, status: res.status, body };
}

function handleExpiredSession() {
  clearAuth();
  showLoggedOutState();
  els.loginMessage.textContent = "Your session expired — please log in again.";
  els.loginMessage.className = "message error";
}

function showMessage(text, isError = false) {
  els.actionMessage.textContent = text;
  els.actionMessage.className = isError ? "message error" : "message";
}

function renderHistory(records) {
  els.historyBody.innerHTML = "";
  for (const r of records) {
    const row = document.createElement("tr");
    row.innerHTML = `
      <td>${r.date}</td>
      <td>${r.check_in ?? "—"}</td>
      <td>${r.check_out ?? "—"}</td>
      <td>${r.hours ?? "—"}</td>
      <td>${r.status}</td>
    `;
    els.historyBody.appendChild(row);
  }
}

async function refreshStats(placementId) {
  // GET /api/placements/{id}/hours — only using approved_days/absent_days
  // here; approved_hours (lifetime total) isn't shown, since today's hours
  // already appear in the status line above and a running total belongs
  // to the Reports service's weekly progress view, not here.
  const stats = await apiGet(`/placements/${placementId}/hours`);
  if (!stats.ok) return;
  if (!getAuth()) return; // logged out while this request was still in flight

  els.statApproved.textContent = stats.body.approved_days;
  els.statAbsent.textContent = stats.body.absent_days;
  els.statsCard.classList.remove("hidden");
}

async function refreshAttendance() {
  // GET /api/attendance — no placement_id needed anymore; the server reads
  // it from the verified token.
  const history = await apiGet(`/attendance`);
  if (!history.ok) return;
  if (!getAuth()) return; // logged out while this request was still in flight

  renderHistory(history.body);

  const today = new Date().toISOString().slice(0, 10);
  const todayRecord = history.body.find((r) => r.date === today);

  if (!todayRecord) {
    els.todayStatus.textContent = "Not checked in today";
    els.checkInBtn.disabled = false;
    els.checkOutBtn.disabled = true;
  } else if (!todayRecord.check_out) {
    els.todayStatus.textContent = `Checked in at ${todayRecord.check_in}`;
    els.checkInBtn.disabled = true;
    els.checkOutBtn.disabled = false;
  } else {
    els.todayStatus.textContent = `Done for today — ${todayRecord.hours} hours (${todayRecord.status})`;
    els.checkInBtn.disabled = true;
    els.checkOutBtn.disabled = true;
  }
}

function showLoggedOutState() {
  els.loginCard.classList.remove("hidden");
  els.userBar.classList.add("hidden");
  els.roleBlockedCard.classList.add("hidden");
  els.statsCard.classList.add("hidden");
  els.actionCard.classList.add("hidden");
  els.historyCard.classList.add("hidden");
}

function showLoggedInState(user) {
  els.loginCard.classList.add("hidden");
  els.loginMessage.textContent = "";
  els.userBar.classList.remove("hidden");
  els.userInfo.textContent = `${user.name} (${user.role})`;

  if (user.role !== "student") {
    els.roleBlockedCard.classList.remove("hidden");
    return;
  }

  els.roleBlockedCard.classList.add("hidden");
  els.actionCard.classList.remove("hidden");
  els.historyCard.classList.remove("hidden");
  refreshAttendance();
  if (user.placement_id) {
    refreshStats(user.placement_id);
  }
}

els.loginBtn.addEventListener("click", async () => {
  const email = els.loginEmail.value.trim();
  const password = els.loginPassword.value;
  if (!email || !password) return;

  const result = await authPost("/login", { email, password });
  if (!result.ok) {
    els.loginMessage.textContent = result.body?.message ?? "Login failed.";
    els.loginMessage.className = "message error";
    return;
  }

  // The login response has id/name/role but not placement_id — that only
  // comes from /me, so fetch it once right after logging in.
  const me = await authGet("/me", result.body.token);
  const user = me.ok ? me.body : result.body.user;

  setAuth(result.body.token, user);
  showLoggedInState(user);
});

els.logoutBtn.addEventListener("click", () => {
  clearAuth();
  showLoggedOutState();
  els.loginEmail.value = "";
  els.loginPassword.value = "";
});

els.checkInBtn.addEventListener("click", async () => {
  const result = await apiPost("/check-in");
  if (!result.ok && result.status === 401) return; // already handled

  if (result.ok) {
    showMessage("Checked in.");
  } else {
    showMessage(result.body?.message ?? "Check-in failed.", true);
  }
  refreshAttendance();
});

els.checkOutBtn.addEventListener("click", async () => {
  const result = await apiPost("/check-out");
  if (!result.ok && result.status === 401) return; // already handled

  if (result.ok) {
    showMessage(`Checked out. ${result.body.hours} hours recorded.`);
  } else {
    showMessage(result.body?.message ?? "Check-out failed.", true);
  }
  refreshAttendance();
});

// On load: if a token's already stored, skip straight past the login form.
(function init() {
  const auth = getAuth();
  if (auth) {
    showLoggedInState(auth.user);
  }
})();

// Register the service worker for the "installable" PWA requirement.
if ("serviceWorker" in navigator) {
  window.addEventListener("load", () => {
    navigator.serviceWorker.register("service-worker.js");
  });
}
