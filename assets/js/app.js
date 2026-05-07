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
  if (frequency === "bi-weekly") return mohtFormatYmd(mohtAddDays(base, 14));
  if (frequency === "tri-weekly") return mohtFormatYmd(mohtAddDays(base, 21));
  return "";
}

function mohtWireNextDueAutoCalc() {
  const visitDate = document.querySelector('[data-moht="visit-date"]');
  const frequency = document.querySelector('[data-moht="frequency"]');
  const nextDue = document.querySelector('[data-moht="next-due"]');
  if (!visitDate || !frequency || !nextDue) return;

  const update = () => {
    const value = mohtCalcNextDue(visitDate.value, frequency.value);
    nextDue.value = value;
  };

  visitDate.addEventListener("input", update);
  frequency.addEventListener("change", update);
  update();
}

document.addEventListener("DOMContentLoaded", () => {
  mohtWireNextDueAutoCalc();
});

