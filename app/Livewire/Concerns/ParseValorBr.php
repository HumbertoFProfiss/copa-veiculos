<?php

namespace App\Livewire\Concerns;

trait ParseValorBr
{
    /**
     * Usuarios digitam valor em reais de formas diferentes: "50000" (so
     * digitos), "50.000" (ponto como separador de milhar, do jeito que se
     * escreve em portugues) ou "50.000,00" (com centavos). Um (float) cast
     * direto interpreta "50.000" como 50,0 - esse helper trata o ponto como
     * milhar sempre que nao vier seguido de 1-2 digitos (decimal) nem vier
     * acompanhado de virgula.
     */
    private function parseValorBr(string|float|int|null $valor): ?float
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_float($valor) || is_int($valor)) {
            return (float) $valor;
        }

        $valor = trim($valor);

        if (str_contains($valor, ',')) {
            $valor = str_replace(',', '.', str_replace('.', '', $valor));
        } elseif (preg_match('/\.\d{3}$/', $valor)) {
            $valor = str_replace('.', '', $valor);
        }

        return is_numeric($valor) ? (float) $valor : null;
    }
}
