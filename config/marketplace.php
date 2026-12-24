<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Administrator Account
    |--------------------------------------------------------------------------
    |
    | The administrator cannot be created from the signup page. These details
    | are read by the AdminSeeder when the database is seeded.
    |
    */

    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | City Names in Nepali
    |--------------------------------------------------------------------------
    */

    'native_city_names' => [
        'biratnagar' => 'विराटनगर',
        'kathmandu' => 'काठमाडौँ',
        'pokhara' => 'पोखरा',
    ],

    /*
    |--------------------------------------------------------------------------
    | Listing Photos
    |--------------------------------------------------------------------------
    */

    'max_photos' => 5,

    /*
    |--------------------------------------------------------------------------
    | Category Fields
    |--------------------------------------------------------------------------
    |
    | The extra fields each category asks for, keyed by category slug. They
    | drive the listing form, its validation and the listing page, and their
    | values are stored in the "details" column. A category without an entry
    | here simply has no extra fields.
    |
    */

    'category_fields' => [
        'room' => [
            'furnished' => ['label' => 'Furnished', 'type' => 'select', 'options' => ['yes' => 'Yes', 'no' => 'No']],
            'attached_bathroom' => ['label' => 'Attached bathroom', 'type' => 'select', 'options' => ['yes' => 'Yes', 'no' => 'No']],
            'suitable_for' => ['label' => 'Suitable for', 'type' => 'select', 'options' => ['anyone' => 'Anyone', 'students' => 'Students', 'family' => 'Family', 'working' => 'Working people']],
        ],
        'flat' => [
            'bedrooms' => ['label' => 'Bedrooms', 'type' => 'number', 'min' => 0, 'max' => 20],
            'bathrooms' => ['label' => 'Bathrooms', 'type' => 'number', 'min' => 0, 'max' => 20],
            'floor' => ['label' => 'Floor', 'type' => 'number', 'min' => 0, 'max' => 50],
            'parking' => ['label' => 'Parking', 'type' => 'select', 'options' => ['none' => 'None', 'bike' => 'Bike', 'car' => 'Bike and car']],
        ],
        'land' => [
            'area' => ['label' => 'Area', 'type' => 'number', 'min' => 0.01, 'max' => 100000, 'step' => 0.01],
            'unit' => ['label' => 'Unit', 'type' => 'select', 'options' => ['kattha' => 'Kattha', 'dhur' => 'Dhur', 'ropani' => 'Ropani', 'aana' => 'Aana']],
            'road_access' => ['label' => 'Road access', 'type' => 'select', 'options' => ['yes' => 'Yes', 'no' => 'No']],
        ],
        'bike' => [
            'brand' => ['label' => 'Brand', 'type' => 'text'],
            'model' => ['label' => 'Model', 'type' => 'text'],
            'year' => ['label' => 'Year', 'type' => 'number', 'min' => 1950, 'max' => 2100],
            'kilometres' => ['label' => 'Kilometres driven', 'type' => 'number', 'min' => 0, 'max' => 1000000],
            'condition' => ['label' => 'Condition', 'type' => 'select', 'options' => ['like_new' => 'Like new', 'good' => 'Good', 'fair' => 'Fair', 'needs_repair' => 'Needs repair']],
        ],
        'electronics' => [
            'brand' => ['label' => 'Brand', 'type' => 'text'],
            'model' => ['label' => 'Model', 'type' => 'text'],
            'condition' => ['label' => 'Condition', 'type' => 'select', 'options' => ['like_new' => 'Like new', 'good' => 'Good', 'fair' => 'Fair', 'needs_repair' => 'Needs repair']],
            'warranty' => ['label' => 'Warranty left', 'type' => 'select', 'options' => ['none' => 'None', 'under_6_months' => 'Under 6 months', 'over_6_months' => '6 months or more']],
        ],
    ],

];
