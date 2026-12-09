// 全ページ共通
// フォームの二重送信を防ぐ（Enter の連打や、応答を待つ間のもう一度クリックなど）
document.addEventListener('submit', (e) => {
    if (e.defaultPrevented) return; // 削除の確認で「キャンセル」した場合など
    const form = e.target;
    if (form.dataset.submitting) {
        e.preventDefault();
        return;
    }
    form.dataset.submitting = '1';
    // 送信中に押されたボタンの name/value が送られなくならないよう、送信が始まってから無効にする
    const button = e.submitter ?? form.querySelector('[type="submit"]');
    if (button) {
        setTimeout(() => {
            button.disabled = true;
            button.classList.add('is-busy');
        }, 0);
    }
});

// 「戻る」でページに戻ってきたときは、ボタンを元に戻す
window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    document.querySelectorAll('form[data-submitting]').forEach((form) => {
        delete form.dataset.submitting;
        form.querySelectorAll('.is-busy').forEach((button) => {
            button.disabled = false;
            button.classList.remove('is-busy');
        });
    });
});
