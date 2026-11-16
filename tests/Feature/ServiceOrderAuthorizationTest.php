<?php

namespace Tests\Feature;

use App\Actions\ServiceOrder\AddServiceOrderPart;
use App\Actions\ServiceOrder\AddServiceOrderService;
use App\Actions\ServiceOrder\AssignServiceOrderMechanic;
use App\Actions\ServiceOrder\TransitionServiceOrderStatus;
use App\Enums\ServiceOrderStatus;
use App\Enums\UserRole;
use App\Models\Motorcycle;
use App\Models\ServiceOrder;
use App\Models\ServiceType;
use App\Models\Sparepart;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceOrderAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_cashier_cannot_move_the_work_order_status_through_the_action(): void
    {
        $cashier = User::factory()->role(UserRole::Cashier)->create();
        $serviceOrder = $this->workOrder();

        $this->expectException(AuthorizationException::class);

        app(TransitionServiceOrderStatus::class)->handle(
            $serviceOrder,
            ServiceOrderStatus::BeingInspected,
            $cashier,
        );
    }

    public function test_a_cashier_cannot_add_a_service_line_through_the_action(): void
    {
        $cashier = User::factory()->role(UserRole::Cashier)->create();
        $serviceOrder = $this->workOrder();
        $serviceType = ServiceType::factory()->create();

        $this->expectException(AuthorizationException::class);

        app(AddServiceOrderService::class)->handle(
            $serviceOrder,
            $serviceType,
            1.0,
            $cashier,
        );
    }

    public function test_inventory_staff_cannot_add_a_part_line_through_the_action(): void
    {
        $inventoryStaff = User::factory()->role(UserRole::InventoryStaff)->create();
        $serviceOrder = $this->workOrder();
        $sparepart = Sparepart::factory()->create(['stock_quantity' => 10]);

        $this->expectException(AuthorizationException::class);

        app(AddServiceOrderPart::class)->handle(
            $serviceOrder,
            $sparepart,
            1.0,
            $inventoryStaff,
        );
    }

    public function test_inventory_staff_cannot_assign_a_mechanic_through_the_action(): void
    {
        $inventoryStaff = User::factory()->role(UserRole::InventoryStaff)->create();
        $mechanic = User::factory()->role(UserRole::Mechanic)->create();
        $serviceOrder = $this->workOrder();

        $this->expectException(AuthorizationException::class);

        app(AssignServiceOrderMechanic::class)->handle(
            $serviceOrder,
            $mechanic,
            $inventoryStaff,
        );
    }

    public function test_a_mechanic_can_add_a_service_line_through_the_action(): void
    {
        $mechanic = User::factory()->role(UserRole::Mechanic)->create();
        $serviceOrder = $this->workOrder();
        $serviceType = ServiceType::factory()->create(['base_price' => 60000]);

        $line = app(AddServiceOrderService::class)->handle(
            $serviceOrder,
            $serviceType,
            2.0,
            $mechanic,
        );

        $this->assertSame(2.0, (float) $line->quantity);
        $this->assertSame(120000.0, $line->lineTotal());
        $this->assertSame(1, $serviceOrder->services()->count());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function workOrder(
        array $attributes = [],
        int $odometer = 10000,
    ): ServiceOrder {
        $customer = User::factory()->create();

        $motorcycle = Motorcycle::factory()->create([
            'user_id' => $customer->id,
            'odometer_current' => $odometer,
        ]);

        return ServiceOrder::factory()->create([
            'customer_id' => $customer->id,
            'motorcycle_id' => $motorcycle->id,
            'odometer_in' => $odometer,
            ...$attributes,
        ]);
    }
}
