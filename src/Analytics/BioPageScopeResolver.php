<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Analytics;

use Illuminate\Database\Eloquent\Collection;
use Linkxtr\Biopage\Models\BioPage;

final class BioPageScopeResolver
{
    /**
     * @return Collection<int, BioPage>
     */
    public static function targetPages(?BioPage $record, ?string $tenantId): Collection
    {
        if ($record instanceof BioPage) {
            return new Collection([$record]);
        }

        return BioPage::applyTenantFilter(BioPage::query(), $tenantId)->get();
    }
}
