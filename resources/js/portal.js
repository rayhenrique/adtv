import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

document.addEventListener('DOMContentLoaded', () => {
    const mm = gsap.matchMedia();

    mm.add('(prefers-reduced-motion: no-preference)', () => {
        // 1. Hero Slide Transition (disparado pelo Alpine.js ao alternar slides)
        const animateHeroSlide = (slideEl) => {
            if (!slideEl) return;

            const media = slideEl.querySelector('[data-hero-media]');
            const copy = slideEl.querySelector('[data-hero-copy]');

            if (media) {
                gsap.fromTo(
                    media,
                    { scale: 1.04 },
                    { scale: 1, duration: 0.75, ease: 'power2.out', overwrite: 'auto' },
                );
            }

            if (copy) {
                gsap.fromTo(
                    copy,
                    { y: 12, opacity: 0 },
                    { y: 0, opacity: 1, duration: 0.45, ease: 'power2.out', overwrite: 'auto' },
                );
            }
        };

        const heroRoot = document.querySelector('[data-gsap="hero"]');
        if (heroRoot) {
            const initialSlide = heroRoot.querySelector('[data-hero-slide="0"]');
            animateHeroSlide(initialSlide);

            heroRoot.addEventListener('hero:slide-changed', (event) => {
                const index = event.detail?.index ?? 0;
                const slideEl = heroRoot.querySelector(`[data-hero-slide="${index}"]`);
                animateHeroSlide(slideEl);
            });
        }

        // 2. Scroll Reveal discreto de seções ([data-reveal])
        gsap.utils.toArray('[data-reveal]').forEach((section) => {
            gsap.from(section, {
                y: 16,
                opacity: 0,
                duration: 0.5,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: section,
                    start: 'top 88%',
                    once: true,
                },
            });
        });

        // 3. Stagger leve em grades editoriais ([data-stagger-group])
        gsap.utils.toArray('[data-stagger-group]').forEach((group) => {
            const items = group.querySelectorAll('[data-stagger-item]');
            if (!items.length) return;

            gsap.from(items, {
                y: 14,
                opacity: 0,
                duration: 0.45,
                stagger: 0.06,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: group,
                    start: 'top 88%',
                    once: true,
                },
            });
        });
    });
});
