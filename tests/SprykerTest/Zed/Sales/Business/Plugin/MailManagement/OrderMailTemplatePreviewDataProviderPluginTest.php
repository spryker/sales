<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Sales\Business\Plugin\MailManagement;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\MailTemplatePreviewEntityConditionsTransfer;
use Generated\Shared\Transfer\MailTemplatePreviewEntityCriteriaTransfer;
use Orm\Zed\Sales\Persistence\Map\SpySalesOrderTableMap;
use Propel\Runtime\Propel;
use Spryker\Zed\Sales\Communication\Plugin\MailManagement\OrderMailTemplatePreviewDataProviderPlugin;
use SprykerTest\Zed\Sales\SalesBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Sales
 * @group Business
 * @group Plugin
 * @group MailManagement
 * @group OrderMailTemplatePreviewDataProviderPluginTest
 * Add your own group annotations below this line
 */
class OrderMailTemplatePreviewDataProviderPluginTest extends Unit
{
    protected const string ENTITY_NAME_ORDER = 'Order';

    protected const int OPTION_LIMIT = 1;

    protected const int OPTION_LIMIT_SEVERAL = 3;

    protected const string DEFAULT_OMS_PROCESS_NAME = 'Test01';

    protected SalesBusinessTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->configureTestStateMachine([static::DEFAULT_OMS_PROCESS_NAME]);
    }

    public function testGetEntityNameReturnsTheOrderEntity(): void
    {
        // Arrange
        $orderMailTemplatePreviewDataProviderPlugin = new OrderMailTemplatePreviewDataProviderPlugin();

        // Act
        $entityName = $orderMailTemplatePreviewDataProviderPlugin->getEntityName();

        // Assert
        $this->assertSame(static::ENTITY_NAME_ORDER, $entityName);
    }

    public function testGetMailTemplatePreviewEntityCollectionOffersTheMostRecentOrderWithinTheLimit(): void
    {
        // Arrange
        $saveOrderTransfer = $this->tester->haveOrder([], static::DEFAULT_OMS_PROCESS_NAME);
        $orderMailTemplatePreviewDataProviderPlugin = new OrderMailTemplatePreviewDataProviderPlugin();

        // Act
        $mailTemplatePreviewEntityCollectionTransfer = $orderMailTemplatePreviewDataProviderPlugin
            ->getMailTemplatePreviewEntityCollection($this->createCriteria(static::OPTION_LIMIT));

        // Assert
        $mailTemplatePreviewEntityTransfers = $mailTemplatePreviewEntityCollectionTransfer
            ->getMailTemplatePreviewEntities()
            ->getArrayCopy();

        $this->assertCount(static::OPTION_LIMIT, $mailTemplatePreviewEntityTransfers);
        $this->assertSame(
            (string)$saveOrderTransfer->getIdSalesOrder(),
            $mailTemplatePreviewEntityTransfers[0]->getIdentifier(),
        );
        $this->assertStringContainsString(
            (string)$saveOrderTransfer->getOrderReference(),
            (string)$mailTemplatePreviewEntityTransfers[0]->getLabel(),
            'The label must identify the order to a human picking it.',
        );
    }

    public function testGetMailTemplatePreviewEntityCollectionRunsTheSameQueriesForOneAndForSeveralOrders(): void
    {
        // Arrange
        $this->tester->haveOrder([], static::DEFAULT_OMS_PROCESS_NAME);
        $this->tester->haveOrder([], static::DEFAULT_OMS_PROCESS_NAME);
        $this->tester->haveOrder([], static::DEFAULT_OMS_PROCESS_NAME);

        // Act
        $queryCountForOneOrder = $this->countListingQueries(static::OPTION_LIMIT);
        $queryCountForSeveralOrders = $this->countListingQueries(static::OPTION_LIMIT_SEVERAL);

        // Assert
        $this->assertSame($queryCountForOneOrder, $queryCountForSeveralOrders);
    }

    public function testGetMailTemplatePreviewEntityCollectionReadsTheChosenOrderByIdentifier(): void
    {
        // Arrange
        $saveOrderTransfer = $this->tester->haveOrder([], static::DEFAULT_OMS_PROCESS_NAME);
        $identifier = (string)$saveOrderTransfer->getIdSalesOrder();

        // Act
        $mailTemplatePreviewEntityCollectionTransfer = (new OrderMailTemplatePreviewDataProviderPlugin())
            ->getMailTemplatePreviewEntityCollection($this->createCriteria(static::OPTION_LIMIT, [$identifier]));

        // Assert
        $mailTemplatePreviewEntityTransfers = $mailTemplatePreviewEntityCollectionTransfer->getMailTemplatePreviewEntities();
        $this->assertCount(1, $mailTemplatePreviewEntityTransfers);
        $this->assertSame($identifier, $mailTemplatePreviewEntityTransfers->offsetGet(0)->getIdentifier());
        $this->assertSame(
            $saveOrderTransfer->getOrderReference(),
            $mailTemplatePreviewEntityTransfers->offsetGet(0)->getData()['orderReference'] ?? null,
        );
    }

    public function testGetMailTemplatePreviewEntityCollectionReturnsNoRecordForAnUnknownIdentifier(): void
    {
        // Act
        $mailTemplatePreviewEntityCollectionTransfer = (new OrderMailTemplatePreviewDataProviderPlugin())
            ->getMailTemplatePreviewEntityCollection($this->createCriteria(static::OPTION_LIMIT, ['not-a-number']));

        // Assert
        $this->assertCount(0, $mailTemplatePreviewEntityCollectionTransfer->getMailTemplatePreviewEntities());
    }

    protected function countListingQueries(int $limit): int
    {
        /** @var \Propel\Runtime\Connection\ConnectionWrapper $connection */
        $connection = Propel::getWriteConnection(SpySalesOrderTableMap::DATABASE_NAME);
        $connection->useDebug(true);
        $queryCountBefore = $connection->getQueryCount();

        $mailTemplatePreviewEntityCollectionTransfer = (new OrderMailTemplatePreviewDataProviderPlugin())
            ->getMailTemplatePreviewEntityCollection($this->createCriteria($limit));

        $queryCount = $connection->getQueryCount() - $queryCountBefore;
        $connection->useDebug(false);
        $this->assertCount($limit, $mailTemplatePreviewEntityCollectionTransfer->getMailTemplatePreviewEntities());

        return $queryCount;
    }

    /**
     * @param array<string> $identifiers
     */
    protected function createCriteria(int $limit, array $identifiers = []): MailTemplatePreviewEntityCriteriaTransfer
    {
        return (new MailTemplatePreviewEntityCriteriaTransfer())->setMailTemplatePreviewEntityConditions(
            (new MailTemplatePreviewEntityConditionsTransfer())
                ->setLimit($limit)
                ->setIdentifiers($identifiers),
        );
    }
}
