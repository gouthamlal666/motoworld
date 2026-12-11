<?php

namespace Tests\Feature;

use App\Livewire\Admin\Enquiries;
use App\Livewire\Admin\Roles;
use App\Livewire\Admin\Sales\Index as SalesIndex;
use App\Livewire\Admin\Sellers;
use App\Livewire\Admin\Staff;
use App\Models\Enquiry;
use App\Models\Role;
use App\Models\SellerSubmission;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $roleSlug, array $attrs = []): User
    {
        static $n = 0;
        $n++;

        return User::create($attrs + ['name' => "User {$n}", 'email' => "u{$n}@test.local", 'password' => 'secret-pass-123', 'role_id' => Role::where('slug', $roleSlug)->value('id')]);
    }

    private function role(array $permissions): Role
    {
        return Role::create(['name' => 'Custom '.uniqid(), 'slug' => 'custom-'.uniqid(), 'permissions' => Permissions::normalise($permissions)]);
    }

    public function test_default_roles_are_installed_and_manage_implies_view(): void
    {
        $this->assertEqualsCanonicalizing(['owner', 'manager', 'sales', 'buyer', 'read-only'], Role::pluck('slug')->all());
        $sales = $this->user('sales');
        $this->assertTrue($sales->can('sales.manage'));
        $this->assertTrue($sales->can('sales.view'));        // implied
        $this->assertFalse($sales->can('purchasing.view'));
        $this->assertFalse($sales->can('staff.manage'));
        $this->assertFalse($this->user('manager')->can('staff.manage'));
        $this->assertTrue($this->user('owner')->can('staff.manage'));
    }

    public function test_pages_are_restricted_by_role(): void
    {
        $this->actingAs($this->user('sales'));
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Purchase invoices')->assertDontSee('so far'); // no money panel
        $this->get(route('admin.sales.index'))->assertOk();
        $this->get(route('admin.sales.create'))->assertOk();
        $this->get(route('admin.purchasing.invoices'))->assertForbidden();
        $this->get(route('admin.insights'))->assertForbidden();
        $this->get(route('admin.insights.export'))->assertForbidden();
        $this->get(route('admin.staff'))->assertForbidden();

        $this->actingAs($this->user('read-only'));
        $this->get(route('admin.sales.index'))->assertOk()->assertDontSee('New sale');
        $this->get(route('admin.sales.create'))->assertForbidden();
        $this->get(route('admin.purchasing.invoices'))->assertOk();
    }

    public function test_livewire_actions_are_deny_by_default_for_view_only_roles(): void
    {
        $enquiry = Enquiry::create(['name' => 'Jo', 'email' => 'jo@example.com', 'phone' => '07700900000']);
        $this->actingAs($this->user('read-only'));

        Livewire::test(Enquiries::class)->call('select', $enquiry->id)->assertOk();          // read-only action allowed
        Livewire::test(Enquiries::class)->call('delete', $enquiry->id)->assertForbidden();   // anything else blocked
        $this->assertDatabaseHas('enquiries', ['id' => $enquiry->id]);
        Livewire::test(SalesIndex::class)->set('status', 'draft')->assertOk();               // filters still work
    }

    public function test_seller_offers_need_the_buy_permission(): void
    {
        $s = SellerSubmission::create(['name' => 'S', 'email' => 's@example.com', 'phone' => '1', 'address_line1' => '1 High St', 'town' => 'Chelmsford', 'postcode' => 'CM1 1AA', 'make' => 'Ford', 'model' => 'Focus', 'year' => 2015,
            'registration' => 'AB15 CDE', 'mileage' => 1, 'fuel_type' => 'Petrol', 'transmission' => 'Manual', 'terms_version' => 'x', 'terms_accepted_at' => now()]);
        $this->actingAs($this->user('', ['role_id' => $this->role(['sellers.manage'])->id]));

        Livewire::test(Sellers::class)->call('select', $s->id)->call('markReviewed')->assertOk();
        Livewire::test(Sellers::class)->call('select', $s->id)->set('offer', '900')->call('sendOffer')->assertForbidden();
        $this->assertNull($s->fresh()->offer_amount);
    }

    public function test_deactivated_and_roleless_users_cannot_sign_in_or_keep_their_session(): void
    {
        $u = $this->user('sales');
        $this->actingAs($u)->get(route('admin.dashboard'))->assertOk();
        $u->update(['is_active' => false]);
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest();

        Livewire::test(\App\Livewire\Admin\Login::class)->set('email', $u->email)->set('password', 'secret-pass-123')->call('login')->assertHasErrors('email');
        $this->assertGuest();

        $customer = User::create(['name' => 'C', 'email' => 'c@test.local', 'password' => 'secret-pass-123']);
        Livewire::test(\App\Livewire\Admin\Login::class)->set('email', $customer->email)->set('password', 'secret-pass-123')->call('login')->assertHasErrors('email');
    }

    public function test_owner_can_add_staff_with_a_role_and_they_can_sign_in(): void
    {
        $this->actingAs($this->user('owner'));
        $buyer = Role::where('slug', 'buyer')->first();

        Livewire::test(Staff::class)->call('create')
            ->set('form.name', 'Bea Buyer')->set('form.email', 'BEA@example.com')->set('form.role_id', (string) $buyer->id)->set('form.password', 'buyer-pass-2026')
            ->call('save')->assertHasNoErrors();

        $bea = User::where('email', 'bea@example.com')->first();
        $this->assertTrue($bea->role->is($buyer));
        auth()->logout();
        Livewire::test(\App\Livewire\Admin\Login::class)->set('email', 'bea@example.com')->set('password', 'buyer-pass-2026')->call('login')->assertHasNoErrors();
        $this->assertAuthenticatedAs($bea);
    }

    public function test_non_owner_staff_managers_cannot_escalate_privileges(): void
    {
        $hr = $this->user('', ['role_id' => $this->role(['staff.manage', 'cars.view'])->id]);
        $this->actingAs($hr);

        // Cannot hand out the Owner role or a role with permissions they lack
        Livewire::test(Staff::class)->call('create')->set('form.name', 'X')->set('form.email', 'x@example.com')
            ->set('form.role_id', (string) Role::owner()->id)->set('form.password', 'abc-password-1')->call('save')->assertHasErrors('form.role_id');
        Livewire::test(Staff::class)->call('create')->set('form.name', 'X')->set('form.email', 'x@example.com')
            ->set('form.role_id', (string) Role::where('slug', 'manager')->value('id'))->set('form.password', 'abc-password-1')->call('save')->assertHasErrors('form.role_id');

        // Cannot build a role with permissions they lack
        Livewire::test(Roles::class)->call('create')->set('name', 'Sneaky')->set('permissions', ['cars.view', 'reports.view'])->call('save')->assertHasErrors('permissions');
        Livewire::test(Roles::class)->call('create')->set('name', 'Fine')->set('permissions', ['cars.view'])->call('save')->assertHasNoErrors();

        // Cannot touch an owner account
        $owner = $this->user('owner');
        Livewire::test(Staff::class)->call('toggleActive', $owner->id)->assertForbidden();
        $this->assertTrue($owner->fresh()->is_active);
    }

    public function test_the_last_owner_cannot_be_removed_and_owner_role_is_locked(): void
    {
        $me = $this->user('owner');
        $other = $this->user('owner');
        $this->actingAs($me);

        Livewire::test(Staff::class)->call('delete', $other->id)->assertHasNoErrors();   // still one owner left (me)
        $this->assertDatabaseMissing('users', ['id' => $other->id]);

        Livewire::test(Staff::class)->call('edit', $me->id)->set('form.role_id', (string) Role::where('slug', 'manager')->value('id'))
            ->call('save')->assertHasErrors('form.role_id');                                 // cannot demote yourself
        Livewire::test(Roles::class)->call('edit', Role::owner()->id)->assertForbidden();
        Livewire::test(Roles::class)->call('delete', Role::where('slug', 'sales')->value('id'))->assertOk();
        $this->assertDatabaseMissing('roles', ['slug' => 'sales']);
    }

    public function test_editing_a_role_takes_effect_immediately(): void
    {
        $u = $this->user('read-only');
        $this->actingAs($u)->get(route('admin.insights'))->assertForbidden();
        $role = $u->role;
        $role->update(['permissions' => Permissions::normalise([...$role->permissions, 'reports.view'])]);
        $this->actingAs($u->fresh())->get(route('admin.insights'))->assertOk();
    }
}
