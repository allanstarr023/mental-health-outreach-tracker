import { calculateNextDueDate } from "./dueDateService.js";

function assertEqual(actual, expected, message) {
  if (actual !== expected) {
    throw new Error(`${message}\nExpected: ${expected}\nActual:   ${actual}`);
  }
}

function assertThrows(fn, message) {
  let threw = false;
  try {
    fn();
  } catch {
    threw = true;
  }
  if (!threw) {
    throw new Error(message);
  }
}

function run() {
  assertEqual(
    calculateNextDueDate("2026-05-06", "bi_weekly"),
    "2026-05-20",
    "bi_weekly adds 14 days"
  );

  assertEqual(
    calculateNextDueDate("2026-05-06", "tri_weekly"),
    "2026-05-27",
    "tri_weekly adds 21 days"
  );

  assertEqual(
    calculateNextDueDate("2026-01-15", "monthly"),
    "2026-02-15",
    "monthly adds 1 calendar month"
  );

  assertEqual(
    calculateNextDueDate("2026-01-31", "monthly"),
    "2026-02-28",
    "monthly clamps day for shorter month"
  );

  assertEqual(
    calculateNextDueDate("2024-01-31", "monthly"),
    "2024-02-29",
    "monthly clamps correctly on leap year"
  );

  assertEqual(
    calculateNextDueDate("2026-12-25", "bi_weekly"),
    "2027-01-08",
    "adds days across year boundary"
  );

  assertThrows(
    () => calculateNextDueDate("2026-13-01", "monthly"),
    "Invalid month must throw"
  );

  assertThrows(
    () => calculateNextDueDate("bad-date", "monthly"),
    "Invalid date format must throw"
  );

  assertThrows(
    () => calculateNextDueDate("2026-05-06", "weekly"),
    "Invalid frequency must throw"
  );

  return { passed: 9 };
}

try {
  const result = run();
  console.log("[dueDateService.test] PASS", result);
} catch (e) {
  console.error("[dueDateService.test] FAIL", e);
  throw e;
}

