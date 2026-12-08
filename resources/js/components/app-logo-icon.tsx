import type { ImgHTMLAttributes } from 'react';

export default function AppLogoIcon(
    props: ImgHTMLAttributes<HTMLImageElement>,
) {
    return (
        <img src="/branding/icon-192.png" alt="Hirondelle-Stock" {...props} />
    );
}
