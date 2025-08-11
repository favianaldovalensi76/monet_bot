@extends('layouts.app')

@section('title', 'Pengaturan Bot')
@section('page_title', 'Pengaturan Bot')

@section('content')
    <div class="card p-20">
        <h2 class="card-title mb-20">Pengaturan Bot Telegram</h2>
        <form action="#" method="POST">
            @csrf
            <div class="form-group">
                <label for="botToken">Telegram Bot Token:</label>
                <input type="text" id="botToken" name="bot_token" class="form-control" placeholder="Masukkan token bot Telegram Anda" value="{{ config('services.telegram_bot.token') ?? '' }}">
                <small class="text-light">Dapatkan token dari @BotFather di Telegram.</small>
            </div>
            <div class="form-group">
                <label for="defaultChatId">Default Chat ID (Grup Laporan):</label>
                <input type="text" id="defaultChatId" name="default_chat_id" class="form-control" placeholder="Masukkan ID grup Telegram default" value="{{ config('services.telegram_bot.chat_id.group1') ?? '' }}">
                <small class="text-light">Cara mendapatkan Chat ID: Tambahkan bot ke grup, lalu kunjungi `https://api.telegram.org/bot[YOUR_BOT_TOKEN]/getUpdates` di browser Anda.</small>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
        </form>
        <hr class="my-20 border-border-color">
        <h3 class="card-title mb-20">Manajemen Grup Telegram Lainnya</h3>
        <p>Fitur untuk menambah/mengedit grup Telegram secara dinamis bisa ditambahkan di sini dengan tabel terpisah dan CRUD.</p>
    </div>
@endsection