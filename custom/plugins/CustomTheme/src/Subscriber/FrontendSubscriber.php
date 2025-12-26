<?php

declare(strict_types=1);

namespace CustomTheme\Subscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Content\Product\Events\ProductListingResultEvent;
use Shopware\Core\Content\Product\Events\ProductListingCriteriaEvent;
use Shopware\Core\System\SalesChannel\Event\SalesChannelContextCreatedEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

class FrontendSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly EntityRepository $tagRepository) {}

    public static function getSubscribedEvents(): array
    {
        return [
            SalesChannelContextCreatedEvent::class => 'onContextCreated',
            ProductListingCriteriaEvent::class => 'onProductListingCriteria',
            ProductListingResultEvent::class => 'onProductListingResult',
        ];
    }

    public function onContextCreated(SalesChannelContextCreatedEvent $event): void
    {
        $criteria = new Criteria();
        $tags = $this->tagRepository->search($criteria, $event->getSalesChannelContext()->getContext());

        $salesChannelContext = $event->getSalesChannelContext();

        $salesChannelContext->addExtension('tags', $tags);
    }

    public function onProductListingCriteria(ProductListingCriteriaEvent $event): void
    {

        $request = $event->getRequest();
        $tagFileters = $request->query->get('tag', '');
        $criteria = $event->getCriteria();

        $criteria->addFilter(new EqualsFilter('tags.name', $tagFileters));
    }

    public function onProductListingResult(ProductListingResultEvent $event): void {}
}
