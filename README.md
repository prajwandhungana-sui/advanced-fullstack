# Kinbech

Kinbech (किनबेच, "buy and sell") is a local marketplace for three cities in Nepal: Biratnagar, Kathmandu and Pokhara. Sellers post rooms, flats, land, second-hand bikes and electronics. Buyers search, save listings and write to the seller.

Today people do this through scattered Facebook groups and brokers. Kinbech puts the listings in one place, organised by city, and an administrator checks each one before it is public.

Coursework for 6CS056 Advanced Full Stack Development, Assessment 1.

## Features

| Role | Can do |
|---|---|
| Visitor | Browse and search approved listings |
| Buyer | Save listings, send and cancel enquiries |
| Seller | Post, edit and delete own listings, accept or decline enquiries, mark as sold or rented |
| Admin | Approve or reject listings, manage categories, suspend users |

- **Live search and filters** by words, city, category, price, and sale or rent, without reloading the page
- **Near me** sorts listings by distance, using the browser's location
- **Camera** takes listing photos inside the page, and the browser shrinks them before upload
- **Address lookup** with the OpenCage geocoding API, with cached answers
- **Private phone numbers:** a buyer sees the seller's number only after the seller accepts their enquiry
- **Works without JavaScript**, by keyboard, and from 360px screens upwards

## Built with

Laravel 13, PHP 8.3 or newer, MySQL or MariaDB, Blade, Tailwind CSS 4, plain JavaScript with the Fetch API, Vite and PHPUnit.

## Set up

You need PHP 8.3 or newer, Composer, Node.js and MySQL.

1. Create an empty MySQL database.
2. Install the packages and create the settings file:

   ```sh
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   ```

3. In `.env`, fill in the `DB_` values, `ADMIN_EMAIL`, and an `ADMIN_PASSWORD` of at least 12 characters. `OPENCAGE_API_KEY` is optional: without a [free key](https://opencagedata.com), listings can still be posted, but addresses are not found on the map.
4. Create the tables and the admin account, then start the site:

   ```sh
   php artisan migrate --seed
   php artisan storage:link
   npm run build
   php artisan serve
   ```

Open http://localhost:8000 and log in with the admin details from `.env`.

### Sample data

```sh
php artisan db:seed --class=SampleDataSeeder
```

This adds 20 listings, three sellers and two buyers. It can be run again safely, and it refuses to run in production. Every sample account has the password `sample-pass-1`:

| Role | Email |
|---|---|
| Seller | `seller.biratnagar@example.com`, `seller.kathmandu@example.com`, `seller.pokhara@example.com` |
| Buyer | `buyer.biratnagar@example.com`, `buyer.kathmandu@example.com` |

## Tests

```sh
php artisan test
```

The tests use a temporary in-memory database, so they never touch your data. They need no internet and no API key.

## Database

```mermaid
erDiagram
    cities ||--o{ users : "home of"
    cities ||--o{ listings : "located in"
    categories ||--o{ listings : groups
    users ||--o{ listings : "posts (seller)"
    listings ||--o{ listing_images : has
    listings ||--o{ enquiries : receives
    users ||--o{ enquiries : "sends (buyer)"
    users ||--o{ favourites : saves
    listings ||--o{ favourites : "saved as"
```

## Where things are

| Path | What it holds |
|---|---|
| `routes/web.php` | All routes, grouped by role |
| `app/Http/Controllers` | One folder per role: `Auth`, `Buyer`, `Seller`, `Admin` |
| `app/Http/Requests` | Form validation |
| `app/Policies` | Who may view, edit or delete a record |
| `app/Services/AddressLookup.php` | OpenCage requests, cache and error handling |
| `config/marketplace.php` | The extra fields of each category, and the photo limit |
| `resources/views/components` | Reusable Blade components |
| `resources/js` | One small file per interactive feature |
| `tests/Feature` | Tests, in the same folders as the code they check |
| `docs/wireframes` | Flows and wireframes. Open `index.html` in a browser |

## Security

- Every page and action checks the login, the role and the owner on the server
- All forms are validated on the server and protected against CSRF, and all output is escaped
- Uploads are checked by content, limited to JPG, PNG and WebP, and stored under random names
- Login, signup, enquiries, posting and address lookups have rate limits
- Passwords are hashed, and keys stay in `.env`, which is not in Git

## Known limits

- There is no password reset or email verification
- There are no payments, chat or delivery, and land ownership is not checked. Land pages tell buyers to check the documents themselves
- Photos sent without JavaScript are not shrunk and keep their hidden details, such as GPS position
