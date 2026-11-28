<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Providers\Filament\AdminPanelProvider;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_groups_are_collapsible_collapsed_and_ordered(): void
    {
        $groups = collect(Filament::getPanel('admin')->getNavigationGroups());

        $this->assertSame(AdminPanelProvider::NAVIGATION_GROUPS, $groups->map(fn (NavigationGroup $g) => $g->getLabel())->values()->all());
        $this->assertSame(array_search('Finance', AdminPanelProvider::NAVIGATION_GROUPS, true) + 1, array_search('Reports', AdminPanelProvider::NAVIGATION_GROUPS, true));

        foreach ($groups as $group) {
            $this->assertTrue($group->isCollapsible(), $group->getLabel());
            $this->assertTrue($group->isCollapsed(), $group->getLabel());
        }
    }

    public function test_panel_includes_the_active_group_script(): void
    {
        $this->actingAs(User::factory()->admin()->create()->refresh());

        $this->get('/admin/reports/overview')
            ->assertOk()
            ->assertSee('syncSidebarGroups', false)
            ->assertSee('livewire:navigated', false)
            ->assertSee('data-group-label="Reports"', false);
    }
}
