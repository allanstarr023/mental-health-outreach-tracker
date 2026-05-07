(() => {
  const calcBtn = document.querySelector("[data-moht-calc-next-due]");
  if (!window.moht || typeof window.moht.fetchJson !== "function") return;

  if (calcBtn) {
    calcBtn.addEventListener("click", async () => {
      const visitDate = document.querySelector('[data-moht="visit-date"]');
      const frequency = document.querySelector('[data-moht="frequency"]:checked') || document.querySelector('[data-moht="frequency"]');
      if (!visitDate || !frequency) return;
      try {
        const url = `${calcBtn.getAttribute("data-endpoint") || ""}?action=calc_next_due&visit_date=${encodeURIComponent(
          visitDate.value
        )}&frequency=${encodeURIComponent(frequency.value)}`;
        const data = await window.moht.fetchJson(url);
        const nextDue = document.querySelector('[data-moht="next-due"]');
        if (nextDue) nextDue.value = String(data.next_due_date || "");
      } catch (e) {
        window.moht.toast(e.message || "Failed to calculate", "danger");
      }
    });
  }

  const wirePatientSearch = () => {
    const input = document.querySelector('[data-moht="patient-search"]');
    const results = document.querySelector('[data-moht="patient-search-results"]');
    const select = document.querySelector('select[name="patient_id"]');
    if (!input || !results || !select) return;
    const endpoint = input.getAttribute("data-endpoint") || "";
    if (!endpoint) return;

    let timer = null;
    const clear = () => {
      results.innerHTML = "";
    };

    const render = (items) => {
      results.innerHTML = "";
      if (!items || items.length === 0) {
        results.innerHTML = '<div class="text-muted small">No matches.</div>';
        return;
      }
      const list = document.createElement("div");
      list.className = "list-group";
      items.forEach((p) => {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "list-group-item list-group-item-action";
        btn.innerHTML = `<div class="fw-semibold">${String(p.full_name || "")}</div><div class="small text-muted">File: ${String(
          p.file_number || ""
        )}</div>`;
        btn.addEventListener("click", () => {
          const id = String(p.id || "");
          select.value = id;
          select.dispatchEvent(new Event("change", { bubbles: true }));
          input.value = `${String(p.full_name || "")} (File ${String(p.file_number || "")})`;
          clear();
        });
        list.appendChild(btn);
      });
      results.appendChild(list);
    };

    const doSearch = async () => {
      const q = String(input.value || "").trim();
      if (q.length < 2) {
        clear();
        return;
      }
      try {
        const url = `${endpoint}?action=search&q=${encodeURIComponent(q)}`;
        const data = await window.moht.fetchJson(url);
        render(data.patients || []);
      } catch (e) {
        window.moht.toast(e.message || "Patient search failed", "danger");
      }
    };

    input.addEventListener("input", () => {
      if (timer) window.clearTimeout(timer);
      timer = window.setTimeout(doSearch, 250);
    });
  };

  const wireApiVisitSubmit = () => {
    const form = document.querySelector('[data-moht="log-visit-form"]');
    if (!form) return;
    const endpoint = form.getAttribute("data-endpoint") || "";
    if (!endpoint) return;

    form.addEventListener("submit", async (e) => {
      if (!form.checkValidity()) return;
      e.preventDefault();

      const patientId = Number((form.querySelector('select[name="patient_id"]') || {}).value || 0);
      const visitDate = String((form.querySelector('input[name="visit_date"]') || {}).value || "");
      const medication = String((form.querySelector('input[name="medication"]') || {}).value || "");
      const freqEl = form.querySelector('input[name="frequency"]:checked') || form.querySelector('select[name="frequency"]');
      const frequency = freqEl ? String(freqEl.value || "") : "";
      const mental = String((form.querySelector('textarea[name="mental_state_notes"]') || {}).value || "");
      const general = String((form.querySelector('textarea[name="general_notes"]') || {}).value || "");
      const returnTo = String(form.getAttribute("data-return") || "profile");
      const returnDate = String(form.getAttribute("data-return-date") || "");

      try {
        window.moht.setLoading(true);
        await window.moht.fetchJson(endpoint, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            patient_id: patientId,
            visit_date: visitDate,
            medication_administered: medication,
            frequency,
            mental_state_notes: mental,
            general_notes: general,
          }),
        });

        if (returnTo === "daily" && /^\d{4}-\d{2}-\d{2}$/.test(returnDate)) {
          window.location.href = `${window.moht.basePath}/calendar/daily.php?date=${encodeURIComponent(returnDate)}`;
          return;
        }
        window.location.href = `${window.moht.basePath}/patients/profile.php?id=${encodeURIComponent(String(patientId))}`;
      } catch (err) {
        window.moht.toast(err.message || "Failed to save visit", "danger");
      } finally {
        window.moht.setLoading(false);
      }
    });
  };

  const boot = () => {
    wirePatientSearch();
    wireApiVisitSubmit();
  };
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();
