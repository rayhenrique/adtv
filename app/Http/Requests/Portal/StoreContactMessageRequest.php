<?php

declare(strict_types=1);

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;

class StoreContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'min:3', 'max:180'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
            'website' => ['nullable', 'max:0'], // Honeypot anti-spam
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe seu nome completo.',
            'name.min' => 'O nome deve ter pelo menos :min caracteres.',
            'email.required' => 'Informe seu e-mail para retorno.',
            'email.email' => 'Informe um e-mail válido.',
            'subject.required' => 'Informe o assunto da mensagem.',
            'message.required' => 'Escreva sua mensagem.',
            'message.min' => 'A mensagem deve ter pelo menos :min caracteres.',
            'website.max' => 'Envio bloqueado pelo filtro anti-spam.',
        ];
    }
}
