# Alentejano no Ar

Projeto integrado do CTeSP: uma companhia aérea fictícia com site, API REST e app Android, todos sobre a mesma base de dados.

| Pasta | Conteúdo |
|---|---|
| `mobile/` | App Android em Expo (SDK 58), React Native e TypeScript. Tem dentro o projeto Android nativo (`mobile/android/`) |
| `web/` | Site em PHP modular (MySQL, Bootstrap e JavaScript puro) e a API REST em `web/api/v1/` |
| `database/` | Script da base de dados, dados de exemplo e o ficheiro único para importar no servidor da escola |
| `documentos/` | Explicações: apresentação, site, API, app, base de dados, tabelas e publicação |
| `deploy/` | Script para publicar o site no servidor da escola |

## App mobile

```bash
cd mobile
npm install
npm run go
```

A app usa a API publicada no servidor da escola (endereço em `mobile/.env`). Para gerar o APK: `cd mobile/android && ./gradlew assembleRelease`.

Conta de teste: `joao@exemplo.pt` / `Cliente@2026`.

Mais detalhes em [documentos/04_app.md](documentos/04_app.md).

## Site e API

Ver [documentos/02_site.md](documentos/02_site.md) e [documentos/03_api.md](documentos/03_api.md). A configuração com as passwords (`web/config/config.local.php`) não está no repositório: copia `config.local.exemplo.php` e preenche-o.
