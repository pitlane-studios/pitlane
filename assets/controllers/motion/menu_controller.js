import { Controller } from '@hotwired/stimulus';
import { exit } from '../../motion.js';

/*
 * Menus wipe down and wipe back up (DESIGN.md › Motion › Wipes). Put data-controller="motion--menu"
 * on the wrapper, with targets `button` (the trigger, carrying aria-expanded) and `menu` (the
 * panel, `hidden` while closed, class .menu so app.css wipes it down when shown). Wire only
 *   data-action="motion--menu#toggle" on the button;
 * the controller itself closes the menu on Escape and on a click outside the wrapper. Closing wipes
 * up in 150ms, then sets `hidden`; reopening during that wipe cancels it. Focus is only touched when
 * it sat inside the menu being hidden: it goes back to the button instead of being lost. Before
 * Turbo caches the page, or when the controller disconnects mid-wipe, the menu is hidden at once.
 * Under reduced motion menus simply appear and disappear. Dialogs need no controller:
 * dialog.dialog[open] opens from its middle line in app.css.
 */
export default class extends Controller {
    static targets = ['button', 'menu'];

    connect() {
        this.onClick = (event) => this.element.contains(event.target) || this.close();
        this.onKeydown = (event) => event.key === 'Escape' && this.close();
        this.onBeforeCache = () => this.hide();
        window.addEventListener('click', this.onClick);
        window.addEventListener('keydown', this.onKeydown);
        document.addEventListener('turbo:before-cache', this.onBeforeCache);
    }

    disconnect() {
        window.removeEventListener('click', this.onClick);
        window.removeEventListener('keydown', this.onKeydown);
        document.removeEventListener('turbo:before-cache', this.onBeforeCache);
        if (this.closing) {
            this.hide();
        }
    }

    toggle() {
        this.buttonTarget.getAttribute('aria-expanded') === 'true' ? this.close() : this.open();
    }

    open() {
        this.stopClosing();
        this.menuTarget.hidden = false;
        this.buttonTarget.setAttribute('aria-expanded', 'true');
    }

    close() {
        if (this.menuTarget.hidden || this.closing) {
            return;
        }
        if (this.menuTarget.contains(document.activeElement)) {
            this.buttonTarget.focus();
        }
        this.buttonTarget.setAttribute('aria-expanded', 'false');

        const closing = this.closing = exit(this.menuTarget);
        closing.then((done) => {
            if (done && this.closing === closing) {
                this.menuTarget.hidden = true;
                this.closing = null;
            }
        });
    }

    // Closes without any wipe.
    hide() {
        this.stopClosing();
        this.menuTarget.hidden = true;
        this.buttonTarget.setAttribute('aria-expanded', 'false');
    }

    stopClosing() {
        this.closing = null;
        this.menuTarget.getAnimations().forEach((animation) => animation.cancel());
    }
}
