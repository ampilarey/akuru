<?php

// CLAUDE.md "Phone-first" and docs/MOBILE_FIRST.md — see
// tests/Architecture/PhoneFirstStylesTest.php.
//
// Desktop-first CSS: each file's count of `@media (max-width: …)` rules, the
// sign of a desk layout patched for phones afterwards. A count may only go
// DOWN: rewrite the rule phone-first (the phone layout as the default, the
// wider one under `min-width`) and lower or delete its line. Total: 12 in 6
// files (2026-10-20; the home page rewritten phone-first, STATUS §5tc).

return [
    'resources/css/app.css' => 2,
    'resources/views/public/layouts/public.blade.php' => 1,
];
