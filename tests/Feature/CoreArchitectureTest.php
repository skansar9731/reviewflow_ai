<?php

use App\Models\Business;
use App\Models\BusinessSetting;
use App\Models\BusinessUser;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('application name is configured as GSM DIGITAL SOLUTIONS AI', function () {
    expect(config('app.name'))->toBe('GSM DIGITAL SOLUTIONS AI');
});

test('user can own businesses and belong to businesses via membership', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();

    $business = Business::create([
        'owner_id' => $owner->id,
        'name' => 'Sunrise Dental Clinic',
        'slug' => 'sunrise-dental-clinic',
        'category' => 'Dental',
        'description' => 'Family and cosmetic dentistry.',
        'website' => 'https://sunrisedental.example.com',
        'google_review_url' => 'https://g.page/r/example/review',
        'status' => Business::STATUS_ACTIVE,
    ]);

    $business->users()->attach($owner->id, ['role' => BusinessUser::ROLE_OWNER]);
    $business->users()->attach($member->id, ['role' => BusinessUser::ROLE_MEMBER]);

    expect($owner->ownedBusinesses)->toHaveCount(1)
        ->and($owner->ownedBusinesses->first()->id)->toBe($business->id)
        ->and($business->owner->id)->toBe($owner->id)
        ->and($business->users)->toHaveCount(2)
        ->and($member->businesses)->toHaveCount(1)
        ->and($business->isOwnedBy($owner))->toBeTrue()
        ->and($business->isOwnedBy($member))->toBeFalse()
        ->and($business->hasMember($owner))->toBeTrue()
        ->and($business->hasMember($member))->toBeTrue()
        ->and($business->hasMember($outsider))->toBeFalse()
        ->and($outsider->belongsToBusiness($business))->toBeFalse();
});

test('business settings are isolated per business and cast properly', function () {
    $ownerA = User::factory()->create();
    $ownerB = User::factory()->create();

    $businessA = Business::create([
        'owner_id' => $ownerA->id,
        'name' => 'Cafe Aroma',
        'slug' => 'cafe-aroma',
        'status' => Business::STATUS_ACTIVE,
    ]);

    $businessB = Business::create([
        'owner_id' => $ownerB->id,
        'name' => 'Bean & Leaf',
        'slug' => 'bean-and-leaf',
        'status' => Business::STATUS_ACTIVE,
    ]);

    $settingA = BusinessSetting::create([
        'business_id' => $businessA->id,
        'primary_color' => '#2563EB',
        'default_tone' => 'warm',
        'is_public_page_enabled' => true,
        'preferences' => ['show_logo' => true, 'max_suggestions' => 3],
    ]);

    BusinessSetting::create([
        'business_id' => $businessB->id,
        'primary_color' => '#16A34A',
        'default_tone' => 'professional',
        'is_public_page_enabled' => false,
    ]);

    $scoped = BusinessSetting::forBusiness($businessA)->get();

    expect($scoped)->toHaveCount(1)
        ->and($scoped->first()->id)->toBe($settingA->id)
        ->and($businessA->setting->is_public_page_enabled)->toBeTrue()
        ->and($businessA->setting->preferences)->toBe(['show_logo' => true, 'max_suggestions' => 3])
        ->and($businessB->setting->is_public_page_enabled)->toBeFalse();
});

test('business slug must be unique', function () {
    $owner = User::factory()->create();

    Business::create([
        'owner_id' => $owner->id,
        'name' => 'First Business',
        'slug' => 'unique-slug',
        'status' => Business::STATUS_ACTIVE,
    ]);

    expect(fn () => Business::create([
        'owner_id' => $owner->id,
        'name' => 'Second Business',
        'slug' => 'unique-slug',
        'status' => Business::STATUS_ACTIVE,
    ]))->toThrow(QueryException::class);
});

