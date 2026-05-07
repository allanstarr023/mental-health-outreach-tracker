export function calculateNextDueDate(visitDate, frequency) {
  if (typeof visitDate !== "string" || !/^\d{4}-\d{2}-\d{2}$/.test(visitDate)) {
    throw new Error("Invalid visitDate. Expected YYYY-MM-DD.");
  }

  const [yStr, mStr, dStr] = visitDate.split("-");
  const year = Number(yStr);
  const month = Number(mStr);
  const day = Number(dStr);

  if (!Number.isInteger(year) || !Number.isInteger(month) || !Number.isInteger(day)) {
    throw new Error("Invalid visitDate.");
  }

  const base = new Date(Date.UTC(year, month - 1, day));
  if (Number.isNaN(base.getTime())) {
    throw new Error("Invalid visitDate.");
  }

  const pad2 = (n) => String(n).padStart(2, "0");
  const formatYmdUtc = (dt) =>
    `${dt.getUTCFullYear()}-${pad2(dt.getUTCMonth() + 1)}-${pad2(dt.getUTCDate())}`;

  const addDaysUtc = (dt, days) => {
    const out = new Date(dt.getTime());
    out.setUTCDate(out.getUTCDate() + days);
    return out;
  };

  const addMonthsClampedUtc = (dt, monthsToAdd) => {
    const y = dt.getUTCFullYear();
    const m = dt.getUTCMonth() + 1;
    const d = dt.getUTCDate();

    let targetMonth = m + monthsToAdd;
    let targetYear = y;
    while (targetMonth > 12) {
      targetMonth -= 12;
      targetYear += 1;
    }
    while (targetMonth < 1) {
      targetMonth += 12;
      targetYear -= 1;
    }

    const daysInTargetMonth = new Date(Date.UTC(targetYear, targetMonth, 0)).getUTCDate();
    const clampedDay = Math.min(d, daysInTargetMonth);

    return new Date(Date.UTC(targetYear, targetMonth - 1, clampedDay));
  };

  if (frequency === "monthly") {
    return formatYmdUtc(addMonthsClampedUtc(base, 1));
  }
  if (frequency === "bi_weekly") {
    return formatYmdUtc(addDaysUtc(base, 14));
  }
  if (frequency === "tri_weekly") {
    return formatYmdUtc(addDaysUtc(base, 21));
  }

  throw new Error("Invalid frequency.");
}

