import { request } from '@playwright/test';
import { randomBytes, randomInt } from 'node:crypto';
import { ORIGIN } from './address.js';

const ADMIN = { email: 'beheer@example.org', password: 'voorbeeld-wachtwoord-buurt' };
export const PASSWORD = 'lantern bicycle harbour';

async function connect() {
    return request.newContext({
        baseURL: ORIGIN,
        ignoreHTTPSErrors: true,
        extraHTTPHeaders: { Origin: ORIGIN, 'X-Forwarded-For': `10.${randomInt(256)}.${randomInt(256)}.${randomInt(1, 255)}` },
    });
}

async function send(client, method, path, data) {
    const answer = await client.fetch(`/api/v1${path}`, { method, data });
    if (!answer.ok()) {
        throw new Error(`${method} ${path} answered ${answer.status()}: ${await answer.text()}`);
    }

    return answer.status() === 204 ? null : answer.json();
}

/** A new walker who never logged in, made as an association does it: by an admin, who gets the secret of the link. */
export async function inviteWalker(firstName) {
    const mark = randomBytes(4).toString('hex');
    const member = { name: `${firstName} Example`, displayName: `${firstName} ${mark}`, email: `${firstName.toLowerCase()}.${mark}@example.org` };

    const admin = await connect();
    await send(admin, 'POST', '/auth/login', ADMIN);
    const { id } = await send(admin, 'POST', '/admin/members', { name: member.name, displayName: member.displayName, email: member.email, roles: ['walker'] });
    const { secret } = await send(admin, 'POST', `/admin/members/${id}/invitation`);
    await admin.dispose();

    return { ...member, secret };
}

/** A new walker who accepted the invitation and set a password. */
export async function createWalker(firstName) {
    const { secret, ...member } = await inviteWalker(firstName);
    const client = await connect();
    await send(client, 'POST', '/auth/invitation', { secret });
    await send(client, 'PUT', '/me/password', { password: PASSWORD });

    return {
        ...member,
        password: PASSWORD,
        /** Plans a round as this walker, who is on it from then on, and gives its id. */
        async planRound(startsAt) {
            const { id: roundId } = await send(client, 'POST', '/rounds', { startsAt: startsAt.toISOString().replace(/\.\d+Z$/, '+00:00') });

            return roundId;
        },
        /** Signs up for a round, as another device of this walker would. */
        async signUp(roundId) {
            await send(client, 'PUT', `/rounds/${roundId}/walkers/me`);
        },
    };
}

/** The code of the newest mail to an address. The mail leaves after the response, so it may take a moment. */
export async function mailedCode(email) {
    const mailpit = await request.newContext({ baseURL: process.env.MAILER_WEB_URL });
    try {
        for (let attempt = 0; attempt < 50; attempt++) {
            const { messages } = await (await mailpit.get('/api/v1/search', { params: { query: `to:"${email}" subject:inlogcode`, limit: 1 } })).json();
            if (messages.length > 0) {
                const { Text: text } = await (await mailpit.get(`/api/v1/message/${messages[0].ID}`)).json();

                return /\d{3} \d{3}/.exec(text)[0];
            }
            await new Promise((resolve) => setTimeout(resolve, 200));
        }
    } finally {
        await mailpit.dispose();
    }
    throw new Error(`No mail with a code arrived for ${email}.`);
}
