<?php

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

/**
 * A staff login with the given role.
 */
function staff(UserRole $role = UserRole::Admin): User
{
    return User::factory()->create(['role' => $role]);
}

/**
 * Move the two trips ClubSeeder adds to dates after today, so tests about
 * upcoming events don't fail once the real dates have passed. Slugs keep
 * their seeded values.
 *
 * @return array{barle: Event, dartmoor: Event}
 */
function upcomingTrips(): array
{
    $barle = Event::where('slug', 'barle-whitewater-day-trip-2026-10-24')->firstOrFail();
    $barleStart = today()->addWeeks(2)->setTime(8, 0);
    $barle->update(['starts_at' => $barleStart, 'ends_at' => $barleStart->copy()->setTime(18, 0)]);

    $dartmoor = Event::where('slug', 'dartmoor-whitewater-weekend-2026-11-21')->firstOrFail();
    $dartmoorStart = today()->addWeeks(5)->setTime(9, 0);
    $dartmoor->update(['starts_at' => $dartmoorStart, 'ends_at' => $dartmoorStart->copy()->addDay()->setTime(17, 0)]);

    return ['barle' => $barle->refresh(), 'dartmoor' => $dartmoor->refresh()];
}
