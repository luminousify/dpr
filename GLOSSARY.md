# DPR Injection Molding

Daily production recording, verification, machine monitoring, material supply tracking, and quality analytics for injection molding manufacturing.

## Production Recording & Verification

**DPR (Daily Production Report)**:
A shift-level production record capturing machine output, cycle times, defects, loss time, material lot, runner weight, and cutting tools for one machine run.
_Avoid_: Production log, shift ticket, job card

**Operator**:
A shop-floor worker who runs an injection molding machine and records production results for a shift.
_Avoid_: Worker, staff, end user

**Kanit (Kepala Unit)**:
A shift unit leader responsible for supervising operators on a line, verifying DPR entries, and tracking shift manpower.
_Avoid_: Foreman, team lead, line manager

**Kasie (Kepala Seksi)**:
A section head who performs final shift-level verification of DPR records after Kanit review.
_Avoid_: Department head, approver, supervisor

**Shift**:
One of the three daily production work windows (`1`, `2`, or `3`) paired with a crew group (`A`, `B`, or `C`).
_Avoid_: Slot, rotation, schedule block

**Lot Global**:
A deterministic production lot code derived from production date, machine number, and shift letter.
_Avoid_: Batch tag, serial code, tracking ID

**Verifikasi Kanit**:
Unit-leader confirmation that an individual DPR record is complete and accurate.
_Avoid_: First approval, unit sign-off, check 1

**Verifikasi Kasie**:
Section-head confirmation covering a date and shift batch of DPR records.
_Avoid_: Final sign-off, manager approval, check 2

## BOM, Machine & Cycle Metrics

**BOM (Bill of Materials)**:
A manufacturing recipe linking a finished product to its release materials, standard machine cycle time, and compatible machines.
_Avoid_: Formula, recipe, spec sheet

**Cavity**:
The number of product parts molded in a single injection machine shot.
_Avoid_: Mold count, impression count, multiplier

**Cycle Time Standar**:
The baseline seconds-per-shot target defined on a BOM or product master for production planning.
_Avoid_: Default CT, nominal cycle, base time

**Cycle Time Aktual**:
The observed seconds-per-shot achieved during a shift run.
_Avoid_: Real CT, measured time, live cycle

**Cycle Time Quotation**:
The quoted seconds-per-shot used as the commercial benchmark for target output and productivity ratios.
_Avoid_: Sales CT, estimate cycle, price CT

**NWT (Normal Working Time)**:
Scheduled regular shift operating hours before overtime.
_Avoid_: Base hours, shift duration, regular time

**OT (Overtime)**:
Additional shift operating hours worked beyond NWT.
_Avoid_: Extra time, extended shift, bonus hours

**Nett Production**:
Effective cycle time per shot calculated from productive running hours excluding Loss Time.
_Avoid_: Clean output, net speed, effective rate

**Gross Production**:
Overall cycle time per shot calculated across total shift hours including Loss Time.
_Avoid_: Total output, raw speed, gross rate

**Screen Monitoring**:
The live shift view showing running and idle injection machines, assigned products, and OK output against target.
_Avoid_: Live wallboard, machine board, status screen

**Production Plan Harian**:
The daily machine schedule coordinated across PPIC, Tooling/Mold (TM), and Quality Assurance (QA) before production runs.
_Avoid_: Daily schedule, work order list, planning sheet

## Quality, Loss Time & Material Flow

**Defect (NG)**:
Rejected parts counted by defect name and category during a production run.
_Avoid_: Scrap, reject, bad qty

**Loss Time (LT)**:
Non-productive machine downtime recorded by cause and category in hours (or minutes at shop-floor entry).
_Avoid_: Downtime, stop time, delay

**Target Loss Time**:
A monthly allowable loss-time percentage benchmark assigned per department (`bagian`).
_Avoid_: Downtime quota, LT budget, stop limit

**PPM (Parts Per Million)**:
The defect rate scaled to one million produced parts (`NG / (OK + NG) * 1,000,000`).
_Avoid_: Defect ratio, scrap rate, failure index

**F-Cost**:
The financial cost of internal production defects tracked against annual targets.
_Avoid_: Scrap cost, reject value, quality loss

**Release**:
Raw material consumption tied to a DPR run based on BOM release components and OK quantity.
_Avoid_: Material issue, BOM deduction, raw usage

**Runner**:
Leftover sprue and channel plastic weight generated during injection molding.
_Avoid_: Waste plastic, sprue scrap, trimmings

**Loss Purge**:
Plastic weight lost during machine purging and initial setup.
_Avoid_: Purge waste, startup scrap, flush loss

**Supply Material**:
Daily virgin and regrind resin issued to injection machines by material mixers, plus upper/lower stock bounds in Master Supply.
_Avoid_: Material feed, resin transfer, hopper refill

**Cutting Tool**:
A registered tooling item tracked by code and group when used during a DPR run.
_Avoid_: Blade, jig, fixture

## Offline Capture & Sync

**Antrean Sinkronisasi**:
The durable server-side staging queue that accepts operator DPR submissions quickly and drains them asynchronously into production records.
_Avoid_: Buffer table, upload spool, inbox

**Tinjauan Duplikat**:
The Kanit / Kasie review state for a queued DPR submission whose date, machine, shift, and BOM match an existing production record without explicit operator duplicate confirmation.
_Avoid_: Conflict list, double-entry hold, pending review
