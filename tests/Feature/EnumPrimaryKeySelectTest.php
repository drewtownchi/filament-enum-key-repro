<?php

namespace Tests\Feature;

use App\Enums\CategoryId;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The related model (Category) casts its primary key to a backed enum.
 * Since filament/filament v5.12.1 (PR #21146), Select::relationship() compares
 * `(string) $record->getAttribute($key) !== (string) $state`, which throws
 * "Object of class App\Enums\CategoryId could not be converted to string".
 * Both tests pass on v5.12.0.
 */
class EnumPrimaryKeySelectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_it_creates_a_post_with_a_relationship_select_whose_related_key_is_an_enum(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Hello',
                'category_id' => CategoryId::Guides->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(Post::class, [
            'title' => 'Hello',
            'category_id' => CategoryId::Guides->value,
        ]);
    }

    public function test_it_saves_the_edit_form_for_a_post_whose_related_key_is_an_enum(): void
    {
        $post = Post::create([
            'title' => 'Hello',
            'category_id' => CategoryId::News,
        ]);

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['title' => 'Updated'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Updated', $post->refresh()->title);
    }
}
