<?php

declare(strict_types=1);

namespace CustomTheme\Subscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\RequestStack;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Content\Product\Events\ProductListingResultEvent;
use Shopware\Core\Content\Product\Events\ProductListingCriteriaEvent;
use Shopware\Core\System\SalesChannel\Event\SalesChannelContextCreatedEvent;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

class FrontendSubscriber implements EventSubscriberInterface
{
    private const SESSION_CURRENT_TAG_ID = 'custom_theme.current_tag_id';

    public function __construct(
        private readonly EntityRepository $tagRepository,
        private readonly RequestStack $requestStack,
    ) {}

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

        $tagId = $this->getCurrentTagIdFromSession();
        if ($tagId !== null && $tagId !== '') {
            $salesChannelContext->addExtension('currentTag', new ArrayStruct(['id' => $tagId]));
        }
    }

    public function onProductListingCriteria(ProductListingCriteriaEvent $event): void
    {
        $request = $event->getRequest();
        $criteria = $event->getCriteria();

        $tagId = (string) $request->query->get('tagId', '');
        if ($tagId !== '') {
            $this->setCurrentTagIdInSession($tagId);
            $criteria->addFilter(new EqualsFilter('tags.id', $tagId));
            return;
        }

        $tagId = $this->getCurrentTagIdFromSession();
        if ($tagId === null || $tagId === '') {
            return;
        }

        $criteria->addFilter(new EqualsFilter('tags.id', $tagId));
    }

    public function onProductListingResult(ProductListingResultEvent $event): void {}

    private function getCurrentTagIdFromSession(): ?string
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request === null) {
            return null;
        }

        try {
            $tagId = $request->getSession()->get(self::SESSION_CURRENT_TAG_ID);
        } catch (SessionNotFoundException) {
            return null;
        }

        return is_string($tagId) ? $tagId : null;
    }

    private function setCurrentTagIdInSession(string $tagId): void
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request === null) {
            return;
        }

        try {
            $request->getSession()->set(self::SESSION_CURRENT_TAG_ID, $tagId);
        } catch (SessionNotFoundException) {
            // ignore
        }
    }
}
