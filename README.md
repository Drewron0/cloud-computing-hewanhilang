# Hewan Hilang - Lost Pet Reports

A Laravel application for reporting missing animals and browsing recent reports. A report can include a photo, species and description. A queued job handles the receipt separately from the form submission.

## Run locally

Use PHP 8.3 or later, Composer, Node.js and npm. Copy [.env.example](.env.example) to `.env` and select an empty local database. Set `SUPABASE_URL` and `SUPABASE_KEY` for your development project where required. Use a local mail transport for testing.

```sh
composer install
php artisan key:generate
php artisan migrate
npm install --ignore-scripts
npm run build
composer run dev
```

## Follow a report

1. Open the local URL printed by the development server and submit a sample report with test data.
2. Check `GET /animals/cards` for the updated list.
3. If the receipt is delayed, check the queue worker and the mail configuration. The app exposes `GET /animals/receipt-status` for receipt updates.

See [web routes](routes/web.php) and [AnimalController](app/Http/Controllers/AnimalController.php) for the request flow. Keep credentials and personal contact details out of test fixtures.

Laravel is distributed under the [MIT license](https://opensource.org/licenses/MIT).
