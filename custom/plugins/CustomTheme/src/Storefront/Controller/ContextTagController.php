<?php


declare(strict_types=1);

namespace CustomTheme\Storefront\Controller;

use Shopware\Core\PlatformRequest;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Shopware\Storefront\Controller\StorefrontController;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Framework\Routing\StorefrontRouteScope;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;

#[Route(defaults: [PlatformRequest::ATTRIBUTE_ROUTE_SCOPE => [StorefrontRouteScope::ID]])]
class ContextTagController extends StorefrontController
{
    private const SESSION_CURRENT_TAG_ID = 'custom_theme.current_tag_id';

    public function __construct(private readonly EntityRepository $tagRepository) {}

    #[Route(path: '/tag/{tagId}', name: 'custom.theme.context.tag', methods: ['GET'])]
    public function SetCurrentTag(SalesChannelContext $salesChannelContext, Request $request, string $tagId): Response
    {
        $criteria = new Criteria([$tagId]);
        $tag = $this->tagRepository->search($criteria, $salesChannelContext->getContext())->first();

        try {
            $session = $request->getSession();
            if ($tag !== null) {
                $session->set(self::SESSION_CURRENT_TAG_ID, $tagId);
            } else {
                $session->remove(self::SESSION_CURRENT_TAG_ID);
            }
        } catch (SessionNotFoundException) {
            // If sessions are disabled, selection can't persist across redirect.
        }

        return $this->redirectToRoute('frontend.home.page');
    }
}
