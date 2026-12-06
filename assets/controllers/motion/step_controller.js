import { Controller } from '@hotwired/stimulus';
import { play } from '../../motion.js';

/*
 * Sequences (DESIGN.md › Motion › Sequences): tab panels and wizard steps slide 24px in from the
 * side they come from. Put data-controller="motion--step" on the container and
 * data-motion--step-target="panel" on every panel, in sequence order, all of them rendered with
 * only the current one visible (the others `hidden`). Whatever shows a panel (tabs, wizard
 * buttons) just toggles `hidden`; the controller compares the visible panel's index with the
 * previous one and slides it in from the right when moving forward, from the left when moving
 * back. Under reduced motion the panel fades in.
 */
const SHIFT = 24;

export default class extends Controller {
    static targets = ['panel'];

    connect() {
        this.current = this.visibleIndex();
        this.observer = new MutationObserver(() => this.update());
        this.observer.observe(this.element, { subtree: true, attributes: true, attributeFilter: ['hidden'] });
    }

    disconnect() {
        this.observer.disconnect();
    }

    visibleIndex() {
        return this.panelTargets.findIndex((panel) => !panel.hidden);
    }

    update() {
        const index = this.visibleIndex();
        if (index === -1 || index === this.current) {
            return;
        }
        const previous = this.current;
        this.current = index;
        if (previous !== -1) {
            const direction = Math.sign(index - previous);
            play(this.panelTargets[index], [{ transform: `translateX(${direction * SHIFT}px)` }, { transform: 'none' }]);
        }
    }
}
