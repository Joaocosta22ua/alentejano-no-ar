<?php
/**
 * Validação de dados vindos do utilizador.
 *
 * $v = new Validador($_POST);
 * $v->obrigatorio('email')->email('email')->min('password', 8);
 * if ($v->falhou()) { $erros = $v->erros(); }
 */
class Validador
{
    private array $erros = [];

    public function __construct(private array $dados) {}

    public function valor(string $campo): string
    {
        return trim((string) ($this->dados[$campo] ?? ''));
    }

    private function erro(string $campo, string $msg): void
    {
        $this->erros[$campo] ??= $msg;   // guarda só o primeiro erro de cada campo
    }

    public function obrigatorio(string ...$campos): self
    {
        foreach ($campos as $c) {
            if ($this->valor($c) === '') {
                $this->erro($c, 'Campo obrigatório.');
            }
        }
        return $this;
    }

    public function email(string $campo): self
    {
        $v = $this->valor($campo);
        if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $this->erro($campo, 'Email inválido.');
        }
        return $this;
    }

    public function min(string $campo, int $n): self
    {
        if ($this->valor($campo) !== '' && mb_strlen($this->valor($campo)) < $n) {
            $this->erro($campo, "Mínimo de $n caracteres.");
        }
        return $this;
    }

    public function max(string $campo, int $n): self
    {
        if (mb_strlen($this->valor($campo)) > $n) {
            $this->erro($campo, "Máximo de $n caracteres.");
        }
        return $this;
    }

    public function igual(string $campo, string $outro, string $msg = 'Os valores não coincidem.'): self
    {
        if ($this->valor($campo) !== $this->valor($outro)) {
            $this->erro($outro, $msg);
        }
        return $this;
    }

    /** Password forte: 8+ caracteres, maiúscula, minúscula e número. */
    public function passwordForte(string $campo): self
    {
        $v = (string) ($this->dados[$campo] ?? '');
        if ($v !== '' && (strlen($v) < 8 || !preg_match('/[A-Z]/', $v) || !preg_match('/[a-z]/', $v) || !preg_match('/\d/', $v))) {
            $this->erro($campo, 'Mínimo 8 caracteres, com maiúscula, minúscula e número.');
        }
        return $this;
    }

    public function data(string $campo, string $formato = 'Y-m-d'): self
    {
        $v = $this->valor($campo);
        if ($v !== '') {
            $d = DateTime::createFromFormat($formato, $v);
            if (!$d || $d->format($formato) !== $v) {
                $this->erro($campo, 'Data inválida.');
            }
        }
        return $this;
    }

    public function regex(string $campo, string $padrao, string $msg): self
    {
        $v = $this->valor($campo);
        if ($v !== '' && !preg_match($padrao, $v)) {
            $this->erro($campo, $msg);
        }
        return $this;
    }

    public function inteiro(string $campo, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX): self
    {
        $v = $this->valor($campo);
        if ($v !== '' && filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]) === false) {
            $this->erro($campo, 'Valor inválido.');
        }
        return $this;
    }

    public function emLista(string $campo, array $permitidos): self
    {
        $v = $this->valor($campo);
        if ($v !== '' && !in_array($v, $permitidos, true)) {
            $this->erro($campo, 'Opção inválida.');
        }
        return $this;
    }

    public function falhou(): bool { return !empty($this->erros); }
    public function erros(): array { return $this->erros; }
}
