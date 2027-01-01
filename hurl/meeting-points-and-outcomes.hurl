# Meeting points and outcomes: the lists to choose from, the lists of the admin, archiving and restoring, and the
# refusals. Neither can be deleted, so the two requests to add one use a name that is taken. The last outcome is archived
# and restored, as round-changes.hurl reports with the first.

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


GET {{baseUrl}}/api/v1/meeting-points
HTTP 200
[Asserts]
jsonpath "$.meetingPoints" isList
jsonpath "$.meetingPoints[?@.archived != false]" not exists

GET {{baseUrl}}/api/v1/outcomes
HTTP 200
[Asserts]
jsonpath "$.outcomes" isList
jsonpath "$.outcomes[?@.archived != false]" not exists

GET {{baseUrl}}/api/v1/admin/meeting-points
HTTP 200
[Captures]
meetingPointId: jsonpath "$.meetingPoints[?@.archived == false].id" nth -1
meetingPointName: jsonpath "$.meetingPoints[?@.archived == false].name" nth -1
[Asserts]
jsonpath "$.meetingPoints" isList

GET {{baseUrl}}/api/v1/admin/outcomes
HTTP 200
[Captures]
outcomeId: jsonpath "$.outcomes[?@.archived == false].id" nth -1
outcomeName: jsonpath "$.outcomes[?@.archived == false].name" nth -1
[Asserts]
jsonpath "$.outcomes" isList

POST {{baseUrl}}/api/v1/admin/outcomes
{
  "name": "{{outcomeName}}",
  "kind": "remarks"
}
HTTP 409
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:outcome_name_taken"
jsonpath "$.existingId" == "{{outcomeId}}"

PATCH {{baseUrl}}/api/v1/admin/outcomes/{{outcomeId}}
{
  "name": "{{outcomeName}}"
}
HTTP 204

POST {{baseUrl}}/api/v1/admin/outcomes/{{outcomeId}}/archive
HTTP 204

GET {{baseUrl}}/api/v1/outcomes
HTTP 200
[Asserts]
jsonpath "$.outcomes[?@.id == '{{outcomeId}}']" not exists

DELETE {{baseUrl}}/api/v1/admin/outcomes/{{outcomeId}}/archive
HTTP 204

GET {{baseUrl}}/api/v1/outcomes
HTTP 200
[Asserts]
jsonpath "$.outcomes[?@.id == '{{outcomeId}}']" exists

POST {{baseUrl}}/api/v1/admin/meeting-points
{
  "name": "{{meetingPointName}}"
}
HTTP 409
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:meeting_point_name_taken"
jsonpath "$.existingId" == "{{meetingPointId}}"

PATCH {{baseUrl}}/api/v1/admin/meeting-points/{{meetingPointId}}
{
  "name": "{{meetingPointName}}"
}
HTTP 204

# Rounds to come start at every meeting point of the sample data, so none can be archived. Restoring one that is not
# archived changes nothing.
POST {{baseUrl}}/api/v1/admin/meeting-points/{{meetingPointId}}/archive
HTTP 409
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:meeting_point_in_use"

DELETE {{baseUrl}}/api/v1/admin/meeting-points/{{meetingPointId}}/archive
HTTP 204

GET {{baseUrl}}/api/v1/meeting-points
HTTP 200
[Asserts]
jsonpath "$.meetingPoints[?@.id == '{{meetingPointId}}']" exists

PATCH {{baseUrl}}/api/v1/admin/meeting-points/0193a3c0-0000-7000-8000-000000000001
{
  "latitude": 52.1
}
HTTP 422
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:invalid_coordinates"

POST {{baseUrl}}/api/v1/admin/meeting-points/0193a3c0-0000-7000-8000-000000000001/archive
HTTP 404
[Asserts]
header "Content-Type" contains "application/problem+json"

POST {{baseUrl}}/api/v1/auth/logout
HTTP 204
