<?php

/**
 * Handles Music extension user management API requests.
 */

declare(strict_types=1);

namespace App\Extensions\Music\Http\Controllers\Api;

use Dedoc\Scramble\Attributes\Group;
use LaravelJsonApi\Laravel\Http\Controllers\JsonApiController;

#[Group('Music Users', weight: 11)]
final class MusicUserController extends JsonApiController
{
}
