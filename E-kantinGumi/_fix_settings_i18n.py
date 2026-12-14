import pathlib, re
base = pathlib.Path(r"C:\TugasAkhirkelas11RPL\E-kantinGumi\app\src\main\res")
good = {
 'values-ja/strings.xml': {
  'chat_sound':'チャットメッセージ音','chat_sound_sub':'新しいチャットメッセージ受信時に音を鳴らす',
  'chat_vibration':'チャットのバイブレーション','chat_vibration_sub':'新しいチャットメッセージでバイブレーションを有効にする',
  'privacy_private_profile':'他のユーザーからプロフィールを非表示','privacy_private_profile_sub':'あなたのプロフィールは他のユーザーに表示されません',
  'order_auto_confirm':'完了した注文を自動確認','order_auto_confirm_sub':'注文完了時に自動確認（ローカル設定のみ）'
 },
 'values-ar/strings.xml': {
  'chat_sound':'صوت رسائل الدردشة','chat_sound_sub':'تشغيل صوت عند وصول رسالة دردشة جديدة',
  'chat_vibration':'اهتزاز الدردشة','chat_vibration_sub':'تفعيل الاهتزاز لرسائل الدردشة الجديدة',
  'privacy_private_profile':'إخفاء الملف الشخصي عن المستخدمين الآخرين','privacy_private_profile_sub':'لن يكون ملفك الشخصي مرئيًا للمستخدمين الآخرين',
  'order_auto_confirm':'تأكيد الطلبات المكتملة تلقائيًا','order_auto_confirm_sub':'تأكيد تلقائي عند اكتمال الطلب (تفضيل محلي فقط)'
 }
}
for loc, kv in good.items():
    p = base / loc
    t = p.read_text(encoding='utf-8', errors='replace')
    for k, v in kv.items():
        t = re.sub(rf'<string name="{re.escape(k)}">.*?</string>', f'<string name="{k}">{v}</string>', t, count=1)
    p.write_text(t, encoding='utf-8', newline='\n')
print('ok')
