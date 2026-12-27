/**
 * Makes the browser of a test behave as one too old for the app, as no engine in CI is that old. There every file with
 * newer syntax fails to parse, and a browser that knows no modules skips the app altogether.
 */
export async function actAsOldBrowser(page, { knowsModules }) {
    const contentType = 'text/javascript; charset=UTF-8';
    await page.route('**/app/syntax-check.js', (route) => route.fulfill({ contentType, body: 'too new for it' }));
    await page.route('**/app/js/main.js', (route) => route.fulfill({ contentType, body: knowsModules ? 'too new for it' : '' }));
}
