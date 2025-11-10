<?php

namespace Undeadevs\ScrambleFilamentApiService;

use Dedoc\Scramble\Extensions\OperationExtension;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\RouteInfo;
use Rupadana\ApiService\Contracts\HasAllowedIncludes;
use Rupadana\ApiService\Http\Handlers;
use Spatie\QueryBuilder\AllowedInclude;

class AllowedIncludesExtension extends OperationExtension {
    public function handle(Operation $operation, RouteInfo $routeInfo) {
        $routeClass = $routeInfo->className();
        if (
            is_subclass_of($routeClass, Handlers::class) &&
            str_ends_with($routeClass, 'PaginationHandler') &&
            array_key_exists(HasAllowedIncludes::class, class_implements($modelClass = $routeClass::getModel()))
        ) {
            $allowedIncludes = collect($modelClass::getAllowedIncludes() ?? []);
            if ($allowedIncludes->isEmpty()) {
                return;
            }
            $allowedIncludesString = $allowedIncludes->map(fn($include) => '`' . match (true) {
                is_string($include) => $include,
                $include instanceof AllowedInclude => $include->getName(),
            } . '`')->join(', ');
            $operation->addParameters([
                (new Parameter(config('query-builder.parameters.include'), 'query'))->setSchema(Schema::fromType(new StringType()))->description('Possible values are: ' . $allowedIncludesString . '. For multiple options, separate them by comma. For descending order, add `-` at the front of the include.'),
            ]);
        }
    }
}
