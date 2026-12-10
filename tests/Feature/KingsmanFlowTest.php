<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KingsmanFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->travelTo(now()->setTime(14, 0)); // jam buka
    }

    private function branch(): Branch
    {
        return Branch::where('slug', 'premiere')->first();
    }

    public function test_public_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Kingsman PREMIERE')->assertSee('Antre dari rumah');
        $this->get('/cabang/premiere')->assertOk()->assertSee('Pilih layanan');
        $this->get('/cabang/premiere?mode=booking')->assertOk()->assertSee('Jam tersedia');
        $this->get('/status.json')->assertOk()->assertJsonStructure(['premiere' => ['waiting', 'minutes', 'open']]);
    }

    public function test_customer_takes_queue_number_and_gets_whatsapp(): void
    {
        $svc = Service::first();
        $res = $this->post('/cabang/premiere/antre', [
            'service_id' => $svc->id, 'customer_name' => 'Budi', 'customer_phone' => '0812 3456 7890', 'wa_opt_in' => 1,
        ]);
        $t = Ticket::first();
        $res->assertRedirect(route('ticket.show', $t));
        $this->assertSame('P-001', $t->label);
        $this->assertSame('6281234567890', $t->customer_phone);
        $this->get(route('ticket.show', $t))->assertOk()->assertSee('P-001');
        $this->assertTrue(WhatsappLog::where('event', 'queue_created')->exists());

        // nomor yang sama tidak bisa ambil dua kali
        $this->post('/cabang/premiere/antre', ['service_id' => $svc->id, 'customer_name' => 'Budi', 'customer_phone' => '081234567890'])
            ->assertRedirect(route('ticket.show', $t));
        $this->assertSame(1, Ticket::count());
    }

    public function test_invalid_phone_is_rejected(): void
    {
        $this->post('/cabang/premiere/antre', ['service_id' => Service::first()->id, 'customer_name' => 'X', 'customer_phone' => '123'])
            ->assertSessionHasErrors('customer_phone');
    }

    public function test_near_turn_notification_and_cashier_flow(): void
    {
        $svc = Service::first();
        foreach (['0811111111', '0812222222', '0813333333', '0814444444'] as $i => $p) {
            $this->post('/cabang/premiere/antre', ['service_id' => $svc->id, 'customer_name' => "C$i", 'customer_phone' => $p, 'wa_opt_in' => 1]);
        }
        // ahead <= 2 langsung dapat notifikasi: tiket 1,2,3
        $this->assertSame(3, WhatsappLog::where('event', 'near_turn')->count());

        $owner = User::first();
        $first = Ticket::orderBy('id')->first();
        $barber = $this->branch()->barbers()->first();
        $this->actingAs($owner)->get('/admin')->assertOk()->assertSee('P-001');
        $this->actingAs($owner)->post(route('admin.ticket.action', [$first, 'call']))->assertRedirect();
        $this->actingAs($owner)->post(route('admin.ticket.action', [$first, 'start']), ['barber_id' => $barber->id]);
        $this->assertSame('serving', $first->fresh()->status);
        $this->actingAs($owner)->post(route('admin.ticket.action', [$first, 'finish']), ['final_price' => 50000]);
        $this->assertSame(50000, $first->fresh()->final_price);
        // tiket ke-4 sekarang dekat
        $this->assertSame(4, WhatsappLog::where('event', 'near_turn')->count());
        $this->actingAs($owner)->get('/admin/live')->assertOk();
        $this->actingAs($owner)->get('/admin/laporan')->assertOk()->assertSee('Rp50.000');
    }

    public function test_walkin_numbering_is_separate(): void
    {
        $this->actingAs(User::first())->post('/admin/walkin', ['service_id' => Service::first()->id]);
        $this->assertSame('W-001', Ticket::first()->label);
    }

    public function test_booking_with_dp_manual_transfer(): void
    {
        Storage::fake('local');
        $svc = Service::first();
        $barber = $this->branch()->barbers()->first();
        $date = today()->addDay()->toDateString();

        $slots = $this->getJson("/cabang/premiere/slot?barber_id={$barber->id}&service_id={$svc->id}&date={$date}")->assertOk()->json();
        $this->assertSame('10:00', $slots[0]['time']);
        $this->assertTrue($slots[0]['available']);

        $this->post('/cabang/premiere/booking', [
            'service_id' => $svc->id, 'barber_id' => $barber->id, 'date' => $date, 'slot' => '10:00',
            'customer_name' => 'Arif', 'customer_phone' => '081299990000', 'wa_opt_in' => 1,
        ])->assertRedirect();
        $t = Ticket::first();
        $this->assertSame('pending_payment', $t->status);
        $this->assertSame('B-001', $t->label);

        // slot terkunci untuk orang lain
        $this->post('/cabang/premiere/booking', [
            'service_id' => $svc->id, 'barber_id' => $barber->id, 'date' => $date, 'slot' => '10:00',
            'customer_name' => 'Lain', 'customer_phone' => '081200001111',
        ])->assertSessionHasErrors('slot');

        $this->get(route('payment.show', $t))->assertOk()->assertSee('Bayar DP');
        $this->post(route('payment.start', $t), ['option' => 'dp'])->assertRedirect(route('payment.manual', $t));
        $this->assertSame(20000, $t->fresh()->amount_due);
        $this->post(route('payment.proof', $t), ['proof' => UploadedFile::fake()->image('bukti.jpg')])->assertRedirect();
        $this->assertSame('review', $t->fresh()->payment_status);

        $owner = User::first();
        $this->actingAs($owner)->get('/admin/booking')->assertOk()->assertSee('B-001');
        $this->actingAs($owner)->post(route('admin.ticket.action', [$t, 'paid']));
        $t->refresh();
        $this->assertSame('waiting', $t->status);
        $this->assertSame(20000, $t->amount_paid);
        $this->assertSame(25000, $t->remainingToPay());
        $this->assertFalse($t->canReschedule()); // DP tidak bisa ganti hari
        $this->assertTrue(WhatsappLog::where('event', 'booking_confirmed')->exists());

        // tidak datang -> DP hangus, dihitung di laporan
        $this->actingAs($owner)->post(route('admin.ticket.action', [$t, 'noshow']));
        $this->assertSame('no_show', $t->fresh()->status);
    }

    public function test_full_payment_can_reschedule_once(): void
    {
        $svc = Service::first();
        $barber = $this->branch()->barbers()->first();
        $date = today()->addDay()->toDateString();
        $this->post('/cabang/premiere/booking', [
            'service_id' => $svc->id, 'barber_id' => $barber->id, 'date' => $date, 'slot' => '11:30',
            'customer_name' => 'Yusuf', 'customer_phone' => '081277778888',
        ]);
        $t = Ticket::first();
        $this->post(route('payment.start', $t), ['option' => 'full']);
        app(\App\Services\PaymentService::class)->markPaid($t->fresh());
        $t->refresh();
        $this->assertSame(45000, $t->amount_paid);
        $this->assertTrue($t->canReschedule());
        $this->get(route('ticket.reschedule', $t))->assertOk();
        $this->post(route('ticket.reschedule', $t), ['date' => today()->addDays(2)->toDateString(), 'slot' => '13:00'])
            ->assertRedirect(route('ticket.show', $t));
        $t->refresh();
        $this->assertSame('13:00', $t->scheduled_at->format('H:i'));
        $this->assertFalse($t->canReschedule());
    }

    public function test_unpaid_booking_expires_and_releases_slot(): void
    {
        $svc = Service::first();
        $barber = $this->branch()->barbers()->first();
        $date = today()->addDay()->toDateString();
        $this->post('/cabang/premiere/booking', [
            'service_id' => $svc->id, 'barber_id' => $barber->id, 'date' => $date, 'slot' => '10:00',
            'customer_name' => 'A', 'customer_phone' => '081211112222',
        ]);
        $this->travel(31)->minutes();
        $this->artisan('kingsman:expire-payments')->assertSuccessful();
        $this->assertSame('expired', Ticket::first()->status);
        $slots = $this->getJson("/cabang/premiere/slot?barber_id={$barber->id}&service_id={$svc->id}&date={$date}")->json();
        $this->assertTrue($slots[0]['available']);
    }

    public function test_midtrans_payment_and_webhook(): void
    {
        config(['kingsman.payment.driver' => 'midtrans', 'kingsman.payment.midtrans.server_key' => 'SB-test-key']);
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'x', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/x'])]);
        $svc = Service::first();
        $barber = $this->branch()->barbers()->first();
        $this->post('/cabang/premiere/booking', [
            'service_id' => $svc->id, 'barber_id' => $barber->id, 'date' => today()->addDay()->toDateString(), 'slot' => '10:00',
            'customer_name' => 'M', 'customer_phone' => '081233334444',
        ]);
        $t = Ticket::first();
        $this->post(route('payment.start', $t), ['option' => 'dp'])->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/x');
        $t->refresh();

        $payload = ['order_id' => $t->payment_ref, 'status_code' => '200', 'gross_amount' => '20000.00', 'transaction_status' => 'settlement', 'payment_type' => 'qris', 'fraud_status' => 'accept'];
        $this->postJson('/webhook/midtrans', [...$payload, 'signature_key' => 'wrong'])->assertStatus(403);
        $payload['signature_key'] = hash('sha512', $payload['order_id'].'200'.'20000.00'.'SB-test-key');
        $this->postJson('/webhook/midtrans', $payload)->assertOk();
        $this->assertSame('paid', $t->fresh()->payment_status);
        $this->assertSame('waiting', $t->fresh()->status);
    }

    public function test_kasir_cannot_open_owner_pages_or_other_branch(): void
    {
        $kasir = User::create(['name' => 'Rina', 'email' => 'rina@x.test', 'password' => 'password123', 'role' => 'kasir', 'branch_id' => $this->branch()->id]);
        $this->actingAs($kasir)->get('/admin')->assertOk();
        $this->actingAs($kasir)->get('/admin/layanan')->assertForbidden();
        $other = Branch::where('slug', 'boyaoge')->first();
        $t = Ticket::create([
            'code' => \Illuminate\Support\Str::uuid(), 'branch_id' => $other->id, 'service_id' => Service::first()->id, 'type' => 'walkin',
            'queue_date' => today(), 'number' => 1, 'label' => 'W-001', 'customer_name' => 'x', 'status' => 'waiting', 'sort_at' => now(), 'price' => 1,
        ]);
        $this->actingAs($kasir)->post(route('admin.ticket.action', [$t, 'call']))->assertForbidden();
    }

    public function test_owner_settings_pages(): void
    {
        $owner = User::first();
        foreach (['/admin/layanan', '/admin/kapster', '/admin/cabang', '/admin/pengguna', '/admin/whatsapp', '/admin/booking', '/admin/riwayat'] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
        $this->actingAs($owner)->post(route('admin.services.save', Service::first()), [
            'name' => 'Gunting + Stylist', 'price' => 50000, 'duration_minutes' => 40, 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame(50000, Service::first()->price);
    }

    public function test_login(): void
    {
        $u = User::first();
        $u->update(['password' => 'rahasia123']);
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->post('/admin/login', ['email' => $u->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => $u->email, 'password' => 'rahasia123'])->assertRedirect('/admin');
    }
}
