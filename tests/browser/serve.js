// Starts everything the browser tests talk to: an empty database of its own with the sample data set "test", the app on
// PHP's built-in server, and HTTPS in front of it, because the session cookie is refused without HTTPS. Playwright
// starts this script and stops it with SIGTERM.
import { spawn, spawnSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { mkdtempSync, readFileSync, rmSync } from 'node:fs';
import http from 'node:http';
import https from 'node:https';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { APP_PORT, DATABASE, HTTPS_PORT, ORIGIN } from './support/address.js';

const projectRoot = path.resolve(import.meta.dirname, '../..');
const php = process.env.PHP_BINARY || 'php';

if (!process.env.DATABASE_URL) {
    console.error('DATABASE_URL is not set. With the Symfony CLI, "symfony run" sets it from the database container.');
    process.exit(1);
}

// Only the server and the account come from DATABASE_URL: the tables of the database it names stay untouched.
const databaseUrl = new URL(process.env.DATABASE_URL);
databaseUrl.pathname = `/${DATABASE}`;

const temporaryFolder = mkdtempSync(path.join(tmpdir(), 'buurtpreventie-browser-'));
const environment = {
    ...process.env,
    APP_DEBUG: '0',
    APP_SECRET: randomBytes(32).toString('hex'),
    AUDIT_SECRET: randomBytes(32).toString('hex'),
    APP_SHARE_DIR: path.join(temporaryFolder, 'share'),
    STATE_DIR: path.join(temporaryFolder, 'state'),
    UPLOAD_DIR: path.join(temporaryFolder, 'uploads'),
    DATABASE_URL: databaseUrl.href,
    DEFAULT_URI: ORIGIN,
    SYMFONY_TRUSTED_PROXIES: '127.0.0.1',
    PHP_CLI_SERVER_WORKERS: '6',
};

/** The sample data command exists in dev only, while the tests run against the app as an association runs it. */
function environmentFor(name) {
    return { ...environment, APP_ENV: name, APP_CACHE_DIR: path.join(temporaryFolder, 'cache', name) };
}

function run(command, commandArguments, options = {}) {
    const result = spawnSync(command, commandArguments, { cwd: projectRoot, encoding: 'utf8', ...options });
    if (result.status !== 0) {
        console.error(`${command} ${commandArguments.join(' ')}\n${result.error || ''}${result.stdout || ''}${result.stderr || ''}`);
        rmSync(temporaryFolder, { recursive: true, force: true });
        process.exit(1);
    }
}

function runConsole(...commandArguments) {
    run(php, ['bin/console', ...commandArguments, '--no-interaction'], { env: environmentFor('dev') });
}

runConsole('doctrine:database:drop', '--force', '--if-exists');
runConsole('doctrine:database:create');
runConsole('doctrine:migrations:migrate');
runConsole('app:fixtures:load', 'test');
run(php, ['bin/console', 'cache:warmup'], { env: environmentFor('prod') });

const keyFile = path.join(temporaryFolder, 'tls-key');
const certificateFile = path.join(temporaryFolder, 'tls-certificate');
run('openssl', [
    'req', '-x509', '-newkey', 'ec', '-pkeyopt', 'ec_paramgen_curve:prime256v1', '-nodes', '-days', '2',
    '-subj', '/CN=localhost', '-addext', 'subjectAltName=DNS:localhost', '-keyout', keyFile, '-out', certificateFile,
]);

// Without the E in variables_order the built-in server hides the environment from Symfony, and a .env.local would decide
// which database and mail server the tests use. A process group of its own lets the workers stop with the server.
// With expose_php on, PHP names its version in a header that the app has to remove.
const app = spawn(php, ['-d', 'variables_order=EGPCS', '-d', 'expose_php=1', '-S', `127.0.0.1:${APP_PORT}`, '-t', 'public', 'tests/browser/server.php'], {
    cwd: projectRoot,
    env: environmentFor('prod'),
    detached: true,
    stdio: ['ignore', 'ignore', process.env.SERVER_LOG ? 'inherit' : 'ignore'],
});

const agent = new http.Agent({ keepAlive: false });
const proxy = https.createServer({ key: readFileSync(keyFile), cert: readFileSync(certificateFile) }, (request, response) => {
    const headers = { ...request.headers, 'x-forwarded-proto': 'https' };
    // Safari on iOS 15 sends none of these, and no browser lets a page leave them out.
    if (headers['x-test-browser'] === 'ios-15') {
        for (const name of ['origin', 'referer', 'sec-fetch-site', 'sec-fetch-mode', 'sec-fetch-dest']) {
            delete headers[name];
        }
    }
    delete headers['x-test-browser'];

    const forwarded = http.request(
        { host: '127.0.0.1', port: APP_PORT, method: request.method, path: request.url, headers, agent },
        (answer) => {
            response.writeHead(answer.statusCode, answer.headers);
            answer.pipe(response);
        },
    );
    forwarded.on('error', () => {
        if (!response.headersSent) {
            response.writeHead(502);
        }
        response.end();
    });
    request.pipe(forwarded);
});
proxy.listen(HTTPS_PORT, 'localhost');

let stopping = false;
function stop(code) {
    if (stopping) {
        return;
    }
    stopping = true;
    proxy.close();
    try {
        process.kill(-app.pid);
    } catch (error) {
        if (error.code !== 'ESRCH') {
            throw error;
        }
    }
    rmSync(temporaryFolder, { recursive: true, force: true });
    process.exit(code);
}
process.on('SIGTERM', () => stop(0));
process.on('SIGINT', () => stop(0));
app.on('exit', () => stop(1));
