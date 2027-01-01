import { formatDay, formatPast, formatTime } from './dates.js';
import { t } from './i18n.js';

/** A round that was deleted has no date; its line says "a round". */
const ofRound = (dated, undated) => ({ roundStartsAt }) => (roundStartsAt ? dated : undated);

/** The line that the new value of a field picks. */
const byNewValue = (field, texts) => ({ changes }) => changes[field] && texts[changes[field].new];

function contactDetails({ changes }) {
    if (changes.phone && changes.address) {
        return 'activity.phone_and_address';
    }
    if (changes.phone) {
        return 'activity.phone';
    }

    return changes.address && 'activity.address';
}

// The lines of docs/design/walker/mobile/my-activity.md, by action with "_" for its dot. ActivityLinesTest holds this
// table to the actions of the API.
const LINES = {
    participation_signed_up: ofRound('activity.signed_up', 'activity.signed_up_some'),
    participation_withdrawn: ofRound('activity.withdrawn', 'activity.withdrawn_some'),
    participation_walker_removed: ofRound('activity.walker_removed', 'activity.walker_removed_some'),
    participation_withdrawn_automatically: ofRound('activity.walker_withdrawn', 'activity.walker_withdrawn_some'),
    round_created: ofRound('activity.round_created', 'activity.round_created_some'),
    round_changed: ofRound('activity.round_changed', 'activity.round_changed_some'),
    round_cancelled: ofRound('activity.round_cancelled', 'activity.round_cancelled_some'),
    round_deleted: 'activity.round_deleted',
    comment_added: ofRound('activity.comment_added', 'activity.comment_added_some'),
    comment_deleted: ofRound('activity.comment_deleted', 'activity.comment_deleted_some'),
    report_submitted: ofRound('activity.report_submitted', 'activity.report_submitted_some'),
    report_deleted: ofRound('activity.report_deleted', 'activity.report_deleted_some'),
    account_logged_in: byNewValue('method', {
        code: 'activity.logged_in_code',
        password: 'activity.logged_in_password',
        invitation: 'activity.logged_in_invitation',
    }),
    account_password_changed: 'activity.password_set',
    account_invitation_issued: 'activity.invitation_sent',
    account_mailed_logins_ended: 'activity.mailed_logins_ended',
    account_remembered_logins_ended: 'activity.logged_out_everywhere',
    account_old_address_access_ended: 'activity.old_address_ended',
    account_erased: 'activity.member_erased',
    audit_actor_name_erased: 'activity.member_erased',
    member_contact_details_changed: contactDetails,
    member_consent_changed: byNewValue('consentContactShare', { true: 'activity.contact_shown', false: 'activity.contact_hidden' }),
    member_open_round_notifications_changed: byNewValue('notifyOpenRounds', { true: 'activity.mail_on', false: 'activity.mail_off' }),
    member_language_changed: byNewValue('language', { nl: 'activity.language_nl', en: 'activity.language_en' }),
    member_added: 'activity.member_added',
    member_changed: 'activity.member_changed',
    member_roles_changed: 'activity.roles_changed',
    member_deactivated: 'activity.member_deactivated',
    member_reactivated: 'activity.member_reactivated',
    member_erased: 'activity.member_erased',
    api_token_created: 'activity.integration_created',
    api_token_revoked: 'activity.integration_revoked',
    api_token_limit_reached: 'activity.integration_limit',
    meeting_point_created: 'activity.meeting_point_created',
    meeting_point_changed: 'activity.meeting_point_changed',
    meeting_point_archived: 'activity.meeting_point_archived',
    meeting_point_restored: 'activity.meeting_point_restored',
    outcome_created: 'activity.outcome_created',
    outcome_changed: 'activity.outcome_changed',
    outcome_archived: 'activity.outcome_archived',
    outcome_restored: 'activity.outcome_restored',
    setting_changed: 'activity.settings_changed',
    setting_image_changed: 'activity.image_changed',
};

/** What happened, for an entry of GET /me/activity. An action without a line never shows its code. */
export function describeEntry(entry) {
    const line = LINES[entry.action.replace('.', '_')];
    const key = typeof line === 'function' ? line(entry) : line;
    const { roundStartsAt } = entry;

    return t(key || 'activity.unknown', roundStartsAt ? { date: formatDay(roundStartsAt), time: formatTime(roundStartsAt) } : {});
}

/** When it happened: "Today, 09:12" or "12 November, 18:02". */
export function whenOf({ occurredAt }) {
    return formatPast(occurredAt, new Date());
}
