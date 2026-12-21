<!DOCTYPE html><html lang="id"><body style="font-family:Arial,sans-serif;color:#241E1A;background:#F2ECE4;padding:24px">
<div style="max-width:480px;margin:0 auto;background:#fff;border-radius:14px;padding:24px">
<h2 style="margin:0 0 10px">Halo, {{ $user->name }}</h2>
<p>Admin Ordino Coffee membuatkan akun {{ mb_strtolower($user->roleLabel()) }} untukmu.</p>
<p>Email: <b>{{ $user->email }}</b><br>Kata sandi sementara: <b style="font-family:monospace;font-size:16px">{{ $password }}</b></p>
<p>Masuk di <a href="{{ route('login') }}">{{ route('login') }}</a>. Kamu akan diminta mengganti kata sandi saat masuk pertama.</p>
</div></body></html>
