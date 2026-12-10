<?php

declare(strict_types=1);

namespace Fixture\PublicApi\Api;

use Fixture\PublicApi\Model\Widget;
use Fixture\PublicApi\Model\WidgetBody;
use Fixture\PublicApi\Model\WidgetPatch;

final class WidgetsApi
{
    public const contentTypes = ['createWidget' => ['application/json']];

    public function createWidget(WidgetBody $widget_body, string $contentType = 'application/json'): Widget
    {
        return new Widget();
    }

    public function updateWidget(string $id, ?WidgetPatch $widget_patch = null, string $contentType = 'application/json'): Widget
    {
        return new Widget();
    }

    public function getWidget(string $id, ?string $expand = null): ?Widget
    {
        return null;
    }
}
