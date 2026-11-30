# Filament: `Select::relationship()` crashes when the related key is cast to a backed enum

Minimal reproduction for a regression in **filament/filament v5.12.1** (still present in v5.12.2). Works on v5.12.0.

## The problem

`Category` casts its primary key to a backed enum:

```php
protected function casts(): array
{
    return ['id' => CategoryId::class];
}
```

`PostResource` uses an ordinary relationship select:

```php
Select::make('category_id')->relationship('category', 'name')->required()
```

Creating or saving a post throws:

```
Object of class App\Enums\CategoryId could not be converted to string
vendor/filament/forms/src/Components/Select.php:895
```

## Cause

[#21146](https://github.com/filamentphp/filament/pull/21146) ("fix: preserve relationship option key matching") added this check after the selected-record lookup:

```php
if ((! $record) || ((string) $record->getAttribute(Str::afterLast($qualifiedRelatedKeyName, '.')) !== (string) $state)) {
    return null;
}
```

`$record->getAttribute()` returns the enum instance, and a `BackedEnum` cannot be cast to `string`. The same pattern was added to `ModalTableSelect`, `MorphToSelect\Type`, and `SelectColumn`.

## Reproduce

```bash
git clone https://github.com/drewtownchi/filament-enum-key-repro.git
cd filament-enum-key-repro
composer install
cp .env.example .env
php artisan key:generate
php artisan test --filter=EnumPrimaryKeySelectTest
```

Both tests in [`tests/Feature/EnumPrimaryKeySelectTest.php`](tests/Feature/EnumPrimaryKeySelectTest.php) fail on v5.12.2.

To confirm they pass before the regression:

```bash
composer require filament/filament:5.12.0 -W
php artisan test --filter=EnumPrimaryKeySelectTest
```

To try it in the browser: `touch database/database.sqlite && php artisan migrate && php artisan make:filament-user`, then `php artisan serve` and open `/admin/posts/create`.

## Relevant files

- `app/Enums/CategoryId.php`
- `app/Models/Category.php` (enum-cast primary key)
- `app/Models/Post.php`
- `app/Filament/Resources/Posts/PostResource.php`
- `database/migrations/2026_11_30_000000_create_categories_and_posts_tables.php`
- `tests/Feature/EnumPrimaryKeySelectTest.php`
