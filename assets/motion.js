/*
 * Motion helpers (DESIGN.md › Motion) shared by the motion--* Stimulus controllers, plus the quiet
 * page entrance run on every Turbo load. Durations and easings are read from the --dur-* and
 * --ease-* tokens of app.css, with the DESIGN.md values as fallback should a token be missing.
 * Animations are Web Animations, so nothing is hidden by CSS before JS runs: without JS the page
 * is simply static.
 */

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

const token = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

const FALLBACK_MS = { '--dur-exit': 150, '--dur-state': 200, '--dur-layout': 320, '--dur-focal': 480 };

/** A --dur-* token in milliseconds. */
export const ms = (name) => parseFloat(token(name)) || FALLBACK_MS[name] || 0;

export const WIPE_RIGHT = [{ clipPath: 'inset(0 100% 0 0)' }, { clipPath: 'inset(0)' }];
export const WIPE_DOWN = [{ clipPath: 'inset(0 0 100% 0)' }, { clipPath: 'inset(0)' }];
export const WIPE_UP = [{ clipPath: 'inset(0)' }, { clipPath: 'inset(0 0 100% 0)' }];
const FADE_IN = [{ opacity: 0 }, { opacity: 1 }];

/** Turbo is showing a cached preview: the real render follows, so animating now would play twice. */
export const previewing = () => document.documentElement.hasAttribute('data-turbo-preview');

/**
 * Plays a movement on element. easingToken names an --ease-* token. Under reduced motion nothing
 * moves (The Reduced Motion Rule): a change that carries meaning appears as a 200ms fade instead,
 * anything else (fade: false) just happens. Returns the Animation, or null when nothing plays.
 */
export function play(element, keyframes, { duration = ms('--dur-layout'), delay = 0, easingToken = '--ease-out', fill = 'backwards', fade = true } = {}) {
    if (!element || typeof element.animate !== 'function') {
        return null;
    }
    if (reducedMotion.matches) {
        return fade ? element.animate(FADE_IN, { duration: ms('--dur-state'), delay, fill }) : null;
    }

    return element.animate(keyframes, { duration, delay, easing: token(easingToken) || 'ease', fill });
}

/**
 * Wipes element back up (150ms, ease-in: exits run faster than entrances) and leaves it clipped
 * until the returned promise settles, so the caller can hide it then. Resolves true once the wipe
 * ran (at once under reduced motion), false when something cancelled it.
 */
export function exit(element) {
    const animation = play(element, WIPE_UP, { duration: ms('--dur-exit'), easingToken: '--ease-in', fill: 'forwards', fade: false });
    if (!animation) {
        return Promise.resolve(true);
    }

    return animation.finished.then(() => {
        animation.cancel();

        return true;
    }, () => false);
}

/*
 * Page entrance (quiet): the title wipes in from the left (320ms) and the rest of <main> fades in at
 * once, without moving (200ms). No cascade: a list run by motion--flip lights up on its own. An
 * element travelling between pages (view-transition-name) is already moving and is left alone. Not a
 * meaningful change, so it is skipped under reduced motion.
 */
const OWN_ENTRANCE = '[data-controller~="motion--flip"], .flash-zone';

const travels = (element) => (getComputedStyle(element).viewTransitionName ?? 'none') !== 'none';

function enterPage() {
    const main = document.querySelector('main');
    if (!main || reducedMotion.matches) {
        return;
    }

    const title = main.querySelector('h1');
    // A block holding the title or a self-animated list is opened up so those animate on their own.
    const blocksOf = (element) => {
        if (element === title || element.matches(OWN_ENTRANCE) || element.matches('script, template') || !element.getClientRects().length) {
            return [];
        }

        return element.contains(title) || element.querySelector(OWN_ENTRANCE) ? [...element.children].flatMap(blocksOf) : [element];
    };

    if (title && !travels(title)) {
        play(title, WIPE_RIGHT, { fade: false });
    }
    [...main.children].flatMap(blocksOf)
        .filter((block) => !travels(block))
        .forEach((block) => play(block, FADE_IN, { duration: ms('--dur-state'), fade: false }));
}

/*
 * turbo:load fires once per visit (first load, link visit, back/forward), never for a cached
 * preview, but also after a Turbo 8 page refresh (a <turbo-stream action="refresh">, morph or
 * not), which must replay nothing (The Live Data Rule). Turbo exposes no refresh flag on its
 * events, so this mirrors its own View#isPageRefresh test: a `replace` visit to the path already
 * on screen.
 */
let loadedPath = null;
let refreshing = false;

document.addEventListener('turbo:visit', ({ detail: { url, action } }) => {
    refreshing = action === 'replace' && new URL(url).pathname === loadedPath;
});
document.addEventListener('turbo:load', () => {
    loadedPath = window.location.pathname;
    if (!refreshing) {
        enterPage();
    }
    refreshing = false;
});

// The screens set these one-shot classes themselves: they must not ride into Turbo's snapshot, or back/forward would replay them.
document.addEventListener('turbo:before-cache', () => {
    document.querySelectorAll('.is-entering, .is-new').forEach((element) => element.classList.remove('is-entering', 'is-new'));
});
