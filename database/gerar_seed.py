#!/usr/bin/env python3
"""Gera 02_seed.sql para a BD Alentejano no Ar (dados iniciais + demonstração)."""
import math, random, secrets, sys
from datetime import datetime, timedelta, date

random.seed(2026)
OUT = sys.argv[1]

ADMIN_HASH = "$2y$10$H9IzM9l1kfZZ0tNDdOVWH.qgiKMM9zjCmdtoGOdQ.q3NcrLMdizFe"   # palavra-passe do admin: entregue à parte
CLIENT_HASH = "$2y$10$BI8o5AhjV9O/ED4g6qSfTOQO8mLpe7/F6eYwYxm.l396KqZd2qsIm"  # Cliente@2026

def q(v):
    if v is None: return "NULL"
    if isinstance(v, bool): return "1" if v else "0"
    if isinstance(v, float): return repr(round(v, 6))
    if isinstance(v, int): return str(v)
    if isinstance(v, datetime): return "'" + v.strftime("%Y-%m-%d %H:%M:%S") + "'"
    if isinstance(v, date): return "'" + v.isoformat() + "'"
    return "'" + str(v).replace("\\", "\\\\").replace("'", "''") + "'"

out = []
def insert(table, cols, rows, chunk=300):
    if not rows: return
    for i in range(0, len(rows), chunk):
        part = rows[i:i+chunk]
        out.append(f"INSERT INTO {table} ({', '.join(cols)}) VALUES\n" +
                   ",\n".join("  (" + ", ".join(q(x) for x in r) + ")" for r in part) + ";\n")

# ------------------------------------------------------------------ países
paises = [
 ("PT","Portugal","Europa"),("ES","Espanha","Europa"),("FR","França","Europa"),
 ("GB","Reino Unido","Europa"),("IT","Itália","Europa"),("NL","Países Baixos","Europa"),
 ("DE","Alemanha","Europa"),("CH","Suíça","Europa"),("BE","Bélgica","Europa"),
 ("IE","Irlanda","Europa"),("LU","Luxemburgo","Europa"),
 ("MA","Marrocos","África"),("CV","Cabo Verde","África"),("AO","Angola","África"),
 ("MZ","Moçambique","África"),("ST","São Tomé e Príncipe","África"),
 ("BR","Brasil","América do Sul"),("US","Estados Unidos","América do Norte"),
 ("CA","Canadá","América do Norte"),("MX","México","América do Norte"),
 ("AE","Emirados Árabes Unidos","Ásia"),
]
pid = {p[0]: i+1 for i, p in enumerate(paises)}
insert("paises", ["id","codigo_iso2","nome","continente"], [(i+1,)+p for i,p in enumerate(paises)])

# -------------------------------------------------------------- aeroportos
aeroportos = [
 ("LIS","Aeroporto Humberto Delgado","Lisboa","PT",38.7742,-9.1342,"Europe/Lisbon"),
 ("OPO","Aeroporto Francisco Sá Carneiro","Porto","PT",41.2481,-8.6814,"Europe/Lisbon"),
 ("FAO","Aeroporto Gago Coutinho","Faro","PT",37.0144,-7.9659,"Europe/Lisbon"),
 ("BYJ","Aeroporto de Beja","Beja","PT",38.0789,-7.9324,"Europe/Lisbon"),
 ("FNC","Aeroporto Cristiano Ronaldo","Funchal","PT",32.6979,-16.7745,"Atlantic/Madeira"),
 ("PDL","Aeroporto João Paulo II","Ponta Delgada","PT",37.7412,-25.6979,"Atlantic/Azores"),
 ("MAD","Aeropuerto Adolfo Suárez Madrid-Barajas","Madrid","ES",40.4983,-3.5676,"Europe/Madrid"),
 ("BCN","Aeropuerto Josep Tarradellas Barcelona-El Prat","Barcelona","ES",41.2974,2.0833,"Europe/Madrid"),
 ("CDG","Aéroport Paris-Charles de Gaulle","Paris","FR",49.0097,2.5479,"Europe/Paris"),
 ("LHR","Heathrow Airport","Londres","GB",51.4700,-0.4543,"Europe/London"),
 ("FCO","Aeroporto Leonardo da Vinci-Fiumicino","Roma","IT",41.8003,12.2389,"Europe/Rome"),
 ("AMS","Amsterdam Airport Schiphol","Amesterdão","NL",52.3105,4.7683,"Europe/Amsterdam"),
 ("FRA","Flughafen Frankfurt am Main","Frankfurt","DE",50.0379,8.5622,"Europe/Berlin"),
 ("GVA","Aéroport de Genève","Genebra","CH",46.2370,6.1092,"Europe/Zurich"),
 ("BRU","Brussels Airport","Bruxelas","BE",50.9010,4.4844,"Europe/Brussels"),
 ("DUB","Dublin Airport","Dublin","IE",53.4264,-6.2499,"Europe/Dublin"),
 ("LUX","Aéroport de Luxembourg","Luxemburgo","LU",49.6233,6.2044,"Europe/Luxembourg"),
 ("RAK","Aéroport Marrakech-Ménara","Marraquexe","MA",31.6069,-8.0363,"Africa/Casablanca"),
 ("CMN","Aéroport Mohammed V","Casablanca","MA",33.3675,-7.5900,"Africa/Casablanca"),
 ("RAI","Aeroporto Internacional Nelson Mandela","Praia","CV",14.9245,-23.4935,"Atlantic/Cape_Verde"),
 ("LAD","Aeroporto Internacional 4 de Fevereiro","Luanda","AO",-8.8584,13.2312,"Africa/Luanda"),
 ("MPM","Aeroporto Internacional de Maputo","Maputo","MZ",-25.9208,32.5726,"Africa/Maputo"),
 ("TMS","Aeroporto Internacional de São Tomé","São Tomé","ST",0.3782,6.7122,"Africa/Sao_Tome"),
 ("GRU","Aeroporto Internacional de Guarulhos","São Paulo","BR",-23.4356,-46.4731,"America/Sao_Paulo"),
 ("GIG","Aeroporto Internacional do Galeão","Rio de Janeiro","BR",-22.8100,-43.2506,"America/Sao_Paulo"),
 ("JFK","John F. Kennedy International Airport","Nova Iorque","US",40.6413,-73.7781,"America/New_York"),
 ("MIA","Miami International Airport","Miami","US",25.7959,-80.2870,"America/New_York"),
 ("YYZ","Toronto Pearson International Airport","Toronto","CA",43.6777,-79.6248,"America/Toronto"),
 ("CUN","Aeropuerto Internacional de Cancún","Cancún","MX",21.0365,-86.8771,"America/Cancun"),
 ("DXB","Dubai International Airport","Dubai","AE",25.2532,55.3657,"Asia/Dubai"),
]
aid = {a[0]: i+1 for i, a in enumerate(aeroportos)}
acoord = {a[0]: (a[4], a[5]) for a in aeroportos}
insert("aeroportos", ["id","codigo_iata","nome","cidade","pais_id","latitude","longitude","fuso_horario"],
       [(i+1,a[0],a[1],a[2],pid[a[3]],a[4],a[5],a[6]) for i,a in enumerate(aeroportos)])

def dist(a, b):
    (la1, lo1), (la2, lo2) = acoord[a], acoord[b]
    p1, p2 = math.radians(la1), math.radians(la2)
    dp, dl = p2 - p1, math.radians(lo2 - lo1)
    h = math.sin(dp/2)**2 + math.cos(p1)*math.cos(p2)*math.sin(dl/2)**2
    return round(6371 * 2 * math.asin(math.sqrt(h)))

# ----------------------------------------------------------------- classes
insert("classes", ["id","codigo","nome","descricao","bagagem_incluida_kg","multiplicador_pontos","ordem"], [
 (1,"ECO","Económica","Lugar standard com bagagem de mão incluída.",0,1.00,1),
 (2,"EXE","Executiva","Lugares mais largos, refeição incluída, embarque prioritário.",23,1.50,2),
 (3,"PRI","Primeira","Lugar-cama, menu gourmet alentejano, acesso à sala VIP.",32,2.00,3),
])
CLS = {"ECO":1,"EXE":2,"PRI":3}

# ------------------------------------------------------------------ níveis
insert("niveis", ["id","nome","pontos_minimos","multiplicador_pontos","desconto_percent",
                  "desconto_bordo_percent","bagagem_extra_kg","regalias","cor_hex"], [
 (1,"Bronze",0,1.00,0.00,0.00,0,
  "Acumula 1 ponto por cada euro gasto. Acesso ao catálogo de recompensas.","#B0703C"),
 (2,"Prata",5000,1.25,5.00,5.00,10,
  "+25% de pontos por compra. 5% de desconto em bilhetes e na loja de bordo. +10 kg de bagagem.","#9EA7B0"),
 (3,"Ouro",15000,1.50,10.00,10.00,23,
  "+50% de pontos por compra. 10% de desconto em bilhetes e na loja de bordo. +23 kg de bagagem. Produtos exclusivos a bordo.","#D4A72C"),
])

# ---------------------------------------------------------------- frota
# layout: lista de (classe, fila_ini, fila_fim, letras, corredores_apos)
LAYOUTS = {
 "A320neo": [("EXE",1,4,"ACDF"),("ECO",5,29,"ABCDEF")],
 "A321neo": [("EXE",1,5,"ACDF"),("ECO",6,34,"ABCDEF")],
 "A330-900":[("PRI",1,2,"AGK"),("EXE",3,8,"ACDGHK"),("ECO",10,38,"ABCDEFGHK")],
 "E195-E2": [("ECO",1,30,"ACDF")],
}
def seat_type(model, letra, letras):
    if letra in (letras[0], letras[-1]): return "janela"
    aisle = {"ABCDEF":"CD","ACDF":"CD","ABCDEFGHK":"CDGH","ACDGHK":"CDGH","AGK":"AGK"}[letras]
    return "corredor" if letra in aisle else "meio"

frota = [
 ("CS-ANA","Évora","Airbus","A320neo",2021,6300,"ativo"),
 ("CS-ANB","Beja","Airbus","A321neo",2022,7400,"ativo"),
 ("CS-ANC","Monsaraz","Airbus","A330-900",2023,13300,"ativo"),
 ("CS-AND","Marvão","Embraer","E195-E2",2022,4800,"ativo"),
 ("CS-ANE","Mértola","Airbus","A320neo",2020,6300,"manutencao"),
 ("CS-ANF","Alqueva","Airbus","A330-900",2024,13300,"ativo"),
 ("CS-ANG","Elvas","Airbus","A321neo",2023,7400,"ativo"),
 ("CS-ANH","Estremoz","Airbus","A320neo",2021,6300,"ativo"),
 ("CS-ANI","Serpa","Embraer","E195-E2",2024,4800,"ativo"),
 ("CS-ANJ","Vila Viçosa","Airbus","A320neo",2025,6300,"ativo"),
]
insert("avioes", ["id","matricula","nome","fabricante","modelo","ano_fabrico","autonomia_km","estado"],
       [(i+1,)+f for i,f in enumerate(frota)])

lugares_rows, seats_by_plane = [], {}
lid = 0
for pi, f in enumerate(frota, start=1):
    seats_by_plane[pi] = []
    for cls, a, b, letras in LAYOUTS[f[3]]:
        for fila in range(a, b+1):
            for letra in letras:
                lid += 1
                emerg = 1 if f[3] != "A330-900" and fila in (12, 13) else 0
                lugares_rows.append((lid, pi, fila, letra, CLS[cls], seat_type(f[3], letra, letras), emerg))
                seats_by_plane[pi].append((lid, CLS[cls], f"{fila}{letra}"))
insert("lugares", ["id","aviao_id","fila","letra","classe_id","tipo","saida_emergencia"], lugares_rows, 500)
plane_classes = {pi: sorted({s[1] for s in seats_by_plane[pi]}) for pi in seats_by_plane}

# ---------------------------------------------------------------- utilizadores
users = [
 (1,"admin","Administrador","Alentejano","admin@alentejanonoar.pt",ADMIN_HASH,None,None,None,"PT",1,0,0),
 (2,"cliente","João","Demo","joao@exemplo.pt",CLIENT_HASH,"912345678",date(1998,5,14),"123456789","PT",2,0,0),
 (3,"cliente","Maria","Silva","maria@exemplo.pt",CLIENT_HASH,"913111222",date(2001,2,3),None,"PT",1,0,0),
 (4,"cliente","Rui","Ouro","rui@exemplo.pt",CLIENT_HASH,"914555666",date(1985,11,20),None,"PT",3,0,0),
]

# ---------------------------------------------------------------- voos
ROUTES = [  # (origem, destino, tipo de avião, dias da semana 0=seg, hora partida UTC)
 ("LIS","OPO","E195-E2",[0,1,2,3,4,5,6],7), ("LIS","FAO","E195-E2",[0,2,4,6],9),
 ("LIS","BYJ","E195-E2",[1,4],11),
 ("LIS","FNC","A320neo",[0,1,2,3,4,5,6],8), ("LIS","PDL","A320neo",[0,2,3,4,6],10),
 ("LIS","MAD","A320neo",[0,1,2,3,4,5,6],6), ("LIS","BCN","A320neo",[0,1,3,4,5],12),
 ("LIS","CDG","A321neo",[0,1,2,3,4,5,6],7), ("LIS","LHR","A321neo",[0,1,2,3,4,5,6],9),
 ("LIS","FCO","A320neo",[1,3,5,6],13), ("LIS","AMS","A320neo",[0,2,4,6],14),
 ("LIS","FRA","A321neo",[0,2,4,5],15), ("LIS","GVA","A320neo",[1,4,6],16),
 ("LIS","BRU","A320neo",[0,3,5],11), ("LIS","DUB","A320neo",[2,5],13),
 ("LIS","LUX","A320neo",[1,4],17),
 ("LIS","RAK","A320neo",[1,3,5],10), ("LIS","CMN","E195-E2",[0,4],14),
 ("LIS","RAI","A321neo",[1,4,6],11), ("LIS","TMS","A321neo",[3],10),
 ("LIS","LAD","A330-900",[2,5],22), ("LIS","MPM","A330-900",[4],21),
 ("LIS","GRU","A330-900",[0,2,4,6],22), ("LIS","GIG","A330-900",[1,5],23),
 ("LIS","JFK","A330-900",[0,1,3,5],11), ("LIS","MIA","A330-900",[2,6],12),
 ("LIS","YYZ","A330-900",[3,6],13), ("LIS","CUN","A330-900",[4],12),
 ("LIS","DXB","A330-900",[5],20),
 ("OPO","FNC","E195-E2",[1,3,5],9), ("OPO","CDG","A320neo",[0,3,5],8),
 ("OPO","LUX","A320neo",[2,6],10), ("FAO","LHR","A320neo",[0,2,4,6],12),
 ("FAO","DUB","A320neo",[1,5],13),
]
planes_by_type = {}
for pi, f in enumerate(frota, start=1):
    if f[6] == "ativo":
        planes_by_type.setdefault(f[3], []).append(pi)
busy = {pi: datetime(2000,1,1) for pi in seats_by_plane}

def duration(km):
    return timedelta(minutes=int(km / 820 * 60 + 35))

def price_eco(km):
    return round(29 + km * 0.065 + random.uniform(-8, 18), 0) + 0.99

START, END = date(2026, 9, 1), date(2027, 3, 31)
voos, tarifas = [], []
voo_info = {}   # id -> dict
vid = 0
d = START
route_no = {}
for n, r in enumerate(ROUTES):
    route_no[(r[0], r[1])] = 100 + n*2*10
while d <= END:
    for (o, de, tp, days, hr) in ROUTES:
        if d.weekday() not in days: continue
        km = dist(o, de)
        for leg, (a, b) in enumerate([(o, de), (de, o)]):
            if leg == 0:
                dep = datetime(d.year, d.month, d.day, hr, random.choice([0, 15, 30, 45]))
            else:
                dep = arr + timedelta(minutes=random.choice([60, 75, 90]))
            arr = dep + duration(km)
            cands = sorted(planes_by_type[tp], key=lambda p: busy[p])
            plane = next((p for p in cands if busy[p] <= dep), cands[0])
            busy[plane] = arr + timedelta(minutes=45)
            vid += 1
            num = f"AN{route_no[(o,de)] + leg}"
            now = datetime(2026, 12, 4, 1, 0)
            estado = "aterrado" if arr < now else "agendado"
            if random.random() < 0.01 and dep > now: estado = "atrasado"
            porta = random.choice("ABC") + str(random.randint(1, 48)) if dep > now - timedelta(days=1) else None
            voos.append((vid, num, aid[a], aid[b], plane, dep, arr, km, porta, estado))
            eco = price_eco(km)
            pc = {1: eco, 2: round(eco * 2.6) + 0.99, 3: round(eco * 5.2) + 0.99}
            for c in plane_classes[plane]:
                tarifas.append((vid, c, pc[c]))
            voo_info[vid] = dict(num=num, o=a, d=b, plane=plane, dep=dep, arr=arr, km=km, price=pc, estado=estado)
    d += timedelta(days=1)

# Voo especial de demonstração da loja de bordo (o admin muda o estado para 'em_voo').
vid += 1
demo_dep = datetime(2026, 12, 10, 14, 0); demo_arr = demo_dep + duration(dist("LIS", "FNC"))
voos.append((vid, "AN999", aid["LIS"], aid["FNC"], 1, demo_dep, demo_arr, dist("LIS","FNC"), "B12", "agendado"))
for c in plane_classes[1]:
    tarifas.append((vid, c, {1: 89.99, 2: 249.99}[c]))
voo_info[vid] = dict(num="AN999", o="LIS", d="FNC", plane=1, dep=demo_dep, arr=demo_arr,
                     km=dist("LIS","FNC"), price={1: 89.99, 2: 249.99}, estado="agendado")
DEMO_VOO = vid

insert("voos", ["id","numero_voo","origem_id","destino_id","aviao_id","partida","chegada",
                "distancia_km","porta","estado"], voos, 400)
insert("tarifas_voo", ["voo_id","classe_id","preco"], tarifas, 600)

# ---------------------------------------------------------------- reservas/bilhetes
ALPH = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789"
used_codes = set()
def rcode():
    while True:
        c = "".join(random.choice(ALPH) for _ in range(6))
        if c not in used_codes:
            used_codes.add(c); return c
taken = {}  # voo -> set(lugar_id)
def pick_seat(v, cls):
    free = [s for s in seats_by_plane[voo_info[v]["plane"]] if s[1] == cls and s[0] not in taken.setdefault(v, set())]
    if not free: return None
    s = random.choice(free); taken[v].add(s[0]); return s

reservas, bilhetes, pagamentos, movs = [], [], [], []
rid = bid = payid = movid = 0
user_points = {u[0]: [0, 0] for u in users}  # saldo, acumulados

def find_voo(o, de, around):
    best = None
    for v, inf in voo_info.items():
        if inf["o"] == o and inf["d"] == de and v != DEMO_VOO:
            diff = abs((inf["dep"] - around).total_seconds())
            if best is None or diff < best[0]: best = (diff, v)
    return best[1]

NOMES = ["Ana","Pedro","Inês","Tiago","Beatriz","Miguel","Sofia","Diogo","Carolina","André",
         "Mariana","Ricardo","Catarina","Bruno","Joana","Hugo","Rita","Nuno","Marta","Filipe",
         "Emma","Lucas","Chloé","Oliver","Laura","Marco","Fatima","Youssef","Camila","Kevin"]
APELIDOS = ["Santos","Ferreira","Pereira","Oliveira","Costa","Rodrigues","Martins","Jesus","Sousa",
            "Fernandes","Gonçalves","Gomes","Lopes","Marques","Alves","Almeida","Ribeiro","Pinto",
            "Carvalho","Teixeira","Moreira","Correia","Mendes","Nunes","Soares","Vieira","Monteiro"]

def add_reserva(user, contacto, passageiros, voo, cls, criado, estado="confirmada", canal="web"):
    """passageiros: lista de (nome, apelido, titular)"""
    global rid, bid, payid, movid
    rid += 1
    code = rcode()
    inf = voo_info[voo]
    preco = inf["price"].get(cls, inf["price"][1])
    nivel = next(u for u in users if u[0] == user)[10] if user else 1
    desc_pct = {1: 0, 2: 5, 3: 10}[nivel] if user else 0
    subtotal = round(preco * len(passageiros), 2)
    desc = round(subtotal * desc_pct / 100, 2)
    total = round(subtotal - desc, 2)
    pts = 0
    if user:
        pts = int(total * {1:1.0,2:1.5,3:2.0}[cls] * {1:1.0,2:1.25,3:1.5}[nivel])
    reservas.append((rid, code, user, contacto[0], contacto[1], contacto[2], subtotal, desc, 0, total,
                     pts, estado, canal, criado))
    for (n, a, tit) in passageiros:
        bid += 1
        seat = pick_seat(voo, cls)
        st = "embarcado" if inf["arr"] < datetime(2026,12,4) else "emitido"
        bilhetes.append((bid, rid, voo, cls, seat[0] if seat else None, 1 if tit else 0, n, a,
                         None, "adulto", None, None, preco, secrets.token_hex(16), st,
                         inf["dep"] - timedelta(hours=20) if st == "embarcado" else None, criado))
    payid += 1
    pagamentos.append((payid, rid, random.choice(["cartao_simulado","mbway_simulado"]), total,
                       f"PAG-{payid:06d}", "aprovado", criado))
    if user and pts:
        movid += 1
        movs.append((movid, user, "ganho", pts, f"Reserva {code} · {inf['num']} {inf['o']}→{inf['d']}", rid, None, criado))
        user_points[user][0] += pts; user_points[user][1] += pts
    return rid, code

# --- Cliente demo João (Prata): histórico para o mapa
hist_joao = [("LIS","RAK",datetime(2025,4,12),1), ("RAK","LIS",datetime(2025,4,19),1),
             ("LIS","CDG",datetime(2025,7,3),1), ("CDG","LIS",datetime(2025,7,9),1),
             ("LIS","JFK",datetime(2025,10,2),2), ("JFK","LIS",datetime(2025,10,12),1),
             ("LIS","FNC",datetime(2026,9,18),1), ("FNC","LIS",datetime(2026,9,22),1),
             ("LIS","GRU",datetime(2026,10,20),2), ("GRU","LIS",datetime(2026,11,3),2)]
for (o, de, when, cls) in hist_joao:
    if when < datetime(2026, 9, 1):   # voos antigos fora do calendário gerado -> cria-os
        vid += 1
        km = dist(o, de); dep = when.replace(hour=10); arr = dep + duration(km)
        tp = "A330-900" if km > 4500 else "A320neo"
        plane = planes_by_type[tp][0]
        eco = price_eco(km); pc = {1: eco, 2: round(eco*2.6)+0.99, 3: round(eco*5.2)+0.99}
        num = f"AN{route_no.get((o,de), route_no.get((de,o), 900)) + (0 if (o,de) in route_no else 1)}"
        voos_extra = (vid, num, aid[o], aid[de], plane, dep, arr, km, None, "aterrado")
        insert("voos", ["id","numero_voo","origem_id","destino_id","aviao_id","partida","chegada",
                        "distancia_km","porta","estado"], [voos_extra])
        insert("tarifas_voo", ["voo_id","classe_id","preco"], [(vid, c, pc[c]) for c in plane_classes[plane]])
        voo_info[vid] = dict(num=num, o=o, d=de, plane=plane, dep=dep, arr=arr, km=km, price=pc, estado="aterrado")
        v = vid
    else:
        v = find_voo(o, de, when)
    add_reserva(2, ("João Demo","joao@exemplo.pt","912345678"), [("João","Demo",True)], v, cls,
                when - timedelta(days=30))

# Próximas viagens do João: o voo de demonstração da loja de bordo + uma viagem futura
_, DEMO_CODE = add_reserva(2, ("João Demo","joao@exemplo.pt","912345678"), [("João","Demo",True)],
                           DEMO_VOO, 1, datetime(2026,11,28,18,30), canal="mobile")
add_reserva(2, ("João Demo","joao@exemplo.pt","912345678"),
            [("João","Demo",True), ("Marta","Demo",False)], find_voo("LIS","FCO",datetime(2027,2,14)), 1,
            datetime(2026,12,1,21,0))

# --- Maria (Bronze)
for (o, de, when) in [("OPO","CDG",datetime(2026,9,10)), ("CDG","OPO",datetime(2026,9,17)),
                      ("LIS","MAD",datetime(2026,11,6))]:
    add_reserva(3, ("Maria Silva","maria@exemplo.pt","913111222"), [("Maria","Silva",True)],
                find_voo(o, de, when), 1, when - timedelta(days=21))
# --- Rui (Ouro)
for (o, de, when, cls) in [("LIS","LAD",datetime(2026,9,9),3), ("LAD","LIS",datetime(2026,9,23),3),
                           ("LIS","DXB",datetime(2026,10,16),3), ("DXB","LIS",datetime(2026,10,24),3),
                           ("LIS","MIA",datetime(2026,11,11),2), ("MIA","LIS",datetime(2026,11,18),2),
                           ("LIS","LHR",datetime(2026,12,15),2)]:
    add_reserva(4, ("Rui Ouro","rui@exemplo.pt","914555666"), [("Rui","Ouro",True)],
                find_voo(o, de, when), cls, when - timedelta(days=25))

# --- Reservas de clientes sem conta, para encher voos (painel do admin)
for v, inf in sorted(voo_info.items()):
    if v == DEMO_VOO: continue
    if not (datetime(2026,12,1) <= inf["dep"] <= datetime(2026,12,14)): continue
    total_seats = len(seats_by_plane[inf["plane"]])
    target = int(total_seats * random.uniform(0.10, 0.45))
    sold = 0
    while sold < target:
        grp = random.choice([1,1,1,2,2,3,4])
        cls = 1 if random.random() < 0.88 else max(plane_classes[inf["plane"]])
        ap = random.choice(APELIDOS); nm = random.choice(NOMES)
        pax = [(random.choice(NOMES), ap, False) for _ in range(grp)]
        pax[0] = (nm, ap, False)
        email = f"{nm.lower()}.{ap.lower()}{random.randint(1,999)}@exemplo.com".encode("ascii","ignore").decode()
        email = email.replace("ç","c").replace("ê","e")
        add_reserva(None, (f"{nm} {ap}", email, None), pax, v, cls,
                    inf["dep"] - timedelta(days=random.randint(2, 60)))
        sold += grp

insert("reservas", ["id","codigo","utilizador_id","nome_contacto","email_contacto","telefone_contacto",
                    "subtotal","desconto_nivel","desconto_recompensa","total","pontos_ganhos","estado",
                    "canal","criado_em"], reservas, 400)
insert("bilhetes", ["id","reserva_id","voo_id","classe_id","lugar_id","titular","nome","apelido",
                    "data_nascimento","tipo_passageiro","documento_tipo","documento_numero","preco",
                    "codigo_embarque","estado","checkin_em","criado_em"], bilhetes, 400)
insert("pagamentos", ["id","reserva_id","metodo","valor","referencia","estado","criado_em"], pagamentos, 500)

# ---------------------------------------------------------------- recompensas
recompensas = [
 (1,"Vale de 10 € em bilhetes","Desconto de 10 € na próxima reserva.","desconto_valor",10,1000,None,None),
 (2,"Vale de 25 € em bilhetes","Desconto de 25 € na próxima reserva.","desconto_valor",25,2300,None,None),
 (3,"10% de desconto num voo","Desconto de 10% numa reserva à escolha.","desconto_percent",10,3500,2,None),
 (4,"Upgrade para Executiva","Upgrade de Económica para Executiva num voo europeu.","upgrade",None,8000,2,None),
 (5,"Voo nacional grátis","Um voo de ida dentro de Portugal (Continente, Madeira ou Açores).","voo",None,12000,None,None),
 (6,"Kit de viagem Alentejano no Ar","Almofada de pescoço, máscara e meias da companhia.","brinde",None,1500,None,200),
 (7,"Cabaz de produtos alentejanos","Queijo de Serpa, azeite e vinho do Alentejo.","brinde",None,4000,2,50),
 (8,"Acesso à sala VIP","Uma entrada na sala VIP de Lisboa.","brinde",None,5000,3,None),
]
insert("recompensas", ["id","nome","descricao","tipo","valor","custo_pontos","nivel_minimo_id","stock"], recompensas)

# João troca o kit de viagem
movid += 1
out.append("INSERT INTO resgates (id, utilizador_id, recompensa_id, pontos_gastos, codigo, estado, expira_em, criado_em) VALUES\n"
           "  (1, 2, 6, 1500, 'KIT7Q2ZPAN', 'usado', NULL, '2026-11-05 19:12:00');\n")
movs.append((movid, 2, "resgate", -1500, "Troca: Kit de viagem Alentejano no Ar", None, 1, datetime(2026,11,5,19,12)))
user_points[2][0] -= 1500
# Bónus de boas-vindas
for u in (2, 3, 4):
    movid += 1
    bonus = {2: 2500, 3: 500, 4: 9000}[u]
    movs.append((movid, u, "bonus", bonus, "Bónus de adesão ao programa de pontos", None, None, datetime(2025,1,10)))
    user_points[u][0] += bonus; user_points[u][1] += bonus

# Garante que o nível corresponde aos pontos acumulados
def nivel_por_pontos(p): return 3 if p >= 15000 else 2 if p >= 5000 else 1
for u in (2, 3, 4):
    acc = user_points[u][1]
    need = {2: 5000, 3: 0, 4: 15000}[u]
    if acc < need:
        movid += 1
        movs.append((movid, u, "ajuste", need - acc + 350, "Pontos transferidos de outro programa", None, None, datetime(2025,2,1)))
        user_points[u][0] += need - acc + 350; user_points[u][1] += need - acc + 350

users_rows = []
for u in users:
    saldo, acc = user_points[u[0]]
    users_rows.append(u[:10] + (nivel_por_pontos(acc) if u[1] == "cliente" else 1, saldo, acc))
# utilizadores tem de ser inserido antes das reservas -> prepend
users_sql = []
cols = ["id","role","nome","apelido","email","password_hash","telefone","data_nascimento","nif","pais_id",
        "nivel_id","pontos_saldo","pontos_acumulados"]
users_sql.append("INSERT INTO utilizadores (" + ", ".join(cols) + ") VALUES\n" + ",\n".join(
    "  (" + ", ".join(q(x) for x in (r[:9] + (pid[r[9]] if r[9] else None,) + r[10:])) + ")" for r in users_rows) + ";\n")

movs.sort(key=lambda m: m[7])
insert("pontos_movimentos", ["id","utilizador_id","tipo","pontos","descricao","reserva_id","resgate_id","criado_em"], movs)

# ---------------------------------------------------------------- loja de bordo
produtos = [
 ("Sandes de presunto do Alentejo","Pão alentejano com presunto de porco preto.","refeicoes",7.50,None,0),
 ("Bifana no pão","Clássico português, servida quente.","refeicoes",6.50,None,0),
 ("Açorda alentejana (vegetariana)","Com coentros, alho e ovo escalfado.","refeicoes",9.00,None,0),
 ("Salada de grão com bacalhau","Grão-de-bico, bacalhau, cebola roxa e salsa.","refeicoes",8.50,None,0),
 ("Pastel de nata","Acabado de aquecer.","snacks",2.20,None,0),
 ("Queijadas de Évora (2 un.)","Doce conventual de Évora.","snacks",3.50,None,0),
 ("Amêndoas torradas","Saco de 50 g.","snacks",3.00,None,0),
 ("Batatas fritas","Saco de 45 g.","snacks",2.50,None,0),
 ("Água mineral 50 cl","","bebidas",1.80,None,0),
 ("Sumo de laranja natural","","bebidas",3.50,None,0),
 ("Refrigerante","Lata de 33 cl.","bebidas",2.80,None,0),
 ("Café expresso","","bebidas",1.50,None,0),
 ("Chá de poejo","Infusão tradicional alentejana.","bebidas",2.00,None,0),
 ("Vinho tinto do Alentejo","Garrafa de 18,7 cl.","bebidas_alcoolicas",6.00,None,1),
 ("Cerveja","Garrafa de 33 cl.","bebidas_alcoolicas",4.00,None,1),
 ("Espumante da Bairrada","Garrafa de 20 cl.","bebidas_alcoolicas",9.50,2,1),
 ("Tábua de queijos e enchidos premium","Queijo de Serpa, paio e painho de porco preto.","refeicoes",16.00,3,0),
 ("Azeite DOP Alentejo 250 ml","Ideal para levar de lembrança.","duty_free",12.00,None,0),
 ("Perfume Alentejo Noir 50 ml","Edição exclusiva da companhia.","duty_free",45.00,None,0),
 ("Miniatura do avião Évora","Escala 1:200.","duty_free",24.00,None,0),
 ("Almofada de pescoço","","conforto",14.00,None,0),
 ("Auscultadores com fio","","conforto",8.00,None,0),
 ("Manta de lã de Reguengos","Lã tradicional de Reguengos de Monsaraz.","conforto",35.00,3,0),
]
insert("produtos_bordo", ["id","nome","descricao","categoria","preco","nivel_minimo_id","maiores_18"],
       [(i+1,)+p[:5]+(p[5],) for i,p in enumerate(produtos)])

# Cartões NFC de demonstração. Substituir os UID pelos dos teus cartões
# (a app mostra o UID quando lê um cartão desconhecido; o admin regista-o).
insert("cartoes_nfc", ["id","uid","descricao","saldo","utilizador_id"], [
 (1,"04A1B2C3D4E580","Cartão demo 1 (com saldo)",150.00,2),
 (2,"04A1B2C3D4E581","Cartão demo 2 (com saldo)",80.00,None),
 (3,"04A1B2C3D4E582","Cartão demo 3 (sem saldo)",0.00,None),
])

# Uma encomenda de bordo antiga do João (para o histórico)
gru = find_voo("LIS","GRU",datetime(2026,10,20))
b_gru = next(b for b in bilhetes if b[2] == gru and b[6] == "João")
seat_txt = next(s[2] for s in seats_by_plane[voo_info[gru]["plane"]] if s[0] == b_gru[4])
insert("encomendas_bordo", ["id","bilhete_id","voo_id","utilizador_id","subtotal","desconto","total",
                            "metodo_pagamento","cartao_nfc_id","estado","lugar_texto","criado_em","pago_em"], [
 (1, b_gru[0], gru, 2, 13.50, 0.68, 12.82, "nfc", 1, "entregue", seat_txt,
  voo_info[gru]["dep"] + timedelta(hours=3), voo_info[gru]["dep"] + timedelta(hours=3, minutes=1))])
insert("encomenda_bordo_itens", ["encomenda_id","produto_id","quantidade","preco_unitario"],
       [(1, 1, 1, 7.50), (1, 14, 1, 6.00)])

# ---------------------------------------------------------------- escrever
header = f"""-- =====================================================================
--  ALENTEJANO NO AR — Dados iniciais e de demonstração
--  Gerado automaticamente. Executar DEPOIS de 01_schema.sql.
--
--  Contas de teste (MUDAR as palavras-passe antes de publicar):
--    Admin   : admin@alentejanonoar.pt  /  (palavra-passe entregue à parte, não está no repositório)
--    Cliente : joao@exemplo.pt          /  Cliente@2026   (nível Prata, tem histórico para o mapa)
--    Cliente : maria@exemplo.pt         /  Cliente@2026   (nível Bronze)
--    Cliente : rui@exemplo.pt           /  Cliente@2026   (nível Ouro)
--
--  Voo de demonstração da loja de bordo: AN999 Lisboa -> Funchal (id {DEMO_VOO}),
--  reserva do João com código {DEMO_CODE}. No admin, mudar o estado para 'em_voo'.
--
--  Voos de 01/09/2026 a 31/03/2027 · {len(voos)} voos · {len(reservas)} reservas · {len(bilhetes)} bilhetes
-- =====================================================================

USE alentejano_no_ar;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;

"""
with open(OUT, "w", encoding="utf-8") as fh:
    fh.write(header)
    # ordem: países/aeroportos/classes/níveis/aviões/lugares primeiro, depois utilizadores, resto
    idx_users = next(i for i, s in enumerate(out) if s.startswith("INSERT INTO voos"))
    for s in out[:idx_users]: fh.write(s + "\n")
    for s in users_sql: fh.write(s + "\n")
    for s in out[idx_users:]: fh.write(s + "\n")
    fh.write("COMMIT;\nSET FOREIGN_KEY_CHECKS = 1;\n")
print("voos", len(voos), "reservas", len(reservas), "bilhetes", len(bilhetes), "demo", DEMO_VOO, DEMO_CODE)
print("pontos", user_points)
