import LegalPage from '@/components/legal-page';

export default function Confidentialite() {
    return (
        <LegalPage
            title="Politique de confidentialité"
            description="Comment Hirondelle-Stock traite et protège les données personnelles."
        >
            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    1. Responsable du traitement
                </h2>
                <p>
                    Le responsable du traitement des données est L'Atelier des
                    Hirondelles, entreprise individuelle, Rue des Hirondelles 3,
                    1374 Corcelles-Chavornay, Suisse.
                </p>
                <p>Contact : contact@atelier-des-hirondelles.ch.</p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    2. Données susceptibles d'être collectées
                </h2>
                <ul className="list-disc space-y-1 pl-6">
                    <li>
                        Informations de compte : nom, adresse e-mail et
                        identifiants ;
                    </li>
                    <li>Informations relatives à l'entreprise ;</li>
                    <li>Données sur les produits, cartons et stocks ;</li>
                    <li>
                        Informations techniques nécessaires au fonctionnement et
                        à la sécurité du service.
                    </li>
                </ul>
                <p>
                    La liste définitive sera ajustée selon les données
                    réellement collectées par l'application.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    3. Utilisation des données
                </h2>
                <p>
                    Les données sont utilisées pour fournir les fonctionnalités
                    de gestion de stock, administrer les comptes, assurer la
                    sécurité du service et répondre aux demandes des
                    utilisateurs.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    4. Confidentialité des espaces
                </h2>
                <p>
                    Les données d'une entreprise sont destinées à ses
                    utilisateurs autorisés. Elles ne doivent pas être
                    accessibles aux autres entreprises utilisant
                    Hirondelle-Stock.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    5. Hébergement et prestataires
                </h2>
                <p>
                    L'identité des prestataires techniques, la localisation de
                    l'hébergement et les éventuels transferts de données à
                    l'étranger seront précisés avant l'ouverture publique.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    6. Conservation
                </h2>
                <p>
                    Les durées de conservation des données et les modalités de
                    suppression après fermeture d'un compte seront précisées
                    avant le lancement public.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    7. Droits des personnes
                </h2>
                <p>
                    Conformément au droit suisse applicable, les personnes
                    concernées peuvent notamment demander des renseignements sur
                    leurs données et, lorsque les conditions sont réunies,
                    demander leur rectification ou leur suppression.
                </p>
                <p>
                    Les demandes peuvent être adressées à
                    contact@atelier-des-hirondelles.ch.
                </p>
            </section>
        </LegalPage>
    );
}
