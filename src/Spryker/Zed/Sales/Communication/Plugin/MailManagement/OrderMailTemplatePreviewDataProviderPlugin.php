<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Sales\Communication\Plugin\MailManagement;

use Generated\Shared\Transfer\MailTemplatePreviewEntityCollectionTransfer;
use Generated\Shared\Transfer\MailTemplatePreviewEntityCriteriaTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\MailManagementExtension\Dependency\Plugin\MailTemplatePreviewDataProviderPluginInterface;

/**
 * @method \Spryker\Zed\Sales\Business\SalesFacadeInterface getFacade()
 * @method \Spryker\Zed\Sales\Communication\SalesCommunicationFactory getFactory()
 * @method \Spryker\Zed\Sales\SalesConfig getConfig()
 * @method \Spryker\Zed\Sales\Persistence\SalesQueryContainerInterface getQueryContainer()
 * @method \Spryker\Zed\Sales\Business\SalesBusinessFactory getBusinessFactory()
 */
class OrderMailTemplatePreviewDataProviderPlugin extends AbstractPlugin implements MailTemplatePreviewDataProviderPluginInterface
{
    protected const string ENTITY_NAME = 'Order';

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getEntityName(): string
    {
        return static::ENTITY_NAME;
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getMailTemplatePreviewEntityCollection(
        MailTemplatePreviewEntityCriteriaTransfer $mailTemplatePreviewEntityCriteriaTransfer
    ): MailTemplatePreviewEntityCollectionTransfer {
        return $this->getBusinessFactory()
            ->createOrderMailTemplatePreviewReader()
            ->getMailTemplatePreviewEntityCollection($mailTemplatePreviewEntityCriteriaTransfer);
    }
}
