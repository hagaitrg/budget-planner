<?php

declare(strict_types=1);

use App\Enums\AllocationType;
use App\Models\AllocationTemplate;
use App\Models\Category;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected from template management routes', function () {
    $this->get(route('templates.index'))->assertRedirect(route('login'));
    $this->post(route('templates.seed-defaults'))->assertRedirect(route('login'));
});

test('user can seed the 8 default templates idempotently and view them', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('templates.seed-defaults'))
        ->assertRedirect(route('templates.index'));

    $this->actingAs($user)
        ->post(route('templates.seed-defaults'))
        ->assertRedirect(route('templates.index'));

    expect($user->allocationTemplates()->count())->toBe(8)
        ->and($user->allocationTemplates()->where('type', AllocationType::Remainder)->count())->toBe(1);

    $this->actingAs($user)
        ->get(route('templates.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('templates/Index', shouldExist: false)
            ->has('templates', 8)
            ->where('templates.0.name', 'Tabungan & Invest'),
        );
});

test('user can create, update, and deactivate allocation templates while keeping one active remainder', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('templates.store'), [
            'name' => 'Kebutuhan Bulanan',
            'type' => AllocationType::Remainder->value,
            'value' => 0,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('templates.index'));

    $remainder = $user->allocationTemplates()->where('type', AllocationType::Remainder)->firstOrFail();

    $this->actingAs($user)
        ->from(route('templates.index'))
        ->post(route('templates.store'), [
            'name' => 'Sisa Kedua',
            'type' => AllocationType::Remainder->value,
            'value' => 0,
        ])
        ->assertSessionHasErrors('type');

    $this->actingAs($user)
        ->from(route('templates.index'))
        ->patch(route('templates.deactivate', $remainder))
        ->assertSessionHasErrors('template');

    $this->actingAs($user)
        ->from(route('templates.index'))
        ->patch(route('templates.update', $remainder), [
            'name' => 'Kebutuhan Harian',
            'type' => AllocationType::Fixed->value,
            'value' => 500_000,
        ])
        ->assertSessionHasErrors('type');

    $this->actingAs($user)
        ->post(route('templates.store'), [
            'name' => 'Sewa Kost',
            'type' => AllocationType::Fixed->value,
            'value' => 1_500_000,
            'is_bill' => true,
        ])
        ->assertSessionHasNoErrors();

    $kost = $user->allocationTemplates()->where('name', 'Sewa Kost')->firstOrFail();

    $this->actingAs($user)
        ->patch(route('templates.update', $kost), [
            'name' => 'Kontrakan',
            'type' => AllocationType::Percent->value,
            'value' => 1_500,
            'is_bill' => true,
        ])
        ->assertSessionHasNoErrors();

    expect($kost->refresh()->name)->toBe('Kontrakan')
        ->and($kost->type)->toBe(AllocationType::Percent)
        ->and($kost->value)->toBe(1_500);

    $this->actingAs($user)
        ->patch(route('templates.deactivate', $kost))
        ->assertSessionHasNoErrors();

    expect($kost->refresh()->is_active)->toBeFalse();
});

test('user can create, update, and deactivate categories', function () {
    $user = User::factory()->create();
    $template = AllocationTemplate::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('categories.store'), [
            'template_id' => $template->id,
            'name' => 'Makan Siang',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('templates.index'));

    $category = $user->categories()->firstOrFail();

    $this->actingAs($user)
        ->patch(route('categories.update', $category), [
            'template_id' => $template->id,
            'name' => 'Makan Harian',
        ])
        ->assertSessionHasNoErrors();

    expect($category->refresh()->name)->toBe('Makan Harian');

    $this->actingAs($user)
        ->patch(route('categories.deactivate', $category))
        ->assertSessionHasNoErrors();

    expect($category->refresh()->is_active)->toBeFalse();
});

test('user cannot modify another users templates or categories', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $ownerTemplate = AllocationTemplate::factory()->for($owner)->create();
    $ownerCategory = Category::factory()->forTemplate($ownerTemplate)->create();

    $this->actingAs($intruder)
        ->patch(route('templates.update', $ownerTemplate), [
            'name' => 'Hacked',
            'type' => AllocationType::Fixed->value,
            'value' => 100_000,
        ])
        ->assertForbidden();

    $this->actingAs($intruder)
        ->patch(route('templates.deactivate', $ownerTemplate))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->post(route('categories.store'), [
            'template_id' => $ownerTemplate->id,
            'name' => 'IDOR Category',
        ])
        ->assertSessionHasErrors('template_id');

    $this->actingAs($intruder)
        ->patch(route('categories.update', $ownerCategory), [
            'template_id' => $ownerTemplate->id,
            'name' => 'Hacked',
        ])
        ->assertForbidden();

    $this->actingAs($intruder)
        ->patch(route('categories.deactivate', $ownerCategory))
        ->assertForbidden();
});
