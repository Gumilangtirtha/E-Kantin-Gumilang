from pathlib import Path
base=Path(r"C:\TugasAkhirkelas11RPL\E-kantinGumi")
repls={
 r"app/src/main/java/com/example/ekantin/ui/screens/checkout/MidtransWebViewScreen.kt":[
  ('Text("Pembayaran belum selesai")','Text(stringResource(R.string.payment_not_finished))'),
  ('Text("Pembayaran belum selesai. Yakin ingin keluar?")','Text(stringResource(R.string.payment_exit_confirm))'),
  ('Text("Keluar")','Text(stringResource(R.string.payment_exit))'),
  ('Text("Lanjut Bayar")','Text(stringResource(R.string.payment_continue))'),
  ('title = { Text("Pembayaran") },','title = { Text(stringResource(R.string.payment_title)) },'),
  ('Text("Koneksi terputus", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)','Text(stringResource(R.string.payment_connection_lost), style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)'),
  ('Text("Coba Lagi")','Text(stringResource(R.string.payment_try_again))'),
  ('Text("Kembali ke Pesanan")','Text(stringResource(R.string.payment_back_to_order))'),
 ],
 r"app/src/main/java/com/example/ekantin/ui/screens/checkout/QrisPaymentScreen.kt":[
  ('title = { Text("Pembayaran", fontWeight = FontWeight.Bold) },','title = { Text(stringResource(R.string.payment_title), fontWeight = FontWeight.Bold) },'),
  ('Text("Selesaikan Pembayaran", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.onSurface)','Text(stringResource(R.string.checkout_complete_payment), style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.onSurface)'),
  ('Text("Total Tagihan", color = MaterialTheme.colorScheme.onSurfaceVariant)','Text(stringResource(R.string.checkout_total_bill), color = MaterialTheme.colorScheme.onSurfaceVariant)'),
  ('Text("Saya Sudah Bayar, Cek Sekarang", color = MaterialTheme.colorScheme.primary, fontWeight = FontWeight.SemiBold)','Text(stringResource(R.string.checkout_already_paid), color = MaterialTheme.colorScheme.primary, fontWeight = FontWeight.SemiBold)'),
  ('title = { Text("Pembayaran Berhasil!") },','title = { Text(stringResource(R.string.checkout_payment_success)) },'),
  ('text = { Text("Pembayaran pesanan #$createdOrderId telah terkonfirmasi.") },','text = { Text(stringResource(R.string.checkout_payment_success_msg, createdOrderId ?: 0)) },'),
  ('Text("Lihat Pesanan")','Text(stringResource(R.string.checkout_view_order))'),
 ],
 r"app/src/main/java/com/example/ekantin/ui/screens/checkout/ProductCheckoutScreen.kt":[
  ('title = { Text("Pilih Produk", fontWeight = FontWeight.Bold) },','title = { Text(stringResource(R.string.product_select), fontWeight = FontWeight.Bold) },'),
  ('Text("Memuat detail produk...", color = MaterialTheme.colorScheme.onSurfaceVariant)','Text(stringResource(R.string.product_loading), color = MaterialTheme.colorScheme.onSurfaceVariant)'),
  ('placeholder = { Text("Pesan: (Opsional) Tinggalkan pesan", color = MaterialTheme.colorScheme.onSurfaceVariant) },','placeholder = { Text(stringResource(R.string.product_note_placeholder), color = MaterialTheme.colorScheme.onSurfaceVariant) },'),
  ('Text("Total Pembayaran", color = MaterialTheme.colorScheme.onSurfaceVariant, fontWeight = FontWeight.Medium)','Text(stringResource(R.string.product_total_payment), color = MaterialTheme.colorScheme.onSurfaceVariant, fontWeight = FontWeight.Medium)'),
  ('else Text("Buat Pesanan Sekarang", fontWeight = FontWeight.SemiBold)','else Text(stringResource(R.string.product_create_order), fontWeight = FontWeight.SemiBold)'),
 ],
 r"app/src/main/java/com/example/ekantin/ui/screens/catalog/CatalogScreen.kt":[
  ('Text("Belum ada data untuk ditampilkan.", color = TextDim)','Text(stringResource(R.string.catalog_empty), color = TextDim)'),
  ('Text("Kantin Tutup", color = Color.White, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.labelMedium)','Text(stringResource(R.string.catalog_canteen_closed), color = Color.White, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.labelMedium)'),
  ('Text("Kantin Tutup", color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.labelSmall)','Text(stringResource(R.string.catalog_canteen_closed), color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.labelSmall)'),
  ('? ${"%.1f".format(canteen.rating)} ? ${if (canteen.isOpen) "Buka" else "Tutup"}','★ ${"%.1f".format(canteen.rating)} • ${if (canteen.isOpen) stringResource(R.string.catalog_canteen_open) else stringResource(R.string.catalog_canteen_closed_short)}'),
 ],
}
for path,pairs in repls.items():
    p=base/path
    t=p.read_text(encoding='utf-8')
    for a,b in pairs: t=t.replace(a,b)
    if 'stringResource(' in t and 'import androidx.compose.ui.res.stringResource' not in t:
        t=t.replace('import androidx.compose.ui.text.font.FontWeight','import androidx.compose.ui.res.stringResource\nimport androidx.compose.ui.text.font.FontWeight',1)
    p.write_text(t,encoding='utf-8')
    print('ok',path)
