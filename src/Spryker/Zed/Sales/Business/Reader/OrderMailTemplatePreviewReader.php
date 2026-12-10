<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Sales\Business\Reader;

use Generated\Shared\Transfer\MailTemplatePreviewEntityCollectionTransfer;
use Generated\Shared\Transfer\MailTemplatePreviewEntityConditionsTransfer;
use Generated\Shared\Transfer\MailTemplatePreviewEntityCriteriaTransfer;
use Generated\Shared\Transfer\MailTemplatePreviewEntityTransfer;
use Generated\Shared\Transfer\OrderCollectionTransfer;
use Generated\Shared\Transfer\OrderConditionsTransfer;
use Generated\Shared\Transfer\OrderCriteriaTransfer;
use Generated\Shared\Transfer\OrderTransfer;
use Generated\Shared\Transfer\PaginationTransfer;
use Generated\Shared\Transfer\SortTransfer;
use Orm\Zed\Sales\Persistence\Map\SpySalesOrderTableMap;
use Spryker\Zed\Sales\Business\Order\OrderReaderInterface;
use Spryker\Zed\Sales\Persistence\SalesRepositoryInterface;

class OrderMailTemplatePreviewReader
{
    protected const int PAGINATION_OFFSET = 0;

    protected const string LABEL_PATTERN = '%s - %s';

    public function __construct(
        protected SalesRepositoryInterface $salesRepository,
        protected OrderReaderInterface $orderReader
    ) {
    }

    public function getMailTemplatePreviewEntityCollection(
        MailTemplatePreviewEntityCriteriaTransfer $mailTemplatePreviewEntityCriteriaTransfer
    ): MailTemplatePreviewEntityCollectionTransfer {
        $mailTemplatePreviewEntityConditionsTransfer = $mailTemplatePreviewEntityCriteriaTransfer->getMailTemplatePreviewEntityConditions()
            ?? new MailTemplatePreviewEntityConditionsTransfer();
        $identifiers = $mailTemplatePreviewEntityConditionsTransfer->getIdentifiers();

        if ($identifiers !== []) {
            return $this->getMailTemplatePreviewEntityCollectionByIdentifiers(
                $identifiers,
                $mailTemplatePreviewEntityConditionsTransfer->getLimit(),
            );
        }

        $orderCriteriaTransfer = (new OrderCriteriaTransfer())
                ->setPagination(
                    (new PaginationTransfer())
                        ->setOffset(static::PAGINATION_OFFSET)
                        ->setLimit($mailTemplatePreviewEntityConditionsTransfer->getLimit()),
                )
                ->addSort(
                    (new SortTransfer())
                        ->setField(SpySalesOrderTableMap::COL_ID_SALES_ORDER)
                        ->setIsAscending(false),
                );

        $searchTerm = trim((string)$mailTemplatePreviewEntityConditionsTransfer->getSearchTerm());

        if ($searchTerm !== '') {
            $orderCriteriaTransfer->setOrderConditions(
                (new OrderConditionsTransfer())->addOrderReference($searchTerm),
            );
        }

        return $this->mapOrderCollectionToMailTemplatePreviewEntityCollection(
            $this->salesRepository->getOrderSummaryCollection($orderCriteriaTransfer),
        );
    }

    /**
     * @param array<string> $identifiers
     */
    protected function getMailTemplatePreviewEntityCollectionByIdentifiers(
        array $identifiers,
        ?int $limit
    ): MailTemplatePreviewEntityCollectionTransfer {
        $mailTemplatePreviewEntityCollectionTransfer = new MailTemplatePreviewEntityCollectionTransfer();

        foreach (array_slice($identifiers, 0, $limit) as $identifier) {
            $orderTransfer = $this->findOrderTransfer($identifier);

            if ($orderTransfer === null) {
                continue;
            }

            $mailTemplatePreviewEntityCollectionTransfer->addMailTemplatePreviewEntity(
                $this->createMailTemplatePreviewEntityTransfer($orderTransfer)
                    ->setData($orderTransfer->toArray(true, true)),
            );
        }

        return $mailTemplatePreviewEntityCollectionTransfer;
    }

    protected function findOrderTransfer(string $identifier): ?OrderTransfer
    {
        $idSalesOrder = (int)$identifier;

        if ($idSalesOrder <= 0) {
            return null;
        }

        return $this->orderReader->findOrderByIdSalesOrder($idSalesOrder);
    }

    protected function mapOrderCollectionToMailTemplatePreviewEntityCollection(
        OrderCollectionTransfer $orderCollectionTransfer
    ): MailTemplatePreviewEntityCollectionTransfer {
        $mailTemplatePreviewEntityCollectionTransfer = new MailTemplatePreviewEntityCollectionTransfer();

        foreach ($orderCollectionTransfer->getOrders() as $orderTransfer) {
            if ($orderTransfer->getIdSalesOrder() === null) {
                continue;
            }

            $mailTemplatePreviewEntityCollectionTransfer->addMailTemplatePreviewEntity(
                $this->createMailTemplatePreviewEntityTransfer($orderTransfer),
            );
        }

        return $mailTemplatePreviewEntityCollectionTransfer;
    }

    protected function createMailTemplatePreviewEntityTransfer(OrderTransfer $orderTransfer): MailTemplatePreviewEntityTransfer
    {
        return (new MailTemplatePreviewEntityTransfer())
            ->setIdentifier((string)$orderTransfer->getIdSalesOrder())
            ->setLabel(sprintf(
                static::LABEL_PATTERN,
                (string)$orderTransfer->getOrderReference(),
                (string)$orderTransfer->getCreatedAt(),
            ));
    }
}
