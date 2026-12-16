# 📚 Campus BookExchange — 校園二手書交易平台 v1.1

2026 資料庫系統專題。讓校內學生刊登二手教科書、提出購買請求、約定校內面交，並保存成交紀錄。
系統**不處理**線上付款、物流與評價。

![首頁](docs/home.png)

## 目錄

1. [功能總覽](#功能總覽)
2. [技術選型與理由](#技術選型與理由)
3. [安裝與執行](#安裝與執行)
4. [測試帳號](#測試帳號)
5. [專案結構](#專案結構)
6. [資料庫設計](#資料庫設計)
7. [交易流程與狀態](#交易流程與狀態)
8. [評分項目對照](#評分項目對照)
9. [安全設計](#安全設計)
10. [自動化測試](#自動化測試)
11. [與書面報告的差異](#與書面報告的差異)
12. [常見問題](#常見問題)
13. [已知限制與未來方向](#已知限制與未來方向)
14. [小組分工](#小組分工)

## 功能總覽

| 角色 | 功能 |
|---|---|
| 訪客 | 依書名／作者關鍵字、分類、價格區間搜尋未售出的書（分頁）、看書籍詳情與圖片（封面、目錄）、分類統計 |
| 會員 | 註冊、登入、登出、修改 Email／LINE ID、新增／修改／刪除學科分類 |
| 買家 | 提出、重新提出、取消購買請求；修改留言；刪除舊紀錄；查看購買紀錄與累計花費 |
| 賣家 | 刊登、修改、刪除書籍；上傳封面與目錄圖片；接受／拒絕／取消保留；登錄成交；查看銷售統計 |

「買家」和「賣家」是同一位會員在不同情境扮演的角色，不是兩種帳號。

| 處理購買請求 | 我的刊登 |
|---|---|
| ![購買請求](docs/requests.png) | ![我的刊登](docs/my-books.png) |

## 技術選型與理由

| 層級 | 選擇 |
|---|---|
| 後端 | PHP 8.1+（不使用框架） |
| 資料庫 | MySQL 8.0.16+（InnoDB, utf8mb4） |
| 資料存取 | PDO + Prepared Statement（不使用 ORM） |
| 前端 | HTML5 + 原生 CSS（少量 `confirm()`，沒有前端框架） |
| 開發工具 | VS Code |

**為什麼用 PHP？**

- **請求模型簡單**：一個網址對應一個 `.php` 檔，和書面報告的網站架構一一對應，組員分工與助教查閱都容易。
- **環境門檻低**：內建開發伺服器（`php -S`），不需要編譯或安裝套件；也可以直接放進 XAMPP。
- **需要的功能都內建**：Session、`password_hash()`、PDO 交易，全部是標準功能。
- **比較過的替代方案**：Node.js (Express) 與 Python (Flask／Django) 都可行，但需要套件管理與路由設定；本專題規模小，這些額外結構的效益有限。

**為什麼用 MySQL？**

- 支援外鍵、`CHECK`（8.0.16 起才實際檢查）、觸發器、檢視表、交易與列鎖（`SELECT ... FOR UPDATE`），足以把商業規則落實在資料庫。
- 內建 `ngram` 全文索引，可處理中文書名搜尋。
- SQLite 缺少列層級鎖，難以展示並行控制，因此沒有採用。

**為什麼不用框架與 ORM？** 這是資料庫課程專題，SQL 本身就是重點。手寫 SQL 讓 JOIN、彙總、子查詢與交易在程式碼中一眼可見。

**為什麼不用前端框架？** 頁面以表單和表格為主，伺服器端渲染即可完成，不需要建置流程。

## 安裝與執行

### 1. 需求

- PHP 8.1 以上，並啟用 `pdo_mysql`、`mbstring`、`gd`（Ubuntu：`sudo apt install php-gd`）
- MySQL 8.0.16 以上（建議）。MariaDB 10.6+（XAMPP 內建）也可執行，差別是中文搜尋改用 `LIKE`
- [VS Code](https://code.visualstudio.com/)

確認版本：

```bash
php -v
php -m          # 清單中要有 pdo_mysql、mbstring 與 gd
mysql --version
```

Windows 若顯示「找不到指令」，請把 PHP 與 MySQL 的 `bin` 資料夾加入 PATH
（XAMPP 為 `C:\xampp\php` 與 `C:\xampp\mysql\bin`）。
若缺少擴充模組，編輯 `php.ini`，移除 `extension=pdo_mysql`、`extension=mbstring`、`extension=gd` 前的分號。

### 2. 開啟專案

```bash
git clone <你們的 repo 網址>
cd CampusBookExchange
code .
```

### 3. 建立資料庫

在專案根目錄執行（指令在 PowerShell、CMD、macOS、Linux 都適用）：

```bash
mysql -u root -p --default-character-set=utf8mb4 -e "source database/schema.sql"
mysql -u root -p --default-character-set=utf8mb4 -e "source database/seed.sql"
mysql -u root -p --default-character-set=utf8mb4 -e "source database/seed_images.sql"
```

> ⚠️ `schema.sql` 會**刪除並重建** `campus_book_exchange` 資料庫。
> XAMPP 的 root 預設沒有密碼，可省略 `-p`。也可以用 MySQL Workbench 依序執行三個檔案。

### 4. 設定連線

複製 `includes/config.local.example.php` 為 `includes/config.local.php`，填入你的帳號密碼。
這個檔案已列在 `.gitignore`，**不會**被上傳到 GitHub。
（也可改用環境變數 `DB_HOST`、`DB_PORT`、`DB_NAME`、`DB_USER`、`DB_PASSWORD`。）

### 5. 啟動

在 VS Code 按 `Ctrl+Shift+B`（macOS 為 `Cmd+Shift+B`），或在終端機執行：

```bash
php -S localhost:8000 -t public
```

開啟 <http://localhost:8000>。

**使用 XAMPP Apache**：把專案放進 `htdocs`，瀏覽 `http://localhost/CampusBookExchange/public/`。

## 測試帳號

| 學號 | 密碼 |
|---|---|
| `S1100001` ～ `S1100010` | `test1234` |

測試資料含 5 個分類、10 位會員、50 本書（8 本已售出、6 本已保留）與各種狀態的請求，其中 10 本附示範圖片（自行繪製，非真實書封）。
建議示範路徑：用 `S1100009` 登入 →「我的刊登」→《線性代數》→ 查看請求 → 登錄成交。

> 這些帳號僅供開發與展示，請勿用於正式部署。

## 專案結構

```
CampusBookExchange/
├── public/                  # 網站根目錄（只有這裡對外公開）
│   ├── index.php            # 首頁：搜尋、篩選、分頁
│   ├── book_detail.php      # 書籍詳情、提出請求
│   ├── image.php            # 輸出書籍圖片
│   ├── about.php            # 使用規範與面交安全
│   ├── register.php / login.php / logout.php / profile.php
│   ├── request_book.php     # [POST] 提出／重新提出請求
│   ├── my_requests.php      # 我的請求與購買紀錄
│   ├── update_request.php   # [POST] 修改留言
│   ├── cancel_request.php   # [POST] 取消請求
│   ├── delete_request.php   # [POST] 刪除舊紀錄
│   ├── add_book.php / manage_books.php / edit_book.php
│   ├── delete_book.php      # [POST] 刪除刊登
│   ├── book_requests.php    # 某本書收到的請求
│   ├── respond_request.php  # [POST] 接受／拒絕／取消保留
│   ├── complete_trade.php   # [POST] 登錄成交
│   ├── category_manage.php  # 分類的查詢、新增、修改、刪除
│   └── assets/              # style.css、images.js（縮圖與預覽）
├── includes/                # db、config、auth、csrf、functions、images、header、footer
├── database/
│   ├── schema.sql           # 資料表、索引、CHECK、檢視表、觸發器
│   ├── seed.sql             # 測試資料
│   └── seed_images.sql      # 示範圖片
├── tests/e2e_test.py        # 端對端測試
├── docs/                    # 截圖
└── .vscode/                 # 建議擴充套件與啟動工作
```

## 資料庫設計

```mermaid
erDiagram
    member   ||--o{ book : "刊登 SellerID"
    category ||--o{ book : "屬於 CategoryID"
    book     ||--o{ book_image : "附圖"
    book     ||--o{ purchase_request : "被請求"
    member   ||--o{ purchase_request : "提出"
    purchase_request ||--o| trade : "成交"
```

| 資料表 | 主鍵 | 外鍵 |
|---|---|---|
| `member` | `StudentID` | — |
| `category` | `CategoryID` | — |
| `book` | `BookID` | `SellerID → member`、`CategoryID → category` |
| `book_image` | (`BookID`, `ImageNo`) | `BookID → book` |
| `purchase_request` | (`BookID`, `BuyerID`) | `BookID → book`、`BuyerID → member` |
| `trade` | `BookID` | (`BookID`, `BuyerID`) → `purchase_request` |

六張表皆符合 BCNF（前五張的推導過程見書面報告 2.3 節）。

`book_image` 的 FD 為 (`BookID`, `ImageNo`) → `ImageData`, `UploadedAt`，左邊是主鍵，符合 BCNF。
一本書有多張圖片，屬於多值屬性，所以獨立成一張表。`ImageNo` 1 為封面、2～4 為目錄；
種類可由編號得知，因此不另存欄位（否則 `ImageNo` → 種類會違反 BCNF）。

**外鍵刪除規則**

| 外鍵 | ON DELETE | 效果 |
|---|---|---|
| `book` → `member`、`category` | RESTRICT | 仍有刊登時不能刪除會員或分類 |
| `book_image` → `book` | CASCADE | 刪除刊登時，圖片一併刪除 |
| `purchase_request` → `book`、`member` | CASCADE | 刪除未成交的刊登時，請求一併刪除 |
| `trade` → `purchase_request` | RESTRICT | 已成交的書與請求無法刪除 |

**ER 圖之外的限制**

| 限制 | 內容 | 實作 |
|---|---|---|
| C1 | 不能買自己的書 | 觸發器 `trg_req_not_self` |
| C2 | 一本書最多一筆已接受的請求 | 交易 + `FOR UPDATE` 列鎖（`respond_request.php`） |
| C3 | 成交買家必須是已接受的請求者 | 複合外鍵 + 觸發器 `trg_trade_accepted` |

C2 由應用程式保證：直接在資料庫下 SQL `UPDATE` 可以繞過它。

## 交易流程與狀態

書籍狀態**不存成欄位**，由檢視表 `v_book_status` 推導，避免和成交資料互相矛盾。

| 狀態 | 條件 | 首頁 |
|---|---|---|
| 可購買 | 無成交、無已接受請求 | 顯示 |
| 已保留 | 無成交、有一筆已接受請求 | 顯示並標示，仍可排隊 |
| 已售出 | 有成交紀錄 | 不顯示 |

```mermaid
stateDiagram-v2
    [*] --> pending : 買家提出
    pending --> accepted : 賣家接受
    pending --> rejected : 賣家拒絕
    accepted --> rejected : 賣家取消保留
    pending --> cancelled : 買家取消
    accepted --> cancelled : 買家取消
    rejected --> pending : 重新提出
    cancelled --> pending : 重新提出
    accepted --> [*] : 登錄成交
```

## 評分項目對照

| 評分標準 | 本系統實作 | 程式位置 |
|---|---|---|
| Primary Key（≥3） | 6 個，含 2 個複合主鍵 | `database/schema.sql` |
| Foreign Key | 6 個，含 1 個複合外鍵 | `database/schema.sql` |
| 新增（≥3 表） | `member`、`category`、`book`、`book_image`、`purchase_request`、`trade` | 見下表 |
| 修改 | `member`、`category`、`book`、`book_image`、`purchase_request` | 見下表 |
| 刪除 | `category`、`book`、`book_image`、`purchase_request` | 見下表 |
| JOIN 多表 | 最多 5 個（4 表 + 1 檢視表） | `manage_books.php`、`book_detail.php`、`my_requests.php` |
| Aggregation | `COUNT`、`SUM`、`AVG`、`MIN`、`MAX`、`GROUP BY` | `category_manage.php`、`manage_books.php`、`index.php`、`my_requests.php` |
| 進階功能 | 見下方清單 | — |
| 至少 4 個表格 | 6 個表格 + 1 個檢視表 | `database/schema.sql` |

**CRUD 對照**

| 資料表 | 新增 | 查詢 | 修改 | 刪除 |
|---|---|---|---|---|
| `category` | `category_manage.php` | `category_manage.php` | `category_manage.php` | `category_manage.php` |
| `book` | `add_book.php` | `index.php` | `edit_book.php` | `delete_book.php` |
| `book_image` | `add_book.php`、`edit_book.php` | `image.php`、`book_detail.php` | `edit_book.php` | `edit_book.php` |
| `purchase_request` | `request_book.php` | `my_requests.php` | `update_request.php`、`cancel_request.php`、`respond_request.php` | `delete_request.php` |
| `member` | `register.php` | `profile.php` | `profile.php` | — |
| `trade` | `complete_trade.php` | `my_requests.php` | —（保留交易紀錄） | — |

示範分類的修改與刪除時，請先新增一個分類：已有書籍的分類會鎖定。

**進階功能清單（展示畫面與程式碼用）**

| 功能 | 位置 |
|---|---|
| Session 控制登入、登入後更換 Session ID | `login.php`、`includes/auth.php` |
| 密碼雜湊 | `register.php`、`login.php` |
| 子查詢（`EXISTS`／`NOT EXISTS`） | `v_book_status`、`edit_book.php`、`cancel_request.php` |
| 交易（COMMIT／ROLLBACK）與列鎖 | `includes/functions.php` 的 `transaction()`、`respond_request.php`、`complete_trade.php` |
| 圖片上傳：檢查內容、轉正、統一成 900×1200 JPEG、多張預覽 | `includes/images.php`、`assets/images.js` |
| 觸發器、檢視表、CHECK | `database/schema.sql` |
| 複合索引、中文全文索引 | `database/schema.sql`、`index.php` |
| 多條件動態查詢與分頁 | `index.php` |
| CSRF 防護、XSS 跳脫、SQL Injection 防護 | `includes/csrf.php`、`h()`、PDO |

## 安全設計

- **密碼**：只存 `password_hash()` 的結果。
- **擁有權**：賣家與買家的操作條件中帶有自己的學號，值一律取自 Session，竄改網址參數無法操作他人資料。
- **SQL Injection**：使用者輸入一律以參數綁定。
- **XSS**：輸出資料庫與使用者內容前經過 `htmlspecialchars()`。
- **圖片上傳**：依檔案內容判斷格式，只收 JPG／PNG，伺服器重新編碼（去除 GPS 等資訊），不保留原始檔。
- **CSRF**：所有改變狀態的操作只接受帶 token 的 POST。
- **個資**：買賣雙方的聯絡方式只在請求被接受後互相可見。

## 自動化測試

`tests/e2e_test.py` 透過真實的 HTTP 請求測試各功能，並涵蓋書面報告 5.1 的 12 項驗收情境。
v1.1 在 PHP 8.3 搭配 MySQL 8.0.46、MariaDB 10.11 上，110 項檢查全部通過（於 Linux 環境測試）。

> ⚠️ 測試會**重建資料庫**。需要 Python 3.10+，且 `mysql` 指令在 PATH 中。

先啟動網站，另開一個終端機：

```bash
# macOS / Linux
DB_USER=root DB_PASSWORD=你的密碼 python3 tests/e2e_test.py
```

```powershell
# Windows PowerShell
$env:DB_USER="root"; $env:DB_PASSWORD="你的密碼"; python tests/e2e_test.py
```

## 與書面報告的差異

實作以書面報告 1 為準，以下是調整之處：

| 項目 | 調整 | 原因 |
|---|---|---|
| 書籍圖片 | 新增 `book_image` 表格、封面與目錄上傳 | 讓買家在面交前看到書況 |
| 分類的修改、刪除 | 新增（限沒有書籍的分類） | 評分要求 3 個表格有新增、修改、刪除 |
| 請求的修改留言、刪除紀錄 | 新增 `update_request.php`、`delete_request.php` | 同上 |
| `v_book_status` | `BookStatus` 加上 `COLLATE utf8mb4_unicode_ci` | 原寫法在 MySQL 8 搭配 PHP 連線時出現 `Illegal mix of collations` |
| 全文索引 | 改用 `ALTER TABLE`，並關閉 stopword | 原寫法搜尋 `Java` 會得到 0 筆；改寫後 MariaDB 也能匯入 |
| 關鍵字搜尋 | 單字、含符號或沒有全文索引時用 `LIKE` | 避免搜不到或語法錯誤 |
| 目錄 | 網頁放在 `public/`，多了 `config.php`、`functions.php` | 避免 SQL 與設定檔被直接下載 |
| 取消請求 | 增加鎖定 `book` 列 | 避免與登錄成交同時發生 |

## 常見問題

| 狀況 | 處理方式 |
|---|---|
| 「無法連線到資料庫」 | 確認 MySQL 已啟動、已匯入 SQL、`config.local.php` 帳密與埠號正確 |
| `could not find driver` | `php.ini` 啟用 `pdo_mysql` |
| `Call to undefined function mb_strlen()` | `php.ini` 啟用 `mbstring` |
| 「尚未啟用 PHP 的 gd 擴充模組」 | 安裝或啟用 `gd`，再重新啟動網站 |
| 中文變亂碼 | 匯入時加上 `--default-character-set=utf8mb4` |
| 8000 埠被占用 | 改用 `php -S localhost:8080 -t public` |

## 已知限制與未來方向

- 每本書最多 4 張圖片；沒有圖片的書以書名色塊代替。
- 沒有管理員角色、忘記密碼、Email 驗證。
- 沒有登入失敗次數限制；正式上線前需補強並使用 HTTPS。
- 可延伸：書目表（ISBN）、站內通知、收藏清單。

