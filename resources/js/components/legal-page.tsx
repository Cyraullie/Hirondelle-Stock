
import type { ReactNode } from 'react';
import { Head, Link } from '@inertiajs/react';
import LegalFooter from '@/components/legal-footer';

type Props = {
    title: string;
    description: string;
    children: ReactNode;
};

export default function LegalPage({ title, description, children }: Props) {
    return (
        <>
            <Head title={title} />

            <div className="flex min-h-svh flex-col bg-background">
                <header className="border-b px-6 py-5">
                    <div className="mx-auto flex max-w-4xl items-center justify-between">
                        <Link href="/login" className="font-semibold">
                            Hirondelle-Stock
                        </Link>
                        <Link
                            href="/login"
                            className="text-sm text-muted-foreground hover:text-foreground"
                        >
                            Retour à l'application
                        </Link>
                    </div>
                </header>

                <main className="mx-auto w-full max-w-4xl flex-1 px-6 py-12">
                    <div className="mb-10">
                        <h1 className="text-3xl font-bold tracking-tight">
                            {title}
                        </h1>
                        <p className="mt-3 text-muted-foreground">
                            {description}
                        </p>
                    </div>

                    <div className="space-y-8 text-sm leading-7 text-muted-foreground">
                        {children}
                    </div>
                </main>

                <LegalFooter />
            </div>
        </>
    );
}
