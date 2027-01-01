const FRESH_FOR_IN_MS = 60 * 1000;

/**
 * Lets a screen fetch its data again when the walker returns to the app after more than a minute: on a home screen the
 * app stays in memory for hours. `load` fetches the data; the screen calls `done()` after each time that worked.
 */
export class Refresh {
    constructor(host, load) {
        this.load = load;
        this.loadedAt = null;
        this.refresh = this.refresh.bind(this);
        this.restore = this.restore.bind(this);
        host.addController(this);
    }

    hostConnected() {
        document.addEventListener('visibilitychange', this.refresh);
        window.addEventListener('pageshow', this.restore);
    }

    hostDisconnected() {
        document.removeEventListener('visibilitychange', this.refresh);
        window.removeEventListener('pageshow', this.restore);
    }

    done() {
        this.loadedAt = Date.now();
    }

    refresh() {
        if (document.visibilityState === 'visible' && this.loadedAt !== null && Date.now() - this.loadedAt > FRESH_FOR_IN_MS) {
            this.load();
        }
    }

    /** A page from the cache of the browser returns as it was, without a change of visibility on iOS 15. */
    restore(event) {
        if (event.persisted) {
            this.refresh();
        }
    }
}
