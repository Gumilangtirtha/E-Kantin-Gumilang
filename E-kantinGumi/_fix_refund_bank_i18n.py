from pathlib import Path
import re
base=Path(r"C:\TugasAkhirkelas11RPL\E-kantinGumi\app\src\main\res")
fixes={
 "refund_bank_account":{"values-ja":"返金先口座","values-ar":"حساب استرداد الأموال"},
 "refund_bank_select":{"values-ja":"銀行口座を選択","values-ar":"اختر حسابًا بنكيًا"},
 "refund_bank_required":{"values-ja":"返金先口座を選択してください","values-ar":"اختر حساب استرداد الأموال"},
 "refund_no_bank":{"values-ja":"銀行口座がまだありません。返金を受け取るには口座を追加してください。","values-ar":"ليس لديك حساب بنكي بعد. أضف حسابًا لتلقي الاسترداد."},
 "refund_add_bank":{"values-ja":"口座を追加","values-ar":"إضافة حساب بنكي"},
}
for loc in ["values-ja","values-ar"]:
    p=base/loc/"strings.xml"
    t=p.read_text(encoding="utf-8")
    for k,v in fixes.items():
        pat=rf'<string name="{re.escape(k)}">.*?</string>'
        rep=f'<string name="{k}">{v[loc]}</string>'
        t=re.sub(pat,rep,t,count=1,flags=re.DOTALL)
    p.write_text(t,encoding="utf-8",newline="\n")
print("ok")
