import type { VariantProps } from 'class-variance-authority';
import { cva } from 'class-variance-authority';

export { default as Button } from './Button.vue';

export const buttonVariants = cva(
    "inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-none border-2 border-border font-pixel text-sm font-semibold transition-transform duration-75 outline-none active:translate-x-[2px] active:translate-y-[2px] active:shadow-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-foreground disabled:pointer-events-none disabled:opacity-50 disabled:shadow-none aria-invalid:border-destructive-foreground [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4",
    {
        variants: {
            variant: {
                default:
                    'bg-primary text-primary-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)] hover:brightness-95',
                destructive:
                    'bg-destructive text-destructive-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)] hover:brightness-95',
                outline:
                    'bg-card text-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)] hover:bg-muted',
                secondary:
                    'bg-secondary text-secondary-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)] hover:brightness-95',
                accent:
                    'bg-accent text-accent-foreground shadow-[2px_2px_0_0_var(--pixel-shadow)] hover:brightness-95',
                ghost: 'border-transparent shadow-none active:translate-x-0 active:translate-y-0 hover:bg-muted hover:text-foreground',
                link: 'border-transparent shadow-none active:translate-x-0 active:translate-y-0 font-sans text-foreground underline underline-offset-4 hover:opacity-80',
            },
            size: {
                default: 'min-h-11 h-11 px-4 py-2 has-[>svg]:px-3',
                sm: 'min-h-9 h-9 gap-1.5 px-3 text-xs has-[>svg]:px-2.5',
                lg: 'min-h-12 h-12 px-6 text-base has-[>svg]:px-4',
                icon: 'size-11',
                'icon-sm': 'size-9',
                'icon-lg': 'size-12',
            },
        },
        defaultVariants: {
            variant: 'default',
            size: 'default',
        },
    },
);
export type ButtonVariants = VariantProps<typeof buttonVariants>;
