-- Campus BookExchange 資料庫綱要（MySQL 8.0.16+；MariaDB 10.6+ 亦可）
-- 匯入方式：mysql -u root -p --default-character-set=utf8mb4 -e "source database/schema.sql"
-- 注意：本檔會先刪除並重建 campus_book_exchange 資料庫！

SET NAMES utf8mb4;

DROP DATABASE IF EXISTS campus_book_exchange;
CREATE DATABASE campus_book_exchange CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campus_book_exchange;

-- (1) 會員
CREATE TABLE member (
  StudentID    VARCHAR(20)  NOT NULL,
  Name         VARCHAR(50)  NOT NULL,
  Email        VARCHAR(100) NOT NULL,
  LineID       VARCHAR(50)  NULL,
  PasswordHash VARCHAR(255) NOT NULL,
  CreatedAt    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (StudentID),
  UNIQUE KEY uk_member_email (Email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- (2) 學科分類
CREATE TABLE category (
  CategoryID   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  CategoryName VARCHAR(50)  NOT NULL,
  Description  VARCHAR(255) NULL,
  PRIMARY KEY (CategoryID),
  UNIQUE KEY uk_category_name (CategoryName)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- (3) 二手書刊登
CREATE TABLE book (
  BookID        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  Title         VARCHAR(255) NOT NULL,
  Author        VARCHAR(100) NULL,
  Price         INT UNSIGNED NOT NULL,
  BookCondition ENUM('new','like_new','good','fair','marked') NOT NULL,
  Note          VARCHAR(500) NULL,
  ListedAt      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UpdatedAt     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  SellerID      VARCHAR(20)  NOT NULL,
  CategoryID    INT UNSIGNED NOT NULL,
  PRIMARY KEY (BookID),
  KEY idx_book_seller (SellerID),
  KEY idx_book_cat_price (CategoryID, Price),
  CONSTRAINT chk_book_price CHECK (Price <= 100000),
  CONSTRAINT fk_book_seller FOREIGN KEY (SellerID)
    REFERENCES member (StudentID) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_book_category FOREIGN KEY (CategoryID)
    REFERENCES category (CategoryID) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 中文全文索引（ngram 為 MySQL 專屬）。
-- /*!80000 ... */ 是版本條件註解：MySQL 8.0 會執行，MariaDB（含 XAMPP）會略過，
-- 略過時網站自動改用 LIKE 搜尋。
-- 必須關閉 stopword：預設停用詞表含 a、i 等字母，ngram 會丟掉所有含這些字母的詞元，
-- 導致 Java 之類的英文關鍵字搜不到。
/*!80000 SET SESSION innodb_ft_enable_stopword = OFF */;
/*!80000 ALTER TABLE book ADD FULLTEXT KEY ft_book_title_author (Title, Author) WITH PARSER ngram */;

-- (4) 書籍圖片：1 為封面，2～4 為目錄。圖片直接存資料庫，刪除刊登時由外鍵一併刪除
CREATE TABLE book_image (
  BookID     INT UNSIGNED     NOT NULL,
  ImageNo    TINYINT UNSIGNED NOT NULL,
  ImageData  MEDIUMBLOB       NOT NULL,
  UploadedAt DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (BookID, ImageNo),
  CONSTRAINT chk_image_no CHECK (ImageNo BETWEEN 1 AND 4),
  CONSTRAINT fk_image_book FOREIGN KEY (BookID)
    REFERENCES book (BookID) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- (5) 購買請求（預約關聯，M:N）
CREATE TABLE purchase_request (
  BookID      INT UNSIGNED NOT NULL,
  BuyerID     VARCHAR(20)  NOT NULL,
  Message     VARCHAR(300) NULL,
  State       ENUM('pending','accepted','rejected','cancelled') NOT NULL DEFAULT 'pending',
  RequestedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (BookID, BuyerID),
  KEY idx_req_buyer (BuyerID),
  CONSTRAINT fk_req_book FOREIGN KEY (BookID)
    REFERENCES book (BookID) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_req_buyer FOREIGN KEY (BuyerID)
    REFERENCES member (StudentID) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- (6) 成交紀錄
CREATE TABLE trade (
  BookID     INT UNSIGNED NOT NULL,
  BuyerID    VARCHAR(20)  NOT NULL,
  FinalPrice INT UNSIGNED NOT NULL,
  TradedAt   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (BookID),
  KEY idx_trade_buyer (BuyerID),
  CONSTRAINT chk_trade_price CHECK (FinalPrice <= 100000),
  CONSTRAINT fk_trade_request FOREIGN KEY (BookID, BuyerID)
    REFERENCES purchase_request (BookID, BuyerID) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- (7) 書籍狀態檢視表：狀態由資料推導，不另存欄位
CREATE VIEW v_book_status AS
SELECT b.BookID,
       -- COLLATE 不可省略：否則不同定序的連線（PHP、Workbench）比較 BookStatus 時，
       -- MySQL 8 會出現 Illegal mix of collations
       (CASE
         WHEN t.BookID IS NOT NULL THEN 'sold'
         WHEN EXISTS (SELECT 1 FROM purchase_request r
                      WHERE r.BookID = b.BookID AND r.State = 'accepted') THEN 'reserved'
         ELSE 'available'
       END) COLLATE utf8mb4_unicode_ci AS BookStatus
FROM book b
LEFT JOIN trade t ON t.BookID = b.BookID;

-- 觸發器：C1 買家 ≠ 賣家；C3 成交須經已接受的請求
DELIMITER //
CREATE TRIGGER trg_req_not_self BEFORE INSERT ON purchase_request
FOR EACH ROW
BEGIN
  IF NEW.BuyerID = (SELECT SellerID FROM book WHERE BookID = NEW.BookID) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'C1: buyer cannot request own book';
  END IF;
END//

CREATE TRIGGER trg_trade_accepted BEFORE INSERT ON trade
FOR EACH ROW
BEGIN
  IF (SELECT State FROM purchase_request
      WHERE BookID = NEW.BookID AND BuyerID = NEW.BuyerID) <> 'accepted' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'C3: request is not accepted';
  END IF;
END//
DELIMITER ;
