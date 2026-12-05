
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { landingMotion } from './landing-config.js';

gsap.registerPlugin(ScrollTrigger);


/* =========================================
   ELEMENTOS DE LA LANDING
========================================= */

const landing = typeof document === 'undefined'
    ? null
    : document.querySelector('[data-bh-landing]');


/* =========================================
   ANIMACIÓN DE ENTRADA DEL HERO
========================================= */

export function createHeroEntranceTimeline(
    engine,
    elements,
    settings
) {
    const {
        chair,
        background,
        shade,
        header,
        reveals,
        scrollIndicator,
    } = elements;

    const config = landingMotion.entrance;

    const timeline = engine.timeline({
        paused: true,
    });

    engine.set(chair, {
        scale: settings.initialScale,
        xPercent: settings.initialX,
        yPercent: settings.initialY,
        transformOrigin: landingMotion.chair.transformOrigin,
        force3D: true,
    });

    engine.set(background, {
        scale: landingMotion.background.initialScale,
        yPercent: settings.backgroundInitialY,
    });

    engine.set(shade, {
        opacity: landingMotion.shade.initialOpacity,
    });

    engine.set(reveals, {
        autoAlpha: 0,
        y: config.copy.initialY,
    });

    if (header) {
        engine.set(header, {
            autoAlpha: 0,
            y: config.header.initialY,
        });
    }

    if (scrollIndicator) {
        engine.set(scrollIndicator, {
            autoAlpha: 0,
        });
    }

    // Alejamiento cinematográfico de la silla.

    timeline.to(chair, {
        scale: 1,
        xPercent: 0,
        yPercent: 0,
        duration: config.duration,
        ease: config.ease,
    }, 0);

    // Movimiento sutil del fondo.

    timeline.to(background, {
        scale: 1,
        yPercent: 0,
        duration: config.duration,
        ease: config.ease,
    }, 0);

    // Recuperar la iluminación del hero.

    timeline.to(shade, {
        opacity: 0,
        duration: config.duration,
        ease: 'power2.out',
    }, 0);

    // Mostrar el navbar.

    if (header) {
        timeline.to(header, {
            autoAlpha: 1,
            y: 0,
            duration: config.header.duration,
            ease: config.header.ease,
        }, 0.45);
    }

    // Mostrar el contenido de forma escalonada.

    timeline.to(reveals, {
        autoAlpha: 1,
        y: 0,
        duration: config.copy.duration,
        stagger: config.copy.stagger,
        ease: config.copy.ease,
    }, config.copy.start);

    // Mostrar el indicador de desplazamiento.

    if (scrollIndicator) {
        timeline.to(scrollIndicator, {
            autoAlpha: 1,
            duration: 0.5,
            ease: 'power2.out',
        }, 1.8);
    }

    return timeline;
}


/* =========================================
   INICIALIZACIÓN
========================================= */

if (landing) {
    const loader = landing.querySelector('[data-landing-loader]');
    const hero = landing.querySelector('[data-landing-hero]');
    const chair = landing.querySelector('[data-landing-chair]');
    const background = landing.querySelector('[data-landing-background]');
    const shade = landing.querySelector('[data-landing-dim]');
    const header = landing.querySelector('[data-landing-header]');

    const scrollIndicator = landing.querySelector(
        '[data-landing-scroll-indicator]'
    );

    const reveals = [
        ...landing.querySelectorAll('[data-hero-reveal]'),
    ];

    const featuresSection = landing.querySelector(
        '[data-landing-features]'
    );

    const features = [
        ...landing.querySelectorAll('[data-landing-feature]'),
    ];

    const media = gsap.matchMedia();

    let disposed = false;
    let introPlayed = false;


    /* =====================================
       REPRODUCIR INTRO
    ===================================== */


    function setupEntrance(settings) {
        if (!hero || !chair || !background || !shade) {
            return () => { };
        }

        const frame = loader?.querySelector('[data-loader-frame]');

        let heroTimeline;
        let transition;
        let safetyTimer;
        let started = false;
        let cancelled = false;

        function finishIntro() {
            window.clearTimeout(safetyTimer);

            window.removeEventListener(
                'message',
                handleLoaderMessage
            );

            if (loader) {
                loader.hidden = true;
            }

            landing.classList.remove('is-intro-playing');

            introPlayed = true;

            if (!disposed) {
                ScrollTrigger.refresh();
            }
        }

        function startHero() {
            if (started || cancelled) {
                return;
            }

            started = true;

            window.clearTimeout(safetyTimer);

            window.removeEventListener(
                'message',
                handleLoaderMessage
            );

            if (!loader || loader.hidden) {
                heroTimeline.eventCallback(
                    'onComplete',
                    finishIntro
                );

                heroTimeline.play(0);

                return;
            }

            transition = gsap.timeline({
                onComplete: finishIntro,
            });

            // Desvanecer el fondo del loader.

            transition.to(loader, {
                autoAlpha: 0,
                duration: 0.65,
                ease: 'power2.inOut',
            }, 0);

            // Comenzar la entrada cinematográfica.

            transition.add(
                heroTimeline.paused(false),
                0.15
            );
        }

        function handleLoaderMessage(event) {
            if (event.origin !== window.location.origin) {
                return;
            }

            if (event.source !== frame?.contentWindow) {
                return;
            }

            if (event.data === 'barvel-loader-complete') {
                startHero();
            }
        }

        const context = gsap.context(() => {

            heroTimeline = createHeroEntranceTimeline(
                gsap,
                {
                    chair,
                    background,
                    shade,
                    header,
                    reveals,
                    scrollIndicator,
                },
                settings
            );

            if (!loader || !frame) {
                startHero();
                return;
            }

            landing.classList.add('is-intro-playing');

            gsap.set(loader, {
                autoAlpha: 1,
            });

            loader.hidden = false;

            window.addEventListener(
                'message',
                handleLoaderMessage
            );

            // Cargar la animación original.

            frame.src = frame.dataset.src;

            // Protección si el archivo no carga
            // o la animación no responde.

            safetyTimer = window.setTimeout(
                startHero,
                10000
            );

        }, landing);

        return () => {
            cancelled = true;

            window.clearTimeout(safetyTimer);

            window.removeEventListener(
                'message',
                handleLoaderMessage
            );

            transition?.kill();
            heroTimeline?.kill();

            context.revert();

            if (loader) {
                loader.hidden = true;
            }

            if (frame) {
                frame.removeAttribute('src');
            }

            landing.classList.remove('is-intro-playing');

            introPlayed = true;
        };
    }



    /* =====================================
       REVELACIÓN DE FUNCIONALIDADES
    ===================================== */

    function setupFeatures() {
        if (!featuresSection || !features.length) {
            return;
        }

        gsap.fromTo(features, {
            autoAlpha: 0,
            y: landingMotion.reveal.startY,
        }, {
            autoAlpha: 1,
            y: 0,
            duration: landingMotion.reveal.duration,
            stagger: landingMotion.reveal.stagger,
            ease: landingMotion.reveal.ease,
            scrollTrigger: {
                trigger: featuresSection,
                start: landingMotion.featuresStart,
                once: true,
            },
        });
    }


    /* =====================================
       RESPONSIVE Y MOVIMIENTO REDUCIDO
    ===================================== */

    media.add({
        desktop: landingMotion.breakpoints.desktop,
        mobile: landingMotion.breakpoints.mobile,
        reducedMotion: landingMotion.breakpoints.reducedMotion,
    }, (context) => {
        const {
            desktop,
            reducedMotion,
        } = context.conditions;

        if (reducedMotion) {
            if (loader) {
                loader.hidden = true;
            }

            landing.classList.remove('is-intro-playing');

            introPlayed = true;

            return;
        }

        let disposeEntrance = () => { };

        // No repetir la introducción al cambiar el tamaño
        // de la ventana.

        if (!introPlayed) {
            const settings = desktop
                ? landingMotion.desktop
                : landingMotion.mobile;

            disposeEntrance = setupEntrance(settings);
        }

        setupFeatures();

        return () => {
            disposeEntrance();
        };
    });


    /* =====================================
       NAVEGACIÓN INTERNA
    ===================================== */

    function handleLandingClick(event) {
        const menuLink = event.target.closest(
            '.bh-landing__menu a'
        );

        if (menuLink) {
            const menu = menuLink.closest(
                '.bh-landing__menu'
            );

            if (menu) {
                menu.open = false;
            }
        }

        const link = event.target.closest('a[href^="#"]');

        if (!link || !landing.contains(link)) {
            return;
        }

        let targetId;

        try {
            targetId = decodeURIComponent(
                link.hash.slice(1)
            );
        } catch {
            return;
        }

        const target = document.getElementById(targetId);

        if (!target) {
            return;
        }

        event.preventDefault();

        history.pushState(null, '', link.hash);

        const reducedMotion = window.matchMedia(
            landingMotion.breakpoints.reducedMotion
        ).matches;

        const targetTop = target === hero
            ? 0
            : Math.max(
                0,
                window.scrollY
                + target.getBoundingClientRect().top
                - (header?.offsetHeight ?? 0)
            );

        if (link.classList.contains('bh-landing__skip-link')) {
            target.setAttribute('tabindex', '-1');
            target.focus({ preventScroll: true });
        }

        window.scrollTo({
            top: targetTop,
            behavior: reducedMotion ? 'auto' : 'smooth',
        });
    }


    /* =====================================
       LIMPIEZA
    ===================================== */

    function cleanup() {
        if (disposed) {
            return;
        }

        disposed = true;

        landing.removeEventListener(
            'click',
            handleLandingClick
        );

        document.removeEventListener(
            'turbo:before-cache',
            cleanup
        );

        window.removeEventListener(
            'pagehide',
            handlePageHide
        );

        media.revert();

        if (loader) {
            loader.hidden = true;
        }

        landing.classList.remove('is-intro-playing');
    }

    function handlePageHide(event) {
        if (!event.persisted) {
            cleanup();
        }
    }

    landing.addEventListener(
        'click',
        handleLandingClick
    );

    document.addEventListener(
        'turbo:before-cache',
        cleanup
    );

    window.addEventListener(
        'pagehide',
        handlePageHide
    );

    if (import.meta.hot) {
        import.meta.hot.dispose(cleanup);
    }
}
