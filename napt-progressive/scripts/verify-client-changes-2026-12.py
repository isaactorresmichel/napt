#!/usr/bin/env python3
"""Verificación HTTP de los cambios aprobados en docs/21-plan-cambios-cliente.html (F-01..F-13).

Uso:
  python3 verify-client-changes-2026-12.py [BASE_URL] [--netrc RUTA]

- BASE_URL por defecto: http://napt-progressive.localhost:8100
- --netrc: archivo netrc (p. ej. preview protegido); nunca imprime credenciales.
- Solo lectura: no modifica BD, archivos ni contenedores.
"""
import argparse
import base64
import http.cookiejar
import netrc
import re
import sys
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

parser = argparse.ArgumentParser()
parser.add_argument("base", nargs="?", default="http://napt-progressive.localhost:8100")
parser.add_argument("--netrc", default="")
args = parser.parse_args()

BASE = args.base.rstrip("/")
AUTH_HEADER = None
if args.netrc:
    host = urllib.parse.urlparse(BASE).hostname
    try:
        auth = netrc.netrc(args.netrc).authenticators(host)
    except Exception as exc:
        sys.exit(f"No se pudo leer netrc para {host}: {exc}")
    if not auth:
        sys.exit(f"Sin credenciales en netrc para {host}")
    login, _, password = auth
    AUTH_HEADER = "Basic " + base64.b64encode(f"{login}:{password}".encode()).decode()

COOKIE_JAR = http.cookiejar.CookieJar()
OPENER = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(COOKIE_JAR))


def req(url):
    headers = {"User-Agent": "napt-verify-client-changes-2026-12"}
    if AUTH_HEADER:
        headers["Authorization"] = AUTH_HEADER
    request = urllib.request.Request(BASE + url, headers=headers)
    try:
        with OPENER.open(request, timeout=25) as response:
            return response.status, response.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as exc:
        return exc.code, exc.read().decode("utf-8", "replace")


def get(url):
    return req(url)[1]


def main_html(html):
    match = re.search(r"<main.*?</main>", html, re.S)
    return match.group(0) if match else html


checks = []


def chk(name, cond, detail=""):
    checks.append(bool(cond))
    print(("OK   " if cond else "FAIL ") + name + (f" :: {detail}" if detail else ""))
    return bool(cond)


# Home EN/ES
home_en = main_html(get("/"))
home_es = main_html(get("/es/inicio/"))
chk("Home EN Swimming one on one coaching", "Swimming one on one coaching" in home_en)
chk("Home EN Online educational courses", "Online educational courses" in home_en)
chk(
    "Home EN P-006 corregido (and/you)",
    "an help you" not in home_en
    and "yo have" not in home_en
    and "and help you to reach whatever goal you have in mind." in home_en,
)
chk("Home ES Cursos educativos (online)", "Cursos educativos (online)" in home_es)
chk(
    "Home ES P-148 D-14",
    "Nutrition and Personal Training</strong> por <strong>Carla Rodríguez Dimitrescu</strong>. Se especializa en entrenamiento personalizado y eficaz, así como en una alimentación saludable"
    in home_es,
)
chk(
    "Home ES Cursos educativos sin enlace (D-15)",
    not re.search(r"<a[^>]*>[^<]*Cursos educativos \(online\)", home_es),
)
chk("Home EN/ES sin aviso USD", "napt-usd-notice" not in home_en and "napt-usd-notice" not in home_es)

# About EN/ES
about_en = main_html(get("/about-us/"))
about_es = main_html(get("/es/nosotros/"))
chk("About EN 15 años bio", "over 15 years of experience in the human nutrition field" in about_en)
chk(
    "About EN Brief Athletic Resume + logros",
    "Brief Athletic Resume" in about_en
    and "2nd-24h Canadian National championship-2026" in about_en
    and "6h &amp; 12h overall Mexican record holder." in about_en,
)
chk(
    "About EN UESCA + 15 años",
    "Certified running and swimming coach (UESCA)" in about_en
    and "Over 15 years of experience in Sports &amp; Clinical Nutrition" in about_en,
)
chk(
    "About ES Quién soy + D-14 femenino",
    "Quién soy?" in about_es
    and "nutrióloga deportiva certificada (EUA)" in about_es
    and "Licenciada en Nutrición (MEX)" in about_es
    and "soy una atleta competitiva" in about_es,
)
chk(
    "About ES Logros + Campeona",
    "Logros más destacados" in about_es
    and "Campeona nacional (México)-100Km pavimento-2018" in about_es
    and "Poseedora del récord nacional de 6h &amp; 12 h" in about_es,
)
chk(
    "About ES sin UESCA + certificación 15 años",
    "UESCA" not in about_es
    and "Entrenador certificado en atletismo y natación." in about_es
    and "Más de 15 años de experiencia en nutrición deportiva y clínica" in about_es,
)

# Categorías
cat_urls = [
    "/product-category/personal-training/",
    "/product-category/running/",
    "/product-category/nutrition-coaching/",
    "/product-category/multisport-coaching/",
    "/product-category/other-services/",
    "/es/product-category/entrenamiento-personal/",
    "/es/product-category/coaching-de-running/",
    "/es/product-category/consulta-de-nutricion/",
    "/es/product-category/coaching-de-multisport/",
    "/es/product-category/otros-servicios/",
]
cats = {url: main_html(get(url)) for url in cat_urls}

chk(
    "Running EN descripción final P-072/D-07",
    "If you are planning more than a race" not in cats["/product-category/running/"]
    and "my running coaching plan will help you to reach your goal." in cats["/product-category/running/"],
)
chk(
    "Running ES descripción final P-208",
    "Si estas planeando más de una carrera" not in cats["/es/product-category/coaching-de-running/"]
    and "mi plan de entrenamiento diseñado específicamente a tus necesidades y objetivos te ayudará a lograr tu meta."
    in cats["/es/product-category/coaching-de-running/"],
)
chk(
    "Personal ES descripción P-187",
    "quieras perder un poco de peso, tonificar, fortalecer o estés entrenando para tu siguiente carrera"
    in cats["/es/product-category/entrenamiento-personal/"],
)
chk(
    "Multisport EN descripción P-108 D-14",
    "We will plan and design a strategy based on your strengths and weaknesses."
    in cats["/product-category/multisport-coaching/"],
)
chk("Multisport ES descripción P-226", "¿Entrenas más de un deporte?" in cats["/es/product-category/coaching-de-multisport/"])

expect = {
    "/product-category/personal-training/": [
        "Monthly online strength training",
        "Swimming coaching: 1 session",
        "One on one swimming coaching (10 sessions)",
        "420.00",
        "350.00",
        "38.00",
        "50.00",
    ],
    "/product-category/running/": [
        "Monthly fee running coaching",
        "Monthly fee running coaching paired with nutrition",
        "Monthly fee running coaching paired with strength training",
        "Monthly fee running coaching complete bundle (running, strength &amp; nutrition)",
        "Running analysis (55 minutes)",
        "55.00",
        "90.00",
        "130.00",
        "60.00",
    ],
    "/product-category/nutrition-coaching/": [
        "Metabolic consultation",
        "Enquire for more information and price",
        "Basic nutrition coaching",
        "Sports nutrition coaching",
    ],
    "/es/product-category/entrenamiento-personal/": [
        "Entrenamiento mensual de fuerza",
        "Sesión personalizada de natación",
        "Sesión personalizada de natación-10 sesiones",
        "55.00",
        "450.00",
    ],
    "/es/product-category/coaching-de-running/": [
        "Programa mensual",
        "Programa mensual acompañado de nutrición",
        "Programa mensual paquete completo (entrenamiento, ejercicios fuerza específicos y nutrición)",
        "Análisis de técnica de carrera (55 minutos)",
        "55.00",
        "90.00",
        "130.00",
        "60.00",
    ],
    "/es/product-category/consulta-de-nutricion/": [
        "Consulta metabólica (optimización)",
        "Consulta exprés de nutrición",
        "50.00",
        "40.00",
    ],
    "/product-category/multisport-coaching/": [
        "Monthly fee multisport coaching",
        "Monthly fee multisport coaching paired with nutrition",
        "Monthly fee multisport coaching paired with strength training",
        "Monthly fee multisport coaching complete bundle",
        "60.00",
        "95.00",
        "135.00",
    ],
    "/es/product-category/coaching-de-multisport/": [
        "Programa mensual",
        "Programa mensual acompañado de nutrición",
        "Programa mensual paquete completo (carrera, ejercicios fuerza específicos y nutrición)",
        "60.00",
        "95.00",
        "135.00",
    ],
}
for url, items in expect.items():
    for item in items:
        chk(f"Categoría {url} contiene {item}", item in cats[url])

removed = [
    "Online training (6 weeks)",
    "Online 8-week program",
    "En línea (6 semanas)",
    "Programa en línea de 8 semanas",
    "In person (1 race program)",
    "Online (1 race program)",
    "En persona (plan para 1 carrera)",
    "En línea (plan para 1 carrera)",
]
chk(
    "0 rastros de servicios retirados en categorías",
    not any(r in html for html in cats.values() for r in removed),
)

# Aviso USD (D-04/D-09)
for url in [
    "/product-category/personal-training/",
    "/product-category/running/",
    "/product-category/nutrition-coaching/",
    "/product-category/multisport-coaching/",
]:
    chk(f"Aviso EN en {url}", "Prices are in USD" in cats[url] and "napt-usd-notice" in cats[url])
for url in [
    "/es/product-category/entrenamiento-personal/",
    "/es/product-category/coaching-de-running/",
    "/es/product-category/consulta-de-nutricion/",
    "/es/product-category/coaching-de-multisport/",
]:
    chk(f"Aviso ES en {url}", "Precios en USD" in cats[url] and "napt-usd-notice" in cats[url])
chk("Sin aviso EN en other-services", "napt-usd-notice" not in cats["/product-category/other-services/"])
chk("Sin aviso ES en otros-servicios", "napt-usd-notice" not in cats["/es/product-category/otros-servicios/"])
chk(
    "Sin aviso en Services EN/ES (solo categorías)",
    "napt-usd-notice" not in main_html(get("/services/"))
    and "napt-usd-notice" not in main_html(get("/es/servicios/")),
)

# Fichas de producto
priced_en = main_html(get("/product/personal-training-one-on-one-10-sessions/"))
priced_es = main_html(get("/es/product/una-persona/"))
met_en = main_html(get("/product/metabolic-consultation/"))
met_es = main_html(get("/es/product/consulta-metabolica-optimizacion/"))
unpriced_en = main_html(get("/product/simple-training-or-nutrition-consultation/"))
chk("Producto EN con precio: aviso USD", "Prices are in USD" in priced_en and "420.00" in priced_en)
chk("Producto ES con precio: aviso USD", "Precios en USD" in priced_es and "420.00" in priced_es)
chk(
    "Metabolic consultation EN: Enquire sin aviso USD",
    "Enquire for more information and price" in met_en and "napt-usd-notice" not in met_en,
)
chk("Metabólica ES: $50 con aviso USD", "50.00" in met_es and "Precios en USD" in met_es)
chk("Servicio sin precio (Other services) sin aviso USD", "napt-usd-notice" not in unpriced_en)

hits = main_html(get("/product/monthly-fee-running-coaching-paired-with-nutrition/"))
chk(
    "Running EN + nutrition incluye lista",
    "Includes:" in hits and "Sports nutrition coaching" in hits and "Running program tailored towards your goal race" in hits,
)
hits = main_html(get("/product/monthly-fee-running-coaching-paired-with-strength-training/"))
chk(
    "Running EN + strength incluye lista",
    "Specific strength routine exercises" in hits and "Sports nutrition coaching" not in hits,
)
hits = main_html(get("/product/monthly-fee-multisport-coaching-paired-with-strength-training/"))
chk("Multisport EN + strength sin renglón Includes (D-13)", "Specific strength routine exercises" in hits and "Includes:" not in hits)
hits = main_html(get("/product/running-analysis-55-minutes/"))
chk("Running analysis EN texto", "Includes: suggested exercises and drills. Coaching NOT included." in hits)
hits = main_html(get("/es/product/analisis-de-tecnica-de-carrera-55-minutos/"))
chk("Análisis ES texto", "Incluye ejercicios de fuerza y técnica. El entrenamiento NO está incluido." in hits)
hits = main_html(get("/es/product/consulta-metabolica-optimizacion/"))
chk(
    "Metabólica ES descripción y duración",
    "Chequeo a profundidad de análisis de laboratorio" in hits
    and "Duración: 60 min." in hits
    and "optimización metabólica" in hits,
)
hits = main_html(get("/es/product/consulta-expres-de-nutricion/"))
chk(
    "Exprés ES descripción",
    "45 minutos de consulta" in hits
    and "NO incluye plan de alimentación" in hits
    and "NO hay seguimiento" in hits,
)
hits = main_html(get("/product/monthly-fee-for-more-than-1-race-program-all-online/"))
chk("Running EN producto sin última parte", "If you are planning more than a race" not in hits)
hits = main_html(get("/es/product/programa-mensual-running/"))
chk("Running ES producto sin última parte", "Si estas planeando más de una carrera" not in hits)

for url in [
    "/product/running-inperson-1-race/",
    "/product/online-1-race/",
    "/product/personal-training-online-training-6-weeks/",
    "/product/online-training-8-weeks/",
    "/es/product/en-persona-1-carrera/",
    "/es/product/enlinea-1-carrera/",
    "/es/product/en-linea-6-semanas/",
    "/es/product/programa-enlinea-8-semanas/",
]:
    status, _ = req(url)
    chk(f"URL retirada 404 {url}", status == 404, status)

failed = checks.count(False)
print(f"\nRESULTADO: {len(checks) - failed}/{len(checks)} OK, {failed} fail")
sys.exit(1 if failed else 0)
