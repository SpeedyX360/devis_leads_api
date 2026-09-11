<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Un site autorisé à déposer des leads, reconnu à son token.
 */
#[Fillable(['nom', 'token_hash'])]
#[Hidden(['token_hash'])]
class Site extends Model
{
    public static function genererToken(): string
    {
        return 'dl_'.Str::random(48);
    }

    public static function hacherToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function parToken(string $token): ?self
    {
        return static::query()->where('token_hash', static::hacherToken($token))->first();
    }

    /**
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }
}
