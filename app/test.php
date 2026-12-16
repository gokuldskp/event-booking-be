<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

final class User extends Model
{
    protected function email(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => 'test',
            set: fn ($value) => 'hello'
        );
    }

    protected function fullName(): Attribute
    {
        return Attribute::get(
            fn () => 'test'
        );
    }
}
