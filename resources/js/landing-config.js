
export const landingMotion = {
    breakpoints: {
        desktop: '(min-width: 64rem)',
        mobile: '(max-width: 63.999rem)',
        reducedMotion: '(prefers-reduced-motion: reduce)',
    },

    loader: {
        enabled: true,
        duration: 1.8,
        exitDuration: 0.65,
        exitEase: 'power3.inOut',
        maxWait: 3500,
    },

    entrance: {
        delay: 0.1,
        duration: 1.8,
        ease: 'power3.out',

        copy: {
            start: 1.1,
            duration: 0.8,
            stagger: 0.12,
            initialY: 24,
            ease: 'power2.out',
        },

        header: {
            duration: 0.65,
            initialY: -16,
            ease: 'power2.out',
        },
    },

    desktop: {
        initialScale: 2.05,
        initialX: 0,
        initialY: -12,
        backgroundInitialY: -1.5,
        scrollDistanceMultiplier: 1.5,
        scrollDistance: (viewportHeight) =>
            `+=${Math.round(viewportHeight * landingMotion.desktop.scrollDistanceMultiplier)}px`,
    },

    mobile: {
        initialScale: 1.4,
        initialX: 0,
        initialY: -4,
        backgroundInitialY: -1,
        scrollDistanceMultiplier: 1.1,
        scrollDistance: (viewportHeight) =>
            `+=${Math.round(viewportHeight * landingMotion.mobile.scrollDistanceMultiplier)}px`,
    },

    chair: {
        transformOrigin: '50% 20%',
    },

    background: {
        initialScale: 1.025,
        initialY: -2,
    },

    shade: {
        initialOpacity: 0.12,
    },

    scrollTrigger: {
        id: 'barvel-hero',
        start: 'top top',
        scrub: 1,
    },

    phases: {
        zoomEnd: 0.72,
        introFadeStart: 0.5,
        introFadeEnd: 0.72,
        copyFadeStart: 0.76,
        copyFadeEnd: 1,
    },

    showcase: {
        start: 'top 85%',
        end: 'top 20%',
        scrub: 0.8,
        initialScale: 0.94,
        initialY: 70,
        initialRotationX: 8,
    },

    featuresStart: 'top 78%',

    reveal: {
        startY: 35,
        stagger: 0.12,
        duration: 0.7,
        ease: 'power2.out',
    },
};
