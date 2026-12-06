import { Controller } from '@hotwired/stimulus';
import { exit } from '../motion.js';

/*
 * Flash message close button (the Flash Twig component): wire data-action="flash#close" on the
 * button inside a data-controller="flash" element. The flash wipes up (exits run faster than
 * entrances), then leaves the page. Focus sat on its close button, so it moves to the page content
 * instead of falling back to the top of the document.
 */
export default class extends Controller {
    close() {
        exit(this.element).then(() => {
            const hadFocus = this.element.contains(document.activeElement);
            this.element.remove();
            if (hadFocus) {
                document.getElementById('content')?.focus();
            }
        });
    }
}
