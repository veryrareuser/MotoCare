<?php

namespace Tests\Feature;

use App\Enums\InventoryMovementType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ServiceOrderStatus;
use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\Motorcycle;
use App\Models\Payment;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderMechanic;
use App\Models\Sparepart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffPhaseFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_staff_can_record_global_stock_in_and_view_ledger(): void
    {
        $inventory = User::factory()->role(UserRole::InventoryStaff)->create();
        $admin = User::factory()->role(UserRole::Admin)->create();
        $sparepart = Sparepart::factory()->create([
            'name' => 'Oli Yamalube Sport',
            'unit' => 'botol',
            'stock_quantity' => 5,
        ]);

        $this->actingAs($inventory)
            ->get(route('staff.stock-in.create'))
            ->assertOk()
            ->assertSee('Oli Yamalube Sport');

        $this->actingAs($inventory)
            ->post(route('staff.stock-in.store'), [
                'sparepart_id' => $sparepart->id,
                'movement_type' => InventoryMovementType::In->value,
                'quantity' => 7,
                'notes' => 'Kiriman gudang pusat',
            ])
            ->assertRedirect(route('staff.stock-in.create', ['sparepart_id' => $sparepart->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame('12.00', $sparepart->fresh()->stock_quantity);

        $this->actingAs($inventory)
            ->get(route('staff.stock-movements.index'))
            ->assertOk()
            ->assertSee('Oli Yamalube Sport')
            ->assertSee('Kiriman gudang pusat');

        $this->actingAs($admin)
            ->get(route('staff.stock-in.create'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('staff.stock-movements.index'))
            ->assertOk();
    }

    public function test_admin_and_owner_can_view_customers_and_only_admin_can_toggle_status(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $owner = User::factory()->role(UserRole::Owner)->create();
        $cashier = User::factory()->role(UserRole::Cashier)->create();
        $customer = User::factory()->role(UserRole::Customer)->create(['name' => 'Budi Santoso']);
        Motorcycle::factory()->create(['user_id' => $customer->id, 'license_plate' => 'B 1234 XYZ']);

        $this->actingAs($admin)
            ->get(route('staff.customers.index'))
            ->assertOk()
            ->assertSee('Budi Santoso');

        $this->actingAs($owner)
            ->get(route('staff.customers.show', $customer))
            ->assertOk()
            ->assertSee('B 1234 XYZ');

        $this->actingAs($owner)
            ->patch(route('staff.customers.deactivate', $customer))
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('staff.customers.deactivate', $customer))
            ->assertRedirect(route('staff.customers.show', $customer));

        $this->assertFalse($customer->fresh()->is_active);

        $this->actingAs($admin)
            ->patch(route('staff.customers.activate', $customer))
            ->assertRedirect(route('staff.customers.show', $customer));

        $this->assertTrue($customer->fresh()->is_active);

        $this->actingAs($cashier)
            ->get(route('staff.customers.index'))
            ->assertForbidden();
    }

    public function test_mechanic_can_view_only_own_completed_work_history(): void
    {
        $mechanic = User::factory()->role(UserRole::Mechanic)->create();
        $otherMechanic = User::factory()->role(UserRole::Mechanic)->create();
        $admin = User::factory()->role(UserRole::Admin)->create();

        $customer = User::factory()->role(UserRole::Customer)->create();
        $motorcycle = Motorcycle::factory()->create(['user_id' => $customer->id]);

        $ownCompletedOrder = ServiceOrder::factory()->create([
            'work_order_number' => 'WO-20261127-001',
            'customer_id' => $customer->id,
            'motorcycle_id' => $motorcycle->id,
            'status' => ServiceOrderStatus::Completed,
            'completed_at' => now(),
        ]);

        ServiceOrderMechanic::factory()->create([
            'service_order_id' => $ownCompletedOrder->id,
            'mechanic_id' => $mechanic->id,
        ]);

        $otherCompletedOrder = ServiceOrder::factory()->create([
            'work_order_number' => 'WO-20261127-002',
            'customer_id' => $customer->id,
            'motorcycle_id' => $motorcycle->id,
            'status' => ServiceOrderStatus::Completed,
            'completed_at' => now(),
        ]);

        ServiceOrderMechanic::factory()->create([
            'service_order_id' => $otherCompletedOrder->id,
            'mechanic_id' => $otherMechanic->id,
        ]);

        $this->actingAs($mechanic)
            ->get(route('staff.mechanic-history'))
            ->assertOk()
            ->assertSee('WO-20261127-001')
            ->assertDontSee('WO-20261127-002');

        $this->actingAs($admin)
            ->get(route('staff.mechanic-history'))
            ->assertForbidden();
    }

    public function test_owner_can_view_reports_and_other_roles_are_forbidden(): void
    {
        $owner = User::factory()->role(UserRole::Owner)->create();
        $admin = User::factory()->role(UserRole::Admin)->create();
        $cashier = User::factory()->role(UserRole::Cashier)->create();
        $customer = User::factory()->role(UserRole::Customer)->create();
        $motorcycle = Motorcycle::factory()->create(['user_id' => $customer->id]);

        $order = ServiceOrder::factory()->create([
            'customer_id' => $customer->id,
            'motorcycle_id' => $motorcycle->id,
            'status' => ServiceOrderStatus::Completed,
            'checked_in_at' => now(),
            'completed_at' => now(),
        ]);

        $invoice = Invoice::factory()->create([
            'service_order_id' => $order->id,
            'total_amount' => 150000,
            'paid_amount' => 150000,
            'issued_at' => now(),
        ]);

        Payment::factory()->create([
            'invoice_id' => $invoice->id,
            'amount' => 150000,
            'payment_method' => PaymentMethod::Cash,
            'payment_status' => PaymentStatus::Paid,
            'received_by' => $cashier->id,
            'paid_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('staff.reports.index'))
            ->assertOk()
            ->assertSee('Rp 150.000');

        $this->actingAs($admin)
            ->get(route('staff.reports.index'))
            ->assertForbidden();
    }

    public function test_staff_dashboard_loads_live_metrics_for_all_staff_roles(): void
    {
        foreach ([
            UserRole::Admin,
            UserRole::Mechanic,
            UserRole::InventoryStaff,
            UserRole::Cashier,
            UserRole::Owner,
        ] as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user)
                ->get(route('staff.dashboard'))
                ->assertOk();
        }
    }
}
