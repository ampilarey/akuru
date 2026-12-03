<?php

// route('name') calls whose name is registered by no route.
// Each throws RouteNotFoundException the moment its call site is reached.
// Both sit in code nothing currently calls — verified, not assumed — so they
// are latent rather than live. Baseline may only shrink; never add to it.
// Baseline count: 0

return [
    // (F5 deleted RecitationPracticeController, which held the other two
    // entries: it read the Qur'an dataset, was routed nowhere, and the engine
    // covers recitation through `teach.recitations.*`.)

    // (NEXT_WORK_PLAN H1, 2026-12-03, deleted the last two: EventRegistration's
    // QR url builder and MediaGallery's url accessor, both read by nothing.)
];
