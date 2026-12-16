// 選擇圖片後：先在瀏覽器縮小（手機照片常超過上傳上限），再顯示預覽
const MAX_W = 900, MAX_H = 1200;

document.querySelectorAll('input[data-image]').forEach((input) => {
  const preview = input.closest('.slot').querySelector('img');
  const original = preview.getAttribute('src');

  input.addEventListener('change', async () => {
    const file = input.files[0];
    if (!file) return show(original);
    const submit = input.form.querySelector('button:not([type=button])');
    submit.disabled = true; // 處理完才能送出
    try {
      if (!['image/jpeg', 'image/png'].includes(file.type)) throw new Error();
      const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
      const scale = Math.min(1, MAX_W / bitmap.width, MAX_H / bitmap.height);
      const canvas = document.createElement('canvas');
      canvas.width = Math.max(1, Math.round(bitmap.width * scale));
      canvas.height = Math.max(1, Math.round(bitmap.height * scale));
      const ctx = canvas.getContext('2d');
      ctx.fillStyle = '#fff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', 0.9));
      const list = new DataTransfer();
      list.items.add(new File([blob], 'image.jpg', { type: 'image/jpeg' }));
      input.files = list.files;
      show(URL.createObjectURL(blob));
    } catch {
      input.value = '';
      show(original);
      alert('無法讀取這張圖片，請選擇 JPG 或 PNG 檔');
    } finally {
      submit.disabled = false;
    }
  });

  function show(src) {
    preview.hidden = !src;
    if (src) preview.src = src;
  }
});

// 書籍詳情：點縮圖切換大圖
document.querySelectorAll('.thumbs a').forEach((link) => {
  link.addEventListener('click', (e) => {
    e.preventDefault();
    const main = document.querySelector('.gallery .main');
    main.href = link.href;
    main.querySelector('img').src = link.href;
    main.querySelector('img').alt = link.querySelector('img').alt;
    document.querySelectorAll('.thumbs a').forEach((a) => a.toggleAttribute('aria-current', a === link));
  });
});
