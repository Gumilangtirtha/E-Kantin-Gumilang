<x-mail::message>
# Reset Password E-Kantin

Halo {{ $user->name }},

Kami menerima permintaan untuk mereset password akun E-Kantin Anda.

Gunakan token reset password berikut di aplikasi E-Kantin:

<x-mail::panel>
{{ $token }}
</x-mail::panel>

**Petunjuk:**
1. Buka aplikasi E-Kantin.
2. Pilih menu Lupa Password / Reset Password.
3. Masukkan email Anda, token di atas, dan password baru.

Token ini berlaku selama **{{ $expireMinutes }} menit**.

Jika Anda tidak merasa meminta reset password, abaikan email ini. Password akun Anda tidak akan berubah.

Terima kasih,<br>
{{ config('app.name', 'E-Kantin') }}
</x-mail::message>
