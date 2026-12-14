from pathlib import Path
base=Path(r"C:\TugasAkhirkelas11RPL\E-kantinGumi\app\src\main\res")
fixes={
 "checkout_payment_success_msg": {
  "values":"Pembayaran pesanan #%1$d telah terkonfirmasi.",
  "values-en":"Payment for order #%1$d has been confirmed.",
  "values-ja":"注文 #%1$d の支払いが確認されました。",
  "values-ar":"تم تأكيد دفع الطلب #%1$d.",
 },
 "cd_add_menu": {
  "values":"Tambah %1$s","values-en":"Add %1$s","values-ja":"%1$sを追加","values-ar":"أضف %1$s",
 },
 "cd_rating":{"values":"Rating","values-en":"Rating","values-ja":"評価","values-ar":"التقييم"},
 "cd_profile_photo":{
  "values":"Foto profil %1$s","values-en":"Profile photo of %1$s","values-ja":"%1$sのプロフィール写真","values-ar":"صورة الملف الشخصي لـ %1$s",
 },
 "cd_spicy":{"values":"Pedas","values-en":"Spicy","values-ja":"辛い","values-ar":"حار"},
 "catalog_canteen_closed_msg":{
  "values":"Maaf, kantin ini sedang tutup.","values-en":"Sorry, this canteen is currently closed.","values-ja":"申し訳ありません、この食堂は現在閉店しています。","values-ar":"عذرًا، هذا المقصف مغلق حاليًا.",
 },
}
import re
for loc in ["values","values-en","values-ja","values-ar"]:
    p=base/loc/"strings.xml"
    t=p.read_text(encoding="utf-8")
    for k,v in fixes.items():
        pat=rf'<string name="{re.escape(k)}">.*?</string>'
        rep=f'<string name="{k}">{v[loc]}</string>'
        if re.search(pat,t,flags=re.DOTALL):
            t=re.sub(pat,rep,t,flags=re.DOTALL)
        else:
            t=t.replace("</resources>",rep+"\n</resources>",1)
    p.write_text(t,encoding="utf-8",newline="\n")
print("ok")
