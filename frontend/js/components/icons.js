import { html, svg } from '../../vendor/lit-core.min.js';

const LINES = {
    home: svg`<path d="M3 10.5 12 3l9 7.5V21H3z"></path>`,
    calendar: svg`<rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M3 10h18M8 3v4M16 3v4"></path>`,
    chevron: svg`<path d="m9 6 6 6-6 6"></path>`,
    back: svg`<path d="m15 6-6 6 6 6"></path>`,
    tick: svg`<path d="M5 12.5 10 17l9-10"></path>`,
    close: svg`<path d="M6 6l12 12M18 6 6 18"></path>`,
    alert: svg`<circle cx="12" cy="12" r="9"></circle><path d="M12 7v6M12 16.5v.5"></path>`,
    warning: svg`<path d="M12 4 2.5 20h19zM12 10v4.5M12 17v.5"></path>`,
    share: svg`<path d="M12 3v12M8 7l4-4 4 4M8 10H6v10h12V10h-2"></path>`,
    add: svg`<rect x="4" y="4" width="16" height="16" rx="3"></rect><path d="M12 8v8M8 12h8"></path>`,
    copy: svg`<rect x="8.5" y="8.5" width="12" height="12" rx="2"></rect><path d="M4.5 15.5h-1V5a1.5 1.5 0 0 1 1.5-1.5h10.5v1"></path>`,
    offline: svg`<path d="M3 3l18 18M8.5 16.4a5 5 0 0 1 7 0M5 12.9a10 10 0 0 1 5.2-2.7M19 12.9a10 10 0 0 0-2.4-1.7M2 8.8a15 15 0 0 1 4.2-2.6M22 8.8A15 15 0 0 0 11 5M12 20h.01"></path>`,
    walker: svg`<circle cx="13.5" cy="4.5" r="2" fill="currentColor" stroke="none"></circle><path d="M9 21l2.5-6.5L14 17v4M11.5 14.5 13 9l-3.5 1.5L8 14M13 9l2 3.5 3 1"></path>`,
    clock: svg`<circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>`,
    external: svg`<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"></path>`,
    eye: svg`<path d="M2.5 12S6 5 12 5s9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z"></path><circle cx="12" cy="12" r="3"></circle>`,
    'eye-off': svg`<path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.4 10.4 0 0 1 12 5c6 0 9.5 7 9.5 7a17 17 0 0 1-3.1 4M6.6 6.6A17 17 0 0 0 2.5 12S6 19 12 19a9.7 9.7 0 0 0 5.4-1.6"></path>`,
    person: svg`<circle cx="12" cy="7.5" r="4"></circle><path d="M4 21v-.5a8 8 0 0 1 16 0v.5"></path>`,
    bell: svg`<path d="M18 9a6 6 0 0 0-12 0c0 5-3 8-3 8h18s-3-3-3-8M10.5 21a2 2 0 0 0 3 0"></path>`,
    contrast: svg`<circle cx="12" cy="12" r="9"></circle><path d="M12 3a9 9 0 0 1 0 18z" fill="currentColor"></path>`,
    globe: svg`<circle cx="12" cy="12" r="9"></circle><ellipse cx="12" cy="12" rx="4" ry="9"></ellipse><path d="M3 12h18"></path>`,
    link: svg`<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7L12 5M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7L12 19"></path>`,
    lifebuoy: svg`<circle cx="12" cy="12" r="9"></circle><circle cx="12" cy="12" r="4"></circle><path d="m5.6 5.6 3.6 3.6M14.8 14.8l3.6 3.6M18.4 5.6l-3.6 3.6M9.2 14.8l-3.6 3.6"></path>`,
    book: svg`<path d="M20 17V2H6.5a2.5 2.5 0 0 0-2.5 2.5v15A2.5 2.5 0 0 0 6.5 22H20v-5H6.5A2.5 2.5 0 0 0 4 19.5"></path>`,
    phone: svg`<rect x="6" y="3" width="12" height="18" rx="2"></rect><path d="M11 17.5h2"></path>`,
    download: svg`<path d="M12 4v11M7.5 10.5 12 15l4.5-4.5M4.5 20h15"></path>`,
    call: svg`<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"></path>`,
    mail: svg`<rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m3 7.5 9 6 9-6"></path>`,
    history: svg`<path d="M2 4v6h6M3.5 15a9 9 0 1 0 2-9.400L2 10M12 7v5l4 2"></path>`,
    shield: svg`<path d="M12 21s8-3.5 8-9.5V6l-8-3-8 3v5.5C4 17.5 12 21 12 21z"></path>`,
    accessibility: svg`<circle cx="12" cy="4.5" r="1"></circle><path d="M4.5 9l7.5 1 7.5-1M12 10v5M8.5 21l3.5-6 3.5 6"></path>`,
    'log-out': svg`<path d="M9 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h4M16 7l5 5-5 5M21 12H9"></path>`,
    check: svg`<path d="M9 11l3 3 8-8M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"></path>`,
};

/** An icon of 24 by 24 units in the colour of the text; decoration, so the text beside it says what it means. */
export function icon(name) {
    return html`<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">${LINES[name]}</svg>`;
}

const DRAWINGS = {
    'page-not-found': svg`<g transform="translate(-50 0)"><circle class="drawn-primary" cx="150" cy="64" r="34"></circle><text x="139" y="78" font-size="40">?</text></g>`,
    'under-construction': svg`<g transform="translate(-23 0)"><path class="drawn-thick" d="M70 128V84M150 128V84"></path><path class="drawn-filled" d="M60 64h100v22H60z"></path><path class="drawn-stripes" d="M72 64 62 86M92 64 82 86M112 64l-10 22M132 64l-10 22M152 64l-10 22"></path><path class="drawn-cone" d="M170 128l8-34 8 34z"></path><path class="drawn-cone" d="M173 116h10"></path></g>`,
    error: svg`<path class="drawn-thick" d="M100 30V128"></path><path class="drawn-faint" d="M100 38H42L30 50l12 12h58z"></path><path class="drawn-primary" d="M100 70h58l12 12-12 12h-58z"></path><text x="150" y="40" font-size="30">?</text>`,
    'error-offline': svg`<g transform="translate(-39 0)"><path class="drawn" d="M98 66a60 60 0 0 1 80 0M110 80a42 42 0 0 1 56 0M122 94a24 24 0 0 1 32 0"></path><circle class="drawn-dot" cx="138" cy="110" r="5"></circle><path class="drawn-primary" d="M100 40l78 80"></path></g>`,
};

/** The drawing on a dead-end screen; decoration. */
export function drawing(name) {
    return html`
        <svg class="drawing" viewBox="0 0 200 140" aria-hidden="true">
            <path class="drawn-ground" d="M12 128H188"></path>
            ${DRAWINGS[name]}
        </svg>
    `;
}
