# mycard

`mycard` is a mobile-first contact capture and follow-up app for in-person networking.

The app is built for a simple workflow:

1. Capture a business card with the phone camera, or start from a one-time QR encounter.
2. Store a durable encounter record with timestamp, optional location, and captured card image.
3. Decode QR data when present.
4. Complete or correct contact details later in a review queue.
5. Open the device messaging or mail app with a prewritten follow-up that links to a personal landing page.

## Features

- camera-based business card capture
- QR code parsing for vCard and URL payloads
- manual review queue for cards without usable QR data
- repeat-contact detection by normalized phone or email
- per-encounter follow-up history
- unique recipient landing pages at `/j/{token}`
- optional browser geolocation with reverse-geocoded city and region
- JSON-based encounter storage for single-user deployment

## Stack

- PHP 8.2+
- Laravel 12
- Vite
- Tailwind CSS 4

## Local Development

Install dependencies:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run build
```

Run the app:

```bash
php artisan serve
```

In a second shell:

```bash
npm run dev
```

## Configuration

Important environment variables:

- `MYCARD_BASE_URL`
- `MYCARD_ADMIN_EMAIL`
- `MYCARD_ADMIN_PASSWORD`
- `MYCARD_OWNER_NAME`
- `MYCARD_OWNER_ROLE`
- `MYCARD_OWNER_TAGLINE`
- `MYCARD_OWNER_EMAIL`
- `MYCARD_OWNER_PHONE`
- `MYCARD_OWNER_WEBSITE`
- `MYCARD_OWNER_LINKEDIN`
- `MYCARD_OWNER_BOOKING`
- `MYCARD_OWNER_LOCATION`

The checked-in `.env.example` uses placeholder values only.

## Storage Model

This project stores encounters as JSON files and scanned card images on disk:

```text
storage/app/private/scannedContacts/
  {encounter-id}.json

storage/app/private/scannedcards/
  {encounter-id}.{image-extension}
```

These directories are intentionally outside the public web root and should remain private.

## Public Routes

- `/login`
- `/review-cards`
- `/history`
- `/j/{token}`
- `/j/{token}/contact.json`

`/j/{token}` is an application route. It does not require a physical `j` directory on disk.

## Testing

Run the test suite with:

```bash
php artisan test
```

## Open Source Notes

This public repository intentionally excludes:

- local `.env` files
- runtime logs
- SQLite runtime data
- scanned business card images
- scanned contact JSON
- `vendor/`
- `node_modules/`
- built frontend assets

## License

No license has been added yet. Add one before publishing if you want others to reuse the code.
