<?php
/** Classe base dos controladores dos módulos. */
abstract class Controller
{
    public function __construct(protected string $modulo) {}

    /** Mostra modules/<módulo>/views/<nome>.php dentro do layout. */
    protected function render(string $nome, array $dados = [], string $titulo = '', string $layout = 'main'): void
    {
        vista(__DIR__ . "/../modules/{$this->modulo}/views/$nome.php", $dados, $titulo, $layout);
    }
}
