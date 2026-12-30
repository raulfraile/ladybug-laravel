<p align="center">
  <img src="doc/images/logo.svg" width="128" height="128" alt="">
</p>

<h1 align="center">Ladybug for Laravel</h1>

[Ladybug](https://github.com/raulfraile/ladybug) dumps variables in a readable way. This package shows Eloquent models,
collections and Carbon dates without the internal properties of Laravel, and adds `@ld` to Blade.

Requires PHP 8.4 and Laravel 12 or 13. Until version 1.0, the configuration and the output may change.

```
object(App\Models\User)
  >> Model
  [table]: string(5) "users"
  [attributes]: array(4)
    [id]: int 1
    [name]: string(9) "Ana Maria"
    [password]: hidden
    [born_at]: string(19) "1990-05-04 00:00:00"
  [unsaved changes, previous values]: array(1)
    [name]: string(3) "Ana"
  [relations]: >> Relations
    [posts]: >> Collection (2)
      ...
```

## Installation

```bash
composer require raulfraile/ladybug-laravel
```

Laravel finds the package by itself. If you install it with `--dev`, `ld()` does not exist in production, so a forgotten call
would be an error instead of doing nothing.

## Usage

```php
ld($user);  // Dumps
ldd($user); // Dumps and stops
```

```blade
@ld($user, $posts)
```

With [Laravel Debugbar](https://github.com/fruitcake/laravel-debugbar) 4, you can also see the variables in its Ladybug tab,
without changing the page:

```php
ladybug_log($user, $posts); // In Blade, @ladybug_log($user, $posts)
```

If Debugbar is not installed or enabled, it does nothing.

- **Models:** the attributes as they are in the database, the changes that are not saved, and the relations that are already
  loaded. It does not run queries, accessors nor casts
- **Secrets:** passwords, tokens and the attributes in `$hidden` are not shown
- **Collections:** only their items. Lazy collections are not read
- **Dates:** the date and time zone of Carbon, also its intervals and periods
- **Production:** without `APP_DEBUG`, a forgotten `ld()` or `ldd()` does nothing

## AI assistants

An assistant can log a variable with `ladybug_log()`, repeat the request, and read its value in the console:

```bash
php artisan ladybug:logged                # The last request that logged something
php artisan ladybug:logged --format=toon  # llm (by default), toon or text
```

```
GET /orders/7 2026-01-02 10:00:00 01KDZ...

app/Http/Controllers/OrderController.php:25
App\Models\Order{table:"orders",attributes:{id:7,total:"12.50",api_token:(hidden)}}
```

It needs Laravel Debugbar 4. With [Laravel Boost](https://github.com/laravel/boost), `php artisan boost:install` also offers a
skill that explains it to the assistant.

Passwords, tokens and the attributes in `$hidden` are not shown, but **other personal data, such as names and emails, is**, and
the assistant sends what it reads to its provider.

## Configuration

```bash
php artisan vendor:publish --tag=ladybug-config
```

All the options are explained in `config/ladybug.php`. With `'summaries' => false`, models, collections and dates show everything.

## Comparison with dd()

```bash
php examples/compare.php --text
php examples/compare.php > compare.html
```

## License

Released under the MIT License. See the [LICENSE](LICENSE) file for details.
