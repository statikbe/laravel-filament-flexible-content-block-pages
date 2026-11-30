<?php

use Statikbe\FilamentFlexibleContentBlockPages\Models\Page;
use Statikbe\FilamentFlexibleContentBlockPages\Routes\LocalisedPageRouteHelper;

it('returns the localised home route for the home page', function (string $locale, string $expectedUrl) {
    $homePage = Page::factory()->homePage()->create();

    expect((new LocalisedPageRouteHelper)->getUrl($homePage, $locale))->toBe($expectedUrl);
})->with([
    'hidden default locale' => ['en', 'http://localhost/'],
    'other locale' => ['es', 'http://localhost/es'],
]);

it('returns the localised slug url for a regular page', function (string $locale, string $expectedUrl) {
    $page = Page::factory()->create([
        'slug' => ['en' => 'about-us', 'es' => 'sobre-nosotros'],
    ]);

    expect((new LocalisedPageRouteHelper)->getUrl($page, $locale))->toBe($expectedUrl);
})->with([
    'hidden default locale' => ['en', 'http://localhost/about-us'],
    'other locale' => ['es', 'http://localhost/es/sobre-nosotros'],
]);
