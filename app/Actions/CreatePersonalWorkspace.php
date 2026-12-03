<?php

namespace App\Actions;

use App\Models\Category;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

/**
 * Onboarding: setiap user baru otomatis punya workspace pribadi + kategori default.
 */
class CreatePersonalWorkspace
{
    public function handle(User $user): Workspace
    {
        return DB::transaction(function () use ($user) {
            $workspace = Workspace::create([
                'owner_id' => $user->id,
                'name' => 'Keuangan '.str($user->name)->before(' ')->limit(40, ''),
            ]);

            $workspace->members()->attach($user->id, ['role' => 'owner']);

            foreach (config('kasku.default_categories') as $type => $categories) {
                foreach ($categories as $category) {
                    Category::create($category + [
                        'workspace_id' => $workspace->id,
                        'type' => $type,
                        'is_default' => true,
                    ]);
                }
            }

            $user->forceFill(['current_workspace_id' => $workspace->id])->saveQuietly();

            return $workspace;
        });
    }
}
