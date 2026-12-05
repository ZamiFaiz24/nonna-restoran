import purgecss from '@fullhuman/postcss-purgecss';

// Remove Bootstrap utilities and components that are not referenced by the
// public Blade views. Without this the CSS bundle carries ~165 kB of unused
// rules, which is the largest render-blocking asset on mobile.
export default {
    plugins: [
        purgecss({
            content: [
                './resources/views/**/*.blade.php',
                './resources/js/**/*.js',
                './app/**/*.php',
                './config/**/*.php',
            ],
            safelist: {
                standard: ['collapsing', 'collapsed', 'is-scrolled', 'd-none', 'col-lg-8', 'col-12'],
                deep: [/^\[class\^=/, /^\[class\*=/, /^:root$/],
            },
            defaultExtractor: (content) => content.match(/[\w-/:]+(?<!:)/g) || [],
        }),
    ],
};
