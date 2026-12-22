# Calculation and processing rules

## Payroll

Implemented in [Payroll.php](src/Payroll.php), [Expenses.php](src/Expenses.php) and the [schema](database/schema.sql). Calendar months use Kabul time. Monetary amounts are whole AFN.

1. **Shift aggregation** sums the difference between each completed clock-out and clock-in per employee. Open present shifts block payment.
2. **Capped proration** computes salary × min(worked seconds + credited leave seconds, scheduled seconds) / scheduled seconds. The initial target of 176 hours is editable.
3. **Collection attribution** joins each treatment payment to the visit's dentist, groups by dentist and uses payment time. An unpaid bill earns no commission.
4. **Fixed-point commission** stores a percentage as hundredths of a percent. Multiply collections by this rate and divide by 10,000. Salary and commission independently round half up by adding half the divisor before integer division.
5. **Net pay** adds earned salary, overtime, commission and bonus, then subtracts deductions. Zero or negative balances require review.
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
19. **Cash-flow aggregation** groups treatment payments, POS receipts and non-voided expenses by event date. Net cash flow equals both receipt streams minus spending and POS refunds. Treatment fees are reported separately by service date.
20. **Trend bucketing** aggregates daily amounts into at most twelve time buckets for charting while preserving period totals.

## Leave, overtime and supplier balances

21. **Leave credit** uses the smaller of recorded leave days and the monthly allowance, scaled by hours per day. Credit cannot exceed the gap to scheduled hours.
22. **Shortfall deduction** is the salary less the rounded earned base. This shows exactly how much was withheld without charging absences twice.
23. **Overtime** multiplies actual seconds above target by salary and the configured percentage, then divides by target seconds × 100 with half-up rounding. A 1,600 AFN salary, 16-hour target and 20 hours worked at 150% yield 600 AFN overtime.
24. **Invoice matching** verifies the sum of quantity × cost against the reviewed total and commits the invoice, lots and movement rows atomically.
25. **Installment reconciliation** locks the invoice before subtracting prior payments from its total. A payment must be positive, have a unique submission key and fit within the remaining balance.
26. **Return reconciliation** locks a sold batch movement, subtracts prior returns and applies the original unit price to eligible units. Expired lots cannot receive returned stock.
27. **Margin calculation** subtracts refunds and net batch costs from gross sales. Restocked units reverse the cost of sales. Discarded units retain their original cost.
28. **Payables aging** subtracts installments through the report end date from invoices received by then. Group balances by days past due, with separate current, 1–30, 31–60 and 61+ day buckets.
29. **Period comparison** subtracts the immediately preceding equal-length period from each current total, using calendar days in Kabul.

Implementation is in [Payroll](src/Payroll.php), [Purchasing](src/Purchasing.php), [Returns](src/Returns.php) and [FinancialReport](src/FinancialReport.php).

## Dashboard and interactive models

30. **Calendar series completion** builds fourteen Kabul date keys, groups activity in SQL and fills dates without events with zeros. The seven-day change subtracts the total for the prior seven days.
31. **Queue distribution** classifies appointments by status and arrival or seating timestamps. Cumulative percentages define non-overlapping chart arcs. Cancellations are counted separately. Empty queues use a neutral ring.
32. **Longest waiting time** finds the maximum elapsed whole minutes among checked-in visits still waiting, clamping negative values at zero.
33. **Dashboard refresh** schedules a single request at a time, pauses for background tabs and dialogs, cancels timed-out requests and checks the list signature before prompting a reload.
34. **Parametric surface generation** samples rings around tooth crowns, tapered roots and jaw arcs. The implant thread uses a periodic radial offset whose phase follows both angle and axial position.
35. **Depth-buffer rendering** projects the rotated mesh, rejects back-facing triangles and interpolates depth and illumination across each visible triangle. The nearest surface wins at each pixel.
36. **Adaptive resolution** uses fewer triangles and a smaller pixel buffer while dragging or playing. At rest the renderer restores detail and computes local occlusion from neighboring depths.
37. **Component highlighting** associates separate meshes with viewer controls. Selecting a part overrides its material while preserving depth and lighting.

See [Dashboard](src/Dashboard.php), [live refresh](public/js/dashboard.js), [models](public/js/models.js), [studio](public/js/studio.js) and [renderer](public/js/renderer.js).

38. **Arch transformation** maps each tooth into jaw coordinates, reverses lower-arch triangle winding and caches the meshes for subsequent frames.
39. **Depth-buffer picking** uses the visible tooth ID under the pointer. The renderer clears stale IDs before each frame, including after rotation.
40. **Transactional deduplication** stores a unique submission key with each studio entry. If the same submission arrives twice, the database rolls back the second plan and its tooth links.
41. **Receivables aging** subtracts receipts through the report cutoff from each eligible treatment fee, then groups positive balances by days since the visit.
42. **Cumulative cash flow** accumulates receipts minus outflows from zero and scales the plot using both extrema so negative values stay visible.
43. **Service shares** sort billed fees by amount and convert successive proportions to non-overlapping arcs. A zero total produces an empty ring.
