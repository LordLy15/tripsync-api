<?php

namespace Tests\Unit;

use App\Models\Currency;
use App\Models\Expense;
use App\Models\ExpenseSplit;
use App\Models\Trip;
use App\Models\TripMember;
use App\Models\User;
use App\Services\BalanceCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BalanceCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected BalanceCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new BalanceCalculator();

        // Create currency
        Currency::create([
            'code' => 'USD',
            'name' => 'US Dollar',
            'rate_to_usd' => 1.0,
        ]);
        Currency::create([
            'code' => 'IDR',
            'name' => 'Indonesian Rupiah',
            'rate_to_usd' => 0.000062,
        ]);
    }

    public function test_calculates_balances_correctly(): void
    {
        // Create users
        $userA = User::create(['name' => 'User A', 'email' => 'a@test.com', 'password' => 'password']);
        $userB = User::create(['name' => 'User B', 'email' => 'b@test.com', 'password' => 'password']);

        // Create trip
        $trip = Trip::create([
            'name' => 'Test Trip',
            'start_date' => now(),
            'end_date' => now()->addDays(5),
            'base_currency' => 'USD',
            'owner_id' => $userA->id,
        ]);

        // Add members
        TripMember::create(['trip_id' => $trip->id, 'user_id' => $userA->id, 'role' => 'owner', 'joined_at' => now()]);
        TripMember::create(['trip_id' => $trip->id, 'user_id' => $userB->id, 'role' => 'member', 'joined_at' => now()]);

        // Create expense
        $expense = Expense::create([
            'trip_id' => $trip->id,
            'payer_id' => $userA->id,
            'title' => 'Dinner',
            'amount' => 100,
            'currency' => 'USD',
            'category' => 'food',
        ]);

        // Create splits
        ExpenseSplit::create(['expense_id' => $expense->id, 'user_id' => $userA->id, 'amount_owed' => 50]);
        ExpenseSplit::create(['expense_id' => $expense->id, 'user_id' => $userB->id, 'amount_owed' => 50]);

        $balances = $this->calculator->calculateBalances($trip);

        $this->assertCount(2, $balances);

        // User A paid 100, owes 50, net = +50
        $userABalance = collect($balances)->firstWhere('user_id', $userA->id);
        $this->assertEquals(50, $userABalance['net_balance']);

        // User B paid 0, owes 50, net = -50
        $userBBalance = collect($balances)->firstWhere('user_id', $userB->id);
        $this->assertEquals(-50, $userBBalance['net_balance']);
    }

    public function test_calculates_settlements_correctly(): void
    {
        $userA = User::create(['name' => 'User A', 'email' => 'a@test.com', 'password' => 'password']);
        $userB = User::create(['name' => 'User B', 'email' => 'b@test.com', 'password' => 'password']);

        $trip = Trip::create([
            'name' => 'Test Trip',
            'start_date' => now(),
            'end_date' => now()->addDays(5),
            'base_currency' => 'USD',
            'owner_id' => $userA->id,
        ]);

        TripMember::create(['trip_id' => $trip->id, 'user_id' => $userA->id, 'role' => 'owner', 'joined_at' => now()]);
        TripMember::create(['trip_id' => $trip->id, 'user_id' => $userB->id, 'role' => 'member', 'joined_at' => now()]);

        $expense = Expense::create([
            'trip_id' => $trip->id,
            'payer_id' => $userA->id,
            'title' => 'Dinner',
            'amount' => 100,
            'currency' => 'USD',
            'category' => 'food',
        ]);

        ExpenseSplit::create(['expense_id' => $expense->id, 'user_id' => $userA->id, 'amount_owed' => 50]);
        ExpenseSplit::create(['expense_id' => $expense->id, 'user_id' => $userB->id, 'amount_owed' => 50]);

        $settlements = $this->calculator->calculateSettlements($trip);

        $this->assertCount(1, $settlements);
        $this->assertEquals($userB->id, $settlements[0]['from_user_id']);
        $this->assertEquals($userA->id, $settlements[0]['to_user_id']);
        $this->assertEquals(50, $settlements[0]['amount']);
    }

    public function test_balances_sum_to_zero(): void
    {
        $userA = User::create(['name' => 'User A', 'email' => 'a@test.com', 'password' => 'password']);
        $userB = User::create(['name' => 'User B', 'email' => 'b@test.com', 'password' => 'password']);

        $trip = Trip::create([
            'name' => 'Test Trip',
            'start_date' => now(),
            'end_date' => now()->addDays(5),
            'base_currency' => 'USD',
            'owner_id' => $userA->id,
        ]);

        TripMember::create(['trip_id' => $trip->id, 'user_id' => $userA->id, 'role' => 'owner', 'joined_at' => now()]);
        TripMember::create(['trip_id' => $trip->id, 'user_id' => $userB->id, 'role' => 'member', 'joined_at' => now()]);

        // User B pays 100 for food split evenly
        $expense1 = Expense::create([
            'trip_id' => $trip->id,
            'payer_id' => $userB->id,
            'title' => 'Food',
            'amount' => 100,
            'currency' => 'USD',
            'category' => 'food',
        ]);

        ExpenseSplit::create(['expense_id' => $expense1->id, 'user_id' => $userA->id, 'amount_owed' => 50]);
        ExpenseSplit::create(['expense_id' => $expense1->id, 'user_id' => $userB->id, 'amount_owed' => 50]);

        // User A pays 200 for transport split evenly
        $expense2 = Expense::create([
            'trip_id' => $trip->id,
            'payer_id' => $userA->id,
            'title' => 'Transport',
            'amount' => 200,
            'currency' => 'USD',
            'category' => 'transport',
        ]);

        ExpenseSplit::create(['expense_id' => $expense2->id, 'user_id' => $userA->id, 'amount_owed' => 100]);
        ExpenseSplit::create(['expense_id' => $expense2->id, 'user_id' => $userB->id, 'amount_owed' => 100]);

        $balances = $this->calculator->calculateBalances($trip);

        // Sum of all net balances should be 0
        $sum = collect($balances)->sum('net_balance');
        $this->assertEquals(0, $sum);
    }
}
