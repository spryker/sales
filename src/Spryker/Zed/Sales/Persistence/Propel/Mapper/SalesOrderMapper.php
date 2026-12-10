<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Sales\Persistence\Propel\Mapper;

use Generated\Shared\Transfer\ItemStateTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\OrderListTransfer;
use Generated\Shared\Transfer\OrderTransfer;
use Generated\Shared\Transfer\SpySalesOrderAddressEntityTransfer;
use Generated\Shared\Transfer\SpySalesOrderEntityTransfer;
use Generated\Shared\Transfer\TotalsTransfer;
use Orm\Zed\Sales\Persistence\Map\SpySalesOrderTableMap;
use Orm\Zed\Sales\Persistence\SpySalesOrder;
use Orm\Zed\Sales\Persistence\SpySalesOrderAddress;
use Orm\Zed\Sales\Persistence\SpySalesOrderItem;
use Propel\Runtime\Collection\Collection;

class SalesOrderMapper
{
    /**
     * @param array<string, mixed> $salesOrderRow
     */
    public function mapSalesOrderSummaryRowToOrderTransfer(array $salesOrderRow, OrderTransfer $orderTransfer): OrderTransfer
    {
        return $orderTransfer
            ->setIdSalesOrder((int)$salesOrderRow[SpySalesOrderTableMap::COL_ID_SALES_ORDER])
            ->setOrderReference($salesOrderRow[SpySalesOrderTableMap::COL_ORDER_REFERENCE])
            ->setCreatedAt($salesOrderRow[SpySalesOrderTableMap::COL_CREATED_AT]);
    }

    /**
     * @param array<\Orm\Zed\Sales\Persistence\SpySalesOrder> $orderEntities
     * @param \Generated\Shared\Transfer\OrderListTransfer $orderListTransfer
     *
     * @return \Generated\Shared\Transfer\OrderListTransfer
     */
    public function mapSalesOrderEntitiesToOrderListTransfer(array $orderEntities, OrderListTransfer $orderListTransfer): OrderListTransfer
    {
        foreach ($orderEntities as $orderEntity) {
            $orderListTransfer->addOrder(
                (new OrderTransfer())->fromArray((array)$orderEntity->toArray(), true),
            );
        }

        return $orderListTransfer;
    }

    /**
     * @param \Propel\Runtime\Collection\Collection<\Orm\Zed\Sales\Persistence\SpySalesOrder> $salesOrderEntityCollection
     *
     * @return array<\Generated\Shared\Transfer\OrderTransfer>
     */
    public function mapSalesOrderEntityCollectionToOrderTransfers(Collection $salesOrderEntityCollection): array
    {
        $orderTransfers = [];

        foreach ($salesOrderEntityCollection as $salesOrderEntity) {
            $orderTransfers[] = (new OrderTransfer())->fromArray((array)$salesOrderEntity->toArray(), true);
        }

        return $orderTransfers;
    }

    /**
     * @param \Propel\Runtime\Collection\Collection<\Orm\Zed\Sales\Persistence\SpySalesOrderTotals> $salesOrderTotalsEntityCollection
     *
     * @return array<\Generated\Shared\Transfer\TotalsTransfer>
     */
    public function mapSalesOrderTotalsEntityCollectionToMappedOrderTotalsByIdSalesOrder(
        Collection $salesOrderTotalsEntityCollection
    ): array {
        $mappedTotalsTransfers = [];

        /** @var \Orm\Zed\Sales\Persistence\SpySalesOrderTotals $salesOrderTotalsEntity */
        foreach ($salesOrderTotalsEntityCollection as $salesOrderTotalsEntity) {
            $totalsTransfer = (new TotalsTransfer())->fromArray((array)$salesOrderTotalsEntity->toArray(), true);
            $mappedTotalsTransfers[$salesOrderTotalsEntity->getFkSalesOrder()] = $totalsTransfer;
        }

        return $mappedTotalsTransfers;
    }

    public function mapSalesOrderAddressEntityTransferToSalesOrderAddressEntity(
        SpySalesOrderAddressEntityTransfer $salesOrderAddressEntityTransfer,
        SpySalesOrderAddress $salesOrderAddressEntity
    ): SpySalesOrderAddress {
        $salesOrderAddressEntity->fromArray($salesOrderAddressEntityTransfer->toArray());

        return $salesOrderAddressEntity;
    }

    public function mapSalesOrderAddressEntityToSalesOrderAddressEntityTransfer(
        SpySalesOrderAddressEntityTransfer $salesOrderAddressEntityTransfer,
        SpySalesOrderAddress $salesOrderAddressEntity
    ): SpySalesOrderAddressEntityTransfer {
        return $salesOrderAddressEntityTransfer->fromArray((array)$salesOrderAddressEntity->toArray(), true);
    }

    public function mapSalesOrderEntityTransferToSalesOrderEntity(
        SpySalesOrderEntityTransfer $salesOrderEntityTransfer,
        SpySalesOrder $salesOrderEntity
    ): SpySalesOrder {
        $salesOrderEntity->fromArray($salesOrderEntityTransfer->toArray());

        return $salesOrderEntity;
    }

    public function mapSalesOrderEntityToSalesOrderEntityTransfer(
        SpySalesOrderEntityTransfer $salesOrderEntityTransfer,
        SpySalesOrder $salesOrderEntity
    ): SpySalesOrderEntityTransfer {
        return $salesOrderEntityTransfer->fromArray((array)$salesOrderEntity->toArray(), true);
    }

    public function mapSalesOrderEntityToSalesOrderTransfer(
        SpySalesOrder $salesOrderEntity,
        OrderTransfer $orderTransfer
    ): OrderTransfer {
        $orderTransfer->fromArray((array)$salesOrderEntity->toArray(), true);

        foreach ($salesOrderEntity->getItems() as $salesOrderItemEntity) {
            $iteTransfer = $this->mapSalesOrderItemEntityToItemTransfer($salesOrderItemEntity, new ItemTransfer());
            $orderTransfer->addItem($iteTransfer);
        }

        return $orderTransfer;
    }

    protected function mapSalesOrderItemEntityToItemTransfer(
        SpySalesOrderItem $salesOrderItemEntity,
        ItemTransfer $itemTransfer
    ): ItemTransfer {
        $itemTransfer->fromArray($salesOrderItemEntity->toArray(), true);
        $itemTransfer = $this->mapSalesOrderItemEntityToItemPrices($salesOrderItemEntity, $itemTransfer);

        return $this->mapSalesOrderItemEntityToItemState($salesOrderItemEntity, $itemTransfer);
    }

    protected function mapSalesOrderItemEntityToItemPrices(
        SpySalesOrderItem $salesOrderItemEntity,
        ItemTransfer $itemTransfer
    ): ItemTransfer {
        return $itemTransfer
            ->setSumGrossPrice($salesOrderItemEntity->getGrossPrice())
            ->setSumNetPrice($salesOrderItemEntity->getNetPrice())
            ->setSumPrice($salesOrderItemEntity->getPrice())
            ->setSumSubtotalAggregation($salesOrderItemEntity->getSubtotalAggregation())
            ->setSumDiscountAmountAggregation($salesOrderItemEntity->getDiscountAmountAggregation())
            ->setSumDiscountAmountFullAggregation($salesOrderItemEntity->getDiscountAmountFullAggregation())
            ->setSumExpensePriceAggregation($salesOrderItemEntity->getExpensePriceAggregation())
            ->setSumProductOptionPriceAggregation($salesOrderItemEntity->getProductOptionPriceAggregation())
            ->setSumTaxAmount($salesOrderItemEntity->getTaxAmount())
            ->setSumTaxAmountFullAggregation($salesOrderItemEntity->getTaxAmountFullAggregation())
            ->setSumPriceToPayAggregation($salesOrderItemEntity->getPriceToPayAggregation());
    }

    protected function mapSalesOrderItemEntityToItemState(
        SpySalesOrderItem $salesOrderItemEntity,
        ItemTransfer $itemTransfer
    ): ItemTransfer {
        $itemTransfer->setState(
            (new ItemStateTransfer())->fromArray($salesOrderItemEntity->getState()->toArray(), true),
        );

        $omsOrderProcessEntity = $salesOrderItemEntity->getProcess();

        if ($omsOrderProcessEntity === null) {
            return $itemTransfer;
        }

        return $itemTransfer->setProcess($omsOrderProcessEntity->getName());
    }
}
