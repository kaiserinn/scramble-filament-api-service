# Scramble Extension for Filament API Service with Spatie Query Builder

A scramble extension to integrate better with Filament API Service usage of Spatie Query Builder. This will detect any `getAllowedFields`, `getAllowedFilters`, `getAllowedIncludes`, and `getAllowedSorts` in models.

## Installation

```bash
composer require undeadevs/scramble-filament-api-service
```

## Usage

Register the extension in `config/scramble.php`:

```php
// ...
'extensions' => [
    // ...
    \Undeadevs\ScrambleFilamentApiService\AllowedFieldsExtension::class,
    \Undeadevs\ScrambleFilamentApiService\AllowedFiltersExtension::class,
    \Undeadevs\ScrambleFilamentApiService\AllowedIncludesExtension::class,
    \Undeadevs\ScrambleFilamentApiService\AllowedSortsExtension::class,
],
// ...
```
