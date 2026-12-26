# The settings of the association: reading, an empty change, and the refusals of a weak colour, contact links outside
# their rules, a role that does not exist for MCP and a file that is no image. Nothing here changes a setting.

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


GET {{baseUrl}}/api/v1/admin/settings
HTTP 200
[Asserts]
jsonpath "$.associationName" exists
jsonpath "$.colorTheme" exists
jsonpath "$.primaryColor" exists
jsonpath "$.minimumWalkers" exists
jsonpath "$.apiAccess" exists
jsonpath "$.mcpRoles" isCollection
jsonpath "$.defaults" exists
jsonpath "$.contactLinks" isCollection
jsonpath "$.welcomeText" isString
jsonpath "$.welcomeText" not isEmpty
jsonpath "$.emergencyText" isString
jsonpath "$.emergencyText" not isEmpty

PATCH {{baseUrl}}/api/v1/admin/settings
{}
HTTP 204

PATCH {{baseUrl}}/api/v1/admin/settings
{
  "primaryColor": "#777777"
}
HTTP 422
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:insufficient_contrast"
jsonpath "$.setting" == "brand.primary"
jsonpath "$.ratio" == 4.17
jsonpath "$.required" == 4.5

PATCH {{baseUrl}}/api/v1/admin/settings
{
  "contactLinks": [{"name": "Report", "link": "http://example.org/report"}]
}
HTTP 422
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:invalid_contact_link"
jsonpath "$.field" == "contactLinks[0][link]"

PATCH {{baseUrl}}/api/v1/admin/settings
{
  "contactLinks": [{"name": "Report", "link": "14 0123"}, {"name": "Emergency", "link": "112"}]
}
HTTP 422
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:emergency_number_as_contact_link"
jsonpath "$.field" == "contactLinks[1][link]"

PATCH {{baseUrl}}/api/v1/admin/settings
{
  "contactLinks": [{"name": "", "link": "14 0123"}]
}
HTTP 422
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:invalid_contact_link"
jsonpath "$.field" == "contactLinks[0][name]"

PATCH {{baseUrl}}/api/v1/admin/settings
{
  "contactLinks": [{"name": "Report"}]
}
HTTP 422
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:invalid_contact_link"
jsonpath "$.field" == "contactLinks[0][link]"

# A member gets the contact links as a list and the version; without a login both are null (public.hurl).
GET {{baseUrl}}/api/v1/config
HTTP 200
[Asserts]
jsonpath "$.contactLinks" isCollection
jsonpath "$.version" isString

PATCH {{baseUrl}}/api/v1/admin/settings
{
  "mcpRoles": ["member"]
}
HTTP 422
[Asserts]
jsonpath "$.violations[0].field" == "mcpRoles[0]"

PUT {{baseUrl}}/api/v1/admin/settings/images/logo
Content-Type: image/png
`Buurtpreventie`
HTTP 422
[Asserts]
jsonpath "$.type" == "urn:buurtpreventie:problem:unsupported_image"
jsonpath "$.condition" == "format"

# A version of an image that no setting names is not found.
GET {{baseUrl}}/api/v1/media/brand/logo-512-0000000000000000.png
HTTP 404
[Asserts]
header "Content-Type" contains "application/problem+json"

POST {{baseUrl}}/api/v1/auth/logout
HTTP 204
