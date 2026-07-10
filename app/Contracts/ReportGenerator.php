<?php

namespace App\Contracts;

interface ReportGenerator
{
    /**
     * Identificador curto e estável do relatório (usado em URLs/logs).
     */
    public function key(): string;

    /**
     * Título legível, exibido na página de relatórios.
     */
    public function title(): string;

    public function filename(): string;

    /**
     * @return string[]
     */
    public function headers(): array;

    /**
     * Linhas do relatório, na mesma ordem das colunas de headers().
     * Deve ser iterável (cursor/generator) para não carregar tudo em memória.
     *
     * @return iterable<array<int, scalar|null>>
     */
    public function rows(): iterable;
}
