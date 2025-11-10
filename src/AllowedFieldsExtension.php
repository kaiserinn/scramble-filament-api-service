<?php

namespace Undeadevs\ScrambleFilamentApiService;

use Dedoc\Scramble\Extensions\OperationExtension;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Rupadana\ApiService\Contracts\HasAllowedFields;
use Rupadana\ApiService\Http\Handlers;

class AllowedFieldsExtension extends OperationExtension {
    public function handle(Operation $operation, RouteInfo $routeInfo) {
        $routeClass = $routeInfo->className();
        if (
            is_subclass_of($routeClass, Handlers::class) &&
            str_ends_with($routeClass, 'PaginationHandler') &&
            array_key_exists(HasAllowedFields::class, class_implements($modelClass = $routeClass::getModel()))
        ) {
            /** @var Collection<int, string> */
            $allowedFields = collect($modelClass::getAllowedFields() ?? []);

            if ($allowedFields->isEmpty()) {
                return;
            }

            $prefixedFields = [];

            foreach ($allowedFields as $field) {
                $prefix = (new $modelClass)->getTable();
                $fieldName = $field;
                if (Str::contains($field, '.')) {
                    $prefix = Str::beforeLast($field, '.');
                    $fieldName = Str::afterLast($field, '.');
                }

                if (!array_key_exists($prefix, $prefixedFields) || !$prefixedFields[$prefix] instanceof Collection) {
                    $prefixedFields[$prefix] = collect([]);
                }
                $prefixedFields[$prefix]->push($fieldName);

                if (!array_key_exists('', $prefixedFields) || !$prefixedFields[''] instanceof Collection) {
                    $prefixedFields[''] = collect([]);
                }
                $prefixedFields['']->push($field);
            }

            foreach ($prefixedFields as $prefix => $fieldNames) {
                $queryKey = config('query-builder.parameters.fields');
                if ($prefix != '') {
                    $queryKey .= "[$prefix]";
                }

                $fieldNamesString = $fieldNames->map(fn($field) => "`$field`")->join(', ');

                $operation->addParameters([
                    (new Parameter($queryKey, 'query'))->setSchema(Schema::fromType(new StringType()))->description('Possible values are: ' . $fieldNamesString . '. For multiple options, separate them by comma.'),
                ]);
            }
        }
    }
}
