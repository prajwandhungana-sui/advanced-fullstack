# Kinbech: project memory

The coursework topic is "Local Marketplace". Kinbech (किनबेच, "buy and sell") is the brand name on the site.

Everything a developer needs to understand this project and continue it.
Last updated: 24 December 2026. Update the status section at the end of every session.

## Read this first

- Sessions 2 to 6 are built, committed and pushed to `develop`. Session 7 is committed too, and is finished except for deployment. All 213 tests pass.
- The Kinbech design is approved and applied to every page. Build new pages from the existing components.
- Address lookup has never run against the real OpenCage, because `OPENCAGE_API_KEY` is still empty.
- Run `php artisan migrate` after pulling. Session 5 added one migration.

## The idea

A marketplace website for three cities in Nepal: Biratnagar, Kathmandu and Pokhara. Sellers list rooms, flats, land, second-hand bikes and electronics. Buyers search, save favourites and send enquiries.

**Problem it solves:** people buy, sell and rent through scattered Facebook groups and brokers. This puts listings in one place, organised by city.

**Users:** mostly people on mid-range Android phones with slow mobile data. Design for 360px first, then 768px and 1280px.

**Coursework:** 6CS056 Advanced Full Stack Development, Assessment 1, 50 marks. It must use Laravel and MySQL.

**Left out on purpose:** payments, chat, reviews, delivery and land ownership checks.

## Roles

| Role | Can do |
|---|---|
| Visitor | Browse approved listings |
| Buyer | Search, filter, save favourites, send and cancel enquiries |
| Seller | Post, edit and delete own listings, accept or decline enquiries, mark as sold or rented |
| Admin | Approve or reject listings, manage categories, suspend users |

People choose buyer or seller at signup. Admin is never offered there; it is created by a seeder.

## Main rules

1. A new listing is `pending` until an admin approves it. Only approved listings are public.
2. Editing a listing sends it back to `pending`, so approved content cannot be swapped.
3. The seller's phone number is only shown to a buyer whose enquiry was accepted. Never send it to the browser before that.
4. Land pages must tell buyers to check the ownership documents themselves, close to the enquiry button.
5. Up to 5 photos per listing, 2 MB each, JPG, PNG or WebP. The first is the cover. The browser shrinks them before upload.
6. Prices are whole rupees, shown the Nepali way: `Rs 12,50,000`.
7. A listing keeps its category for life.

## Database

| Table | Main fields |
|---|---|
| users | name, email, password, role, phone, city_id |
| cities | name, latitude, longitude |
| categories | name, slug |
| listings | user_id (seller), category_id, city_id, title, description, price, type, address, latitude, longitude, details (JSON), status |
| listing_images | listing_id, path, thumbnail_path |
| enquiries | listing_id, buyer_id, message, status |
| favourites | user_id, listing_id (unique pair) |

Statuses are PHP enums in `app/Enums`:

- **Role:** buyer, seller, admin
- **Listing type:** sale, rent
- **Listing status:** pending, approved, rejected, sold, rented
- **Enquiry status:** pending, accepted, declined, cancelled

Each category's extra fields are defined in `config/marketplace.php`. That one list drives the form, the validation and the listing page:

| Category | Extra fields |
|---|---|
| Room | furnished, attached bathroom, suitable for |
| Flat | bedrooms, bathrooms, floor, parking |
| Land | area, unit, road access |
| Bike | brand, model, year, kilometres, condition |
| Electronics | brand, model, condition, warranty left |

## Technology

- Laravel 13, PHP 8.3 or newer, MySQL or MariaDB
- Blade templates, Tailwind CSS 4 and plain JavaScript, built with Vite
- PHPUnit tests, which use an in-memory SQLite database

## Set up on a new computer

You need PHP 8.3+, Composer, Node.js and MySQL. Create an empty database first.

1. Copy `.env.example` to `.env`. Fill in the `DB_` values, `ADMIN_EMAIL`, and an `ADMIN_PASSWORD` of at least 12 characters.
2. Run:

```sh
composer install
npm install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Then open http://localhost:8000. The seeder adds the three cities, five categories and the admin account. It is safe to run again.

For sample listings and accounts, run `php artisan db:seed --class=SampleDataSeeder`. It can run twice and refuses to run in production. All sample accounts use the password `sample-pass-1`:

| Role | Email |
|---|---|
| Seller | seller.biratnagar@example.com, seller.kathmandu@example.com, seller.pokhara@example.com |
| Buyer | buyer.biratnagar@example.com, buyer.kathmandu@example.com |

Run the tests with `php artisan test`. Format PHP with `vendor/bin/pint --dirty`.

**On the owner's laptop only:** start the database with `..\start-database.bat` (port 3307), and use a VS Code terminal, because `php` elsewhere is XAMPP's PHP 8.0, which is too old.

## Where things are

| Path | What it holds |
|---|---|
| `routes/web.php` | All routes, grouped by role |
| `app/Http/Controllers` | One folder per role: `Auth`, `Buyer`, `Seller`, `Admin` |
| `app/Http/Requests` | Form validation |
| `app/Services/AddressLookup.php` | OpenCage requests and their cache |
| `app/Policies` | Who may view, edit or delete |
| `app/Http/Middleware/EnsureUserHasRole.php` | Blocks pages by role, used as `role:seller` |
| `app/Http/Middleware/AddSecurityHeaders.php` | Headers that stop other sites framing the pages |
| `config/marketplace.php` | Category fields, photo limit, admin details, Nepali city names |
| `resources/views/components` | Reusable Blade components |
| `resources/views/errors` | Error pages |
| `resources/css`, `resources/js` | Styles and scripts |
| `docs/wireframes/index.html` | Flows, wireframes and states for every screen. Open it in a browser |

## Session status

| Session | Work | Status |
|---|---|---|
| 1. Setup | Laravel project, database, GitHub repository | Mostly done. GitHub Issues, labels, milestones and server registration remain |
| 2. Accounts | Tables, signup, login, admin account, role checks | Done, not deployed |
| 3. Listings | Post, edit, delete, photos, category fields, public pages | Done |
| Design | User flows and wireframes | Done and approved |
| 4. Buyers and admin | Favourites, enquiries, approvals, categories, users | Built and tested. Done |
| 5. Interactive features | Live search, filters, address lookup, near me, camera | Built and tested. Needs an OpenCage key |
| 6. Design and security | Remaining page designs, error pages, access checks, sample listings | Built and tested. Not deployed |
| 7. Finish | Bug fixes, README, final testing, deployment, viva practice | Built and tested. Not deployed |

## Where the work stopped

Session 7 is finished except for deployment. The README steps were followed on a fresh copy, and the site was checked with production settings. Next: the OpenCage key, GitHub Issues and the college server.

**Good to know**

- The city signs on the home page are the city field of the search form. They also set the colour and reload the latest listings through a Blade fragment (`X-Fragment` header).
- The browse page filters by `q`, `city`, `category`, `type`, `min_price`, `max_price` and `near`. `ListingSearchRequest` ignores wrong values instead of failing.
- Live search asks for the same address with `X-Fragment: results`, or `count` for only the number.
- Links to all cities use `?city=all`. An address with no filters makes the script open the remembered city.
- `near` is rounded to about 1 km in the browser. Never store it.
- The server finds coordinates when a listing is saved (`AddressLookup`). It never takes them from the form.
- The browser makes the small card photos and sends them as `thumbnails[]`, in the same order as `photos[]`.
- Location and camera need https, or localhost.
- Show the seller's phone only through `Enquiry::sellerPhone()`.
- Change an enquiry's status only through `Enquiry::changeStatusFromPending()`.
- Public pages use the `approved()` or `visibleToPublic()` scopes, which also hide suspended sellers.
- `/styleguide` only opens when `APP_ENV=local`. Its pictures are in `public/images`, with the logo and site icon.
- The 500 page and `errors/4xx` use `layouts/plain`, which must never touch the user, the session or the database. 403 and 404 use the normal layout.
- 419 and 429 need their own small files, because Laravel's built-in pages for them win over `4xx`.
- `RouteAccessTest` checks every named route. A new public route must be added to its list.
- Give every `throttle` a name, as in `throttle:10,1,enquiries`. Without one, a user's limits share a counter.
- `.needs-js` hides controls that need JavaScript. Use it on every such control.
- The site uses Nepal time (`timezone` in `config/app.php`). Records saved before 24 December, 20:20 hold UTC times and look 5 h 45 min older.
- A buyer's enquiries page hides the title, price and photo of a listing that is not public. Keep that rule on any new page that shows listings.
- After `php artisan optimize`, run it again when `.env` changes, or `php artisan optimize:clear` to go back.
- Do not remove `APP_CONFIG_CACHE` from `phpunit.xml`. Without it, tests run with cached settings empty the real database.
- On Windows the first visit to each page after `optimize` compiles its view again, because of `\` and `/` in the path. Linux does not have this.
- With `APP_DEBUG=true` Laravel shows its own debug page instead of the 500 page.
- "Post a listing" in the header comes from `postUrl()` in `AppServiceProvider`. Buyers and admins do not get it.

## What to do next

- [x] Design approved and applied to all pages (Google Stitch design, 24 December)
- [ ] Get a free key from opencagedata.com, put it in `.env`, and try Find this address with a real address
- [x] Commit Session 2, 3, 4, 5 and 6 work, grouped by session, and push it to `develop`
- [x] Commit and push Session 7
- [ ] Create GitHub Issues, labels and milestones

### Session 5

- [x] Live search, with filters by city, category, price, and sale or rent
- [x] OpenCage address lookup, cached, with manual entry if it fails. The key goes in `OPENCAGE_API_KEY`
- [x] "Near me", sorted by distance. Listings without coordinates use their city centre
- [x] Camera for photos, with normal upload as fallback
- [x] Small copy of each cover photo for listing cards (new column on `listing_images`)
- [x] Remember the city and recent filters in local storage
- [x] Load more (optional)

### Sessions 6 and 7

- [x] Apply the design to the remaining pages
- [x] 403, 404 and 500 pages
- [x] Test at 360, 768 and 1280px, by keyboard only, with reduced motion, and without JavaScript
- [x] Security checks and sample listings
- [ ] Try the site on a real phone
- [x] README, tried on a fresh copy
- [x] Final testing, also with production settings
- [ ] Deployment

## Decisions already made

1. After login, people return to the listing and tap Save or Send enquiry again. It is not done for them.
2. The admin gives a reason when rejecting, and the seller sees it.
3. Admins suspend users instead of deleting them. Suspended users cannot log in, and their listings are hidden.
4. Sold and rented listings keep their page, with a label.
5. A buyer can have one active enquiry per listing. They can write again after a decline or cancel.
6. Search also filters by sale or rent.
7. "Near me" sorts by distance.
8. Listing cards use a small copy of the cover photo to save data.
9. Build the whole site first, then deploy. Commits are grouped by session.
10. The last filters are offered on a button, not applied silently.
11. The site is called Kinbech. The owner supplied the logo and a Google Stitch design, applied to all pages.

## Visual design

Inspired by Nepali painted shop signboards: bold condensed headings, flat strong colour, clear labels, large prices.

- **Fonts:** Khand for headings, Mukta for text. Both are self-hosted
- **Colours:** background `#F5F8F7`, surface `#FFFFFF`, text `#17211E`, highlight `#F5B301` with dark text only
- **City colour:** `data-city` on `<html>` sets `--accent`. Biratnagar `#2F6B3A`, Kathmandu `#A63A24`, Pokhara `#0B6478`, none `#0B6478`
- **Header:** always teal `#0B6478`, to match the logo. Yellow is for "Post a listing" and "For rent"
- **Shape:** white boxes with a thin `#DAE5E0` border, 6px corners on controls and 8px on boxes
- **Motion:** 120-180ms for feedback, 200-320ms for panels. No movement when the device asks for reduced motion
- **Accessibility:** WCAG AA contrast, visible focus, 44px touch targets, and status never shown by colour alone
- **Avoid:** purple gradients, glass effects, identical shadowed boxes, emoji icons, extra CSS frameworks and animation libraries

## Working rules

- Work on `develop`. Merge into `main` only to deploy.
- Never commit `.env`, passwords or API keys.
- The live site runs in a subfolder, so always use `route()`, `url()` and `asset()`.
- After each session, add its questions to `../viva-docs` (outside this repository).
- Every feature needs server-side validation, an access check and tests.
- Pages must still work without JavaScript.
- PHP's `intl` extension may be missing, so do not use Laravel's `Number` helper. JPEG support in `gd` may be missing too, so do not rely on resizing photos on the server.

## Deployment notes

- Check that `.env` cannot be opened in a browser on the live site.
- Set PHP's `post_max_size` to 12M or more if the server allows it. Five 2 MB photos sent without JavaScript need it.
- Check the server has PHP 8.3 or newer before the first deployment.
- On the server, set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_PATH=/~username/coursework` and `SESSION_SECURE_COOKIE=true`.
- Run `php artisan storage:link` once, or photos will not show.
- `public/build` is not in Git. Run `npm run build` on the server, or decide to commit that folder.

## Open questions

- Has the tutor approved the topic?
- What is the confirmed submission date? The brief says Week 12, tentative.
- Should the GitHub repository be renamed? The guideline asks for `6CS056-Coursework`; it is currently `advanced-fullstack`.
