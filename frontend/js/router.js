// `signedOut` marks a page for a visitor; on any other page a visitor gets the login page. `tab` is the tab a page
// belongs to; 'origin' keeps the tab the walker came from. `name` is the key of the page name. `offersLogout` puts the
// button to log out on a page that is under construction.
const ROUTES = [
    { pattern: '/', screen: 'start', tab: 'start' },
    { pattern: '/login', screen: 'login', signedOut: true },
    { pattern: '/login/code', screen: 'login-code', signedOut: true },
    { pattern: '/calendar', screen: 'under-construction', tab: 'calendar', name: 'page.calendar' },
    { pattern: '/my-rounds', screen: 'under-construction', tab: 'my-rounds', name: 'page.my_rounds' },
    { pattern: '/rounds/new', screen: 'under-construction', tab: 'origin', name: 'page.plan_round' },
    { pattern: '/rounds/:id', screen: 'under-construction', tab: 'origin', name: 'page.round' },
    { pattern: '/report/:id', screen: 'under-construction', tab: 'origin', name: 'page.report' },
    { pattern: '/account', screen: 'under-construction', name: 'page.account', offersLogout: true },
    { pattern: '/help', screen: 'under-construction', name: 'page.help' },
    { pattern: '/handbook', screen: 'under-construction', name: 'page.handbook' },
    { pattern: '/welcome/:secret', screen: 'under-construction', name: 'page.welcome', signedOut: true },
];

const UNKNOWN = { screen: 'page-not-found', tab: 'origin' };

function matches(pattern, path) {
    const expected = pattern.split('/');
    const actual = path.split('/');

    return expected.length === actual.length
        && expected.every((part, index) => (part.startsWith(':') ? actual[index] !== '' : part === actual[index]));
}

/** The route of a hash. A hash that is not a path of the app counts as Start, so no link leads out of the app. */
export function routeOf(hash) {
    const path = hash.startsWith('#/') ? hash.slice(1) : '/';

    return { path, ...(ROUTES.find((route) => matches(route.pattern, path)) || UNKNOWN) };
}

// How many pages of this visit lie before the current one. It is kept with each page in the history of the browser, so
// it is also right after the back button.
let depth = history.state ? history.state.depth : 0;
let hash = location.hash;
history.replaceState({ depth }, '');

window.addEventListener('popstate', () => {
    if (history.state) {
        depth = history.state.depth;
    } else {
        // A new page; a link to the page itself takes the place of the current one.
        depth += location.hash === hash ? 0 : 1;
        history.replaceState({ depth }, '');
    }
    hash = location.hash;
});

/** Goes to a page in place of the current one, so the back button skips a page that has no more use. */
export function replacePage(path) {
    history.replaceState({ depth }, '', `#${path}`);
    hash = location.hash;
}

/** The previous page, or Start for a walker who opened the app on this page. */
export function goBack() {
    if (depth > 0) {
        history.back();
    } else {
        location.hash = '#/';
    }
}
