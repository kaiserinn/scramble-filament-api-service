<?php

namespace Undeadevs\ScrambleFilamentApiService;

use Dedoc\Scramble\Extensions\OperationExtension;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\PhpDoc;
use Dedoc\Scramble\Support\RouteInfo;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use ReflectionClass;
use Rupadana\ApiService\Contracts\HasAllowedFilters;
use Rupadana\ApiService\Http\Handlers;
use Spatie\QueryBuilder\AllowedFilter;

class AllowedFiltersExtension extends OperationExtension {
    public function handle(Operation $operation, RouteInfo $routeInfo) {
        $routeClass = $routeInfo->className();
        if (
            is_subclass_of($routeClass, Handlers::class) &&
            str_ends_with($routeClass, 'PaginationHandler') &&
            array_key_exists(HasAllowedFilters::class, class_implements($modelClass = $routeClass::getModel()))
        ) {
            $allowedFilters = $modelClass::getAllowedFilters() ?? [];
            if (count($allowedFilters) <= 0) {
                return;
            }
            $docNodeFilters = $this->findDocNodeOfFilters($modelClass, $allowedFilters);
            $parameters = [];
            foreach ($docNodeFilters as $filterName => [$filter, $docNode]) {

                // Get phpdoc values
                $description = trim($docNode->getAttribute('summary') . ' ' . $docNode->getAttribute('description'));
                $examples = array_values($docNode->getTagsByName('@example') ?? []);
                $examples = array_map(fn($example) => $example->value->value ?? null, $examples);
                $defaults = array_values($docNode->getTagsByName('@default') ?? []);
                $defaults = array_map(fn($default) => $default->value->value ?? null, $defaults);
                $deprecated = count(array_values($docNode->getTagsByName('@deprecated') ?? [])) > 0;

                $parameter = new Parameter(config('query-builder.parameters.filter'), 'query');
                $paramType = new StringType();

                $parameter->description($description);
                if ($filter instanceof AllowedFilter) {
                    if ($filter->hasDefault()) {
                        $paramType->default($filter->getDefault());
                    }
                    $paramType->nullable((new ReflectionClass($filter))->getProperty('nullable')->getValue($filter));
                }
                if (count($examples) > 0) {
                    $paramType->examples($examples);
                }
                if (count($defaults) > 0) {
                    // Override default with phpdoc if present
                    $paramType->default($defaults[0]);
                }
                $parameter->setSchema(Schema::fromType($paramType));
                $parameter->deprecated = $deprecated;

                $parameter->setName(config('query-builder.parameters.filter') . '[' . $filterName . ']');

                array_push($parameters, $parameter);
            }
            $operation->addParameters($parameters);
        }
    }

    /**
     * @param  (string|AllowedFilter)[]  $filters
     * @return array<string, array{string|AllowedFilter, PhpDocNode}>
     */
    public function findDocNodeOfFilters(string $modelClass, array $filters): array {
        $modelClassR = new ReflectionClass($modelClass);
        $getAllowedFiltersR = $modelClassR->getMethod('getAllowedFilters');
        $getAllowedFiltersToken = token_get_all("<?php\n" .
            implode('',
                array_slice(
                    file($getAllowedFiltersR->getFileName()),
                    $getAllowedFiltersR->getStartLine() - 1, $getAllowedFiltersR->getEndLine() - $getAllowedFiltersR->getStartLine() + 1
                )
            )
        );

        $docComments = array_combine(
            array_map(fn($filter) => is_string($filter) ? $filter : $filter->getName(), $filters),
            array_map(fn($filter) => [$filter, '/** */'], $filters)
        );
        for ($i = 0; $i < count($getAllowedFiltersToken) - 1; $i++) {
            while ($i < count($getAllowedFiltersToken) - 2 && $getAllowedFiltersToken[$i][0] == T_WHITESPACE) {
                $i++;
            }
            [$tokenType, $tokenValue] = $getAllowedFiltersToken[$i];
            while ($i < count($getAllowedFiltersToken) - 2 && $getAllowedFiltersToken[$i + 1][0] == T_WHITESPACE) {
                $i++;
            }
            [$nextTokenType, $nextTokenValue] = $getAllowedFiltersToken[$i + 1];
            if ($nextTokenType == T_CONSTANT_ENCAPSED_STRING) {
                $filterI = array_search(trim($nextTokenValue, "'\""), array_map(fn($filter) => is_string($filter) ? $filter : $filter->getName(), $filters));
                if ($filterI === false) {
                    continue;
                }
                /** @var string|AllowedFilter */
                $filter = $filters[$filterI];
                if (is_string($filter) && $tokenType == T_DOC_COMMENT) {
                    /** @var string|AllowedFilter */
                    $filter = array_splice($filters, $filterI, 1)[0];
                    $docComments[$filter][1] = $tokenValue;
                } elseif ($filter instanceof AllowedFilter) {
                    $j = $i;
                    while ($j > 0 && ($getAllowedFiltersToken[$j][0] != T_STRING || $getAllowedFiltersToken[$j][1] != 'AllowedFilter')) {
                        $j--;
                    }
                    $j--;
                    while ($j > 0 && $getAllowedFiltersToken[$j][0] == T_WHITESPACE) {
                        $j--;
                    }
                    [$tokenType, $tokenValue] = $getAllowedFiltersToken[$j];
                    if ($tokenType == T_DOC_COMMENT) {
                        $docComments[$filter->getName()][1] = $tokenValue;
                    }
                }
            }
        }
        foreach ($docComments as $filterName => [$filter, $comment]) {
            $docComments[$filterName][1] = PhpDoc::parse($comment);
        }

        return $docComments;
    }
}
