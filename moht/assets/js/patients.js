(() => {
  const form = document.querySelector('[data-moht="patients-search-form"]');
  if (!form) return;

  const input = form.querySelector('input[name="q"]');
  const results = document.querySelector('[data-moht="patients-live-results"]');
  if (!input || !results || !window.moht || typeof window.moht.fetchJson !== "function") return;

  let timer = null;
  const render = (items) => {
    results.innerHTML = "";
    if (!items || items.length === 0) {
      results.innerHTML = '<div class="text-muted">No matches.</div>';
      return;
    }
    const ul = document.createElement("div");
    ul.className = "list-group";
    items.forEach((p) => {
      const a = document.createElement("a");
      a.className = "list-group-item list-group-item-action";
      a.href = String(p.profile_url || "#");
      a.innerHTML = `<div class="d-flex justify-content-between align-items-start gap-2"><div><div class="fw-semibold">${String(p.full_name || "")}</div><div class="small text-muted">File: ${String(p.file_number || "")}</div></div><div class="small text-muted">${String(p.next_due_date || "")}</div></div>`;
      ul.appendChild(a);
    });
    results.appendChild(ul);
  };

  const search = async () => {
    const q = String(input.value || "").trim();
    if (q.length < 2) {
      results.innerHTML = "";
      return;
    }
    try {
      const url = `${form.getAttribute("data-endpoint") || ""}?action=search&q=${encodeURIComponent(q)}`;
      const data = await window.moht.fetchJson(url);
      render(data.patients || []);
    } catch (e) {
      window.moht.toast(e.message || "Search failed", "danger");
    }
  };

  input.addEventListener("input", () => {
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(search, 250);
  });
})();
