/**
 * Shared Motion for Vue presets for card entrance and spring hover states
 * across Landing and Dashboard views so spring tuning stays consistent.
 */

export function landingCardMotion(index = 0, { y = 24, scale = 0.97, hoverY = -6, hoverScale = 1.015 } = {}) {
    return {
        initial: { opacity: 0, y, scale },
        whileInView: { opacity: 1, y: 0, scale: 1 },
        inViewOptions: { once: true, amount: 0.15 },
        whileHover: { y: hoverY, scale: hoverScale },
        whilePress: { scale: 0.988 },
        transition: {
            type: 'spring',
            stiffness: 270,
            damping: 24,
            delay: index * 0.08,
        },
    };
}

export function dashboardCardMotion(index = 0, { y = 16, scale = 0.975, hoverY = -4, hoverScale = 1.015 } = {}) {
    return {
        initial: { opacity: 0, y, scale },
        animate: { opacity: 1, y: 0, scale: 1 },
        whileHover: { y: hoverY, scale: hoverScale },
        whilePress: { scale: 0.988 },
        transition: {
            type: 'spring',
            stiffness: 310,
            damping: 25,
            delay: index * 0.045,
        },
    };
}
