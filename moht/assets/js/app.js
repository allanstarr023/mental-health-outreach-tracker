function mohtParseYmd(value) {
  const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(value || ""));
  if (!m) return null;
  const y = Number(m[1]);
  const mm = Number(m[2]) - 1;
  const d = Number(m[3]);
  return new Date(Date.UTC(y, mm, d));
}

function mohtPad2(n) {
  return String(n).padStart(2, "0");
}

function mohtFormatYmd(date) {
  return `${date.getUTCFullYear()}-${mohtPad2(date.getUTCMonth() + 1)}-${mohtPad2(date.getUTCDate())}`;
}

function mohtAddDays(date, days) {
  const d = new Date(date.getTime());
  d.setUTCDate(d.getUTCDate() + days);
  return d;
}

function mohtAddMonthsClamped(date, months) {
  const y = date.getUTCFullYear();
  const m = date.getUTCMonth();
  const d = date.getUTCDate();
  const targetMonthIndex = m + months;
  const targetYear = y + Math.floor(targetMonthIndex / 12);
  const normalizedMonth = ((targetMonthIndex % 12) + 12) % 12;
  const lastDay = new Date(Date.UTC(targetYear, normalizedMonth + 1, 0)).getUTCDate();
  return new Date(Date.UTC(targetYear, normalizedMonth, Math.min(d, lastDay)));
}

function mohtCalcNextDue(visitDateYmd, frequency) {
  const base = mohtParseYmd(visitDateYmd);
  if (!base) return "";
  if (frequency === "monthly") return mohtFormatYmd(mohtAddMonthsClamped(base, 1));
  if (frequency === "bi_weekly") return mohtFormatYmd(mohtAddDays(base, 14));
  if (frequency === "tri_weekly") return mohtFormatYmd(mohtAddDays(base, 21));
  return "";
}

function mohtWireNextDueAutoCalc() {
  const visitDate = document.querySelector('[data-moht="visit-date"]');
  const frequencyEls = Array.from(document.querySelectorAll('[data-moht="frequency"]'));
  const nextDue = document.querySelector('[data-moht="next-due"]');
  if (!visitDate || frequencyEls.length === 0 || !nextDue) return;

  const getFrequencyValue = () => {
    if (frequencyEls.length === 1 && typeof frequencyEls[0].value === "string") {
      return frequencyEls[0].value;
    }
    const checked = document.querySelector('[data-moht="frequency"]:checked');
    return checked ? checked.value : "";
  };

  const update = () => {
    const value = mohtCalcNextDue(visitDate.value, getFrequencyValue());
    nextDue.value = value;
  };

  visitDate.addEventListener("input", update);
  frequencyEls.forEach((el) => el.addEventListener("change", update));
  update();
}

function mohtWireBootstrapValidation() {
  const forms = document.querySelectorAll("form.needs-validation");
  Array.from(forms).forEach((form) => {
    form.addEventListener(
      "submit",
      (event) => {
        if (!form.checkValidity()) {
          event.preventDefault();
          event.stopPropagation();
        }
        form.classList.add("was-validated");
      },
      false
    );
  });
}

function mohtWireAjaxLogin() {
  const form = document.querySelector('[data-moht="ajax-login-form"]');
  if (!form || !window.moht || typeof window.moht.fetchJson !== "function") return;
  const endpoint = form.getAttribute("data-endpoint");
  if (!endpoint) return;

  form.addEventListener("submit", async (e) => {
    if (!form.checkValidity()) return;
    e.preventDefault();
    const email = form.querySelector('input[name="email"]');
    const password = form.querySelector('input[name="password"]');
    if (!email || !password) return;

    try {
      window.moht.setLoading(true);
      const data = await window.moht.fetchJson(endpoint, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ email: email.value, password: password.value }),
      });
      const redirect = data && data.redirect ? String(data.redirect) : "";
      if (redirect) window.location.href = redirect;
    } catch (err) {
      window.moht.toast(err.message || "Login failed", "danger");
    } finally {
      window.moht.setLoading(false);
    }
  });
}

document.addEventListener("DOMContentLoaded", () => {
  mohtWireNextDueAutoCalc();
  mohtWireBootstrapValidation();
  mohtWireAjaxLogin();
});

function mohtGetCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? String(meta.getAttribute("content") || "") : "";
}

function mohtGetBasePath() {
  const meta = document.querySelector('meta[name="base-path"]');
  return meta ? String(meta.getAttribute("content") || "") : "";
}

function mohtEnsureToastHost() {
  let host = document.getElementById("mohtToastHost");
  if (host) return host;
  host = document.createElement("div");
  host.id = "mohtToastHost";
  host.className = "toast-container position-fixed top-0 end-0 p-3";
  host.style.zIndex = "1100";
  document.body.appendChild(host);
  return host;
}

function mohtToast(message, variant) {
  const host = mohtEnsureToastHost();
  const el = document.createElement("div");
  const safeVariant = variant === "success" || variant === "danger" || variant === "warning" || variant === "info" ? variant : "info";
  el.className = `toast align-items-center text-bg-${safeVariant} border-0`;
  el.setAttribute("role", "alert");
  el.setAttribute("aria-live", "assertive");
  el.setAttribute("aria-atomic", "true");
  el.innerHTML = `<div class="d-flex"><div class="toast-body">${String(message || "")}</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>`;
  host.appendChild(el);
  const toast = new bootstrap.Toast(el, { delay: 3500 });
  el.addEventListener("hidden.bs.toast", () => el.remove());
  toast.show();
}

function mohtSetLoading(isLoading) {
  const id = "mohtLoadingOverlay";
  let overlay = document.getElementById(id);
  if (!overlay) {
    overlay = document.createElement("div");
    overlay.id = id;
    overlay.style.position = "fixed";
    overlay.style.inset = "0";
    overlay.style.display = "none";
    overlay.style.alignItems = "center";
    overlay.style.justifyContent = "center";
    overlay.style.background = "rgba(0,0,0,0.25)";
    overlay.style.zIndex = "1090";
    overlay.innerHTML = '<div class="bg-white rounded-4 p-3 shadow-sm d-flex align-items-center gap-2"><div class="spinner-border text-primary" role="status"></div><div class="fw-semibold">Loading…</div></div>';
    document.body.appendChild(overlay);
  }
  overlay.style.display = isLoading ? "flex" : "none";
}

async function mohtFetchJson(url, options) {
  const opts = options ? { ...options } : {};
  opts.headers = opts.headers ? { ...opts.headers } : {};
  opts.headers.Accept = "application/json";
  if (opts.method && String(opts.method).toUpperCase() === "POST") {
    const token = mohtGetCsrfToken();
    if (token) opts.headers["X-CSRF-Token"] = token;
  }
  const res = await fetch(url, opts);
  const ct = String(res.headers.get("content-type") || "");
  const data = ct.includes("application/json") ? await res.json() : { ok: false, error: "Invalid response" };
  if (!res.ok || (data && data.ok === false)) {
    const msg = data && data.error ? data.error : `Request failed (${res.status})`;
    const err = new Error(msg);
    err.status = res.status;
    err.data = data;
    throw err;
  }
  return data;
}

window.moht = window.moht || {};
window.moht.fetchJson = mohtFetchJson;
window.moht.toast = mohtToast;
window.moht.setLoading = mohtSetLoading;
window.moht.csrfToken = mohtGetCsrfToken;
window.moht.basePath = mohtGetBasePath();
