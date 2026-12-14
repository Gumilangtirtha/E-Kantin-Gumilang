import pathlib, re
base = pathlib.Path(r"C:\TugasAkhirkelas11RPL\E-kantinGumi\app\src\main\res")
good = {
 'values-ja/strings.xml': {
  'help_contact_whatsapp':'WhatsAppで管理者に連絡',
  'rules_title':'コミュニティルール','rules_section':'利用ガイドライン',
  'rules_intro':'E-Kantinを皆にとって安全で快適に利用するため、以下のルールを守ってください。',
  'rules_1_title':'丁寧な言葉を使う','rules_1_body':'アプリ内でコミュニケーションする際は、販売者や他のユーザーを尊重してください。',
  'rules_2_title':'責任を持って注文する','rules_2_body':'チェックアウトと支払いの前に注文内容が正しいことを確認してください。',
  'rules_3_title':'アカウントの安全を守る','rules_3_body':'パスワードやOTPを、管理者を名乗る人物を含め誰とも共有しないでください。',
  'rules_4_title':'正直なレビューを書く','rules_4_body':'実際の体験に基づいたレビューを投稿し、食堂サービスの向上にご協力ください。',
  'rules_5_title':'問題を明確に報告する','rules_5_body':'問題を報告する際は、注文番号と関連する証拠を添えてください。'
 },
 'values-ar/strings.xml': {
  'help_contact_whatsapp':'تواصل مع المسؤول عبر واتساب',
  'rules_title':'قواعد المجتمع','rules_section':'إرشادات الاستخدام',
  'rules_intro':'يرجى اتباع هذه القواعد للحفاظ على تجربة آمنة ومريحة للجميع في E-Kantin.',
  'rules_1_title':'استخدم لغة محترمة','rules_1_body':'احترم البائعين والمستخدمين الآخرين عند التواصل داخل التطبيق.',
  'rules_2_title':'اطلب بمسؤولية','rules_2_body':'تأكد من صحة طلبك قبل الدفع وإتمام الشراء.',
  'rules_3_title':'حافظ على أمان حسابك','rules_3_body':'لا تشارك كلمة المرور أو رمز OTP مع أي شخص، حتى لو ادعى أنه مسؤول.',
  'rules_4_title':'قدم تقييمات صادقة','rules_4_body':'اكتب تقييمات مبنية على تجربة حقيقية للمساعدة في تحسين جودة الخدمة.',
  'rules_5_title':'أبلغ عن المشاكل بوضوح','rules_5_body':'أرفق رقم الطلب والأدلة ذات الصلة عند الإبلاغ عن مشكلة.'
 }
}
for loc, kv in good.items():
    p = base / loc
    t = p.read_text(encoding='utf-8', errors='replace')
    for k, v in kv.items():
        t = re.sub(rf'<string name="{re.escape(k)}">.*?</string>', f'<string name="{k}">{v}</string>', t, count=1)
    p.write_text(t, encoding='utf-8', newline='\n')
print('ok')
