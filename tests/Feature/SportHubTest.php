<?php
namespace Tests\Feature;

use App\Models\{BlockedSchedule,Booking,Court,Equipment,User};
use App\Services\{BookingService,MidtransService,ReportService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SportHubTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (!app()->environment('testing') || config('database.default')!=='sqlite' || config('database.connections.sqlite.database')!==':memory:' || filled(config('database.connections.sqlite.url'))) {
            throw new \RuntimeException('Tests require SQLite in memory.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        config(['midtrans.server_key'=>'test-key','midtrans.client_key'=>'test-client','midtrans.is_production'=>false]);
        Http::preventStrayRequests();
    }

    private function customer(): User { return User::factory()->create(['role'=>'customer']); }
    private function admin(): User { return User::factory()->create(['role'=>'admin']); }
    private function court(): Court { return Court::where('name','Badminton Court A')->firstOrFail(); }
    private function data(array $changes=[]): array
    {
        return array_replace(['court_id'=>$this->court()->id,'booking_date'=>now()->addDays(2)->toDateString(),
            'start_time'=>'08:00','end_time'=>'10:00','customer_name'=>'Demo','customer_phone'=>'081234567890',
            'expected_total'=>$this->court()->price_per_hour*2,'equipment'=>[]],$changes);
    }

    public function test_public_catalog_and_role_access(): void
    {
        $this->get(route('home'))->assertOk();
        $this->get(route('courts.index'))->assertOk();
        $this->get(route('customer.checkout.show',$this->data()))->assertRedirect(route('login'));
        $this->actingAs($this->customer())->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk();
    }

    public function test_registration_cannot_choose_admin_role(): void
    {
        $this->post(route('register.store'),['name'=>'Example','email'=>'example@sporthub.test','role'=>'admin','password'=>'TestPassword123','password_confirmation'=>'TestPassword123'])->assertRedirect();
        $this->assertDatabaseHas('users',['email'=>'example@sporthub.test','role'=>'customer']);
    }

    public function test_admin_master_crud_and_search(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('admin.master.store','facilities'),['name'=>'Wi-Fi'])->assertSessionHasNoErrors()->assertRedirect();
        $id=\App\Models\Facility::where('name','Wi-Fi')->firstOrFail()->id;
        $this->get(route('admin.master.index',['module'=>'facilities','search'=>'Wi-Fi']))->assertOk()->assertSee('Wi-Fi');
        $this->put(route('admin.master.update',['facilities',$id]),['name'=>'Free Wi-Fi'])->assertSessionHasNoErrors()->assertRedirect();
        $this->delete(route('admin.master.destroy',['facilities',$id]))->assertRedirect();
        $this->assertDatabaseMissing('facilities',['id'=>$id]);
    }

    public function test_create_booking_and_reject_overlapping_booking(): void
    {
        $data=$this->data();
        $this->actingAs($this->customer())->post(route('customer.checkout.store'),$data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('bookings',['status'=>'pending','total_price'=>$data['expected_total']]);
        $this->assertDatabaseHas('payments',['status'=>'unpaid','payment_type'=>'midtrans']);
        $this->actingAs($this->customer())->postJson(route('customer.checkout.store'),$data)->assertUnprocessable()->assertJsonValidationErrors('start_time');
        $this->assertDatabaseCount('bookings',1);
    }

    public function test_adjacent_booking_is_allowed(): void
    {
        app(BookingService::class)->create($this->customer(),$this->data());
        app(BookingService::class)->create($this->customer(),$this->data(['start_time'=>'10:00','end_time'=>'12:00']));
        $this->assertDatabaseCount('bookings',2);
    }

    public function test_blocked_schedule_and_modified_total_are_rejected(): void
    {
        $data=$this->data();
        BlockedSchedule::create(['court_id'=>$data['court_id'],'date'=>$data['booking_date'],'start_time'=>'08:00:00','end_time'=>'09:00:00','reason'=>'Perawatan']);
        $this->actingAs($this->customer())->postJson(route('customer.checkout.store'),$data)->assertUnprocessable()->assertJsonValidationErrors('start_time');
        $this->postJson(route('customer.checkout.store'),$this->data(['start_time'=>'10:00','end_time'=>'12:00','expected_total'=>1]))->assertUnprocessable()->assertJsonValidationErrors('expected_total');
        $this->assertDatabaseCount('bookings',0);
    }

    public function test_equipment_is_shared_across_courts(): void
    {
        $equipment=Equipment::where('name','Raket Standard')->firstOrFail();
        $data=$this->data(['equipment'=>[$equipment->id=>6],'expected_total'=>220000]);
        app(BookingService::class)->create($this->customer(),$data);
        $other=Court::where('name','Badminton Court B')->firstOrFail();
        $second=$this->data(['court_id'=>$other->id,'equipment'=>[$equipment->id=>5],'expected_total'=>230000]);
        $this->actingAs($this->customer())->postJson(route('customer.checkout.store'),$second)->assertUnprocessable()->assertJsonValidationErrors('equipment');
        $this->assertSame(10,$equipment->fresh()->stock);
    }

    public function test_booking_ownership(): void
    {
        $booking=app(BookingService::class)->create($this->customer(),$this->data());
        $this->actingAs($this->customer())->get(route('customer.bookings.show',$booking->booking_code))->assertNotFound();
    }

    public function test_manual_payment_and_refund_report(): void
    {
        $admin=$this->admin();
        $booking=app(BookingService::class)->create($admin,$this->data(['payment_status'=>'unpaid']),true);
        $this->actingAs($admin)->post(route('admin.bookings.action',[$booking,'pay']),['payment_method'=>'cash'])->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('admin.bookings.action',[$booking,'cancel']))->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('admin.bookings.action',[$booking,'refund']),['refund_notes'=>'Demo','refund_confirmed'=>1])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('payments',['booking_id'=>$booking->id,'status'=>'paid','refund_amount'=>100000]);
        $today=now()->toDateString();
        $report=app(ReportService::class)->financial($today,$today);
        $this->assertSame(100000,$report['gross']);
        $this->assertSame(100000,$report['refund']);
        $this->assertSame(0,$report['net']);
        $this->postJson(route('admin.bookings.action',[$booking,'refund']),['refund_notes'=>'Again','refund_confirmed'=>1])->assertUnprocessable();
    }

    public function test_snap_token_is_reused_and_webhook_verified(): void
    {
        $user=$this->customer();
        $booking=app(BookingService::class)->create($user,$this->data());
        $order=$booking->payment->order_id;
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions'=>Http::response(['token'=>'demo-token'],201),
            'https://api.sandbox.midtrans.com/v2/*/status'=>Http::response(['order_id'=>$order,'gross_amount'=>'100000.00','transaction_status'=>'settlement','currency'=>'IDR','transaction_id'=>'demo-tx','payment_type'=>'bank_transfer'],200),
        ]);
        $this->actingAs($user)->postJson(route('customer.payments.token',$booking->booking_code))->assertOk()->assertJsonPath('snap_token','demo-token');
        $this->postJson(route('customer.payments.token',$booking->booking_code))->assertOk()->assertJsonPath('snap_token','demo-token');
        Http::assertSentCount(1);
        $payload=['order_id'=>$order,'status_code'=>'200','gross_amount'=>'100000.00','signature_key'=>'wrong'];
        $this->postJson('/api/midtrans/webhook',$payload)->assertForbidden();
        $payload['signature_key']=hash('sha512',$order.'200100000.00'.config('midtrans.server_key'));
        $this->postJson('/api/midtrans/webhook',$payload)->assertOk();
        $this->postJson('/api/midtrans/webhook',$payload)->assertOk();
        $this->assertDatabaseHas('bookings',['id'=>$booking->id,'status'=>'confirmed']);
        $this->assertDatabaseHas('payments',['booking_id'=>$booking->id,'status'=>'paid']);
    }

    public function test_expiration_without_token_releases_slot(): void
    {
        $booking=app(BookingService::class)->create($this->customer(),$this->data());
        $booking->update(['expires_at'=>now()->subMinute()]);
        $this->artisan('sporthub:sync-payments')->assertExitCode(0);
        $this->assertDatabaseHas('bookings',['id'=>$booking->id,'status'=>'expired']);
        $this->getJson(route('api.courts.availability',['court'=>$booking->court_id,'date'=>$booking->booking_date->toDateString()]))->assertOk()->assertJsonPath('slots.0.status','available');
    }

    public function test_uncertain_token_issuance_retains_hold(): void
    {
        $booking=app(BookingService::class)->create($this->customer(),$this->data());
        $booking->payment()->update(['status'=>'pending']);
        $booking->update(['expires_at'=>now()->subMinute()]);
        Http::fake(['https://api.sandbox.midtrans.com/v2/*/status'=>Http::response(['status_code'=>'404'],404)]);
        app(MidtransService::class)->sync($booking);
        $this->assertSame('pending',$booking->fresh()->status);
    }
}
