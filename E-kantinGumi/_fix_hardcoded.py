from pathlib import Path

repls = {
 r"app/src/main/java/com/example/ekantin/ui/screens/address/AddEditAddressScreen.kt": [
  ('OutlinedTextField(label, { label = it }, label = { Text("Label (Rumah/Kantor)") }, modifier = Modifier.fillMaxWidth(), singleLine = true)',
   'OutlinedTextField(label, { label = it }, label = { Text(stringResource(R.string.address_label)) }, modifier = Modifier.fillMaxWidth(), singleLine = true)'),
  ('OutlinedTextField(nama, { nama = it }, label = { Text("Nama Penerima") }, modifier = Modifier.fillMaxWidth(), singleLine = true)',
   'OutlinedTextField(nama, { nama = it }, label = { Text(stringResource(R.string.address_recipient)) }, modifier = Modifier.fillMaxWidth(), singleLine = true)'),
  ('OutlinedTextField(noHp, { noHp = it }, label = { Text("No. HP") }, modifier = Modifier.fillMaxWidth(), singleLine = true)',
   'OutlinedTextField(noHp, { noHp = it }, label = { Text(stringResource(R.string.address_phone)) }, modifier = Modifier.fillMaxWidth(), singleLine = true)'),
  ('OutlinedTextField(alamat, { alamat = it }, label = { Text("Alamat Lengkap") }, modifier = Modifier.fillMaxWidth(), minLines = 3)',
   'OutlinedTextField(alamat, { alamat = it }, label = { Text(stringResource(R.string.address_full)) }, modifier = Modifier.fillMaxWidth(), minLines = 3)'),
  ('Text("Jadikan alamat utama")','Text(stringResource(R.string.address_primary))'),
  ('else Text("Simpan")','else Text(stringResource(R.string.address_save))'),
  ('Text(if (addressId == null) "Tambah Alamat" else "Edit Alamat", fontWeight = FontWeight.Bold)',
   'Text(if (addressId == null) stringResource(R.string.address_add) else stringResource(R.string.address_edit), fontWeight = FontWeight.Bold)'),
  ('Icon(Icons.AutoMirrored.Filled.ArrowBack, "Kembali")','Icon(Icons.AutoMirrored.Filled.ArrowBack, stringResource(R.string.back))'),
 ],
 r"app/src/main/java/com/example/ekantin/ui/screens/address/AddressScreen.kt": [
  ('Text("Alamat Saya", fontWeight = FontWeight.Bold)','Text(stringResource(R.string.address_title), fontWeight = FontWeight.Bold)'),
  ('Icon(Icons.AutoMirrored.Filled.ArrowBack, "Kembali")','Icon(Icons.AutoMirrored.Filled.ArrowBack, stringResource(R.string.back))'),
  ('Icon(Icons.Default.Add, "Tambah Alamat")','Icon(Icons.Default.Add, stringResource(R.string.address_add))'),
  ('Text("Belum ada alamat. Tambahkan alamat pengiriman.", Modifier.align(Alignment.Center).padding(24.dp), color = MaterialTheme.colorScheme.onSurfaceVariant)',
   'Text(stringResource(R.string.address_empty), Modifier.align(Alignment.Center).padding(24.dp), color = MaterialTheme.colorScheme.onSurfaceVariant)'),
  ('AssistChip(onClick = {}, label = { Text("Utama") })','AssistChip(onClick = {}, label = { Text(stringResource(R.string.address_primary_badge)) })'),
  ('Text("Edit") }','Text(stringResource(R.string.address_edit_btn)) }'),
  ('Text("Hapus") }','Text(stringResource(R.string.address_delete_btn)) }'),
  ('address.label.orEmpty().ifBlank { "Alamat" }','address.label.orEmpty().ifBlank { stringResource(R.string.address_title) }'),
 ],
 r"app/src/main/java/com/example/ekantin/ui/screens/bank/BankAccountScreen.kt": [
  ('Text("Kartu / Rekening Bank", fontWeight = FontWeight.Bold)','Text(stringResource(R.string.bank_title), fontWeight = FontWeight.Bold)'),
  ('Icon(Icons.AutoMirrored.Filled.ArrowBack, "Kembali")','Icon(Icons.AutoMirrored.Filled.ArrowBack, stringResource(R.string.back))'),
  ('Icon(Icons.Default.Add, "Tambah")','Icon(Icons.Default.Add, stringResource(R.string.bank_add))'),
  ('Text("Belum ada rekening. Tambahkan untuk keperluan refund.", color = MaterialTheme.colorScheme.onSurfaceVariant)',
   'Text(stringResource(R.string.bank_empty), color = MaterialTheme.colorScheme.onSurfaceVariant)'),
  ('Text("Edit") }','Text(stringResource(R.string.address_edit_btn)) }'),
  ('Text("Hapus") }','Text(stringResource(R.string.address_delete_btn)) }'),
  ('Text(if (editId == null) "Tambah Rekening" else "Edit Rekening")','Text(if (editId == null) stringResource(R.string.bank_add) else stringResource(R.string.bank_edit))'),
  ('label = { Text("Nama Bank") }','label = { Text(stringResource(R.string.bank_name)) }'),
  ('label = { Text("Nomor Rekening") }','label = { Text(stringResource(R.string.bank_number)) }'),
  ('label = { Text("Nama Pemilik") }','label = { Text(stringResource(R.string.bank_owner)) }'),
  ('{ Text("Simpan") } },','{ Text(stringResource(R.string.bank_save)) } },'),
  ('{ Text("Batal") } }','{ Text(stringResource(R.string.bank_cancel)) } }'),
 ],
 r"app/src/main/java/com/example/ekantin/ui/screens/profile/SecurityAccountScreen.kt": [
  ('Text("Keamanan & Akun", fontWeight = FontWeight.Bold)','Text(stringResource(R.string.security_title), fontWeight = FontWeight.Bold)'),
  ('Icon(Icons.AutoMirrored.Filled.ArrowBack, "Kembali")','Icon(Icons.AutoMirrored.Filled.ArrowBack, stringResource(R.string.back))'),
  ('Text("Ubah Password", fontWeight = FontWeight.SemiBold)','Text(stringResource(R.string.security_change_password), fontWeight = FontWeight.SemiBold)'),
  ('Text("Perbarui password akun Anda.", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)','Text(stringResource(R.string.security_change_password_desc), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)'),
  ('{ Text("Ubah Password") }','{ Text(stringResource(R.string.security_change_password)) }'),
  ('Text("Ubah Email", fontWeight = FontWeight.SemiBold)','Text(stringResource(R.string.security_change_email), fontWeight = FontWeight.SemiBold)'),
  ('label = { Text("Email baru") }','label = { Text(stringResource(R.string.security_new_email)) }'),
  ('label = { Text("Password saat ini") }','label = { Text(stringResource(R.string.security_current_password)) }'),
  ('else Text("Simpan Email")','else Text(stringResource(R.string.security_save_email))'),
  ('Text("Sesi Perangkat", fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.error)','Text(stringResource(R.string.security_session_title), fontWeight = FontWeight.SemiBold, color = MaterialTheme.colorScheme.error)'),
  ('Text("Logout dari semua perangkat yang sedang login.", style = MaterialTheme.typography.bodySmall)','Text(stringResource(R.string.security_session_desc), style = MaterialTheme.typography.bodySmall)'),
  ('{ Text("Logout dari Semua Perangkat") }','{ Text(stringResource(R.string.security_logout_all)) }'),
 ],
}
base = Path(r"C:\TugasAkhirkelas11RPL\E-kantinGumi")
for path, pairs in repls.items():
    p = base / path
    t = p.read_text(encoding='utf-8')
    for a,b in pairs:
        t = t.replace(a,b)
    if 'stringResource(' in t and 'import androidx.compose.ui.res.stringResource' not in t:
        t = t.replace('import androidx.compose.ui.text.font.FontWeight','import androidx.compose.ui.res.stringResource\nimport androidx.compose.ui.text.font.FontWeight',1)
    p.write_text(t, encoding='utf-8')
    print('ok', path)
