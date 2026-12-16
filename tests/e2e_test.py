"""端對端測試：報告 5.1 驗收項目 1～12 與各頁面功能。

會重建 campus_book_exchange 資料庫（測試資料以外的內容會消失）。
需求：Python 3.10+（只用標準函式庫）、PATH 中有 mysql 指令、網站已啟動。

    DB_USER=root DB_PASSWORD=xxx BASE_URL=http://localhost:8000 python tests/e2e_test.py
"""
import http.cookiejar, os, re, struct, subprocess, sys, threading, urllib.error, urllib.parse, urllib.request, zlib
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
BASE = os.getenv("BASE_URL", "http://localhost:8000").rstrip("/")
MYSQL = ["mysql", "-h", os.getenv("DB_HOST", "127.0.0.1"), "-P", os.getenv("DB_PORT", "3306"),
         "-u", os.getenv("DB_USER", "root"), "--default-character-set=utf8mb4"]
ENV = {**os.environ, "MYSQL_PWD": os.getenv("DB_PASSWORD", "")}
failures = []


def sql(statement, db="campus_book_exchange"):
    p = subprocess.run(MYSQL + ([db] if db else []) + ["-N", "-B", "-e", statement],
                       capture_output=True, text=True, env=ENV, cwd=ROOT, encoding="utf-8")
    return p.returncode, (p.stdout + p.stderr).strip()


def val(statement):
    code, out = sql(statement)
    assert code == 0, out
    return out


def check(name, ok):
    print(("PASS " if ok else "FAIL ") + name)
    if not ok:
        failures.append(name)


class Client:
    """模擬一個瀏覽器（獨立 Cookie／Session）"""
    def __init__(self):
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        self.last = ""

    def open(self, path, data=None):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        try:
            with self.opener.open(f"{BASE}/{path}", body) as r:
                status, self.last = r.status, r.read().decode()
        except urllib.error.HTTPError as e:
            status, self.last = e.code, e.read().decode()
        for marker in ("Fatal error", "Warning:", "Notice:", "Deprecated:"):
            if marker in self.last:
                failures.append(f"PHP {marker} @ {path}")
                print("FAIL PHP message at", path, self.last[:500])
        return status

    def token(self):
        self.open("login.php")
        return re.search(r'name="csrf" value="([0-9a-f]+)"', self.last).group(1)

    def post(self, path, **data):
        return self.open(path, {"csrf": self.token(), **data}) if "csrf" not in data else self.open(path, data)

    def submit(self, path, **data):
        """送出表單並回傳導向後的頁面內容"""
        self.post(path, **data)
        return self.last


def png(width, height, rgb=(200, 30, 30)):
    """產生單色 PNG 測試圖"""
    def chunk(kind, data):
        return struct.pack(">I", len(data)) + kind + data + struct.pack(">I", zlib.crc32(kind + data))
    rows = (b"\0" + bytes(rgb) * width) * height
    return (b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", struct.pack(">IIBBBBB", width, height, 8, 2, 0, 0, 0))
            + chunk(b"IDAT", zlib.compress(rows)) + chunk(b"IEND", b""))


def upload(client, path, fields, files):
    """以 multipart/form-data 送出；files 為 {欄位: (檔名, 內容)}"""
    b = "----cbetest"
    body = b""
    for k, v in {"csrf": client.token(), **fields}.items():
        body += f'--{b}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode()
    for k, (name, data) in files.items():
        body += f'--{b}\r\nContent-Disposition: form-data; name="{k}"; filename="{name}"\r\nContent-Type: image/png\r\n\r\n'.encode() + data + b"\r\n"
    req = urllib.request.Request(f"{BASE}/{path}", body + f"--{b}--\r\n".encode(),
                                 {"Content-Type": f"multipart/form-data; boundary={b}"})
    try:
        with client.opener.open(req) as resp:
            client.last = resp.read().decode()
    except urllib.error.HTTPError as e:
        client.last = e.read().decode()
    return client.last


def image(book_id, no):
    """取得圖片；不存在時回傳 None"""
    try:
        with urllib.request.urlopen(f"{BASE}/image.php?id={book_id}&no={no}") as resp:
            return resp.headers["Content-Type"], resp.read()
    except urllib.error.HTTPError:
        return None


def jpeg_size(data):
    i = 2
    while data[i + 1] not in (0xC0, 0xC2):
        i += 2 + struct.unpack(">H", data[i + 2:i + 4])[0]
    h, w = struct.unpack(">HH", data[i + 5:i + 9])
    return w, h


def login(student_id, password="test1234"):
    c = Client()
    assert "歡迎回來" in c.submit("login.php", student_id=student_id, password=password), student_id
    return c


def seller_of(book):
    return val(f"SELECT SellerID FROM book WHERE BookID={book}")


def buyer_of(book, state):
    return val(f"SELECT BuyerID FROM purchase_request WHERE BookID={book} AND State='{state}' ORDER BY BuyerID LIMIT 1")


# ---------- 重建資料庫 ----------
for f in ("database/schema.sql", "database/seed.sql", "database/seed_images.sql"):
    code, out = sql(f"source {f}", db=None)
    check(f"匯入 {f}", code == 0)

guest = Client()
check("首頁顯示 42 筆（50 - 8 已售出）", guest.open("index.php") == 200 and "共 42 筆" in guest.last)
check("分頁第 3 頁", guest.open("index.php?page=3") == 200)
def search(kw):
    guest.open("index.php?" + urllib.parse.urlencode({"q": kw}))
    return int(re.search(r"共 (\d+) 筆", guest.last).group(1))


# 關鍵字搜尋結果應與「未售出且書名或作者包含關鍵字」一致
for kw in ("作業系統", "Java", "Python", "TOEIC", "Patterson", "電", "磁", "學"):
    expect = int(val("SELECT COUNT(*) FROM book b JOIN v_book_status s ON s.BookID=b.BookID "
                     f"WHERE BookStatus<>'sold' AND (Title LIKE '%{kw}%' OR Author LIKE '%{kw}%')"))
    got = search(kw)
    check(f"搜尋 {kw}：{got} 筆", expect > 0 and got == expect)
for kw in ("%", "_", '"+-*()'):
    check(f"特殊字元搜尋 {kw} 不出錯且無結果", search(kw) == 0)
guest.open("index.php?category=1&min=100&max=500")
n = val("SELECT COUNT(*) FROM book b JOIN v_book_status s ON s.BookID=b.BookID WHERE BookStatus<>'sold' AND CategoryID=1 AND Price BETWEEN 100 AND 500")
check("分類＋價格區間", f"共 {n} 筆" in guest.last)
check("陣列參數不會出錯", guest.open("index.php?q[]=a&category[]=1&page[]=2") == 200)
check("書籍詳細頁（訪客）不含聯絡方式", guest.open("book_detail.php?id=9") == 200 and "@school" not in guest.last)
check("about / 分類頁", guest.open("about.php") == 200 and guest.open("category_manage.php") == 200)
guest.open("manage_books.php")
check("未登入導向登入頁", "請先登入" in guest.last)
check("GET 存取 POST 頁面回 405", login("S1100001").open("delete_book.php") == 405)
check("錯誤 CSRF 回 403", login("S1100001").open("delete_book.php", {"csrf": "x", "book_id": 9}) == 403)

# ---------- 會員：新增、修改；驗收 1 ----------
c = Client()
reg = dict(student_id="S1100099", name="測試<b>員</b>", email="t99@school.edu.tw", line_id="", password="abcd1234")
check("註冊（新增 member）", "註冊成功" in c.submit("register.php", **reg))
check("#1 重複學號被拒", "已被註冊" in c.submit("register.php", **{**reg, "email": "x@school.edu.tw"}))
check("#1 重複 Email 被拒", "已被註冊" in c.submit("register.php", **{**reg, "student_id": "S1100098"}))
new = login("S1100099", "abcd1234")
check("姓名輸出有跳脫", "<b>員" not in new.last and "&lt;b&gt;" in new.last)
check("密碼為雜湊值", val("SELECT PasswordHash FROM member WHERE StudentID='S1100099'").startswith("$2y$"))
check("修改個人資料（更新 member）", "資料已更新" in new.submit("profile.php", email="t99b@school.edu.tw", line_id="lid"))
check("改成他人 Email 被拒", "已被其他人使用" in new.submit("profile.php", email="s1100001@school.edu.tw", line_id=""))

# ---------- 分類：新增、修改、刪除 ----------
check("新增分類", "分類已新增" in new.submit("category_manage.php", action="create", name="測試分類", description="d"))
check("分類名稱重複被拒", "已存在" in new.submit("category_manage.php", action="create", name="測試分類", description=""))
cid = val("SELECT CategoryID FROM category WHERE CategoryName='測試分類'")
check("修改分類", "分類已修改" in new.submit("category_manage.php", action="update", category_id=cid, name="測試分類2", description=""))
check("使用中的分類不可修改", "不可修改" in new.submit("category_manage.php", action="update", category_id=1, name="亂改", description=""))
check("使用中的分類不可刪除（FK RESTRICT）", "不可刪除" in new.submit("category_manage.php", action="delete", category_id=1))
check("刪除分類", "分類已刪除" in new.submit("category_manage.php", action="delete", category_id=cid))

# ---------- 書籍：新增、修改、刪除；驗收 2、9、10、12 ----------
book = dict(title="測試書<script>", author="", category="1", price="350", condition="good", note="n")
check("刊登（新增 book）", "刊登成功" in new.submit("add_book.php", **book))
bid = val("SELECT MAX(BookID) FROM book")
check("#2 後端拒絕 -10", "0～100,000" in new.submit("add_book.php", **{**book, "price": "-10"}))
check("#2 後端拒絕 100001", "0～100,000" in new.submit("add_book.php", **{**book, "price": "100001"}))
for bad in (-10, 100001):
    code, _ = sql(f"SET sql_mode='STRICT_ALL_TABLES'; UPDATE book SET Price={bad} WHERE BookID={bid}")
    check(f"#2 資料庫拒絕價格 {bad}", code != 0)
check("修改刊登（更新 book）", "已更新" in new.submit(f"edit_book.php?id={bid}", price="300", condition="fair", note="x"))
check("修改結果寫入", val(f"SELECT Price, BookCondition FROM book WHERE BookID={bid}") == "300\tfair")
check("資料未變動的儲存仍算成功", "已更新" in new.submit(f"edit_book.php?id={bid}", price="300", condition="fair", note="x"))
other = login("S1100001")
check("#12 他人不可修改", "無權限" in other.submit(f"edit_book.php?id={bid}", price="1", condition="new", note=""))
check("#12 他人不可刪除", "無權限" in other.submit("delete_book.php", book_id=bid) and val(f"SELECT COUNT(*) FROM book WHERE BookID={bid}") == "1")
for s in ("S1100001", "S1100002", "S1100003"):
    check(f"{s} 提出請求（新增 purchase_request）", "已送出" in login(s).submit("request_book.php", book_id=bid, message="hi"))
check("#10 刪除刊登（刪除 book）", "刊登已刪除" in new.submit("delete_book.php", book_id=bid))
check("#10 三筆請求一併刪除", val(f"SELECT COUNT(*) FROM purchase_request WHERE BookID={bid}") == "0")
check("#9 網站不可刪除已售出的書", "不可刪除" in login(seller_of(1)).submit("delete_book.php", book_id=1))
code, out = sql("DELETE FROM book WHERE BookID=1")
check("#9 SQL 刪除已售出的書：錯誤 1451", code != 0 and "1451" in out)
code, out = sql(f"DELETE FROM member WHERE StudentID='{buyer_of(1, 'accepted')}'")
check("#9 SQL 刪除有成交紀錄的會員被拒", code != 0 and "1451" in out)
check("#9 資料全數保留", val("SELECT COUNT(*) FROM purchase_request WHERE BookID=1") == "2")
check("已售出的書不可修改", "不可修改" in login(seller_of(1)).submit("edit_book.php?id=1", price="1", condition="new", note=""))

# ---------- 書籍圖片：新增、替換、刪除 ----------
pic = {**book, "title": "有圖片的書"}
check("刊登並上傳封面與目錄", "刊登成功" in upload(new, "add_book.php", pic, {"image1": ("a.png", png(300, 200)), "image2": ("b.png", png(100, 900))}))
pid = val("SELECT MAX(BookID) FROM book")
check("新增 book_image 兩筆", val(f"SELECT GROUP_CONCAT(ImageNo ORDER BY ImageNo) FROM book_image WHERE BookID={pid}") == "1,2")
check("圖片統一為 900×1200 的 JPEG", all(image(pid, n)[0] == "image/jpeg" and jpeg_size(image(pid, n)[1]) == (900, 1200) for n in (1, 2)))
guest.open(f"book_detail.php?id={pid}")
check("訪客在詳情頁看得到封面與目錄", f"image.php?id={pid}&amp;no=1" in guest.last and f"image.php?id={pid}&amp;no=2" in guest.last)
guest.open("index.php?q=" + urllib.parse.quote("有圖片的書"))
check("首頁顯示封面", f"image.php?id={pid}&amp;no=1" in guest.last)
guest.open("book_detail.php?id=40")
check("沒有圖片的書顯示書名色塊", 'class="cover"' in guest.last and "image.php" not in guest.last)
before = val("SELECT COUNT(*) FROM book")
for label, name, data in (("PHP 檔偽裝成圖片", "x.png", b"<?php echo 1;"), ("GIF", "x.gif", b"GIF89a\x01\x00\x01\x00\x00\x00\x00;"),
                          ("損壞的 PNG", "x.png", png(50, 50)[:60])):
    upload(new, "add_book.php", pic, {"image1": (name, data)})
    check(f"拒絕{label}，且保留已填的書名", "封面" in new.last and "flash error" in new.last and 'value="有圖片的書"' in new.last)
check("尺寸過大被拒", "尺寸太大" in upload(new, "add_book.php", pic, {"image1": ("big.png", png(6000, 5000))}))
check("檔案過大被拒", "太大" in upload(new, "add_book.php", pic, {"image1": ("big.png", png(10, 10) + b"0" * 6_000_000)}))
check("表單總量過大有清楚訊息", "總大小超過" in upload(new, "add_book.php", pic, {"image1": ("big.png", b"0" * 9_000_000)}))
check("圖片不合格時不會新增書籍", val("SELECT COUNT(*) FROM book") == before)
edit = dict(price="300", condition="fair", note="")
old = image(pid, 1)[1]
check("替換封面", "已更新" in upload(new, f"edit_book.php?id={pid}", edit, {"image1": ("c.png", png(300, 400, (0, 90, 200)))}) and image(pid, 1)[1] != old)
check("刪除目錄圖片", "已更新" in upload(new, f"edit_book.php?id={pid}", {**edit, "remove2": "1"}, {}) and image(pid, 2) is None)
check("只改資料時圖片不變", image(pid, 1) is not None)
now = image(pid, 1)[1]
check("他人不可替換圖片", "無權限" in upload(login("S1100001"), f"edit_book.php?id={pid}", edit, {"image1": ("d.png", png(9, 9))}) and image(pid, 1)[1] == now)
code, out = sql(f"INSERT INTO book_image (BookID, ImageNo, ImageData) VALUES ({pid}, 5, 'x')")
check("資料庫拒絕第 5 張圖片", code != 0)
check("刪除刊登時圖片一併刪除", "刊登已刪除" in new.submit("delete_book.php", book_id=pid) and val(f"SELECT COUNT(*) FROM book_image WHERE BookID={pid}") == "0")

# ---------- 限制 C1、C3、主鍵；驗收 3、4、6、7、8 ----------
code, out = sql(f"INSERT INTO purchase_request (BookID,BuyerID) VALUES (40,'{seller_of(40)}')")
check("#3 觸發器拒絕買自己的書", code != 0 and "C1" in out)
check("#3 網站拒絕買自己的書", "不能對自己" in login(seller_of(40)).submit("request_book.php", book_id=40, message=""))
code, out = sql(f"INSERT INTO purchase_request (BookID,BuyerID) VALUES (15,'{buyer_of(15, 'pending')}')")
check("#4 複合主鍵衝突", code != 0 and "1062" in out)
code, out = sql(f"INSERT INTO trade (BookID,BuyerID,FinalPrice) VALUES (15,'{buyer_of(15, 'pending')}',100)")
check("#6 pending 請求不可成交", code != 0 and "C3" in out)
code, out = sql("INSERT INTO trade (BookID,BuyerID,FinalPrice) VALUES (40,'S1100099',100)")
check("#7 無請求紀錄：外鍵拒絕", code != 0 and "1452" in out)
code, out = sql(f"INSERT INTO trade (BookID,BuyerID,FinalPrice) VALUES (1,'{buyer_of(1, 'accepted')}',100)")
check("#8 第二筆成交：主鍵衝突", code != 0 and "1062" in out)

# ---------- 請求生命週期 ----------
buyer = new
check("提出請求", "已送出" in buyer.submit("request_book.php", book_id=40, message="m1"))
check("重複提出被拒", "已經提出" in buyer.submit("request_book.php", book_id=40, message=""))
check("修改留言（更新 purchase_request）", "留言已更新" in buyer.submit("update_request.php", book_id=40, message="m2"))
check("pending 不可刪除", "找不到可刪除" in buyer.submit("delete_request.php", book_id=40))
check("取消請求", "已取消請求" in buyer.submit("cancel_request.php", book_id=40))
check("重新提出", "已送出" in buyer.submit("request_book.php", book_id=40, message="m3"))
check("仍只有一筆紀錄", val("SELECT COUNT(*), MAX(State) FROM purchase_request WHERE BookID=40 AND BuyerID='S1100099'") == "1\tpending")
buyer.submit("cancel_request.php", book_id=40)
check("刪除紀錄（刪除 purchase_request）", "紀錄已刪除" in buyer.submit("delete_request.php", book_id=40))

# ---------- 賣家處理請求；驗收 11、12 ----------
seller = login(seller_of(15))
b1, b2 = val("SELECT BuyerID FROM purchase_request WHERE BookID=15 AND State='pending' ORDER BY BuyerID").split()
p1 = login(b1)
p1.open("my_requests.php")
seller_mail = f"{seller_of(15).lower()}@school"
accepted = int(val(f"SELECT COUNT(*) FROM purchase_request r JOIN book b ON b.BookID=r.BookID "
                   f"WHERE r.BuyerID='{b1}' AND r.State='accepted' AND b.SellerID='{seller_of(15)}'"))
check("#12 接受前看不到賣家聯絡方式", p1.last.count(seller_mail) == accepted)
seller.open("book_requests.php?id=15")
check("#12 接受前看不到買家聯絡方式", "@school" not in seller.last)
buyer.open("book_requests.php?id=15")
check("他人看不到請求列表", "無權限" in buyer.last)
check("他人不可接受", "無權限" in buyer.submit("respond_request.php", book_id=15, buyer_id=b1, action="accept"))
check("接受請求", "書籍已保留" in seller.submit("respond_request.php", book_id=15, buyer_id=b1, action="accept"))
check("接受後看得到買家聯絡方式", f"{b1.lower()}@school" in seller.last and f"{b2.lower()}@school" not in seller.last)
check("C2 第二人不可接受", "已保留給其他人" in seller.submit("respond_request.php", book_id=15, buyer_id=b2, action="accept"))
check("取消保留", "已取消保留" in seller.submit("respond_request.php", book_id=15, buyer_id=b1, action="release"))
login(b1).submit("request_book.php", book_id=15, message="re")
check("拒絕請求", "已拒絕請求" in seller.submit("respond_request.php", book_id=15, buyer_id=b1, action="reject"))
seller.submit("respond_request.php", book_id=15, buyer_id=b2, action="accept")
login(buyer_of(15, "rejected")).submit("request_book.php", book_id=15, message="again")
check("未接受者不可成交", "操作失敗" in seller.submit("complete_trade.php", book_id=15, buyer_id=buyer_of(15, "pending"), final_price=100))
check("登錄成交（新增 trade）", "成交紀錄已登錄" in seller.submit("complete_trade.php", book_id=15, buyer_id=b2, final_price=250))
check("#11 其餘 pending 變 rejected", val("SELECT COUNT(*) FROM purchase_request WHERE BookID=15 AND State='pending'") == "0")
check("#11 檢視表為 sold", val("SELECT BookStatus FROM v_book_status WHERE BookID=15") == "sold")
guest.open("index.php")
check("#11 首頁不再顯示", "共 41 筆" in guest.last)
check("成交後買家不可取消", "找不到可取消" in login(b2).submit("cancel_request.php", book_id=15))
for page in ("manage_books.php", "my_requests.php", "profile.php", "add_book.php", "category_manage.php"):
    check(f"頁面正常 {page}", seller.open(page) == 200)

# ---------- 驗收 5：同時接受兩位買家 ----------
ok = True
for book_id in range(16, 27):
    buyers = val(f"SELECT BuyerID FROM purchase_request WHERE BookID={book_id} AND State='pending'").split()
    owner = seller_of(book_id)
    clients = [login(owner), login(owner)]
    tokens = [c.token() for c in clients]
    barrier = threading.Barrier(2)

    def accept(i):
        barrier.wait()
        clients[i].open("respond_request.php", {"csrf": tokens[i], "book_id": book_id, "buyer_id": buyers[i], "action": "accept"})

    threads = [threading.Thread(target=accept, args=(i,)) for i in range(2)]
    [t.start() for t in threads]
    [t.join() for t in threads]
    ok &= val(f"SELECT COUNT(*) FROM purchase_request WHERE BookID={book_id} AND State='accepted'") == "1"
check("#5 並行接受只有一人成功（11 回合）", ok)

sql("source database/schema.sql", db=None)
sql("source database/seed.sql", db=None)
sql("source database/seed_images.sql", db=None)
print("\n失敗項目：", failures if failures else "無")
sys.exit(1 if failures else 0)
