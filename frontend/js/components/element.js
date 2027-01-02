import { LitElement } from '../../vendor/lit-core.min.js';
import { NoConnection } from '../api.js';
import { language } from '../i18n.js';
import { failureText } from './message.js';

/**
 * The base of every component. It renders into the page itself instead of a shadow root, so app.css styles it, and a
 * label or aria-describedby reaches a field in another component.
 */
export class Element extends LitElement {
    createRenderRoot() {
        return this;
    }
}

let isFirstPage = true;

/**
 * The base of every screen. A screen gives its `pageTitle`; when that or the address changes, the tab of the browser
 * gets the title and the focus goes to the heading, which tells a screen reader that the page is another one. The
 * heading may stand in the top bar, outside the screen. The page a visit starts with keeps the focus where the browser
 * puts it, and so does a title that changes with the language. Lit also updates a screen that the walker has left, when a
 * late answer changes it: the title and the focus belong to the page that took its place.
 */
export class Screen extends Element {
    static get properties() {
        return { config: { attribute: false }, member: { attribute: false } };
    }

    updated(changed) {
        super.updated(changed);
        if (!this.isConnected) {
            return;
        }
        const isTranslated = this.shownLanguage !== undefined && this.shownLanguage !== language();
        this.shownLanguage = language();
        const page = `${location.hash} ${this.pageTitle}`;
        if (page === this.shownPage) {
            return;
        }
        this.shownPage = page;
        document.title = this.config ? `${this.pageTitle} - ${this.config.associationName}` : this.pageTitle;
        if (!isFirstPage && !isTranslated) {
            document.querySelector('h1').focus();
        }
        isFirstPage = false;
    }

    /**
     * Tells the app around the screen that something happened; components/app.js lists what it listens to. The event
     * goes to the app itself: an answer may come after the walker has left the screen, and still has to be told.
     */
    send(name, detail) {
        document.querySelector('bp-app').dispatchEvent(new CustomEvent(name, { detail }));
    }

    /** Tells what was done, and gives the page at `path` the place of this one unless the walker has left it already. */
    finish(path, text) {
        this.send('done', { path: this.isConnected ? path : null, text });
    }

    /** With content on the screen a failure to load is a message; without it there is no page to show. */
    showLoadFailure(error, { hasContent }) {
        if (error.status === 401) {
            this.send('session-ended');
        } else if (hasContent) {
            this.send('problem', { text: failureText(error), isOffline: error instanceof NoConnection, isAboutLoading: true });
        } else {
            this.send('failure', { error });
        }
    }
}
