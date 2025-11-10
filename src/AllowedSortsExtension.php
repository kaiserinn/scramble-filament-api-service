<?php

namespace Undeadevs\ScrambleFilamentApiService;

use Dedoc\Scramble\Extensions\OperationExtension;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\RouteInfo;
use Rupadana\ApiService\Contracts\HasAllowedSorts;
use Rupadana\ApiService\Http\Handlers;
use Spatie\QueryBuilder\AllowedSort;

class AllowedSortsExtension extends OperationExtension {
    public function handle(Operation $operation, RouteInfo $routeInfo) {
        $routeClass = $routeInfo->className();
        if (
            is_subclass_of($routeClass, Handlers::class) &&
            str_ends_with($routeClass, 'PaginationHandler') &&
            array_key_exists(HasAllowedSorts::class, class_implements($modelClass = $routeClass::getModel()))
        ) {
            $allowedSorts = collect($modelClass::getAllowedSorts() ?? []);
            if ($allowedSorts->isEmpty()) {
                return;
            }
            $allowedSortsString = $allowedSorts->map(fn($sort) => '`' . match (true) {
                is_string($sort) => $sort,
                $sort instanceof AllowedSort => $sort->getName(),
            } . '`')->join(', ');
            $operation->addParameters([
                (new Parameter(config('query-builder.parameters.sort'), 'query'))->setSchema(Schema::fromType(new StringType()))->description('Possible values are: ' . $allowedSortsString . '. For multiple options, separate them by comma. For descending order, add `-` at the front of the sort.'),
            ]);
        }
    }
}
