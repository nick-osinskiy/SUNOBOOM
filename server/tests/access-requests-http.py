"""Run against a disposable SUNOBOOM server with two fresh regular/admin test accounts."""
import http.cookiejar
import json
import os
import re
from urllib.error import HTTPError
from urllib.parse import urlencode, urlsplit
from urllib.request import HTTPCookieProcessor, ProxyHandler, Request, build_opener

origin = os.environ["SUNOBOOM_TEST_URL"].rstrip("/")
applicant = "candidate-access-test@example.invalid"
other_applicant = "other-access-test@example.invalid"
application_password = "demo-Applicant-924!"
other_password = "demo-Other-938!"


def client():
    return build_opener(ProxyHandler({}), HTTPCookieProcessor(http.cookiejar.CookieJar()))


def call(browser, path, values=None, headers=None):
    try:
        result = browser.open(Request(origin + path, urlencode(values).encode() if values is not None else None, headers or {}), timeout=10)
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
assert call(guest, "/admin/access-requests?status=reviewed", headers={"X-Sunoboom-Workspace": "admin"})[1].endswith("/login")
assert call(guest, "/admin")[1].endswith("/login")
assert call(guest, "/register")[0] == 404
assert call(guest, "/access-request", {"email": applicant})[0] in (403, 419)
form = call(guest, "/access-request")[2]
assert "Отправить заявку" in form and 'name="password" type="password"' in form and 'name="name"' not in form
csrf = token(form)
assert "Проверь адрес электронной почты." in call(guest, "/access-request", {
    "_token": csrf, "email": "badaddress",
})[2]
assert "Заявка отправлена" in call(guest, "/access-request", {
    "_token": csrf, "email": applicant, "password": application_password, "message": "<b>Тестовая заявка</b>",
})[2]
assert "Заявка отправлена" in call(guest, "/access-request", {
    "_token": csrf, "email": applicant.upper(), "password": "duplicate-Does-Not-Replace7", "message": "Повторное обращение",
})[2]
assert "Заявка отправлена" in call(guest, "/access-request", {
    "_token": csrf, "email": other_applicant, "password": other_password,
})[2]
assert "Не удалось войти" in login(guest, applicant, application_password)[2]

member = client()
assert "/SUNOBOOM" in login(member, os.environ["SUNOBOOM_TEST_EMAIL"], os.environ["SUNOBOOM_TEST_PASSWORD"])[1]
assert call(member, "/admin/access-requests")[0] == 403
assert call(member, "/admin")[0] == 403
approved_url = "/admin/access-requests?section=approved-users"
audit_url = "/admin/access-requests?section=history"
assert call(guest, audit_url)[1].endswith("/login")
assert call(member, audit_url)[0] == 403
assert call(guest, approved_url)[1].endswith("/login")
assert call(member, approved_url)[0] == 403
assert call(member, "/admin/main-menu.js")[0] == 403
assert call(member, "/admin/workspace.css")[0] == 403
for path in ["/admin/access-requests", "/admin/access-requests?status=reviewed"]:
    code, _, body = call(member, path, headers={"X-Sunoboom-Workspace": "admin"})
    assert code == 403 and "data-sb-embedded-admin" not in body and applicant not in body
assert "/admin/main-menu.js" not in call(member, "/SUNOBOOM/")[2]
assert call(member, "/admin/access-requests/1/review", {
    "_token": token(call(member, "/SUNOBOOM/")[2]), "decision": "approved",
})[0] == 403

admin = client()
assert "/SUNOBOOM" in login(admin, os.environ["SUNOBOOM_ADMIN_EMAIL"], os.environ["SUNOBOOM_ADMIN_PASSWORD"])[1]
code, _, panel = call(admin, "/admin")
assert code == 200 and "Панель администратора" in panel and "Открыть заявки" in panel
assert '<strong>2</strong>' in panel and '<strong>0</strong>' in panel
assert applicant not in panel and other_applicant not in panel
assert 'href="/admin">Панель администратора</a>' not in panel
assert 'src="/admin/main-menu.js"' in call(admin, "/SUNOBOOM/")[2]
assert call(admin, "/admin/main-menu.js")[0] == 200
code, _, embedded = call(admin, "/admin/access-requests?status=auto", headers={"X-Sunoboom-Workspace": "admin"})
assert code == 200 and "data-sb-embedded-admin" in embedded and "<!doctype" not in embedded.lower()
assert applicant in embedded and other_applicant in embedded
empty_approved = call(admin, approved_url, headers={"X-Sunoboom-Workspace": "admin"})[2]
assert "Одобренных пользователей пока нет." in empty_approved
assert applicant not in empty_approved and other_applicant not in empty_approved
assert '<table class="sb-request-table"' in embedded and 'title="Удалить заявку"' in embedded
code, _, inbox = call(admin, "/admin/access-requests")
assert "<!doctype html>" in inbox and "data-sb-embedded-admin" not in inbox
assert code == 200 and inbox.count(f'<p class="sb-request-email">{applicant}</p>') == 1
assert application_password not in inbox and other_password not in inbox
assert "&lt;b&gt;Тестовая заявка&lt;/b&gt;" in inbox and "Повторное обращение" not in inbox
assert 'data-decision="approved"' in inbox and 'data-decision="rejected"' in inbox
assert 'name="reason"' in inbox and 'Подтвердить и отправить' in inbox
# Request decisions remain inline; the separate help dialog lives outside the admin content.
inbox_main = re.search(r'<main\b[^>]*>(.*?)</main>', inbox, flags=re.S).group(1)
assert '<section class="decision-form"' in inbox_main and '<dialog' not in inbox_main and 'showModal' not in inbox_main
assert '<dialog id="sb-workspace-help"' in inbox and 'id="sb-workspace-help-trigger"' in inbox
entries = {}
numbers = {}
for html in re.findall(r'<tbody class="entry" data-request-entry>(.*?)</tbody>', inbox, flags=re.S):
    address = re.search(r'<p class="sb-request-email">([^<]+@[^<]+)</p>', html).group(1)
    numbers[address] = re.search(r'Заявка №([1-9][0-9]{4})</strong>', html).group(1)
    entries[address] = re.search(r'action="(/admin/access-requests/\d+/review)"', html).group(1)
assert len(set(numbers.values())) == 2
number_query = audit_url + "&" + urlencode({"q": numbers[applicant]})
events = call(admin, number_query, headers={"X-Sunoboom-Workspace": "admin"})[2]
assert "data-sb-embedded-admin" in events and 'aria-label="История заявок"' in events
assert "Подана" in events and applicant in events and other_applicant not in events
assert 'aria-label="Фильтры заявок"' in inbox
for query in ["№ " + numbers[applicant], "CANDIDATE-ACCESS"]:
    filtered = call(admin, "/admin/access-requests?" + urlencode({"q": query}),
                    headers={"X-Sunoboom-Workspace": "admin"})[2]
    assert applicant in filtered and other_applicant not in filtered
    assert "Сбросить" in filtered and "data-sb-embedded-admin" in filtered
assert "По этим фильтрам ничего не найдено." in call(admin, "/admin/access-requests?q=%25")[2]
def search_requests(term, reviewed=False):
    return call(admin, "/admin/access-requests?" + urlencode({"q": term, "status": "reviewed" if reviewed else "new"}))[2]


searched = search_requests("ЕСТОВ ЯВК")
assert applicant in searched and other_applicant not in searched
note_url = entries[applicant].replace("/review", "/note")
member_token = token(call(member, "/SUNOBOOM/")[2])
assert call(member, note_url, {"_token": member_token, "admin_note": "Not allowed"})[0] == 403
assert call(admin, note_url, {"admin_note": "Needs CSRF"})[0] in (403, 419)
note_text = "Созвон <b>приоритет</b>"
code, note_redirect, noted = call(admin, note_url + '?' + urlencode({"q": "ТЕСТОВАЯ"}), {
    "_token": token(inbox), "admin_note": note_text,
}, {"X-Sunoboom-Workspace": "admin"})
assert code == 200 and "Заметка сохранена." in noted and "q=" in note_redirect
assert "Созвон &lt;b&gt;приоритет&lt;/b&gt;" in noted
assert 'data-sb-embedded-admin' in noted
searched = search_requests("ИОРИТ ЕСТОВ")
assert applicant in searched and other_applicant not in searched
assert applicant in search_requests("ЗВ")
assert note_text not in call(guest, "/access-request")[2]
assert "Заметка удалена." in call(admin, note_url, {"_token": token(inbox), "admin_note": ""})[2]
assert "По этим фильтрам ничего не найдено." in search_requests("СОЗВОН")
assert "Заметка сохранена." in call(admin, note_url, {"_token": token(inbox), "admin_note": note_text})[2]
assert call(admin, entries[applicant], {"decision": "rejected"})[0] in (403, 419)
assert "Укажи причину решения." in call(admin, entries[applicant], {
    "_token": token(inbox), "decision": "rejected", "reason": " ",
})[2]
code, _, new = call(admin, entries[applicant], {"_token": token(inbox), "decision": "rejected", "reason": "Нет свободных мест."})
assert code == 200 and applicant not in new and "Заявка отклонена. Аккаунт не создан." in new
code, _, new = call(admin, entries[other_applicant], {"_token": token(new), "decision": "approved", "reason": "Приглашаем в закрытый тест."})
assert code == 200 and other_applicant not in new and "Заявка одобрена." in new
code, _, approved_page = call(admin, approved_url, headers={"X-Sunoboom-Workspace": "admin"})
assert code == 200 and 'aria-label="Одобренные пользователи"' in approved_page
assert "Ожидает активации" in approved_page and f"№{numbers[other_applicant]}" in approved_page
assert other_applicant in approved_page and applicant not in approved_page
assert 'title="Назначить администратором"' not in approved_page
for q in [numbers[other_applicant], "HER-ACC", "РИГЛАША"]:
    found = call(admin, approved_url + "&" + urlencode({"q": q}))[2]
    assert other_applicant in found and applicant not in found and "Найдено: 1" in found
assert "По этому запросу никого не найдено." in call(admin, approved_url + "&q=" + numbers[applicant])[2]
assert note_text not in approved_page and other_password not in approved_page
code, _, history = call(admin, "/admin/access-requests?status=reviewed")
assert code == 200 and history.count(f'<p class="sb-request-email">{applicant}</p>') == 1 and history.count(f'<p class="sb-request-email">{other_applicant}</p>') == 1
assert all(f"Заявка №{number}" in history for number in numbers.values())
assert "Отклонена" in history and "Одобрена" in history
assert "Нет свободных мест." in history and "Приглашаем в закрытый тест." in history
searched = search_requests("ВОБОД ИОРИТ", reviewed=True)
assert applicant in searched and other_applicant not in searched
assert "Созвон &lt;b&gt;приоритет&lt;/b&gt;" in searched
for decision, expected, hidden in [("approved", other_applicant, applicant), ("rejected", applicant, other_applicant)]:
    filtered = call(admin, "/admin/access-requests?" + urlencode({"status": "reviewed", "outcome": decision}))[2]
    assert expected in filtered and hidden not in filtered
assert "По этим фильтрам ничего не найдено." in call(admin, "/admin/access-requests?status=reviewed&outcome=legacy")[2]
mailbox = os.environ.get("SUNOBOOM_TEST_MAILBOX")
if mailbox:
    assert history.count("Письмо принято почтовым сервером.") == 2
    assert "Повторить отправку письма" not in history
else:
    assert history.count("Письмо не отправлено: SMTP не настроен.") == 2
    assert history.count('title="Повторить отправку письма"') == 2
csrf_admin = token(inbox)
assert "уже принято решение" in call(admin, entries[applicant], {"_token": csrf_admin, "decision": "approved", "reason": "Попытка повторного решения."})[2]
assert "Не удалось войти" in login(guest, other_applicant, other_password)[2]
revision = entries[applicant].replace('/review', '/revise')
assert call(member, revision, {"_token": token(call(member, "/SUNOBOOM/")[2]),
                               "version": 1, "decision": "approved", "reason": "Нет прав."})[0] == 403
code, _, revised = call(admin, revision, {"_token": csrf_admin, "version": 1,
                                         "decision": "approved", "reason": "Освободилось место."})
assert code == 200 and "Решение изменено." in revised and "Предыдущие решения" in revised
assert "Нет свободных мест." in revised and "Освободилось место." in revised
events = call(admin, number_query)[2]
assert events.index("Пересмотрена: одобрена") < events.index("Предыдущее решение: отклонена") < events.index("Подана")
assert "Нет свободных мест." in events and "Освободилось место." in events
assert "Созвон" not in events
assert "Решение не изменено" in call(admin, revision, {
    "_token": csrf_admin, "version": 1, "decision": "rejected", "reason": "Устаревшая вкладка.",
})[2]

if mailbox:
    with open(mailbox, encoding="utf-8") as capture:
        deliveries = [json.loads(line) for line in capture]
    new_notices = [notice for notice in deliveries if "новая заявка" in notice["subject"]]
    expects_admin_notice = os.environ.get("SUNOBOOM_TEST_NO_ADMIN_NOTICE") != "1"
    assert len(new_notices) == (2 if expects_admin_notice else 0), new_notices
    if expects_admin_notice:
        assert {notice["to"] for notice in new_notices} == {os.environ["SUNOBOOM_ADMIN_EMAIL"]}
        assert sum(applicant in notice["body"] for notice in new_notices) == 1
        assert sum(other_applicant in notice["body"] for notice in new_notices) == 1
        assert any("Тестовая заявка" in notice["body"] for notice in new_notices)
        assert all("/admin/access-requests" in notice["body"] for notice in new_notices)
        assert all(any(f"Номер заявки: {number}" in notice["body"] for notice in new_notices) for number in numbers.values())
    else:
        assert "не выбран адрес администратора" in history
    decisions = [notice for notice in deliveries if notice not in new_notices]
    assert len(decisions) == 3, decisions
    mail_by_to = {entry["to"]: entry for entry in decisions[:2]}
    assert "отклонена" in mail_by_to[applicant]["subject"].lower()
    assert "Нет свободных мест." in mail_by_to[applicant]["body"]
    assert "одобрена" in mail_by_to[other_applicant]["subject"].lower()
    assert "Приглашаем в закрытый тест." in mail_by_to[other_applicant]["body"]
    assert all("приоритет" not in notice["body"] for notice in deliveries)
    approved_body = mail_by_to[other_applicant]["body"]
    assert "активировать аккаунт" in approved_body
    assert f"Номер заявки: {numbers[other_applicant]}" in approved_body
    assert not any(secret in notice["body"] or secret in notice["subject"]
                   for secret in [application_password, other_password] for notice in deliveries)
    activation = urlsplit(re.search(r"^https?://[^ ]+", approved_body, re.M).group(0).splitlines()[0])
    path = activation.path + "?" + activation.query
    assert call(guest, activation.path)[0] == 403
    code, _, activation_form = call(guest, path)
    assert code == 200 and "Активировать аккаунт" in activation_form
    assert call(guest, path, {"password": other_password})[0] in (403, 419)
    activation_csrf = token(activation_form)
    assert call(guest, path, {"_token": activation_csrf, "password": "wrong-password-demo"})[0] == 422
    assert call(guest, path, {"_token": activation_csrf, "password": other_password})[1].endswith("/login")
    assert call(guest, path)[0] == 404
    authenticated = client()
    assert "/SUNOBOOM" in login(authenticated, other_applicant, other_password)[1]
    assert call(authenticated, "/admin")[0] == 403
    after_activation = call(admin, approved_url)[2]
    assert other_applicant in after_activation and 'class="decision approved">Создан' in after_activation
    assert 'title="Назначить администратором"' in after_activation
    inline_grant_url = "/admin/users/grant-admin?" + urlencode({"q": "HER-ACC"})
    inline_grant = {"email": other_applicant, "approved_number": numbers[other_applicant], "confirm": "1"}
    assert call(authenticated, inline_grant_url, dict(inline_grant, _token=token(call(authenticated, "/SUNOBOOM/")[2])))[0] == 403
    request_headers = {"X-Sunoboom-Workspace": "admin", "Referer": origin + approved_url + "&q=HER-ACC"}
    bad_grant = dict(inline_grant, _token=token(after_activation), approved_number=numbers[applicant])
    assert "Права не изменены" in call(admin, inline_grant_url, bad_grant, request_headers)[2]
    assert call(authenticated, "/admin")[0] == 403
    status, grant_redirect, approved_grant = call(
        admin, inline_grant_url, dict(inline_grant, _token=token(after_activation)), request_headers
    )
    assert status == 200 and "section=approved-users" in grant_redirect and "q=HER-ACC" in grant_redirect
    assert "Права администратора выданы." in approved_grant and 'class="decision approved">Администратор' in approved_grant
    assert 'title="Назначить администратором"' not in approved_grant
    code, _, approved_nonowner = call(authenticated, approved_url)
    assert code == 200 and 'title="Назначить администратором"' not in approved_nonowner
    assert decisions[2]["to"] == applicant
    assert "решение по заявке изменено" in decisions[2]["subject"].lower()
    assert "Освободилось место." in decisions[2]["body"]
    assert "заменяет предыдущее" in decisions[2]["body"]
else:
    assert "Уведомление администратору не отправлено: SMTP не настроен." in history

delete = entries[applicant].replace('/review', '/delete')
assert call(member, delete, {"_token": token(call(member, "/SUNOBOOM/")[2]),
                            "confirm": "1", "tab": "reviewed"})[0] == 403
assert call(admin, delete, {"confirm": "1", "tab": "reviewed"})[0] in (403, 419)
reviewed_url = "/admin/access-requests?status=reviewed"
headers = {"X-Sunoboom-Workspace": "admin", "Referer": origin + reviewed_url}
assert "Подтверди удаление заявки." in call(admin, delete, {
    "_token": csrf_admin, "tab": "reviewed",
}, headers)[2]
assert applicant in call(admin, reviewed_url)[2]
code, url, remaining = call(admin, delete, {
    "_token": csrf_admin, "confirm": "1", "tab": "reviewed",
}, headers)
assert code == 200 and url.endswith(reviewed_url) and "Заявка удалена из базы." in remaining
assert "data-sb-embedded-admin" in remaining and applicant not in remaining and other_applicant in remaining
assert call(admin, revision, {
    "_token": csrf_admin, "version": 2, "decision": "rejected", "reason": "Удалённая заявка.",
})[0] == 404
assert call(guest, "/access-request", {"_token": csrf, "email": applicant, "password": application_password, "message": "Новая после удаления."})[0] == 200
renumbered_inbox = call(admin, "/admin/access-requests")[2]
assert "Новая после удаления." in renumbered_inbox
new_number = re.search(r'Заявка №([1-9][0-9]{4})</strong>', renumbered_inbox).group(1)
assert new_number not in numbers.values()
assert "По этому запросу события не найдены." in call(admin, number_query)[2]
assert "По этим фильтрам ничего не найдено." in search_requests("ПРИОРИТЕТ")
assert "По этим фильтрам ничего не найдено." in search_requests("ПРИОРИТЕТ", reviewed=True)

# The 7th valid-CSRF submit from this IP in ten minutes is rejected.
for _ in range(1):
    code, _, _ = call(guest, "/access-request", {"_token": csrf, "email": applicant, "password": application_password})
    assert code == 200
assert call(guest, "/access-request", {"_token": csrf, "email": applicant, "password": application_password})[0] == 429
print("OK: submission, validation, deduplication, CSRF, throttling, admin-only approval and rejection, deletion with confirmation, no automatic account")

roles_url = "/admin/access-requests?section=users"
grant_url = "/admin/users/grant-admin"
workspace_headers = {"X-Sunoboom-Workspace": "admin", "Referer": origin + roles_url}
assert call(member, roles_url)[0] == 403
assert call(member, grant_url, {
    "_token": token(call(member, "/SUNOBOOM/")[2]), "email": os.environ["SUNOBOOM_TEST_EMAIL"], "confirm": "1",
})[0] == 403
code, _, roles_form = call(admin, roles_url, headers=workspace_headers)
assert code == 200 and "Пользователи" in roles_form and "Назначить администратора" in roles_form
assert "data-sb-embedded-admin" in roles_form and applicant not in roles_form
member_email = os.environ["SUNOBOOM_TEST_EMAIL"]
assert call(admin, grant_url, {"email": member_email, "confirm": "1"}, workspace_headers)[0] in (403, 419)
assert "Подтверди выдачу прав" in call(admin, grant_url, {
    "_token": token(roles_form), "email": member_email,
}, workspace_headers)[2]
assert "Аккаунт с такой почтой не найден" in call(admin, grant_url, {
    "_token": token(roles_form), "email": "nonexistent-admin@example.invalid", "confirm": "1",
}, workspace_headers)[2]
assert call(member, "/admin/access-requests")[0] == 403
granting_admin = authenticated if mailbox else admin
code, _, granting_form = call(granting_admin, roles_url, headers=workspace_headers)
assert code == 200 and "Назначить администратора" in granting_form
code, final_url, granted = call(granting_admin, grant_url, {
    "_token": token(granting_form), "email": member_email.upper(), "confirm": "1",
}, workspace_headers)
assert code == 200 and final_url.endswith(roles_url) and "Права администратора выданы." in granted
code, _, new_admin_requests = call(member, "/admin/access-requests")
assert code == 200 and "Заявки на доступ" in new_admin_requests and "section=users" not in new_admin_requests
assert call(member, approved_url)[0] == 200
assert call(member, roles_url)[0] == 200
assert "Аккаунт с такой почтой не найден" in call(member, grant_url, {
    "_token": token(new_admin_requests), "email": "nonexistent-admin@example.invalid", "confirm": "1",
})[2]
assert "уже есть права администратора" in call(admin, grant_url, {
    "_token": token(roles_form), "email": member_email, "confirm": "1",
}, workspace_headers)[2]
print("OK: any administrator can grant roles; non-admin denied, existing accounts only, CSRF and explicit confirmation")
