/**
 * Beside "Where it appears" on an ad's form: a rough page with the ad on it, redrawn as the place changes,
 * and a warning when another ad that is on has the same spot. Plain JavaScript on purpose: there is nothing
 * to build, and React comes from Teme.
 */
import { createElement as h } from 'react';
import { usePluginPage } from '@teme/kit';

const number = (value, fallback) => Math.max(1, Number(value) || fallback);

/** The spot and the number it counts by, from the form's values. */
function read(v) {
    const area = v.area || 'article';
    const spot = area === 'hand' ? 'hand' : v['spot_' + area];
    const counts = {
        after_p: number(v.paragraph, 2), before_p: number(v.paragraph, 2), every_p: number(v.paragraph_step, 4),
        before_h: number(v.heading_nth, 1), after_h: number(v.heading_nth, 1), before_b: number(v.block_nth, 1),
        after_b: number(v.block_nth, 1), after_i: number(v.item, 4), every_i: number(v.item_step, 5),
    };

    return { area, spot, n: counts[spot] || 1, most: number(area === 'lists' ? v.most_items : v.most, 3), fromEnd: v.count_from === 'end' };
}

/** Two ads share a spot when this is the same for both. */
function spotOf(v) {
    const { area, spot, n, fromEnd } = read(v);
    const more = spot === 'after_p' || spot === 'before_p' ? fromEnd : spot === 'before_h' || spot === 'after_h' ? v.heading_level : spot === 'before_b' || spot === 'after_b' ? v.block : spot === 'region' ? [v.region, v.region_side].join() : '';

    return [area, spot, n, more].join('|');
}

const line = (key, height, width, dark) => h('div', { key, className: dark ? 'bg-ink-3' : 'bg-surface-4', style: { height, width, borderRadius: 3 } });
const ad = (key, style, words = 'Ad') => h('div', { key, className: 'bg-accent-soft text-on-accent-soft text-caption', style: { padding: '5px 0', textAlign: 'center', borderRadius: 4, border: '1px solid var(--accent)', fontWeight: 600, ...style } }, words);

/** The furthest spot of each kind the sketch has room for; an ad beyond it is drawn at the last one. */
const ROOM = { after_p: 9, before_p: 9, every_p: 7, before_h: 2, after_h: 2, before_b: 3, after_b: 3, after_i: 7, every_i: 7 };

const BLOCKS = { image: 'Picture', gallery: 'Gallery', video: 'Video', list: 'List', table: 'Table', quote: 'Quote' };

function rows(v) {
    const { area, spot, n: asked, most, fromEnd } = read(v);
    const n = Math.min(asked, ROOM[spot] || asked);
    const out = [];
    let key = 0;
    const put = (draw, ...rest) => out.push(draw('k' + key++, ...rest));
    const edge = () => put(line, 12, '100%');

    if (area === 'hand') {
        edge(); put(ad, { borderStyle: 'dashed' }, 'Theme space'); put(line, 10, '80%', true); put(line, 16, '100%'); put(line, 16, '100%');
        put(ad, { borderStyle: 'dashed' }, 'Ad card in an article'); put(line, 16, '100%'); put(line, 16, '100%'); edge();

        return out;
    }

    if (spot === 'top' || spot === 'bar_top') put(ad);
    edge();

    if (area === 'lists') {
        for (let i = 1, drawn = 0; i <= Math.max(6, n + 1); i++) {
            put(line, 24, '100%');
            if ((spot === 'after_i' && i === n) || (spot === 'every_i' && i % n === 0 && drawn++ < most)) put(ad);
        }
    } else {
        const total = Math.max(8, n + 1);
        const at = fromEnd ? total - n + 1 : n;
        const rail = spot === 'rail_left' || spot === 'rail_right';

        put(line, 10, '80%', true);
        if (spot === 'under_title' || spot === 'start') put(ad);

        for (let i = 1, headings = 0, blocks = 0, drawn = 0; i <= total; i++) {
            if (i === 3 || i === 6) {
                headings++;
                if (spot === 'before_h' && headings === n) put(ad);
                put(line, 8, '50%', true);
                if (spot === 'after_h' && headings === n) put(ad);
            }

            if ((spot === 'before_b' || spot === 'after_b') && (i === 2 || i === 5 || i === 8)) {
                blocks++;
                if (spot === 'before_b' && blocks === n) put(ad);
                out.push(h('div', { key: 'k' + key++, className: 'text-ink-3 text-caption', style: { padding: '8px 0', textAlign: 'center', border: '1px dashed var(--edge)', borderRadius: 4 } }, BLOCKS[v.block] || 'Picture'));
                if (spot === 'after_b' && blocks === n) put(ad);
            }

            if ((spot === 'before_p' && i === at) || (spot === 'near_end' && i === total)) put(ad);
            out.push(h('div', { key: 'k' + key++, className: 'bg-surface-4', style: { height: 16, borderRadius: 3, marginLeft: spot === 'rail_left' ? '22%' : 0, marginRight: spot === 'rail_right' ? '22%' : 0 } }));
            if ((spot === 'after_p' && i === at) || (spot === 'every_p' && i % n === 0 && i < total && drawn++ < most)) put(ad);
        }

        if (spot === 'end' || spot === 'region') put(ad);
        if (rail) put(ad, { position: 'absolute', [spot === 'rail_left' ? 'left' : 'right']: 6, top: 48, width: 30, height: 110 });
    }

    edge();
    if (spot === 'bottom' || spot === 'bar_bottom') put(ad);

    return out;
}

const say = (words) => h('p', { className: 'text-small text-ink-2' }, words);

export default function PlaceSketch({ values }) {
    const { props } = usePluginPage();
    const { area, spot, n } = read(values);
    const name = String(values.name || '').trim().toLowerCase();
    const twin = area === 'hand' || spot === 'head' ? undefined : (props.ads || []).find((one) => one.live && one.name.toLowerCase() !== name && spotOf(one.data) === spotOf(values));

    if (spot === 'head') {
        return say('Nothing to see here: this code goes in the page’s head, for site checks or an ad network’s automatic ads.');
    }

    return h('div', { style: { display: 'grid', gap: 12 }, 'data-test': 'adplacr-sketch' },
        h('div', { 'aria-hidden': true, className: 'bg-surface', style: { position: 'relative', display: 'grid', gap: 6, padding: 10, border: '1px solid var(--line)', borderRadius: 8 } }, rows(values)),
        n > (ROOM[spot] || n) && say(`Not to scale: ${n} is further along than this sketch has room for.`),
        area === 'hand' && say('In a theme space: open Structure › Regions, add an Ad card and choose this ad. In one article: add an Ad card where you want it in the editor.'),
        twin && h('p', { className: 'bg-warn-soft text-warn-ink text-small', style: { padding: '8px 12px', borderRadius: 8 }, role: 'status' },
            h('b', null, twin.name),
            area === 'fixed' ? ' is already at this edge, and only one of them can show.' : ' is already in this place, so both will show. To try one against the other, make them versions of one ad.'),
    );
}
