<?php

/*
 * ST4 (admin audit 2026-11-27, STATUS §5uw): the business settings the
 * office may change from a screen, per product. Each was readable only in
 * `.env`, so changing a loan's length or a commission meant the server.
 *
 * A knob names the config key it sets; `OfficeKnobs` lays the office's
 * value over the deploy's at boot, so every existing `config()` reader
 * sees it and no reader changes. What the deploy carries stays the
 * default, shown beside each field. Secrets, server paths and anything a
 * wrong value could break the site with stay in `.env`.
 *
 * product => [office (the product's own office: href and its menu label),
 *   gate (an ability), groups =>
 *   [group => [knob => [config, type, min?, max?, at_most? (another knob of the group)]]]]
 * Types: int, decimal, bool, text (max = characters), url (empty, a path
 * on this site, or an http(s) address). Phrases: resources/lang/<locale>/knobs.php.
 */
return [
    'lending' => [
        'office' => ['href' => '/admin/lending', 'nav' => 'lending_office'],
        'gate' => 'bookshop.manage',
        'groups' => [
            'loans' => [
                'default_days' => ['config' => 'lending.default_days', 'type' => 'int', 'min' => 1, 'max' => 365, 'at_most' => 'max_days'],
                'max_days' => ['config' => 'lending.max_days', 'type' => 'int', 'min' => 1, 'max' => 365],
                'max_books' => ['config' => 'lending.max_books', 'type' => 'int', 'min' => 1, 'max' => 1000],
                'free_taken_days' => ['config' => 'lending.free.taken_days', 'type' => 'int', 'min' => 0, 'max' => 365],
            ],
            'notices' => [
                'remind_days_before' => ['config' => 'lending.reminders.days_before', 'type' => 'int', 'min' => 0, 'max' => 30],
                'notices_email' => ['config' => 'lending.notices.email', 'type' => 'bool'],
                'notices_sms' => ['config' => 'lending.notices.sms', 'type' => 'bool'],
            ],
        ],
    ],
    'wallet' => [
        'office' => ['href' => '/admin/commerce', 'nav' => 'commerce'],
        'gate' => 'commerce.manage',
        'groups' => [
            'alerts' => [
                'alert_credit_at' => ['config' => 'commerce.wallet.alert_credit_at', 'type' => 'decimal', 'min' => 0, 'max' => 1000000],
            ],
        ],
    ],
    // ST4b: the Bookstore's own rules, for whoever runs the Bookstore office.
    'bookstore' => [
        'office' => ['href' => '/admin/bookshop', 'nav' => 'bookshop'],
        'gate' => 'bookshop.manage',
        'groups' => [
            'checkout' => [
                'reservation_minutes' => ['config' => 'bookshop.checkout.reservation_minutes', 'type' => 'int', 'min' => 5, 'max' => 1440],
                'cart_reminders' => ['config' => 'bookshop.cart_reminders.enabled', 'type' => 'bool'],
            ],
            'reviews' => [
                'reviews_premoderate' => ['config' => 'bookshop.reviews.premoderate', 'type' => 'bool'],
            ],
        ],
    ],
    // ST4b: commission, payouts, tax and where bank transfers go — the system admin's alone.
    'bookstore_money' => [
        'office' => ['href' => '/admin/bookshop', 'nav' => 'bookshop'],
        'gate' => 'bookshop.manage',
        'groups' => [
            'commission' => [
                'default_commission_rate' => ['config' => 'bookshop.default_commission_rate', 'type' => 'decimal', 'min' => 0, 'max' => 50],
                'payouts_enabled' => ['config' => 'bookshop.money.payouts_enabled', 'type' => 'bool'],
                'min_payout' => ['config' => 'bookshop.money.min_payout', 'type' => 'decimal', 'min' => 0, 'max' => 100000],
            ],
            'tax' => [
                'tax_standard' => ['config' => 'bookshop.tax.rates.standard', 'type' => 'decimal', 'min' => 0, 'max' => 50],
                'commission_tax_rate' => ['config' => 'bookshop.money.commission_tax_rate', 'type' => 'decimal', 'min' => 0, 'max' => 50],
                'issuer_gst_registered' => ['config' => 'bookshop.money.issuer_gst_registered', 'type' => 'bool'],
                'issuer_name' => ['config' => 'bookshop.money.issuer_name', 'type' => 'text', 'min' => 1, 'max' => 120],
                'issuer_tin' => ['config' => 'bookshop.money.issuer_tin', 'type' => 'text', 'max' => 40],
            ],
            'bank' => [
                'bank_name' => ['config' => 'bookshop.bank_transfer.bank', 'type' => 'text', 'min' => 1, 'max' => 120],
                'bank_account_name' => ['config' => 'bookshop.bank_transfer.account_name', 'type' => 'text', 'min' => 1, 'max' => 120],
                'bank_account_number' => ['config' => 'bookshop.bank_transfer.account_number', 'type' => 'text', 'max' => 40],
            ],
        ],
    ],
    // ST4b: student blogs. Tips and rewards are on the Library's own settings page.
    'blogs' => [
        'office' => ['href' => '/admin/library/blog-insights', 'nav' => 'blogs_office'],
        'gate' => 'library.manage',
        'groups' => [
            'students' => [
                'teacher_review' => ['config' => 'library.blog.teacher_review', 'type' => 'bool'],
                'posts_per_week' => ['config' => 'library.blog.posts_per_week', 'type' => 'int', 'min' => 1, 'max' => 50],
                'guidelines_url' => ['config' => 'library.blog.guidelines_url', 'type' => 'url', 'max' => 255],
            ],
        ],
    ],
    // Akuru Curriculum S7 (CURRICULUM_BUILD_SPEC §11): the writing assistant —
    // one master switch, one per feature, all off; the models each provider
    // runs. The key and the provider are on the assistant screen, encrypted.
    'curriculum' => [
        'office' => ['href' => '/admin/curriculum/assistant', 'nav' => 'curriculum_assistant'],
        'gate' => 'super_admin',
        'groups' => [
            'assistant' => [
                'enabled' => ['config' => 'curriculum.assistant.enabled', 'type' => 'bool'],
                'feature_import' => ['config' => 'curriculum.assistant.features.import', 'type' => 'bool'],
                'feature_draft' => ['config' => 'curriculum.assistant.features.draft', 'type' => 'bool'],
                'feature_improve' => ['config' => 'curriculum.assistant.features.improve', 'type' => 'bool'],
                'feature_check' => ['config' => 'curriculum.assistant.features.check', 'type' => 'bool'],
                'feature_translate' => ['config' => 'curriculum.assistant.features.translate', 'type' => 'bool'],
                'feature_consistency' => ['config' => 'curriculum.assistant.features.consistency', 'type' => 'bool'],
            ],
            // S10: prices, all empty and off until the office sets them.
            'prices' => [
                'billing_enabled' => ['config' => 'curriculum.billing.enabled', 'type' => 'bool'],
                'price_course_year' => ['config' => 'curriculum.billing.price_course_year', 'type' => 'decimal', 'min' => 0, 'max' => 1000000],
                'allowance_tokens' => ['config' => 'curriculum.billing.allowance_tokens', 'type' => 'int', 'min' => 0, 'max' => 100000000],
                'topup_price' => ['config' => 'curriculum.billing.topup_price', 'type' => 'decimal', 'min' => 0, 'max' => 1000000],
                'topup_tokens' => ['config' => 'curriculum.billing.topup_tokens', 'type' => 'int', 'min' => 0, 'max' => 100000000],
            ],
            'signup' => [
                'signup_enabled' => ['config' => 'curriculum.billing.signup_enabled', 'type' => 'bool'],
            ],
            'models' => [
                'model_claude' => ['config' => 'curriculum.assistant.models.claude', 'type' => 'text', 'min' => 1, 'max' => 80],
                'model_gemini' => ['config' => 'curriculum.assistant.models.gemini', 'type' => 'text', 'min' => 1, 'max' => 80],
            ],
        ],
    ],
];
