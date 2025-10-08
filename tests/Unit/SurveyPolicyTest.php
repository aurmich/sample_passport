<?php

declare(strict_types=1);

use App\Models\Customer;
use App\Models\Survey;
use App\Models\User;
use App\Policies\SurveyPolicy;

test('user can update survey if has common customer', function (): void {
    $user = User::factory()->create();
    $customer = Customer::create([
        'name' => 'ACME Inc',
    ]);

    // User appartiene a Customer
    $customer->users()->attach($user, [
        'role' => 'admin',
    ]);

    // Survey assegnato a Customer
    $survey = Survey::create([
        'name' => 'Test Survey',
        'status' => 'active',
    ]);
    $customer->surveys()->attach($survey);

    $policy = new SurveyPolicy;

    expect($policy->update($user, $survey))->toBeTrue();
});

test('user cannot update survey if no common customer', function (): void {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $customerA = Customer::create([
        'name' => 'Customer A',
    ]);
    $customerB = Customer::create([
        'name' => 'Customer B',
    ]);

    // User1 → Customer A
    $customerA->users()->attach($user1);

    // User2 → Customer B
    $customerB->users()->attach($user2);

    // Survey → Customer B
    $survey = Survey::create([
        'name' => 'Test',
        'status' => 'active',
    ]);
    $customerB->surveys()->attach($survey);

    $policy = new SurveyPolicy;

    // User1 non può accedere a Survey di Customer B
    expect($policy->update($user1, $survey))->toBeFalse();
});

test('null user cannot update survey', function (): void {
    $survey = Survey::create([
        'name' => 'Test',
        'status' => 'active',
    ]);

    $policy = new SurveyPolicy;

    expect($policy->update(null, $survey))->toBeFalse();
});

test('user can create contacts if has common customer', function (): void {
    $user = User::factory()->create();
    $customer = Customer::create([
        'name' => 'ACME Inc',
    ]);

    $customer->users()->attach($user, [
        'role' => 'member',
    ]);

    $survey = Survey::create([
        'name' => 'Test',
        'status' => 'active',
    ]);
    $customer->surveys()->attach($survey);

    $policy = new SurveyPolicy;

    expect($policy->createContacts($user, $survey))->toBeTrue();
});

test('user cannot create contacts if no common customer', function (): void {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $customerA = Customer::create([
        'name' => 'Customer A',
    ]);
    $customerB = Customer::create([
        'name' => 'Customer B',
    ]);

    $customerA->users()->attach($user1);
    $customerB->users()->attach($user2);

    $survey = Survey::create([
        'name' => 'Test',
        'status' => 'active',
    ]);
    $customerB->surveys()->attach($survey);

    $policy = new SurveyPolicy;

    expect($policy->createContacts($user1, $survey))->toBeFalse();
});

test('null user cannot create contacts', function (): void {
    $survey = Survey::create([
        'name' => 'Test',
        'status' => 'active',
    ]);

    $policy = new SurveyPolicy;

    expect($policy->createContacts(null, $survey))->toBeFalse();
});

test('user with multiple customers can access survey in any of them', function (): void {
    $user = User::factory()->create();

    $customerA = Customer::create([
        'name' => 'Customer A',
    ]);
    $customerB = Customer::create([
        'name' => 'Customer B',
    ]);

    // User appartiene a entrambi i customers
    $customerA->users()->attach($user, [
        'role' => 'admin',
    ]);
    $customerB->users()->attach($user, [
        'role' => 'member',
    ]);

    // Survey solo in Customer B
    $survey = Survey::create([
        'name' => 'Test',
        'status' => 'active',
    ]);
    $customerB->surveys()->attach($survey);

    $policy = new SurveyPolicy;

    // User ha accesso perché appartiene a Customer B
    expect($policy->update($user, $survey))->toBeTrue();
});

test('survey in multiple customers accessible by users of any customer', function (): void {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $customerA = Customer::create([
        'name' => 'Customer A',
    ]);
    $customerB = Customer::create([
        'name' => 'Customer B',
    ]);

    $customerA->users()->attach($userA);
    $customerB->users()->attach($userB);

    // Survey assegnato a ENTRAMBI i customers
    $survey = Survey::create([
        'name' => 'Shared Survey',
        'status' => 'active',
    ]);
    $customerA->surveys()->attach($survey);
    $customerB->surveys()->attach($survey);

    $policy = new SurveyPolicy;

    // Entrambi gli users hanno accesso
    expect($policy->update($userA, $survey))->toBeTrue();
    expect($policy->update($userB, $survey))->toBeTrue();
});
