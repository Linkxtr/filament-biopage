<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Tests\Fixtures\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Collection;

final class User extends Authenticatable implements FilamentUser, HasTenants
{
    /** @var list<string> */
    protected $fillable = ['name', 'email', 'password'];

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    /**
     * @return Collection<int, Tenant>
     */
    public function getTenants(Panel $panel): Collection
    {
        return Tenant::query()->get();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return true;
    }
}
