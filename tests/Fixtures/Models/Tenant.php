<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Tests\Fixtures\Models;

use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Model;

final class Tenant extends Model implements HasName
{
    /** @var list<string> */
    protected $fillable = ['uuid', 'name', 'slug'];

    public function getFilamentName(): string
    {
        return $this->getAttribute('name');
    }
}
