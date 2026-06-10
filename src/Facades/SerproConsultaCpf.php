<?php

namespace Serpro\ConsultaCpf\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array consultaCpf(string $cpf, array $query = [], array $headers = [])
 * @method static array requestToken(bool $forceRefresh = false)
 */
class SerproConsultaCpf extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'serpro.consulta-cpf';
    }
}
