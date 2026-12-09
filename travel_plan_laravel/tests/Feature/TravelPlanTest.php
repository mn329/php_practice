<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * 主な機能の動作確認（php artisan test で実行）
 * 外部 API は Http::fake() で偽の応答にして、ネットに接続せずにテストする
 */
class TravelPlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(); // すべての外部 API を空の応答にする（天気・地名検索は「取得できない」扱い）
    }

    private function makePlan(User $user, array $attributes = []): Plan
    {
        return $user->plans()->create($attributes + [
            'title'       => '京都旅行',
            'destination' => '京都',
            'dest_lat'    => 35.02107,
            'dest_lng'    => 135.75385,
            'dest_country' => 'JP',
            'start_date'  => '2027-01-10',
            'end_date'    => '2027-01-12',
        ]);
    }

    public function test_top_page_is_shown_to_guests(): void
    {
        $this->get('/')->assertOk()->assertSee('次の旅を、もっと楽しく。');
    }

    public function test_user_can_register_and_is_logged_in(): void
    {
        $this->post('/register', ['name' => 'たろう', 'email' => 'taro@example.test', 'password' => 'password123'])
            ->assertRedirect('/');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'taro@example.test']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'taro@example.test', 'password' => 'password123']);

        $this->post('/login', ['email' => 'taro@example.test', 'password' => 'wrong-password'])
            ->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/plans/create')->assertRedirect('/login');
    }

    public function test_plan_list_can_be_searched_with_get_parameter(): void
    {
        $user = User::factory()->create();
        $this->makePlan($user, ['title' => '京都旅行']);
        $this->makePlan($user, ['title' => '沖縄でダイビング', 'destination' => '那覇']);

        $this->actingAs($user)->get('/?' . http_build_query(['q' => '沖縄']))
            ->assertOk()
            ->assertSee('沖縄でダイビング')
            ->assertDontSee('京都旅行');
    }

    public function test_plan_is_created_and_redirected_with_cover_image(): void
    {
        Storage::fake('uploads');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/plans', [
            'title'       => '金沢旅行',
            'destination' => '金沢市',
            'start_date'  => '2027-02-01',
            'end_date'    => '2027-02-03',
            'budget'      => '50000',
            'lat'         => '36.56',
            'lng'         => '136.65',
            'country'     => 'JP',
            'cover'       => UploadedFile::fake()->image('cover.jpg'),
        ]);

        $plan = Plan::first();
        $response->assertRedirect("/plans/{$plan->id}"); // PRG：POST の後はリダイレクト
        $this->assertSame('金沢旅行', $plan->title);
        Storage::disk('uploads')->assertExists($plan->cover_image);
    }

    public function test_plan_validation_errors(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/plans', [
            'title'       => '',
            'destination' => '京都',
            'start_date'  => '2027-02-03',
            'end_date'    => '2027-02-01',
            'cover'       => UploadedFile::fake()->create('virus.exe', 10),
        ])->assertSessionHasErrors(['title', 'end_date', 'cover']);

        $this->assertDatabaseCount('plans', 0);
    }

    public function test_other_users_plan_is_not_found(): void
    {
        $owner = User::factory()->create();
        $plan  = $this->makePlan($owner);
        $other = User::factory()->create();

        $this->actingAs($other)->get("/plans/{$plan->id}")->assertNotFound();
        $this->actingAs($other)->delete("/plans/{$plan->id}")->assertNotFound();
        $this->actingAs($other)->post("/plans/{$plan->id}/items", ['day' => 1, 'place' => 'x'])->assertNotFound();
        $this->assertDatabaseHas('plans', ['id' => $plan->id]);
    }

    public function test_plan_detail_page_is_shown(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan($user);
        $plan->items()->create(['day' => 1, 'place' => '清水寺', 'cost' => 400]);

        $this->actingAs($user)->get("/plans/{$plan->id}")
            ->assertOk()
            ->assertSee('京都旅行')
            ->assertSee('清水寺')
            ->assertSee('¥400');
    }

    public function test_item_is_inserted_in_time_order(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan($user);

        foreach (['09:00' => '清水寺', '15:00' => '金閣寺', '12:00' => '伏見稲荷大社'] as $time => $place) {
            $this->actingAs($user)->post("/plans/{$plan->id}/items", [
                'day' => 1, 'time' => $time, 'place' => $place, 'lat' => 35, 'lng' => 135.7,
            ])->assertRedirect("/plans/{$plan->id}");
        }

        $this->assertSame(['清水寺', '伏見稲荷大社', '金閣寺'], $plan->items()->pluck('place')->all());
    }

    public function test_same_item_sent_twice_is_saved_once(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan($user);
        $item = ['day' => 1, 'time' => '10:00', 'place' => '清水寺', 'lat' => 35, 'lng' => 135.7];

        $this->actingAs($user)->post("/plans/{$plan->id}/items", $item);
        $this->actingAs($user)->post("/plans/{$plan->id}/items", $item);

        $this->assertSame(1, $plan->items()->count());
    }

    public function test_items_can_be_reordered_with_json(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan($user);
        $a = $plan->items()->create(['day' => 1, 'place' => 'A', 'sort_order' => 0]);
        $b = $plan->items()->create(['day' => 1, 'place' => 'B', 'sort_order' => 1]);

        $this->actingAs($user)
            ->postJson("/plans/{$plan->id}/items/reorder", ['days' => [1 => [$b->id], 2 => [$a->id]]])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(2, $a->fresh()->day);
        $this->assertSame(0, $b->fresh()->sort_order);
    }

    public function test_checklist_can_be_added_and_toggled(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan($user);

        $this->actingAs($user)->post("/plans/{$plan->id}/checklist", ['label' => '充電器']);
        $item = $plan->checklistItems()->first();
        $this->actingAs($user)->patch("/plans/{$plan->id}/checklist/{$item->id}");

        $this->assertTrue($item->fresh()->is_done);
    }

    public function test_deleting_plan_removes_items(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan($user);
        $plan->items()->create(['day' => 1, 'place' => '清水寺']);

        $this->actingAs($user)->delete("/plans/{$plan->id}")->assertRedirect('/');

        $this->assertDatabaseCount('plans', 0);
        $this->assertDatabaseCount('items', 0);
    }
}
