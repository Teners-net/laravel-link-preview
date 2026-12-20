<?php
namespace Teners\LaravelLinkPreview;

use Illuminate\Support\Facades\Facade;

class LinkPreview extends Facade
{
    protected static function getFacadeAccessor()
    {
        return LinkPreviewService::class;
    }
}
