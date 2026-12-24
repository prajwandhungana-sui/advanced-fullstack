<x-layouts.app title="Styleguide">
    <div class="stack">
        <h1>Styleguide</h1>
        <p class="description">Every part the pages are built from. This page only opens on a developer's computer. Choose a city to see its colour everywhere.</p>
    </div>

    <section class="guide" aria-labelledby="guide-city">
        <h2 id="guide-city">City signs</h2>
        <div class="guide__sign on-accent">
            <x-city-picker :cities="$cities" />
        </div>
    </section>

    <section class="guide" aria-labelledby="guide-colour">
        <h2 id="guide-colour">Colour</h2>
        <ul class="swatches">
            @foreach (['accent' => 'City colour', 'highlight' => 'Highlight, dark text only', 'ink' => 'Text', 'ink-soft' => 'Quiet text', 'bg' => 'Background', 'surface' => 'Surface', 'photo' => 'Photo space', 'danger' => 'Mistakes and deleting'] as $token => $use)
                <li>
                    <span class="swatch" style="background: var(--{{ $token }})"></span>
                    <strong>--{{ $token }}</strong>
                    <span class="soft small">{{ $use }}</span>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="guide" aria-labelledby="guide-type">
        <h2 id="guide-type">Type</h2>
        <p style="font: 700 var(--text-sign) / 0.95 var(--font-heading)">Home sign</p>
        <p style="font: 700 var(--text-h1) / 1.08 var(--font-heading)">Heading 1, Khand</p>
        <p style="font: 700 var(--text-h2) / 1.08 var(--font-heading)">Heading 2, Khand</p>
        <p style="font: 700 var(--text-h3) / 1.08 var(--font-heading)">Heading 3, Khand</p>
        <p class="detail__price">Rs 12,50,000</p>
        <p>Body text, Mukta. Long enough to show how a normal paragraph reads.</p>
        <p class="soft small">Small quiet text, Mukta</p>
        <p lang="ne">नेपाली अक्षर: विराटनगर, काठमाडौँ, पोखरा</p>
    </section>

    <section class="guide" aria-labelledby="guide-buttons">
        <h2 id="guide-buttons">Buttons</h2>
        <div class="cluster">
            <x-button type="button">Main action</x-button>
            <x-button type="button" variant="outline">Second action</x-button>
            <x-button type="button" variant="danger">Delete</x-button>
            <x-button type="button" disabled>Disabled</x-button>
            <x-button type="button" aria-busy="true">Sending…</x-button>
            <x-button type="button" variant="highlight">Post a listing</x-button>
            <x-button type="button" variant="soft"><x-location-icon /> Near me</x-button>
            <a href="#guide-buttons" class="text-link">Text link</a>
        </div>
        <div class="guide__sign on-accent"><x-button type="button" variant="invert">On the city colour</x-button></div>
    </section>

    <section class="guide" aria-labelledby="guide-fields">
        <h2 id="guide-fields">Form fields</h2>
        <div class="guide__columns">
            <x-field name="example_title" label="Title" placeholder="Yamaha FZ 2020" />
            <x-field name="example_phone" label="Mobile number" type="tel" hint="Buyers only see it after you accept their enquiry." />
            <x-field name="example_price" label="Price in rupees" type="number" value="0" />
            <x-field name="example_disabled" label="Category" value="Bike" disabled />
            <x-select name="example_condition" label="Condition" :options="['good' => 'Good', 'fair' => 'Fair']" />
            <x-field name="example_message" label="Your message" type="textarea" rows="3" />
        </div>
        <fieldset>
            <legend class="mb-2 font-bold">I want to</legend>
            <div class="choices">
                <label class="choice"><input type="radio" name="example_role" checked> Buy or rent</label>
                <label class="choice"><input type="radio" name="example_role"> Sell or let</label>
            </div>
        </fieldset>
    </section>

    <section class="guide" aria-labelledby="guide-categories">
        <h2 id="guide-categories">Categories</h2>
        <x-category-picker :categories="$categories" :link="fn ($category) => '#guide-categories'" />
    </section>

    <section class="guide" aria-labelledby="guide-cards">
        <h2 id="guide-cards">Listing cards</h2>
        <p class="soft">With photos, without a photo, sold, and still loading. On a phone the photo sits beside the text.</p>
        <div class="listing-grid">
            @foreach ($listings as $listing)
                <x-listing-card :listing="$listing" eager />
            @endforeach
            <x-skeleton-card />
        </div>
    </section>

    <section class="guide" aria-labelledby="guide-labels">
        <h2 id="guide-labels">Labels and status</h2>
        <p class="soft">Every status is written in words, so nobody has to tell the colours apart.</p>
        <div class="cluster">
            <span class="tag tag--sale">For sale</span>
            <span class="tag tag--rent">For rent</span>
        </div>
        <div class="cluster">
            @foreach (App\Enums\ListingStatus::cases() as $status)
                <x-status-badge :status="$status" />
            @endforeach
        </div>
        <div class="cluster">
            @foreach (App\Enums\EnquiryStatus::cases() as $status)
                <x-status-badge :status="$status" />
            @endforeach
        </div>
    </section>

    <section class="guide" aria-labelledby="guide-save">
        <h2 id="guide-save">Save button</h2>
        <div class="cluster">
            <button type="button" class="favourite" aria-pressed="false"><x-heart /> Save</button>
            <button type="button" class="favourite" aria-pressed="true"><x-heart /> Saved</button>
            <button type="button" class="favourite favourite--boxed" aria-pressed="false"><x-heart /> Save</button>
            <button type="button" class="favourite favourite--boxed" aria-pressed="true"><x-heart /> Saved</button>
        </div>
    </section>

    <section class="guide" aria-labelledby="guide-detail">
        <h2 id="guide-detail">Gallery and facts</h2>
        <div class="guide__columns">
            <x-gallery :listing="$listings[0]" />
            <x-facts :rows="$listings[0]->detailRows()" class="self-start" />
        </div>
    </section>

    <section class="guide" aria-labelledby="guide-messages">
        <h2 id="guide-messages">Messages</h2>
        <p class="notice">A plain notice.</p>
        <p class="notice notice--warning"><strong class="block">Check the ownership documents yourself.</strong> We do not check land ownership.</p>
        <x-toast>Enquiry sent.</x-toast>
        <x-toast type="error">Not saved. Try again.</x-toast>
        <div class="empty">
            <h3>Nothing saved yet</h3>
            <p>Tap Save on a listing to keep it here.</p>
        </div>
    </section>

    <section class="guide" aria-labelledby="guide-dialog">
        <h2 id="guide-dialog">Question before deleting</h2>
        <form method="GET" action="{{ route('styleguide') }}" data-confirm="Delete this listing and its photos? This cannot be undone." data-confirm-yes="Delete listing">
            <x-button variant="danger">Open the question</x-button>
        </form>
    </section>

    <section class="guide" aria-labelledby="guide-filters">
        <h2 id="guide-filters">Filters</h2>
        <p class="soft">A sheet from the bottom on a phone, a normal panel on a wide screen.</p>
        <div class="stack max-w-sm">
            <x-filter-panel :cities="$cities" :categories="$categories" />
        </div>
    </section>

    <section class="guide" aria-labelledby="guide-rows">
        <h2 id="guide-rows">Dashboard rows</h2>
        <ul class="rows">
            <li class="row">
                <div class="row__photo"><x-listing-photo :listing="$listings[0]" /></div>
                <div class="row__main">
                    <h3 class="row__title">{{ $listings[0]->title }}</h3>
                    <p>{{ $listings[0]->formatted_price }}</p>
                    <x-status-badge :status="$listings[0]->status" />
                </div>
                <div class="cluster">
                    <x-button type="button" variant="outline">Edit</x-button>
                    <x-button type="button" variant="danger">Delete</x-button>
                </div>
            </li>
        </ul>
    </section>
</x-layouts.app>
