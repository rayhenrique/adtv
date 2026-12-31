<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\DonationAccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DonationAccountRequest extends FormRequest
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
        return [
            'type' => ['required', 'string', Rule::in(array_map(static fn (DonationAccountType $t): string => $t->value, DonationAccountType::cases()))],
            'institution_name' => ['required', 'string', 'max:100'],
            'bank_code' => ['nullable', 'string', 'max:20'],
            'agency' => ['nullable', 'string', 'max:30'],
            'account_number' => ['nullable', 'string', 'max:40'],
            'operation' => ['nullable', 'string', 'max:20'],
            'pix_key' => ['nullable', 'string', 'max:190'],
            'pix_key_type' => ['nullable', 'string', 'max:40'],
            'holder_name' => ['nullable', 'string', 'max:150'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Selecione se é Conta Bancária ou Chave PIX.',
            'institution_name.required' => 'Informe o nome da instituição ou rótulo da conta.',
        ];
    }
}
