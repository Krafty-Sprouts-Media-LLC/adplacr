/**
 * Beside "Ad code" on an ad's form: the code of each version, in a frame that can run no script and reach
 * nothing of the admin. Pictures and plain HTML show; an ad network's script doesn't.
 */
import { createElement as h, useState } from 'react';
import { Button } from '@teme/kit';

export default function AdPreview({ values }) {
    const [phone, setPhone] = useState(false);
    const others = values.try_versions && Array.isArray(values.others) ? values.others : [];
    const versions = [values, ...others].map((one) => (phone && one.own_mobile && one.mobile_code) || one.code || '');
    const size = /^(\d+)x(\d+)$/.exec(values.size || '');
    const height = Math.min(size ? Number(size[2]) : 120, 300) + 16;
    const filled = versions.some((code) => code.trim() !== '');
    const button = (label, on) => h(Button, { type: 'button', size: 'sm', variant: 'ghost', 'aria-pressed': phone === on, onClick: () => setPhone(on) }, label);

    if (!filled) {
        return h('p', { className: 'text-small text-ink-2' }, 'Paste the ad code to see it here.');
    }

    return h('div', { style: { display: 'grid', gap: 10 }, 'data-test': 'adplacr-preview' },
        h('div', { style: { display: 'flex', gap: 4 } }, button('Desktop', false), button('Phone', true)),
        versions.map((code, at) => code.trim() !== '' && h('div', { key: at, style: { display: 'grid', gap: 4 } },
            versions.length > 1 && h('p', { className: 'text-caption text-ink-3' }, at === 0 ? 'The ad code' : 'Other version ' + at),
            h('iframe', { title: 'Ad preview ' + (at + 1), sandbox: '', srcDoc: '<!doctype html><body style="margin:8px">' + code, style: { width: phone ? 'min(100%, 375px)' : '100%', height, border: '1px solid var(--line)', borderRadius: 8, background: '#fff' } }),
        )),
        h('p', { className: 'text-caption text-ink-3' }, 'Plain HTML shows here. An ad network’s script doesn’t run in the admin, so open an article to see that ad.'),
    );
}
