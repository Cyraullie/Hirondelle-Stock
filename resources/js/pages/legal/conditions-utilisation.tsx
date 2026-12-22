import LegalPage from '@/components/legal-page';

export default function ConditionsUtilisation() {
    return (
        <LegalPage
            title="Conditions générales d'utilisation"
            description="Règles applicables à l'utilisation de Hirondelle-Stock."
        >
            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    1. Objet
                </h2>
                <p>
                    Hirondelle-Stock est une application de gestion de stock
                    destinée aux entreprises. Elle permet notamment de gérer des
                    produits, des cartons, des utilisateurs et les mouvements de
                    stock.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    2. Création d'un compte
                </h2>
                <p>
                    L'utilisation du service nécessite la création d'un compte.
                    Chaque entreprise dispose de son propre espace de travail.
                    Les utilisateurs sont responsables de la confidentialité de
                    leurs identifiants.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    3. Accès gratuit et limites
                </h2>
                <p>
                    L'utilisation standard de Hirondelle-Stock est gratuite.
                    Chaque entreprise bénéficie des limites suivantes :
                </p>
                <ul className="list-disc space-y-1 pl-6">
                    <li>10 produits maximum ;</li>
                    <li>5 cartons maximum ;</li>
                    <li>2 utilisateurs maximum.</li>
                </ul>
                <p>
                    L'Atelier des Hirondelles bénéficie d'un accès gratuit à
                    vie, sans application de ces limites.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    4. Utilisation du service
                </h2>
                <p>
                    Chaque entreprise est responsable des informations qu'elle
                    enregistre dans l'application, de leur exactitude et de leur
                    sauvegarde éventuelle.
                </p>
                <p>
                    Il est interdit d'utiliser le service à des fins illicites,
                    de tenter d'accéder aux données d'autres entreprises ou de
                    perturber le fonctionnement de l'application.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    5. Disponibilité
                </h2>
                <p>
                    L'éditeur s'efforce de maintenir le service accessible, mais
                    ne garantit pas une disponibilité permanente. Des opérations
                    de maintenance ou des incidents techniques peuvent entraîner
                    des interruptions.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    6. Données et résiliation
                </h2>
                <p>
                    Les modalités d'exportation, de suppression et de
                    conservation des données lors de la fermeture d'un compte
                    doivent être précisées avant l'ouverture publique du
                    service.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    7. Modification des conditions
                </h2>
                <p>
                    Les présentes conditions peuvent évoluer. Toute modification
                    importante devra être portée à la connaissance des
                    utilisateurs.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    8. Contact
                </h2>
                <p>Pour toute question : contact@atelier-des-hirondelles.ch.</p>
            </section>
        </LegalPage>
    );
}
