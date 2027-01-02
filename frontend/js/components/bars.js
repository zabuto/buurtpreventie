/**
 * The part of the screen that the tabs and the messages may cover, and the part for the messages alone. The tabs give way
 * first, as who zooms in would miss a message that is out of sight, and can close one that is in the way. Of two messages
 * the problem stays, as it is the last one.
 */
const MOST_COVERED = 1 / 3;
const MOST_COVERED_BY_MESSAGES = 1 / 2;

/**
 * Lets the bars scroll along with the page when they would take too much of the screen. A large text makes them high, and
 * a media query knows nothing of it: there `em` is the text size of the browser and not that of the app.
 */
export class RoomBetweenBars {
    constructor(host) {
        this.host = host;
        this.measure = this.measure.bind(this);
        // In the next frame: a browser reports an error when the callback itself changes the size of a bar.
        this.observer = new ResizeObserver(() => {
            cancelAnimationFrame(this.frame);
            this.frame = requestAnimationFrame(this.measure);
        });
        host.addController(this);
    }

    hostConnected() {
        window.addEventListener('resize', this.measure);
    }

    hostDisconnected() {
        window.removeEventListener('resize', this.measure);
        this.observer.disconnect();
        cancelAnimationFrame(this.frame);
    }

    hostUpdated() {
        for (const bar of this.host.querySelectorAll('.problem-bar, .notice-area, .tabs')) {
            this.observer.observe(bar);
        }
        this.measure();
    }

    measure() {
        const [problem, notice, tabs] = ['.problem-bar', '.notice-area', '.tabs'].map((selector) => this.partOfScreen(selector));
        this.host.classList.toggle('tabs-scroll', problem + notice + tabs > MOST_COVERED);
        this.host.classList.toggle('notice-scrolls', problem + notice > MOST_COVERED_BY_MESSAGES);
        this.host.classList.toggle('problem-scrolls', problem > MOST_COVERED_BY_MESSAGES);
    }

    partOfScreen(selector) {
        const bar = this.host.querySelector(selector);

        return bar ? bar.offsetHeight / window.innerHeight : 0;
    }
}
