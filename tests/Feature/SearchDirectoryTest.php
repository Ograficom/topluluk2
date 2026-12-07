<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\User;
use App\Support\SearchDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_directory_returns_matching_public_users_and_active_channels(): void
    {
        $viewer = User::factory()->create();
        $match = User::factory()->create(['name' => 'Directory Sample']);
        $blocked = User::factory()->create(['name' => 'Directory Hidden']);
        $viewer->blockedUsers()->attach($blocked);
        $active = Channel::query()->create(['name' => 'Directory Active', 'slug' => 'directory-active', 'is_active' => true]);
        Channel::query()->create(['name' => 'Directory Inactive', 'slug' => 'directory-inactive', 'is_active' => false]);
        $this->assertSame([$match->id], SearchDirectory::members('Directory', $viewer)->get()->modelKeys());
        $this->assertSame([$active->id], SearchDirectory::channels('Directory')->get()->modelKeys());
        $this->assertCount(0, SearchDirectory::members('%%%', $viewer)->get());
    }
}
