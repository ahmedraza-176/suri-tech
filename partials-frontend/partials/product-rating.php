<?php

function renderProductCardRating($averageRating, $reviewCount)
{
    $averageRating = max(0, min(5, (float) $averageRating));
    $reviewCount = max(0, (int) $reviewCount);
?>
    <div class="product-card-rating">
        <span class="product-card-stars" aria-hidden="true">
            <?php for ($star = 1; $star <= 5; $star++): ?>
                <?php $starFill = max(0, min(100, ($averageRating - ($star - 1)) * 100)); ?>
                <span style="--star-fill: <?php echo $starFill; ?>%;">&#9733;</span>
            <?php endfor; ?>
        </span>
        <?php if ($reviewCount > 0): ?>
            <span class="product-card-rating-label">
                <?php echo number_format($averageRating, 1); ?> (<?php echo $reviewCount; ?>)
            </span>
            <span class="sr-only">
                Rated <?php echo number_format($averageRating, 1); ?> out of 5 from <?php echo $reviewCount; ?> approved reviews
            </span>
        <?php else: ?>
            <span class="product-card-rating-label">No reviews sex</span>
        <?php endif; ?>
    </div>
<?php
}

?>