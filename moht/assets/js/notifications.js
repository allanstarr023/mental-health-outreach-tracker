(() => {
  const dropdown = document.getElementById("notifDropdown");
  const totalBadge = document.querySelector("[data-moht-notif-total]");
  const dueTodayEl = document.querySelector("[data-moht-notif-due-today]");
  const dueTomorrowEl = document.querySelector("[data-moht-notif-due-tomorrow]");
  const overdueEl = document.querySelector("[data-moht-notif-overdue]");
  if (!dropdown || !totalBadge || !dueTodayEl || !dueTomorrowEl || !overdueEl) return;
  if (!window.moht || typeof window.moht.fetchJson !== "function") return;

  const endpoint = dropdown.getAttribute("data-endpoint");
  if (!endpoint) return;

  const refresh = async () => {
    try {
      const data = await window.moht.fetchJson(`${endpoint}?action=summary`);
      const s = data.summary || {};
      const overdue = Number(s.overdue || 0);
      const dueToday = Number(s.due_today || 0);
      const dueTomorrow = Number(s.due_tomorrow || 0);
      const unread = Number(s.unread_notifications || 0);
      const total = unread > 0 ? unread : overdue + dueToday + dueTomorrow;

      totalBadge.textContent = String(total);
      totalBadge.style.display = total > 0 ? "inline-block" : "none";
      dueTodayEl.textContent = String(dueToday);
      dueTomorrowEl.textContent = String(dueTomorrow);
      overdueEl.textContent = String(overdue);
    } catch (e) {}
  };

  dropdown.addEventListener("show.bs.dropdown", refresh);
  window.setInterval(refresh, 60000);
})();

(() => {
  const btn = document.querySelector("[data-moht-push-placeholder]");
  if (!btn) return;
  if (!window.moht || typeof window.moht.fetchJson !== "function") return;
  const endpoint = btn.getAttribute("data-endpoint");
  if (!endpoint) return;

  btn.addEventListener("click", async () => {
    try {
      await window.moht.fetchJson(endpoint);
      window.moht.toast("Push notifications placeholder saved.", "info");
    } catch (e) {
      window.moht.toast("Unable to enable push placeholder.", "danger");
    }
  });
})();
