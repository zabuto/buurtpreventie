# A round from planning to deletion, and a report and comments on rounds, as a coordinator who also walks. Needs
# coordinatorEmail, a member with both roles, and inAWeek and aMonthAgo. What it makes it deletes, so a run leaves only
# its entries in the audit log and its mails in Mailpit.

POST {{baseUrl}}/api/v1/auth/login
{
  "email": "{{coordinatorEmail}}",
  "password": "{{password}}",
  "rememberMe": false
}
HTTP 204

GET {{baseUrl}}/api/v1/me
HTTP 200
[Captures]
memberId: jsonpath "$.id"

GET {{baseUrl}}/api/v1/health
HTTP 200
[Captures]
now: header "Date" toDate "%a, %d %b %Y %H:%M:%S GMT" dateFormat "%Y-%m-%dT%H:%M:%SZ"

# Somebody else who walks, to sign up for the round.
GET {{baseUrl}}/api/v1/rounds?from={{now}}&to={{inAWeek}}
HTTP 200
[Captures]
staffedRoundId: jsonpath "$.rounds[?@.walkerCount > 1].id" nth 0

GET {{baseUrl}}/api/v1/rounds/{{staffedRoundId}}
HTTP 200
[Captures]
walkerId: jsonpath "$.walkers[?@.id != '{{memberId}}'].id" nth 0

POST {{baseUrl}}/api/v1/rounds
{
  "startsAt": "{{aMonthAgo}}"
}
HTTP 422
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:start_in_past"

POST {{baseUrl}}/api/v1/rounds
{
  "startsAt": "{{inAWeek}}",
  "startNote": "At the entrance"
}
HTTP 201
[Captures]
roundId: jsonpath "$.id"

PATCH {{baseUrl}}/api/v1/rounds/{{roundId}}
{
  "startNote": "At the bus stop"
}
HTTP 204

PUT {{baseUrl}}/api/v1/rounds/{{roundId}}/walkers/{{walkerId}}
HTTP 204

GET {{baseUrl}}/api/v1/rounds/{{roundId}}
HTTP 200
[Asserts]
jsonpath "$.startNote" == "At the bus stop"
jsonpath "$.ownerId" == "{{memberId}}"
jsonpath "$.walkers[*].id" count == 2
jsonpath "$.walkers[1].id" == "{{walkerId}}"

# The walker who withdraws passes the round on, and signs up once more as the second.
DELETE {{baseUrl}}/api/v1/rounds/{{roundId}}/walkers/me
HTTP 204

PUT {{baseUrl}}/api/v1/rounds/{{roundId}}/walkers/me
HTTP 204

GET {{baseUrl}}/api/v1/rounds/{{roundId}}
HTTP 200
[Asserts]
jsonpath "$.ownerId" == "{{walkerId}}"
jsonpath "$.walkerCount" == 2

DELETE {{baseUrl}}/api/v1/rounds/{{roundId}}/walkers/{{walkerId}}
HTTP 204

POST {{baseUrl}}/api/v1/rounds/{{roundId}}/comments
{
  "text": "Bring a torch."
}
HTTP 201
[Captures]
commentId: jsonpath "$.id"

GET {{baseUrl}}/api/v1/rounds/{{roundId}}
HTTP 200
[Asserts]
jsonpath "$.walkerCount" == 1
jsonpath "$.comments[0].id" == "{{commentId}}"
jsonpath "$.comments[0].text" == "Bring a torch."

DELETE {{baseUrl}}/api/v1/comments/{{commentId}}
HTTP 204

# Only a round that started can turn out not to be walked. That stays so for good, so no file records it.
POST {{baseUrl}}/api/v1/rounds/{{roundId}}/cancellation
{
  "reason": "Storm"
}
HTTP 409
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:round_not_started"

GET {{baseUrl}}/api/v1/rounds/{{roundId}}/history
HTTP 200
[Asserts]
jsonpath "$.entries[0].action" == "round.created"
jsonpath "$.entries[?@.action == 'round.changed']" exists
jsonpath "$.entries[?@.action == 'comment.deleted']" exists

DELETE {{baseUrl}}/api/v1/rounds/{{roundId}}
HTTP 204

GET {{baseUrl}}/api/v1/rounds/{{roundId}}
HTTP 404
[Asserts]
header "Content-Type" contains "application/problem+json"

# A round of the past month that was walked and has no report gets one, which the last request takes away.
GET {{baseUrl}}/api/v1/rounds?from={{aMonthAgo}}&to={{now}}
HTTP 200
[Captures]
walkedRoundId: jsonpath "$.rounds[?@.status == 'walked' && @.outcomeKind == null].id" nth 0

GET {{baseUrl}}/api/v1/outcomes
HTTP 200
[Captures]
outcomeId: jsonpath "$.outcomes[0].id"

POST {{baseUrl}}/api/v1/rounds/{{walkedRoundId}}/reports
{
  "outcomeId": "{{outcomeId}}",
  "note": "Street light out"
}
HTTP 201
[Captures]
reportId: jsonpath "$.id"

POST {{baseUrl}}/api/v1/rounds/{{walkedRoundId}}/reports
{
  "outcomeId": "{{outcomeId}}"
}
HTTP 409
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:round_already_reported"

GET {{baseUrl}}/api/v1/reports?from={{aMonthAgo}}&to={{now}}
HTTP 200
[Asserts]
jsonpath "$.reports[?@.id == '{{reportId}}'].note" == "Street light out"

GET {{baseUrl}}/api/v1/reports/summary?from={{aMonthAgo}}&to={{now}}
HTTP 200

GET {{baseUrl}}/api/v1/stats?from={{aMonthAgo}}&to={{now}}&groupBy=month
HTTP 200

DELETE {{baseUrl}}/api/v1/reports/{{reportId}}
HTTP 204

GET {{baseUrl}}/api/v1/rounds/{{walkedRoundId}}
HTTP 200
[Asserts]
jsonpath "$.report" == null

# A coordinator manages neither members nor settings. Both actions would change what the association has set, so the
# refusal is what a run can check.
POST {{baseUrl}}/api/v1/admin/members/mcp-allowed/reset
HTTP 403
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:access_denied"

DELETE {{baseUrl}}/api/v1/admin/settings/images/logo
HTTP 403
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:access_denied"

POST {{baseUrl}}/api/v1/auth/logout
HTTP 204
