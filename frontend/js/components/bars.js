/** The part of the screen that the bars may cover. */
const MOST_COVERED = 0.5;

/**
 * Lets the bars scroll along with the page when they would cover more than half of the screen. A large text makes them
 * high, and a media query knows nothing of it: there `em` is the text size of the browser and not that of the app.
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
        for (const bar of this.bars) {
            this.observer.observe(bar);
        }
        this.measure();
    }

    get bars() {
        return this.host.querySelectorAll('.problem-bar, .notice-area, .tabs');
    }

    measure() {
        const height = Array.from(this.bars).reduce((total, bar) => total + bar.offsetHeight, 0);
        this.host.classList.toggle('bars-scroll', height > MOST_COVERED * window.innerHeight);
    }
}
