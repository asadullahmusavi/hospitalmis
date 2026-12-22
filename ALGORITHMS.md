# Calculation and processing rules

## Payroll

Implemented in [Payroll.php](src/Payroll.php), [Expenses.php](src/Expenses.php) and the [schema](database/schema.sql). Calendar months use Kabul time. Monetary amounts are whole AFN.

1. **Shift aggregation** sums the difference between each completed clock-out and clock-in per employee. Open present shifts block payment.
2. **Capped proration** computes salary × min(worked seconds, scheduled seconds) / scheduled seconds. The initial target of 176 hours is editable.
3. **Collection attribution** joins each treatment payment to the visit's dentist, groups by dentist and uses payment time. An unpaid bill earns no commission.
4. **Fixed-point commission** stores a percentage as hundredths of a percent. Multiply collections by this rate and divide by 10,000. Salary and commission independently round half up by adding half the divisor before integer division.
5. **Net pay** adds earned salary, commission and bonus, then subtracts deductions. Zero or negative balances require review.
6. **Payment validation** locks the employee and recalculates the month. A changed total, incomplete month or prior payslip prevents payment. A unique dentist and month pair prevents assigning the same monthly collections twice.
7. **Atomic posting** saves the expense and payslip in one transaction. Reprints use saved earnings, hours and collections even after attendance changes.

Example from the integration test. An employee works 8 of 160 hours on a 20,000 AFN salary. Payments of 900 and 600 AFN at 12.50% yield 188 AFN commission. With a 100 AFN bonus and a 50 AFN deduction, net pay is 1,238 AFN.

## Inventory and checkout

Implemented in [Inventory.php](src/Inventory.php), [the register](public/js/operations.js) and [inventory view](src/Views/inventory.php).

8. **Expiry classification** separates past dates, batches expiring today through 30 days ahead, and other usable batches. Undated stock stays eligible.
9. **Reorder detection** compares total usable units against the inclusive minimum and distinguishes zero availability.
10. **Batch valuation** sums quantity × purchase cost over usable batches.
11. **First expiry, first out** takes the lesser of remaining demand and available units from each eligible batch, ordered by expiry then batch ID. Undated batches come last.
12. **Ordered locking** sorts cart product IDs numerically before locking rows to reduce conflicting lock order between cashiers.
13. **Cart reconciliation** reprices items from the database and checks availability and expected total before writing any sale.
14. **Duplicate submission protection** uses a unique checkout key. The sale, lot decrements and movement log commit or roll back together.
15. **Conditional stock removal** updates a batch only if enough units remain, then logs the quantity change, operator and reason.
16. **Combined search** intersects text, category and availability filters. Enter adds only a unique enabled match.

## Reporting

See [FinancialReport.php](src/FinancialReport.php), [ReportPeriod.php](src/ReportPeriod.php) and [table filters](public/js/workflow.js).

17. **Half-open date ranges** include the first day and stop at midnight after the final day. Editing a crossed date moves the opposite bound to the chosen day.
18. **Receipt grouping** collects batch movements by sale ID. Filtering sums visible sale amounts once per receipt, even if one product came from several lots.
19. **Cash-flow aggregation** groups treatment payments, POS receipts and non-voided expenses by event date. Net cash flow equals both receipt streams minus spending. Treatment fees are reported separately by service date.
20. **Trend bucketing** aggregates daily amounts into at most twelve time buckets for charting while preserving period totals.
