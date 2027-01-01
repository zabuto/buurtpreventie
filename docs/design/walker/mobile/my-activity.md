# Mijn activiteit

The lines behind [`my-activity.png`](my-activity.png), approved on 26 December 2026, in Dutch and English. The image
shows five of them, this page has them all.

## How a line reads

- A line starts with what happened, never with "Je" or "You": "Ingelogd met een code".
- It is short and at B1, without a full stop. The day and time it happened stand below it.
- `{date}` is the day of the round, such as "donderdag 19 november". `{time}` is its start, and stands only where the
  round itself was the choice: planning it, signing up and withdrawing.
- A round that was deleted has no date. Its lines then say "een ronde", such as "Aangemeld voor een ronde".
- A line never names another member: the API leaves out who an entry is about.

## Lines

| Action | Dutch | English |
| --- | --- | --- |
| `participation.signed_up` | Aangemeld voor de ronde van {date}, {time} | Signed up for the round of {date}, {time} |
| `participation.withdrawn` | Afgemeld voor de ronde van {date}, {time} | Withdrawn from the round of {date}, {time} |
| `round.created` | Ronde gepland op {date}, {time} | Round planned on {date}, {time} |
| `round.changed` | Ronde van {date} gewijzigd | Round of {date} changed |
| `round.cancelled` | Gemeld dat de ronde van {date} niet doorging | Reported that the round of {date} did not take place |
| `round.deleted` | Ronde verwijderd | Round deleted |
| `comment.added` | Opmerking geplaatst bij de ronde van {date} | Comment added to the round of {date} |
| `comment.deleted` | Opmerking verwijderd bij de ronde van {date} | Comment deleted from the round of {date} |
| `report.submitted` | Resultaat gemeld van de ronde van {date} | Result reported for the round of {date} |
| `report.deleted` | Resultaat verwijderd van de ronde van {date} | Result deleted for the round of {date} |
| `account.logged_in`, `method` is `code` | Ingelogd met een code | Logged in with a code |
| `account.logged_in`, `method` is `password` | Ingelogd met een wachtwoord | Logged in with a password |
| `account.logged_in`, `method` is `invitation` | Ingelogd met een uitnodiging | Logged in with an invitation |
| `account.password_changed` | Wachtwoord ingesteld | Password set |
| `member.contact_details_changed`, `phone` | Telefoonnummer gewijzigd | Phone number changed |
| `member.contact_details_changed`, `address` | Adres gewijzigd | Address changed |
| `member.contact_details_changed`, both | Telefoonnummer en adres gewijzigd | Phone number and address changed |
| `member.consent_changed` to `true` | Telefoon en adres zichtbaar gemaakt voor andere lopers | Phone and address made visible to other walkers |
| `member.consent_changed` to `false` | Telefoon en adres verborgen voor andere lopers | Phone and address hidden from other walkers |
| `member.open_round_notifications_changed` to `true` | Mail over open rondes aangezet | Email about open rounds turned on |
| `member.open_round_notifications_changed` to `false` | Mail over open rondes uitgezet | Email about open rounds turned off |
| `member.language_changed` to `nl` | Taal ingesteld op Nederlands | Language set to Dutch |
| `member.language_changed` to `en` | Taal ingesteld op Engels | Language set to English |
| `api_token.created` | Koppeling gemaakt | Integration created |
| `api_token.revoked` | Koppeling ingetrokken | Integration revoked |
| `api_token.limit_reached` | Daglimiet van een koppeling bereikt | Daily limit of an integration reached |

A coordinator or admin also sees what they did in that role:

| Action | Dutch | English |
| --- | --- | --- |
| `participation.walker_removed` | Loper afgemeld voor de ronde van {date} | Walker removed from the round of {date} |
| `participation.withdrawn_automatically` | Loper automatisch afgemeld voor de ronde van {date} | Walker automatically withdrawn from the round of {date} |
| `member.added` | Lid toegevoegd | Member added |
| `member.changed` | Gegevens van een lid gewijzigd | Details of a member changed |
| `member.roles_changed` | Rollen van een lid gewijzigd | Roles of a member changed |
| `member.deactivated` | Lid op non-actief gezet | Member deactivated |
| `member.reactivated` | Lid weer actief gemaakt | Member reactivated |
| `member.erased`, `account.erased`, `audit.actor_name_erased` | Gegevens van een lid gewist | Details of a member erased |
| `account.invitation_issued` | Uitnodiging gestuurd | Invitation sent |
| `account.mailed_logins_ended` | Codes en uitnodigingen van een lid gestopt | Codes and invitations of a member ended |
| `account.remembered_logins_ended` | Lid overal uitgelogd | Member logged out everywhere |
| `account.old_address_access_ended` | Toegang via oud e-mailadres gestopt | Access through old email address ended |
| `meeting_point.created` | Startpunt toegevoegd | Meeting point added |
| `meeting_point.changed` | Startpunt gewijzigd | Meeting point changed |
| `meeting_point.archived` | Startpunt gearchiveerd | Meeting point archived |
| `meeting_point.restored` | Startpunt teruggezet | Meeting point restored |
| `outcome.created` | Uitkomst toegevoegd | Outcome added |
| `outcome.changed` | Uitkomst gewijzigd | Outcome changed |
| `outcome.archived` | Uitkomst gearchiveerd | Outcome archived |
| `outcome.restored` | Uitkomst teruggezet | Outcome restored |
| `setting.changed` | Instellingen gewijzigd | Settings changed |
| `setting.image_changed` | Logo of afbeelding gewijzigd | Logo or image changed |

An action without a line of its own reads "Iets gewijzigd" ("Something changed"), so a new action never shows its code.

Four actions have no line, because the system does them and they are in nobody's own list:
`account.login_code_requested`, `account.login_failed`, `participation.reminded` and `round.buddy_call_sent`.

## Behind it

`GET /api/v1/me/activity` gives the entries, 50 at a time. The lines with `{date}` and `{time}` take both from
`roundStartsAt`, the start of the round. It is null for a deleted round and for an entry that is not about a round.
