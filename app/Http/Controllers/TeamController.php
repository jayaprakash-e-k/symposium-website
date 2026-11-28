<?php

namespace App\Http\Controllers;

use App\Enums\TeamGroup;
use App\Models\TeamMember;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function __invoke(): View
    {
        $members = TeamMember::query()
            ->where('is_published', true)
            ->with('department')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (TeamMember $member) => $member->group->value);

        return view('team', [
            'groups' => collect(TeamGroup::cases())
                ->filter(fn (TeamGroup $group) => $members->has($group->value))
                ->mapWithKeys(fn (TeamGroup $group) => [$group->value => ['label' => $group->getLabel(), 'members' => $members[$group->value]]]),
        ]);
    }
}
