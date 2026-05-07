(() => {
  const root = document.querySelector('[data-moht-calendar="month"]');
  if (!root || !window.moht || typeof window.moht.fetchJson !== "function") return;

  const toggle = document.getElementById("mohtCalendarQuickPreview");
  const endpoint = root.getAttribute("data-endpoint") || "";
  const modalEl = document.getElementById("mohtCalendarDayModal");
  const modalBody = document.querySelector("[data-moht-calendar-modal-body]");
  const openDaily = document.querySelector("[data-moht-calendar-open-daily]");
  if (!toggle || !endpoint || !modalEl || !modalBody || !openDaily) return;

  const bsModal = new bootstrap.Modal(modalEl);

  const getDateFromHref = (href) => {
    try {
      const u = new URL(href, window.location.origin);
      const d = u.searchParams.get("date");
      return d && /^\d{4}-\d{2}-\d{2}$/.test(d) ? d : "";
    } catch {
      return "";
    }
  };

  root.addEventListener("click", async (e) => {
    const a = e.target && e.target.closest ? e.target.closest("a") : null;
    if (!a || !a.getAttribute) return;
    if (!a.classList.contains("stretched-link")) return;
    if (!toggle.checked) return;

    const href = a.getAttribute("href") || "";
    const date = getDateFromHref(href);
    if (!date) return;

    e.preventDefault();
    try {
      window.moht.setLoading(true);
      const data = await window.moht.fetchJson(`${endpoint}?action=day&date=${encodeURIComponent(date)}`);
      const patients = data.patients || [];
      modalBody.innerHTML = "";
      const header = document.createElement("div");
      header.className = "d-flex justify-content-between align-items-center mb-2";
      header.innerHTML = `<div class="fw-semibold">${String(data.date || date)}</div><span class="badge text-bg-secondary">${patients.length}</span>`;
      modalBody.appendChild(header);

      if (patients.length === 0) {
        modalBody.innerHTML += '<div class="text-muted">No due visits.</div>';
      } else {
        const list = document.createElement("div");
        list.className = "list-group list-group-flush";
        const basePath = window.moht && window.moht.basePath ? String(window.moht.basePath) : "";
        patients.forEach((p) => {
          const item = document.createElement("a");
          item.className = "list-group-item list-group-item-action";
          item.href = `${basePath}/patients/profile.php?id=${Number(p.id)}`;
          item.innerHTML = `<div class="fw-semibold">${String(p.full_name || "")}</div><div class="small text-muted">File: ${String(
            p.file_number || ""
          )}</div>`;
          list.appendChild(item);
        });
        modalBody.appendChild(list);
      }

      openDaily.setAttribute("href", href);
      bsModal.show();
    } catch (err) {
      window.moht.toast(err.message || "Failed to load day", "danger");
    } finally {
      window.moht.setLoading(false);
    }
  });
})();
