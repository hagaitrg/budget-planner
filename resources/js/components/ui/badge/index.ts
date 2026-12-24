import type { VariantProps } from 'class-variance-authority';
import { cva } from 'class-variance-authority';

export { default as Badge } from './Badge.vue';

export const badgeVariants = cva(
    'inline-flex w-fit shrink-0 items-center justify-center gap-1 overflow-hidden rounded-none border-2 border-border px-2 py-0.5 font-pixel text-[11px] font-semibold tracking-wide whitespace-nowrap uppercase shadow-[2px_2px_0_0_var(--pixel-shadow)] transition-colors [&>svg]:pointer-events-none [&>svg]:size-3',
    {
        variants: {
            variant: {
                default: 'bg-primary text-primary-foreground',
                secondary: 'bg-secondary text-secondary-foreground',
                accent: 'bg-accent text-accent-foreground',
                info: 'bg-info text-info-foreground',
                destructive: 'bg-destructive text-destructive-foreground',
                outline: 'bg-card text-foreground',
            },
        },
        defaultVariants: {
            variant: 'default',
        },
    },
);
export type BadgeVariants = VariantProps<typeof badgeVariants>;
