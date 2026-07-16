<?php

namespace App\Services\Assets;

use App\Models\Asset;

class LatestAssetTagService
{
    private const ASSET_TAG_PATTERN = '/^[A-Za-z]{2}[0-7][0-9]{5}$/';

    private const CHUNK_SIZE = 1000;

    public function findLatest(): ?string
    {
        $latestAssetTag = null;
        $highestNumericPart = -1;

        Asset::withTrashed()
            ->select(['id', 'asset_tag'])
            ->whereNotNull('asset_tag')
            ->chunkById(
                self::CHUNK_SIZE,
                function ($assets) use (&$latestAssetTag, &$highestNumericPart): void {
                    foreach ($assets as $asset) {
                        $assetTag = $asset->asset_tag;

                        if (! is_string($assetTag)
                            || preg_match(self::ASSET_TAG_PATTERN, $assetTag) !== 1) {
                            continue;
                        }

                        $numericPart = (int) substr($assetTag, 2);

                        if ($numericPart <= $highestNumericPart) {
                            continue;
                        }

                        $latestAssetTag = $assetTag;
                        $highestNumericPart = $numericPart;
                    }
                }
            );

        return $latestAssetTag;
    }
}
