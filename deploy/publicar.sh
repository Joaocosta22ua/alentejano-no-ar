#!/usr/bin/env bash
# Publica o site (pasta web/) no servidor da escola.
# Antes: ligar a VPN da UA e montar a partilha (Finder > Ir > Ligar ao servidor > smb://arca.ua.pt/Hosting).
# Uso: deploy/publicar.sh            (mostra o que ia mudar, sem copiar)
#      deploy/publicar.sh --a-serio  (copia mesmo)
set -euo pipefail
RAIZ="$(cd "$(dirname "$0")/.." && pwd)"
DESTINO="/Volumes/Hosting/esan-tesp-ds-paw.web.ua.pt/tesp-ds-g5/projeto"

[ -d "$DESTINO" ] || { echo "A partilha da escola não está montada: $DESTINO"; exit 1; }
[ -f "$RAIZ/deploy/config.producao.php" ] || { echo "Falta deploy/config.producao.php"; exit 1; }

OPCAO="--dry-run"
[ "${1:-}" = "--a-serio" ] && OPCAO=""

# O código vem sempre de web/. Ficam de fora a configuração local e os testes.
rsync -rtv --delete $OPCAO \
  --exclude 'config/config.local.php' \
  --exclude 'api/v1/testes_api.sh' \
  --exclude '.DS_Store' \
  "$RAIZ/web/" "$DESTINO/"

# A configuração de produção (BD da escola, debug desligado) entra no lugar da local.
if [ -z "$OPCAO" ]; then
  cp "$RAIZ/deploy/config.producao.php" "$DESTINO/config/config.local.php"
  echo "Publicado em https://esan-tesp-ds-paw.web.ua.pt/tesp-ds-g5/projeto/"
else
  echo "Simulação. Para publicar: deploy/publicar.sh --a-serio"
fi
