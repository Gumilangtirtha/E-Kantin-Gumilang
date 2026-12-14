import pathlib, re
base = pathlib.Path(r"C:\TugasAkhirkelas11RPL\E-kantinGumi\app\src\main\res")
good = {
 'values-ja/strings.xml': {
  'refund_title':'返金申請','refund_reason':'返金理由','refund_reason_hint':'注文の問題を説明してください...',
  'refund_proof_photo':'証拠写真（任意）','refund_add_photo':'証拠写真を追加','refund_change_photo':'タップして写真を変更',
  'refund_submit':'返金申請を送信','refund_success':'返金申請が正常に送信されました','refund_error_reason':'返金理由は必須です',
  'order_detail_request_refund':'返金を申請'
 },
 'values-ar/strings.xml': {
  'refund_title':'طلب استرداد الأموال','refund_reason':'سبب الاسترداد','refund_reason_hint':'اشرح مشكلة طلبك...',
  'refund_proof_photo':'صورة الإثبات (اختياري)','refund_add_photo':'إضافة صورة إثبات','refund_change_photo':'اضغط لتغيير الصورة',
  'refund_submit':'إرسال طلب الاسترداد','refund_success':'تم إرسال طلب الاسترداد بنجاح','refund_error_reason':'سبب الاسترداد مطلوب',
  'order_detail_request_refund':'طلب استرداد'
 }
}
for loc, kv in good.items():
    p = base / loc
    t = p.read_text(encoding='utf-8', errors='replace')
    for k, v in kv.items():
        t = re.sub(rf'<string name="{re.escape(k)}">.*?</string>', f'<string name="{k}">{v}</string>', t, count=1)
    p.write_text(t, encoding='utf-8', newline='\n')
print('ok')
