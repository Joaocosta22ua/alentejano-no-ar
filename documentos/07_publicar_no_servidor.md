# Publicar no servidor da escola

Não há cópia do site aqui: o código está só em `web/`.

- `publicar.sh` copia `web/` para o servidor e põe `config.producao.php` como `config/config.local.php`.
- `config.producao.php` tem a ligação à BD da escola e o `debug` desligado. Tem a password: não partilhar.

Passos: ligar a VPN da UA, montar `smb://arca.ua.pt/Hosting` no Finder, correr `deploy/publicar.sh` para ver o que muda e depois `deploy/publicar.sh --a-serio`.
