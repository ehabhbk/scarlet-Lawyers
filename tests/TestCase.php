<?php

namespace Tests;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function seedBaseline(): void
    {
        $this->seed([RolePermissionSeeder::class, ChartOfAccountsSeeder::class]);
    }

    protected function actingAsRole(string $slug, array $attributes = []): User
    {
        $user = User::factory()->create($attributes + ['status' => 'active']);
        $user->roles()->sync([Role::where('slug', $slug)->value('id')]);

        $this->actingAs($user, 'sanctum')->withHeader('Accept', 'application/json');

        return $user;
    }

    protected function apiGet(string $url, ?User $user = null)
    {
        return ($user ? $this->actingAs($user, 'sanctum') : $this)->withHeader('Accept', 'application/json')->getJson($url);
    }

    protected function apiPost(string $url, array $data = [], ?User $user = null)
    {
        return ($user ? $this->actingAs($user, 'sanctum') : $this)->withHeader('Accept', 'application/json')->postJson($url, $data);
    }

    protected function apiPut(string $url, array $data = [], ?User $user = null)
    {
        return ($user ? $this->actingAs($user, 'sanctum') : $this)->withHeader('Accept', 'application/json')->putJson($url, $data);
    }

    protected function apiDelete(string $url, ?User $user = null)
    {
        return ($user ? $this->actingAs($user, 'sanctum') : $this)->withHeader('Accept', 'application/json')->deleteJson($url);
    }
}
