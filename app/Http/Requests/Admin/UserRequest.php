<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var User|null $managedUser */
        $managedUser = $this->route('user');
        $isCreating = $managedUser === null;

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($managedUser?->getKey())],
            'password' => [$isCreating ? 'required' : 'nullable', 'string', 'confirmed', Password::min(8)],
            'role' => ['required', 'string', Rule::in(array_map(static fn (UserRole $r): string => $r->value, UserRole::cases()))],
            'congregation_id' => ['nullable', 'integer', 'exists:congregations,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome do usuário.',
            'email.required' => 'Informe o e-mail do usuário.',
            'email.unique' => 'Este e-mail já está cadastrado.',
            'password.required' => 'Defina uma senha inicial para o usuário.',
            'password.confirmed' => 'A confirmação de senha não confere.',
            'role.required' => 'Selecione o perfil de acesso.',
        ];
    }
}
