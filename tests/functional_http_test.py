#!/usr/bin/env python3
"""Real functional HTTP test for acake2php.

Fetches the homepage, follows every internal link it actually generates,
submits every form through its real action with its hidden/CSRF fields and
cookies, and checks the documented routes. Any 404 (or 403/5xx on a form
submission) fails. A status code on a hard-coded route is not proof.
"""
import http.cookiejar
import sys
import urllib.parse
import urllib.request
from html.parser import HTMLParser

BASE = (sys.argv[1] if len(sys.argv) > 1 else "http://localhost").rstrip("/")
DOCUMENTED = ["/", "/pages/display/home", "/health.php", "/info.php"]
MARKERS = ["Documentation acake2php", "Plan du site", "Routes réelles",
           "Changelog récent", "Gérer mes cookies", "e13"]


class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.links, self.forms = [], []
        self._form = None

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag in ("a", "link") and a.get("href"):
            self.links.append(a["href"])
        if tag in ("img", "script") and a.get("src"):
            self.links.append(a["src"])
        if tag == "form":
            self._form = {"action": a.get("action", ""),
                          "method": a.get("method", "get").lower(),
                          "fields": {}}
            self.forms.append(self._form)
        if tag == "input" and self._form is not None and a.get("name"):
            if a.get("type", "text").lower() in ("hidden", "text"):
                self._form["fields"][a["name"]] = a.get("value", "")

    def handle_endtag(self, tag):
        if tag == "form":
            self._form = None


def main():
    jar = http.cookiejar.CookieJar()
    opener = urllib.request.build_opener(
        urllib.request.HTTPCookieProcessor(jar))
    failures = []

    def fetch(url, data=None):
        req = urllib.request.Request(url, data=data)
        try:
            with opener.open(req, timeout=15) as resp:
                return resp.status, resp.geturl(), resp.read().decode(
                    "utf-8", "replace")
        except urllib.error.HTTPError as e:
            return e.code, e.geturl(), e.read().decode("utf-8", "replace")

    status, _, home = fetch(BASE + "/")
    if status != 200:
        failures.append(f"GET / -> {status}")
    # Exact root content type (charset included) and security headers.
    try:
        with opener.open(BASE + "/", timeout=15) as resp:
            ctype = resp.headers.get("Content-Type", "")
            csp = resp.headers.get("Content-Security-Policy", "")
    except urllib.error.HTTPError as e:
        ctype = e.headers.get("Content-Type", "")
        csp = e.headers.get("Content-Security-Policy", "")
    if ctype.replace(" ", "") != "text/html;charset=UTF-8":
        failures.append(f"root path content type (got {ctype!r})")
    if "default-src 'self'" not in csp:
        failures.append("security headers (missing: content-security-policy)")
    for marker in MARKERS:
        if marker not in home:
            failures.append(f"homepage missing marker: {marker}")
    if "cookieBanner" in home:
        failures.append("homepage still contains legacy cookieBanner")

    page = Page()
    page.feed(home)
    internal = sorted({urllib.parse.urljoin(BASE + "/", href)
                       for href in page.links
                       if href and not href.startswith(
                           ("#", "mailto:", "tel:", "javascript:"))})
    internal = [u for u in internal
                if urllib.parse.urlparse(u).netloc ==
                urllib.parse.urlparse(BASE).netloc]
    if not internal:
        failures.append("homepage generated no internal links")
    for url in internal:
        code, final, _ = fetch(url)
        print(f"link {url} -> {code} ({final})")
        if code >= 400:
            failures.append(f"internal link {url} -> {code}")

    for form in page.forms:
        action = urllib.parse.urljoin(BASE + "/", form["action"] or "/")
        data = urllib.parse.urlencode(form["fields"]).encode() \
            if form["method"] == "post" else None
        code, final, _ = fetch(action, data=data)
        print(f"form {form['method'].upper()} {action} -> {code} ({final})")
        if code in (403, 404) or code >= 500:
            failures.append(f"form {action} -> {code}")

    for route in DOCUMENTED:
        code, final, _ = fetch(BASE + route)
        print(f"route {route} -> {code} ({final})")
        if code >= 400:
            failures.append(f"documented route {route} -> {code}")

    # Legacy CakePHP 2 web test runner must stay gone (#56).
    code, _, body = fetch(BASE + "/test.php")
    print(f"route /test.php -> {code}")
    if code != 410 or "vendor/bin/phpunit -c app/phpunit.xml.dist" not in body:
        failures.append(f"/test.php -> {code}, expected 410 vendor/bin/phpunit -c app/phpunit.xml.dist")

    # Administrator login (#65): real form action, CSRF fields and
    # server-side captcha image; a wrong captcha must be refused.
    # The success path is covered by AdminControllerTest with a
    # test-only hash, because a black-box test cannot read the captcha.
    code, _, admin = fetch(BASE + "/admin/index.php")
    print(f"route /admin/index.php -> {code}")
    if code != 200:
        failures.append(f"/admin/index.php -> {code}, expected 200")
    for marker in ('name="_csrfToken"', 'name="motdepasse"',
                   'name="captcha"', '/admin/captcha'):
        if marker not in admin:
            failures.append(f"admin login missing marker: {marker}")
    admin_page = Page()
    admin_page.feed(admin)
    # Follow the generated admin links/assets too (captcha image, CSS, JS).
    for href in admin_page.links:
        url = urllib.parse.urljoin(BASE + "/admin/index.php", href)
        if urllib.parse.urlparse(url).netloc != urllib.parse.urlparse(BASE).netloc:
            continue
        code, final, _ = fetch(url)
        print(f"admin link {url} -> {code} ({final})")
        if code >= 400:
            failures.append(f"admin internal link {url} -> {code}")
    if not admin_page.forms:
        failures.append("admin login generated no form")
    else:
        form = admin_page.forms[0]
        action = urllib.parse.urljoin(BASE + "/admin/index.php",
                                       form["action"] or "/admin/index.php")
        if urllib.parse.urlparse(action).path != "/admin/index.php":
            failures.append(
                f"admin form action {action} is not canonical "
                "/admin/index.php")
        fields = dict(form["fields"])
        fields.update({"id": "staff", "motdepasse": "wrong-password",
                       "captcha": "ZZZZZZ"})
        code, final, body = fetch(
            action, data=urllib.parse.urlencode(fields).encode())
        print(f"admin form POST {action} -> {code} ({final})")
        if code != 401 or "Vous êtes authentifié" in body:
            failures.append(
                f"admin wrong-captcha login -> {code}, expected 401 refusal")

    # The one public e13 stylesheet must answer, while e13
    # config/include files must never be web-readable.
    code, _, _ = fetch(BASE + "/e13/etc/styleSheet.css")
    print(f"public e13 stylesheet -> {code}")
    if code != 200:
        failures.append(
            f"public e13 stylesheet -> {code}, expected 200")
    for route in ("/e13/etc/constantes.properties",
                  "/e13/etc/sitemap.properties",
                  "/e13/etc/getHashPassword.php",
                  "/e13/include/AdminPage.php"):
        code, _, _ = fetch(BASE + route)
        print(f"sensitive route {route} -> {code}")
        if code != 403:
            failures.append(f"sensitive route {route} -> {code}, expected 403")

    if failures:
        print("FUNCTIONAL TEST FAILURES:")
        for failure in failures:
            print(" -", failure)
        return 1
    print("Functional HTTP test passed: homepage content, generated "
          "internal links, real form actions/CSRF, documented routes.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
