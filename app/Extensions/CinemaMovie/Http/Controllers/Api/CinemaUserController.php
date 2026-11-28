<?php

/**
 * Handles CinemaMovie extension user management API requests.
 */

declare(strict_types=1);

namespace App\Extensions\CinemaMovie\Http\Controllers\Api;

use Dedoc\Scramble\Attributes\Group;
use LaravelJsonApi\Laravel\Http\Controllers\JsonApiController;

#[Group('Cinema Users', weight: 12)]
final class CinemaUserController extends JsonApiController
{
}
