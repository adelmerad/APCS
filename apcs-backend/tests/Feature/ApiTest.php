<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Timeslot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => $role,
            'email' => uniqid() . '@apcs.dz',
            'password' => 'secret',
            'role' => $role,
        ]);
    }

    private function actAs(string $role): User
    {
        $user = $this->user($role);
        Sanctum::actingAs($user);

        return $user;
    }

    private function booking(User $user): Booking
    {
        $slot = Timeslot::create([
            'date' => today(), 'hour_start' => '14', 'capacity' => 10, 'late_capacity' => 2,
        ]);

        return Booking::create([
            'user_id' => $user->id, 'truck_number' => 'TRK-1', 'timeslot_id' => $slot->id, 'status' => 'pending',
        ]);
    }

    public function test_public_sign_up_only_creates_carriers(): void
    {
        $data = ['name' => 'A', 'email' => 'a@apcs.dz', 'password' => 'secret'];

        $this->postJson('/api/register', $data + ['role' => 'admin'])->assertStatus(422);
        $this->postJson('/api/register', $data + ['role' => 'operator'])->assertStatus(422);
        $this->postJson('/api/register', $data)->assertCreated()->assertJsonPath('user.role', 'transiter');
    }

    public function test_login_returns_the_role_and_a_token(): void
    {
        $user = $this->user('operator');

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secret'])
            ->assertOk()
            ->assertJsonPath('user.role', 'operator')
            ->assertJsonStructure(['token']);
    }

    public function test_admin_routes_are_closed_to_other_roles(): void
    {
        $day = today()->format('Y-m-d');

        foreach (['transiter', 'operator'] as $role) {
            $this->actAs($role);
            $this->getJson('/api/admin/schedule')->assertForbidden();
            $this->getJson("/api/admin/data/logs/{$day}/{$day}")->assertForbidden();
            $this->postJson('/api/admin/config/capacity', ['capacity' => 1, 'late_capacity' => 0])->assertForbidden();
        }
    }

    public function test_admin_can_read_the_schedule_of_today_and_set_the_capacity(): void
    {
        $this->actAs('admin');

        $this->getJson('/api/admin/schedule')->assertOk();
        $this->postJson('/api/admin/config/capacity', ['capacity' => 5, 'late_capacity' => 1])->assertOk();
        $this->getJson('/api/timeslot/2030-01-01/10')->assertOk()->assertJsonPath('max_capacity', 5);
    }

    public function test_booking_works_before_any_capacity_is_saved(): void
    {
        $this->actAs('transiter');
        $data = ['truck_number' => 'TRK-1', 'timeslot' => ['date' => '2030-01-01', 'hour_start' => '10']];

        $this->getJson('/api/timeslot/2030-01-01/10')->assertOk()->assertJsonPath('max_capacity', 10);
        $id = $this->postJson('/api/booking', $data)->assertCreated()->json('booking_id');
        $this->putJson("/api/booking/{$id}/reschedule", ['timeslot' => ['date' => '2030-01-02', 'hour_start' => '11']])
            ->assertOk();
    }

    public function test_a_carrier_cannot_change_the_status_of_its_booking(): void
    {
        $booking = $this->booking($this->actAs('transiter'));

        $this->putJson("/api/booking/{$booking->id}/status", ['status' => 'in'])->assertForbidden();

        $this->actAs('operator');
        $this->putJson("/api/booking/{$booking->id}/status", ['status' => 'in'])->assertOk();
    }

    public function test_chat_can_be_created_used_and_deleted_by_its_owner_only(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Hello'])]);
        $owner = $this->actAs('transiter');

        $chatId = $this->getJson('/api/chat')->assertCreated()->json('chat_id');
        $this->assertMatchesRegularExpression('/^chat_\d+$/', $chatId);
        $this->withToken('token')->postJson('/api/ai/generate', ['chat_id' => $chatId, 'message' => 'Hi'])
            ->assertOk()->assertJsonPath('message', 'Hello');
        $this->getJson("/api/chat/{$chatId}/messages")->assertOk()->assertJsonCount(2);
        $this->getJson('/api/chat/user')->assertOk()->assertJsonPath('0.chat_id', $chatId)
            ->assertJsonPath('0.last_message.message', 'Hello');

        $this->actAs('transiter');
        $this->getJson("/api/chat/{$chatId}/messages")->assertForbidden();
        $this->deleteJson("/api/chat/{$chatId}")->assertForbidden();

        Sanctum::actingAs($owner);
        $this->deleteJson("/api/chat/{$chatId}")->assertOk();
    }

    public function test_incidents_can_be_reported_listed_and_solved(): void
    {
        $owner = $this->actAs('transiter');
        $booking = $this->booking($owner);
        $data = ['booking_id' => $booking->id, 'message' => 'Flat tyre'];

        $id = $this->postJson('/api/report', $data)->assertCreated()->json('incident_id');
        $this->getJson('/api/report/pending')->assertOk()->assertJsonPath('0.incident_id', $id);
        $this->postJson('/api/report/solve', ['incident_id' => $id, 'status' => 'resolved'])->assertForbidden();

        $this->actAs('transiter'); // another carrier
        $this->postJson('/api/report', $data)->assertForbidden();
        $this->getJson('/api/report/pending')->assertOk()->assertJsonCount(0);

        $this->actAs('admin');
        $this->getJson('/api/report/' . today()->format('Y-m-d'))->assertOk()->assertJsonCount(1, 'incidents');
        $this->postJson('/api/report/solve', ['incident_id' => $id, 'status' => 'resolved'])
            ->assertOk()->assertJsonPath('incident_id', $id);
        $this->getJson('/api/report/pending')->assertOk()->assertJsonCount(0);
    }

    public function test_db_init_creates_the_documented_admin(): void
    {
        $this->artisan('db:init')
            ->expectsQuestion('Name', 'Admin')
            ->expectsQuestion('Password', 'secret')
            ->assertSuccessful();

        $this->postJson('/api/login', ['email' => 'admin@apcs.dz', 'password' => 'secret'])
            ->assertOk()->assertJsonPath('user.role', 'admin');
    }
}
