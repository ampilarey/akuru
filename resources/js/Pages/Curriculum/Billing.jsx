import { router } from '@inertiajs/react';
import AppShell from '../../Layouts/AppShell';
import FormErrors from '../../Components/FormErrors';
import { fillPhrase } from '../../Components/Curriculum/CheckList';

/**
 * Akuru Curriculum S10: the office's overview — whether charging is in
 * force, the prices (set on the settings page), and every purchase.
 */
export default function Billing({ charging, prices, totals, entitlements = [], errors = {}, t = {} }) {
    const refund = (e) => window.confirm(t.billing_refund_confirm) && router.post(`/admin/curriculum/billing/${e.id}/refund`, {}, { preserveScroll: true });
    const money = (n) => `${Number(n).toFixed(2)} ${prices.currency}`;

    return (
        <AppShell title={t.billing_office_title}>
            <div className="mb-4 flex flex-wrap gap-3 text-sm">
                <a href="/admin/curriculum" className="btn-secondary">{t.office_title}</a>
                <a href="/admin/settings/office/curriculum" className="btn-secondary" data-testid="open-prices">{t.billing_set_prices}</a>
            </div>
            <FormErrors errors={errors} />
            <section className="mb-6 rounded-lg border bg-white p-4 text-sm" data-phone-main data-testid="billing-office" data-charging={charging ? 'yes' : 'no'}>
                <p className="mb-2 font-semibold">{charging ? t.billing_charging_on : t.billing_charging_off}</p>
                <p>{fillPhrase(t.billing_prices_line, { course: money(prices.course_year), allowance: prices.allowance, topup: money(prices.topup), tokens: prices.topup_tokens })}</p>
                <p className="mt-1">{prices.signup ? t.billing_signup_on : t.billing_signup_off}</p>
                <p className="mt-2" data-testid="billing-totals">{fillPhrase(t.billing_totals, { paid: money(totals.paid), month: money(totals.this_month), workspaces: totals.paying_workspaces })}</p>
            </section>
            {entitlements.length === 0 ? <p className="rounded border bg-white p-3 text-sm text-gray-600" data-testid="billing-none">{t.usage_history_none}</p> : (
                <table className="table-stack w-full text-sm">
                    <thead><tr><th className="text-start">{t.col_when}</th><th className="text-start">{t.col_workspace}</th><th className="text-start">{t.usage_what}</th><th className="text-start">{t.col_state}</th></tr></thead>
                    <tbody>
                        {entitlements.map((e) => (
                            <tr key={e.id} className="border-t" data-testid={`billing-row-${e.id}`} data-status={e.status}>
                                <td data-label={t.col_when}><bdi dir="ltr">{e.created_at}</bdi></td>
                                <td data-label={t.col_workspace} dir="auto">{e.workspace}</td>
                                <td data-label={t.usage_what} dir="auto">{e.kind === 'topup' ? t.usage_topup_short : e.course} · <bdi dir="ltr">{money(e.amount)}</bdi> · {e.method}</td>
                                <td data-label={t.col_state}>
                                    {t[`billing_status_${e.status}`]}
                                    {e.refundable && <button type="button" className="btn-secondary mt-2 block min-h-[2.75rem] sm:ms-2 sm:mt-0 sm:inline-block" onClick={() => refund(e)} data-testid={`billing-refund-${e.id}`}>{t.billing_refund}</button>}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
        </AppShell>
    );
}
