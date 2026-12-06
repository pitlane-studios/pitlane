import { Controller } from '@hotwired/stimulus';
import { ms, play, WIPE_DOWN } from '../../motion.js';

/*
 * Reveals wipe down (DESIGN.md › Motion › Wipes). Put data-controller="motion--reveal" on any
 * container; no values or targets. Inside it:
 * - an element whose `hidden` attribute is removed (a field that depends on a choice, an error,
 *   password rules) unrolls in 200ms;
 * - the content of a <details> the user opens unrolls under its summary in 320ms. A <details>
 *   already open when the controller connects (server-rendered, Turbo restore) does not replay.
 * Menus, sequence panels and the burger nav animate themselves and are skipped. Under reduced
 * motion the reveal is a 200ms fade.
 */
const OWN_REVEAL = '.menu, .nav, .new-lines, [data-motion--menu-target], [data-motion--step-target]';

export default class extends Controller {
    connect() {
        this.opened = new WeakSet(this.element.querySelectorAll('details[open]'));
        this.observer = new MutationObserver((records) => records.forEach(({ target, oldValue }) => {
            if (oldValue !== null && !target.hidden && !target.matches(OWN_REVEAL)) {
                play(target, WIPE_DOWN, { duration: ms('--dur-state') });
            }
        }));
        this.observer.observe(this.element, { subtree: true, attributes: true, attributeFilter: ['hidden'], attributeOldValue: true });
        // `toggle` does not bubble: listen in the capture phase.
        this.onToggle = this.toggled.bind(this);
        this.element.addEventListener('toggle', this.onToggle, true);
    }

    disconnect() {
        this.observer.disconnect();
        this.element.removeEventListener('toggle', this.onToggle, true);
    }

    toggled({ target: details }) {
        if (!(details instanceof HTMLDetailsElement)) {
            return;
        }
        if (!details.open) {
            this.opened.delete(details);
            return;
        }
        if (this.opened.has(details)) {
            return;
        }
        this.opened.add(details);
        [...details.children].filter((child) => child.tagName !== 'SUMMARY').forEach((child) => play(child, WIPE_DOWN));
    }
}
