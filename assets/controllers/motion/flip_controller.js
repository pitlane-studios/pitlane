import { Controller } from '@hotwired/stimulus';
import { ms, play, previewing, WIPE_RIGHT } from '../../motion.js';

/*
 * Tower overtake (DESIGN.md › Motion). Put data-controller="motion--flip" on the list element.
 * - Every row carries a unique data-id; the controller finds each row again by it after any
 *   re-render (Turbo Stream, frame, morph or innerHTML), so rows that moved slide from their old
 *   place, the one moving up passing over the others (the row must be positioned, like .row).
 * - A row may carry data-state (any status key): when it changes, the row gets .is-flipped for one
 *   run, which flips its .sq and wipes its .st in (app.css).
 * - A position cell .c-pos inside a row gets .flip for one run when its text changes.
 * - A row seen for the first time on a later render wipes in; on connect the first ENTRANCE_ROWS
 *   rows light up top to bottom, ENTRANCE_STAGGER ms apart.
 * - Under reduced motion a re-sort just happens (not a meaningful change in The Reduced Motion
 *   Rule); flips and new rows still fade in.
 * - The one-shot classes are dropped before Turbo caches the page, so back/forward replays nothing.
 * Each render is compared with the previous one, so a refresh that changes nothing replays nothing
 * (The Live Data Rule). Nothing animates unless the list is calm: not hovered, no focus inside, no
 * row open (.is-open) or acting (aria-busy="true"). The list is still re-measured, so the next calm
 * refresh starts from what is on screen. Whoever refreshes the list can read `calm` (through a
 * Stimulus outlet) to hold a re-sort back until then.
 */
const ENTRANCE_ROWS = 8;
const ENTRANCE_STAGGER = 35;

export default class extends Controller {
    connect() {
        this.seen = this.snapshot();
        this.runs = new WeakMap();
        if (!previewing()) {
            this.rows().slice(0, ENTRANCE_ROWS).forEach((row, index) => play(row, WIPE_RIGHT, { delay: index * ENTRANCE_STAGGER, fade: false }));
        }
        this.observer = new MutationObserver(() => this.settle());
        this.observer.observe(this.element, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['data-state'] });
        this.onBeforeCache = () => this.element.querySelectorAll('.is-flipped, .flip').forEach((element) => element.classList.remove('is-flipped', 'flip'));
        document.addEventListener('turbo:before-cache', this.onBeforeCache);
    }

    disconnect() {
        this.observer.disconnect();
        document.removeEventListener('turbo:before-cache', this.onBeforeCache);
    }

    get calm() {
        return !this.element.matches(':hover, :focus-within') && !this.element.querySelector('.is-open, [aria-busy="true"]');
    }

    rows() {
        return [...this.element.querySelectorAll('[data-id]')];
    }

    // offsetTop ignores transforms, so a row still sliding is measured at its real place.
    snapshot() {
        return new Map(this.rows().map((row) => [row.dataset.id, {
            top: row.offsetTop,
            state: row.dataset.state,
            position: row.querySelector('.c-pos')?.textContent.trim(),
        }]));
    }

    settle() {
        const before = this.seen;
        this.seen = this.snapshot();
        if (!before.size || !this.calm || previewing()) {
            return;
        }

        for (const row of this.rows()) {
            const was = before.get(row.dataset.id);
            const now = this.seen.get(row.dataset.id);
            if (!was) {
                play(row, WIPE_RIGHT);
                continue;
            }
            if (Math.abs(was.top - now.top) >= 1) {
                this.overtake(row, was.top - now.top);
            }
            if (was.state !== now.state) {
                this.once(row, 'is-flipped');
            }
            if (was.position !== now.position) {
                this.once(row.querySelector('.c-pos'), 'flip');
            }
        }
    }

    overtake(row, shift) {
        row.style.zIndex = shift > 0 ? '2' : '1';
        const reset = () => { row.style.zIndex = ''; };
        const animation = play(row, [{ transform: `translateY(${shift}px)` }, { transform: 'none' }], {
            duration: Math.min(ms('--dur-focal'), ms('--dur-state') + Math.abs(shift) / 2),
            fade: false,
        });
        animation ? animation.finished.then(reset, reset) : reset();
    }

    // Sets a class whose CSS animation runs once, then drops it so the next change can replay it.
    // A class still set by a run in progress is dropped and set again (after a reflow) to restart.
    once(element, className) {
        if (!element) {
            return;
        }
        element.classList.remove(className);
        void element.offsetWidth;
        element.classList.add(className);
        const run = (this.runs.get(element) ?? 0) + 1;
        this.runs.set(element, run);
        // The running hatch of a pending square loops forever: only wait for the one-shot runs.
        const animations = element.getAnimations({ subtree: true }).filter((animation) => animation.effect?.getTiming().iterations !== Infinity);
        Promise.allSettled(animations.map((animation) => animation.finished)).then(() => {
            if (this.runs.get(element) === run) {
                element.classList.remove(className);
            }
        });
    }
}
