import LegalPage from '@/components/legal-page';

export default function MentionsLegales() {
    return (
        <LegalPage
            title="Mentions légales"
            description="Informations concernant l'éditeur et l'exploitation de Hirondelle-Stock."
        >
            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    Éditeur du service
                </h2>
                <p>Hirondelle-Stock est édité et exploité par :</p>
                <p>
                    <strong className="text-foreground">
                        L'Atelier des Hirondelles
                    </strong>
                    <br />
                    Entreprise individuelle
                    <br />
                    Responsable : Valérie Goldenschue
                    <br />
                    Rue des Hirondelles 3<br />
                    1374 Corcelles-Chavornay, Suisse
                </p>
                <p>
                    E-mail : contact@atelier-des-hirondelles.ch
                    <br />
                    Téléphone : +41 79 517 17 60
                </p>
                <p>Numéro IDE : non renseigné à ce jour.</p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    Hébergement
                </h2>
                <p>
                    Les informations relatives à l'hébergeur et à la
                    localisation des données seront complétées avant la mise en
                    service publique.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    Propriété intellectuelle
                </h2>
                <p>
                    Les éléments composant Hirondelle-Stock, notamment son
                    interface, son identité visuelle et son code, sont protégés
                    par les règles applicables en matière de propriété
                    intellectuelle. Toute reproduction non autorisée est
                    interdite.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    Contact
                </h2>
                <p>
                    Pour toute question concernant le service, vous pouvez
                    contacter L'Atelier des Hirondelles à l'adresse
                    contact@atelier-des-hirondelles.ch.
                </p>
            </section>
        </LegalPage>
    );
}
