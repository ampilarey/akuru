import { useForm } from '@inertiajs/react';
import AppShell from '../../Layouts/AppShell';
import FormErrors from '../../Components/FormErrors';
import { fillPhrase } from '../../Components/Curriculum/CheckList';

/**
 * Akuru Curriculum S10: what the tool is, for anyone who is not in a
 * workspace — and, while the office has sign-up on, opening one.
 */
export default function Public({ signed_in: signedIn, signup_open: signupOpen, price, t = {} }) {
    const form = useForm({ name: '', own: false });

    return (
        <AppShell title={t.public_title}>
            <section className="mb-6 rounded-lg border bg-white p-4" data-phone-main data-testid="curriculum-public">
                <h2 className="mb-2 text-xl font-semibold">{t.public_heading}</h2>
                <p className="mb-3 text-sm text-gray-700">{t.public_intro}</p>
                <ul className="mb-3 list-disc space-y-1 ps-5 text-sm">
                    {['one', 'two', 'three', 'four'].map((k) => <li key={k}>{t[`public_point_${k}`]}</li>)}
                </ul>
                {price && <p className="text-sm font-semibold" data-testid="public-price">{fillPhrase(t.public_price, { price: price.course_year, currency: price.currency })}</p>}
            </section>
            {!signupOpen ? <p className="rounded border bg-white p-3 text-sm" data-testid="signup-closed">{t.signup_closed}</p> : !signedIn ? (
                <p className="rounded border bg-white p-3 text-sm" data-testid="signup-sign-in">{t.public_sign_in} <a href="/login" className="text-blue-700 underline">{t.public_sign_in_link}</a></p>
            ) : (
                <form onSubmit={(e) => { e.preventDefault(); form.post('/curriculum/start'); }} className="grid gap-3 rounded-lg border bg-white p-4" data-testid="signup-form">
                    <FormErrors errors={form.errors} />
                    <label className="block text-sm">
                        <span className="mb-1 block font-medium">{t.signup_name}</span>
                        <input className="form-input min-h-[2.75rem] w-full" dir="auto" value={form.data.name} maxLength={160} onChange={(e) => form.setData('name', e.target.value)} data-testid="signup-name" />
                    </label>
                    <label className="flex min-h-[2.75rem] items-center gap-2 text-sm">
                        <input type="checkbox" checked={form.data.own} onChange={(e) => form.setData('own', e.target.checked)} data-testid="signup-own" />
                        <span>{t.signup_own}</span>
                    </label>
                    <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="signup-submit">{t.signup_submit}</button>
                </form>
            )}
        </AppShell>
    );
}
