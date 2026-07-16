<?php

namespace Tests\Unit\Services\Assets;

use App\Models\Asset;
use App\Services\Assets\LatestAssetTagService;
use Tests\TestCase;

class LatestAssetTagServiceTest extends TestCase
{
    public function test_returns_highest_numeric_asset_tag_across_all_prefixes(): void
    {
        Asset::factory()->create(['asset_tag' => 'NB260702']);
        Asset::factory()->create(['asset_tag' => 'PC260703']);
        Asset::factory()->create(['asset_tag' => 'SW260621']);

        $latestAssetTag = app(LatestAssetTagService::class)->findLatest();

        $this->assertSame('PC260703', $latestAssetTag);
    }

    public function test_ignores_asset_tags_outside_managed_format(): void
    {
        Asset::factory()->create(['asset_tag' => 'PC799999']);
        Asset::factory()->create(['asset_tag' => 'PC800000']);
        Asset::factory()->create(['asset_tag' => 'PC26070']);
        Asset::factory()->create(['asset_tag' => 'PCS260703']);
        Asset::factory()->create(['asset_tag' => '260704']);

        $latestAssetTag = app(LatestAssetTagService::class)->findLatest();

        $this->assertSame('PC799999', $latestAssetTag);
    }

    public function test_includes_deleted_assets(): void
    {
        Asset::factory()->create(['asset_tag' => 'NB260703']);
        Asset::factory()
            ->deleted()
            ->create(['asset_tag' => 'PC260704']);

        $latestAssetTag = app(LatestAssetTagService::class)->findLatest();

        $this->assertSame('PC260704', $latestAssetTag);
    }

    public function test_returns_null_when_no_matching_asset_tag_exists(): void
    {
        Asset::factory()->create(['asset_tag' => '123456']);
        Asset::factory()->create(['asset_tag' => 'INVALID']);

        $latestAssetTag = app(LatestAssetTagService::class)->findLatest();

        $this->assertNull($latestAssetTag);
    }
}
