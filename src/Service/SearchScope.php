<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

/**
 * What global search covers for one entity, for the current user.
 *
 * @internal
 */
final readonly class SearchScope
{
    /**
     * @param list<string>                $paths       Fields and to-one paths, relative to the entity
     * @param array<string, list<string>> $collections Item fields keyed by collection association
     */
    public function __construct(
        public array $paths = [],
        public array $collections = [],
    ) {}

    public function isEmpty(): bool
    {
        return $this->paths === [] && $this->collections === [];
    }

    /**
     * Every searched field as a dotted path, collection fields included.
     *
     * @return list<string>
     */
    public function allFields(): array
    {
        $fields = $this->paths;

        foreach ($this->collections as $association => $itemFields) {
            foreach ($itemFields as $field) {
                $fields[] = $association . '.' . $field;
            }
        }

        return $fields;
    }
}
