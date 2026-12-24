<?php

declare(strict_types=1);

use App\Enums\AllocationType;
use App\Models\AllocationTemplate;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

test('enforces at most one active remainder allocation template per user', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $first = AllocationTemplate::factory()->for($user)->remainder()->create();
    $other = AllocationTemplate::factory()->for($otherUser)->remainder()->create();

    expect($first->is_active)->toBeTrue()
        ->and($other->user_id)->toBe($otherUser->id);

    expect(fn () => DB::transaction(
        fn () => AllocationTemplate::factory()->for($user)->remainder()->create(),
    ))->toThrow(UniqueConstraintViolationException::class);

    $first->update(['is_active' => false]);

    $replacement = AllocationTemplate::factory()->for($user)->remainder()->create();

    expect($replacement->is_active)->toBeTrue()
        ->and($user->allocationTemplates()->active()->count())->toBe(1);
});

test('enforces allocation template value check constraints in postgresql', function (AllocationType $type, int $invalidValue) {
    $user = User::factory()->create();

    expect(fn () => DB::transaction(
        fn () => DB::table('allocation_templates')->insert([
            'user_id' => $user->id,
            'name' => 'Invalid',
            'type' => $type->value,
            'value' => $invalidValue,
            'is_bill' => false,
            'is_active' => true,
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]),
    ))->toThrow(QueryException::class);
})->with([
    'negative fixed value' => [AllocationType::Fixed, -1],
    'negative percent value' => [AllocationType::Percent, -1],
    'percent above 10000 bp' => [AllocationType::Percent, 10_001],
    'non-zero remainder value' => [AllocationType::Remainder, 100],
]);

test('rejects category referencing another users template via composite foreign key', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $ownerTemplate = AllocationTemplate::factory()->for($owner)->create();

    expect(fn () => DB::transaction(
        fn () => DB::table('categories')->insert([
            'user_id' => $intruder->id,
            'template_id' => $ownerTemplate->id,
            'name' => 'Cross User',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]),
    ))->toThrow(QueryException::class);
});

test('prevents mass assignment of user_id on allocation template and category', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $template = new AllocationTemplate;
    $template->fill([
        'user_id' => $otherUser->id,
        'name' => 'Internet',
        'type' => AllocationType::Fixed,
        'value' => 200_000,
    ]);

    expect(isset($template->getAttributes()['user_id']))->toBeFalse();

    $userTemplate = AllocationTemplate::factory()->for($user)->create();
    $category = new Category;
    $category->fill([
        'user_id' => $otherUser->id,
        'template_id' => $userTemplate->id,
        'name' => 'WiFi Kost',
    ]);

    expect(isset($category->getAttributes()['user_id']))->toBeFalse();
});

test('policies isolate allocation templates and categories per user and block deletion', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $template = AllocationTemplate::factory()->for($owner)->create();
    $category = Category::factory()->forTemplate($template)->create();

    expect($owner->can('view', $template))->toBeTrue()
        ->and($owner->can('update', $template))->toBeTrue()
        ->and($owner->can('deactivate', $template))->toBeTrue()
        ->and($owner->can('delete', $template))->toBeFalse()
        ->and($otherUser->can('view', $template))->toBeFalse()
        ->and($otherUser->can('update', $template))->toBeFalse()
        ->and($otherUser->can('deactivate', $template))->toBeFalse()
        ->and($otherUser->can('delete', $template))->toBeFalse();

    expect($owner->can('view', $category))->toBeTrue()
        ->and($owner->can('update', $category))->toBeTrue()
        ->and($owner->can('deactivate', $category))->toBeTrue()
        ->and($owner->can('delete', $category))->toBeFalse()
        ->and($otherUser->can('view', $category))->toBeFalse()
        ->and($otherUser->can('update', $category))->toBeFalse()
        ->and($otherUser->can('deactivate', $category))->toBeFalse()
        ->and($otherUser->can('delete', $category))->toBeFalse();
});
