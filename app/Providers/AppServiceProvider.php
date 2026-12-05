<?php

namespace App\Providers;

use App\Http\Controllers\NotifikasiController;
use App\Models\Kehadiran;
use App\Models\PengajuanIzin;
use App\Models\Pengguna;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Carbon::setLocale(config('app.locale', 'id'));
        Paginator::defaultView('partials.pagination');

        Gate::define('admin', function (Pengguna $pengguna): bool {
            return $pengguna->adalahAdmin();
        });

        View::composer('layouts.app', function (\Illuminate\View\View $view): void {
            $pengguna = auth()->user();
            $notifikasi = $pengguna instanceof Pengguna ? $this->notifikasiUntuk($pengguna) : [];
            $view->with('notifikasi', $notifikasi)
                ->with('notifikasiBaru', count(array_filter($notifikasi, fn (array $item): bool => $item['baru'])));
        });
    }

    /**
     * Isi lonceng notifikasi dari data nyata, bukan teks tetap.
     *
     * Admin: urusan yang masih terbuka, selalu dianggap baru sampai diselesaikan.
     * Karyawan: hasil pengajuan 7 hari terakhir, baru bila diproses setelah lonceng terakhir dibuka.
     *
     * @return array<int, array{teks: string, url: string, baru: bool}>
     */
    private function notifikasiUntuk(Pengguna $pengguna): array
    {
        if ($pengguna->adalahAdmin()) {
            $menunggu = PengajuanIzin::query()->where('status', PengajuanIzin::MENUNGGU)->count();
            $lokasi = Kehadiran::query()
                ->whereDate('waktu_masuk', today())
                ->where('status_lokasi_masuk', Kehadiran::LOKASI_TIDAK_TERVERIFIKASI)
                ->count();

            return array_values(array_filter([
                $menunggu > 0 ? ['teks' => "{$menunggu} pengajuan menunggu persetujuan", 'url' => route('pengajuan.index'), 'baru' => true] : null,
                $lokasi > 0 ? ['teks' => "{$lokasi} absen hari ini lokasinya tidak terverifikasi", 'url' => route('dashboard'), 'baru' => true] : null,
            ]));
        }

        $dilihat = NotifikasiController::terakhirDilihat(request());

        return $pengguna->pengajuanIzin()
            ->whereIn('status', [PengajuanIzin::DISETUJUI, PengajuanIzin::DITOLAK])
            ->where('diproses_pada', '>=', now()->subDays(7))
            ->latest('diproses_pada')
            ->limit(5)
            ->get()
            ->map(fn (PengajuanIzin $pengajuan): array => [
                'teks' => "{$pengajuan->jenis} {$pengajuan->label_tanggal} ".mb_strtolower($pengajuan->label_status),
                'url' => route('kehadiran.index'),
                'baru' => $pengajuan->diproses_pada->timestamp > $dilihat,
            ])
            ->all();
    }
}
