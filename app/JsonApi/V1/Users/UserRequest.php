<?php

declare(strict_types=1);

namespace App\JsonApi\V1\Users;

use Illuminate\Validation\Rule;
use LaravelJsonApi\Laravel\Http\Requests\ResourceRequest;
use LaravelJsonApi\Validation\Rule as JsonApiRule;

final class UserRequest extends ResourceRequest
{
    /**
     * Changing roles through the user document (relationships.roles on
     * create/update) is as sensitive as the dedicated relationship endpoint:
     * it requires roles.manage on top of the users.* route permission.
     */
    public function authorize(): bool
    {
        $touchesRoles = data_get($this->all(), 'data.relationships.roles') !== null;

        if (! $touchesRoles || ! ($this->isMethod('POST') || $this->isMethod('PATCH'))) {
            return true;
        }

        return (bool) $this->user()?->can('roles.manage');
    }

    public function rules(): array
    {
        return [
            'name' => [$this->isMethod('POST') ? 'required' : 'sometimes', 'string', 'max:255'],
            'email' => [
                $this->isMethod('POST') ? 'required' : 'sometimes',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->model()?->getKey()),
            ],
            'password' => [$this->isMethod('POST') ? 'required' : 'sometimes', 'string', 'min:8'],
            'roles' => [JsonApiRule::toMany()],
        ];
    }
}
