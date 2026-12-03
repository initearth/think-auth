<?php

declare(strict_types=1);

use Initearth\ThinkAuth\value\RoleSet;

it('filters role identities to integers and strings', function (): void {
    $set = new RoleSet([1, 'admin', null, 2.5, false]);

    expect($set->all())->toBe([1, 'admin'])
        ->and($set->count())->toBe(2)
        ->and(iterator_to_array($set))->toBe([1, 'admin'])
        ->and($set->jsonSerialize())->toBe([1, 'admin']);
});
