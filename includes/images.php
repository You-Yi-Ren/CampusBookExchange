<?php
/** 書籍圖片：檢查上傳檔案，並統一轉成 900×1200 的 JPEG */

const IMAGE_SLOTS  = [1 => '封面', 2 => '目錄 1', 3 => '目錄 2', 4 => '目錄 3'];
const IMAGE_WIDTH  = 900;
const IMAGE_HEIGHT = 1200;
const IMAGE_MAX_BYTES  = 5 * 1024 * 1024;
const IMAGE_MAX_PIXELS = 25_000_000;

/**
 * 讀取表單的 image1～image4，回傳 [ImageNo => JPEG 內容]，沒選檔案的不列入。
 * 不合格時丟出 DomainException（訊息直接顯示給使用者）。
 */
function uploaded_images(): array
{
    $images = [];
    foreach (IMAGE_SLOTS as $no => $label) {
        $f = $_FILES["image$no"] ?? null;
        if ($f === null || $f['error'] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > IMAGE_MAX_BYTES) {
            throw new DomainException("{$label}的檔案太大，請換一張較小的圖片");
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            throw new DomainException("{$label}上傳失敗，請再試一次");
        }
        $images[$no] = normalize_image($f['tmp_name'], $label);
    }
    return $images;
}

/** 重新編碼：統一尺寸與格式，同時去除 GPS 等中繼資料與夾帶的內容 */
function normalize_image(string $path, string $label): string
{
    if (!extension_loaded('gd')) {
        throw new DomainException('伺服器尚未啟用 PHP 的 gd 擴充模組，無法處理圖片');
    }
    // 依檔案內容判斷格式，不相信副檔名與瀏覽器回報的類型
    $info = @getimagesize($path);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        throw new DomainException("{$label}須為 JPG 或 PNG 圖片");
    }
    if ($info[0] * $info[1] > IMAGE_MAX_PIXELS) {
        throw new DomainException("{$label}的尺寸太大，請換一張較小的圖片");
    }
    ini_set('memory_limit', '256M');
    $src = $info[2] === IMAGETYPE_JPEG ? @imagecreatefromjpeg($path) : @imagecreatefrompng($path);
    if (!$src) {
        throw new DomainException("{$label}的圖片檔已損壞");
    }
    // 手機照片的方向記在 EXIF，重新編碼前先轉正
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $angle = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($path)['Orientation'] ?? 1] ?? 0;
        $src = $angle ? imagerotate($src, $angle, 0) : $src;
    }
    // 等比例縮放後置中，四周補白，不裁切內容
    $w = imagesx($src);
    $h = imagesy($src);
    $scale = min(IMAGE_WIDTH / $w, IMAGE_HEIGHT / $h);
    $nw = max(1, (int)round($w * $scale));
    $nh = max(1, (int)round($h * $scale));
    $dst = imagecreatetruecolor(IMAGE_WIDTH, IMAGE_HEIGHT);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, intdiv(IMAGE_WIDTH - $nw, 2), intdiv(IMAGE_HEIGHT - $nh, 2), 0, 0, $nw, $nh, $w, $h);
    ob_start();
    imagejpeg($dst, null, 82);
    return ob_get_clean();
}

/** 新增或替換圖片（須在交易中、確認擁有權之後呼叫） */
function save_images(int $bookId, array $images): void
{
    foreach ($images as $no => $data) {
        query(
            'INSERT INTO book_image (BookID, ImageNo, ImageData) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE ImageData = ?, UploadedAt = CURRENT_TIMESTAMP',
            [$bookId, $no, $data, $data]
        );
    }
}

/** 某本書的圖片清單：[ImageNo => 網址]，不讀取圖片內容 */
function book_images(int $bookId): array
{
    $urls = [];
    foreach (query('SELECT ImageNo, UploadedAt FROM book_image WHERE BookID = ? ORDER BY ImageNo', [$bookId]) as $r) {
        $urls[$r['ImageNo']] = image_url($bookId, $r['ImageNo'], $r['UploadedAt']);
    }
    return $urls;
}

/** 網址帶上傳時間，換圖後瀏覽器才不會顯示舊圖 */
function image_url(int $bookId, int $no, string $uploadedAt): string
{
    return "image.php?id=$bookId&no=$no&v=" . strtotime($uploadedAt);
}

/** 刊登與修改共用的上傳欄位。$current 為現有圖片 */
function image_fields(array $current = []): void
{
    ?>
  <fieldset>
    <legend>書籍圖片（選填）</legend>
    <p class="muted">JPG 或 PNG，會自動轉成同一尺寸。請拍封面與目錄，有劃線或破損也可以拍給買家看。</p>
    <div class="slots">
      <?php foreach (IMAGE_SLOTS as $no => $label): ?>
      <div>
        <label class="slot">
          <img <?= isset($current[$no]) ? 'src="' . h($current[$no]) . '"' : 'hidden' ?> alt="<?= $label ?>預覽">
          <span><?= $label ?></span>
          <input type="file" name="image<?= $no ?>" accept="image/jpeg,image/png" data-image>
        </label>
        <?php if (isset($current[$no])): ?>
          <label class="check"><input type="checkbox" name="remove<?= $no ?>" value="1"> 刪除</label>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </fieldset>
    <?php
}
