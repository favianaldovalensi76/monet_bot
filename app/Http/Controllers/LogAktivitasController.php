<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ActivityLog; // Pastikan ini ada
use App\Models\User; // Pastikan ini ada!
use Carbon\Carbon;

class LogAktivitasController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::query()->with('user'); // Load relasi user

        // Filter Pencarian
        if ($request->filled('search')) {
            $searchTerm = '%' . $request->search . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('description', 'like', $searchTerm)
                  ->orWhere('ip_address', 'like', $searchTerm)
                  ->orWhereHas('user', function ($qUser) use ($searchTerm) {
                      $qUser->where('name', 'like', $searchTerm)
                            ->orWhere('email', 'like', $searchTerm);
                  });
            });
        }

        // Filter Pengguna
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter Tipe Aktivitas
        if ($request->filled('activity_type')) {
            $query->where('event_type', $request->activity_type);
        }

        // Filter Tanggal
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $activityLogs = $query->latest()->paginate(10); // Urutkan dari terbaru, paginasi

        // --- BAGIAN PENTING: Mengambil dan Melewatkan Data Users ---
        $users = User::orderBy('name')->get(); // Mengambil semua user
        // --- AKHIR BAGIAN PENTING ---

        return view('pages.log_aktivitas', compact('activityLogs', 'users'));
    }
}