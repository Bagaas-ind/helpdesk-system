<?php

namespace Database\Seeders;

use App\Enums\TicketPriority;
use App\Enums\UserRole;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\TicketWorkflowService;
use Illuminate\Database\Seeder;

/**
 * DEMO DATA ONLY (local/testing). Refuses to run in production.
 * Every demo account uses the password:  Password123!
 *   admin.demo@helpdesk.test / tech.demo@helpdesk.test / tech2.demo@helpdesk.test / employee.demo@helpdesk.test
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoSeeder refuses to run in production.');

            return;
        }

        $make = function (string $name, string $email, UserRole $role): User {
            $u = User::where('email', $email)->first();
            if ($u) {
                return $u;
            }
            $u = new User(['name' => $name, 'email' => $email, 'password' => 'Password123!', 'locale' => 'id']);
            $u->forceFill(['role' => $role, 'is_active' => true, 'email_verified_at' => now()])->save();

            return $u;
        };

        $admin = $make('Demo Admin', 'admin.demo@helpdesk.test', UserRole::ADMIN);
        $tech1 = $make('Budi Teknisi', 'tech.demo@helpdesk.test', UserRole::TECHNICIAN);
        $tech2 = $make('Sari Teknisi', 'tech2.demo@helpdesk.test', UserRole::TECHNICIAN);
        $emp1 = $make('Andi Karyawan', 'employee.demo@helpdesk.test', UserRole::EMPLOYEE);
        $emp2 = $make('Dewi Karyawan', 'employee2.demo@helpdesk.test', UserRole::EMPLOYEE);

        if ($emp1->reportedTickets()->exists()) {
            return; // already seeded
        }

        $wf = app(TicketWorkflowService::class);
        $cat = fn (string $slug) => TicketCategory::where('slug', $slug)->first()?->id ?? TicketCategory::first()->id;

        $t1 = $wf->create($emp1, ['subject' => 'Printer lantai 2 tidak bisa mencetak', 'description' => 'Printer menampilkan error paper jam padahal tidak ada kertas tersangkut.', 'category_id' => $cat('printer'), 'priority' => 'medium']);
        $t2 = $wf->create($emp1, ['subject' => 'Laptop sangat lambat setelah update', 'description' => 'Sejak update Windows kemarin laptop membutuhkan 10 menit untuk booting.', 'category_id' => $cat('hardware'), 'priority' => 'high']);
        $t3 = $wf->create($emp2, ['subject' => 'Tidak bisa login ke VPN', 'description' => 'VPN menolak kredensial saya sejak pagi ini.', 'category_id' => $cat('network'), 'priority' => 'high']);
        $t4 = $wf->create($emp2, ['subject' => 'Permintaan instalasi aplikasi akuntansi', 'description' => 'Mohon instalasikan aplikasi akuntansi di komputer baru saya.', 'category_id' => $cat('software'), 'priority' => 'low']);
        $wf->create($emp1, ['subject' => 'Email tidak sinkron di ponsel', 'description' => 'Email kantor tidak muncul di aplikasi email ponsel.', 'category_id' => $cat('account-access'), 'priority' => 'low']);

        $wf->assign($t2, $tech1, $admin);
        $wf->assign($t3, $tech1, $admin);
        $wf->assign($t4, $tech2, $admin);
        $wf->changePriority($t3, TicketPriority::CRITICAL, $admin);
        $wf->addComment($t2->fresh(), $tech1, 'Kami sedang memeriksa penggunaan disk dan startup program.');
        $wf->addComment($t2->fresh(), $tech1, 'Catatan internal: kemungkinan HDD mulai rusak, cek SMART.', true);

        $wf->resolve($t4->fresh(), $tech2, 'Aplikasi akuntansi sudah terpasang dan dikonfirmasi berjalan normal.');
        $wf->assign($t1, $tech2, $admin);
        $wf->resolve($t1->fresh(), $tech2, 'Roller printer dibersihkan dan sensor kertas dikalibrasi ulang.');
        $wf->close($t1->fresh(), $emp1);
    }
}
