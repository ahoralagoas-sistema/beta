<?php

namespace App\Console\Commands;

use App\Modules\Tenancy\Hostname;
use App\Modules\Tenancy\Tenant;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateTenant extends Command
{
    protected $signature = 'publisher:tenant-create {name : Nome do portal} {host : Domínio do portal}';

    protected $description = 'Cria um portal e associa seu domínio principal';

    public function handle(): int
    {
        $input = Validator::make([
            'name' => trim($this->argument('name')),
            'host' => Hostname::normalize($this->argument('host')),
        ], ['name' => ['required', 'string', 'max:120'], 'host' => ['required']], [
            'name.required' => 'Informe o nome do portal.',
            'name.max' => 'O nome do portal pode ter até 120 caracteres.',
            'host.required' => 'Informe um domínio válido, sem esquema, porta ou caminho.',
        ]);

        if ($input->fails()) {
            $this->error($input->errors()->first());

            return self::FAILURE;
        }

        $data = $input->validated();

        try {
            DB::transaction(function () use ($data): void {
                $tenant = Tenant::create(['name' => $data['name']]);
                $tenant->domains()->create(['host' => $data['host']]);
            });
        } catch (UniqueConstraintViolationException) {
            $this->error('O domínio já está associado a um portal.');

            return self::FAILURE;
        }

        $this->info("Portal criado para {$data['host']}.");

        return self::SUCCESS;
    }
}
