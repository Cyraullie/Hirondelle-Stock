import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Plus, Users } from 'lucide-react';

import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type User = {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    created_at: string;
};

type Props = {
    users: User[];
};

export default function UsersIndex({ users }: Props) {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        post('/admin/users', {
            onSuccess: () => reset(),
        });
    }

    return (
        <>
            <Head title="Gestion des utilisateurs" />

            <div className="space-y-6">
                <Heading
                    title="Utilisateurs"
                    description="Gérer les comptes autorisés à accéder à l'application."
                />

                <section className="rounded-xl border p-5">
                    <div className="mb-5 flex items-center gap-2">
                        <Plus className="size-5" />
                        <h2 className="text-lg font-semibold">
                            Créer un utilisateur
                        </h2>
                    </div>

                    <form
                        onSubmit={submit}
                        className="grid gap-4 sm:grid-cols-2"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="name">Nom</Label>
                            <Input
                                id="name"
                                value={data.name}
                                onChange={(event) =>
                                    setData('name', event.target.value)
                                }
                                required
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="email">Adresse e-mail</Label>
                            <Input
                                id="email"
                                type="email"
                                value={data.email}
                                onChange={(event) =>
                                    setData('email', event.target.value)
                                }
                                required
                            />
                            <InputError message={errors.email} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password">
                                Mot de passe initial
                            </Label>
                            <Input
                                id="password"
                                type="password"
                                value={data.password}
                                onChange={(event) =>
                                    setData('password', event.target.value)
                                }
                                required
                            />
                            <InputError message={errors.password} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Confirmer le mot de passe
                            </Label>
                            <Input
                                id="password_confirmation"
                                type="password"
                                value={data.password_confirmation}
                                onChange={(event) =>
                                    setData(
                                        'password_confirmation',
                                        event.target.value,
                                    )
                                }
                                required
                            />
                        </div>

                        <div className="sm:col-span-2">
                            <Button type="submit" disabled={processing}>
                                Créer le compte
                            </Button>
                        </div>
                    </form>
                </section>

                <section className="rounded-xl border">
                    <div className="flex items-center gap-2 border-b p-5">
                        <Users className="size-5" />
                        <h2 className="text-lg font-semibold">
                            Comptes existants ({users.length})
                        </h2>
                    </div>

                    <div className="divide-y">
                        {users.map((user) => (
                            <div
                                key={user.id}
                                className="flex flex-col gap-1 p-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div>
                                    <p className="font-medium">{user.name}</p>
                                    <p className="text-sm text-muted-foreground">
                                        {user.email}
                                    </p>
                                </div>

                                <span className="text-sm text-muted-foreground">
                                    {user.is_admin
                                        ? 'Administrateur'
                                        : 'Utilisateur'}
                                </span>
                            </div>
                        ))}

                        {users.length === 0 && (
                            <p className="p-5 text-sm text-muted-foreground">
                                Aucun utilisateur.
                            </p>
                        )}
                    </div>
                </section>
            </div>
        </>
    );
}
