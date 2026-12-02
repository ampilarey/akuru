<?php

/**
 * Every route reachable without an `auth` middleware, and why that is
 * deliberate.
 *
 * See `tests/Architecture/PublicRoutesAreDeclaredTest.php`. **This list may
 * only shrink.**
 *
 * ## Why this exists
 *
 * 123 of the app's 878 routes need no session. That is not surprising for a
 * school with a public website, a public admissions funnel and a payment
 * gateway calling back — but until this list, **no one had ever had to say
 * which, or why**, and a route joining the public set looked exactly like a
 * route that always belonged there.
 *
 * `payments/bml/return` is the case that argued for it. Middleware `['web']`
 * and nothing else, a comment promising it "ignores return URL state
 * entirely", and a query parameter that chose which transaction the
 * server-side check verified. Replaying any completed transaction id
 * confirmed a payment nobody paid for (#362).
 *
 * ## The four kinds, and the one that hides things
 *
 *  - **Public content** — anonymous readers are the audience.
 *  - **Verified by protocol** — a signature or a server-side check stands in
 *    for a session. Webhooks.
 *  - **Authentication itself** — necessarily reachable before a session
 *    exists; throttled instead.
 *  - **Guarded in the handler** — the dangerous one. The route is public and
 *    the safety is an `abort_unless($request->user(), 403)` several files
 *    away, so nothing in a route listing reveals it. 18 routes are like this.
 *    They are fine; the point is that being fine is invisible, and that is
 *    exactly how the payment bug stayed hidden.
 *
 * ## A correction to this file, made the day after it shipped
 *
 * These reasons were first generated per category and then checked one at a
 * time, and **five of them were wrong or misleading**, which is the same
 * mistake `RawHtmlRendersAreDeclaredTest` was strengthened over the day
 * before: a declaration that asserts safety instead of naming a mechanism.
 *
 * The worst was `payments/return/{payment}`, filed as *"platform route with no
 * per-person data"*. It writes `bml_transaction_id` from the query string and
 * calls `finalizeByReference` — the #362 pattern exactly, and reachable by
 * walking integer ids rather than guessing a merchant reference. A reason
 * written from a route's neighbourhood rather than from its handler is worth
 * less than no reason at all, because it stops the next person looking.
 *
 * ## Not listed: Inertia's devtools
 *
 * `_inertia/devtools/entries` shows up in `php artisan route:list` on a
 * developer machine and **not** in the test environment, because the package
 * registers it outside production. That is the right answer and it is worth
 * knowing rather than assuming: a debug endpoint on the public site would be
 * a real exposure, and this gate checking the *registered* routes rather than
 * a CLI listing is what shows the difference.
 *
 * @return array<string, string>
 */
return [

    // --- Marketing and content — anonymous readers are the audience --------
    'GET /' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET about' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET achievements' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET admissions' => 'Public site content. No per-person data; nothing here reads the session.',
    'POST admissions' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET admissions/thanks' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET apply' => 'Public site content. No per-person data; nothing here reads the session.',
    'POST apply' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET articles' => 'A permanent redirect to the Digital Library\'s article shelf (R2). No per-person data.',
    'GET articles/{slug}' => 'Answers 410 Gone (R2): articles live in the Digital Library and none was ever published at this address.',
    'GET careers' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET contact' => 'Public site content. No per-person data; nothing here reads the session.',
    'POST contact' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET courses' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET courses/{course}' => 'Public site content. No per-person data; nothing here reads the session.',
    'POST courses/{course}/syllabus' => 'Public site content. No per-person data; nothing here reads the session.',
    'POST courses/{course}/waitlist' => 'Public site content. No per-person data; nothing here reads the session.',
    'POST daily/sms-opt-out' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET daily/unsubscribe/{token}' => 'THE TOKEN IS THE CREDENTIAL. Acts on one subscriber\'s row and must work from an SMS or email with no login — that is what one-click unsubscribe means. Returns only the channel, and 404s on an unknown token.',
    'GET daily/{type}' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET daily/{type}/{date}' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET daily/{type}/{date}/card.png' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET events' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET events/{event}' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET events/{event}/calendar.ics' => 'Public site content. No per-person data; nothing here reads the session.',
    'POST events/{event}/register' => 'Public site content. No per-person data; nothing here reads the session.',
    'POST funnel-events' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET gallery' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET gallery/{gallery}' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET instructors/{slug}' => 'A named person\'s public profile — deliberately about someone, published for that purpose. Not session data.',
    'GET library' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET library/authors/{slug}' => 'A named writer\'s public author page — deliberately about someone, published for that purpose (LIBRARY_PLAN §8.7). Only active writers and only their published items.',
    'GET library/export' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET library/blogs/feed' => 'Public site content (BLOG_PLAN BL4): RSS of the latest published blog posts. Titles and plain-text excerpts, XML-escaped; nothing reads the session.',
    'GET library/authors/{slug}/feed' => 'Public site content (BLOG_PLAN BL4): one active blog\'s RSS — its published posts only, XML-escaped. Nothing reads the session.',
    'POST library/authors/{slug}/follow' => 'Guarded in the handler (BLOG_PLAN BL4): BlogFollowController::follow sends a guest to sign in, and FollowBlogAction refuses a writer following themselves; it changes only the signed-in reader\'s own follow. Throttled.',
    'POST library/posts/{item}/comments' => 'Guarded in the handler (BLOG_PLAN BL5): BlogCommentController::store sends a guest to sign in; PostCommentAction takes a comment only on a published post whose blog is open to comments (never an under-13\'s), replies only from the blog\'s owner, and stores every one as pending for the office. Throttled.',
    'POST library/comments/{comment}/report' => 'Guarded in the handler (BLOG_PLAN BL5): BlogCommentController::report sends a guest to sign in; a signed-in reader may only take a published comment off the page for the office to decide. Throttled.',
    'POST library/authors/{slug}/tip' => 'Guarded in the handler (BLOG_PLAN BL6a): BlogTipController::store sends a guest to sign in; StartTipAction takes a tip only to an active blog with tips on, never to oneself, of a preset amount. Money (#362): the tip is paid and earns only on BML\'s webhook (RecordTipOnPaymentConfirmed) or a wallet debit in one transaction; the return URL grants nothing. Throttled; customer_password.',
    'GET library/blogs' => 'Public site content (BLOG_PLAN BL2b): the latest published blog posts and the blogs that wrote them. Only what the office published; a student shown by pen name. Nothing here reads the session.',
    'GET library/promotions' => 'Public site content (B4, LIBRARY_PLAN §8.5): the offers running now and what they cover. No per-person data; nothing here reads the session.',
    'GET news' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET news/{post}' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET page/{slug}' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET prayer-times' => 'Public site content. No per-person data; nothing here reads the session.',
    'POST prayer-times/sms-opt-out' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET privacy' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET refunds' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET research' => 'A permanent redirect to the Digital Library\'s research shelf (R2). No per-person data.',
    'GET shop' => 'The public bookshop (BOOKSHOP_PLAN B1b): products for sale, filtered from the query string. Since B7 the home reads the session for the visitor\'s own recently viewed products and nothing else; no other person\'s data.',
    'POST shop/book-lists/{vendor}/{list}' => 'Add a school book list to the visitor\'s own cart (STATUS §5lc); a guest\'s cart by session token, like POST shop/cart. Scoped to the caller\'s basket by construction; throttled. No other person\'s data.',
    'GET shop/brand/{slug}' => 'A brand\'s page (STATUS §5lh): its products for sale, from every shop. Public catalogue content only. No per-person data.',
    'GET shop/compare' => 'Compare products (STATUS §5li): the products this device chose, side by side, from its own session. Public catalogue content only.',
    'GET shop/r/{code}' => 'A share link (STATUS §5ln): keeps the code on this visit and goes on to the store; throttled. Pays nothing — credit is decided at a first order, off unless the office turns it on.',
    'POST shop/compare/{slug}' => 'Add a product to this device\'s comparison, or take it out (STATUS §5li). The session\'s own list only; throttled. No per-person data.',
    'GET shop/track' => 'Track an order without signing in (STATUS §5lj): only with its number AND the phone it is going to; shows status, steps, tracking note and item titles — never the address, name, money or messages. Throttled at 10 a minute against guessing.',
    'GET shop/deals' => 'The public deals page (STATUS §5lb): products of active shops on a timed sale now. Public catalogue content only. No per-person data.',
    'GET shop/used' => 'Old and used books (STATUS §5mr): products of active shops whose condition is not new. Public catalogue content only. No per-person data.',
    'GET free-items' => 'Free items (LENDING_AND_USED_BOOKS_PLAN L5): give-aways of active, ID-checked lenders — free now, reserved, and taken in the last 30 days. The giver\'s display name and island only; never a phone, email or who took it.',
    'GET lending' => 'Books to borrow (LENDING_AND_USED_BOOKS_PLAN L1, STATUS §5ms): books of active lenders whose ID card the office has checked. Shows the lender\'s chosen display name and island, never their phone, email or legal name.',
    'GET lending/{slug}' => 'One book to borrow (L1). The same shelf gate as the list; a paused, removed or unchecked lender\'s book is a 404. The lender\'s display name and island only; the request form is for signed-in people and posts to a signed-in route.',
    'GET shop/export' => 'The public bookshop listing as CSV (every listing gets one). Only what the page shows. No per-person data.',
    'GET shop/products/{slug}' => 'A product for sale. Drafts, archived products and suspended vendors\' products are a 404. The vendor\'s contact details are deliberately not shown. Since B7 it reads the session for the visitor\'s own recently viewed list, and, when signed in, only their own wishlist and back-in-stock state; published reviews show a first name and initial only.',
    'GET shop/newsletter/unsubscribe/{token}' => 'BOOKSHOP_PLAN B9c: the unsubscribe page a shop links in its newsletter emails. Verified by token: the 48-character token is the whole of the right, and the page shows only that address and the shop; unknown tokens 404.',
    'POST shop/newsletter/unsubscribe/{token}' => 'B9c: the confirm button on that page (a mail scanner opening the link unsubscribes nobody). Verified by the same token; throttled.',
    'GET shop/r/{token}' => 'COMMERCE_PARITY_PLAN P8: the receipt a paid checkout\'s SMS and email link to. Verified by token: 16 random characters are the whole of the right; an unpaid checkout or unknown token 404s; it shows what a paper receipt shows, never the address, phone or messages. Throttled, never writes.',
    'GET shop/sms/stop/{token}' => 'COMMERCE_PARITY_PLAN P7b: the stop page every SMS offer links to. Verified by token: the 12-character token is the whole of the right, the page shows only the masked number; unknown tokens 404. Opening it stops nothing.',
    'POST shop/sms/stop/{token}' => 'P7b: the stop button on that page. Verified by the same token; throttled. It only ever stops offers.',
    'POST shop/sms-opt-out' => 'P7b: the SMS gateway\'s STOP keyword hook, as prayer-times/sms-opt-out. Throttled; it only ever stops offers to the number given, and reveals nothing back.',
    'POST shop/{vendor}/newsletter' => 'B9c: sign up for a shop\'s news from its public page, with explicit consent; anonymous visitors are the audience. Throttled; it writes one row per shop and address and reveals nothing back.',
    'GET shop/suggest' => 'Search suggestions for the shop box (BOOKSHOP_PLAN B7): names of products for sale, categories and vendors matching the typed text, as JSON. Public catalogue content only; throttled. No per-person data.',
    'GET shop/c/{slug}' => 'A shop category. Public catalogue content. No per-person data.',
    'GET shop/{vendor}' => 'A vendor\'s public page: its name, tagline and products for sale — a business deliberately published by the office. A suspended vendor is a 404.',
    'GET shop/{vendor}/p/{page}' => 'A page under a vendor\'s storefront (BOOKSHOP_PLAN B5, §6.4): structured sections the vendor published, rendered from data. Unpublished pages and held storefronts are a 404. No per-person data.',
    'GET shop/{vendor}/{collection}' => 'A vendor\'s collection (B5, §5): its products for sale, in the vendor\'s order. Inactive collections are a 404. No per-person data.',
    'GET shop/cart' => 'The cart (BOOKSHOP_PLAN B2): a guest fills one before signing in, so it is reachable without a session. Shows only the basket the session\'s own token (or the signed-in person) owns.',
    'POST shop/cart' => 'Add to the cart (B2). A guest\'s, by the token minted into their own session; throttled. Nothing here can touch another basket.',
    'POST shop/cart/{item}/save' => 'Set a cart line aside for later (STATUS §5lf). The line must belong to the caller\'s own basket (ResolvesCart); throttled.',
    'POST shop/cart/{item}/move' => 'Move a saved line back into the basket (STATUS §5lf), re-checked like any add. The caller\'s own basket only; throttled.',
    'POST shop/cart/{item}' => 'Change or remove a cart line (B2). The line must belong to the caller\'s own basket (ResolveCartAction); throttled.',
    'GET research/export' => 'A permanent redirect to the Digital Library\'s CSV, research only (R2). No per-person data.',
    'GET research/{slug}' => 'A permanent redirect to the imported paper\'s Digital Library page (R2), 404 when there is none. No per-person data.',
    'GET robots.txt' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET search' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET services' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET sitemap.xml' => 'Public site content. No per-person data; nothing here reads the session.',
    'GET terms' => 'Public site content. No per-person data; nothing here reads the session.',

    // --- Signed in, but the route is public and the handler is the guard ---
    'GET courses/register/continue' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'POST courses/register/enroll' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'GET courses/register/enroll/confirm' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'POST courses/register/enroll/confirm' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'POST courses/register/enroll/resend' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'GET courses/register/payment/retry' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'GET courses/register/resume' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'POST courses/register/resume-link' => 'GUARDED IN THE HANDLER (C16 slice N5): needs a verified registration session — `verifiedPendingUser()` or a signed-in user — and sends only to that person\'s own verified contact; without one it redirects away with an error. Throttled 3 in 10 minutes (register-resume-link).',
    'GET courses/{course}/checkout' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'GET library/{slug}' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'GET library/{slug}/download' => 'GUARDED IN THE ACTION (R1, RESEARCH_ARTICLES_PLAN D1): the PDF of a research item or article whose author chose download. `DownloadLibraryItemAction` asks `ResolveLibraryAccessAction` — a free public item to anyone, anything else redirects a visitor to sign in and a reader without a grant back to the item. Books and reader-only items are 404.',
    'POST library/{slug}/bookmark' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'POST library/{slug}/checkout' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'GET library/bundles/{slug}' => 'A Library bundle\'s page (B4d) — public content: what it holds and costs. A bundle not on sale is a 404 unless the reader owns some of it.',
    'POST library/bundles/{slug}/checkout' => 'Buy a Library bundle (B4d) — guarded in the handler: abort_unless(user) 403, customer_password; throttled. Money: the grants come from the BML webhook (GrantLibraryBundleOnPaymentConfirmed), never this route; a wallet buy debits and grants in one transaction (rule 12).',
    'POST library/{slug}/note' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'GET library/{slug}/payment-return' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'POST library/{slug}/progress' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'GET library/{slug}/read' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'GET gift-cards' => 'Public site content (LIBRARY_PLAN §15.3): the gift card page is a shop window; buying on it needs a sign-in and is guarded in the POST handler.',
    'POST gift-cards' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'GET gift-cards/return' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user, and shows only the buyer\'s own latest order — nothing from the query string. Display-only; the card is issued by the webhook.',
    'GET my-library' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'GET my-wallet' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',
    'POST my-wallet/redeem' => 'GUARDED IN THE HANDLER: aborts 403 when there is no current user. The route list cannot show that, which is why it is written down here.',

    // --- Verified by protocol rather than by session -----------------------
    'POST payments/bml/callback' => 'VERIFIED BY SIGNATURE. The same handler as webhooks.bml.',
    'POST payments/bml/initiate' => 'Starts a checkout for a visitor who has not signed in yet; creates a pending payment and nothing else. Confirmation is the webhook.',
    'GET payments/bml/return' => 'BROWSER REDIRECT, NOT AN AUTHORITY. The payer comes back here from BML with no session guarantee. It stores an untrusted transaction-id hint and asks BML server-side; finalizeByReference refuses a result that does not name this payment. Getting that check wrong was a P0 (#362) — read it before touching this route.',
    'GET verify/certificates/{publicId}' => 'DELIBERATELY PUBLIC. A certificate is worthless if only its holder can verify it. Throttled 30/min, keyed by an unguessable public id.',
    'POST webhooks/bml' => 'VERIFIED BY SIGNATURE. HMAC over the raw body, refused outright when no secret is configured. Rule 12 makes this the only path that grants paid access.',

    // --- Authentication itself — necessarily reachable before a session exists ---
    'GET courses/register/complete' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'GET courses/register/otp' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'POST courses/register/otp/resend-new' => 'Pre-auth by necessity — throttled 5,1.',
    'GET courses/register/set-password' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'POST courses/register/set-password' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'POST courses/register/start' => 'Pre-auth by necessity — throttled 10,1.',
    'POST courses/register/verify' => 'Pre-auth by necessity — throttled 10,1.',
    'POST courses/{course}/checkout/login' => 'Pre-auth by necessity — throttled 10,1.',
    'GET courses/{course}/register' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'GET forgot-password' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'POST forgot-password' => 'Pre-auth by necessity — throttled auth-password-reset.',
    'GET login' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'GET otp/login' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'POST otp/request' => 'Pre-auth by necessity — throttled auth-otp-request.',
    'POST guest-checkout' => 'Authentication itself (STATUS §5ly): makes a new account from a name and a mobile number and signs it in — never an existing one; see session_creations.php. Touches no money: the checkouts it leads to are the signed-in ones, unchanged. Throttled 30,1 per address and ten per number and address an hour in the controller.',
    'GET sign-in' => 'Authentication itself (COMMERCE_PARITY_PLAN P1): the customer\'s sign-in page, on the phone number.',
    'POST sign-in' => 'Authentication itself (P1): decides password or code for a number and sends the code — capped per number by OtpService (3 per 15 min, 60 s cooldown) and 10 a minute per address.',
    'POST sign-in/code' => 'Authentication itself (P1): OtpService verifies the code for the number this session asked about (5 tries a code, 10 per window); throttled 10 a minute.',
    'POST otp/resend' => 'Pre-auth by necessity — throttled auth-otp-request.',
    'GET two-factor-challenge' => 'STATUS §5lk: the second sign-in step, pre-auth by necessity; redirects to the login unless the password or OTP step just passed.',
    'POST two-factor-challenge' => 'STATUS §5lk: the second sign-in step, pre-auth by necessity; five wrong codes a minute per person, throttled.',
    'GET otp/verify' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'POST otp/verify' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'GET password/otp/request' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'POST password/otp/resend' => 'Pre-auth by necessity — throttled auth-password-reset.',
    'GET password/otp/reset' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'POST password/otp/reset' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'POST password/otp/send' => 'Pre-auth by necessity — throttled auth-password-reset.',
    'GET password/otp/verify' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'POST password/otp/verify' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'GET register' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'GET reset-password' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'POST reset-password' => 'Pre-auth by necessity — throttled auth-password-reset.',
    'GET reset-password/verify' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',
    'POST reset-password/verify' => 'Pre-auth by necessity — see OtpService for the per-contact limits.',

    // --- Infrastructure, health and platform -------------------------------
    'POST api/deploy/test-pull' => 'Platform route with no per-person data.',
    'GET api/v1/prayer-times' => 'Platform route with no per-person data.',
    'GET api/v1/prayer-times/islands' => 'Platform route with no per-person data.',
    'GET api/v1/bookstore/products' => 'Public content: the Bookstore catalogue /shop already shows, as JSON (STATUS §5ll); read-only, throttled, no per-person data.',
    'GET api/v1/bookstore/products/{slug}' => 'Public content: the Bookstore catalogue /shop already shows, as JSON (STATUS §5ll); read-only, throttled, no per-person data.',
    'GET api/v1/bookstore/shops' => 'Public content: the Bookstore catalogue /shop already shows, as JSON (STATUS §5ll); read-only, throttled, no per-person data.',
    'GET api/v1/bookstore/categories' => 'Public content: the Bookstore catalogue /shop already shows, as JSON (STATUS §5ll); read-only, throttled, no per-person data.',
    'GET api/v2/health' => 'Platform route with no per-person data.',
    'POST api/v2/sms/send' => 'Platform route with no per-person data.',
    'GET ar' => 'Platform route with no per-person data.',
    'GET courses/register/enroll' => 'Platform route with no per-person data.',
    'GET dv' => 'Platform route with no per-person data.',
    'GET en' => 'Platform route with no per-person data.',
    'GET inertia-test' => 'Platform route with no per-person data.',
    'GET locale/{locale}' => 'Platform route with no per-person data.',
    'POST login' => 'Platform route with no per-person data.',
    'GET manifest.webmanifest' => 'Platform route with no per-person data.',
    'GET offline.html' => 'Platform route with no per-person data.',
    'GET payments/ref/{merchant_reference}/status' => 'Sessionless polling for the processing page. Emits exactly four fields — status, confirmed, paid_at, merchant_reference — and no amount, payer or course. Defensible only because of what it omits, so the payload is pinned by a test.',
    'GET payments/return/{payment}' => 'BROWSER REDIRECT, NOT AN AUTHORITY — **the same pattern as payments/bml/return, and the easier one to walk**, because route-model binding takes any payment by integer id rather than needing a merchant reference. It writes bml_transaction_id from the query string and calls finalizeByReference, so it was vulnerable to the #362 replay too. It is closed because the identity check lives in PaymentService rather than in the controller the bug was found through; a controller-level fix would have left this route open and silent.',
    'GET payments/status/{payment}' => 'As above, keyed by payment id, which is trivially walkable. Emits status, confirmed and paid_at only; pinned by the same test.',
    'POST register' => 'Platform route with no per-person data.',
    'GET storage/{path}' => 'Platform route with no per-person data.',
    'PUT storage/{path}' => 'Platform route with no per-person data.',
    'GET sw.js' => 'Platform route with no per-person data.',
    'GET up' => 'Platform route with no per-person data.',
    // NAME_TAGS_PLAN NT3: name tags made to order — guests may design; the proof, approval and My designs need a sign-in.
    'GET shop/print/name-tags' => 'The name-tags door (NT3): Akuru\'s active templates. No personal data. 404 while the service is off, except to bookshop.manage.',
    'GET shop/print' => 'The print products open to customers (PP2): their names and summaries. No personal data. Guarded in the handler: ShopPrintController::available() 404s while the desk is off, except to bookshop.manage.',
    'GET shop/print/{path}' => 'One print product\'s door (PP2): its active templates. No personal data. Guarded in the handler: ShopPrintController::available() 404s unless PrintProducts::open() for that product, except to bookshop.manage.',
    'POST library/{slug}/copyright-report' => 'BP3: a copyright report on a published work (404 otherwise). Anyone may send one, a rights holder need not have an account; validated, one open report per work and address, throttled 5 per 10 minutes. The office decides; nothing is taken down by the report itself.',
    'POST shop/print/jobs' => 'Start a print job from a template (NT3): on the caller\'s account or a guest\'s own basket by session token; throttled.',
    'GET shop/print/jobs/{job}' => 'One print job\'s page (NT3). ShopPrintController::job() 404s unless the job is the caller\'s own, or a guest\'s by their own basket.',
    'POST shop/print/jobs/{job}' => 'Autosave a print job (NT3). Same ownership check as its page; throttled.',
    'POST shop/print/jobs/{job}/printer' => 'Choose who prints a job (PP7c): Akuru or an approved shop. Same ownership check as its page (job() 404s otherwise); throttled.',
    'POST shop/print/freeform' => 'Start a blank free-form design (NT6): on the caller\'s account or a guest\'s own basket by session token; throttled.',
    'POST shop/print/jobs/{job}/designer' => 'Open a template job in the free-form designer (NT6). Same ownership check as its page; throttled.',
    'POST shop/print/jobs/{job}/copy' => 'Copy a print job to change it (NT3). Same ownership check; the copy is the caller\'s; throttled.',
    'GET curriculum' => 'Public content (Akuru Curriculum S10): what the tool is, and sign-up while the office has it on. A signed-in member is shown their workspace\'s home instead — PublicCurriculumController::show resolves the membership through ResolveCurriculumScopeAction, the only door (ADR-049).',
];
