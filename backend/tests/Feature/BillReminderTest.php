<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BillReminderTest extends TestCase
{
    use RefreshDatabase;

    private function createBillForUser(User $user, array $overrides = []): Bill
    {
        return Bill::create(array_merge([
            'user_id' => $user->id,
            'nama_tagihan' => 'Listrik PLN',
            'kategori' => 'Utilitas',
            'jumlah' => 250000,
            'tanggal_jatuh_tempo' => now()->addDays(15)->format('Y-m-d'),
            'status' => 'Belum Dibayar',
            'catatan' => 'Tagihan rutin',
        ], $overrides));
    }

    public function test_authenticated_user_can_create_and_list_bill_reminders(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $bill = $this->createBillForUser($user);

        $response = $this->postJson("/api/bills/{$bill->id}/reminders", [
            'remind_days_before' => 3,
            'note' => 'Siapkan saldo e-wallet',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'bill_id',
                    'user_id',
                    'remind_days_before',
                    'remind_date',
                    'note',
                ],
            ])
            ->assertJsonFragment([
                'bill_id' => $bill->id,
                'remind_days_before' => 3,
                'note' => 'Siapkan saldo e-wallet',
            ]);

        $listResponse = $this->getJson("/api/bills/{$bill->id}/reminders");
        $listResponse->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_cannot_add_more_than_three_reminders_per_bill(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $bill = $this->createBillForUser($user);

        foreach ([1, 3, 7] as $days) {
            $this->postJson("/api/bills/{$bill->id}/reminders", [
                'remind_days_before' => $days,
            ])->assertStatus(201);
        }

        // Permintaan pengingat ke-4 harus ditolak 422
        $fourthResponse = $this->postJson("/api/bills/{$bill->id}/reminders", [
            'remind_days_before' => 10,
        ]);

        $fourthResponse->assertStatus(422)
            ->assertJsonStructure(['message']);
    }

    public function test_cannot_add_reminder_to_already_paid_bill(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $bill = $this->createBillForUser($user, ['status' => 'Sudah Dibayar']);

        $response = $this->postJson("/api/bills/{$bill->id}/reminders", [
            'remind_days_before' => 3,
        ]);

        $response->assertStatus(422);
    }

    public function test_cannot_add_reminder_with_past_remind_date(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $bill = $this->createBillForUser($user, [
            'tanggal_jatuh_tempo' => now()->addDays(2)->format('Y-m-d'),
        ]);

        // Jatuh tempo 2 hari lagi, tapi minta diingatkan H-5 (3 hari yang lalu) -> ditolak 422
        $response = $this->postJson("/api/bills/{$bill->id}/reminders", [
            'remind_days_before' => 5,
        ]);

        $response->assertStatus(422);
    }

    public function test_cannot_add_duplicate_remind_days_for_same_bill(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $bill = $this->createBillForUser($user);

        $this->postJson("/api/bills/{$bill->id}/reminders", [
            'remind_days_before' => 3,
        ])->assertStatus(201);

        $duplicateResponse = $this->postJson("/api/bills/{$bill->id}/reminders", [
            'remind_days_before' => 3,
        ]);

        $duplicateResponse->assertStatus(422);
    }

    public function test_user_cannot_access_or_add_reminder_for_other_users_bill(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $bill = $this->createBillForUser($owner);

        Sanctum::actingAs($otherUser);

        $this->getJson("/api/bills/{$bill->id}/reminders")->assertStatus(404);
        $this->postJson("/api/bills/{$bill->id}/reminders", [
            'remind_days_before' => 3,
        ])->assertStatus(404);
    }

    public function test_user_can_delete_own_bill_reminder(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $bill = $this->createBillForUser($user);

        $createResponse = $this->postJson("/api/bills/{$bill->id}/reminders", [
            'remind_days_before' => 3,
        ])->assertStatus(201);

        $reminderId = $createResponse->json('data.id');

        $this->deleteJson("/api/bills/{$bill->id}/reminders/{$reminderId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('bill_reminders', ['id' => $reminderId]);
    }
}
