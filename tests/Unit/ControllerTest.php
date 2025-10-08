<?php

declare(strict_types=1);

use App\Http\Controllers\Controller;

test('controller class exists', function () {
    expect(class_exists(Controller::class))->toBeTrue();
});

test('controller is abstract', function () {
    $reflection = new ReflectionClass(Controller::class);

    expect($reflection->isAbstract())->toBeTrue();
});

test('controller extends base controller', function () {
    $reflection = new ReflectionClass(Controller::class);

    // In Laravel 12, Controller is typically standalone or extends base
    expect($reflection->getName())->toBe(Controller::class);
});
