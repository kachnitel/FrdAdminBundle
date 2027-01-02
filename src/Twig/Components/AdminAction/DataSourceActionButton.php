<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Twig\Components\AdminAction;

use Kachnitel\AdminBundle\BatchAction\BatchActionComponentInterface;
use Kachnitel\AdminBundle\DataSource\DataSourceRegistry;
use Kachnitel\AdminBundle\Service\EntityListBatchService;
use Kachnitel\AdminBundle\ValueObject\BatchAction;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Button for an action declared by a BatchActionDataSourceInterface.
 *
 * @internal
 */
#[AsLiveComponent('K:Admin:Action:DataSource', template: '@KachnitelAdmin/components/AdminAction/DataSourceActionButton.html.twig')]
class DataSourceActionButton implements BatchActionComponentInterface
{
    use DefaultActionTrait;
    use BatchActionTrait;

    /** Set for lists addressed by data source ID. */
    #[LiveProp]
    public ?string $dataSourceId = null;

    #[LiveProp]
    public string $actionName = '';

    public function __construct(
        private readonly EntityListBatchService $batchService,
        private readonly DataSourceRegistry $registry,
    ) {}

    public function getAction(): ?BatchAction
    {
        $dataSource = $this->registry->resolve($this->dataSourceId, $this->entityShortClass, $this->entityClass);

        foreach ($this->batchService->getAvailableActions($dataSource, $this->entityClass, $this->entityShortClass) as $action) {
            if ($action->name === $this->actionName) {
                return $action;
            }
        }

        return null;
    }

    #[LiveAction]
    public function execute(): void
    {
        if (empty($this->selectedIds)) {
            return;
        }

        $affectedIds = $this->batchService->executeBatchAction(
            $this->actionName,
            $this->selectedIds,
            $this->registry->resolve($this->dataSourceId, $this->entityShortClass, $this->entityClass),
            $this->entityClass,
            $this->entityShortClass,
        );

        $this->completeAction($this->actionName, $affectedIds);
    }
}
