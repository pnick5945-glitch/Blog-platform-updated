<?php
/*
 * Simple scroll animations: things fade in and slide up when they scroll into view.
 * Each element animates once. Set $scrollAnimations to false to turn it off.
 */
$scrollAnimations = true;

if (!$scrollAnimations) {
    return;
}
?>

<style>
    /* Things that will animate in (only hidden while JavaScript is working) */
    .js-reveal :is(
        .section-head, .category-filter, .cat-tile, .trend-card,
        .featured-post, .post-card, .pagination, .cta, .empty-state,
        .single-post, .comments-section, .more-card,
        .page-head, .post-form
    ):not(.rv-in) {
        opacity: 0;
    }

    /* The animation itself: fade in + slide up */
    .rv-in {
        animation: rv-up .7s cubic-bezier(.2, .7, .3, 1) backwards;
    }

    @keyframes rv-up {
        from {
            opacity: 0;
            transform: translateY(28px);
        }
        to {
            opacity: 1;
            transform: none;
        }
    }
</style>

<script>
    (function () {
        // Skip it if the browser is too old, or the person turned off animations
        var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        if (!("IntersectionObserver" in window) || reduceMotion) {
            return;
        }

        // Hide the elements right away (before they are drawn), so there's no flicker
        document.documentElement.classList.add("js-reveal");

        document.addEventListener("DOMContentLoaded", function () {
            var selector =
                ".section-head, .category-filter, .cat-tile, .trend-card, " +
                ".featured-post, .post-card, .pagination, .cta, .empty-state, " +
                ".single-post, .comments-section, .more-card, " +
                ".page-head, .post-form";

            var items = document.querySelectorAll(selector);

            // Cards in a grid come in one after another (left to right)
            var cardTypes = ["cat-tile", "trend-card", "post-card", "more-card"];
            items.forEach(function (el) {
                var isCard = cardTypes.some(function (c) { return el.classList.contains(c); });
                if (isCard) {
                    var position = Array.prototype.indexOf.call(el.parentNode.children, el);
                    el.style.animationDelay = ((position % 4) * 90) + "ms";
                }
            });

            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("rv-in");
                        observer.unobserve(entry.target);   // animate only once
                    }
                });
            }, {
                threshold: 0.12,
                rootMargin: "0px 0px -40px 0px"
            });

            items.forEach(function (el) {
                observer.observe(el);
            });
        });

        // Safety net: if anything goes wrong, show everything after 3 seconds
        setTimeout(function () {
            document.querySelectorAll(".js-reveal :not(.rv-in)").length &&
            document.documentElement.classList.remove("js-reveal");
        }, 3000);
    })();
</script>