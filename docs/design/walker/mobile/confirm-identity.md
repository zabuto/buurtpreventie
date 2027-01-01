# Set a password from Mijn gegevens

The rules behind [`confirm-identity.png`](confirm-identity.png), approved on 1 January 2027. The image shows how the
screen looks, this page says what it does.

"Wachtwoord instellen" on Mijn gegevens opens this screen. The walker proves who they are with a code by mail and
chooses a new password on the same screen. It never asks for the current password, so it works the same for a walker who
has no password.

`set-password.png` is another screen: it offers a password right after the first login, which is proof enough for 15
minutes. After those the app shows `login-code.png` first, or `login-code-member.png` when no code is on its way.

## What is on it

- **Heading:** "Wachtwoord instellen". The screen is modal, so it has no tab bar.
- **"Annuleren"**, top left, goes back to Mijn gegevens and changes nothing.
- **Code uit de e-mail:** eight boxes for one number of eight digits. Pasting it works too.
- **Nieuw wachtwoord:** with a button that shows what is typed, and this hint below the field:
  "Minstens 15 tekens. Kies vier losse woorden die niet bij elkaar horen. Geen bekende zin, niet je naam en niet je
  e-mailadres." It asks for four words, because the strength check refuses many passwords of three short words.
- **"Wachtwoord opslaan"** is the one main button. It checks the code and then saves the password.
- **"Stuur een nieuwe code"** stands below it and counts down first ("over 0:48"). It works after a minute.

## What happens

| Situation | What the walker sees |
| --- | --- |
| Tapping "Wachtwoord instellen" on Mijn gegevens | the code goes out by mail and this screen opens |
| The code and the password are right | Mijn gegevens, with a confirmation |
| The code is wrong | "Deze code klopt niet. Je kunt het nog 4 keer proberen." at the code, with the attempts left; the password is not saved |
| The code is wrong five times, older than an hour or used | "Deze code werkt niet meer. Vraag een nieuwe code aan." at the code |
| The code is right, the password too easy to guess | "Dit wachtwoord is te makkelijk te raden. Kies andere woorden." at the password; the code counts for 15 minutes, so a second try needs no new one |
| The password is shorter than 15 characters | an error at the password that names the length; a right code counts for 15 minutes here too |
| The 15 minutes pass before the password is saved | a new code is asked for; the password that was typed stays |
| No connection, or the server fails | the form stays with what was typed, with the error at the top |
| Three codes asked for within an hour while logged in; codes to log in do not count | when a new code can be sent |
| The walker logged in or confirmed in the last 15 minutes | no code is sent or asked for, only the password |

## Behind it

`POST /api/v1/auth/login-code` sends the code, `POST /api/v1/auth/confirm` checks it and `PUT /api/v1/me/password` saves
the password, or answers `reauthentication_required` when the 15 minutes have passed. `recentlyAuthenticated` in `GET
/api/v1/me` tells whether a code is needed.

Creating an integration asks for the same proof on a screen of its own,
[`confirm-identity-integration.png`](confirm-identity-integration.png), with only the code and the button "Bevestigen".
