const MINUTE = 60 * 1000;

/**
 * The time for a screen that changes with it: `now` moves on at the start of every minute, as rounds start on a whole
 * minute, and when the app becomes visible, because the timers of a phone stand still while it sleeps.
 */
export class MinuteClock {
    constructor(host) {
        this.host = host;
        this.now = new Date();
        this.tick = this.tick.bind(this);
        host.addController(this);
    }

    hostConnected() {
        document.addEventListener('visibilitychange', this.tick);
        this.tick();
    }

    hostDisconnected() {
        document.removeEventListener('visibilitychange', this.tick);
        clearTimeout(this.timer);
    }

    tick() {
        clearTimeout(this.timer);
        this.now = new Date();
        this.timer = setTimeout(this.tick, MINUTE - (this.now.getTime() % MINUTE));
        this.host.requestUpdate();
    }
}
