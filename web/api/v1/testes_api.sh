#!/usr/bin/env bash
# Testes rápidos da API com a BD de demonstração importada.
# Uso: com o site a correr (ex.: "php -S localhost:8000" dentro de web/):  bash api/v1/testes_api.sh [url_base]
set -u
B="${1:-http://localhost:8000}/api/v1/index.php?r="
ok=0; falhas=0
verifica() { # descricao, esperado(http), obtido(http)
  if [ "$2" = "$3" ]; then echo "  ✓ $1"; ok=$((ok+1)); else echo "  ✗ $1 (esperado $2, obtido $3)"; falhas=$((falhas+1)); fi
}
pedido() { curl -s --noproxy "*" -o /tmp/ana_resp.json -w "%{http_code}" "$@"; }
campo() { python3 -c "import json,sys;d=json.load(open('/tmp/ana_resp.json'));print(eval('d'+sys.argv[1]))" "$1" 2>/dev/null; }

echo "API: $B"
verifica "estado" 200 "$(pedido "${B}estado")"
verifica "login errado dá 401" 401 "$(pedido -X POST "${B}auth/login" -d '{"email":"joao@exemplo.pt","password":"errada"}')"
# A palavra-passe do admin não está no repositório: ADMIN_PASS=... bash api/v1/testes_api.sh
if [ -n "${ADMIN_PASS:-}" ]; then
  CORPO=$(printf '{"email":"admin@alentejanonoar.pt","password":"%s"}' "$ADMIN_PASS")
  verifica "admin não entra na app" 403 "$(pedido -X POST "${B}auth/login" -d "$CORPO")"
else
  echo "  - admin não entra na app (ignorado: falta ADMIN_PASS)"
fi
verifica "login do João" 200 "$(pedido -X POST "${B}auth/login" -d '{"email":"joao@exemplo.pt","password":"Cliente@2026","dispositivo":"testes"}')"
AT=$(campo "['access_token']"); RT=$(campo "['refresh_token']")
H="Authorization: Bearer $AT"
verifica "sem token dá 401" 401 "$(pedido "${B}eu")"
verifica "perfil" 200 "$(pedido -H "$H" "${B}eu")"; echo "    nível: $(campo "['utilizador']['nivel']") · pontos: $(campo "['utilizador']['pontos_saldo']")"
verifica "mapa" 200 "$(pedido -H "$H" "${B}mapa")"; echo "    países: $(campo "['estatisticas']['paises']")"
verifica "pesquisa de voos" 200 "$(pedido "${B}voos&origem=LIS&destino=FNC&data=$(date -v+7d +%F 2>/dev/null || date -d '+7 day' +%F)&passageiros=1&classe=ECO")"
VOO=$(campo "['voos'][0]['id']")
verifica "lugares do voo" 200 "$(pedido "${B}voos/$VOO/lugares")"
# (corpo montado fora do $(...): o bash 3.2 do macOS estraga as aspas escapadas lá dentro)
CORPO='{"voo_id":'"$VOO"',"classe":"ECO","metodo":"cartao_simulado","passageiros":[{"nome":"João","apelido":"Demo","data_nascimento":"1998-05-14","titular":true}]}'
verifica "compra (com acentos)" 201 "$(pedido -X POST -H "$H" -H 'Content-Type: application/json' "${B}reservas" -d "$CORPO")"
echo "    reserva: $(campo "['reserva']['codigo']") · pontos: $(campo "['reserva']['pontos_ganhos']")"
verifica "bilhetes" 200 "$(pedido -H "$H" "${B}bilhetes")"
verifica "pontos" 200 "$(pedido -H "$H" "${B}pontos")"
verifica "loja (estado)" 200 "$(pedido -H "$H" "${B}bordo")"; echo "    aberta: $(campo "['aberta']") (põe o AN999 em 'em_voo' no admin para abrir)"
CORPO_RT='{"refresh_token":"'"$RT"'"}'
verifica "refresh" 200 "$(pedido -X POST "${B}auth/refresh" -d "$CORPO_RT")"
verifica "refresh reutilizado é recusado" 401 "$(pedido -X POST "${B}auth/refresh" -d "$CORPO_RT")"
echo; echo "$ok ok, $falhas falhas"
