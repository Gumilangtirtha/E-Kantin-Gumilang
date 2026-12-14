import pathlib, re
base = pathlib.Path(r"C:\TugasAkhirkelas11RPL\E-kantinGumi\app\src\main\res")
good = {
 'values-ja/strings.xml': {
  'refund_status_title':'返金ステータス','refund_status_pending':'管理者が確認中','refund_status_approved':'返金承認済み',
  'refund_status_rejected':'返金却下','refund_amount_label':'返金額','refund_admin_note':'管理者メモ'
 },
 'values-ar/strings.xml': {
  'refund_status_title':'حالة الاسترداد','refund_status_pending':'قيد مراجعة المسؤول','refund_status_approved':'تمت الموافقة على الاسترداد',
  'refund_status_rejected':'تم رفض الاسترداد','refund_amount_label':'مبلغ الاسترداد','refund_admin_note':'ملاحظة المسؤول'
 }
}
for loc, kv in good.items():
    p = base / loc
    t = p.read_text(encoding='utf-8', errors='replace')
    for k, v in kv.items():
        t = re.sub(rf'<string name="{re.escape(k)}">.*?</string>', f'<string name="{k}">{v}</string>', t, count=1)
    p.write_text(t, encoding='utf-8', newline='\n')
print('ok')
