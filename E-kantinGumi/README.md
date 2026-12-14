# E-Kantin Android

## API connection

All Android features use the API and storage base URLs configured at build time.
The debug defaults point to a Laravel server running on the Android emulator:

- API: `http://10.0.2.2:8000/api/`
- Storage: `http://10.0.2.2:8000/storage/`

For emulator testing, start Laravel from `WebKantin`:

```powershell
php artisan serve --host 0.0.0.0 --port 8000
```

For a physical Android device, use the computer's Wi-Fi IPv4 address instead of
`10.0.2.2`. Connect the phone and computer to the same network, then build with:

```powershell
.\gradlew.bat :app:assembleDebug `
  -PEKANTIN_API_BASE_URL=http://192.168.1.10:8000/api/ `
  -PEKANTIN_STORAGE_BASE_URL=http://192.168.1.10:8000/storage/
```

Replace `192.168.1.10` with the computer's actual address. Allow PHP/Laravel
through the computer firewall if the phone cannot connect. The same values can
be supplied as `EKANTIN_API_BASE_URL` and `EKANTIN_STORAGE_BASE_URL`
environment variables. Production builds require both values to use HTTPS.

The Laravel `APP_URL` must also use an address reachable by the phone, because
the API uses it to generate public profile-photo URLs.

## OTP email setup

OTP requests are sent by the Laravel backend. Configure a real SMTP provider in
`WebKantin/.env` (`MAIL_MAILER=smtp`, host, port, username, password, and sender
address), then run `php artisan config:clear` after changing mail settings.
Do not commit SMTP credentials. A `log` mailer writes OTP notifications to
server logs instead of delivering email.

The OTP is six digits, expires after two minutes, and can be requested up to
three times per minute for the same email address. A successful verification
creates the API token used by authenticated app features.
