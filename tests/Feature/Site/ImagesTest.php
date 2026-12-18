<?php

use Illuminate\Support\Facades\Storage;

// Resized photos at /img/{width}/{path}. They are read and cached through the
// disk API, so they work from a bucket as well as a local disk (docs/deploy.md).

it('serves an uploaded photo resized to WebP and caches it on the disk', function () {
    Storage::fake('public');

    $image = imagecreatetruecolor(1600, 900);
    ob_start();
    imagejpeg($image);
    Storage::disk('public')->put('events/river.jpg', (string) ob_get_clean());

    $this->get('/img/768/events/river.jpg')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/webp');

    Storage::disk('public')->assertExists('_resized/768/events/river.jpg.webp');
    expect(getimagesizefromstring((string) Storage::disk('public')->get('_resized/768/events/river.jpg.webp'))[0])->toBe(768);
});

it('refuses widths it does not offer and paths outside the uploads', function (string $path) {
    Storage::fake('public');

    $this->get($path)->assertNotFound();
})->with(['/img/123/events/river.jpg', '/img/768/../.env', '/img/768/_resized/640/x.webp', '/img/768/missing.jpg']);
