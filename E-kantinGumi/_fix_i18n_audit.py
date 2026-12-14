from pathlib import Path

base = Path(r"C:\TugasAkhirkelas11RPL\E-kantinGumi")
res = base / "app/src/main/res"

# Add missing strings referenced by recent patches
new = {
 "cd_add_menu": {
  "values": "Tambah %1$s",
  "values-en": "Add %1$s",
  "values-ja": "%1$sを追加",
  "values-ar": "أضف %1$s",
 },
 "cd_rating": {
  "values": "Rating",
  "values-en": "Rating",
  "values-ja": "評価",
  "values-ar": "التقييم",
 },
 "cd_profile_photo": {
  "values": "Foto profil %1$s",
  "values-en": "Profile photo of %1$s",
  "values-ja": "%1$sのプロフィール写真",
  "values-ar": "صورة الملف الشخصي لـ %1$s",
 },
 "cd_spicy": {
  "values": "Pedas",
  "values-en": "Spicy",
  "values-ja": "辛い",
  "values-ar": "حار",
 },
 "catalog_canteen_closed_msg": {
  "values": "Maaf, kantin ini sedang tutup.",
  "values-en": "Sorry, this canteen is currently closed.",
  "values-ja": "申し訳ありません、この食堂は現在閉店しています。",
  "values-ar": "عذرًا، هذا المقصف مغلق حاليًا.",
 },
}

for loc in ["values","values-en","values-ja","values-ar"]:
    p = res/loc/"strings.xml"
    t = p.read_text(encoding="utf-8")
    for k,v in new.items():
        if f'name="{k}"' not in t:
            t = t.replace("</resources>", f'    <string name="{k}">{v[loc]}</string>\n</resources>', 1)
    p.write_text(t, encoding="utf-8", newline="\n")

# Fix CatalogScreen closedMsg
p = base/"app/src/main/java/com/example/ekantin/ui/screens/catalog/CatalogScreen.kt"
t = p.read_text(encoding="utf-8")
if "closedMsg" not in t:
    t = t.replace(
        "val snackbarHostState = remember { SnackbarHostState() }\n    val scope = rememberCoroutineScope()",
        "val snackbarHostState = remember { SnackbarHostState() }\n    val scope = rememberCoroutineScope()\n    val closedMsg = stringResource(R.string.catalog_canteen_closed_msg)",
        1
    )
    p.write_text(t, encoding="utf-8")
    print("catalog fixed")
else:
    print("catalog ok")

print("strings ok")
