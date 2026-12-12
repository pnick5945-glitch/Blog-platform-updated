<?php
/*
 * Christmas & New Year decorations:
 *  - banner + falling snow (every page)
 *  - flying Santa sleigh, twinkling lights and a waving Santa (home page hero)
 * Shows automatically from 1 December to 7 January.
 *
 * $festiveMode:  "auto" = only in season,  "on" = always,  "off" = never
 */
$festiveMode = "auto";

$month = (int)date("n");
$day   = (int)date("j");
$inSeason = ($month === 12) || ($month === 1 && $day <= 7);

if ($festiveMode === "off" || ($festiveMode === "auto" && !$inSeason)) {
    return;
}

$newYear = ($month === 12) ? (int)date("Y") + 1 : (int)date("Y");

$festiveMessage = ($month === 12 && $day <= 26)
    ? "🎄 Merry Christmas & Happy New Year $newYear! ✨"
    : "🎆 Happy New Year $newYear! Wishing you a year full of great stories ✨";
?>

<div class="festive-banner" id="festive-banner" hidden>
    <span class="festive-text"><?= e($festiveMessage) ?></span>
    <button type="button" class="festive-btn" id="snow-toggle" title="Turn snow on / off">❄️ Snow: On</button>
    <button type="button" class="festive-close" id="festive-close" aria-label="Close banner" title="Close">✕</button>
</div>

<div class="snow" id="snow" aria-hidden="true"></div>

<style>
    /* ===== FESTIVE BANNER ===== */
    .festive-banner {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 14px;
        padding: 10px 52px;
        background: linear-gradient(90deg, #b91c1c, #166534, #b91c1c);
        background-size: 200% 100%;
        animation: festive-shift 10s linear infinite;
        color: #fff;
        font-size: 14px;
        font-weight: 600;
        text-align: center;
    }
    .festive-banner[hidden] {
        display: none;
    }
    @keyframes festive-shift {
        to { background-position: 200% 0; }
    }

    /* style.css gives every button a dark look, so reset these two */
    .festive-banner button.festive-btn,
    .festive-banner button.festive-btn:hover {
        width: auto;
        margin: 0;
        padding: 4px 12px;
        border: 1px solid rgba(255, 255, 255, .45);
        border-radius: 999px;
        background: rgba(255, 255, 255, .15);
        color: #fff;
        font: inherit;
        font-size: 12px;
        box-shadow: none;
        transform: none;
        cursor: pointer;
    }
    .festive-banner button.festive-btn:hover {
        background: rgba(255, 255, 255, .28);
    }
    .festive-banner button.festive-close,
    .festive-banner button.festive-close:hover {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        width: auto;
        margin: 0;
        padding: 4px 8px;
        border: 0;
        background: none;
        color: #fff;
        font-size: 16px;
        line-height: 1;
        box-shadow: none;
        cursor: pointer;
        opacity: .85;
    }
    .festive-banner button.festive-close:hover {
        opacity: 1;
    }

    /* Little tree next to the logo */
    .logo::after {
        content: " 🎄";
        font-size: .75em;
    }

    /* ===== FALLING SNOW ===== */
    .snow {
        position: fixed;
        inset: 0;
        overflow: hidden;
        pointer-events: none;   /* never blocks clicks */
        z-index: 9999;
    }
    .snowflake {
        position: absolute;
        top: -5vh;
        color: #9cc3ff;
        text-shadow: 0 0 4px rgba(120, 160, 255, .6);
        user-select: none;
        animation-name: snow-fall;
        animation-timing-function: linear;
        animation-iteration-count: infinite;
    }
    [data-theme="dark"] .snowflake {
        color: #fff;
        text-shadow: 0 0 6px rgba(255, 255, 255, .7);
    }
    @keyframes snow-fall {
        0%   { transform: translate(0, -5vh) rotate(0deg); }
        50%  { transform: translate(var(--sway), 50vh) rotate(180deg); }
        100% { transform: translate(0, 105vh) rotate(360deg); }
    }

    /* ===== HERO: needed so the sleigh and lights stay inside it ===== */
    .hero.festive-hero {
        position: relative;
        overflow: hidden;
    }

    /* ===== TWINKLING LIGHTS ===== */
    .hero-lights {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 34px;
        display: flex;
        justify-content: space-between;
        padding: 0 40px;
        pointer-events: none;
        z-index: 2;
    }
    /* the wire */
    .hero-lights::before {
        content: "";
        position: absolute;
        top: 6px;
        left: 0;
        right: 0;
        height: 2px;
        background: rgba(255, 255, 255, .25);
    }
    .bulb {
        position: relative;
        top: 6px;
        width: 9px;
        height: 14px;
        border-radius: 50% 50% 50% 50% / 40% 40% 60% 60%;
        background: var(--bulb);
        box-shadow: 0 2px 12px 2px var(--bulb);
        animation: twinkle 1.6s ease-in-out infinite;
    }
    .bulb:nth-child(even) {
        top: 9px;
        transform: rotate(-12deg);
    }
    .bulb:nth-child(odd) {
        transform: rotate(10deg);
    }
    /* little cap on each bulb */
    .bulb::before {
        content: "";
        position: absolute;
        top: -4px;
        left: 2px;
        width: 5px;
        height: 5px;
        border-radius: 1px;
        background: #555;
    }
    @keyframes twinkle {
        0%, 100% { opacity: 1; filter: brightness(1.1); }
        50%      { opacity: .35; filter: brightness(.7); box-shadow: none; }
    }

    /* ===== FLYING SANTA SLEIGH ===== */
    .santa-sleigh {
        position: absolute;
        top: 20%;
        left: 105%;
        display: flex;
        align-items: flex-end;
        gap: 2px;
        font-size: 30px;
        white-space: nowrap;
        pointer-events: none;
        z-index: 1;
        animation: sleigh-fly 15s linear infinite;
        animation-delay: 2s;
    }
    .sleigh-inner {
        display: flex;
        align-items: flex-end;
        gap: 2px;
        animation: sleigh-bob 1.2s ease-in-out infinite alternate;
    }
    .reindeer span {
        display: inline-block;
        animation: reindeer-gallop .5s ease-in-out infinite alternate;
    }
    .reindeer span:nth-child(2) { animation-delay: .15s; }
    .reindeer span:nth-child(3) { animation-delay: .3s; }
    .sleigh {
        position: relative;
        font-size: 36px;
        margin-left: 6px;
    }
    .sleigh .santa {
        position: absolute;
        left: 6px;
        bottom: 18px;
        font-size: 26px;
    }
    .sleigh-trail {
        font-size: 16px;
        letter-spacing: 4px;
        opacity: .9;
        animation: trail-sparkle .6s ease-in-out infinite alternate;
    }
    @keyframes sleigh-fly {
        0%   { left: 105%; top: 30%; }
        55%  { left: -45%; top: 6%; }
        100% { left: -45%; top: 6%; }   /* wait off-screen, then fly again */
    }
    @keyframes sleigh-bob {
        from { transform: translateY(0); }
        to   { transform: translateY(-10px); }
    }
    @keyframes reindeer-gallop {
        from { transform: translateY(0) rotate(0deg); }
        to   { transform: translateY(-5px) rotate(-6deg); }
    }
    @keyframes trail-sparkle {
        from { opacity: .3; }
        to   { opacity: 1; }
    }

    /* ===== WAVING SANTA CARD ===== */
    .santa-wave {
        display: inline-block;
        transform-origin: 70% 80%;
        animation: santa-wave 2.4s ease-in-out infinite;
    }
    @keyframes santa-wave {
        0%, 60%, 100% { transform: rotate(0deg); }
        10%, 30%      { transform: rotate(14deg); }
        20%, 40%      { transform: rotate(-8deg); }
    }

    @media (max-width: 600px) {
        .festive-banner { font-size: 13px; padding: 10px 40px; }
        .santa-sleigh   { font-size: 22px; }
        .sleigh         { font-size: 26px; }
        .sleigh .santa  { font-size: 19px; bottom: 13px; }
        .hero-lights    { padding: 0 20px; }
    }

    /* People who turned off animations on their computer: keep it still */
    @media (prefers-reduced-motion: reduce) {
        .santa-sleigh { display: none; }
        .bulb, .santa-wave, .festive-banner { animation: none; }
    }
</style>

<script>
    (function () {
        var banner   = document.getElementById("festive-banner");
        var snow     = document.getElementById("snow");
        var toggle   = document.getElementById("snow-toggle");
        var closeKey = "festive-closed-<?= $newYear ?>";

        // ----- Banner: show unless it was closed this season -----
        if (localStorage.getItem(closeKey) !== "1") {
            banner.hidden = false;
        }

        document.getElementById("festive-close").addEventListener("click", function () {
            banner.hidden = true;
            localStorage.setItem(closeKey, "1");
        });

        // ----- Snow -----
        function makeSnow() {
            snow.innerHTML = "";
            var shapes = ["❄", "❅", "❆", "•"];
            var count = window.innerWidth < 600 ? 18 : 35;

            for (var i = 0; i < count; i++) {
                var flake = document.createElement("span");
                flake.className = "snowflake";
                flake.textContent = shapes[i % shapes.length];
                flake.style.left = (Math.random() * 100) + "vw";
                flake.style.fontSize = (8 + Math.random() * 14) + "px";
                flake.style.opacity = (0.4 + Math.random() * 0.6).toFixed(2);
                flake.style.animationDuration = (8 + Math.random() * 10) + "s";
                flake.style.animationDelay = (-Math.random() * 18) + "s";
                flake.style.setProperty("--sway", (Math.random() * 80 - 40) + "px");
                snow.appendChild(flake);
            }
        }

        function setSnow(on) {
            if (on) {
                makeSnow();
            } else {
                snow.innerHTML = "";
            }
            toggle.textContent = on ? "❄️ Snow: On" : "❄️ Snow: Off";
            localStorage.setItem("snow", on ? "on" : "off");
        }

        var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        var saved = localStorage.getItem("snow");
        setSnow(saved ? saved === "on" : !reduceMotion);

        toggle.addEventListener("click", function () {
            setSnow(localStorage.getItem("snow") !== "on");
        });

        // ----- Home page hero decorations (only if the page has a hero) -----
        document.addEventListener("DOMContentLoaded", function () {
            var hero = document.querySelector(".hero");
            if (!hero) return;

            hero.classList.add("festive-hero");

            // 1) Twinkling lights along the top
            var lights = document.createElement("div");
            lights.className = "hero-lights";
            lights.setAttribute("aria-hidden", "true");
            var colours = ["#ef4444", "#facc15", "#22c55e", "#3b82f6"];
            var bulbCount = window.innerWidth < 600 ? 10 : 22;

            for (var i = 0; i < bulbCount; i++) {
                var bulb = document.createElement("span");
                bulb.className = "bulb";
                bulb.style.setProperty("--bulb", colours[i % colours.length]);
                bulb.style.animationDelay = ((i % 4) * 0.4) + "s";
                lights.appendChild(bulb);
            }
            hero.appendChild(lights);

            // 2) Santa's sleigh flying across
            var sleigh = document.createElement("div");
            sleigh.className = "santa-sleigh";
            sleigh.setAttribute("aria-hidden", "true");
            sleigh.innerHTML =
                '<div class="sleigh-inner">' +
                    '<span class="reindeer"><span>🦌</span><span>🦌</span><span>🦌</span></span>' +
                    '<span class="sleigh">🛷<span class="santa">🎅</span></span>' +
                    '<span class="sleigh-trail">✨✨✨</span>' +
                '</div>';
            hero.appendChild(sleigh);

            // 3) The ✍️ card becomes a waving Santa
            var card = hero.querySelector(".hero-card-2");
            if (card) {
                card.innerHTML = '<span class="santa-wave">🎅</span>';
            }
        });
    })();
</script>