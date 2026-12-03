<?php

// PHASE_0_CHECKLIST §0.5 rule 4, second half: "Controllers … have no
// `private function` business logic (heuristic: max method length) — enforce on
// NEW controllers only at first; legacy controllers get a baseline ignore-list
// that may only shrink."
//
// ROADMAP §6 lists "thin controllers" as a CI-blocking gate and SPEC §41 names
// it as one of four things the architecture suite must fail on. The DB-facade
// half shipped; this half never did.
//
// Threshold is 36 **lines of code** — comments stripped, blank lines not
// counted — which is the 95th percentile of the 1116 controller methods in the
// codebase (median 11, p90 26). It is a heuristic for "this method is doing
// work an Action should own", not a style rule.
//
// The first version of this gate counted the raw span and failed a change whose
// only addition was a two-line comment. See the test docblock: a check that
// cannot tell documentation from instruction punishes writing the explanation
// down.
//
// **The recorded number is the method's current code length, and it may only go
// down.** A baselined method that grows fails too — otherwise a 40-line method
// could quietly become 300 and stay "known".
//
// Count: 0 — emptied by NEXT_WORK_PLAN H6a–d (2026-12-03). Keep it empty.

return [
];
