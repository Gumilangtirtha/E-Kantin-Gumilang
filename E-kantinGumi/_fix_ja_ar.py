from pathlib import Path
import re
base = Path(r"C:\TugasAkhirkelas11RPL\E-kantinGumi\app\src\main\res")
fixes = {
  "checkout_payment_success_msg": {
    "values-ja": "\u6ce8\u6587 #%1$d \u306e\u652f\u6255\u3044\u304c\u78ba\u8a8d\u3055\u308c\u307e\u3057\u305f\u3002",
    "values-ar": "\u062a\u0645 \u062a\u0623\u0643\u064a\u062f \u062f\u0641\u0639 \u0627\u0644\u0637\u0644\u0628 #%1$d.",
  },
  "cd_add_menu": {
    "values-ja": "%1$s\u3092\u8ffd\u52a0",
    "values-ar": "\u0623\u0636\u0641 %1$s",
  },
  "cd_profile_photo": {
    "values-ja": "%1$s\u306e\u30d7\u30ed\u30d5\u30a3\u30fc\u30eb\u5199\u771f",
    "values-ar": "\u0635\u0648\u0631\u0629 \u0627\u0644\u0645\u0644\u0641 \u0627\u0644\u0634\u062e\u0635\u064a \u0644\u0640 %1$s",
  },
  "cd_rating": {"values-ja": "\u8a55\u4fa1", "values-ar": "\u0627\u0644\u062a\u0642\u064a\u064a\u0645"},
  "cd_spicy": {"values-ja": "\u8f9b\u3044", "values-ar": "\u062d\u0627\u0631"},
  "catalog_canteen_closed_msg": {
    "values-ja": "\u7533\u3057\u8a33\u3042\u308a\u307e\u305b\u3093\u3001\u3053\u306e\u98df\u5802\u306f\u73fe\u5728\u9589\u5e97\u3057\u3066\u3044\u307e\u3059\u3002",
    "values-ar": "\u0639\u0630\u0631\u064b\u0627\u060c \u0647\u0630\u0627 \u0627\u0644\u0645\u0642\u0635\u0641 \u0645\u063a\u0644\u0642 \u062d\u0627\u0644\u064a\u064b\u0627.",
  },
}
for loc in ["values-ja","values-ar"]:
    p = base/loc/"strings.xml"
    t = p.read_text(encoding="utf-8")
    for k, v in fixes.items():
        if loc not in v: continue
        pat = rf'<string name="{re.escape(k)}">.*?</string>'
        rep = f'<string name="{k}">{v[loc]}</string>'
        if re.search(pat, t, flags=re.DOTALL):
            t = re.sub(pat, rep, t, count=1, flags=re.DOTALL)
    p.write_text(t, encoding="utf-8", newline="\n")
print("ok")
