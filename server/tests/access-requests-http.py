"""Run against a disposable SUNOBOOM server with two fresh regular/admin test accounts."""
import http.cookiejar
import os
import re
from urllib.error import HTTPError
from urllib.parse import urlencode
from urllib.request import HTTPCookieProcessor, ProxyHandler, build_opener

origin = os.environ["SUNOBOOM_TEST_URL"].rstrip("/")
applicant = "candidate-access-test@example.invalid"
other_applicant = "other-access-test@example.invalid"


def client():
    return build_opener(ProxyHandler({}), HTTPCookieProcessor(http.cookiejar.CookieJar()))


def call(browser, path, values=None):
    try:
        result = browser.open(origin + path, urlencode(values).encode() if values is not None else None, timeout=10)
    except HTTPError as error:
        result = error
    with result:
        return result.code, result.geturl(), result.read().decode(errors="replace")


def token(html):
    return re.search(r'name="_token" value="([^"]+)"', html).group(1)


def login(browser, email, password):
    csrf = token(call(browser, "/login")[2])
    return call(browser, "/login", {"_token": csrf, "email": email, "password": password})


guest = client()
assert "Запросить доступ" in call(guest, "/login")[2]
assert call(guest, "/admin/access-requests")[1].endswith("/login")
assert call(guest, "/register")[0] == 404
assert call(guest, "/access-request", {"email": applicant})[0] in (403, 419)
form = call(guest, "/access-request")[2]
assert "Отправить заявку" in form and 'name="password"' not in form
csrf = token(form)
assert "Проверь адрес электронной почты." in call(guest, "/access-request", {
    "_token": csrf, "email": "badaddress",
})[2]
assert "Заявка отправлена" in call(guest, "/access-request", {
    "_token": csrf, "email": applicant, "name": "Кандидат", "message": "<b>Тестовая заявка</b>",
})[2]
assert "Заявка отправлена" in call(guest, "/access-request", {
    "_token": csrf, "email": applicant.upper(), "message": "Повторное обращение",
})[2]
assert "Заявка отправлена" in call(guest, "/access-request", {
    "_token": csrf, "email": other_applicant, "name": "Второй кандидат",
})[2]
assert "Не удалось войти" in login(guest, applicant, "only-for-local-test")[2]

member = client()
assert "/SUNOBOOM" in login(member, os.environ["SUNOBOOM_TEST_EMAIL"], os.environ["SUNOBOOM_TEST_PASSWORD"])[1]
assert call(member, "/admin/access-requests")[0] == 403
assert call(member, "/admin/access-requests/1/review", {
    "_token": token(call(member, "/SUNOBOOM/")[2]), "decision": "approved",
})[0] == 403

admin = client()
assert "/SUNOBOOM" in login(admin, os.environ["SUNOBOOM_ADMIN_EMAIL"], os.environ["SUNOBOOM_ADMIN_PASSWORD"])[1]
code, _, inbox = call(admin, "/admin/access-requests")
assert code == 200 and inbox.count(applicant) == 1
assert "&lt;b&gt;Тестовая заявка&lt;/b&gt;" in inbox and "Повторное обращение" not in inbox
assert 'value="approved">Одобрить' in inbox and 'value="rejected">Отклонить' in inbox
entries = {}
for html in re.findall(r'<article class="entry">(.*?)</article>', inbox, flags=re.S):
    address = re.search(r'<p>([^<]+@[^<]+)</p>', html).group(1)
    entries[address] = re.search(r'action="(/admin/access-requests/\d+/review)"', html).group(1)
assert call(admin, entries[applicant], {"decision": "rejected"})[0] in (403, 419)
code, _, new = call(admin, entries[applicant], {"_token": token(inbox), "decision": "rejected"})
assert code == 200 and applicant not in new and "Заявка отклонена. Аккаунт не создан." in new
code, _, new = call(admin, entries[other_applicant], {"_token": token(new), "decision": "approved"})
assert code == 200 and other_applicant not in new and "Заявка одобрена." in new
code, _, history = call(admin, "/admin/access-requests?status=reviewed")
assert code == 200 and history.count(applicant) == 1 and history.count(other_applicant) == 1
assert "Отклонена" in history and "Одобрена" in history
csrf_admin = token(inbox)
assert "уже принято решение" in call(admin, entries[applicant], {"_token": csrf_admin, "decision": "approved"})[2]
assert "Не удалось войти" in login(guest, other_applicant, "only-for-local-test")[2]

# The 7th valid-CSRF submit from this IP in ten minutes is rejected.
for _ in range(2):
    code, _, _ = call(guest, "/access-request", {"_token": csrf, "email": applicant})
    assert code == 200
assert call(guest, "/access-request", {"_token": csrf, "email": applicant})[0] == 429
print("OK: submission, validation, deduplication, CSRF, throttling, admin-only approval and rejection, no automatic account")
