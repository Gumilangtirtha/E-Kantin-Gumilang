<x-mail::message>
# Password Berhasil Diubah

Halo {{ $user->name }},

Password akun E-Kantin Anda berhasil diubah.

**Detail perubahan:**
- Waktu perubahan: {{ $changedAt }}
- IP: {{ $ipAddress ?? '-' }}
- Perangkat: {{ $userAgent ?? '-' }}

Jika Anda tidak melakukan perubahan ini, segera hubungi admin dan amankan akun.

Terima kasih,<br>
{{ config('app.name', 'E-Kantin') }}
</x-mail::message>
