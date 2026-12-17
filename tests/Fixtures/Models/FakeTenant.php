<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Tests\Fixtures\Models;

use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Model;

final class FakeTenant extends Model implements HasName
{
    protected $table = 'tenants';

    /** @var list<string> */
    protected $fillable = ['uuid', 'name', 'slug'];

    public function getFilamentName(): string
    {
        return (string) $this->getAttribute('name');
    }
}
