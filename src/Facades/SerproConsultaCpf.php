<?php

namespace Serpro\ConsultaCpf\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array consultaCpf(string $cpf, array $query = [], array $headers = [])
 * @method static array requestToken(bool $forceRefresh = false)
 *
 * Headers em consultaCpf(): Authorization e Accept são sempre definidos pelo pacote.
 */
class SerproConsultaCpf extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'serpro.consulta-cpf';
    }
}
