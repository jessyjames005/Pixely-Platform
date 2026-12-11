# Pixely Platform Accessibility Guidelines

## Core Principles

1. **Keyboard Navigation:** All interactive controls must be reachable and operable via keyboard (`Tab`, `Shift+Tab`, `Enter`, `Space`, `Escape`).
2. **Focus Rings:** Standardized focus rings (`--px-focus-ring`) are applied to interactive elements to clearly indicate keyboard focus.
3. **Color Contrast:** Semantic text colors (`textPrimary`, `textSecondary`) on light and dark surfaces adhere to readability standards. Color must not be the sole mechanism for conveying state or error.
4. **ARIA Attributes:** Interactive widgets must use appropriate ARIA roles and attributes (`aria-expanded`, `aria-label`, `aria-describedby`).
5. **Reduced Motion:** Animations and transitions respect the user's system preferences (`prefers-reduced-motion`).
