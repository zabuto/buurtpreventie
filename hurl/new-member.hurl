# A member from joining to erasure: the admin adds and invites them, they log in with the invitation and choose a
# password, and the admin deactivates, reactivates and erases them. A run leaves one erased member without a name.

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

# Email address and display name are unique, so each run makes its own.
POST {{baseUrl}}/api/v1/admin/members
{
  "email": "{{newUuid}}@example.org",
  "name": "Nora Field",
  "displayName": "Nora {{newUuid}}"
}
HTTP 201
[Captures]
memberId: jsonpath "$.id"

PATCH {{baseUrl}}/api/v1/admin/members/{{memberId}}
{
  "certified": true
}
HTTP 204

PUT {{baseUrl}}/api/v1/admin/members/{{memberId}}/roles
{
  "roles": ["walker", "analyst"]
}
HTTP 204

GET {{baseUrl}}/api/v1/admin/members/{{memberId}}
HTTP 200
[Captures]
newEmail: jsonpath "$.email"
[Asserts]
jsonpath "$.name" == "Nora Field"
jsonpath "$.certified" == true
jsonpath "$.roles" count == 2
jsonpath "$.roles" contains "walker"
jsonpath "$.roles" contains "analyst"

# The member never logged in, so the admin gets the secret to hand on without mail.
POST {{baseUrl}}/api/v1/admin/members/{{memberId}}/invitation
HTTP 201
[Captures]
secret: jsonpath "$.secret" redact
[Asserts]
jsonpath "$.secret" matches /^bpi_[0-9a-f]{64}$/

POST {{baseUrl}}/api/v1/auth/logout
HTTP 204

POST {{baseUrl}}/api/v1/auth/invitation
{
  "secret": "{{secret}}"
}
HTTP 204

GET {{baseUrl}}/api/v1/me
HTTP 200
[Asserts]
jsonpath "$.id" == "{{memberId}}"

PUT {{baseUrl}}/api/v1/me/password
{
  "password": "lantern-bridge-{{memberId}}"
}
HTTP 204

POST {{baseUrl}}/api/v1/auth/logout
HTTP 204

# An invitation works once.
POST {{baseUrl}}/api/v1/auth/invitation
{
  "secret": "{{secret}}"
}
HTTP 401
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:invitation_ended"

POST {{baseUrl}}/api/v1/auth/login
{
  "email": "{{newEmail}}",
  "password": "lantern-bridge-{{memberId}}"
}
HTTP 204

POST {{baseUrl}}/api/v1/auth/logout
HTTP 204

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

POST {{baseUrl}}/api/v1/admin/members/{{memberId}}/deactivation
HTTP 204

GET {{baseUrl}}/api/v1/admin/members/{{memberId}}
HTTP 200
[Asserts]
jsonpath "$.active" == false

DELETE {{baseUrl}}/api/v1/admin/members/{{memberId}}/deactivation
HTTP 204

GET {{baseUrl}}/api/v1/admin/members/{{memberId}}
HTTP 200
[Asserts]
jsonpath "$.active" == true

DELETE {{baseUrl}}/api/v1/admin/members/{{memberId}}
HTTP 204

GET {{baseUrl}}/api/v1/admin/members/{{memberId}}
HTTP 200
[Asserts]
jsonpath "$.active" == false
jsonpath "$.email" == null
jsonpath "$.name" == null
jsonpath "$.displayName" == null

POST {{baseUrl}}/api/v1/auth/logout
HTTP 204
