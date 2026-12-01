<?php

namespace App\Modules\AI;

use RuntimeException;

class AiProviderFailure extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly array $usage = [])
    {
        parent::__construct(match ($reason) {
            'credentials' => 'O provedor recusou a chave ou o acesso ao modelo.',
            'quota' => 'O provedor informou um limite de uso ou saldo insuficiente.',
            'connection' => 'Não foi possível alcançar o provedor no tempo permitido.',
            'empty' => 'O provedor não retornou texto utilizável.',
            default => 'O provedor recusou a solicitação. Confira o modelo e a configuração.',
        });
    }
}
