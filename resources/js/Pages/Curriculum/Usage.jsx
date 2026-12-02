import { Link, router } from '@inertiajs/react';
import AppShell from '../../Layouts/AppShell';
import FormErrors from '../../Components/FormErrors';
import { fillPhrase } from '../../Components/Curriculum/CheckList';

/**
 * Akuru Curriculum S10: a workspace's usage — which courses' final
 * documents are paid for and until when, the assistant's allowance, and
 * buying more. A card payment unlocks only when the bank confirms it.
 */
export default function Usage({ applies, charging, paying, prices, tokens_left: left, tokens_used: used, courses = [], entitlements = [], can_buy: canBuy, errors = {}, t = {} }) {
    const buy = (url, wallet) => router.post(url, { wallet }, { preserveScroll: true });
    const money = (n) => `${Number(n).toFixed(2)} ${prices.currency}`;

    return (
        <AppShell title={t.usage_title}>
            <Link href="/curriculum" className="btn-secondary mb-4 inline-flex min-h-[2.75rem] items-center text-sm">{t.home_title}</Link>
            <FormErrors errors={errors} />
            <section className="mb-6 rounded-lg border bg-white p-4 text-sm" data-phone-main data-testid="usage" data-applies={applies ? 'yes' : 'no'}>
                <h2 className="mb-2 text-lg font-semibold">{t.usage_title}</h2>
                <p data-testid="usage-state">{!charging ? t.usage_free : !paying ? t.usage_exempt : fillPhrase(t.usage_paying, { price: money(prices.course_year), tokens: prices.allowance })}</p>
                <p className="mt-2" data-testid="usage-tokens">{left === null ? fillPhrase(t.usage_tokens_unlimited, { used }) : fillPhrase(t.usage_tokens, { left, used })}</p>
            </section>
            {applies && (
                <>
                    <h2 className="mb-2 text-lg font-semibold">{t.usage_courses}</h2>
                    <table className="table-stack mb-6 w-full text-sm">
                        <thead><tr><th className="text-start">{t.col_course}</th><th className="text-start">{t.usage_paid_until}</th><th /></tr></thead>
                        <tbody>
                            {courses.map((c) => (
                                <tr key={c.id} className="border-t" data-testid={`usage-course-${c.id}`} data-paid={c.until ? 'yes' : 'no'}>
                                    <td data-label={t.col_course} dir="auto">{c.title}</td>
                                    <td data-label={t.usage_paid_until}>{c.until ? <bdi dir="ltr">{c.until}</bdi> : t.usage_not_paid}</td>
                                    <td data-label={t.usage_buy}>
                                        {!c.until && canBuy && (
                                            <div className="flex flex-col gap-2 sm:flex-row">
                                                <button type="button" className="btn-primary min-h-[2.75rem]" onClick={() => buy(`/curriculum/courses/${c.id}/buy`, false)} data-testid={`buy-card-${c.id}`}>{fillPhrase(t.usage_buy_card, { price: money(prices.course_year) })}</button>
                                                <button type="button" className="btn-secondary min-h-[2.75rem]" onClick={() => buy(`/curriculum/courses/${c.id}/buy`, true)} data-testid={`buy-wallet-${c.id}`}>{t.usage_buy_wallet}</button>
                                            </div>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {canBuy && prices.topup > 0 && prices.topup_tokens > 0 && (
                        <div className="mb-6 flex flex-col gap-2 sm:flex-row">
                            <button type="button" className="btn-secondary min-h-[2.75rem]" onClick={() => buy('/curriculum/topup', false)} data-testid="topup-card">{fillPhrase(t.usage_topup, { tokens: prices.topup_tokens, price: money(prices.topup) })}</button>
                        </div>
                    )}
                </>
            )}
            <h2 className="mb-2 text-lg font-semibold">{t.usage_history}</h2>
            {entitlements.length === 0 ? <p className="rounded border bg-white p-3 text-sm text-gray-600" data-testid="usage-history-none">{t.usage_history_none}</p> : (
                <table className="table-stack w-full text-sm">
                    <thead><tr><th className="text-start">{t.col_when}</th><th className="text-start">{t.usage_what}</th><th className="text-start">{t.col_state}</th></tr></thead>
                    <tbody>
                        {entitlements.map((e) => (
                            <tr key={e.id} className="border-t" data-testid={`entitlement-${e.id}`} data-status={e.status}>
                                <td data-label={t.col_when}><bdi dir="ltr">{e.created_at}</bdi></td>
                                <td data-label={t.usage_what} dir="auto">{e.kind === 'topup' ? fillPhrase(t.usage_kind_topup, { tokens: e.tokens }) : e.course} · <bdi dir="ltr">{money(e.amount)}</bdi></td>
                                <td data-label={t.col_state}>{t[`billing_status_${e.status}`]}{e.ends_on ? ` · ${e.ends_on}` : ''}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
        </AppShell>
    );
}
