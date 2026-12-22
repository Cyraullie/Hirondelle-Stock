import { Link } from '@inertiajs/react';

const links = [
    { label: 'Mentions légales', href: '/mentions-legales' },
    { label: "Conditions d'utilisation", href: '/conditions-utilisation' },
    { label: 'Confidentialité', href: '/confidentialite' },
    { label: 'Cookies', href: '/cookies' },
];

export default function LegalFooter() {
    return (
        <footer className="w-full border-t px-4 py-5 text-center text-xs text-muted-foreground">
            <nav className="flex flex-wrap justify-center gap-x-5 gap-y-2">
                {links.map((link) => (
                    <Link
                        key={link.href}
                        href={link.href}
                        className="transition-colors hover:text-foreground hover:underline"
                    >
                        {link.label}
                    </Link>
                ))}
            </nav>
            <p className="mt-3">
                © {new Date().getFullYear()} Hirondelle-Stock · L'Atelier des
                Hirondelles
            </p>
        </footer>
    );
}
