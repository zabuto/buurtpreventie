# Rounds as the admin, who reads them but walks none. Needs inAWeek and aMonthAgo: the end of
# the period to come and the start of the period behind.

POST {{baseUrl}}/api/v1/auth/login
{
  "email": "{{email}}",
  "password": "{{password}}",
  "rememberMe": false
}
HTTP 204

POST {{baseUrl}}/api/v1/auth/confirm
{
  "password": "{{password}}"
}
HTTP 204


# The moment of the server starts the period; a + in a query string reads as a space, so it ends in Z.
GET {{baseUrl}}/api/v1/health
HTTP 200
[Captures]
now: header "Date" toDate "%a, %d %b %Y %H:%M:%S GMT" dateFormat "%Y-%m-%dT%H:%M:%SZ"

GET {{baseUrl}}/api/v1/rounds?from={{now}}&to={{inAWeek}}
HTTP 200
[Captures]
roundId: jsonpath "$.rounds[?@.walkerCount > 0].id" nth 0
[Asserts]
jsonpath "$.rounds" isList
jsonpath "$.rounds[?!@.status]" not exists
jsonpath "$.rounds[?!@.walkerCount]" not exists
jsonpath "$.rounds[?!@.minimumWalkers]" not exists
jsonpath "$.rounds[?!@.maximumWalkers]" not exists
jsonpath "$.rounds[?!@.openSpots]" not exists
jsonpath "$.rounds[?!@.daypart]" not exists
jsonpath "$.rounds[?!@.walkers]" not exists

# A round with walkers: each walker has these four keys, and the first exactly these.
GET {{baseUrl}}/api/v1/rounds/{{roundId}}
HTTP 200
[Asserts]
jsonpath "$.walkers" isList
jsonpath "$.walkers" not isEmpty
jsonpath "$.status" exists
jsonpath "$.walkerCount" exists
jsonpath "$.minimumWalkers" exists
jsonpath "$.maximumWalkers" exists
jsonpath "$.openSpots" exists
jsonpath "$.daypart" exists
# The admin walks and coordinates no rounds, so nothing is offered.
jsonpath "$.actions" isEmpty
jsonpath "$.walkers[?!@.id]" not exists
jsonpath "$.walkers[?!@.displayName]" not exists
jsonpath "$.walkers[?!@.name]" not exists
jsonpath "$.walkers[?!@.phone]" not exists
jsonpath "$.walkers[0].*" count == 4

# A walked round with a report: how the report came in is for every member, the note and the comments are not.
GET {{baseUrl}}/api/v1/rounds?from={{aMonthAgo}}&to={{now}}
HTTP 200
[Captures]
reportedRoundId: jsonpath "$.rounds[?@.outcomeKind != null].id" nth 0

GET {{baseUrl}}/api/v1/rounds/{{reportedRoundId}}
HTTP 200
[Asserts]
jsonpath "$.report.outcomeKind" isString
jsonpath "$.report.channel" isString
jsonpath "$.report.note" == null
jsonpath "$.comments" isEmpty

# The admin walks no rounds, so no gap is one of theirs.
GET {{baseUrl}}/api/v1/staffing-gaps
HTTP 200
[Asserts]
jsonpath "$.gaps" isList
jsonpath "$.gaps[?@.signedUp != false]" not exists
jsonpath "$.gaps[?!@.walkers]" not exists

GET {{baseUrl}}/api/v1/staffing-gaps?days=32
HTTP 422
[Asserts]
jsonpath "$.violations[0].field" == "days"

# Only walked rounds without a report.
GET {{baseUrl}}/api/v1/me/rounds?view=to_report
HTTP 200
[Asserts]
jsonpath "$.rounds" isList
jsonpath "$.rounds[?@.status != 'walked']" not exists
jsonpath "$.rounds[?@.reported != false]" not exists
jsonpath "$.rounds[?!@.walkers]" not exists

GET {{baseUrl}}/api/v1/me/rounds?view=all
HTTP 422
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:invalid_period"

GET {{baseUrl}}/api/v1/rounds?from=2026-01-01T00:00:00Z&to=2026-06-01T00:00:00Z
HTTP 422
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:invalid_period"

# The admin walks no rounds: signing up is refused before the round is looked up.
PUT {{baseUrl}}/api/v1/rounds/0193a3c0-0000-7000-8000-000000000001/walkers/me
HTTP 403
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:access_denied"

# Only analysts and coordinators list the reports, summarise them and read the statistics.
GET {{baseUrl}}/api/v1/reports?from=2026-11-01T00:00:00Z&to=2026-12-01T00:00:00Z
HTTP 403
[Asserts]
header "Content-Type" contains "application/problem+json"

GET {{baseUrl}}/api/v1/reports/summary?from=2026-11-01T00:00:00Z&to=2026-12-01T00:00:00Z
HTTP 403
[Asserts]
header "Content-Type" contains "application/problem+json"

GET {{baseUrl}}/api/v1/stats?from=2026-11-01T00:00:00Z&to=2026-12-01T00:00:00Z&groupBy=month
HTTP 403
[Asserts]
header "Content-Type" contains "application/problem+json"

# Only a coordinator reads the history of a round.
GET {{baseUrl}}/api/v1/rounds/0193a3c0-0000-7000-8000-000000000001/history
HTTP 403
[Asserts]
header "Content-Type" contains "application/problem+json"

POST {{baseUrl}}/api/v1/rounds/0193a3c0-0000-7000-8000-000000000001/comments
{
  "text": "Mooie avond."
}
HTTP 404
[Asserts]
header "Content-Type" contains "application/problem+json"

DELETE {{baseUrl}}/api/v1/reports/0193a3c0-0000-7000-8000-000000000001
HTTP 404
[Asserts]
header "Content-Type" contains "application/problem+json"

POST {{baseUrl}}/api/v1/auth/logout
HTTP 204
