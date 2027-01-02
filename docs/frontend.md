# Frontend

The app for walkers in `frontend/`, served on `/app/`. It is written in [Lit](https://lit.dev) without a build step: the
browser loads the files as they are in the repository, and Lit is one vendored file in `frontend/vendor/`. The oldest
supported browser is Safari 15.0, so the scripts are ES2021. Why Lit, and why without a build step:
[ADR 0010](adr/0010-lit-frontend.md).

## Files

| File | Holds |
|---|---|
| `index.html` | The page with `<bp-app>`, the notice without JavaScript and the text for a failure without texts |
| `load-failure.js`, `unsupported.js` | The notices for an app that cannot load and a browser too old for it, both ES5 |
| `syntax-check.js` | One line of ES2021: a browser that cannot read it gets `unsupported.js` instead of an empty page |
| `app.css` | All styles; colours are variables, sizes are in rem |
| `appearance.js` | Light or dark and the text size a member chose, applied before the first paint; ES5 |
| `.htaccess` | The security headers, caching and compression of these files, on Apache |
| `js/main.js` | The module `index.html` loads, which starts the app |
| `js/api.js` | The only file of the app that calls the API, with every endpoint in one table; `unsupported.js` fetches the public settings itself |
| `js/router.js` | The table of pages behind the `#` of the address |
| `js/session.js` | `Session`: who is logged in and the way in and out; the request for a code that the device keeps |
| `js/i18n.js`, `i18n/*.json` | The texts, in Dutch and English, and which of the two the app speaks |
| `js/initials.js` | The initials of a member |
| `js/rounds.js` | When a round is under way |
| `js/paragraphs.js`, `js/phone-numbers.js` | The paragraphs of a text of the association, and the phone numbers in it that become a button |
| `js/dates.js` | Moments, days, times and the greeting, on the clock of the Netherlands |
| `js/scopes.js` | What an integration may do, in words |
| `js/activity.js` | What an entry of the audit log says on My activity, and when it happened |
| `js/theme.js` | The colours of the association |
| `js/components/app.js` | `<bp-app>`: everything around a screen, and which screen the address asks for |
| `js/components/announcements.js` | `Announcements`: the notice above the tab bar and the problem below the top bar |
| `js/components/confirmation.js` | `Confirmation`: the part of a page that asks for a code from the mail before a sensitive action |
| `js/components/password-saving.js` | `PasswordSaving`: the code, when one is needed, and then the new password, for both pages that set one |
| `js/components/` | `Element` and `Screen`, the bases of every component; the password field, the code field and messages in a form, icons, fetching data again, the time, focus clear of the bars |
| `js/screens/` | One component per screen |

## Adding a screen

1. Give the row of the page in `ROUTES` (`js/router.js`) the name of the screen; a page without a screen has
   `under-construction`. A page a visitor may open has `signedOut`. A screen gets the part of the address at a `:name`
   as `parameter` of the route.
2. Make `js/screens/<name>.js` with a class that extends `Screen`. It gives a `pageTitle` and renders one
   `<h1 tabindex="-1">`. A page with `titleInBar` in its row has its heading in the top bar, where `<bp-app>` renders it.
3. Import the file in `js/components/app.js` and add the screen to `renderScreen()`.
4. Add its endpoints to `ENDPOINTS` in `js/api.js`, one per line: `FrontendApiContractTest` holds each row to the API
   description.
5. Add its texts to both files in `i18n/`: `FrontendTextsTest` refuses a missing and an unused text, and
   `TranslationKeysTest` a text that one of the two lacks.
6. Give a page below the tabs or My account a way back: the app on a home screen has no back button of a browser. With
   `back` in its row, `<bp-app>` renders a link to that page in the top bar. On a page that is under construction, the
   button "Back" is that way. `router.spec.js` checks each address. A page for one step, such as "Set a password",
   also has `isModal`: the link reads "Cancel" and the tabs are gone. A page that has `confirmsFirst` is so only while
   it asks for a code.
7. Test what it does in `tests/browser/specs/behaviour/`, and each of its states in `specs/appearance/` with
   `expectGoodAppearance()` ([browser tests](testing.md#browser-tests)).

## Components

- **Light DOM.** A component renders into the page itself, not into a shadow root. `app.css` styles everything, and a
  `<label>` or `aria-describedby` reaches a field in another component. An `id` therefore has to be unique on the page.
- **Properties go down, events go up.** `<bp-app>` gives a screen its `config` and `member` with `.member=${…}`. A
  screen reports with `this.send('notice', …)`; the comment above the class `App` lists the events. A screen never
  changes the member, the notice or another screen itself. `Session` and `Announcements` belong to `<bp-app>` and listen
  to the events that are theirs; after a change they ask it to render with `requestUpdate()`. A screen that saved
  something about the member sends `member-changed` with those fields, so the next screen has them. The page Language
  alone gets a function, `choose`, because it has to know whether the choice held.
- **Reactive properties** stand in `static get properties()` and get their first value in the constructor, because
  class fields are not in ES2021 and would hide the accessors of Lit. A property for the component alone has
  `state: true`.
- **Values that change nothing on the screen**, such as `isSending` of a form, are ordinary properties.
- **Small shared parts** without a state of their own are functions that give a template, such as `errorMessage()`.

## Starting, and the language

1. The app fetches the texts in the language of the phone and names that language on `<html>`: `nl` for a phone in
   Dutch, `en` for any other. A failure from here on is told in it.
2. It fetches `GET /config`, and then `GET /me` unless `loggedIn` in that answer is false: for a visitor the 401 of
   `GET /me` would stand in the console of the browser as an error. `js/api.js` sends the language of the page as
   `Accept-Language`, which picks the language of a standard text in the settings.
3. A member with another language gets the texts and `GET /config` in that language. A visitor keeps the language of the
   phone.
4. When `GET /config` fails, the app asks `GET /me` all the same: SOS and contact shows without the settings, and a
   member has the link to it. When `GET /me` fails, nobody knows who is there (`isUnrecognised` in
   `js/components/app.js`): "Something went wrong here" then shows without an association, a member or a link. Without a
   connection the link is there. A visitor has none.
5. For a member without a language the app sends the one on the screen with `PATCH /me`, once per start or login. When
   that fails, nobody is told and the next start tries it.

After a login the app always fetches `GET /config` anew: only a member gets the coordinator, the contact links and the
version. `Session.open()` waits for all of it before the screen changes, or the login page would show in the language of
the member first. It lets go of the member before it starts: an invitation can open a session in the place of that of
another member.

The page to open after a login is the one in the address. An address the app does not know leads to Start and is not
kept with the request for a code, as a damaged link in an invitation holds its secret.

After a logout, or when a session ends, the app returns to the language of the phone and to the settings of a visitor.
`loadSettings()` keeps those from the latest answer in that language, without the fields that only a member gets: the
login page then needs no connection, the memory holds nothing meant for members, and the page Welcome has its standard
text in the language of the phone. A field that `GET /config` gives to members only also goes in `forVisitor()` in
`js/components/app.js`.

A choice on the page Language goes through `Session.chooseLanguage()`: the texts and `GET /config` in that language
first, then `PATCH /me`, and only then the screen changes. When one of them fails, nothing changes and the radio of the
language on the screen is checked again. A choice made while another is under way follows it.

The language of the association (`language` in `GET /config`) decides nothing here. It is the language of what the
association writes itself.

## An invitation

- The link in the mail opens the page Welcome on `#/welcome/<secret>`. The secret works once, so only the button sends
  it: a scanner or a preview that opens the page uses nothing up.
- Once the API has accepted the secret, `#/welcome` takes the place of the address, before anything else can fail. That
  is the page to choose a password on. For fifteen minutes the login is proof enough. A reload keeps the page.
- After those fifteen minutes the app shows the page Enter the code on that address first, as after "Email me a code",
  and then the page to choose a password. The code goes to `POST /auth/confirm`: a wrong one at `POST
  /auth/login-code/verify` would end "stay logged in". The mail leaves with the tap on "Save password" that came too
  late, or else with "Send a new code" on the page itself, so a link on another site cannot use up the three codes of an
  hour. Instead of the links to the login, a member gets "Not now, go to the app". A password typed when the fifteen
  minutes pass is not kept.
- An ended invitation (used, expired or replaced) leads to the login page, with the reason of the API. There a new code
  is one tap away. Without a connection or with a failure of the app, the page and its address stay, to try it again.
- A member who is logged in reads on the page Welcome who they are, and that the invitation logs them out: a phone may
  be shared, and the link may come from somebody who wants them to fill in their details in another account. "Not now, go
  to the app" comes first; the button under it logs in the member of the invitation. When that invitation has ended, the
  page leads to Start.
- Both pages have the frame of the login pages (`loginFrame` in `js/router.js`), without tabs.

## SOS and contact

- The page has exactly one button for 112, whatever the text of the association says and whatever fails. It stands below
  the first paragraph that names 112, or above the text when none does. No other page has one, so nobody calls 112 by
  accident.
- When the settings or the member cannot be fetched, `#/help` shows that button with the message and "Try
  again", also to somebody the app cannot recognise. Every other page is a dead end then. A member has the link to
  SOS and contact there, and so has somebody without a connection. A visitor of whom the API says that nobody is logged
  in gets neither the page nor the link.
- The first screen waits for `GET /config` and `GET /me`, so both go through `callInTime()`, and the files with the
  texts through `inTime()`: ten seconds without an answer count as no connection. Without that limit the page stays empty for as long as a request hangs.
- `phoneNumbersIn()` decides which other numbers in the text get a button: 0900 numbers and 14 with an area code. Any
  other number stays text.
- An address under "Contact and reporting" that does not start with `https://` counts as a phone number, so a link never
  runs a script.
- A text of the association has a `lang` of its own: that of the paragraph for the emergency text, and `language` of
  `GET /config` for the rows and the name of the coordinator.

## Confirming with a code

A sensitive action needs a login or a confirmation of at most fifteen minutes ago. A page for such an action makes a
`Confirmation`, renders its parts once `isReady`, and goes on when `confirm()` gives true. The rules a walker sees are
in [confirm-identity.md](design/walker/mobile/confirm-identity.md).

- The link to the page has `@click=${markCodeWanted}`: that tap asks `GET /me` whether a code is needed and sends the
  mail. Opening the address in another way sends none, because an address gets three codes an hour and a link on another
  site could use them up. Without a request for a code on the device the page tells how to get one, instead of promising
  a mail.
- The code is checked before the rest of the form. It works once, so after it the page asks for no code, also when the
  password or another field is refused.
- When the API answers `reauthentication_required`, the page calls `require()`: it sends a code, says why and keeps what
  was filled in.
- `Confirmation` tells the app with `member-changed` whether the member is recent, so a page with `confirmsFirst` gets
  its tabs once the code is right.

## Integrations

An integration is an API token (`/me/tokens`). The page Integrations lists those of the member; an expired one stays in
the list, so the member sees why a program stopped. "Create a new integration" has three steps on one address: the code,
unless the member is recent, the form, and the secret of what was made.

- **Revoking asks first**, on a page of its own (`#/account/integrations/<id>/revoke`), as it cannot be undone. That
  page has no tabs, and its address alone revokes nothing.
- **While the admin has tokens switched off** (`apiAccess` in `GET /me/tokens`), the page Integrations says so and has no
  button for a new one. Revoking keeps working.
- **The secret is shown once.** Only the component of the page holds it: not `localStorage`, the address or the history.
  A reload, another page of the app and the back button all lead to an empty form. The page also starts anew on
  `pagehide`, because a browser may keep a page in memory and show it as it was. The field has `autocomplete="off"`, or
  a browser saves its value with the open tabs.
- **An integration works until the start of its last day** in the Netherlands, so "works until 14 February" holds to the
  minute. The form offers tomorrow up to 365 days ahead, starts at 90 days, and leaves the refusal of a later day to
  the API.
- What was filled in stays in the component when the API asks for a code after all, as the form makes way for that step.

## My activity

The screen shows the entries of `/me/activity`, a page at a time. `js/activity.js` picks the line of each entry from a
table with every action that the audit log records for a member, the lines of
[my-activity.md](design/walker/mobile/my-activity.md). A handler that records a new action needs a line there and in
both text files; `ActivityLinesTest` finds the actions in `src/` and fails without one. An action that the app does not
know, as when the app is older than the API, reads "Something changed" and never shows its code.

A line about a round takes the date from `roundStartsAt` and says "a round" for a deleted round. "Load more" asks for
what comes after the last line (`before`, with `next` of the answer before), adds it and moves the focus to its first
line. The screen fetches again on return to the app, unless the member loaded
more: a new load would take those pages away.

## App on your phone

The page chooses the steps for Android when the browser says it is Android, and otherwise those for an iPhone; the
member can switch. In the installed app, which iOS tells through `navigator.standalone` and other browsers through
`display-mode: standalone`, it only says that the app is in use.

## Logging out

The button "Log out" is on `#/account`. `Session.logOut()` ends the session at the API and opens the login page with no
email address filled in, and a login from there leads to Start. When the API does not answer, the walker stays logged in
and the message says so. No address of the app logs out by itself: a link on another site could open it.

`logOut()` in `js/api.js` logs out while no other request of the page is under way. It waits for a change that is being
saved, for ten seconds at most, and cancels every other request: a browser ignores the cookies of a cancelled request. A
request made during the logout goes out once the logout is answered or has failed.

## Fetching and changing data

`call(name, { parameters, query, body })` gives the answer, or throws an `ApiError` (the API refused; `code` names the
reason) or `NoConnection`. `fetchFile(name)` does the same for a file and gives its name and contents.

- A screen fetches its data in `load()`, called from `connectedCallback()`. Lit makes a new component when another
  screen takes its place, but keeps the component when only the address changes: a screen with an id in its address has
  to load again when that id changes.
- Only the answers of the latest `load()` count, and none after the walker left the screen. An older answer may arrive
  later and would undo what the walker sees.
- `Refresh` calls `load()` when the walker returns to the app and its data is more than a minute old. A screen with a
  form does not use it: a half-filled form stays as it is.
- `MinuteClock` renders a screen that depends on the time each minute, from the data it has.
- A change goes out once, however often its button is tapped. Changes to two rounds go out side by side.
- `send()` reaches the app after the walker has left the screen too, so a change that fails late is told as well,
  an error about one field included.
- After a change the screen fetches its data, also after a refusal: a round that is full has changed.

## Errors

| What happens | What the walker sees |
|---|---|
| 401, while fetching or on a change | The login page with the reason (`session-ended`); the address stays, so the login leads back to the page |
| A failure while fetching, with nothing on the screen | A page of its own with "Try again" (`failure`); SOS and contact keeps its button for 112 |
| A failure while fetching, with data on the screen | The data, with a message below the top bar (`problem`), always as an `alert` |
| A change that fails | The same message. For a round, a logout and revoking an integration it also says what still holds: "You are not on the round yet." |
| A change without a connection | The same message, with the icon and text for no connection |
| A change the API refuses (404, 409) | The message of the API, and fresh data. An integration that is gone gets a text of its own on the page |
| A file of the app that does not arrive | "The app cannot load", from `index.html` |
| A form that fails | The message in the form, with what was filled in. On "My details", "Set a password", "Notifications" and "Create a new integration", which can be longer than the screen, and on "Language", which has no button, it stands below the top bar (`problem`) |

## Forms

- A form has `novalidate` and a submit handler, so Enter and password managers work and the messages are those of the
  app.
- Fields are read when the form is sent. Binding each keystroke to a property would render the form at every letter.
  My details does so all the same, because its preview follows the form.
- A form that reports with `problem` sends `attempt` first, which takes the message about the try before it away.
- An error stands below its field with `id="<field>-error"`; the field gets `aria-invalid` and `aria-describedby`, and
  the first wrong field gets the focus through `focusOnError()`, also when it has it already: a screen reader reads the
  error only once the field gets the focus. An error about the whole form is one message with `role="alert"`.
- `<bp-password-field>` is a password with its label, hint, error and the button that shows it. The form reads and
  focuses `#password` itself, so there is one on a page.
- A form whose page has no more use after it calls `finish(path, text)`: the page at `path` takes its place in the
  history, with `text` as the notice. A walker who left the page before the answer came gets the notice where they are.
- When a handler changes the text of a field, as the code field does, it sets both the property and
  `event.target.value`: Lit compares with the value it set before and skips one that looks the same.

## Focus and announcements

- `Screen` moves the focus to the `<h1>` when the address or the title changes, except on the first page of a visit and
  when the title changes with the language, so a member who chooses a language stays among the choices.
  The title of Start is "Start" and not the greeting, so a new hour does not move the focus.
- When the element with the focus disappears, the code moves the focus: to the heading above the list after a sign-up,
  to the `<h1>` after closing the message at the top, finding an integration gone or a next step on the same address, to the next
  button when a code has ended. Do this after `await this.updateComplete`.
- Lit gives the element of a list item that left to the next item, with the focus on it. `Start` therefore moves the
  focus along with its round when a refresh changes the list, and to the heading when the round is gone.
- On a screen lower than 24em, as with 400% zoom, the tab bar scrolls along with the page. The message at the top and the
  notice stay in sight, as who zooms in would miss them elsewhere, and each can be closed. `RoomBetweenBars` measures the
  bars, because `em` in a media query is the text size of the browser, and not the one of the app or the iPhone: the tab
  bar scrolls along once the bars would cover more than a third of the screen, the notice once the two messages would
  cover more than two thirds, and the message at the top once it alone would.
- `FocusInView` scrolls what Tab reaches, or an arrow between choices, clear of the message at the top and the notice and
  tab bar at the bottom, which Safari and Firefox do not do by themselves.
- The live region for notices (`role="status"`) is on the page before there is a notice, because a screen reader reads
  only changes in a region it knows.
- No notice leaves by itself, so nobody has to read fast (WCAG 2.2.1). It stays until the walker closes it or opens
  another page, or until the next notice. One without a button also goes with the next attempt, a problem or a change in a
  field, as what it says was saved is not what the field holds then. A list that cannot be read anew leaves it, as it may
  be the only thing that tells what was done. One with a button stays, as an "Undo" that failed
  needs a second try.
- Closing a notice brings the focus back to where it was before the notice, or to the `<h1>` when that place is gone. After
  a tap the page does not scroll to it.
- A `problem` and a notice are taken away and set again, so the same text is read a second time. A notice leaves the
  problem, as the two may be about different rounds; the next attempt takes it away.
- `statusArea()` tells what came of a wait or a try while the focus stays on the heading: a list that is empty, an
  integration that is gone, a "Try again" that failed too. It is there without content as well.
- The focus ring has the accent of the association, or the text colour when that accent stands out less than 3:1 on one
  of the surfaces (`applyRing()` in `theme.js`). A heading that the app gives the focus shows no ring; the first new line
  after "Load more" does.

## Texts and dates

- `t('group.key', { name })` fills in `{name}`. With a `count`, the keys end in `.one` and `.other`.
- The key is written out in the script, never put together from parts, because `FrontendTextsTest` searches for it. A
  value of the API picks its key from a table, such as `DAYPARTS` in `js/screens/start.js`.
- Dates always go through `js/dates.js`. A round is walked in the Netherlands, so "Today" and the times follow
  `Europe/Amsterdam`, whatever the phone says.

## What the device keeps

`localStorage` holds the choices on Display, which stay after a logout, and the request for a code, to log in or to
confirm (its id, the email address, the time and the page to open), because a phone may close the app while its owner
reads the mail. It goes after a login, a confirmation or a logout, with "Other email address", when a code asked for on
a page with a sensitive action has ended, and at the first start of the app after an hour. A login and a logout put the
id of the member there and take it away at once, so the other tabs hear of it. After a login, each tab that does not
show that member loads anew. After a logout, each tab shows an empty login page, except one with an invitation, which
stays. The session itself is a cookie that scripts cannot read.

## Appearance

- Sizes are in rem: 1rem is 18 pixels by default and follows the text size of the browser. "Large" and "Extra large"
  on Display make it 21 and 24 pixels. Every screen fits at 320 pixels wide with text at twice its size, also with
  "Extra large".
- The text size of an iPhone reaches a page through `font: -apple-system-body` alone, which gives 17 pixels where the
  design has 18. `appearance.js` reads that size, on iOS only, and hands it to `app.css` as `--phone-size`, so the scale
  of Display comes on top of it. Safari on a Mac knows the font too, with a much smaller size.
- Light or dark follows the phone unless a member chose on Display, as `data-scheme` on `<html>`. The dark colours
  stand twice in `app.css`, once for each; `FrontendSourceTest` holds them equal.
- The colours of the association reach the styles as `--primary` and `--accent`, each checked by the API against the
  light page and a dark card. The notice has the reverse of both, so the focus ring on it takes the colour of its text.
  The initials in the top bar have the accent, on a tint of the primary colour: 10% in light mode, 20% in dark mode.
  The API asks only 3:1 of an accent, so `js/theme.js` gives the initials the text colour when an own accent stays
  under 4.5:1 there.
  Orange, teal and red have fixed values and never carry a meaning alone.
- The logo stands on a white plate in dark mode, as an association may upload a dark one with a clear background.
- Movement stands within `@media (prefers-reduced-motion: no-preference)`.
