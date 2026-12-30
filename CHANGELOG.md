# Changelog

## 0.2.0 (unreleased)

- Tab in Laravel Debugbar 4 with the variables of `ladybug_log()` and `@ladybug_log`

## 0.1.0 (2026-12-30)

First version:

- Models show their attributes, unsaved changes and loaded relations, without running queries
- Collections show only their items, and Carbon dates, intervals and periods only their value
- The attributes in `$hidden` are not shown, like passwords and tokens
- `@ld` dumps variables in Blade
- Nothing is shown if `APP_DEBUG` is not enabled
