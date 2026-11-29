<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardCompositionTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(User $user): void
    {
        $user = $user->fresh();
        $this->actingAs($user)->withSession(['auth_version' => (int) $user->auth_version]);
    }

    private function debt(User $owner, int $category, int $monthly, int $count = 1)
    {
        return app(Ledger::class)->create($owner, [
            'name' => 'Pinjaman tes',
            'creditor' => 'Platform tes',
            'channel' => 'Online',
            'category_id' => $category,
            'debt_type_id' => DB::table('debt_types')->value('id'),
            'principal' => $monthly * $count,
            'monthly_installment' => $monthly,
            'count' => $count,
            'first_due' => '2024-01-31',
        ]);
    }

    private function xpath(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        return new \DOMXPath($document);
    }

    public function test_donut_uses_outstanding_balance_by_category_and_excludes_other_users(): void
    {
        $this->seed();
        [$user, $other] = User::factory()->count(2)->create();
        $a = DB::table('categories')->insertGetId(['name' => 'Kategori A', 'user_id' => $user->id]);
        $b = DB::table('categories')->insertGetId(['name' => 'Kategori B', 'user_id' => $user->id]);
        $secret = DB::table('categories')->insertGetId(['name' => 'Kategori Rahasia', 'user_id' => $other->id]);
        $debt = $this->debt($user, $a, 300000, 3);
        $debt->installments()->orderBy('number')->firstOrFail()->payment()->create(['paid_on' => '2024-01-31']);
        $this->debt($user, $b, 400000);
        $this->debt($other, $secret, 900000);
        $this->signIn($user);
        $response = $this->get('/dashboard?period=harian&date=2024-01-31')->assertOk()
            ->assertSee('Komposisi sisa hutang')->assertDontSee('Kategori Rahasia');
        $this->assertEquals(1000000, $response->viewData('balance'));
        $this->assertEquals(300000, $response->viewData('expense'));
        $xpath = $this->xpath($response->getContent());
        $arcs = $xpath->query('//*[@data-donut-segment]');
        $rows = $xpath->query('//button[@data-donut-row]');
        $this->assertSame(2, $arcs->length);
        $this->assertSame(2, $rows->length);
        $this->assertSame('600000', $rows->item(0)->getAttribute('data-amount'));
        $this->assertSame('60,00%', $rows->item(0)->getAttribute('data-share'));
        $this->assertSame('400000', $rows->item(1)->getAttribute('data-amount'));
        $this->assertSame('40,00%', $rows->item(1)->getAttribute('data-share'));
        $this->assertSame('0.000000000000', $arcs->item(0)->getAttribute('stroke-dashoffset'));
        $this->assertEqualsWithDelta(-60, (float) $arcs->item(1)->getAttribute('stroke-dashoffset'), 0.000001);
        $this->assertSame('Rp1.000.000', trim($xpath->query('//*[@data-donut-amount]')->item(0)->textContent));
        $this->assertSame(0, $xpath->query('//*[@data-debt-donut]//progress')->length);
    }

    public function test_single_category_is_a_full_circle_and_paid_debt_is_removed(): void
    {
        $this->seed();
        $user = User::factory()->create();
        $category = DB::table('categories')->value('id');
        $debt = $this->debt($user, $category, 500000);
        $this->signIn($user);
        $response = $this->get('/dashboard')->assertOk();
        $xpath = $this->xpath($response->getContent());
        $arcs = $xpath->query('//*[@data-donut-segment]');
        $this->assertSame(1, $arcs->length);
        $this->assertSame('100.000000000000 0.000000000000', $arcs->item(0)->getAttribute('stroke-dasharray'));
        $debt->installments()->firstOrFail()->payment()->create(['paid_on' => '2024-01-31']);
        $response = $this->get('/dashboard')->assertOk()->assertSee('Saldo hutang Anda Rp0.');
        $this->assertSame(0, $this->xpath($response->getContent())->query('//*[@data-donut-segment]')->length);
    }

    public function test_empty_dashboard_has_zero_total_without_interactive_rows(): void
    {
        $this->signIn(User::factory()->create());
        $response = $this->get('/dashboard')->assertOk()->assertSee('Saldo hutang Anda Rp0.');
        $xpath = $this->xpath($response->getContent());
        $this->assertSame(0, $xpath->query('//*[@data-donut-segment or @data-donut-row]')->length);
        $this->assertSame('Rp0', trim($xpath->query('//*[@data-donut-amount]')->item(0)->textContent));
    }
}
