<?php
/**
 * Copyright Ayasoftware
 */
declare(strict_types=1);

namespace Ayasoftware\McpApi\Review\Model;

use Ayasoftware\McpApi\Review\Api\Data\ProductReviewsResultInterface;
use Ayasoftware\McpApi\Review\Api\Data\ProductReviewsResultInterfaceFactory;
use Ayasoftware\McpApi\Review\Api\GetProductReviewsInterface;
use Ayasoftware\McpApi\Review\Model\Converter\Review\ToDataModel as ReviewConverter;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\ConfigurableProduct\Model\ResourceModel\Product\Type\Configurable as ConfigurableResource;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Review\Model\ResourceModel\Review\Product\Collection as ReviewCollection;
use Magento\Review\Model\ResourceModel\Review\Product\CollectionFactory as ReviewCollectionFactory;

/**
 * Class GetProductReviews load product reviews by product sku
 *
 * If the requested SKU is a simple product used as a configurable's
 * variation and has no reviews of its own, falls back to the configurable
 * parent's reviews — Magento always attaches a review to the entity that
 * was on display when it was submitted, which for a configurable's
 * variation is always the parent, never the child SKU.
 */
class GetProductReviews implements GetProductReviewsInterface
{
    /**
     * @var ReviewConverter
     */
    private $reviewConverter;

    /**
     * @var ReviewCollectionFactory
     */
    private $reviewCollectionFactory;

    /**
     * @var ProductReviewsResultInterfaceFactory
     */
    private $resultFactory;

    /**
     * @var ProductRepositoryInterface
     */
    private $productRepository;

    /**
     * @var ConfigurableResource
     */
    private $configurableResource;

    /**
     * GetProductReviews constructor.
     *
     * @param ReviewConverter $reviewConverter
     * @param ReviewCollectionFactory $collectionFactory
     * @param ProductReviewsResultInterfaceFactory $resultFactory
     * @param ProductRepositoryInterface $productRepository
     * @param ConfigurableResource $configurableResource
     */
    public function __construct(
        ReviewConverter $reviewConverter,
        ReviewCollectionFactory $collectionFactory,
        ProductReviewsResultInterfaceFactory $resultFactory,
        ProductRepositoryInterface $productRepository,
        ConfigurableResource $configurableResource
    ) {
        $this->reviewConverter = $reviewConverter;
        $this->reviewCollectionFactory = $collectionFactory;
        $this->resultFactory = $resultFactory;
        $this->productRepository = $productRepository;
        $this->configurableResource = $configurableResource;
    }

    /**
     * @inheritdoc
     *
     * @param string $sku
     *
     * @return ProductReviewsResultInterface
     */
    public function execute(string $sku)
    {
        $reviews = $this->getReviewsBySku($sku);

        if (!empty($reviews)) {
            return $this->buildResult($sku, $sku, $reviews, false);
        }

        // No reviews under this exact SKU — check whether it's a configurable
        // child, since Magento never records reviews against variation SKUs.
        $parentSku = $this->getConfigurableParentSku($sku);

        if ($parentSku === null) {
            return $this->buildResult($sku, $sku, $reviews, false);
        }

        $parentReviews = $this->getReviewsBySku($parentSku);
        $message = sprintf(
            'SKU "%s" is a variation of configurable product "%s". Magento attaches reviews to the '
            . 'configurable parent, never to individual variations, so the reviews shown here are '
            . '"%s"\'s reviews, not specific to this variation.',
            $sku,
            $parentSku,
            $parentSku
        );

        return $this->buildResult($sku, $parentSku, $parentReviews, true, $message);
    }

    /**
     * Load reviews for an exact SKU match.
     *
     * @param string $sku
     * @return \Ayasoftware\McpApi\Review\Api\Data\ReviewInterface[]
     */
    private function getReviewsBySku(string $sku): array
    {
        /** @var ReviewCollection $collection */
        $collection = $this->reviewCollectionFactory->create();
        $collection->addStoreData();
        $collection->addFieldToFilter('sku', $sku);
        $collection->addRateVotes();

        $reviews = [];

        /** @var \Magento\Catalog\Model\Product $productReview */
        foreach ($collection as $productReview) {
            $productReview->setCreatedAt($productReview->getReviewCreatedAt());
            $reviews[] = $this->reviewConverter->toDataModel($productReview);
        }

        return $reviews;
    }

    /**
     * Resolve the configurable parent SKU of a simple product, if any.
     *
     * @param string $sku
     * @return string|null
     */
    private function getConfigurableParentSku(string $sku): ?string
    {
        try {
            $product = $this->productRepository->get($sku);
        } catch (NoSuchEntityException $exception) {
            return null;
        }

        $parentIds = $this->configurableResource->getParentIdsByChild($product->getId());

        if (empty($parentIds)) {
            return null;
        }

        try {
            return $this->productRepository->getById((int) $parentIds[0])->getSku();
        } catch (NoSuchEntityException $exception) {
            return null;
        }
    }

    /**
     * @param string $requestedSku
     * @param string $resolvedSku
     * @param \Ayasoftware\McpApi\Review\Api\Data\ReviewInterface[] $items
     * @param bool $resolvedFromChild
     * @param string|null $message
     * @return ProductReviewsResultInterface
     */
    private function buildResult(
        string $requestedSku,
        string $resolvedSku,
        array $items,
        bool $resolvedFromChild,
        ?string $message = null
    ): ProductReviewsResultInterface {
        /** @var ProductReviewsResultInterface $result */
        $result = $this->resultFactory->create();
        $result->setRequestedSku($requestedSku);
        $result->setResolvedSku($resolvedSku);
        $result->setItems($items);
        $result->setResolvedFromConfigurableChild($resolvedFromChild);
        $result->setMessage($message);

        return $result;
    }
}
