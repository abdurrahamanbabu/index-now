<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Facades;

use AbdurRahaman\IndexNow\IndexNowManager;
use AbdurRahaman\IndexNow\Responses\IndexNowResponse;
use Illuminate\Support\Facades\Facade;

/**
 * @method static IndexNowResponse addUrl(array|string $urls)
 * @method static IndexNowResponse updateUrl(array|string $urls)
 * @method static IndexNowResponse removeUrl(array|string $urls)
 * @method static IndexNowResponse submit(array|string $urls)
 * @method static array getConfig()
 *
 * @see \AbdurRahaman\IndexNow\IndexNowManager
 */
class IndexNow extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return IndexNowManager::class;
    }
}
